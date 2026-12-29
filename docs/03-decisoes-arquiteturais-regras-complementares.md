# Atelie Tech - Decisoes Arquiteturais e Regras Complementares

> Documento histórico: as descrições de etapas, iterações, RN22 e Kanban de projetos abaixo foram substituídas pelo modelo atual. Consulte [Projetos](modules/03-projetos.md), [Tarefas](modules/07-tarefas.md) e [Dashboard](modules/10-dashboard-visao-gerencial.md). Os campos legados continuam no banco para preservar o histórico.

Este documento consolida as decisoes arquiteturais vigentes do Atelie Tech. As decisoes abaixo prevalecem sobre registros anteriores conflitantes.

---

## 1. Arquitetura em camadas

Status: **MANTIDO**

Permanece obrigatoria a arquitetura:

```text
Controller -> Service -> Repository -> Model
```

Controllers tratam HTTP e validao de requisicao. Services concentram regras de negocio e transacoes. Repositories concentram acesso a dados. Models definem entidade, casts e relacionamentos.

---

## 2. Autorizacao

Status: **MANTIDO**

A autorizacao segue:

```text
User -> Role -> Permissions
```

Nao usar nome do perfil como regra. Administrador Geral recebe acesso por associacao com todas as permissoes em `role_permissions`.

---

## 3. Decisao arquitetural: Projeto + Iteracao

Status: **DECIDIDO E VIGENTE**

A entidade intermediaria anteriormente planejada para representar passagens do projeto pelo processo foi removida do MVP.

Modelo substituido:

```text
Cliente -> Projeto -> Ciclo -> Etapa
```

Modelo vigente:

```text
Cliente -> Projeto -> iteration_number -> current_process_stage -> Tarefas
```

Consequencias:

- o proprio Projeto percorre as etapas do processo;
- o card operacional do futuro Kanban e o Projeto;
- `projects.iteration_number` representa a passagem atual pelo processo;
- `projects.current_process_stage_id` representa a etapa atual;
- `project_stage_movements` preserva o historico por iteracao;
- nao existe tabela separada de iteracoes no MVP;
- a movimentacao de etapa, nova iteracao, conclusao e cancelamento ficam em `ProjectService`.

Decisoes anteriores que modelavam uma entidade intermediaria de passagem pelo processo estao substituidas por esta secao.

---

## 4. Status centralizados

Status permanecem centralizados em `statuses`.

`entity_type` vigente no MVP:

```text
CLIENT
PROJECT
TASK
SUBTASK
```

Status oficiais:

Cliente: `ATIVO`, `INATIVO`.

Decisao pos-QA: somente Cliente `CLIENT / ATIVO` pode receber novo Projeto ou ser selecionado como novo `client_id` em edicao de Projeto. Cliente `CLIENT / INATIVO` continua preservado em vinculos historicos existentes e nao altera automaticamente seus Projetos.

Projeto: `ATIVO`, `CONCLUIDO`, `CANCELADO`, `INATIVO`.

Tarefa futura: `ABERTA`, `EM_ANDAMENTO`, `CONCLUIDA`, `CANCELADA`.

Subtarefa: `PENDENTE`, `CONCLUIDA`, `CANCELADA`.

Nao usar IDs numericos fixos de status em regras de negocio.

---

## 5. Projetos

Status: **DECIDIDO**

Projetos possuem:

```text
client_id
status_id
current_process_stage_id
iteration_number
name
description
deleted_at
```

Regras:

- criacao define `PROJECT / ATIVO`;
- criacao define `iteration_number = 1`;
- criacao localiza a primeira etapa ativa por `sort_order, id`;
- se nao houver etapa ativa, a criacao e bloqueada;
- `iteration_number` nao e editavel por payload;
- `current_process_stage_id` nao e editavel por update comum.

---

## 6. Movimentacao de Projeto

Status: **DECIDIDO**

Projetos podem ser movimentados livremente entre etapas ativas, incluindo saltos e retornos.

Regras:

- requer `projects.move`;
- destino deve existir e estar ativo;
- destino deve ser diferente da etapa atual;
- operacao e transacional;
- registra `project_stage_movements`;
- registra auditoria `MOVE`.

