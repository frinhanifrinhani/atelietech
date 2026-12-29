# Correcoes Pos-QA - Modulos 01 a 08

> Registro histórico de QA: as verificações de etapas e Kanban de projetos refletem o modelo anterior. Consulte os módulos atuais de [Projetos](../modules/03-projetos.md) e [Tarefas](../modules/07-tarefas.md).

Data: 2026-09-16
Escopo: correcoes dos achados do QA formal dos modulos 01 a 08.
Modulo 09: nao iniciado.

## Baseline inicial

- `git status --short`: repositorio ja continha alteracoes pendentes antes desta rodada, incluindo Modulo 08/Subtarefas e ajustes de frontend/backend.
- `php artisan migrate:status`: todas as migrations anteriores estavam `Ran`; `2026_09_16_000001_create_task_code_sequence` ainda nao existia.
- `php artisan route:list --path=v1`: 66 rotas listadas; nenhuma rota funcional de Ciclos.
- `php artisan test`: falhou com 88 testes, 86 aprovados e 2 falhas em `ProjectManagementTest` por expectativa antiga de `403` para Desenvolvedor em `GET /v1/projects` e `GET /v1/projects/kanban`.
- `npm test`: passou com 13 arquivos e 52 testes apos execucao com permissao de escrita para temporarios do Vite.
- `npm run build`: passou.
- Lint: nao havia script `lint` configurado em `backend/composer.json` ou `frontend/package.json`.

## Correcoes aplicadas

- `projects.view` foi mantido para Desenvolvedor e os testes foram alinhados para permitir visualizacao de lista/Kanban de Projetos, preservando `403` para criacao, edicao, movimentacao, start iteration e exclusao.
- `ProjectService::activeClient` agora exige Cliente `CLIENT / ATIVO` para criacao de Projeto e troca de `client_id` em edicao.
- Frontend de criacao/edicao/modal Kanban passou a carregar apenas clientes ativos como novas opcoes de vinculo, preservando o cliente historico ja vinculado quando necessario.
- `TaskRepository::nextTaskCode()` deixou de usar `MAX(id)+1`; em PostgreSQL usa `atelie_task_code_seq`, e nos testes/ambientes sem PostgreSQL usa contador transacional `task_code_counters`.
- Migration incremental criada: `backend/database/migrations/2026_09_16_000001_create_task_code_sequence.php`.
- RN22 recebeu teste com tarefa finalizada e subtarefa pendente, garantindo que subtarefas nao participam diretamente da contagem.
- Documentacao atualizada para oficializar `projects.view` do Desenvolvedor, Cliente ativo obrigatorio para novo vinculo, `/v1` como prefixo operacional e decisao de `task_code` por sequence/contador.

## Arquivos alterados nesta rodada

Backend:

- `backend/app/Repositories/TaskRepository.php`
- `backend/app/Services/ProjectService.php`
- `backend/database/migrations/2026_09_16_000001_create_task_code_sequence.php`
- `backend/tests/Feature/ProjectManagementTest.php`
- `backend/tests/Feature/TaskManagementTest.php`

Frontend:

- `frontend/src/views/projects/ProjectCreateView.vue`
- `frontend/src/views/projects/ProjectEditView.vue`
- `frontend/src/views/projects/ProjectKanbanView.vue`
- `frontend/tests/unit/ProjectKanbanView.test.js`
- `frontend/tests/unit/ProjectListView.test.js`

Documentacao:

- `docs/01-especificacao-mvp.md`
- `docs/03-decisoes-arquiteturais-regras-complementares.md`
- `docs/modules/03-projetos.md`
- `docs/modules/04-configuracao-processo.md`
- `docs/modules/05-kanban-processo.md`
- `docs/modules/07-tarefas.md`
- `docs/qa/correcoes-qa-modulos-01-a-08.md`

## Mapa dos achados

