# Modulo 06 - Configuracao do Fluxo das Tarefas

Fonte funcional e tecnica analisada:

- `docs/01-especificacao-mvp.md`
- `docs/02-modelo-dados.md`
- `docs/03-decisoes-arquiteturais-regras-complementares.md`
- `docs/modules/03-projetos.md`
- `docs/modules/04-configuracao-processo.md`
- `docs/modules/05-kanban-processo.md`
- implementacao atual do backend, frontend, migrations, seeders, permissoes, rotas e testes

## Objetivo

Implementar a configuracao administrativa das raias internas do fluxo operacional das futuras tarefas.

Este modulo nao implementa Tarefas, Subtarefas, Anexos ou Kanban de Tarefas. Ele prepara somente a fonte configuravel usada posteriormente pelas tarefas.

## Diferenca para etapas do processo

`process_stages` representa etapas macro do Projeto:

```text
Planejamento -> Diagnostico -> Design -> Implementacao -> Implantacao -> Evolucao -> Manutencao
```

Essas etapas movimentam `projects.current_process_stage_id`.

`task_workflow_stages` representa raias operacionais das futuras Tarefas:

```text
Aberta -> Desenvolvimento -> Teste -> Concluida
```

Essas raias movimentarao a futura `tasks.current_workflow_stage_id`.

Os conceitos sao distintos. O fluxo de tarefas nao reutiliza `process_stages`.

## Migration

Migration criada:

- `2026_08_31_000001_create_task_workflow_stages_table.php`

Tabela criada:

- `task_workflow_stages`

Campos:

- `id`
- `final_status_id`
- `name`
- `description`
- `sort_order`
- `is_active`
- `is_initial`
- `is_final`
- `created_at`
- `updated_at`

FK:

- `final_status_id -> statuses.id`

Indices e constraints:

- PK `id`;
- indices normais em `sort_order`, `is_active`, `is_initial`, `is_final`, `is_active + sort_order` e `final_status_id`;
- check PostgreSQL de `sort_order > 0`;
- check PostgreSQL de nome nao vazio;
- check PostgreSQL garantindo `final_status_id` nulo para raia nao final e obrigatorio para raia final;
- check PostgreSQL impedindo `is_initial = true` e `is_final = true` simultaneamente;
- indice parcial PostgreSQL garantindo uma unica raia ativa inicial.

Nao existe `UNIQUE` em `sort_order`.

## Seeder

Seeder criado:

- `TaskWorkflowStageSeeder`

Raias iniciais:

```text
1 Aberta
2 Desenvolvimento
3 Teste
4 Concluida
```

Configuracao inicial:

- `Aberta`: ativa, inicial, nao final, sem `final_status_id`;
- `Desenvolvimento`: ativa, nao inicial, nao final, sem `final_status_id`;
- `Teste`: ativa, nao inicial, nao final, sem `final_status_id`;
- `Concluida`: ativa, nao inicial, final, `final_status_id = TASK / CONCLUIDA`.

O seed e idempotente, usa `updateOrCreate` por nome e resolve o status por `entity_type = TASK` e `slug`, sem IDs numericos fixos.

## Status finais

Raias nao possuem `status_id` proprio.

Raias finais usam:

```text
is_final = true
final_status_id -> statuses.id
```

No MVP, os status terminais permitidos para `final_status_id` sao:

```text
TASK / CONCLUIDA
TASK / CANCELADA
```

Nao e permitido usar status de `CLIENT`, `PROJECT`, `SUBTASK` ou status nao terminal de `TASK`, como `ABERTA` e `EM_ANDAMENTO`.

Multiplas raias finais sao permitidas, por exemplo `Concluida` e `Cancelada`.

## Raia inicial

Deve existir apenas uma raia ativa com:

```text
is_initial = true
```

Ao criar ou atualizar uma raia marcando-a como inicial, a raia inicial ativa anterior deixa de ser inicial automaticamente dentro da mesma transacao.

Uma raia inicial nao pode ser inativada. A API retorna mensagem funcional orientando definir outra raia inicial antes da inativacao.

Para o MVP, uma raia nao pode ser inicial e final ao mesmo tempo.

## Ordenacao e reordenacao

Exibicoes ordenam por:

```text
sort_order, id
```

Endpoint de reordenacao:

```http
PUT /v1/task-workflow-stages/reorder
```

Payload:

```json
{
  "stages": [3, 1, 2]
}
```

O frontend envia somente os IDs na nova ordem. O backend recalcula `sort_order` como `1, 2, 3...`.

Validacoes:

- lista obrigatoria;
- IDs existentes;
- IDs sem duplicidade;
- payload deve conter todas as raias existentes uma unica vez;
- operacao em transacao.

## Ativacao e inativacao

Endpoint:

```http
PATCH /v1/task-workflow-stages/{taskWorkflowStage}/status
```

Payload:

```json
{
  "is_active": false
}
```

Regras:

- inativacao define `is_active = false`;
- reativacao define `is_active = true`;
- a mesma permissao controla inativacao e reativacao;
- raia inicial ativa nao pode ser inativada;
- ao inativar, a raia nao permanece com `is_initial = true`.

Quando Tarefas existirem, sera adicionada a validacao para impedir inativar raia usada por tarefa nao finalizada. Este modulo nao cria tabela ou consulta fake para isso.

## Backend

Arquitetura mantida:

```text
Controller -> Service -> Repository -> Model
```

Arquivos criados:

