# Modulo 03 - Projetos

Fonte funcional e tecnica analisada:

- `docs/01-especificacao-mvp.md`
- `docs/02-modelo-dados.md`
- `docs/03-decisoes-arquiteturais-regras-complementares.md`
- `docs/modules/01-autenticacao-usuarios.md`
- `docs/modules/02-clientes.md`
- `docs/modules/04-configuracao-processo.md`

## Objetivo

Implementar e manter o gerenciamento de Projetos como entidade operacional central do processo:

```text
Cliente -> Projeto -> Iteracao atual -> Etapa atual do processo
```

O Projeto e movimentado diretamente entre etapas. Nao existe entidade intermediaria ativa no MVP.

## Migration

Migration original:

- `2026_08_27_000001_create_projects_table.php`

Migration incremental da refatoracao:

- `2026_08_29_000001_replace_cycles_with_project_iterations.php`

A migration incremental adiciona:

- `projects.current_process_stage_id`
- `projects.iteration_number`
- `project_stage_movements`

Tambem remove estruturas e permissoes obsoletas da arquitetura substituida quando presentes no banco.

## Tabela `projects`

Campos principais:

- `id`
- `client_id`
- `status_id`
- `current_process_stage_id`
- `iteration_number`
- `name`
- `description`
- `created_at`
- `updated_at`
- `deleted_at`

`current_process_stage_id` aponta para `process_stages.id`. O schema permite nullable para seguranca de migration, mas a criacao pelo Service exige uma etapa ativa.

`iteration_number` inicia em `1`, e controlado pelo backend e possui check `>= 1`.

## Tabela `project_stage_movements`

Campos:

- `id`
- `project_id`
- `iteration_number`
- `from_process_stage_id`
- `to_process_stage_id`
- `moved_by_user_id`
- `pending_tasks_count`
- `pending_tasks_justification`
- `moved_at`
- `created_at`

Toda movimentacao registra a iteracao vigente. Ao iniciar nova iteracao, o sistema registra a transicao da etapa anterior para a primeira etapa ativa usando a nova iteracao.

Projetos existentes recebem etapa atual e `iteration_number = 1` quando houver etapa ativa, sem criacao de historico retroativo falso.

## Status

Projetos usam `statuses` com `entity_type = PROJECT`.

Status oficiais:

```text
ATIVO
CONCLUIDO
CANCELADO
INATIVO
```

## Backend

Arquivos principais:

- `app/Models/Project.php`
- `app/Models/ProjectStageMovement.php`
- `app/Repositories/ProjectRepository.php`
- `app/Repositories/ProjectStageMovementRepository.php`
- `app/Services/ProjectService.php`
- `app/Http/Controllers/Api/ProjectController.php`
- `app/Http/Requests/StoreProjectRequest.php`
- `app/Http/Requests/UpdateProjectRequest.php`
- `app/Http/Requests/MoveProjectRequest.php`
- `app/Http/Requests/CompleteProjectRequest.php`
- `app/Http/Requests/CancelProjectRequest.php`
- `app/Http/Resources/ProjectResource.php`
- `app/Http/Resources/ProjectStageMovementResource.php`

Relacionamentos:

- `Project belongsTo Client`
- `Project belongsTo Status`
- `Project belongsTo ProcessStage as currentProcessStage`
- `Project hasMany ProjectStageMovement`
- `ProjectStageMovement belongsTo Project`
- `ProjectStageMovement belongsTo ProcessStage as fromStage`
- `ProjectStageMovement belongsTo ProcessStage as toStage`
- `ProjectStageMovement belongsTo User as movedBy`

## API

Rotas sob `v1`:

```http
GET    /api/v1/projects
POST   /api/v1/projects
GET    /api/v1/projects/{project}
PUT    /api/v1/projects/{project}
PATCH  /api/v1/projects/{project}
PATCH  /api/v1/projects/{project}/status
GET    /api/v1/projects/{project}/movements
POST   /api/v1/projects/{project}/move
POST   /api/v1/projects/{project}/start-iteration
POST   /api/v1/projects/{project}/complete
POST   /api/v1/projects/{project}/cancel
DELETE /api/v1/projects/{project}
```

Permissoes:

- `projects.view`: listagem, detalhe e histórico de Projetos
- `kanban.view`: acesso ao Kanban de Projetos em conjunto com `projects.view`
- `projects.create`: cadastro
- `projects.update`: edicao cadastral
- `projects.move`: movimentacao de etapa
- `projects.start_iteration`: inicio de nova iteracao
- `projects.complete`: conclusao funcional
- `projects.cancel`: cancelamento funcional
- `projects.inactivate`: alternancia `ATIVO`/`INATIVO`
- `projects.delete`: exclusao logica

## Regras

Cadastro:

- recebe `client_id`, `name` e `description`;
- exige que o Cliente selecionado exista, nao esteja removido logicamente e esteja com status `CLIENT / ATIVO`;
- nao aceita `status_id`, `current_process_stage_id` nem `iteration_number`;
- define `PROJECT / ATIVO`;
- define `iteration_number = 1`;
- seleciona a primeira etapa ativa por `sort_order, id`;
- registra movimento inicial e auditoria.

Edicao cadastral:

- permite alterar `name`, `description` e `client_id`;
- novo `client_id`, quando enviado, deve apontar para Cliente `CLIENT / ATIVO`;
- Cliente inativo ja vinculado permanece visivel no historico/detalhe e nao inativa nem remove Projetos existentes.

Movimentacao:

- destino deve existir e estar ativo;
- destino deve ser diferente da etapa atual;
- permite saltos e retornos;
- atualizacao e historico sao transacionais;
- auditoria `MOVE`.

Nova iteracao:

- incrementa `iteration_number`;
- retorna para a primeira etapa ativa;
- registra historico com a nova iteracao;
- se estava concluido, volta para `PROJECT / ATIVO`;
- cancelado, inativo e removido logicamente nao iniciam nova iteracao.

Conclusao e cancelamento:

- alteram `status_id` para `CONCLUIDO` ou `CANCELADO`;
- registram auditoria `COMPLETE` ou `CANCEL`;
- nao removem historico.

## Frontend

Arquivos principais:

- `src/services/projectService.js`
- `src/components/ProjectForm.vue`
- `src/views/projects/ProjectListView.vue`
- `src/views/projects/ProjectCreateView.vue`
- `src/views/projects/ProjectDetailView.vue`
- `src/views/projects/ProjectEditView.vue`

A tela de detalhe exibe:

- etapa atual;
- iteracao atual;
- status;
- acoes de mover etapa, iniciar nova iteracao, concluir, cancelar, inativar/reativar, editar e excluir conforme permissoes;
- historico agrupado por iteracao.

## Testes

Backend:

- `tests/Feature/ProjectManagementTest.php`

Cobertura inclui criacao com etapa/iteracao, ausencia de etapa ativa, movimentacoes livres, historico, nova iteracao, status, permissoes, soft delete e auditoria.

Frontend:

- `tests/unit/projectService.test.js`
- `tests/unit/routerMeta.test.js`

## Fora do escopo desta refatoracao

- Tarefas;
- Subtarefas;
- Anexos.


