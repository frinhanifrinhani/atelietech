# Modulo 04 - Configuracao do Processo

Fonte funcional e tecnica analisada:

- `docs/01-especificacao-mvp.md`
- `docs/02-modelo-dados.md`
- `docs/03-decisoes-arquiteturais-regras-complementares.md`
- `docs/modules/01-autenticacao-usuarios.md`
- `docs/modules/01-frontend-autenticacao-usuarios.md`
- `docs/modules/02-clientes.md`
- `docs/modules/03-projetos.md`
- implementacao atual do backend e frontend dos modulos 01, 02 e 03

## Objetivo

Implementar a administracao das etapas macro do processo de atendimento/desenvolvimento:

```text
PostgreSQL -> Backend Laravel -> API REST -> Frontend Vue
```

Ficaram fora desta etapa: movimentacao de Projetos, Kanban do Processo, Tarefas, Subtarefas, Anexos e demais modulos posteriores.

## Migration

Migration criada:

- `2026_08_28_000001_create_process_stages_table.php`

Tabela criada no schema PostgreSQL `atelie-tech`:

- `process_stages`

## Tabela `process_stages`

Campos:

- `id`
- `name`
- `description`
- `sort_order`
- `is_active`
- `require_completed_tasks`
- `created_at`
- `updated_at`

Constraints e indices:

- PK `id`
- unique `name`
- check PostgreSQL de `sort_order > 0`
- check PostgreSQL de `name` nao vazio
- indice normal `process_stages(is_active, sort_order)`
- indice normal `process_stages(sort_order)`

Nao existe `status_id` nesta tabela. Etapas usam `is_active` para ativacao/inativacao.

Nao existe constraint `UNIQUE` em `sort_order`; a ordenacao e reorganizada pela camada Service dentro de transacao.

## Seeder

Seeder criado:

- `ProcessStageSeeder`

Etapas iniciais:

```text
1 Planejamento
2 Diagnóstico
3 Design
4 Implementação
5 Implantação
6 Evolução
7 Manutenção
```

Todas iniciam com:

```text
is_active = true
require_completed_tasks = false
```

Decisao tecnica: como a documentacao consolidada nao define valor inicial explicito por etapa para `require_completed_tasks`, o seeder utiliza `false` como default estrutural para todas.

O seeder e idempotente e usa `updateOrCreate` por `name`, evitando duplicidades em novas execucoes.

## Backend

Arquitetura mantida:

```text
Controller -> Service -> Repository -> Model
```

Arquivos criados:

- `app/Models/ProcessStage.php`
- `app/Repositories/ProcessStageRepository.php`
- `app/Services/ProcessStageService.php`
- `app/Http/Controllers/Api/ProcessStageController.php`
- `app/Http/Requests/StoreProcessStageRequest.php`
- `app/Http/Requests/UpdateProcessStageRequest.php`
- `app/Http/Requests/ReorderProcessStagesRequest.php`
- `app/Http/Requests/ChangeProcessStageStatusRequest.php`
- `app/Http/Resources/ProcessStageResource.php`
- `database/seeders/ProcessStageSeeder.php`

Arquivos alterados:

- `database/seeders/DatabaseSeeder.php`
- `routes/api.php`

## Model

`ProcessStage` possui casts para:

- `sort_order -> integer`
- `is_active -> boolean`
- `require_completed_tasks -> boolean`
- `created_at -> datetime`
- `updated_at -> datetime`

Nao ha regra negocial complexa no Model.

## Repository

`ProcessStageRepository` concentra:

- listagem ordenada por `sort_order, id`
- filtro opcional por `is_active`
- busca por ID
- criacao
- atualizacao
- calculo do proximo `sort_order`
- persistencia da reordenacao

## Service

`ProcessStageService` concentra:

- listagem
- visualizacao
- criacao
- atualizacao
- reordenacao transacional
- ativacao/inativacao
- auditoria
- bloqueio de inativacao por Projetos ativos posicionados na etapa

A regra de bloqueio de inativacao consulta Projetos ativos com `current_process_stage_id` apontando para a etapa.

## API

Rotas implementadas sob o prefixo real da aplicacao, `v1`:

```http
GET    /api/v1/process-stages
POST   /api/v1/process-stages
GET    /api/v1/process-stages/{processStage}
PUT    /api/v1/process-stages/{processStage}
PATCH  /api/v1/process-stages/{processStage}
PUT    /api/v1/process-stages/reorder
PATCH  /api/v1/process-stages/{processStage}/status
```

Permissoes:

- `process_stages.view`: listagem e visualizacao
- `process_stages.create`: cadastro
- `process_stages.update`: atualizacao
- `process_stages.reorder`: reordenacao
- `process_stages.inactivate`: ativacao e inativacao

Nao ha verificacao por nome de perfil.

## Listagem