---

## 7. Nova Iteracao

Status: **DECIDIDO**

A operacao de nova iteracao:

- requer `projects.start_iteration`;
- incrementa `iteration_number`;
- move o projeto para a primeira etapa ativa;
- registra historico com o novo `iteration_number`;
- preserva historico anterior;
- altera status de `PROJECT / CONCLUIDO` para `PROJECT / ATIVO`.

Para o MVP:

```text
PROJECT / CANCELADO -> nao inicia nova iteracao
PROJECT / INATIVO   -> nao inicia nova iteracao
soft deleted        -> nao inicia nova iteracao
```

Estrategia de historico escolhida: ao iniciar uma nova iteracao, registrar em `project_stage_movements` a transicao da etapa anterior para a primeira etapa ativa, usando o novo `iteration_number`.

---

## 8. Etapas do processo

Status: **ATUALIZADO**

Etapas continuam configuraveis em `process_stages`.

Inativacao passa a ser bloqueada quando existir Projeto `PROJECT / ATIVO` com `current_process_stage_id` apontando para a etapa.

`sort_order` continua sem unicidade obrigatoria no banco. Reordenacao e transacional.

---

## 9. RN22

Status: **ATUALIZADO**

A RN22 avalia tarefas pendentes da etapa de origem do Projeto na iteracao atual.

Consulta conceitual:

```text
tasks.project_id = projeto atual
tasks.process_stage_id = etapa de origem
tasks.iteration_number = projects.iteration_number
task_workflow_stages.is_final = false
```

Quando `require_completed_tasks = true`, bloquear saida da etapa com pendencias.

Quando `require_completed_tasks = false`, permitir mediante alerta, confirmacao, justificativa obrigatoria e historico.

---

## 10. Modelo de Tarefas

Status: **ATUALIZADO**

Tarefas usam:

```text
project_id
process_stage_id
iteration_number
current_workflow_stage_id
```

Nao ha `cycle_id` em Tarefas. Subtarefas pertencem diretamente a Tarefas. Anexos pertencem diretamente a Tarefas a partir do Modulo 09.

## 10.1 Fluxo configuravel das Tarefas

Status: **DECIDIDO**

Raias de Tarefas usam `task_workflow_stages`, entidade distinta de `process_stages`.

Decisoes:

- `sort_order` nao possui unicidade obrigatoria;
- exibicoes ordenam por `sort_order, id`;
- reordenacao e transacional;
- deve existir somente uma raia ativa inicial;
- ao definir uma nova raia inicial, a anterior deixa de ser inicial na mesma transacao;
- multiplas raias finais sao permitidas;
- raia final exige `final_status_id`;
- `final_status_id` aponta para `statuses.id` com `entity_type = TASK`;
- status finais permitidos no MVP: `CONCLUIDA` e `CANCELADA`;
- raia inicial nao pode ser final;
- raia inicial ativa nao pode ser inativada;
- inativacao de raia nao final e bloqueada quando houver tarefa nao removida atualmente posicionada nela.

Uma tarefa nova e criada na raia ativa inicial e com status `TASK / ABERTA`. Ao sair da inicial pela primeira vez, recebe `started_at` e `TASK / EM_ANDAMENTO`. Ao entrar em raia final, recebe `task_workflow_stage.final_status_id` e `completed_at`.

---

## 10.2 Subtarefas

Status: **DECIDIDO**

Subtarefas pertencem obrigatoriamente a uma Tarefa e nao existem de forma independente.

Decisoes:

- nao ha Kanban proprio de Subtarefas;
- nao ha workflow configuravel de Subtarefas;
- Subtarefas usam status centralizados `SUBTASK / PENDENTE`, `SUBTASK / CONCLUIDA` e `SUBTASK / CANCELADA`;
- responsavel principal e opcional;
- colaboradores sao opcionais e multiplos;
- responsavel nao pode permanecer como colaborador da mesma Subtarefa;
- `subtasks.update` autoriza concluir, cancelar e reabrir no MVP;
- conclusao e cancelamento preenchem `completed_at`;
- reabertura retorna para `PENDENTE` e limpa `completed_at`;
- Subtarefas nao alteram automaticamente o estado, a raia, `started_at` ou `completed_at` da Tarefa pai;
- Subtarefas nao participam diretamente da RN22;
- rastreabilidade usa `audit_logs`, sem historico paralelo.
---

