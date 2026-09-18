# Ajustes de Tarefas e Anexos - Modulos 07 e 09

Data: 2026-09-18.

## Escopo e analise

Documentacao principal, modulos 07/08/09 e relatorios de QA foram consultados.
Componentes reais analisados: TaskForm.vue, ProjectDetailView.vue, ConfirmModal.vue,
SubtaskForm.vue, servicos de tarefa/anexo/subtarefa, requests e configuracao backend.
O repositorio ja continha alteracoes pendentes de trabalhos anteriores.

Alteracoes desta entrega:
- frontend/src/components/TaskForm.vue
- frontend/src/components/ConfirmModal.vue
- frontend/src/views/projects/ProjectDetailView.vue
- frontend/src/utils/attachmentUtils.js (novo)
- frontend/tests/unit/ProjectDetailTasks.test.js
- frontend/tests/browser/task-attachments.cjs (novo)
- docs/modules/07-tarefas.md
- docs/modules/09-anexos.md
- este relatorio

Nenhuma alteracao backend foi necessaria.

## Antes e depois

Antes: anexos so eram selecionados depois de criar a tarefa; a modal de detalhe exigia
Editar para abrir outro formulario de titulo/descricao.

Agora: o formulario permite zero, um ou varios arquivos. A tarefa existente abre
diretamente editavel com tasks.update, sem o botao intermediario Editar.
A acao da lista abre a mesma modal de detalhe. Sem tasks.update, permanece somente leitura.

## Criacao e uploads

Arquivos ficam em memoria no TaskForm, com nome/tamanho, selecao multipla e remocao local.
Remover arquivo selecionado nao chama DELETE. Tipo e limite de 10 MB usam validacao
compartilhada com o upload existente; backend continua sendo autoridade.

POST /v1/tasks cria a tarefa primeiro. O frontend usa o ID retornado em um POST
/v1/tasks/{id}/attachments por arquivo, sequencialmente, mantendo o contrato FormData.
Falha de criacao mantem modal, campos e arquivos; nenhum upload e iniciado.
Falha de upload nao interrompe os seguintes, nao recria nem apaga tarefa/anexos.
O feedback identifica os nomes e erros dos arquivos que falharam. Ao terminar,
a modal fecha e Kanban/lista recarrega. Reenvio pode ser feito no detalhe.

## Edicao e independencia

Titulo e descricao usam rascunho separado de selectedTask e valores originais.
Dirty compara os dois campos; restaurar valores originais desabilita Salvar.
Descricao null e string vazia sao equivalentes. Nao ha trim da descricao no frontend.
Titulo conserva normalizacao existente.

PATCH /v1/tasks/{id} envia somente title e description.
Salvar permanece visivel e desabilitado sem dirty; durante envio mostra Salvando...
e impede duplicacao. Sucesso atualiza card, valores persistidos e originais,
limpa dirty, mostra feedback e mantem modal aberta. Erro preserva rascunho e dirty.

O X solicita Continuar editando ou Descartar alteracoes. Nao ha salvamento automatico.
Backdrop e ESC nao fechavam a modal e continuam sem fechar.
Upload/delete atualizam anexos; subtarefas e atribuicoes atualizam seus estados,
sem sincronizar o rascunho. O retorno do salvamento basico faz merge somente dos campos
basicos, preservando resultados de operacoes secundarias.

## Permissoes e APIs

- tasks.create: cria tarefa, inclusive sem attachments.upload.
- tasks.view: acesso aos dados.
- tasks.update: edicao basica e Salvar.
- tasks.assign: responsavel e colaboradores.
- attachments.upload: seletor e envio, independente de tasks.update e attachments.view.
- attachments.view: lista/download.
- attachments.delete: exclusao.
- subtasks.*: controles existentes preservados.

Reutilizados POST /v1/tasks, PATCH /v1/tasks/{id}, POST/GET
/v1/tasks/{id}/attachments e DELETE /v1/attachments/{id}, alem de APIs existentes
de download, atribuicoes e subtarefas. Nenhum endpoint novo.
Auditoria continua nos servicos existentes: UPDATE Task, UPLOAD/DELETE Attachment.

## Verificacao

Baseline:
- Backend: 98 testes aprovados, 873 assertions, zero failures/errors.
- Frontend: 58 testes aprovados.

