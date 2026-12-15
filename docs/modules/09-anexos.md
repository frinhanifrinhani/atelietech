# Modulo 09 - Anexos

Fonte funcional e tecnica analisada:

- `docs/01-especificacao-mvp.md`
- `docs/02-modelo-dados.md`
- `docs/03-decisoes-arquiteturais-regras-complementares.md`
- todos os documentos existentes em `docs/modules/`
- implementacao atual do backend, frontend, migrations, seeders, permissoes, rotas e testes

Na revisao de 2026-09-18, a documentacao de Subtarefas e os relatorios de QA estao presentes em `docs/modules/08-subtarefas.md` e `docs/qa/`.

## Objetivo

Permitir que usuarios autorizados gerenciem arquivos privados vinculados diretamente a uma Tarefa:

```text
Task -> Attachments
```

Nao foram implementados anexos em Projeto, Cliente, Subtarefa, Usuario ou Etapa.

## Migration e tabela

Migration criada:

- `2026_09_17_000001_create_attachments_table.php`

Tabela:

- `attachments`

Campos: `id`, `task_id`, `original_name`, `stored_name`, `path`, `disk`, `mime_type`, `extension`, `size`, `uploaded_by_user_id`, timestamps e `deleted_at`.

FKs:

- `task_id -> tasks.id`
- `uploaded_by_user_id -> users.id`

Indices:

- `task_id`
- `uploaded_by_user_id`
- `deleted_at`
- `task_id, deleted_at`

## Storage

Anexos usam Laravel Filesystem por `Storage`, com disk configuravel:

```text
ATTACHMENTS_DISK=local
```

O disk e lido de `config('attachments.disk')`. O disk `local` do projeto aponta para storage privado. O download ocorre apenas por endpoint autenticado e autorizado.

Organizacao fisica:

```text
tasks/{task_id}/attachments/{uuid}.{ext}
```

A API nao retorna `path`, `stored_name` ou `disk` para o frontend.

## Limites e tipos

Limite por arquivo: 10 MB.

Extensoes permitidas:

```text
pdf, jpg, jpeg, png, webp, doc, docx, xls, xlsx, txt, csv, zip
```

O backend valida arquivo presente, upload valido, tamanho, extensao, MIME detectado, tarefa existente e permissao. O frontend replica tamanho/extensao apenas para UX.

## Backend

Arquivos criados:

- `app/Models/Attachment.php`
- `app/Repositories/AttachmentRepository.php`
- `app/Services/AttachmentService.php`
- `app/Http/Controllers/Api/AttachmentController.php`
- `app/Http/Requests/StoreAttachmentRequest.php`
- `app/Http/Resources/AttachmentResource.php`
- `config/attachments.php`

Arquivos alterados:

- `app/Models/Task.php`
- `app/Models/User.php`
- `routes/api.php`
- `.env.example`

Arquitetura preservada:

```text
Controller -> Service -> Repository -> Model
```

## API

Rotas sob `v1`:

```http
GET    /api/v1/tasks/{task}/attachments
POST   /api/v1/tasks/{task}/attachments
GET    /api/v1/attachments/{attachment}
GET    /api/v1/attachments/{attachment}/download
DELETE /api/v1/attachments/{attachment}
```

Permissoes:

- `attachments.view`: listar, consultar metadados e baixar;
- `attachments.upload`: enviar arquivo;
- `attachments.delete`: excluir logicamente.

## Auditoria

Eventos em `audit_logs`:

- `UPLOAD`, `entity_type = ATTACHMENT`
- `DELETE`, `entity_type = ATTACHMENT`

O registro tambem guarda `uploaded_by_user_id`.

## Exclusao

`Attachment` usa `SoftDeletes`. A exclusao logica preenche `deleted_at`, remove o anexo da operacao normal e preserva metadados e arquivo fisico. Nao ha garbage collector neste modulo.

## Consistencia Storage x Banco

Se o arquivo for salvo e a persistencia no banco falhar, o arquivo recem-criado e removido como compensacao. Essa compensacao ocorre somente em falha de upload, nao em exclusao funcional.

## Frontend

### Anexos na criacao da tarefa (2026-09-18)

Com `attachments.upload`, `TaskForm.vue` oferece selecao multipla opcional, lista nome/tamanho
e permite remover arquivos antes da criacao. Os arquivos ficam apenas no estado local:
nao ha tarefa temporaria, ID artificial, registro orfao ou DELETE para remover uma selecao.
Validacao de extensao/tamanho e compartilhada com o upload da tarefa existente em
`src/utils/attachmentUtils.js`. O backend continua sendo a autoridade de validacao.

`ProjectDetailView.vue` orquestra POST `/api/v1/tasks` e, apos receber `task.id`, executa
sequencialmente um POST `/api/v1/tasks/{task.id}/attachments` por arquivo via FormData.
Zero arquivos e permitido. Falha da tarefa preserva formulario e selecao, sem iniciar uploads.
Falha de um upload nao interrompe os demais nem desfaz a tarefa ou anexos enviados.
Ao terminar, a modal fecha, o Kanban/lista atualiza e o feedback identifica arquivos com falha.
O usuario pode reenvia-los pela secao de anexos da tarefa criada.

No detalhe, `attachments.upload` controla envio independentemente de `tasks.update` ou
`attachments.view`. Listagem/download exigem `attachments.view`; exclusao continua exigindo
`attachments.delete`. Uploads e exclusoes atualizam apenas a secao de anexos e preservam
o rascunho nao salvo de titulo/descricao. Nao houve alteracao de API, TaskService ou auditoria.

Arquivos criados:

- `src/services/attachmentService.js`

Arquivos alterados:

- `src/views/projects/ProjectDetailView.vue`
- `src/assets/main.css`

Integracao:

- anexos aparecem no modal de detalhe da Tarefa;
- upload usa `FormData`;
- download usa Axios com `responseType: 'blob'`;
- exclusao exige confirmacao;
- UI respeita `attachments.view`, `attachments.upload` e `attachments.delete`.

## Testes

Backend:

- `tests/Feature/AttachmentManagementTest.php`

Frontend:

- `tests/unit/attachmentService.test.js`
- `tests/unit/ProjectDetailTasks.test.js`

Cobertura inclui schema, upload, download, autorizacao, tipos/tamanho, mass assignment, tarefa soft deleted, arquivo fisico ausente, soft delete preservando arquivo, nomes duplicados e path traversal.

## Decisoes de seguranca

- Anexos sao privados.
- Nao ha URL publica permanente.
- Nao ha storage binario no banco.
- Nome fisico e gerado por UUID.
- Nome original e apenas metadado.
- O MVP nao executa antivirus; isso deve ser reavaliado antes de uso em producao com uploads nao confiaveis em escala relevante.

## Fora do escopo

Nao foram implementados preview, versionamento, links publicos, pastas, tags, anexos de Subtarefas ou Modulo 10.
