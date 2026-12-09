<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\Notice;
use App\Models\Question;
use App\Models\Simulation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SimulationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_generation_filters_by_edition_subject_origin_and_valid_answer_key(): void
    {
        $notice = $this->notice('TJRN');
        $other = $this->notice('TJSE');
        $this->actingAs($this->candidate());
        $this->postJson('/simulados', $this->configuration($notice, 5, [$other->subjects()->first()->id]))
            ->assertUnprocessable()->assertJsonValidationErrors('subject_ids');

        $subject = $notice->subjects()->first();
        $paper = $notice->referencePapers()->first();
        $keyless = $paper->questions()->whereBelongsTo($subject)->firstOrFail();
        $keyless->update(['correct_position' => null]);
        $draft = $paper->questions()->whereBelongsTo($subject)->whereKeyNot($keyless->id)->firstOrFail();
        $draft->update(['active' => false]);
        $sourceless = $notice->referencePapers()->create(['title' => 'Prova sem origem']);
        $item = $sourceless->questions()->create(['subject_id' => $subject->id, 'active' => true, 'statement' => 'Questão sem origem', 'correct_position' => 1]);
        $item->alternatives()->createMany([['position' => 1, 'body' => 'Opção A'], ['position' => 2, 'body' => 'Opção B']]);

        $simulation = $this->generate($notice, 40, [$subject->id]);
        $ids = $simulation->questions->pluck('question_id');
        $this->assertCount(40, $ids->unique());
        $this->assertSame(range(1, 40), $simulation->questions->pluck('position')->all());
        $this->assertSame(0, Question::whereIn('id', $ids)->where('reference_paper_id', '<>', $paper->id)->count());
        $this->assertSame(0, Question::whereIn('id', $ids)->where('subject_id', '<>', $subject->id)->count());
        $this->assertTrue($ids->intersect([$draft->id, $keyless->id, $item->id])->isEmpty());
    }

    public function test_last_generated_simulation_is_excluded_even_when_only_downloaded_and_generation_can_be_retried(): void
    {
        $notice = $this->notice('TJRN');
        $this->actingAs($this->candidate());
        $config = $this->configuration($notice, 5);
        $this->post('/simulados', $config)->assertRedirect();
        $first = Simulation::latest('id')->firstOrFail();
        $this->post('/simulados', $config)->assertRedirect(route('simulation.summary', $first));
        $this->get(route('simulation.pdf', $first))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertNull($first->attempt);
        $second = $this->generate($notice, 5);
        $this->assertTrue($first->questions->pluck('question_id')->intersect($second->questions->pluck('question_id'))->isEmpty());
        $this->assertSame(2, Simulation::where('user_id', $this->candidate()->id)->count());
    }

    public function test_insufficient_bank_returns_the_actual_count_without_creating_a_simulation(): void
    {
        $notice = $this->notice('TJSE');
        $this->actingAs($this->candidate());
        $params = $this->configuration($notice, 25);
        $this->getJson('/simulados/disponibilidade?'.http_build_query($params))->assertOk()->assertJsonPath('count', 24);
        $this->postJson('/simulados', $params)->assertUnprocessable()
            ->assertJsonPath('errors.total.0', 'Há 24 questão(ões) disponíveis para esta combinação. Ajuste a quantidade ou as matérias.');
        $this->assertSame(0, Simulation::where('user_id', $this->candidate()->id)->count());
    }

    public function test_proof_uses_a_snapshot_and_grades_correct_wrong_and_blank_only_once(): void
    {
        $this->actingAs($this->candidate());
        $notice = $this->notice('TJRN');
        $simulation = $this->generate($notice, 5);
        $this->assertSame(900, $simulation->duration);
        $path = '/simulados/'.$simulation->id;
        $this->post($path.'/iniciar')->assertRedirect($path.'/prova');
        $this->post($path.'/iniciar')->assertRedirect($path.'/prova');
        $this->assertDatabaseCount('attempts', 4);
        $this->get($path.'/prova')->assertInertia(fn (Assert $page) => $page
            ->component('take')->has('questions', 5)
            ->missing('questions.0.correct')->missing('questions.0.explanation')->missing('simulation.scoring'));
        [$first, $second, $third] = $simulation->questions->all();
        $this->putJson($path.'/resposta', ['question_id' => $first->id, 'choice' => 8])->assertUnprocessable();
        $this->putJson($path.'/resposta', ['question_id' => $first->id, 'choice' => $first->snapshot['correct']])->assertNoContent();
        $wrong = collect($second->snapshot['options'])->firstWhere('position', '!=', $second->snapshot['correct']);
        $this->putJson($path.'/resposta', ['question_id' => $second->id, 'choice' => $second->snapshot['correct']])->assertNoContent();
        $this->putJson($path.'/resposta', ['question_id' => $second->id, 'choice' => $wrong['position']])->assertNoContent();
        $this->putJson($path.'/resposta', ['question_id' => $third->id, 'choice' => 1])->assertNoContent();
        $this->putJson($path.'/resposta', ['question_id' => $third->id, 'choice' => null])->assertNoContent();

        Question::findOrFail($first->question_id)->update(['statement' => 'Enunciado alterado', 'correct_position' => null]);
        $notice->update(['scoring' => ['correct' => 9, 'wrong' => 0, 'blank' => 0]]);
        $this->get($path.'/prova')->assertInertia(fn (Assert $page) => $page->where('questions.0.statement', $first->snapshot['statement']));
        $this->post($path.'/entregar')->assertRedirect($path.'/resultado');
        $attempt = $simulation->attempt()->firstOrFail();
        $result = $attempt->result;
        $this->post($path.'/entregar')->assertRedirect($path.'/resultado');
        $this->assertSame($result->id, $attempt->fresh()->result->id);
        $this->assertSame(1, $result->metrics['correct']);
        $this->assertSame(1, $result->metrics['wrong']);
        $this->assertSame(3, $result->metrics['blank']);
        $this->assertEquals(1, $result->metrics['score']);
        $this->assertEquals(20, $result->metrics['percent']);
        $this->get($path.'/revisao')->assertInertia(fn (Assert $page) => $page
            ->component('review')->has('questions', 1)->where('questions.0.id', $second->id)->where('questions.0.choice', $wrong['position']));
    }

    public function test_server_blocks_edits_after_deadline_but_accepts_manual_submission(): void
    {
        $this->actingAs($this->candidate());
        $simulation = $this->generate($this->notice('TJRN'), 1);
        $path = '/simulados/'.$simulation->id;
        $this->post($path.'/iniciar')->assertRedirect();
        $this->travel(181)->seconds();
        $this->putJson($path.'/resposta', ['question_id' => $simulation->questions->first()->id, 'choice' => 1])->assertUnprocessable();
        $this->post($path.'/entregar')->assertRedirect($path.'/resultado');
        $this->assertSame(180, $simulation->attempt()->firstOrFail()->result->metrics['average_seconds']);
        $this->get($path.'/revisao')->assertRedirect($path.'/resultado');
    }

    public function test_submission_is_kept_when_the_key_or_scoring_is_unavailable(): void
    {
        $this->actingAs($this->candidate());
        $simulation = $this->generate($this->notice('TJRN'), 1);
        $question = $simulation->questions->first();
        $question->update(['snapshot' => [...$question->snapshot, 'correct' => null]]);
        $path = '/simulados/'.$simulation->id;
        $this->post($path.'/iniciar')->assertRedirect();
        $this->post($path.'/entregar')->assertRedirect($path.'/resultado');
        $attempt = $simulation->attempt()->firstOrFail();
        $this->assertNotNull($attempt->submitted_at);
        $this->assertSame('unavailable', $attempt->result->status);
        $this->get($path.'/resultado')->assertInertia(fn (Assert $page) => $page->where('metrics', null));
    }

    public function test_simulation_attempt_pdf_and_results_are_private(): void
    {
        $this->actingAs($this->candidate());
        $simulation = $this->generate($this->notice('TJRN'), 5);
        $path = '/simulados/'.$simulation->id;
        $this->post($path.'/iniciar')->assertRedirect();
        $this->actingAs(User::where('email', 'candidato@prepai.test')->firstOrFail());
        foreach (['', '/prova', '/resultado', '/revisao', '/pdf'] as $endpoint) {
            $this->get($path.$endpoint)->assertForbidden();
        }
        foreach (['/iniciar', '/entregar'] as $endpoint) {
            $this->post($path.$endpoint)->assertForbidden();
        }
        $this->putJson($path.'/resposta', ['question_id' => $simulation->questions->first()->id, 'choice' => null])->assertForbidden();
        $this->actingAs($this->candidate())->post($path.'/entregar')->assertRedirect();
        $this->actingAs(User::where('email', 'candidato@prepai.test')->firstOrFail())->get($path.'/resultado')->assertForbidden();
    }

    public function test_it_generates_and_corrects_100_questions(): void
    {
        $this->actingAs($this->candidate());
        $simulation = $this->generate($this->notice('TJRN'), 100);
        $this->assertCount(100, $simulation->questions);
        $path = '/simulados/'.$simulation->id;
        $this->post($path.'/iniciar')->assertRedirect($path.'/prova');
        $this->post($path.'/entregar')->assertRedirect($path.'/resultado');
        $this->assertSame(100, $simulation->attempt()->firstOrFail()->result->metrics['blank']);
    }

    public function test_admin_can_do_everything_a_candidate_does_with_their_own_simulations(): void
    {
        $admin = User::where('email', 'admin@prepai.test')->firstOrFail();
        $this->actingAs($admin);
        $notice = $this->notice('TJRN');
        $this->get('/simulados/novo')->assertOk();
        $this->getJson('/simulados/disponibilidade?'.http_build_query($this->configuration($notice, 5)))->assertOk();
        $this->post('/simulados', $this->configuration($notice, 5))->assertRedirect();
        $simulation = Simulation::where('user_id', $admin->id)->latest('id')->firstOrFail();
        $path = '/simulados/'.$simulation->id;

        $this->get($path)->assertOk();
        $this->get($path.'/pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->post($path.'/iniciar')->assertRedirect($path.'/prova');
        $this->get($path.'/prova')->assertOk();
        [$right, $wrong] = $simulation->questions->all();
        $this->putJson($path.'/resposta', ['question_id' => $right->id, 'choice' => $right->snapshot['correct']])->assertNoContent();
        $miss = collect($wrong->snapshot['options'])->firstWhere('position', '!=', $wrong->snapshot['correct'])['position'];
        $this->putJson($path.'/resposta', ['question_id' => $wrong->id, 'choice' => $miss])->assertNoContent();
        $this->post($path.'/entregar')->assertRedirect($path.'/resultado');
        $this->get($path.'/resultado')->assertOk();
        $this->get($path.'/revisao')->assertOk();
        $this->get('/historico')->assertInertia(fn (Assert $page) => $page->has('rows', 1));
        $this->get('/inicio')->assertOk();
        $this->get('/admin')->assertOk();

        $this->actingAs($this->candidate())->get($path)->assertForbidden();
    }

    private function candidate(): User
    {
        return User::where('email', 'iniciante@prepai.test')->firstOrFail();
    }

    private function notice(string $court): Notice
    {
        return Competition::where('court', $court)->firstOrFail()->notices()->firstOrFail();
    }

    private function configuration(Notice $notice, int $total, ?array $subjects = null): array
    {
        return [
            'notice_id' => $notice->id,
            'subject_ids' => $subjects ?? $notice->subjects()->pluck('subjects.id')->all(),
            'total' => $total,
            'request_key' => (string) Str::uuid(),
        ];
    }

    private function generate(Notice $notice, int $total, ?array $subjects = null): Simulation
    {
        $this->post('/simulados', $this->configuration($notice, $total, $subjects))->assertRedirect();

        return Simulation::where('user_id', $this->candidate()->id)->latest('id')->firstOrFail();
    }
}
