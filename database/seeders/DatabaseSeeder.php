<?php

namespace Database\Seeders;

use App\Models\Competition;
use App\Models\Notice;
use App\Models\Question;
use App\Models\Simulation;
use App\Models\Subject;
use App\Models\User;
use App\Services\AttemptService;
use App\Services\SimulationBuilder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        DB::transaction(function () {
            $candidate = User::firstOrCreate(['email' => 'candidato@prepai.test'], ['name' => 'Marina Costa', 'password' => 'PrepAI@2026']);
            User::firstOrCreate(['email' => 'iniciante@prepai.test'], ['name' => 'Lucas Almeida', 'password' => 'PrepAI@2026']);
            $admin = User::firstOrNew(['email' => 'admin@prepai.test']);
            if (! $admin->exists) {
                $admin->forceFill(['name' => 'Ana Ribeiro', 'password' => 'PrepAI@2026', 'role' => 'admin'])->save();
            }

            $pilot = $this->catalog('TJRN', 'Tribunal de Justiça do Rio Grande do Norte', 'Edital piloto · TJRN',
                'Analista Judiciário', 240, 80, [
                    'Direito Constitucional' => [
                        ['Princípios constitucionais', 'Um órgão adota critérios diferentes para pessoas em situações equivalentes sem apresentar justificativa. Que princípio é discutido nesse caso?', 'Igualdade.', 'Publicidade.', 'Segurança jurídica.', 'Separação de poderes.', 'A comparação entre situações equivalentes sem justificativa para a diferença coloca o princípio da igualdade em discussão.'],
                        ['Direitos fundamentais', 'Uma pessoa pede a correção de um dado errado sobre si em um registro mantido por entidade governamental. Qual é a finalidade principal desse pedido?', 'Retificar um dado pessoal.', 'Revisar uma penalidade de trânsito.', 'Pedir o sigilo integral dos documentos públicos.', 'Alterar o critério de um processo seletivo.', 'O pedido tem por objeto a informação pessoal da requerente que consta incorretamente do registro.'],
                        ['Organização do Estado', 'Uma equipe analisa a distribuição de atribuições entre União, estados, Distrito Federal e municípios. Qual conceito orienta esse estudo?', 'Organização federativa.', 'Hierarquia judiciária.', 'Processo legislativo interno.', 'Direito de petição.', 'A organização federativa trata da estrutura e da repartição de competências entre os entes federativos.'],
                        ['Separação de poderes', 'Em um debate sobre limites institucionais, uma estudante explica por que a concentração de funções estatais pode comprometer o controle recíproco. Qual tema ela estuda?', 'Separação de poderes.', 'Direito à informação.', 'Organização sindical.', 'Publicidade administrativa.', 'A separação de poderes está associada à distribuição de funções e a mecanismos de limitação recíproca.'],
                        ['Direitos fundamentais', 'Um grupo de pessoas se reúne pacificamente para manifestar uma opinião em espaço público. Qual direito é mais diretamente relacionado à reunião?', 'Liberdade de reunião.', 'Liberdade de associação profissional.', 'Direito de propriedade.', 'Inviolabilidade da correspondência.', 'A reunião pacífica de pessoas para uma finalidade comum remete à liberdade de reunião.'],
                        ['Organização do Estado', 'Ao descrever o município em uma federação, qual característica distingue autonomia de soberania?', 'A autonomia se exerce dentro da ordem constitucional.', 'O município pode deixar a federação unilateralmente.', 'A autonomia atribui ao município representação internacional soberana.', 'A autonomia impede qualquer controle jurisdicional.', 'A autonomia do ente federativo é exercida de acordo com as competências e limites constitucionais.'],
                    ],
                    'Direito Administrativo' => [
                        ['Atos administrativos', 'Em uma decisão, a autoridade registra os fatos e os fundamentos que orientaram sua conclusão. Qual elemento da comunicação da decisão esse registro representa?', 'Motivação.', 'Notificação.', 'Certificação.', 'Delegação.', 'A motivação explicita as razões de fato e de direito que sustentam a decisão.'],
                        ['Princípios administrativos', 'Uma gestora orienta a equipe a seguir os mesmos critérios objetivos no atendimento, independentemente de vínculos pessoais. Qual princípio ela busca aplicar mais diretamente?', 'Impessoalidade.', 'Continuidade.', 'Autotutela.', 'Especialidade.', 'A impessoalidade exige atuação desvinculada de interesses ou preferências pessoais.'],
                        ['Atos administrativos', 'O setor verifica se a pessoa que assinou um ato tinha atribuição para praticá-lo. Qual aspecto do ato está sendo analisado?', 'Competência.', 'Finalidade.', 'Objeto.', 'Motivo.', 'A competência corresponde à atribuição jurídica para a prática do ato.'],
                        ['Transparência', 'Uma equipe publica os horários, requisitos e canais de atendimento em local de fácil acesso aos usuários. Qual prática esse exemplo evidencia?', 'Transparência administrativa.', 'Delegação de competência.', 'Atuação disciplinar.', 'Controle hierárquico.', 'A publicação de informações facilita o acesso do público aos serviços e seus requisitos.'],
                        ['Serviços públicos', 'Um órgão documenta o tempo médio de atendimento e reorganiza a fila para reduzir espera sem perder qualidade. Qual princípio essa medida busca concretizar?', 'Eficiência.', 'Autotutela.', 'Especialidade.', 'Segurança jurídica.', 'O foco está no uso dos recursos e na melhoria dos resultados do atendimento.'],
                        ['Atos administrativos', 'Em uma análise de ato administrativo, a equipe identifica o efeito jurídico produzido pela decisão. Qual elemento ela está descrevendo?', 'Objeto.', 'Competência.', 'Forma.', 'Motivação.', 'O objeto se refere ao conteúdo ou efeito jurídico imediato do ato administrativo.'],
                    ],
                    'Processo Civil' => [
                        ['Contraditório', 'Ao receber um documento novo relevante para o julgamento, o juízo abre vista à outra parte. Que garantia essa providência concretiza?', 'Contraditório.', 'Coisa julgada.', 'Publicidade externa.', 'Competência territorial.', 'A parte pode conhecer o documento e manifestar-se antes que ele influencie a decisão.'],
                        ['Prova documental', 'Uma parte junta recibos para sustentar que pagou a quantia discutida no processo. Qual espécie de prova o exemplo apresenta?', 'Prova documental.', 'Prova testemunhal.', 'Inspeção judicial.', 'Prova pericial.', 'Os recibos são documentos apresentados para apoiar a alegação de pagamento.'],
                        ['Comunicação dos atos', 'Uma comunicação processual dá ao réu ciência de que foi chamado a integrar uma demanda. Qual ato tem essa finalidade?', 'Citação.', 'Contestação.', 'Sentença.', 'Alegações finais.', 'A citação é o ato de convocação para integrar a relação processual.'],
                        ['Decisões judiciais', 'Uma decisão apresenta o contexto da demanda, os fundamentos adotados e a solução dada ao pedido. Em qual parte se encontra a solução?', 'Dispositivo.', 'Relatório.', 'Identificação das partes.', 'Resumo da petição inicial.', 'O dispositivo reúne a conclusão da decisão e define a solução dada ao pedido.'],
                        ['Autocomposição', 'Durante uma sessão, as próprias partes constroem e aceitam uma proposta para encerrar o conflito. Qual característica identifica essa forma de solução?', 'A solução resulta do consenso entre as partes.', 'A solução decorre de decisão unilateral da testemunha.', 'O resultado exige que um terceiro imponha os termos.', 'A proposta precisa manter o conflito em aberto.', 'Na autocomposição, a solução é construída ou aceita pelas partes.'],
                        ['Tutela jurisdicional', 'Em um caso simulado, a parte alega urgência porque a demora pode comprometer a utilidade do provimento. Qual elemento ela busca demonstrar?', 'Perigo de dano ou risco ao resultado útil do processo.', 'Existência de coisa julgada.', 'Concordância da parte contrária.', 'Exclusividade da prova testemunhal.', 'A alegação relaciona o tempo de espera ao risco de dano ou perda de utilidade da medida.'],
                    ],
                ], 7);

            $this->catalog('TJSE', 'Tribunal de Justiça de Sergipe', 'Edital de estudo · TJSE',
                'Técnico Judiciário', 180, 60, [
                    'Direito Civil' => [
                        ['Obrigações', 'Duas pessoas combinam que uma deve entregar um bem específico à outra. Como se classifica a prestação principal?', 'Obrigação de dar.', 'Obrigação de não fazer.', 'Obrigação de tolerar.', 'Obrigação de prestar informação.', 'O conteúdo da prestação principal consiste em entregar um bem.'],
                        ['Responsabilidade civil', 'Ao examinar um pedido de reparação, a equipe pergunta se a conduta apontada produziu o prejuízo alegado. Qual elemento está sendo analisado?', 'Nexo causal.', 'Capacidade contratual.', 'Preço da prestação.', 'Forma do contrato.', 'O nexo causal conecta a conduta ao dano apontado.'],
                    ],
                    'Direito Penal' => [
                        ['Teoria do delito', 'Um grupo estuda se a conduta descrita corresponde à descrição abstrata de uma infração. Qual elemento está em análise?', 'Tipicidade.', 'Prescrição.', 'Dosimetria.', 'Competência territorial.', 'O exame da tipicidade compara a conduta com a descrição do tipo.'],
                        ['Legalidade', 'Em uma discussão conceitual, a turma pergunta se uma conduta poderia ser punida criminalmente sem lei anterior que a definisse como crime. Qual princípio é diretamente estudado?', 'Legalidade penal.', 'Publicidade processual.', 'Impessoalidade administrativa.', 'Intervenção do Ministério Público.', 'A legalidade penal exige lei anterior para definir o crime e cominar a pena.'],
                    ],
                ], 6);

            $this->history($candidate, $pilot);
        });
    }

    private function catalog(string $court, string $name, string $title, string $position, int $minutes, int $total, array $bank, int $variants): Notice
    {
        $paper = Question::where('seed_key', $court.'-draft')->first()?->referencePaper;
        if ($paper) {
            $notice = $paper->notice;
        } else {
            $competition = Competition::firstOrCreate(['court' => $court, 'name' => $name], ['demo' => true]);
            $notice = $competition->notices()->firstOrCreate(['title' => $title, 'year' => 2026], [
                'position' => $position, 'board' => 'Banca fictícia PrepAI', 'reference_minutes' => $minutes,
                'reference_total' => $total, 'scoring' => ['correct' => 1, 'wrong' => 0, 'blank' => 0],
            ]);
            $paper = $notice->referencePapers()->firstOrCreate(['title' => 'Caderno de questões demonstrativas'], [
                'source' => 'Banco autoral da demonstração PrepAI. Questões fictícias sem atribuição a prova ou banca real.',
            ]);
            $paper->questions()->firstOrCreate(['seed_key' => $court.'-draft'], ['statement' => 'Item demonstrativo com preenchimento pendente.']);
        }
        foreach ($bank as $name => $scenarios) {
            $subject = Subject::firstOrCreate(['name' => $name]);
            $notice->subjects()->syncWithoutDetaching([$subject->id]);
            foreach ($scenarios as $number => [$topic, $statement, $correct, $a, $b, $c, $explanation]) {
                for ($variant = 0; $variant < $variants; $variant++) {
                    $context = ['Exercício de fixação', 'Revisão de conceitos', 'Situação de estudo', 'Estudo dirigido', 'Prática jurídica', 'Leitura aplicada', 'Questão de revisão'];
                    $options = [$correct, $a, $b, $c];
                    $offset = ($number + $variant) % count($options);
                    $options = array_merge(array_slice($options, $offset), array_slice($options, 0, $offset));
                    $question = $paper->questions()->firstOrCreate(
                        ['seed_key' => $court.'-'.Str::slug($name).'-'.$number.'-'.$variant],
                        [
                            'subject_id' => $subject->id, 'topic' => $topic,
                            'statement' => $statement.($variant ? "\n\n".$context[$variant].'. Assinale a opção que melhor se aplica ao caso.' : ''),
                            'correct_position' => array_search($correct, $options, true) + 1,
                            'explanation' => $variant % 3 === 2 ? null : $explanation, 'active' => true,
                        ],
                    );
                    if ($question->wasRecentlyCreated) {
                        foreach ($options as $index => $body) {
                            $question->alternatives()->create(['position' => $index + 1, 'body' => $body]);
                        }
                    }
                }
            }
        }

        return $notice;
    }

    private function history(User $candidate, Notice $notice): void
    {
        $builder = app(SimulationBuilder::class);
        $service = app(AttemptService::class);
        $subjects = $notice->subjects()->pluck('subjects.id')->all();
        foreach ([['00000000-0000-4000-8000-000000000001', 12, 6], ['00000000-0000-4000-8000-000000000002', 8, 7], ['00000000-0000-4000-8000-000000000003', 3, 8]] as [$key, $days, $correct]) {
            if (Simulation::where('user_id', $candidate->id)->where('request_key', $key)->exists()) {
                continue;
            }

            $simulation = $builder->generate($candidate->id, $notice->id, $subjects, 10, $key);
            $simulation->forceFill(['created_at' => now()->subDays($days)])->save();
            $attempt = $service->start($simulation);
            foreach ($simulation->questions as $index => $question) {
                if ($index >= 9) {
                    break;
                }
                $snapshot = $question->snapshot;
                $choice = $index < $correct ? $snapshot['correct'] : collect($snapshot['options'])->firstWhere('position', '!=', $snapshot['correct'])['position'];
                $service->answer($simulation, $question->id, $choice);
            }
            $attempt->update(['started_at' => now()->subMinutes(8), 'ends_at' => now()->addMinutes(22)]);
            $attempt = $service->submit($simulation);
            $attempt->update([
                'started_at' => $attempt->started_at->subDays($days),
                'ends_at' => $attempt->ends_at->subDays($days),
                'submitted_at' => $attempt->submitted_at->subDays($days),
            ]);
        }
    }
}