## 11. Permissoes oficiais

A [administração de permissões](modules/11-administracao-permissoes.md) permite alterar atribuições por perfil com auditoria. O acesso ao Dashboard exige `dashboard.view`. O Kanban de projetos exige `projects.view` e `kanban.view`.

Projetos:

```text
projects.view
projects.create
projects.update
projects.move
projects.start_iteration
projects.complete
projects.cancel
projects.inactivate
projects.delete
```

Permissoes antigas da arquitetura substituida devem ser removidas de `permissions` e `role_permissions`.

Matriz inicial:

- Administrador Geral: todas as permissoes.
- Gerente: permissoes atuais de clientes, CRUD basico de projetos e operacao completa de tarefas.
- Product Owner: CRUD basico de projetos e operacao completa de tarefas.
- Scrum Master: `projects.view`, `projects.move`, `tasks.view`, `tasks.assign`, `tasks.move`.
- Desenvolvedor: `projects.view`, `tasks.view`, `tasks.move` e permissoes operacionais de subtarefas. `projects.view` autoriza listagem e detalhe. Com `kanban.view`, autoriza também o quadro em modo de visualização, sem conceder criacao, edicao, exclusao, inativacao ou movimentacao de Projetos.

`projects.start_iteration`, `projects.complete` e `projects.cancel` ficam inicialmente apenas com Administrador Geral ate decisao funcional especifica.

---

## 12. Auditoria

Eventos de Projeto:

```text
CREATE
UPDATE
DELETE
MOVE
START_ITERATION
COMPLETE
CANCEL
```

Movimentacoes tambem possuem historico estruturado em `project_stage_movements`.

---

## 13. Migracao e dados existentes

Como estruturas da arquitetura anterior chegaram a existir no banco, a remocao deve ocorrer por migration incremental.

Estrategia:

- remover tabelas e dependencias antigas na ordem correta;
- remover permissoes obsoletas de `role_permissions` antes de apagar permissoes;
- remover status obsoleto sem historico dependente ativo;
- adicionar `current_process_stage_id` nullable para seguranca da migration;
- aplicar backfill em projetos nao removidos quando existir etapa ativa;
- definir `iteration_number = 1` para projetos existentes;
- nao criar historico falso para movimentos que nunca ocorreram.

---

## 14. Decisoes mantidas

- Um perfil por usuario no MVP.
- Cadastro administrativo com link unico de primeiro acesso.
- CPF/CNPJ obrigatorio para clientes.
- E-mail do cliente obrigatorio e nao unico.
- Raias de tarefas com `is_initial`, `is_final` e `final_status_id`.
- Responsavel principal opcional e colaboradores para tarefas/subtarefas.
- Laravel Filesystem para anexos.
- Anexos de Tarefa usam storage privado, download autenticado, disk configuravel por `ATTACHMENTS_DISK`, limite de 10 MB, allowlist conservadora de extensoes/MIME e soft delete preservando o arquivo fisico.
- Anexos nao armazenam binario no banco e nao expõem `path`, `stored_name` ou `disk` na API.
- Sem snapshots de nome/ordem em historicos no MVP.

---

## 15. Fora desta refatoracao

- administrar status por usuario;
- ampliar granularidade de permissoes de atribuicao;
- multiplos perfis por usuario.

## Hardening e implantação da v1.0.0

As origens CORS operacionais são configuradas por `FRONTEND_URL` e `PUBLIC_SITE_ORIGIN`. As origens de desenvolvimento pré-cadastradas são adicionadas quando `APP_ENV=local`.

As rotas públicas de login, primeiro acesso, reenvio e recuperação têm limites independentes por rota e IP. Consulte o [Módulo 11](modules/11-hardening-finalizacao-mvp.md) para implementação, evidências e pendências.
