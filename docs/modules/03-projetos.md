# Modulo 03 - Projetos

Fonte funcional e tecnica analisada:

- `docs/01-especificacao-mvp.md`
- `docs/02-modelo-dados.md`
- `docs/03-decisoes-arquiteturais-regras-complementares.md`
- `docs/modules/01-autenticacao-usuarios.md`
- `docs/modules/01-frontend-autenticacao-usuarios.md`
- `docs/modules/02-clientes.md`
- implementacao atual do backend e frontend dos modulos 01 e 02

## Objetivo

Implementar o gerenciamento de projetos de ponta a ponta:

```text
PostgreSQL -> Backend Laravel -> API REST -> Frontend Vue
```

Ficaram fora desta etapa: Ciclos, Etapas do processo, Kanban, Tarefas, Subtarefas e Anexos.

## Migration

Migration criada:

- `2026_08_27_000001_create_projects_table.php`

Tabela criada no schema PostgreSQL `atelie-tech`:

- `projects`

## Tabela `projects`

Campos:

- `id`
- `client_id`
- `status_id`
- `name`
- `description`
- `created_at`
- `updated_at`
- `deleted_at`

Constraints e indices:

- PK `id`
- FK `client_id -> clients.id`
- FK `status_id -> statuses.id`
- check PostgreSQL de `name` nao vazio
- indices em `client_id`, `status_id`, `name` e `deleted_at`

## Status

Projetos usam a tabela centralizada `statuses`.

Status oficiais da entidade `PROJECT`:

```text
ATIVO
CONCLUIDO
CANCELADO
INATIVO
```

O status inicial de todo projeto criado pela API e:

```text
entity_type = PROJECT
slug = ATIVO
```

Nenhuma regra depende de ID numerico fixo. A compatibilidade entre projeto e status e resolvida na camada Service por `entity_type + slug`.

Nesta etapa, a acao funcional implementada permite alternar somente entre `ATIVO` e `INATIVO`. `CONCLUIDO` e `CANCELADO` permanecem como status oficiais consultaveis/filtraveis, mas nao receberam fluxo de conclusao ou cancelamento porque esses processos pertencem a regras futuras ainda nao implementadas.

## Backend

Arquitetura mantida:

```text
Controller -> Service -> Repository -> Model
```

Arquivos criados:

- `app/Models/Project.php`
- `app/Repositories/ProjectRepository.php`
- `app/Services/ProjectService.php`
- `app/Http/Controllers/Api/ProjectController.php`
- `app/Http/Requests/StoreProjectRequest.php`
- `app/Http/Requests/UpdateProjectRequest.php`
- `app/Http/Requests/ChangeProjectStatusRequest.php`
- `app/Http/Resources/ProjectResource.php`

Arquivos alterados:

- `app/Models/Client.php`
- `app/Models/Status.php`
- `routes/api.php`

Relacionamentos:

- `Project belongsTo Client`
- `Project belongsTo Status`
- `Client hasMany Projects`
- `Status hasMany Projects`

## API

Rotas implementadas sob o prefixo real da aplicacao, `v1`:

```http
GET    /v1/projects
POST   /v1/projects
GET    /v1/projects/{project}
PUT    /v1/projects/{project}
PATCH  /v1/projects/{project}
PATCH  /v1/projects/{project}/status
DELETE /v1/projects/{project}
```

Permissoes:

- `projects.view`: listagem e detalhe
- `projects.create`: cadastro
- `projects.update`: atualizacao
- `projects.inactivate`: alternancia `ATIVO`/`INATIVO`
- `projects.delete`: exclusao logica

Decisao tecnica: a reativacao usa a mesma permissao `projects.inactivate`, seguindo o padrao aplicado ao modulo de Clientes.

## Listagem

`GET /v1/projects` retorna colecao paginada e aceita parametros opcionais:

- `search`: busca por nome do projeto, nome do cliente ou documento do cliente
- `client_id`: filtra projetos de um cliente
- `status`: aceita `ATIVO`, `INATIVO`, `CONCLUIDO` ou `CANCELADO`
- `sort`: aceita `name`, `created_at` ou `updated_at`
- `direction`: aceita `asc` ou `desc`
- `per_page`: aceita `5`, `10`, `25` ou `50`; padrao `10`
- `page`: pagina desejada

