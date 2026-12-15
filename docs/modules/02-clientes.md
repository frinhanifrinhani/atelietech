# Modulo 02 - Clientes

Fonte funcional e tecnica analisada:

- `docs/01-especificacao-mvp.md`
- `docs/02-modelo-dados.md`
- `docs/03-decisoes-arquiteturais-regras-complementares.md`
- `docs/modules/01-autenticacao-usuarios.md`
- `docs/modules/01-frontend-autenticacao-usuarios.md`
- implementacao atual do backend e frontend do Modulo 01

## Objetivo

Implementar o gerenciamento de clientes de ponta a ponta:

```text
PostgreSQL -> Backend Laravel -> API REST -> Frontend Vue
```

Ficaram fora desta etapa: Projetos, Etapas do processo, Kanban, Tarefas, Subtarefas e Anexos.

## Migrations

Migrations criadas:

- `2026_08_24_000005_create_statuses_table.php`
- `2026_08_24_000006_create_clients_table.php`
- `2026_08_24_000007_create_audit_logs_table.php`
- `2026_08_24_000008_add_module_02_check_constraints.php`
- `2026_09_18_000001_add_address_fields_to_clients_table.php`

Tabelas criadas no schema PostgreSQL `atelie-tech`:

- `statuses`
- `clients`
- `audit_logs`

## Tabelas

### `statuses`

Status estruturais por entidade, sem CRUD administrativo no MVP.

Campos principais:

- `id`
- `entity_type`
- `name`
- `slug`
- `is_active`
- `created_at`
- `updated_at`

Constraints e indices:

- PK `id`
- unique `entity_type, slug`
- check de `entity_type` oficial
- checks de `name` e `slug` nao vazios
- indices em `entity_type`, `slug` e `is_active`

### `clients`

Clientes atendidos pelo Atelie Tech.

Campos:

- `id`
- `status_id`
- `company_name`
- `document_type`
- `document_number`
- `phone`
- `address` para número, complemento ou endereço legado
- `postal_code`, `street`, `city` e `state`
- `email`
- `business_area`
- `initial_project_summary`
- `registered_at`
- `created_at`
- `updated_at`
- `deleted_at`

Constraints e indices:

- PK `id`
- FK `status_id -> statuses.id`
- unique `document_type, document_number`
- check `document_type in ('CPF', 'CNPJ')`
- check de tamanho por tipo de documento
- check de `company_name` nao vazio
- indices em `status_id`, `company_name` e `deleted_at`

### `audit_logs`

Auditoria geral para operacoes relevantes.

Campos principais:

- `user_id`
- `operation`
- checks de `operation` e `entity_type` nao vazios
- `entity_type`
- `entity_id`
- `previous_state`
- `new_state`
- `justification`
- `occurred_at`

Indices:

- `entity_type, entity_id, occurred_at`
- `user_id, occurred_at`
- `operation`

## Status

Foi criado `StatusSeeder` com todos os status oficiais definidos na documentacao:

```text
CLIENT: ATIVO, INATIVO
PROJECT: ATIVO, CONCLUIDO, CANCELADO, INATIVO
TASK: ABERTA, EM_ANDAMENTO, CONCLUIDA, CANCELADA
SUBTASK: PENDENTE, CONCLUIDA, CANCELADA
```

Para clientes, o status inicial e sempre resolvido por:

```text
entity_type = CLIENT
slug = ATIVO
```

Nenhuma regra depende de ID numerico fixo.

## Backend

Arquitetura mantida:

```text
Controller -> Service -> Repository -> Model
```

Models criados:

- `App\Models\Status`
- `App\Models\Client`
- `App\Models\AuditLog`

Repositories criados:

- `StatusRepository`
- `ClientRepository`
- `AuditLogRepository`

Services criados:

- `ClientService`
- `AuditLogService`

Controller criado:

- `Api\ClientController`

Requests criados:

- `StoreClientRequest`
- `UpdateClientRequest`
- `ChangeClientStatusRequest`

Resources criados:

- `ClientResource`
- `StatusResource`

Rule criada:

- `ValidFiscalDocument`

## API

Rotas implementadas sob o prefixo real da aplicacao, `v1`:

```http
GET    /api/v1/clients
POST   /api/v1/clients
GET    /api/v1/clients/{client}
PUT    /api/v1/clients/{client}
PATCH  /api/v1/clients/{client}
PATCH  /api/v1/clients/{client}/status
DELETE /api/v1/clients/{client}
```

Permissoes:

- `clients.view`: listagem e detalhe
- `clients.create`: cadastro
- `clients.update`: atualizacao
- `clients.inactivate`: alternancia `ATIVO`/`INATIVO`
- `clients.delete`: exclusao logica

Decisao tecnica: a reativacao usa a mesma permissao `clients.inactivate`, pois a matriz oficial nao possui `clients.activate`.

## Endereço e CEP

Nos formulários de cadastro e edição, ao digitar oito dígitos no CEP, o navegador consulta o ViaCEP e preenche Rua, Cidade e Estado (UF) quando disponíveis. Os campos permanecem editáveis. CEP inexistente, rua ausente na resposta ou falha de rede permitem continuar com preenchimento manual. O CEP é armazenado sem máscara e o conteúdo anterior de `address` é preservado.

A API aceita `postal_code` com oito dígitos, `street` com até 255 caracteres, `city` com até 150 e `state` com dois caracteres. Os campos são opcionais. A UF é normalizada em maiúsculas.

## Validacao CPF/CNPJ

O backend:

- aceita `CPF` e `CNPJ`;
- normaliza `document_number` para somente numeros;
- valida tamanho: CPF com 11 digitos e CNPJ com 14 digitos;
- rejeita sequencias repetidas;
- valida digitos verificadores;
- aplica unicidade por `document_type, document_number`, inclusive quando houver registro com soft delete.

A validacao fica centralizada em `App\Rules\ValidFiscalDocument`.

## Regras

Cadastro:

- recebe apenas dados cadastrais;
- nao aceita `status_id`;
- nao aceita `registered_at`;
- define `registered_at` automaticamente;
- define status inicial `CLIENT / ATIVO`.

Atualizacao:

- nao altera status funcional;
- nao altera `registered_at`;
- valida documento e duplicidade.

Status:

- `PATCH /api/v1/clients/{client}/status` aceita `ATIVO` ou `INATIVO`;
- resolve status por `entity_type + slug`.

Exclusao:

- utiliza soft delete em `deleted_at`;
- nao remove fisicamente registros pela API comum;
- registros removidos nao aparecem em consultas normais.

## Auditoria

Operacoes auditadas em `audit_logs`:

- `CREATE`
- `UPDATE`
- `DELETE`

A mudanca de status funcional tambem gera `UPDATE` com justificativa `Alteracao de status funcional`, mantendo consistencia com o escopo inicial de eventos de Cliente.

## Frontend

Arquivos criados:

- `src/services/clientService.js`
- `src/utils/documentUtils.js`
- `src/components/ClientForm.vue`
- `src/views/clients/ClientListView.vue`
- `src/views/clients/ClientCreateView.vue`
- `src/views/clients/ClientDetailView.vue`
- `src/views/clients/ClientEditView.vue`

Arquivos alterados:

- `src/router/index.js`
- `src/layouts/AppLayout.vue`
- `tests/unit/routerMeta.test.js`

Rotas frontend:

```text
/clients
/clients/create
/clients/:id
/clients/:id/edit
```

Menu:

- item `Clientes` exibido somente com `clients.view`.

Telas:

- listagem com busca, filtro por status, ordenacao, seletor de resultados por pagina e paginacao numerada;
- cadastro;
- edicao;
- detalhes;
- inativacao;
- reativacao;
- exclusao logica.

A listagem de clientes aceita os parametros `search`, `status`, `sort`, `direction`, `per_page` e `page` via API. O seletor de resultados por pagina permite `5`, `10`, `25` e `50`, usando `10` como padrao. A paginacao exibe numeros de pagina clicaveis, alem de controles de pagina anterior e proxima.

Na tabela, o nome do cliente funciona como link para a tela de visualizacao quando o usuario possui `clients.view`. As acoes de linha foram agrupadas em dropdown para reduzir a largura ocupada pela coluna de acoes e manter a listagem mais legivel.

Datas exibidas no frontend sao formatadas no padrao `dd/mm/yyyy`.

Mascaras:

- CPF: `000.000.000-00`
- CNPJ: `00.000.000/0000-00`
- telefone: `(00) 0000-0000` ou `(00) 00000-0000`

O frontend remove mascara antes de enviar documento, mas o backend continua normalizando e validando.

## Testes

Backend:

- `tests/Feature/ClientManagementTest.php`

Cobertura principal:

- cadastro valido com CPF;
- cadastro valido com CNPJ;
- status inicial `CLIENT / ATIVO`;
- `registered_at` automatico;
- CPF invalido;
- CNPJ invalido;
- campos obrigatorios;
- e-mail invalido;
- documento duplicado, inclusive com soft delete;
- e-mail nao unico;
- autorizacao 401/403;
- atualizacao sem alterar status;
- inativacao e reativacao;
- soft delete;
- busca, filtro, ordenacao, paginacao e selecao de resultados por pagina;
- auditoria `CREATE`, `UPDATE`, `DELETE`;
- garantia de `clients.status_id` apontando para `CLIENT`.

Frontend:

- `tests/unit/documentUtils.test.js`
- `tests/unit/routerMeta.test.js`

Cobertura principal:

- mascara CPF;
- mascara CNPJ;
- mascara telefone;
- remocao de caracteres nao numericos;
- guards e permissoes das rotas de Clientes.

## Comandos executados

Backend:

```bash
php artisan test
php artisan route:list --path=v1
php artisan migrate
php artisan db:seed --class=StatusSeeder
php artisan migrate:status
```

Resultado backend:

```text
30 testes passaram
155 assertions
18 rotas em route:list, incluindo 6 rotas de Clientes
```

Frontend:

```bash
npm test
npm run build
```

Resultado frontend:

```text
3 arquivos de teste passaram
10 testes passaram
build Vite concluido com sucesso
```

## Validacao do schema

Validado no PostgreSQL local:

```text
current_schema() = atelie-tech
```

Tabelas encontradas:

- `audit_logs`
- `clients`
- `statuses`

Status oficiais encontrados:

```text
CLIENT: 2
PROJECT: 4
SUBTASK: 3
TASK: 4
```

Constraints relevantes encontradas:

- `statuses_entity_type_slug_unique`
- `clients_document_type_document_number_unique`
- `clients_status_id_foreign`
- `audit_logs_user_id_foreign`

## Limitacoes

- Nao ha CRUD administrativo de status no MVP.
- Nao ha Projeto associado ao Cliente nesta etapa.
- A tela de detalhes nao exibe projetos reais.
- Reativacao usa `clients.inactivate` por decisao tecnica, pois nao existe `clients.activate` na matriz oficial.

## Confirmacao de escopo

O Modulo 03 - Projetos nao foi iniciado.