`GET /api/v1/process-stages` retorna colecao ordenada por:

```text
sort_order, id
```

Filtro opcional:

- `is_active=true`
- `is_active=false`

## Cadastro

Payload:

```json
{
  "name": "Homologação",
  "description": "Etapa destinada à homologação do sistema.",
  "require_completed_tasks": true
}
```

Regras:

- `name` obrigatorio, maximo 120 caracteres e unico;
- `description` opcional;
- `require_completed_tasks` booleano opcional;
- `sort_order` nao e aceito no cadastro;
- `is_active` nao e aceito no cadastro;
- `sort_order` e calculado automaticamente como maior ordem existente + 1;
- `is_active` inicia como `true`;
- auditoria `CREATE`.

## Atualizacao

Permite alterar:

- `name`
- `description`
- `require_completed_tasks`

Nao permite alterar:

- `sort_order`
- `is_active`

Auditoria:

- `UPDATE`

## Reordenacao

Endpoint:

```http
PUT /api/v1/process-stages/reorder
```

Payload:

```json
{
  "stages": [3, 1, 2]
}
```

Decisao tecnica: o frontend envia somente os IDs na nova ordem. O backend recalcula `sort_order` como `1, 2, 3...`.

Validacoes:

- lista obrigatoria;
- IDs existentes;
- IDs sem duplicidade;
- payload deve conter todas as etapas existentes uma unica vez;
- reordenacao executada em transacao.

Auditoria:

- `REORDER`

## Ativacao e Inativacao

Endpoint:

```http
PATCH /api/v1/process-stages/{processStage}/status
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
- nao existe DELETE fisico para etapas do processo;
- a mesma permissao `process_stages.inactivate` controla inativacao e reativacao.

Auditoria:

- `INACTIVATE`
- `ACTIVATE`

## `require_completed_tasks`

O campo representa a configuracao da RN22 para uso futuro pela movimentacao de Projetos e pelo futuro modulo de Tarefas.

Neste modulo:

- o valor e persistido;
- o valor e exibido no frontend;
- o valor pode ser editado;
- nao ha validacao de tarefas pendentes porque Tarefas ainda nao existem.

## Frontend

Arquivos criados:

- `src/services/processStageService.js`
- `src/components/ProcessStageForm.vue`
- `src/views/processStages/ProcessStageListView.vue`

Arquivos alterados:

- `src/router/index.js`
- `src/layouts/AppLayout.vue`
- `src/assets/main.css`
- `tests/unit/routerMeta.test.js`

Rota frontend:

```text
/process-stages
```

Menu:

```text
Configuracoes -> Etapas
```

O item e exibido somente com:

```text
process_stages.view
```

Tela criada:

- listagem das etapas;
- filtro por situacao;
- criacao em formulario na propria tela;
- edicao em formulario na propria tela;
- exibicao de `require_completed_tasks` como `Sim`/`Nao`;
- ajuda contextual para a regra de tarefas concluidas;
- reordenacao por acoes `Subir` e `Descer`;
- inativacao/reativacao com confirmacao;
- feedback de sucesso e erro;
- estados de loading para carregamento, salvamento, reordenacao e status.

Datas exibidas no frontend seguem o padrao `dd/mm/yyyy`.

## Testes

Backend:

- `tests/Feature/ProcessStageManagementTest.php`

Cobertura principal:

- tabela e colunas esperadas;
- defaults de `is_active` e `require_completed_tasks`;
- ausencia de unicidade em `sort_order`;
- seeder com sete etapas iniciais;
- seeder idempotente;
- listagem e filtro por `is_active`;
- cadastro valido;
- `sort_order` automatico;
- rejeicao de `sort_order` e `is_active` em endpoints indevidos;
- atualizacao;
- reordenacao;
- rejeicao de IDs duplicados, inexistentes e payload parcial;
- inativacao e reativacao;
- permissoes por rota;
- auditoria `CREATE`, `UPDATE`, `REORDER`, `ACTIVATE`, `INACTIVATE`.

Frontend:

- `tests/unit/routerMeta.test.js`
- `tests/unit/processStageService.test.js`

Cobertura principal:

- rota protegida por `process_stages.view`;
- chamadas do service para listagem, criacao, atualizacao, reordenacao e status.

## Comandos de validacao

Backend:

```bash
php artisan migrate
php artisan db:seed --class=ProcessStageSeeder
php artisan test --filter=ProcessStageManagementTest --do-not-cache-result
php artisan test --do-not-cache-result
php artisan route:list --path=v1
```

Frontend:

```bash
npm run test -- --run
npm run build
```

## Limitacoes

- A movimentacao direta de Projetos substitui a entidade intermediaria removida.
- Tarefas, Subtarefas e Anexos nao foram implementados.
- O bloqueio de inativacao considera Projetos `PROJECT / ATIVO` posicionados na etapa.