| ID | Situacao anterior | Correcao | Teste | Resultado |
| --- | --- | --- | --- | --- |
| QA-001 | Testes esperavam `403` para Desenvolvedor em visualizacao de Projetos, mas matriz dava `projects.view`. | Mantida permissao e testes atualizados para `200` em visualizacao, com `403` em operacoes nao concedidas. | `ProjectManagementTest`; `ProjectListView.test.js`; `ProjectKanbanView.test.js`. | CORRIGIDO |
| QA-002 | `task_code` usava `MAX(id)+1`. | Criada sequence PostgreSQL `atelie_task_code_seq` e fallback por contador transacional. | `TaskManagementTest::test_task_code_generation_uses_counter_sequence_format_and_existing_counter_state`. | CORRIGIDO |
| QA-003 | Warning de `.phpunit.result.cache` em execucao sem permissao de escrita. | Verificado que o cache e ignorado pelo Git e que a suite roda sem warning quando executada com permissao normal do projeto. Nenhuma alteracao de producao aplicada. | `php artisan test` final sem warning. | MITIGADO |
| QA-004 | `$fillable` amplo em Models. | Revisado; protecao mantida em FormRequests/Services. Testes negativos de campos estruturais preservados/ampliados. | `ProjectManagementTest`, `TaskManagementTest`, `SubtaskManagementTest` na suite completa. | MITIGADO |
| SPEC-001 | Ambiguidade sobre Desenvolvedor possuir `projects.view`. | Decisao oficializada: Desenvolvedor possui `projects.view` para contexto de Tarefas. | Backend e frontend de projetos. | RESOLVIDO POR DECISAO |
| SPEC-002 | Ambiguidade sobre Cliente inativo receber Projeto. | Cliente inativo nao pode receber novo Projeto nem ser novo `client_id`; vinculos historicos permanecem. | Novos testes em `ProjectManagementTest`. | RESOLVIDO POR DECISAO |
| SPEC-003 | Referencias operacionais a `/api` apesar de prefixo real `/v1`. | Mantido `/v1`; doc operacional atualizada. Relatorio QA original preservado como fotografia historica. | `route:list --path=v1`. | RESOLVIDO POR DECISAO |
| TEST-001 | Faltava cobertura de Cliente inativo. | Adicionados testes de criacao, soft delete, update e vinculo historico. | `ProjectManagementTest`. | CORRIGIDO |
| TEST-002 | Faltava cobertura da nova estrategia de `task_code`. | Adicionado teste de formato, unicidade e estado existente do contador. | `TaskManagementTest`. | CORRIGIDO |
| TEST-003 | RN22 precisava de cenarios mais explicitos. | Ampliado teste para ignorar iteracao antiga, outra etapa, raia final e subtarefa pendente. | `TaskManagementTest`. | CORRIGIDO |
| TEST-004 | Prefixo API. | Nao criado teste artificial de string; validado por rotas reais e documentacao. | `php artisan route:list --path=v1`. | NAO APLICAVEL |
| TEST-005 | Frontend precisava cobrir `projects.view`. | Adicionado teste de listagem para Desenvolvedor sem acoes nao concedidas e reforco no Kanban somente leitura. | `ProjectListView.test.js`; `ProjectKanbanView.test.js`. | CORRIGIDO |
| TEST-006 | Campos estruturais. | Testes negativos existentes preservados e regressao completa confirmou protecoes. | Suite backend completa. | MITIGADO |

## Decisoes funcionais consolidadas

- Desenvolvedor possui `projects.view`.
- `projects.view` permite visualizar lista, detalhe e Kanban de Projetos, sem conceder criacao, edicao, exclusao, inativacao ou movimentacao.
- Cliente `CLIENT / ATIVO` e obrigatorio para novo Projeto e para troca de `client_id`.
- Cliente `CLIENT / INATIVO` permanece em vinculos historicos e consultas, sem afetar automaticamente Projetos existentes.
- Prefixo oficial da API permanece `/v1`.
- `task_code` aceita lacunas numericas; requisito e unicidade e seguranca concorrente.
- Subtarefas continuam fora da RN22.
- Ciclos nao foram reintroduzidos.

## Regressao final

- `php artisan migrate:status`: todas as migrations `Ran`, incluindo `2026_09_16_000001_create_task_code_sequence` no batch 3.
- `php artisan route:list --path=v1`: 66 rotas listadas; nenhuma rota funcional de Ciclos.
- `php artisan test`: passou com 91 testes, 91 aprovados, 794 assertions, 0 failures, 0 errors.
- `npm test`: passou com 14 arquivos, 53 testes, 0 failures.
- `npm run build`: passou; bundle gerado em `dist`.
- Warnings remanescentes: nenhum warning relevante nos comandos finais. `git diff --stat` exibiu avisos de normalizacao CRLF/LF do Git, sem falha de teste/build.

## Confirmacoes

- Nenhum dado existente foi apagado.
- Nenhum comando destrutivo foi executado.
- Nao houve `migrate:fresh`, `migrate:reset`, `db:wipe` ou rollback.
- Nao houve commit.
- Nao houve push.
- Ciclos nao foram reintroduzidos.
- Modulo 09 - Anexos nao foi iniciado.
