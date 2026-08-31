# Atelie Tech - Decisoes Arquiteturais e Regras Complementares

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

Projeto: `ATIVO`, `CONCLUIDO`, `CANCELADO`, `INATIVO`.

Tarefa futura: `ABERTA`, `EM_ANDAMENTO`, `CONCLUIDA`, `CANCELADA`.

Subtarefa futura: `PENDENTE`, `CONCLUIDA`, `CANCELADA`.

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

Consulta conceitual futura:

```text
tasks.project_id = projeto atual
tasks.process_stage_id = etapa de origem
tasks.iteration_number = projects.iteration_number
task_workflow_stages.is_final = false
```

Quando `require_completed_tasks = true`, bloquear saida da etapa com pendencias.

Quando `require_completed_tasks = false`, permitir mediante alerta, confirmacao, justificativa obrigatoria e historico.

---

## 10. Modelo futuro de Tarefas

Status: **ATUALIZADO**

Tarefas futuras usam:

```text
project_id
process_stage_id
iteration_number
```

Nao ha implementacao de Tarefas, Subtarefas ou Anexos nesta refatoracao.

## 10.1 Fluxo configuravel das Tarefas

Status: **DECIDIDO**

Raias futuras de Tarefas usam `task_workflow_stages`, entidade distinta de `process_stages`.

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
- inativacao de raia final fica estruturalmente permitida enquanto Tarefas ainda nao existem.

No Modulo de Tarefas, uma tarefa nova sera criada na raia ativa inicial e com status `TASK / ABERTA`. Ao sair da inicial pela primeira vez, recebera `started_at` e `TASK / EM_ANDAMENTO`. Ao entrar em raia final, recebera `task_workflow_stage.final_status_id` e `completed_at`.

---

## 11. Permissoes oficiais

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
- Gerente: permissoes atuais de clientes e CRUD basico de projetos.
- Product Owner: CRUD basico de projetos.
- Scrum Master: `projects.view`, `projects.move`.
- Desenvolvedor: permissoes futuras de tarefas/subtarefas ja definidas.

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
- Laravel Filesystem para anexos futuros.
- Sem snapshots de nome/ordem em historicos no MVP.

---

## 15. Fora desta refatoracao

- Implementar Tarefas;
- implementar Subtarefas;
- implementar Anexos;
- implementar Kanban completo com drag-and-drop;
- administrar status por usuario;
- ampliar granularidade de permissoes de atribuicao;
- multiplos perfis por usuario.
