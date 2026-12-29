# QA Completo do Atelie Tech - Modulos 01 a 08

> Registro histórico de QA: as verificações de etapas e Kanban de projetos refletem o modelo anterior. Consulte os módulos atuais de [Projetos](../modules/03-projetos.md) e [Tarefas](../modules/07-tarefas.md).

Data da execucao: 2026-09-16
Escopo: Modulos 01 a 08 do MVP Atelie Tech
Modo de trabalho: auditoria QA somente leitura de codigo funcional

## 1. Resumo executivo

O sistema esta majoritariamente coerente com a arquitetura documentada para os modulos 01 a 08: autenticacao por Sanctum, autorizacao por permissoes efetivas, status centralizados, clientes, projetos com iteracao atual, configuracao de etapas, Kanban de projetos, fluxo configuravel de tarefas, tarefas com Kanban contextual, RN22 real e subtarefas acopladas ao detalhe da tarefa.

O principal bloqueador de qualidade encontrado e a suite backend falhando em 2 testes de autorizacao de Projetos. A implementacao e a documentacao atual concedem `projects.view` ao perfil `desenvolvedor`, enquanto `ProjectManagementTest` ainda espera `403` para listagem e Kanban de projetos. Isso exige decisao funcional e alinhamento entre matriz, testes e comportamento.

Nao foram identificados indicios de ciclo ativo no fluxo operacional atual. Os residuos de `cycles` aparecem como migracoes historicas e limpeza no seeder, alem de referencias documentais de substituicao arquitetural.

## 2. Artefatos analisados

Documentacao analisada:

- `docs/01-especificacao-mvp.md`
- `docs/02-modelo-dados.md`
- `docs/03-decisoes-arquiteturais-regras-complementares.md`
- `docs/modules/01-autenticacao-usuarios.md`
- `docs/modules/01-frontend-autenticacao-usuarios.md`
- `docs/modules/02-clientes.md`
- `docs/modules/03-projetos.md`
- `docs/modules/04-configuracao-processo.md`
- `docs/modules/05-ciclos.md`
- `docs/modules/05-kanban-processo.md`
- `docs/modules/06-configuracao-fluxo-tarefas.md`
- `docs/modules/07-tarefas.md`
- `docs/modules/08-subtarefas.md`

Codigo analisado por amostragem dirigida:

- `backend/routes/api.php`
- `backend/bootstrap/app.php`
- Controllers, Requests, Resources, Services e Repositories dos modulos 01 a 08
- Models `User`, `Client`, `Project`, `ProcessStage`, `TaskWorkflowStage`, `Task`, `Subtask`, `Status`
- Migrations e seeders relacionados a status, permissoes, clientes, projetos, etapas, tarefas e subtarefas
- Testes backend em `backend/tests/Feature`
- Testes frontend em `frontend/tests/unit`
- Fluxos frontend principais em `frontend/src/views`, `frontend/src/components`, `frontend/src/services` e `frontend/src/router`

## 3. Comandos executados e resultados

| Comando | Resultado |
| --- | --- |
| `git status --short` | Repositorio ja estava com alteracoes pendentes antes desta auditoria. Nenhuma alteracao funcional foi feita por este QA. |
| `php artisan migrate:status` | Sucesso. Todas as migrations listadas estavam com status `Ran`; sem migrations pendentes. |
| `php artisan route:list --path=api` | Falhou sem rotas correspondentes: a aplicacao usa prefixo `v1`, nao `api`. |
| `php artisan route:list --path=v1` | Sucesso. Foram listadas 66 rotas sob `/v1`, incluindo auth, users, clients, projects, process-stages, task-workflow-stages, tasks e subtasks. |
| `php artisan test` | Falhou: 88 testes, 86 passaram, 2 falharam. Tambem houve warning de escrita do `.phpunit.result.cache` por permissao. |
| `npm test` | Sucesso: 13 arquivos de teste, 52 testes passaram. |
| `npm run build` | Sucesso. Build Vite gerado sem warnings bloqueantes. |
| Lint | Nao executado: nao ha script `lint` em `frontend/package.json` nem script equivalente em `backend/composer.json`. |