- `app/Models/TaskWorkflowStage.php`
- `app/Repositories/TaskWorkflowStageRepository.php`
- `app/Services/TaskWorkflowStageService.php`
- `app/Http/Controllers/Api/TaskWorkflowStageController.php`
- `app/Http/Requests/StoreTaskWorkflowStageRequest.php`
- `app/Http/Requests/UpdateTaskWorkflowStageRequest.php`
- `app/Http/Requests/ReorderTaskWorkflowStagesRequest.php`
- `app/Http/Requests/ChangeTaskWorkflowStageStatusRequest.php`
- `app/Http/Resources/TaskWorkflowStageResource.php`
- `app/Http/Resources/TaskFinalStatusResource.php`
- `database/seeders/TaskWorkflowStageSeeder.php`

Arquivos alterados:

- `app/Models/Status.php`
- `database/seeders/DatabaseSeeder.php`
- `routes/api.php`

## API

Rotas sob `v1`:

```http
GET    /v1/task-workflow-stages
GET    /v1/task-workflow-stages/final-statuses
POST   /v1/task-workflow-stages
GET    /v1/task-workflow-stages/{taskWorkflowStage}
PUT    /v1/task-workflow-stages/{taskWorkflowStage}
PATCH  /v1/task-workflow-stages/{taskWorkflowStage}
PUT    /v1/task-workflow-stages/reorder
PATCH  /v1/task-workflow-stages/{taskWorkflowStage}/status
```

Permissoes:

- `task_workflow_stages.view`: listagem, detalhe e status finais permitidos;
- `task_workflow_stages.create`: cadastro;
- `task_workflow_stages.update`: atualizacao;
- `task_workflow_stages.reorder`: reordenacao;
- `task_workflow_stages.inactivate`: ativacao e inativacao.

## Frontend

Rota:

```text
/task-workflow-stages
```

Menu:

```text
Configuracoes -> Fluxo das Tarefas
```

Tela criada:

- listagem das raias;
- filtro por situacao;
- criacao e edicao em formulario na propria tela;
- switches para raia inicial e raia final;
- seletor de status final carregando apenas status terminais de tarefa;
- reordenacao por acoes `Subir` e `Descer`;
- inativacao e reativacao com confirmacao;
- bloqueio visual da inativacao da raia inicial;
- botoes condicionados por permissao;
- estado vazio com acao de criar primeira raia quando permitido.

## Auditoria

O modulo segue o padrao existente de auditoria em `audit_logs`.

Eventos:

- `CREATE`
- `UPDATE`
- `REORDER`
- `ACTIVATE`
- `INACTIVATE`

`entity_type` usado:

```text
TASK_WORKFLOW_STAGE
```

## Integracao futura com Tarefas

No Modulo 07, uma nova Tarefa devera nascer na raia ativa inicial:

```text
TaskWorkflowStage::initial()
```

e com status:

```text
TASK / ABERTA
```

Ao sair pela primeira vez da raia inicial:

```text
started_at = now
status = TASK / EM_ANDAMENTO
```

`started_at` deve ser preenchido apenas uma vez.

Ao entrar em raia final:

```text
status_id = task_workflow_stage.final_status_id
completed_at = now
```

Ao sair de uma raia final para uma nao final:

```text
status = TASK / EM_ANDAMENTO
completed_at = null
started_at permanece original
```

## RN22

A RN22 deve considerar uma tarefa pendente quando a raia atual possuir:

```text
task_workflow_stages.is_final = false
```

Consulta conceitual futura:

```text
tasks.project_id = projeto atual
tasks.process_stage_id = etapa de origem
tasks.iteration_number = projects.iteration_number
task_workflow_stages.is_final = false
```

A fonte preferencial para saber se a tarefa esta finalizada no fluxo sera `task_workflow_stages.is_final`, e nao apenas `tasks.status_id`. Os dois campos devem permanecer consistentes pelas regras automaticas do fluxo.

## Testes

Backend:

- `tests/Feature/TaskWorkflowStageManagementTest.php`

Cobertura principal:

- tabela, campos e defaults;
- seed inicial e idempotencia;
- uma unica raia inicial ativa;
- `Concluida` como raia final;
- `final_status_id` correto;
- `sort_order` sem unique;
- listagem, filtro e endpoint de status finais;
- criacao normal, como inicial e como final;
- status final obrigatorio e restrito a status terminal de TASK;
- multiplas raias finais;
- atualizacao, troca de inicial, troca de status final e limpeza de `final_status_id`;
- bloqueio de inicial + final;
- inativacao, reativacao e bloqueio da raia inicial;
- reordenacao e payloads invalidos;
- permissoes oficiais;
- auditoria.

Frontend:

- `tests/unit/taskWorkflowStageService.test.js`
- `tests/unit/TaskWorkflowStageListView.test.js`
- `tests/unit/routerMeta.test.js`

Cobertura principal:

- service de listagem, status finais, criacao, atualizacao, reorder e status;
- rota protegida por `task_workflow_stages.view`;
- tela exibindo ordem, inicial, final e status final;
- modo leitura sem acoes;
- criacao com status final;
- edicao e reorder;
- bloqueio visual da inativacao da inicial;
- exibicao de validacoes condicionais.

## Fora do escopo

Nao foram implementados:

- `tasks`;
- `TaskController`;
- `TaskService`;
- `TaskRepository`;
- `TaskResource`;
- Kanban de Tarefas;
- Subtarefas;
- Anexos.

O Kanban do Processo permanece movimentando Projetos por `process_stages`.
