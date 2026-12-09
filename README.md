# PrepAI

Protótipo local de simulados para concursos jurídicos, desenvolvido para a validação com o cliente na disciplina IMD0503 — Levantamento e Modelagem de Requisitos, IMD/UFRN. O TJRN é a referência inicial da demonstração. Os editais, bancas, provas, questões e gabaritos do banco de demonstração são fictícios. O escopo foi extraído de [Prompt_Codex_Prototipo_PrepAI.md](Prompt_Codex_Prototipo_PrepAI.md). A especificação em PDF, o documento de visão e o diagrama Draw.io não estavam no workspace.

## Executar

Projeto único a partir do starter oficial [Laravel React Starter Kit](https://github.com/laravel/react-starter-kit). O fluxo usa Laravel 13.45, Fortify 1.44, Inertia 3 (servidor 3.8 e React 3.11), React 19.3, TypeScript 6.0, Vite 8.4, Tailwind CSS 4.3 e Dompdf 3.1. Os arquivos de lock fixam as versões completas.

O ambiente validado usa PHP 8.4.23 com PDO SQLite, Composer 2.11.1, Node 24.22.3 e npm 11.19.1. Para instalar em uma cópia nova:

```bash
composer install
npm ci
cp .env.example .env
php artisan key:generate
touch database/prepai-demo.sqlite
php artisan migrate --seed
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

Abra [PrepAI](http://127.0.0.1:8000). Os dados e as sessões da demo ficam no arquivo `database/prepai-demo.sqlite`. Preserve o `.env` e a chave da aplicação em instalações já configuradas. Para completar o banco de demonstração, execute `php artisan db:seed`. O seeder usa chaves estáveis para reaproveitar os registros existentes e roda em `local` ou `testing`.

Os comandos de preparação usados neste workspace foram `composer update --no-interaction --prefer-dist` e `npm install --no-audit --no-fund` para criar os locks, seguidos de `php artisan key:generate`, `php artisan migrate`, `php artisan db:seed` e `npm run build`. Para uma validação isolada, defina `DB_DATABASE` com o caminho absoluto de outro arquivo SQLite e inicie `php artisan serve --no-reload` com a mesma variável.

## Contas de demonstração

| Perfil | E-mail | Senha |
| --- | --- | --- |
| Candidata com histórico | `candidato@prepai.test` | `PrepAI@2026` |
| Candidato sem histórico | `iniciante@prepai.test` | `PrepAI@2026` |
| Administração | `admin@prepai.test` | `PrepAI@2026` |

O link de redefinição é registrado pelo transporte `MAIL_MAILER=log`. Na tela de login, selecione **Esqueci a senha**, envie um e-mail de demonstração e execute `rg -n 'reset-password' storage/logs/laravel.log | tail -10`. Abra a URL da versão em texto do último e-mail no navegador. Use o endereço de `APP_URL` no navegador para que o link aponte para o servidor correto. O link expira em 60 minutos e é invalidado quando usado.

## Roteiro de cinco minutos

1. **0:00–0:45** Entre como Marina. Mostre os resultados no painel e abra **Novo simulado**.
2. **0:45–1:40** Escolha o edital piloto TJRN, marque três matérias e confirme cinco questões. Mostre a quantidade elegível e o tempo estimado. Gere a prova e baixe o PDF. Abra a página do gabarito para usar como referência durante a apresentação.
3. **1:40–2:55** Inicie a prova, acerte a primeira questão, erre a segunda e deixe as demais em branco. Atualize a página após salvar uma resposta. Confira a seleção, o mapa e o relógio. Abra a confirmação, cancele e abra de novo para entregar.
4. **2:55–3:45** Confira nota, 20% de acertos e o desempenho por matéria. Abra **Revisar erros** e depois **Histórico**.
5. **3:45–5:00** Saia e entre como administradora. Abra **Catálogo → Edital piloto · TJRN → Caderno de questões demonstrativas**. Edite o primeiro rascunho, selecione Direito Administrativo, complete enunciado, duas alternativas e gabarito e ative a questão. Use a conta iniciante para conferir a disponibilidade dessa matéria antes e depois da ativação (42 e 43 questões no banco inicial).

## Rastreabilidade

| UC / RF | Tela ou rota | Como verificar |
| --- | --- | --- |
| UC01–03 · RF15–17 | `/register`, `/login`, `/forgot-password` | Crie uma conta, entre, solicite a recuperação, redefina a senha e saia. |
| UC04–07 · RF01–04 | `/simulados/novo` | Alterne editais, combine matérias, tente uma quantidade acima da disponibilidade e gere um simulado válido. Faça duas gerações consecutivas para verificar a exclusão do banco anterior. |
| UC08 · RF05 | `/simulados/{id}/pdf` | Baixe a prova e abra o gabarito em página separada. Outra conta recebe acesso negado. |
| UC10–12 · RF06–07 e RF18 | `/simulados/{id}/prova` | Selecione, troque e limpe respostas. Atualize a página. Valide relógio, mapa e confirmação de entrega. |
| UC13–14 · RF08–09 | `/simulados/{id}/resultado` | Entregue com acertos, erros e brancos. Confira nota, critérios e recortes por matéria e assunto. |
| UC15 · RF10 | `/simulados/{id}/revisao` | Confira apenas as questões erradas, com a escolha, o gabarito e a explicação, quando cadastrada. |
| UC16 · RF14 | `/historico` | Abra resultados anteriores, compare os percentuais em ordem cronológica e verifique o estado inicial com a conta iniciante. |
| UC17–18 · RF12 | `/admin` | Cadastre outro concurso, edital e prova. Vincule matérias, preencha o tempo e ative uma questão com origem e gabarito. |

## Regras e decisões para validar

- **Banco e seleção.** RN1 usa questões ativas do edital e das matérias, com origem identificada, enunciado, alternativas e gabarito próprio. RN3 exclui as questões do último simulado gerado, inclusive quando o candidato apenas baixou o PDF. O TJRN tem 126 itens elegíveis distribuídos em três matérias, incluindo variações de cenários autorais para exercitar a geração de 100 questões. Há um segundo edital, de referência TJSE, com outras matérias e itens.
- **Registro.** Cada simulado guarda o edital, as matérias, a ordem, os enunciados, as alternativas, as explicações e o critério de correção utilizados. Há uma tentativa por simulado. O SQLite inicia transações de gravação em modo `IMMEDIATE` para serializar as operações concorrentes e as restrições do banco asseguram unicidade de itens, respostas e resultados.
- **Relógio.** A RN4 usa a duração de referência dividida pelo total de questões de referência, multiplicada pelo número de questões selecionadas e arredondada ao segundo, com mínimo de um segundo. O relógio continua com o navegador fechado e opera sem pausa ou ajuste manual. Ao chegar a zero, a edição é bloqueada no servidor e a entrega continua manual. Confirme esse comportamento e a forma de calcular a duração com o cliente.
- **Correção e análise.** A pontuação demonstrativa é 1 por acerto e 0 por erro ou branco. O tempo médio estimado divide o tempo decorrido até a entrega, limitado ao prazo, pela quantidade total. Confirme os pesos, critérios de correção, métricas exibidas e profundidade das explicações.
- **Origem e PDF.** Confirme edital, provas, gabaritos, fontes autorizadas, forma de atribuição e o formato final do PDF. O caderno deste protótipo usa A4 e abre o gabarito em página separada.
- **Evolução.** UC09 (adaptativo), UC19–22 (geração inédita, qualidade e curadoria de IA, incluindo RN2 e RNF02), UC23–25 (plano individual e licenças institucionais, incluindo RN5). UC26–31 (métricas institucionais e moderação) aguardam validação.

## Testes e critérios de aceite

```bash
php artisan test --compact
npm run types:check
npm run build
```

A suíte usa SQLite em memória e cobre cadastro, autenticação, redefinição de senha, filtros, banco insuficiente, exclusão do último gerado, preservação dos dados da prova, bloqueio após o prazo, entrega repetida, correção, privacidade entre contas e a herança de permissões (o administrador realiza todos os casos de uso do candidato, além dos seus).

| Critério | Verificação observada |
| --- | --- |
| RNF01 · Geração em até 15 s | **66 ms** do clique até o resumo de um simulado TJRN com 100 questões, usando as três matérias. |
| RNF03 · Responsividade | Jornada em Chrome headless com viewport de 1440 px e prova a 390 px. Conferi navegação com teclado e toque, o acesso ao mapa com o relógio visível e a ausência de rolagem horizontal. |
| RNF04 · Privacidade | As rotas de tentativa, entrega, PDF, resultado e revisão recusaram acesso por outra conta. A área administrativa exigiu o perfil correspondente. |
| RNF05 · PDF A4 | PDF de cinco questões aberto e conferido visualmente. PDFKit confirmou 595,28 × 841,89 pt em todas as páginas dos cadernos de cinco e de 100 questões e extraiu todos os itens do gabarito, que começa em página própria. |
| RNF06 · Catálogo extensível | Teste de integração cadastrou tribunal, banca e edital fictícios sem alterar a lógica. No navegador, a ativação de uma questão elevou a disponibilidade da matéria de 42 para 43. |
| RNF07 · Correção em menos de 3 s | **71 ms** da confirmação até a nota de um simulado de 100 questões com 70 acertos, 20 erros e dez brancos. |

Medições de uma execução local em macOS 27.2.1 (arm64), PHP 8.4.23, SQLite 3.45.2 em disco, build de produção do Vite e Chrome headless controlado pelo Playwright. O fluxo de cinco questões levou 58 ms para gerar e 62 ms para entregar, medidos do clique até a navegação. A automação usou uma cópia isolada do banco de demonstração.
