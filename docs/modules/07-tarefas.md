# Modulo 07 - Tarefas

Fonte funcional e tecnica analisada:

- `docs/01-especificacao-mvp.md`
- `docs/02-modelo-dados.md`
- `docs/03-decisoes-arquiteturais-regras-complementares.md`
- `docs/modules/03-projetos.md`
- `docs/modules/04-configuracao-processo.md`
- `docs/modules/05-kanban-processo.md`
- `docs/modules/06-configuracao-fluxo-tarefas.md`
- implementacao atual do backend, frontend, migrations, seeders, permissoes, rotas e testes

## Objetivo

Implementar Tarefas vinculadas diretamente a:

```text
Projeto + Raia do Fluxo da Tarefa
```

Nao existe `cycle_id`, `cycle_number` ou entidade `Cycle` para Tarefas.

## Migrations

Migration criada:

- `2026_08_31_000002_create_tasks_tables.php`
- `2026_12_28_000001_make_task_process_stage_optional.php`: torna a etapa de processo opcional preservando os dados existentes. A reversão é bloqueada se existirem tarefas sem etapa, pois não há uma etapa anterior que possa ser restaurada automaticamente.

Tabelas criadas:

- `tasks`
- `task_collaborators`

## Tabela `tasks`

Campos:

- `id`
- `task_code`
- `project_id`
- `process_stage_id`
- `iteration_number`
- `current_workflow_stage_id`
- `status_id`
- `responsible_user_id`
- `title`
- `description`
- `opened_at`
- `due_date`
- `started_at`
- `completed_at`
- `created_by_user_id`
- `created_at`
- `updated_at`
- `deleted_at`

Relacionamentos:

- `project_id -> projects.id`
- `process_stage_id -> process_stages.id` (opcional; vínculo legado)
- `current_workflow_stage_id -> task_workflow_stages.id`
- `status_id -> statuses.id`
- `responsible_user_id -> users.id`
- `created_by_user_id -> users.id`

Indices:

- `project_id`
- `process_stage_id`
- `iteration_number`
- `current_workflow_stage_id`
- `status_id`
- `responsible_user_id`
- `project_id + iteration_number + process_stage_id + current_workflow_stage_id`
- `due_date`
- `deleted_at`

Constraints:

- `task_code` unico;
- `iteration_number >= 1`;
- `task_code` e `title` nao vazios.

## Tabela `task_collaborators`

Campos:

- `id`
- `task_id`
- `user_id`
- `added_by_user_id`
- `added_at`
- `created_at`

Relacionamentos:

- `task_id -> tasks.id`
- `user_id -> users.id`
- `added_by_user_id -> users.id`

Constraints e indices:

- `unique(task_id, user_id)`;
- indices em `task_id`, `user_id` e `added_by_user_id`.

## Criacao

Cada tarefa nova exige `sprint_id` de uma sprint do projeto em planejamento ou iniciada. Tarefas existentes são vinculadas à Sprint-0 pela migração. Veja [Sprints por projeto](12-sprints.md).

Endpoint:

```http
POST /api/v1/tasks
```

Permissao:

```text
tasks.create
```

Campos aceitos:

- `project_id`
- `sprint_id`
- `title`
- `description`
- `responsible_user_id`
- `collaborator_user_ids`

O backend preenche automaticamente:

- `task_code`, no formato `TASK-000001`, gerado por sequence PostgreSQL `atelie_task_code_seq` em producao e por contador transacional equivalente em testes/ambientes sem PostgreSQL; lacunas numericas sao aceitas, pois o requisito e unicidade concorrente e nao numeracao sem buracos
- `process_stage_id = null` (sem etapa de projeto para tarefas novas)
- `iteration_number = projects.iteration_number`
- `current_workflow_stage_id = raia ativa inicial`
- `status_id = TASK / ABERTA`
- `opened_at = now()`
- `started_at = null`
- `completed_at = null`
- `created_by_user_id`

Nao e permitido forcar `process_stage_id`, `iteration_number`, raia, status ou datas por payload. O campo de iteracao permanece interno por compatibilidade.

Por decisao conservadora do MVP, somente Projeto `PROJECT / ATIVO` recebe novas tarefas.

## Fluxo e status

A raia atual e a fonte operacional do fluxo. `tasks.status_id` e sincronizado pelo Service.

Regras:

- tarefa nova entra na raia ativa inicial e recebe `TASK / ABERTA`;
- ao sair da raia inicial pela primeira vez, recebe `started_at = now()` e `TASK / EM_ANDAMENTO`;
- `started_at` nao e alterado depois de preenchido;
- ao entrar em raia nao final, recebe `TASK / EM_ANDAMENTO`;
- ao entrar em raia final, recebe `task_workflow_stage.final_status_id` e `completed_at = now()`;
- ao sair de raia final para nao final, recebe `TASK / EM_ANDAMENTO`, `completed_at = null` e auditoria `REOPEN`.

