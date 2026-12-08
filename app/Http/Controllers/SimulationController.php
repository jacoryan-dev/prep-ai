<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnswerRequest;
use App\Http\Requests\SimulationRequest;
use App\Models\Attempt;
use App\Models\Competition;
use App\Models\Simulation;
use App\Models\SimulationQuestion;
use App\Services\AttemptService;
use App\Services\SimulationBuilder;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Throwable;

class SimulationController extends Controller
{
    public function dashboard(Request $request)
    {
        $base = Simulation::where('user_id', $request->user()->id);
        $completed = $this->historyQuery($request)->get();
        $active = (clone $base)->whereHas('attempt', fn ($query) => $query->whereNull('submitted_at'))
            ->with('attempt')->latest('id')->get();
        $draft = $base->doesntHave('attempt')->latest('id')->first();
        $graded = $completed->filter(fn (Attempt $attempt) => $attempt->result?->status === 'graded');

        return Inertia::render('dashboard', [
            'recent' => $completed->take(3)->map($this->historyRow(...))->values(),
            'active' => $active->map(fn (Simulation $item) => [
                ...$this->summaryData($item),
                'expired' => now()->getTimestamp() >= $item->attempt->ends_at->getTimestamp(),
            ]),
            'draft' => $draft ? $this->summaryData($draft) : null,
            'stats' => [
                'completed' => $completed->count(),
                'questions' => $completed->sum(fn (Attempt $item) => $item->simulation->total),
                'average' => $graded->isEmpty() ? null : round($graded->avg(fn (Attempt $item) => $item->result->metrics['percent']), 1),
            ],
        ]);
    }

    public function create()
    {
        return Inertia::render('builder', [
            'competitions' => Competition::with(['notices.subjects' => fn ($query) => $query->orderBy('name')])
                ->whereHas('notices')->orderBy('id')->get(),
        ]);
    }

    public function available(SimulationRequest $request, SimulationBuilder $builder)
    {
        $data = $request->validated();

        return response()->json(['count' => $builder->available($request->user()->id, $data['notice_id'], $data['subject_ids'])]);
    }

    public function store(SimulationRequest $request, SimulationBuilder $builder)
    {
        $data = $request->validated();
        $simulation = $builder->generate($request->user()->id, $data['notice_id'], $data['subject_ids'], $data['total'], $data['request_key']);

        return to_route('simulation.summary', $simulation);
    }

    public function summary(Simulation $simulation)
    {
        Gate::authorize('view', $simulation);
        $attempt = $simulation->attempt;

        return Inertia::render('summary', [
            'simulation' => $this->summaryData($simulation),
            'state' => $attempt?->submitted_at ? 'submitted' : ($attempt ? 'started' : 'ready'),
        ]);
    }

