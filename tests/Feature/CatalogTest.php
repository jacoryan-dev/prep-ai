<?php

namespace Tests\Feature;

use App\Models\Alternative;
use App\Models\Competition;
use App\Models\Question;
use App\Models\ReferencePaper;
use App\Models\Simulation;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_admin_routes_are_protected_and_admin_inherits_candidate_routes(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $candidate = User::where('email', 'candidato@prepai.test')->firstOrFail();
        $this->actingAs($candidate)->get('/admin')->assertForbidden();
        $this->post('/admin/concursos', ['name' => 'Teste'])->assertForbidden();
        $this->actingAs($this->admin())->get('/historico')->assertOk();
        $this->get('/inicio')->assertOk();
        $this->get('/simulados/novo')->assertOk();
        $own = Simulation::where('user_id', $candidate->id)->firstOrFail();
        $this->get("/simulados/{$own->id}")->assertForbidden();
        $this->get("/simulados/{$own->id}/resultado")->assertForbidden();
    }

    public function test_admin_can_create_another_catalog_and_activate_only_complete_questions(): void
    {
        $this->actingAs($this->admin());
        $new = ['name' => 'Tribunal Alfa fictício', 'court' => 'TJALFA', 'demo' => true];
        $this->post('/admin/concursos', $new)->assertRedirect('/admin');
        $this->post('/admin/concursos', $new)->assertSessionHasErrors('name');
        $competition = Competition::where('court', 'TJALFA')->firstOrFail();
        $this->post('/admin/materias', ['name' => 'Rotinas de atendimento'])->assertRedirect('/admin');
        $subject = Subject::where('name', 'Rotinas de atendimento')->firstOrFail();

        $this->post("/admin/concursos/{$competition->id}/editais", [
            'title' => 'Edital Alfa', 'position' => 'Técnico', 'board' => 'Banca Alfa fictícia',
            'year' => 2026, 'reference_minutes' => 210, 'reference_total' => 60, 'subject_ids' => [$subject->id],
        ])->assertRedirect();
        $notice = $competition->notices()->firstOrFail();
        $this->post("/admin/editais/{$notice->id}/provas", ['title' => 'Caderno Alfa', 'source' => 'Material fictício Alfa'])->assertRedirect();
        $paper = $notice->referencePapers()->firstOrFail();
        $endpoint = "/admin/provas/{$paper->id}/questoes";

        $this->post($endpoint, ['active' => false, 'options' => []])->assertRedirect("/admin/provas/{$paper->id}");
        $draft = Question::whereBelongsTo($paper)->firstOrFail();
        $this->assertFalse($draft->active);
        $data = ['subject_id' => $subject->id, 'statement' => 'Exemplo de questão', 'options' => ['Alternativa A', 'Alternativa B'], 'correct_position' => 2, 'active' => true];
        $this->put("/admin/questoes/{$draft->id}", [...$data, 'correct_position' => 3])->assertSessionHasErrors('correct_position');
        $this->put("/admin/questoes/{$draft->id}", [...$data, 'subject_id' => Subject::whereKeyNot($subject->id)->first()->id])->assertSessionHasErrors('subject_id');
        $this->put("/admin/questoes/{$draft->id}", [...$data, 'statement' => ''])->assertSessionHasErrors('active');
        $this->put("/admin/questoes/{$draft->id}", $data)->assertRedirect("/admin/provas/{$paper->id}");
        $this->assertTrue($draft->fresh()->active);

        $candidate = User::where('email', 'iniciante@prepai.test')->firstOrFail();
        $params = http_build_query(['notice_id' => $notice->id, 'subject_ids' => [$subject->id]]);
        $this->actingAs($candidate)->getJson('/simulados/disponibilidade?'.$params)->assertOk()->assertJsonPath('count', 1);
        $this->actingAs($this->admin())->put("/admin/provas/{$paper->id}", ['title' => $paper->title, 'source' => ''])->assertRedirect();
        $this->assertFalse($draft->fresh()->active);
        $this->actingAs($candidate)->getJson('/simulados/disponibilidade?'.$params)->assertOk()->assertJsonPath('count', 0);
    }

    public function test_admin_can_delete_a_reference_paper_already_used_in_simulations(): void
    {
        $candidate = User::where('email', 'candidato@prepai.test')->firstOrFail();
        $simulation = Simulation::where('user_id', $candidate->id)->latest('id')->firstOrFail();
        $paper = ReferencePaper::where('title', 'Caderno de questões demonstrativas')
            ->whereRelation('notice', 'title', 'Edital piloto · TJRN')->firstOrFail();
        $this->assertTrue($simulation->questions()->whereIn('question_id', $paper->questions()->pluck('id'))->exists());

        $this->actingAs($candidate)->delete("/admin/provas/{$paper->id}")->assertForbidden();

        $this->actingAs($this->admin())->delete("/admin/provas/{$paper->id}")
            ->assertRedirect("/admin/editais/{$paper->notice_id}")->assertSessionHas('notice');

        $this->assertModelMissing($paper);
        $this->assertSame(0, Question::where('reference_paper_id', $paper->id)->count());
        $this->assertSame(0, Alternative::whereNotIn('question_id', Question::select('id'))->count());
        $this->assertSame(10, $simulation->questions()->whereNull('question_id')->count());
        $this->actingAs($candidate)->get("/simulados/{$simulation->id}/resultado")->assertOk();
        $this->actingAs($candidate)->get("/simulados/{$simulation->id}/revisao")->assertOk();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@prepai.test')->firstOrFail();
    }
}