Raias finais funcionam por `final_status_id`, sem regra por nome de raia. Uma raia final `Cancelada` com `TASK / CANCELADA` cancela a tarefa automaticamente.

## Movimentacao

Endpoint:

```http
POST /api/v1/tasks/{task}/move
```

Payload:

```json
{
  "task_workflow_stage_id": 3
}
```

Permissao:

```text
tasks.move
```

Validacoes:

- tarefa existente e nao removida;
- destino existente;
- destino ativo;
- destino diferente da raia atual.

Eventos de auditoria:

- `MOVE` para movimento normal;
- `COMPLETE` para entrada em raia final `TASK / CONCLUIDA`;
- `CANCEL` para entrada em raia final `TASK / CANCELADA`;
- `REOPEN` para saida de raia final para nao final.

## Responsavel e colaboradores

Responsavel principal e opcional.

Endpoints:

```http
PUT    /api/v1/tasks/{task}/responsible
DELETE /api/v1/tasks/{task}/responsible
POST   /api/v1/tasks/{task}/collaborators
DELETE /api/v1/tasks/{task}/collaborators/{user}
```

Permissao:

```text
tasks.assign
```

Regras:

- qualquer usuario ativo pode ser responsavel ou colaborador;
- usuario inativo nao pode receber nova atribuicao;
- responsavel nao permanece como colaborador da mesma tarefa;
- ao promover colaborador a responsavel, ele e removido dos colaboradores;
- ao adicionar o responsavel como colaborador, o responsavel e removido e o usuario entra como colaborador;
- colaboradores nao podem duplicar por `unique(task_id, user_id)`.

Eventos de auditoria:

- `ASSIGN_RESPONSIBLE`
- `REMOVE_RESPONSIBLE`
- `ADD_COLLABORATOR`
- `REMOVE_COLLABORATOR`

## Edicao e exclusao

Edicao:

```http
PUT/PATCH /api/v1/tasks/{task}
```

Permissao:

```text
tasks.update
```

Permite editar `title` e `description`. Campos estruturais de projeto, etapa, iteracao, raia, status e datas sao proibidos.

Exclusao:

```http
DELETE /api/v1/tasks/{task}
```

Permissao:

```text
tasks.delete
```

Usa soft delete e registra auditoria `DELETE`.

## Listagem e Kanban

Listagem paginada:

```http
GET /api/v1/tasks
```

Filtros:

- `project_id`
- `current_workflow_stage_id`
- `status`
- `responsible_user_id`
- `search`

Kanban contextual do Projeto:

```http
GET /api/v1/projects/{project}/tasks/kanban
```

As colunas sao `task_workflow_stages` ativas ordenadas por `sort_order, id`. Os cards sao tarefas nao removidas do projeto inteiro, inclusive de etapas e iteracoes anteriores.

Nao existe tabela Kanban de tarefas.

## Seleção de responsáveis e colaboradores

O detalhe do projeto consulta `GET /api/v1/projects/{project}/task-assignees` para preencher os campos de atribuição de tarefas e subtarefas. O endpoint retorna somente `id`, `name` e `is_active` de participantes ativos do projeto, sem dados administrativos, e exige `projects.view`, acesso ao projeto e ao menos uma das permissões `tasks.create`, `tasks.assign`, `subtasks.create` ou `subtasks.assign`. O backend também valida essa regra em cada nova atribuição. Atribuições antigas são preservadas mesmo que a pessoa não seja mais participante.

Essa consulta não concede `users.view` nem acesso à listagem administrativa de usuários. As regras de atribuição e as permissões de gravação continuam sendo validadas pelos endpoints de tarefas e subtarefas.

## Frontend

### Ajustes de criacao e edicao direta (2026-09-18)

`TaskForm.vue` permite selecionar zero ou mais anexos com `attachments.upload`.
Os arquivos permanecem apenas na memoria do formulario e podem ser removidos sem DELETE.
`ProjectDetailView.vue` cria a tarefa e envia cada arquivo pelo endpoint de anexos,
usando o ID retornado. Falha na criacao preserva dados e arquivos e impede uploads.
Falha parcial informa os arquivos afetados e mantem tarefa e anexos ja enviados.

A modal de tarefa existente abre com titulo e descricao editaveis para `tasks.update`,
sem botao intermediario Editar. Sem essa permissao, os dados permanecem somente leitura.
Salvar fica visivel e desabilitado ate haver diferenca entre rascunho e valores originais.
Descricao nula e vazia sao equivalentes na comparacao; o frontend nao remove espacos da descricao.
Somente `title` e `description` sao enviados ao PATCH existente.

Salvar mostra loading e impede envios duplicados. Sucesso atualiza os dados persistidos,
card/lista e valores originais, limpa dirty e mantem a modal aberta. Erro preserva o rascunho.
O X solicita confirmacao com Continuar editando ou Descartar alteracoes quando houver dirty.
Backdrop e ESC continuam sem fechar a modal, conforme comportamento anterior.

