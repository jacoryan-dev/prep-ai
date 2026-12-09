<?php

namespace App\Http\Controllers;

use App\Http\Requests\CatalogRequest;
use App\Models\Alternative;
use App\Models\Competition;
use App\Models\Notice;
use App\Models\Question;
use App\Models\ReferencePaper;
use App\Models\Subject;
use App\Services\CatalogEligibility;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CatalogController extends Controller
{
    public function index()
    {
        return Inertia::render('admin/catalog', [
            'competitions' => Competition::with(['notices' => fn ($query) => $query->latest('year')->orderBy('title')])->orderBy('name')->get(),
            'subjects' => $this->subjects(),
            'stats' => [
                'notices' => Notice::count(),
                'papers' => ReferencePaper::count(),
                'active' => Question::where('active', true)->count(),
            ],
        ]);
    }

    public function competition(?Competition $competition = null)
    {
        return $this->form('competition', $competition, null);
    }

    public function saveCompetition(CatalogRequest $request, ?Competition $competition = null)
    {
        ($competition ?? new Competition)->fill($request->validated())->save();

        return to_route('admin.index')->with('notice', 'Concurso salvo.');
    }

    public function saveSubject(CatalogRequest $request)
    {
        Subject::create($request->validated());

        return to_route('admin.index')->with('notice', 'Matéria cadastrada. Ela já pode ser vinculada a um edital.');
    }

    public function newNotice(Competition $competition)
    {
        return $this->form('notice', null, $competition, $this->subjects());
    }

    public function editNotice(Notice $notice)
    {
        $notice->load('subjects');

        return $this->form('notice', $notice, $notice->competition, $this->subjects());
    }

    public function showNotice(Notice $notice)
    {
        return Inertia::render('admin/notice', [
            'notice' => $notice->load(['competition', 'subjects', 'referencePapers' => fn ($query) => $query->withCount('questions')->orderBy('title')]),
        ]);
    }

    public function saveNotice(CatalogRequest $request, Competition $competition)
    {
        return $this->persistNotice($request, $competition->notices()->make(['scoring' => ['correct' => 1, 'wrong' => 0, 'blank' => 0]]));
    }

    public function updateNotice(CatalogRequest $request, Notice $notice)
    {
        return $this->persistNotice($request, $notice);
    }

    private function persistNotice(CatalogRequest $request, Notice $notice)
    {
        $data = $request->validated();
        DB::transaction(function () use ($data, $notice) {
            if ($notice->exists && Question::whereRelation('referencePaper', 'notice_id', $notice->id)
                ->whereNotIn('subject_id', $data['subject_ids'])->exists()) {
                throw ValidationException::withMessages(['subject_ids' => 'Uma matéria removida ainda tem questões neste edital. Reatribua as questões antes de desvinculá-la.']);
            }
            $notice->fill(Arr::except($data, ['subject_ids']))->save();
            $notice->subjects()->sync($data['subject_ids']);
        }, 3);

        return to_route('admin.notice.show', $notice)->with('notice', 'Edital salvo.');
    }

    public function newPaper(Notice $notice)
    {
        return $this->form('paper', null, $notice);
    }

    public function editPaper(ReferencePaper $paper)
    {
        return $this->form('paper', $paper, $paper->notice);
    }

    public function showPaper(ReferencePaper $paper)
    {
        $questions = $paper->questions()->with(['subject', 'alternatives'])->orderBy('id')->paginate(16)
            ->through(fn (Question $question) => [
                ...$question->only('id', 'statement', 'topic', 'active'),
                'subject' => $question->subject?->name,
                'pending' => CatalogEligibility::pending($paper->source, $question->subject_id, $question->statement,
                    $question->alternatives->pluck('body', 'position')->all(), $question->correct_position),
            ]);

        return Inertia::render('admin/paper', [
            'paper' => $paper->load('notice.competition'),
            'questions' => $questions,
        ]);
    }

    public function savePaper(CatalogRequest $request, Notice $notice)
    {
        $paper = $notice->referencePapers()->create($request->validated());

        return to_route('admin.paper.show', $paper)->with('notice', 'Prova de referência salva.');
    }

    public function updatePaper(CatalogRequest $request, ReferencePaper $paper)
    {
        DB::transaction(function () use ($request, $paper) {
            $paper->update($request->validated());
            if (blank($paper->source)) {
                $paper->questions()->where('active', true)->update(['active' => false]);
            }
        }, 3);

        return to_route('admin.paper.show', $paper)->with('notice', 'Prova de referência salva.');
    }

    public function destroyPaper(ReferencePaper $paper)
    {
        $notice = $paper->notice;
        DB::transaction(function () use ($paper) {
            $questions = $paper->questions()->pluck('id');
            Alternative::whereIn('question_id', $questions)->delete();
            Question::whereIn('id', $questions)->delete();
            $paper->delete();
        }, 3);

        return to_route('admin.notice.show', $notice)->with('notice', 'Prova de referência excluída. Os simulados já gerados continuam disponíveis.');
    }

    public function newQuestion(ReferencePaper $paper)
    {
        return $this->form('question', null, $paper, $paper->notice->subjects()->orderBy('name')->get());
    }

    public function editQuestion(Question $question)
    {
        $paper = $question->referencePaper;

        return $this->form('question', $question->load('alternatives'), $paper, $paper->notice->subjects()->orderBy('name')->get());
    }

    public function saveQuestion(CatalogRequest $request, ReferencePaper $paper)
    {
        return $this->persistQuestion($request, $paper->questions()->make(), $paper);
    }

    public function updateQuestion(CatalogRequest $request, Question $question)
    {
        return $this->persistQuestion($request, $question, $question->referencePaper);
    }

    private function persistQuestion(CatalogRequest $request, Question $question, ReferencePaper $paper)
    {
        $data = $request->validated();
        $options = [];
        foreach ($data['options'] as $index => $option) {
            if (filled($option)) {
                $options[$index + 1] = $option;
            }
        }
        $subject = isset($data['subject_id']) ? (int) $data['subject_id'] : null;
        $key = isset($data['correct_position']) ? (int) $data['correct_position'] : null;

        DB::transaction(function () use ($paper, $question, $data, $options, $subject, $key) {
            $paper->refresh();
            if ($subject !== null && ! $paper->notice->subjects()->where('subjects.id', $subject)->exists()) {
                throw ValidationException::withMessages(['subject_id' => 'Escolha uma matéria vinculada ao edital desta prova.']);
            }
            if ($key !== null && ! isset($options[$key])) {
                throw ValidationException::withMessages(['correct_position' => 'O gabarito deve apontar para uma alternativa preenchida da própria questão.']);
            }

            $pending = CatalogEligibility::pending($paper->source, $subject, $data['statement'] ?? null, $options, $key);
            if ($data['active'] && $pending !== []) {
                throw ValidationException::withMessages(['active' => 'Para ativar, preencha: '.implode(', ', $pending).'. Para continuar depois, salve como rascunho.']);
            }

            $question->fill(Arr::except($data, ['options']))->save();
            $question->alternatives()->delete();
            foreach ($options as $position => $body) {
                $question->alternatives()->create(['position' => $position, 'body' => $body]);
            }
        }, 3);

        return to_route('admin.paper.show', $paper)->with('notice', $data['active'] ? 'Questão ativa e disponível para novos simulados.' : 'Questão salva como rascunho.');
    }

    private function subjects()
    {
        return Subject::orderBy('name')->get();
    }

    private function form(string $kind, $record, $parent, $subjects = [])
    {
        return Inertia::render('admin/form', compact('kind', 'record', 'parent', 'subjects'));
    }
}
