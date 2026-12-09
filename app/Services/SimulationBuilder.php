<?php

namespace App\Services;

use App\Models\Notice;
use App\Models\Question;
use App\Models\Simulation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SimulationBuilder
{
    public static function duration(Notice $notice, int $total): int
    {
        return max(1, (int) round($total * $notice->reference_minutes * 60 / $notice->reference_total));
    }

    public function available(int $userId, int $noticeId, array $subjectIds): int
    {
        $notice = Notice::findOrFail($noticeId);

        return $this->eligible($userId, $notice, $subjectIds)->count();
    }

    public function generate(int $userId, int $noticeId, array $subjectIds, int $total, string $requestKey): Simulation
    {
        return DB::transaction(function () use ($userId, $noticeId, $subjectIds, $total, $requestKey) {
            $existing = Simulation::where('user_id', $userId)->where('request_key', $requestKey)->first();
            if ($existing) {
                return $existing;
            }

            $notice = Notice::with(['competition', 'subjects'])->findOrFail($noticeId);
            $eligible = $this->eligible($userId, $notice, $subjectIds);
            $questions = $eligible->with(['alternatives', 'subject', 'referencePaper'])
                ->inRandomOrder()->limit($total)->get();

            if ($questions->count() < $total) {
                $count = $questions->count();
                throw ValidationException::withMessages([
                    'total' => "Há {$count} questão(ões) disponíveis para esta combinação. Ajuste a quantidade ou as matérias.",
                ]);
            }

            $simulation = Simulation::create([
                'user_id' => $userId,
                'notice_id' => $noticeId,
                'request_key' => $requestKey,
                'total' => $total,
                'duration' => self::duration($notice, $total),
                'configuration' => [
                    'competition' => $notice->competition->name,
                    'court' => $notice->competition->court,
                    'demo' => $notice->competition->demo,
                    'notice' => $notice->title,
                    'year' => $notice->year,
                    'subjects' => $notice->subjects->whereIn('id', $subjectIds)->pluck('name')->values()->all(),
                    'scoring' => $notice->scoring,
                ],
            ]);

            $simulation->questions()->createMany($questions->map(fn (Question $question, int $index) => [
                'question_id' => $question->id,
                'position' => $index + 1,
                'snapshot' => [
                    'subject' => $question->subject->name,
                    'topic' => $question->topic,
                    'statement' => $question->statement,
                    'options' => $question->alternatives->map->only(['position', 'body'])->all(),
                    'correct' => $question->correct_position,
                    'explanation' => $question->explanation,
                    'source' => $question->referencePaper->source,
                ],
            ])->all());

            return $simulation;
        }, 3);
    }

    private function eligible(int $userId, Notice $notice, array $subjectIds): Builder
    {
        if ($notice->subjects()->whereIn('subjects.id', $subjectIds)->count() !== count($subjectIds)) {
            throw ValidationException::withMessages(['subject_ids' => 'Selecione apenas matérias vinculadas a este edital.']);
        }

        $last = Simulation::where('user_id', $userId)->latest('id')->value('id');

        return Question::query()
            ->where('active', true)
            ->whereNotNull('statement')
            ->where('statement', '<>', '')
            ->whereIn('subject_id', $subjectIds)
            ->whereHas('referencePaper', fn (Builder $query) => $query
                ->where('notice_id', $notice->id)->whereNotNull('source')->where('source', '<>', ''))
            ->whereHas('alternatives', fn (Builder $query) => $query->where('body', '<>', ''), '>=', 2)
            ->whereHas('alternatives', fn (Builder $query) => $query
                ->whereColumn('alternatives.position', 'questions.correct_position')->where('body', '<>', ''))
            ->when($last, fn (Builder $query) => $query->whereNotIn('id', DB::table('simulation_questions')
                ->where('simulation_id', $last)->whereNotNull('question_id')->select('question_id')));
    }
}
