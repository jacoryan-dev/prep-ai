<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\Simulation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttemptService
{
    public function start(Simulation $simulation): Attempt
    {
        return DB::transaction(function () use ($simulation) {
            $start = now();

            return $simulation->attempt()->firstOrCreate([], [
                'started_at' => $start,
                'ends_at' => $start->addSeconds($simulation->duration),
            ]);
        }, 3);
    }

    public function answer(Simulation $simulation, int $questionId, ?int $choice): void
    {
        DB::transaction(function () use ($simulation, $questionId, $choice) {
            $attempt = $simulation->attempt()->firstOrFail();
            if ($attempt->submitted_at || now()->getTimestamp() >= $attempt->ends_at->getTimestamp()) {
                throw ValidationException::withMessages(['choice' => 'O prazo terminou ou a tentativa já foi entregue.']);
            }

            $question = $simulation->questions()->findOrFail($questionId);
            if ($choice !== null && ! in_array($choice, array_column($question->snapshot['options'], 'position'), true)) {
                throw ValidationException::withMessages(['choice' => 'Selecione uma alternativa desta questão.']);
            }

            if ($choice === null) {
                $attempt->answers()->where('simulation_question_id', $question->id)->delete();
            } else {
                $attempt->answers()->upsert(
                    [['attempt_id' => $attempt->id, 'simulation_question_id' => $question->id, 'choice' => $choice]],
                    ['attempt_id', 'simulation_question_id'],
                    ['choice', 'updated_at'],
                );
            }
        }, 3);
    }

    public function submit(Simulation $simulation): Attempt
    {
        return DB::transaction(function () use ($simulation) {
            $attempt = $simulation->attempt()->firstOrFail();
            if ($attempt->submitted_at) {
                return $attempt;
            }

            $attempt->update(['submitted_at' => now()]);
            $metrics = $this->score($simulation, $attempt);

            $attempt->result()->create([
                'status' => $metrics === null ? 'unavailable' : 'graded',
                'metrics' => $metrics,
            ]);

            return $attempt;
        }, 3);
    }

    private function score(Simulation $simulation, Attempt $attempt): ?array
    {
        $scoring = $simulation->configuration['scoring'] ?? null;
        foreach (['correct', 'wrong', 'blank'] as $key) {
            if (! is_numeric($scoring[$key] ?? null)) {
                return null;
            }
        }

        $counts = ['correct' => 0, 'wrong' => 0, 'blank' => 0];
        $subjects = [];
        $topics = [];
        $wrongIds = [];
        $answers = $attempt->answers()->pluck('choice', 'simulation_question_id');
        $questions = $simulation->questions()->get();
        if ($questions->count() !== $simulation->total) {
            return null;
        }

        foreach ($questions as $question) {
            $snapshot = $question->snapshot;
            $correct = $snapshot['correct'] ?? null;
            if (! in_array($correct, array_column($snapshot['options'] ?? [], 'position'), true)) {
                return null;
            }

            $choice = $answers[$question->id] ?? null;
            $status = match (true) {
                $choice === null => 'blank',
                $choice === $correct => 'correct',
                default => 'wrong',
            };

            if ($status === 'wrong') {
                $wrongIds[] = $question->id;
            }
            $counts[$status]++;
            $subject = $snapshot['subject'];
            $subjects[$subject] ??= ['name' => $subject, 'correct' => 0, 'wrong' => 0, 'blank' => 0, 'total' => 0];
            $subjects[$subject][$status]++;
            $subjects[$subject]['total']++;
            if ($topic = $snapshot['topic']) {
                $topicKey = $subject.' › '.$topic;
                $topics[$topicKey] ??= ['name' => $topic, 'subject' => $subject, 'correct' => 0, 'wrong' => 0, 'blank' => 0, 'total' => 0];
                $topics[$topicKey][$status]++;
                $topics[$topicKey]['total']++;
            }
        }

        $elapsed = min($attempt->submitted_at->getTimestamp(), $attempt->ends_at->getTimestamp()) - $attempt->started_at->getTimestamp();

        return [
            ...$counts,
            'score' => round($counts['correct'] * $scoring['correct'] + $counts['wrong'] * $scoring['wrong'] + $counts['blank'] * $scoring['blank'], 2),
            'max_score' => round($simulation->total * $scoring['correct'], 2),
            'percent' => round(100 * $counts['correct'] / $simulation->total, 1),
            'average_seconds' => (int) round(max(0, $elapsed) / $simulation->total),
            'subjects' => array_values($subjects),
            'topics' => array_values($topics),
            'wrong_ids' => $wrongIds,
        ];
    }
}