Regressao final:
- php artisan migrate:status: 19 migrations Ran.
- php artisan route:list --path=v1: 71 rotas.
- php artisan test: 98 aprovados, 873 assertions, zero failures/errors.
- npm test: 15 arquivos, 72 testes aprovados, zero failures.
- npm run build: aprovado, 196 modulos transformados.
- Lint: nao existe script configurado no frontend.

Foram adicionados 14 casos frontend (incluindo parametrizacao) cobrindo selecao de
0/1/3 arquivos, permissoes, remocao local, validacao, falha da tarefa, ID retornado,
falha parcial, dirty, restauracao dos originais, descricao vazia, payload restrito,
sucesso, erro, duplicacao, modal aberta, confirmacao de descarte e independencia
durante upload, conclusao de subtarefa e atribuicao.

Teste adicional em Chrome/Playwright:
- Desktop 1440x1000: aprovado.
- Mobile 390x844: aprovado.
- Criacao com dois anexos e ordem create/upload/upload.
- Abertura listando ambos os anexos.
- Edicao direta, Salvar desabilitado inicialmente e reabertura com dados persistidos.
- Upload com titulo/descricao nao salvos, seguido de salvamento.
- Continuar editando e descartar.
- Sem erros JavaScript; formulario sem overflow horizontal.
- Capturas inspecionadas visualmente.

O teste de navegador usa API simulada e estado em memoria; nao equivale a um teste
manual com API/banco reais. Persistencia, permissoes e auditoria backend foram
validadas pela suite PHP existente. Nao foram criados dados de QA no banco local.
A primeira tentativa do Chrome expirou ao aguardar um clique; a execucao com
GPU desabilitada/reducao de movimento e a repeticao final passaram.

Reproducao do navegador: Vite em 127.0.0.1:5174, Playwright disponivel via NODE_PATH,
node tests/browser/task-attachments.cjs. Playwright foi instalado em diretorio
temporario, sem alterar package.json/lockfile do projeto.

Capturas: %TEMP%/atelietech-create-1440.png, atelietech-detail-1440.png,
atelietech-create-390.png e atelietech-detail-390.png.

## Git e confirmacoes

RN22 e workflow nao foram alterados nesta entrega. Nenhum dado existente foi apagado.
Nenhum modulo posterior foi iniciado. Nao houve commit ou push.
git diff --check reportou linhas vazias no EOF em alteracoes preexistentes e avisos
LF/CRLF. Nao foi feita normalizacao ampla de arquivos fora do escopo.

Os resultados abaixo sao globais do worktree e incluem trabalho anterior.
git diff --stat nao contabiliza arquivos ainda nao rastreados.

### git status --short

