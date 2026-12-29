# Módulo 03 — Projetos

O projeto vincula um cliente às tarefas e participantes. Seu acompanhamento usa apenas os status **Ativo**, **Inativo**, **Cancelado** e **Concluído**. Diagnóstico, desenvolvimento, implantação e outras atividades podem ocorrer em paralelo e não são etapas formais do projeto.

## Cadastro e status

O cadastro recebe cliente ativo, nome e descrição opcional; o projeto inicia como `PROJECT / ATIVO`. O criador é incluído como participante. Edição permite alterar os dados cadastrais; a exclusão é lógica e as operações geram auditoria.

Os endpoints de conclusão e cancelamento definem, respectivamente, `CONCLUIDO` e `CANCELADO`. A alteração de status alterna entre `ATIVO` e `INATIVO`. Projetos concluídos ou cancelados não podem ser reabertos nem alternar entre esses estados. Em projetos inativos, concluídos ou cancelados, operações de alteração em tarefas, subtarefas, anexos, sprints e participantes ficam bloqueadas; um projeto inativo pode ser reativado. As permissões aplicáveis incluem `projects.view`, `projects.create`, `projects.update`, `projects.inactivate`, `projects.complete`, `projects.cancel`, `projects.delete` e `projects.participants`.

Para concluir o projeto, é necessário finalizar a sprint iniciada e resolver tarefas pendentes. Tarefas concluídas ou canceladas não são consideradas pendentes para esse controle. O cancelamento exige justificativa e cancela automaticamente tarefas que ainda não estão concluídas ou canceladas; sprints em planejamento ou iniciadas passam ao status `CANCELADA`. Tarefas já concluídas e sprints já finalizadas permanecem como estavam. As subtarefas não são alteradas automaticamente. A operação é transacional e auditada; se não existir raia final para tarefas canceladas, o sistema cria uma raia específica.

## API

Rotas principais sob `/api/v1`:

`GET/POST /projects`, `GET/PUT/PATCH/DELETE /projects/{project}`, `PATCH /projects/{project}/status`, `POST /projects/{project}/complete`, `POST /projects/{project}/cancel` e rotas de participantes. O histórico antigo permanece consultável por `GET /projects/{project}/movements`.

`POST /projects/{project}/cancel` exige `cancellation_notes` não vazio. Projetos finalizados não aceitam mudança de status; tentativas de concluir, cancelar ou reativar retornam erro de validação.

Não há rota de Kanban de projetos, movimentação de etapa ou início de nova iteração. A visualização Kanban é exclusiva de tarefas, em `GET /projects/{project}/tasks/kanban`.

## Interface

A listagem permite consultar projetos, filtrar por cliente e status e abrir o detalhe pelo nome. Ela não possui link “Ver tarefas”. No detalhe, o botão “Ver tarefas” leva à seção de tarefas; ações de gerenciamento dependem das permissões. O detalhe não mostra etapa atual, movimentação nem histórico de etapas.

## Compatibilidade com dados anteriores

Os campos legados `projects.current_process_stage_id` e `iteration_number`, as tabelas de etapas e o histórico de movimentações permanecem no banco. Novos projetos não recebem etapa e não geram movimento inicial. O número de iteração permanece como dado interno de compatibilidade; não há ação de iniciar nova iteração na interface ou API. A preservação não recria nem apaga o histórico existente.

Cada projeto pode ter sprints sequenciais para organizar suas tarefas. Consulte [Sprints por projeto](12-sprints.md), [Tarefas](07-tarefas.md), [Fluxo das tarefas](06-configuracao-fluxo-tarefas.md) e [Dashboard](10-dashboard-visao-gerencial.md).

## Histórico de status

Dentro de **Informações do projeto**, o histórico recolhível apresenta os registros auditados de alteração de status, com data, usuário e justificativa quando houver. Os registros mais recentes aparecem primeiro, com numeração decrescente. `GET /projects/{project}/status-history` exige `projects.view`, `projects.history` e acesso ao projeto. A consulta legada `GET /projects/{project}/movements` exige as mesmas permissões. Alterações antigas sem auditoria não podem ser reconstruídas.