## 4. Resultado dos testes backend

Suite backend:

- Total: 88 testes
- Passaram: 86
- Falharam: 2
- Falhas: `ProjectManagementTest`

Falhas observadas:

1. `Tests\Feature\ProjectManagementTest::test_project_authorization_rules_are_enforced`
   - Esperado: `403`
   - Recebido: `200`
   - Endpoint: `GET /v1/projects`
   - Usuario: `desenvolvedor`

2. `Tests\Feature\ProjectManagementTest::test_project_kanban_endpoint_returns_active_stages_filtered_projects_and_authorization`
   - Esperado: `403`
   - Recebido: `200`
   - Endpoint: `GET /v1/projects/kanban`
   - Usuario: `desenvolvedor`

Causa provavel: `RolePermissionSeeder` concede `projects.view` ao perfil `desenvolvedor`, e as rotas de listagem/Kanban de projetos exigem `permission:projects.view`. Portanto, o `200` e coerente com a matriz atual, mas incoerente com esses testes.

## 5. Resultado dos testes frontend

Suite frontend:

- Total: 13 arquivos de teste
- Total: 52 testes
- Resultado: passou

Arquivos presentes:

- `authStore.test.js`
- `DashboardView.test.js`
- `dateUtils.test.js`
- `documentUtils.test.js`
- `processStageService.test.js`
- `ProjectDetailTasks.test.js`
- `ProjectKanbanView.test.js`
- `projectService.test.js`
- `routerMeta.test.js`
- `subtaskService.test.js`
- `taskService.test.js`
- `TaskWorkflowStageListView.test.js`
- `taskWorkflowStageService.test.js`

## 6. Migrations e banco

`php artisan migrate:status` mostrou todas as migrations como `Ran`, incluindo:

- usuarios, cache, jobs e tokens pessoais
- `must_change_password`
- status, clientes e audit logs
- projetos e etapas de processo
- migracoes historicas de cycles e substituicao por iteracoes de projeto
- workflow de tarefas
- tabelas de tarefas
- tabelas de subtarefas

Nao foram executados comandos destrutivos de banco. Nao foram usados `migrate:fresh`, `db:wipe`, rollback ou similares.

## 7. Rotas e prefixo API

A aplicacao esta configurada com `apiPrefix: 'v1'` em `bootstrap/app.php`.

Consequencias:

- `/v1/...` e o prefixo real em execucao.
- `php artisan route:list --path=api` nao encontra rotas.
- `php artisan route:list --path=v1` lista as rotas esperadas.

Nao ha evidencia de rotas ativas de `cycles`.

## 8. Modulo 01 - Autenticacao, usuarios, papeis e permissoes

Status QA: aprovado com ressalva de matriz/teste em Projetos.

Pontos conformes:

- Login valida senha com `Hash::check`.
- Usuario inativo nao autentica.
- Logout remove token atual.
- Troca de senha revoga tokens antigos e emite novo token.
- Primeiro acesso usa token do broker de senha, invalida token apos uso e revoga tokens antigos.
- Cadastro administrativo gera senha inicial interna, salva hash e envia link de primeiro acesso.
- Resposta de criacao nao retorna senha nem token de primeiro acesso.
- Autorizacao usa permissoes, nao nome exibido do perfil.

Ressalva:

- A matriz atual documenta `projects.view` para `desenvolvedor`; dois testes backend ainda esperam negacao nesse ponto.

## 9. Modulo 02 - Clientes

Status QA: sem bloqueadores encontrados na auditoria estatica/dinamica executada.

Pontos conformes:

- Uso de status centralizado `CLIENT`.
- Busca usa bindings em `whereRaw`, sem interpolacao SQL direta insegura.
- Ordenacao usa allowlist de campos.
- Soft delete e status funcional coexistem.
- Testes backend de clientes passaram dentro da suite parcial, apesar da suite global falhar em Projetos.

