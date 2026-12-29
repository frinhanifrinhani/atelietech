# Modulo 08 - Subtarefas

Fonte funcional e tecnica analisada:

- `docs/01-especificacao-mvp.md`
- `docs/02-modelo-dados.md`
- `docs/03-decisoes-arquiteturais-regras-complementares.md`
- `docs/modules/03-projetos.md`
- `docs/modules/04-configuracao-processo.md`
- `docs/modules/05-kanban-processo.md`
- `docs/modules/06-configuracao-fluxo-tarefas.md`
- `docs/modules/07-tarefas.md`
- implementacao atual de migrations, seeders, models, repositories, services, controllers, requests, resources, rotas, permissoes, auditoria, frontend e testes

## Objetivo

Implementar Subtarefas como decomposicao simples de uma Tarefa.

```text
Cliente -> Projeto -> Tarefa -> Subtarefas
```

Uma Subtarefa pertence obrigatoriamente a uma Tarefa. Nao existe Subtarefa independente, tela global de Subtarefas, Kanban proprio ou workflow configuravel de Subtarefas no MVP.

## Migrations

Migration criada:

- `2026_09_15_000001_create_subtasks_tables.php`

Tabelas criadas:

- `subtasks`
- `subtask_collaborators`

## Tabela `subtasks`

Campos:

- `id`
- `task_id`
- `status_id`
- `title`
- `description`
- `responsible_user_id`
- `created_by_user_id`
- `completed_at`
- `created_at`
- `updated_at`
- `deleted_at`

Relacionamentos:

- `task_id -> tasks.id`
- `status_id -> statuses.id`
- `responsible_user_id -> users.id`, com `nullOnDelete`
- `created_by_user_id -> users.id`, com `nullOnDelete`

Indices:

- `task_id`
- `status_id`
- `responsible_user_id`
- `deleted_at`

Constraint PostgreSQL:

- `title` nao pode ser vazio apos `trim`.

## Tabela `subtask_collaborators`

Campos:

- `id`
- `subtask_id`
- `user_id`
- `added_by_user_id`
- `added_at`
- `created_at`

Relacionamentos:

- `subtask_id -> subtasks.id`
- `user_id -> users.id`
- `added_by_user_id -> users.id`, com `nullOnDelete`

Constraints e indices:

- `unique(subtask_id, user_id)`
- indices em `subtask_id`, `user_id` e `added_by_user_id`.

A pivot nao usa soft delete.

## Status

Subtarefas usam status centralizados em `statuses`:

```text
SUBTASK / PENDENTE
SUBTASK / CONCLUIDA
SUBTASK / CANCELADA
```

O status inicial e sempre `SUBTASK / PENDENTE`, resolvido por `entity_type + slug`, sem hardcode de ID numerico. O frontend nao envia `status_id`.

## Backend

Arquitetura mantida:

```text
Controller -> Service -> Repository -> Model
```

Arquivos criados:

- `app/Models/Subtask.php`
- `app/Models/SubtaskCollaborator.php`
- `app/Repositories/SubtaskRepository.php`
- `app/Services/SubtaskService.php`
- `app/Http/Controllers/Api/SubtaskController.php`
- `app/Http/Requests/StoreSubtaskRequest.php`
- `app/Http/Requests/UpdateSubtaskRequest.php`
- `app/Http/Requests/AssignSubtaskResponsibleRequest.php`
- `app/Http/Requests/AddSubtaskCollaboratorRequest.php`
- `app/Http/Resources/SubtaskResource.php`

Arquivos alterados:

- `app/Models/Status.php`
- `app/Models/Task.php`
- `app/Repositories/TaskRepository.php`
- `app/Http/Resources/TaskResource.php`
- `routes/api.php`

## API

Rotas sob `v1`:

```http
GET    /api/v1/tasks/{task}/subtasks
POST   /api/v1/tasks/{task}/subtasks
GET    /api/v1/subtasks/{subtask}
PUT    /api/v1/subtasks/{subtask}
PATCH  /api/v1/subtasks/{subtask}
DELETE /api/v1/subtasks/{subtask}
POST   /api/v1/subtasks/{subtask}/complete
POST   /api/v1/subtasks/{subtask}/cancel
POST   /api/v1/subtasks/{subtask}/reopen
PUT    /api/v1/subtasks/{subtask}/responsible
DELETE /api/v1/subtasks/{subtask}/responsible
POST   /api/v1/subtasks/{subtask}/collaborators
DELETE /api/v1/subtasks/{subtask}/collaborators/{user}
```

A listagem principal ocorre no contexto da Tarefa. O filtro opcional `status` usa slug `PENDENTE`, `CONCLUIDA` ou `CANCELADA`.

## Regras

Criacao:

- requer `subtasks.create`;
- aceita `title`, `description`, `responsible_user_id` e `collaborator_user_ids`;
- usa a Tarefa da rota;
- bloqueia Tarefa removida logicamente pela propria resolucao de rota;
- define `status_id = SUBTASK / PENDENTE`;
- define `created_by_user_id` pelo usuario autenticado;
- registra auditoria `CREATE`.

Edicao:

- requer `subtasks.update`;
- permite alterar `title` e `description`;
- proibe alterar por update comum `task_id`, `status_id`, `responsible_user_id`, `completed_at`, `created_by_user_id` e colaboradores;
- registra auditoria `UPDATE`.

Conclusao:

- requer `subtasks.update`;
- altera para `SUBTASK / CONCLUIDA`;
- preenche `completed_at`;
- registra auditoria `COMPLETE`.

Cancelamento:

- requer `subtasks.update`;
- altera para `SUBTASK / CANCELADA`;
- preenche `completed_at`;
- registra auditoria `CANCEL`.