Ordenacoes nao permitidas retornam ao padrao seguro por `name`.

## Regras

Cadastro:

- recebe `client_id`, `name` e `description`;
- nao aceita `status_id`;
- valida existencia do cliente;
- define status inicial `PROJECT / ATIVO`;
- grava auditoria `CREATE`.

Atualizacao:

- permite alterar cliente, nome e descricao;
- nao altera status funcional;
- rejeita `status_id`;
- grava auditoria `UPDATE`.

Status:

- `PATCH /v1/projects/{project}/status` aceita somente `ATIVO` ou `INATIVO`;
- resolve status por `PROJECT + slug`;
- grava auditoria `UPDATE` com justificativa `Alteracao de status funcional`.

Exclusao:

- utiliza soft delete em `deleted_at`;
- registros removidos nao aparecem em consultas normais;
- grava auditoria `DELETE`.

## Resource

`ProjectResource` retorna:

- `id`
- `name`
- `description`
- `status`
- `client`
- `created_at`
- `updated_at`

O cliente e retornado como objeto reduzido:

```json
{
  "id": 1,
  "company_name": "Cliente Exemplo"
}
```

## Frontend

Arquivos criados:

- `src/services/projectService.js`
- `src/components/ProjectForm.vue`
- `src/views/projects/ProjectListView.vue`
- `src/views/projects/ProjectCreateView.vue`
- `src/views/projects/ProjectDetailView.vue`
- `src/views/projects/ProjectEditView.vue`

Arquivos alterados:

- `src/router/index.js`
- `src/layouts/AppLayout.vue`
- `src/components/StatusBadge.vue`
- `src/views/clients/ClientDetailView.vue`
- `src/assets/main.css`

Rotas frontend:

```text
/projects
/projects/create
/projects/:id
/projects/:id/edit
```

Menu:

- item `Projetos` exibido somente com `projects.view`.

Telas:

- listagem com busca, filtro por cliente, filtro por status, ordenacao, seletor de resultados por pagina e paginacao numerada;
- cadastro;
- edicao;
- detalhes;
- inativacao;
- reativacao;
- exclusao logica.

Na tabela, o nome do projeto funciona como link para a tela de visualizacao quando o usuario possui `projects.view`. As acoes de linha ficam agrupadas em dropdown para reduzir a largura ocupada pela coluna de acoes.

O formulario de projeto carrega clientes reais pela API e envia apenas `client_id`, `name` e `description`. O status nao fica exposto no cadastro/edicao.

Datas exibidas no frontend sao formatadas no padrao `dd/mm/yyyy`.

## Integracao com Clientes

A tela de detalhe de cliente passou a exibir uma secao `Projetos do cliente` quando o usuario possui `projects.view`.

Essa secao consome:

```http
GET /v1/projects?client_id={id}
```

Quando o usuario possui `projects.create`, a tela de cliente exibe acao para criar um novo projeto com o cliente pre-selecionado:

```text
/projects/create?client_id={id}
```

## Testes

Backend:

- `tests/Feature/ProjectManagementTest.php`

Cobertura principal:

- cadastro com status inicial `PROJECT / ATIVO`;
- rejeicao de campos obrigatorios;
- rejeicao de `status_id` externo;
- autorizacao 401/403;
- atualizacao sem alterar status;
- inativacao e reativacao;
- rejeicao de conclusao/cancelamento pelo endpoint funcional;
- soft delete;
- busca por projeto, cliente e documento;
- filtro por cliente;
- filtro por status;
- paginacao e selecao de resultados por pagina;
- auditoria `CREATE`, `UPDATE`, `DELETE`;
- garantia de `projects.status_id` apontando para `PROJECT`.

Frontend:

- validacao por build Vite;
- rotas protegidas por `requiredPermission`;
- consumo de endpoints reais por `projectService`.

## Comandos de validacao

Backend:

```bash
php artisan migrate
php artisan test --filter=ProjectManagementTest --do-not-cache-result
php artisan test
php artisan route:list --path=api
```

Frontend:

```bash
npm run build
```