Lacuna observada para decisao:

- A regra de associar projeto a cliente inativo nao esta explicitamente fechada na auditoria. O metodo chamado `activeClient` valida existencia, mas nao valida status ativo do cliente.

## 10. Modulo 03 - Projetos

Status QA: possui o principal bloqueador da auditoria.

Pontos conformes:

- Criacao define `PROJECT / ATIVO`, etapa inicial ativa e `iteration_number = 1`.
- Payload de criacao proibe `status_id`, `current_process_stage_id` e `iteration_number`.
- Movimentacao usa transacao, bloqueio pessimista do projeto, etapa destino ativa e auditoria.
- Nova iteracao bloqueia projetos cancelados, inativos e removidos logicamente.
- Kanban de projetos usa etapas ativas e filtros.

Problema principal:

- Inconsistencia entre teste e matriz: `desenvolvedor` tem `projects.view`, mas `ProjectManagementTest` espera `403` para listagem e Kanban.

Risco/lacuna:

- `ProjectService::activeClient` nao confirma se o cliente esta `CLIENT / ATIVO`; apenas rejeita cliente inexistente/soft-deleted pela query padrao.

## 11. Modulo 04 - Configuracao do processo

Status QA: sem bloqueadores encontrados.

Pontos conformes:

- Etapas usam ordenacao por `sort_order, id`.
- Movimentacao de projeto exige etapa destino ativa.
- Etapa inativa nao aparece como destino valido.
- Integracao com RN22 depende de `require_completed_tasks` na etapa de origem.

## 12. Modulo 05 - Kanban de processo e residuos de ciclos

Status QA: Kanban atual coerente; ciclos aparecem como historico/legado.

Evidencias de residuos:

- Migrations historicas ainda incluem criacao de `cycles` e `cycle_stage_movements`.
- Migration `replace_cycles_with_project_iterations` remove estruturas antigas e troca o desenho por `iteration_number` no projeto.
- `RolePermissionSeeder` remove permissoes antigas `cycles.%`.
- Documentos registram que nao ha `cycle_id` em tarefas e que ciclos foram substituidos.

Nao foram encontrados componentes/rotas funcionais ativos de ciclos no backend/frontend atual.

## 13. Modulo 06 - Configuracao do fluxo de tarefas

Status QA: sem bloqueadores encontrados.

Pontos conformes:

- Raias usam `task_workflow_stages`, separadas de `process_stages`.
- Existe controle de raia inicial e raias finais.
- Raia final aponta para `final_status_id`.
- Inativacao de raia nao final em uso e bloqueada por tarefas posicionadas nela, conforme documentacao do Modulo 07.

## 14. Modulo 07 - Tarefas, Kanban de tarefas e RN22

Status QA: RN22 implementada; risco de concorrencia no codigo da tarefa.

Pontos conformes:

- Criacao de tarefa usa projeto ativo, etapa atual, iteracao atual, raia inicial ativa e status `TASK / ABERTA`.
- Requests proibem campos estruturais como `process_stage_id`, `iteration_number`, `current_workflow_stage_id`, `status_id` e datas controladas.
- Responsavel e colaboradores aceitam usuarios ativos e removem sobreposicao entre responsavel e colaborador.
- Kanban contextual de tarefas usa raias ativas e tarefas do projeto, por padrao na iteracao/etapa atual.
- Movimentacao sincroniza status e datas a partir de raia final/nao final.

RN22:

- `ProjectService::moveStage` chama `TaskRepository::pendingCountForProjectStage`.
- Conta tarefas do projeto na iteracao atual e etapa de origem.
- Considera pendente tarefa em raia cujo `is_final = false`.
- Se `require_completed_tasks = true`, bloqueia a movimentacao.
- Se `require_completed_tasks = false`, exige justificativa quando ha pendencias.
- Registra `pending_tasks_count` e `pending_tasks_justification` no historico.