Reabertura:

- requer `subtasks.update`;
- permite `CONCLUIDA -> PENDENTE` e `CANCELADA -> PENDENTE`;
- limpa `completed_at`;
- registra auditoria `REOPEN`.

Transicoes sem sentido, como concluir uma Subtarefa ja concluida ou reabrir uma Subtarefa pendente, retornam erro funcional de validacao.

## Responsavel e colaboradores

Responsavel principal e opcional. Colaboradores sao opcionais e multiplos.

Regras:

- qualquer usuario ativo pode receber uma Subtarefa;
- usuario inativo nao pode receber nova atribuicao;
- usuario inativado depois da atribuicao permanece no historico;
- responsavel nao pode simultaneamente ser colaborador da mesma Subtarefa;
- ao promover colaborador a responsavel, ele e removido da pivot;
- ao adicionar o responsavel como colaborador, segue o comportamento de Tarefas: o responsavel e removido e entra como colaborador;
- operacoes compostas rodam em transacao.

Permissao unica para atribuicoes:

```text
subtasks.assign
```

Eventos de auditoria:

- `ASSIGN_RESPONSIBLE`
- `REMOVE_RESPONSIBLE`
- `ADD_COLLABORATOR`
- `REMOVE_COLLABORATOR`

## Soft delete

A exclusao requer `subtasks.delete`, usa `SoftDeletes`, nao remove fisicamente e registra auditoria `DELETE`.

Subtarefas removidas nao aparecem nas consultas normais nem nas contagens normais.

## Contagens

`TaskResource` retorna `subtasks_summary` calculado por consulta:

```json
{
  "total": 5,
  "completed": 3,
  "pending": 1,
  "cancelled": 1
}
```

Nao foram criadas colunas redundantes em `tasks`. Canceladas nao contam como concluidas.

## Frontend

Subtarefas foram integradas ao detalhe da Tarefa dentro de `ProjectDetailView`.

Arquivos criados:

- `src/services/subtaskService.js`
- `src/components/SubtaskForm.vue`

Arquivos alterados:

- `src/views/projects/ProjectDetailView.vue`
- `src/assets/main.css`

A interface exibe:

- secao `Subtarefas` dentro do modal de Tarefa;
- contagens total/concluidas/pendentes/canceladas;
- estado vazio `Nenhuma subtarefa cadastrada.`;
- criacao e edicao por formulario;
- responsavel e colaboradores;
- acoes `Concluir`, `Cancelar`, `Reabrir`, `Editar`, `Atribuir` e `Excluir` condicionadas por permissao;
- indicador compacto `Subtarefas concluídas/total` no card de Tarefa quando houver subtarefas.

Nao foi criado item de menu ou tela global de Subtarefas.

## Relacao com Tarefa

Operacoes em Subtarefas nao alteram automaticamente:

- `tasks.status_id`
- `tasks.current_workflow_stage_id`
- `tasks.started_at`
- `tasks.completed_at`

Todas as subtarefas concluidas nao concluem a Tarefa automaticamente.

Uma tarefa com subtarefas pendentes pode ser concluída somente após confirmação explícita do usuário; a confirmação é registrada em auditoria. A conclusão da tarefa não altera automaticamente o status das subtarefas. Novas atribuições de responsáveis ou colaboradores exigem participantes ativos do projeto; vínculos antigos são preservados.

A antiga RN22 de movimentacao de projeto entre etapas nao se aplica ao modelo atual.

## Permissoes

Permissoes oficiais utilizadas:

```text
subtasks.view
subtasks.create
subtasks.update
subtasks.assign
subtasks.delete
```

Nao foram criadas permissoes `subtasks.complete`, `subtasks.cancel` ou `subtasks.reopen`. Para o MVP, `subtasks.update` autoriza concluir, cancelar e reabrir.

A matriz de roles ja continha as permissoes de Subtarefas. Nao houve alteracao de `role_permissions`.

## Auditoria

O modulo usa `audit_logs`, sem historico paralelo.

Eventos:

```text
CREATE
UPDATE
DELETE
COMPLETE
CANCEL
REOPEN
ASSIGN_RESPONSIBLE
REMOVE_RESPONSIBLE
ADD_COLLABORATOR
REMOVE_COLLABORATOR
```

`entity_type` usado:

```text
SUBTASK
```

## Fora do escopo

Nao foram implementados:

- Kanban de Subtarefas;
- workflow configuravel de Subtarefas;
- `SubtaskWorkflowStage`;
- anexos;
- comentarios;
- checklist paralelo;
- prioridade;
- estimativas;
- labels;
- data de vencimento.

## Testes

Backend:

- `tests/Feature/SubtaskManagementTest.php`

Cobertura:

- tabelas e colunas;
- criacao valida;
- Tarefa inexistente e Tarefa soft deleted;
- status inicial `PENDENTE`;
- responsavel e colaboradores opcionais;
- `created_by_user_id`;
- update com campos protegidos;
- conclusao, cancelamento e reabertura;
- transicoes invalidas;
- responsavel e colaboradores;
- usuario inativo;
- promocao colaborador para responsavel;
- soft delete;
- auditoria;
- permissoes e autenticacao;
- garantia de que Subtarefas nao alteram a Tarefa pai.

Frontend:

- `tests/unit/subtaskService.test.js`
- atualizacao de `tests/unit/ProjectDetailTasks.test.js`

Cobertura:

- chamadas do service;
- carregamento de Subtarefas no detalhe da Tarefa;
- estado/listagem;
- criacao;
- conclusao;
- reabertura;
- permissoes basicas por exibicao.