    public function pdf(Simulation $simulation)
    {
        Gate::authorize('view', $simulation);

        try {
            $options = new Options;
            $options->setDefaultFont('DejaVu Sans');
            $pdf = new Dompdf($options);
            $pdf->setPaper('A4');
            $pdf->loadHtml(view('simulation-pdf', ['simulation' => $simulation->load('questions')])->render(), 'UTF-8');
            $pdf->render();
            $pdf->getCanvas()->page_text(48, 812, 'PrepAI  •  {PAGE_NUM} / {PAGE_COUNT}', $pdf->getFontMetrics()->getFont('DejaVu Sans'), 8, [0.4, 0.32, 0.36]);

            return response($pdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="prepai-simulado-'.$simulation->id.'.pdf"',
                'Cache-Control' => 'private, no-store',
            ]);
        } catch (Throwable $error) {
            report($error);

            if (request()->expectsJson()) {
                return response()->json(['message' => 'O PDF não pôde ser gerado. Tente novamente.'], 503);
            }

            return to_route('simulation.summary', $simulation)->withErrors(['pdf' => 'O PDF não pôde ser gerado. Tente novamente.']);
        }
    }

    public function start(Simulation $simulation, AttemptService $service)
    {
        Gate::authorize('view', $simulation);
        $attempt = $service->start($simulation);

        return to_route($attempt->submitted_at ? 'simulation.result' : 'simulation.take', $simulation);
    }

    public function take(Simulation $simulation)
    {
        Gate::authorize('view', $simulation);
        $attempt = $simulation->attempt;
        if (! $attempt) {
            return to_route('simulation.summary', $simulation);
        }
        if ($attempt->submitted_at) {
            return to_route('simulation.result', $simulation);
        }

        return Inertia::render('take', [
            'simulation' => $this->summaryData($simulation),
            'questions' => $simulation->questions->map(fn (SimulationQuestion $question) => [
                'id' => $question->id,
                'position' => $question->position,
                ...Arr::only($question->snapshot, ['subject', 'topic', 'statement', 'options']),
            ]),
            'answers' => (object) $attempt->answers()->pluck('choice', 'simulation_question_id')->all(),
            'endsAt' => $attempt->ends_at->getTimestamp(),
            'serverTime' => microtime(true),
        ]);
    }

    public function answer(AnswerRequest $request, Simulation $simulation, AttemptService $service)
    {
        $data = $request->validated();
        $service->answer($simulation, $data['question_id'], $data['choice']);

        return response()->noContent();
    }

    public function submit(Simulation $simulation, AttemptService $service)
    {
        Gate::authorize('view', $simulation);
        $service->submit($simulation);

        return to_route('simulation.result', $simulation);
    }

    public function result(Simulation $simulation)
    {
        Gate::authorize('view', $simulation);
        $attempt = $simulation->attempt;
        if (! $attempt?->submitted_at) {
            return to_route($attempt ? 'simulation.take' : 'simulation.summary', $simulation);
        }

        return Inertia::render('result', [
            'simulation' => $this->summaryData($simulation),
            'metrics' => $attempt->result?->metrics,
            'scoring' => $simulation->configuration['scoring'] ?? null,
        ]);
    }

    public function review(Simulation $simulation)
    {
        Gate::authorize('view', $simulation);
        $attempt = $simulation->attempt;
        $wrongIds = $attempt?->result?->metrics['wrong_ids'] ?? [];
        if ($wrongIds === []) {
            return to_route('simulation.result', $simulation);
        }

        $answers = $attempt->answers()->whereIn('simulation_question_id', $wrongIds)->pluck('choice', 'simulation_question_id');

        return Inertia::render('review', [
            'simulation' => $this->summaryData($simulation),
            'questions' => $simulation->questions()->whereIn('simulation_questions.id', $wrongIds)->get()
                ->map(fn (SimulationQuestion $question) => [
                    'id' => $question->id,
                    'position' => $question->position,
                    ...Arr::only($question->snapshot, ['subject', 'topic', 'statement', 'options', 'correct', 'explanation']),
                    'choice' => $answers[$question->id],
                ]),
        ]);
    }

    public function history(Request $request)
    {
        return Inertia::render('history', ['rows' => $this->historyQuery($request)->get()->map($this->historyRow(...))]);
    }

    private function historyQuery(Request $request)
    {
        return Attempt::whereRelation('simulation', 'user_id', $request->user()->id)
            ->whereNotNull('submitted_at')->with(['simulation', 'result'])->latest('submitted_at')->latest('id');
    }

    private function historyRow(Attempt $attempt): array
    {
        return [
            ...$this->summaryData($attempt->simulation),
            'date' => $attempt->submitted_at->toIso8601String(),
            'percent' => $attempt->result?->metrics['percent'] ?? null,
        ];
    }

    private function summaryData(Simulation $simulation): array
    {
        return [
            'id' => $simulation->id,
            'total' => $simulation->total,
            'duration' => $simulation->duration,
            ...Arr::except($simulation->configuration, ['scoring']),
        ];
    }
}