Risco:

- `TaskRepository::nextTaskCode()` usa `max(id) + 1`. Em criacoes concorrentes, duas transacoes podem tentar o mesmo `TASK-00000N`; a unique constraint protege o banco, mas o usuario pode receber erro tecnico em vez de retry/erro funcional tratado.

## 15. Modulo 08 - Subtarefas

Status QA: coerente com a documentacao analisada.

Pontos conformes:

- Subtarefa pertence obrigatoriamente a uma tarefa.
- Nao ha Kanban proprio, workflow proprio ou tela global de subtarefas.
- Status centralizados `SUBTASK / PENDENTE`, `SUBTASK / CONCLUIDA`, `SUBTASK / CANCELADA`.
- Criacao usa tarefa da rota e nao aceita `task_id` no payload.
- Updates comuns proibem `task_id`, `status_id`, `responsible_user_id`, colaboradores, `completed_at` e `created_by_user_id`.
- Concluir, cancelar e reabrir usam `subtasks.update` conforme decisao MVP.
- Operacoes em subtarefas nao alteram automaticamente status, raia, `started_at` ou `completed_at` da tarefa pai.
- Subtarefas nao participam diretamente da RN22.

## 16. Seguranca

Autenticacao: OK

- Sanctum usado para rotas internas.
- Usuario inativo bloqueado no login.
- Troca de senha revoga tokens.
- Primeiro acesso valida token via broker.

Autorizacao: ATENCAO

- Middleware de permissao esta aplicado nas rotas de dominio.
- O problema e a inconsistencia entre matriz vigente e testes de Projeto para `desenvolvedor`.

Mass assignment: OK com ressalva

- FormRequests e Services filtram/proibem campos estruturais nos fluxos auditados.
- Ressalva tecnica: alguns Models possuem `$fillable` amplo para campos internos; a seguranca depende das camadas de Request/Service e deve continuar sendo preservada em novos endpoints.

SQL Injection: OK

- Buscas com `whereRaw` usam bindings.
- Ordenacoes dinamicas usam allowlists nos repositories auditados.

XSS: OK na busca estatica

- Nao foram encontrados usos de `v-html` na busca executada.

Dados sensiveis: OK

- Senhas nao sao retornadas em resources.
- Primeiro acesso envia link, nao senha em claro.
- Token aparece dentro da URL do fluxo de primeiro acesso, conforme desenho documentado.

Exposicao de erros: ATENCAO baixa

- A suite backend emitiu warning de permissao ao escrever `.phpunit.result.cache`, o que polui a saida de CI/local, embora nao seja vazamento funcional de producao.

## 17. Performance e concorrencia

Pontos positivos:

- Listagens principais usam paginacao.
- Filtros de busca usam queries com binds.
- Ordenacoes possuem campos controlados.
- Kanbans carregam relacoes e ordenacoes deterministicas.

Riscos:

- Geracao de `task_code` por `max(id) + 1` e sensivel a concorrencia.
- Kanbans com muitos projetos/tarefas podem crescer em payload; nao foi feito teste de carga nesta auditoria.

## 18. Achados classificados

| ID | Severidade | Area | Descricao | Evidencia | Recomendacao QA |
| --- | --- | --- | --- | --- | --- |
| QA-001 | Alta | Projetos / Permissoes | Suite backend falha porque `desenvolvedor` recebe `200` em listagem/Kanban de projetos, mas testes esperam `403`. | `RolePermissionSeeder` concede `projects.view`; rotas exigem `permission:projects.view`; `ProjectManagementTest` espera forbidden. | Decidir regra oficial e alinhar seeder, docs e testes. |
| QA-002 | Media | Tarefas / Concorrencia | `task_code` gerado por `max(id) + 1` pode colidir sob concorrencia. | `TaskRepository::nextTaskCode()`. | Usar sequencia/contador transacional/retry tratado. |
| QA-003 | Baixa | Ambiente de testes | `php artisan test` gera warning de permissao ao escrever `.phpunit.result.cache`. | Warning `file_put_contents(... .phpunit.result.cache): Permission denied`. | Ajustar permissao/local do cache PHPUnit ou ignorar cache no ambiente. |
| QA-004 | Melhoria | Mass assignment | Models possuem `$fillable` com campos internos, embora Requests/Services filtrem corretamente os fluxos atuais. | Models `Task`, `Subtask`, `Project`. | Manter novos endpoints obrigatoriamente passando por Requests/Services; considerar fillable mais restrito se viavel. |