```text
 M backend/.env.example
 M backend/app/Http/Resources/TaskResource.php
 M backend/app/Models/Status.php
 M backend/app/Models/Task.php
 M backend/app/Models/User.php
 M backend/app/Repositories/TaskRepository.php
 M backend/app/Services/ProjectService.php
 M backend/database/seeders/RolePermissionSeeder.php
 M backend/routes/api.php
 M backend/tests/Feature/PermissionMatrixTest.php
 M backend/tests/Feature/ProjectManagementTest.php
 M backend/tests/Feature/TaskManagementTest.php
 M docs/01-especificacao-mvp.md
 M docs/02-modelo-dados.md
 M docs/03-decisoes-arquiteturais-regras-complementares.md
 M docs/modules/01-autenticacao-usuarios.md
 M docs/modules/03-projetos.md
 M docs/modules/04-configuracao-processo.md
 M docs/modules/05-kanban-processo.md
 M docs/modules/07-tarefas.md
 M frontend/src/assets/main.css
 M frontend/src/components/ConfirmModal.vue
 M frontend/src/components/TaskForm.vue
 M frontend/src/layouts/AppLayout.vue
 M frontend/src/router/index.js
 M frontend/src/views/dashboard/DashboardView.vue
 M frontend/src/views/projects/ProjectCreateView.vue
 M frontend/src/views/projects/ProjectDetailView.vue
 M frontend/src/views/projects/ProjectEditView.vue
 M frontend/src/views/projects/ProjectKanbanView.vue
 M frontend/src/views/projects/ProjectListView.vue
 M frontend/tests/unit/ProjectDetailTasks.test.js
 M frontend/tests/unit/ProjectKanbanView.test.js
?? backend/app/Http/Controllers/Api/AttachmentController.php
?? backend/app/Http/Controllers/Api/SubtaskController.php
?? backend/app/Http/Requests/AddSubtaskCollaboratorRequest.php
?? backend/app/Http/Requests/AssignSubtaskResponsibleRequest.php
?? backend/app/Http/Requests/StoreAttachmentRequest.php
?? backend/app/Http/Requests/StoreSubtaskRequest.php
?? backend/app/Http/Requests/UpdateSubtaskRequest.php
?? backend/app/Http/Resources/AttachmentResource.php
?? backend/app/Http/Resources/SubtaskResource.php
?? backend/app/Models/Attachment.php
?? backend/app/Models/Subtask.php
?? backend/app/Models/SubtaskCollaborator.php
?? backend/app/Repositories/AttachmentRepository.php
?? backend/app/Repositories/SubtaskRepository.php
?? backend/app/Services/AttachmentService.php
?? backend/app/Services/SubtaskService.php
?? backend/config/attachments.php
?? backend/database/migrations/2026_09_15_000001_create_subtasks_tables.php
?? backend/database/migrations/2026_09_16_000001_create_task_code_sequence.php
?? backend/database/migrations/2026_09_17_000001_create_attachments_table.php
?? backend/tests/Feature/AttachmentManagementTest.php
?? backend/tests/Feature/SubtaskManagementTest.php
?? docs/modules/08-subtarefas.md
?? docs/modules/09-anexos.md
?? docs/qa/
?? frontend/src/components/SubtaskForm.vue
?? frontend/src/services/attachmentService.js
?? frontend/src/services/subtaskService.js
?? frontend/src/utils/attachmentUtils.js
?? frontend/tests/browser/
?? frontend/tests/unit/DashboardView.test.js
?? frontend/tests/unit/ProjectListView.test.js
?? frontend/tests/unit/attachmentService.test.js
?? frontend/tests/unit/subtaskService.test.js
```

### git diff --stat

```text
backend/.env.example                               |   2 +-
 backend/app/Http/Resources/TaskResource.php        |   9 +
 backend/app/Models/Status.php                      |   9 +
 backend/app/Models/Task.php                        |  10 +
 backend/app/Models/User.php                        |   5 +
 backend/app/Repositories/TaskRepository.php        |  59 ++-
 backend/app/Services/ProjectService.php            |  10 +
 backend/database/seeders/RolePermissionSeeder.php  |  16 +
 backend/routes/api.php                             |  19 +
 backend/tests/Feature/PermissionMatrixTest.php     |  16 +
 backend/tests/Feature/ProjectManagementTest.php    |  74 ++-
 backend/tests/Feature/TaskManagementTest.php       |  43 ++
 docs/01-especificacao-mvp.md                       |  28 +-
 docs/02-modelo-dados.md                            |  67 ++-
 ...decisoes-arquiteturais-regras-complementares.md |  46 +-
 docs/modules/01-autenticacao-usuarios.md           |   8 +-
 docs/modules/03-projetos.md                        |  11 +-
 docs/modules/04-configuracao-processo.md           |   2 +-
 docs/modules/05-kanban-processo.md                 |   4 +-
 docs/modules/07-tarefas.md                         |  28 +-
 frontend/src/assets/main.css                       | 213 ++++++++
 frontend/src/components/ConfirmModal.vue           |   6 +-
 frontend/src/components/TaskForm.vue               | 123 +++--
 frontend/src/layouts/AppLayout.vue                 |   4 +
 frontend/src/router/index.js                       |   7 +
 frontend/src/views/dashboard/DashboardView.vue     |  81 +++
 frontend/src/views/projects/ProjectCreateView.vue  |   2 +
 frontend/src/views/projects/ProjectDetailView.vue  | 588 +++++++++++++++++++--
 frontend/src/views/projects/ProjectEditView.vue    |   3 +-
 frontend/src/views/projects/ProjectKanbanView.vue  |  14 +-
 frontend/src/views/projects/ProjectListView.vue    |   5 +
 frontend/tests/unit/ProjectDetailTasks.test.js     | 358 ++++++++++++-
 frontend/tests/unit/ProjectKanbanView.test.js      |   3 +
 33 files changed, 1754 insertions(+), 119 deletions(-)
```

O diretorio docs/qa/ ja aparece como nao rastreado e inclui este relatorio.