O rascunho e independente de `selectedTask`, anexos e subtarefas. Upload, exclusao de anexo,
atribuicoes e operacoes de subtarefas nao salvam nem sobrescrevem titulo/descricao locais.
Responsavel e colaboradores continuam usando `tasks.assign`; anexos e subtarefas mantem
suas permissoes proprias. O fluxo e a auditoria das tarefas permanecem independentes das antigas etapas de projeto.

O modulo foi integrado ao detalhe do Projeto.

Tela:

```text
/projects/{id}
```

Secao:

```text
Tarefas
```

Funcionalidades:

- contexto do projeto;
- alternancia `Kanban | Lista`;
- criacao de tarefa no Projeto atual;
- edicao de titulo e descricao;
- detalhe da tarefa;
- drag-and-drop entre raias;
- rollback em erro de movimentacao;
- responsavel opcional;
- colaboradores multiplos;
- acoes condicionadas por permissoes.

Permissoes no frontend:

- `tasks.view`: visualizar lista/Kanban;
- `tasks.create`: nova tarefa;
- `tasks.update`: editar;
- `tasks.move`: drag-and-drop;
- `tasks.assign`: responsavel e colaboradores;
- `tasks.delete`: excluir.

## Regra de movimentação de projeto descontinuada

A antiga RN22 vinculava a movimentação do projeto às tarefas pendentes de uma etapa. Como projetos não são mais movimentados entre etapas, essa regra não se aplica ao fluxo atual. As tarefas continuam seguindo suas raias e permissões próprias.

## Integracao com Modulo 06

Com Tarefas implementadas, a inativacao de raia nao final passa a bloquear quando houver tarefas nao removidas atualmente posicionadas nela.

Raias finais podem ser inativadas sem mover tarefas historicas finalizadas.

Raias finais inativas que ainda possuem tarefas correspondentes ao filtro permanecem visíveis no quadro e na lista, identificadas como inativas. Não são oferecidas como destino para novas movimentações.

Ao concluir uma tarefa com subtarefas pendentes, a interface solicita confirmação. A API exige `confirm_pending_subtasks: true` nesse caso, e a confirmação é auditada. As subtarefas continuam com seus próprios status.

## Auditoria

O modulo usa `audit_logs`, sem sistema paralelo.

Eventos cobertos:

- `CREATE`
- `UPDATE`
- `DELETE`
- `MOVE`
- `COMPLETE`
- `CANCEL`
- `REOPEN`
- `ASSIGN_RESPONSIBLE`
- `REMOVE_RESPONSIBLE`
- `ADD_COLLABORATOR`
- `REMOVE_COLLABORATOR`

## Testes

Backend:

- `tests/Feature/TaskManagementTest.php`
- atualizacao de `tests/Feature/TaskWorkflowStageManagementTest.php`

Frontend:

- `tests/unit/taskService.test.js`
- `tests/unit/ProjectDetailTasks.test.js`

Cobertura:

- criacao;
- criacao sem etapa e visibilidade de tarefas legadas;
- status e datas automaticas;
- movimentacao;
- conclusao;
- cancelamento;
- reabertura;
- atribuicoes;
- soft delete;
- Kanban dinamico;
- permissoes;
- bloqueio de inativacao de raia em uso.

## Fora do escopo

Subtarefas e anexos estao implementados em seus respectivos modulos. Permanecem fora do escopo desta especificacao:
- comentarios;
- prioridades;
- labels;
- estimativas;



## Histórico de movimentação

No detalhe da tarefa, o histórico recolhível apresenta alterações auditadas de status e sprint, com data, usuário e justificativa quando houver. Os registros mais recentes aparecem primeiro, com numeração decrescente; alterações de raia não são exibidas. `GET /tasks/{task}/status-history` exige `tasks.view`, `tasks.history` e acesso ao projeto. Alterações antigas sem auditoria não podem ser reconstruídas.

## Permissão para transferir tarefas entre sprints

Para mudar uma tarefa de sprint, inclusive pela ação “Levar para próxima sprint”, o perfil precisa de `tasks.update` e `tasks.transfer_sprint`, além de acesso ao projeto. A permissão específica não é exigida para escolher a sprint na criação nem para editar outros dados da tarefa. Por padrão, ela é concedida ao Administrador Geral e pode ser configurada para os demais perfis. O seletor de sprint no detalhe e o botão de próxima sprint obedecem à mesma regra, validada também pela API.

A migration `2027_01_01_000003_remove_task_stage_from_audit_states.php` remove `current_workflow_stage_id` e `workflow_stage_name` dos estados de auditoria de tarefas, preservando os demais campos e registros. A raia atual em `tasks.current_workflow_stage_id` e as tabelas de fluxo continuam necessárias ao Kanban. A migration não tem reversão automática: a recuperação desses dados exige o backup anterior.