## 19. Lacunas de especificacao

| ID | Area | Lacuna | Impacto |
| --- | --- | --- | --- |
| SPEC-001 | Permissoes de Projetos | Definir de forma final se `desenvolvedor` deve ou nao possuir `projects.view`. | Hoje docs/seeder dizem sim; testes de Projeto dizem nao. |
| SPEC-002 | Projeto x Cliente inativo | Definir se cliente `CLIENT / INATIVO` pode receber novo projeto ou ser associado em update. | O metodo `activeClient` nao valida status ativo, apesar do nome sugerir essa regra. |
| SPEC-003 | Prefixo de API | Padronizar referencias operacionais a `/v1` quando comandos/scripts citarem `/api`. | `route:list --path=api` nao encontra rotas; prefixo real e `/v1`. |

## 20. Lacunas de cobertura de testes

| ID | Area | Lacuna sugerida |
| --- | --- | --- |
| TEST-001 | Projetos | Testar explicitamente criacao/update de projeto com cliente inativo, assim que a regra for decidida. |
| TEST-002 | Tarefas | Testar concorrencia ou retry de geracao de `task_code`. |
| TEST-003 | RN22 | Ampliar casos com tarefas de iteracoes anteriores, tarefas em outra etapa e subtarefas concluidas/pendentes para garantir que nao interferem. |
| TEST-004 | API prefix | Adicionar verificacao documental/automatizada de que o prefixo publico esperado e `/v1`. |
| TEST-005 | Frontend permissoes | Cobrir visibilidade de listagem/Kanban de projetos para `desenvolvedor`, conforme decisao final da matriz. |
| TEST-006 | Mass assignment futuro | Manter testes negativos para campos estruturais sempre que novos endpoints forem adicionados. |

## 21. Contadores

Severidades:

- Critica: 0
- Alta: 1
- Media: 1
- Baixa: 1
- Melhoria: 1

Lacunas de especificacao: 3

Lacunas de cobertura de testes: 6

Resultado de testes:

- Backend: 88 testes, 86 passaram, 2 falharam
- Frontend: 52 testes, 52 passaram
- Build frontend: passou
- Migrations: sem pendencias

## 22. Itens fora do escopo confirmados

- Nao foi analisado nem implementado Modulo 09.
- Nao foram feitas correcoes de bugs.
- Nao houve refatoracao.
- Nao houve commit.
- Nao houve push.
- Nao houve exclusao de dados.
- Nao foram executados comandos destrutivos de banco.

## 23. Conclusao QA

O sistema esta em bom estado estrutural para os modulos 01 a 08, mas nao deve ser considerado com QA completamente verde enquanto a suite backend estiver falhando.

Prioridade recomendada:

1. Resolver `SPEC-001` e `QA-001`: decidir regra oficial de `projects.view` para `desenvolvedor` e alinhar testes/matriz/docs.
2. Enderecar o risco de concorrencia de `task_code`.
3. Fechar a regra de cliente inativo em Projetos.
4. Ajustar warning do cache PHPUnit para manter execucao de testes limpa.

Confirmacao final desta auditoria: apenas este relatorio foi criado como artefato persistente de QA. Nenhum arquivo funcional de backend, frontend, migrations, seeders ou testes foi alterado nesta etapa de auditoria.
