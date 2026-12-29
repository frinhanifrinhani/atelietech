# Módulo 03 — Projetos

O projeto vincula um cliente às tarefas e participantes. Seu acompanhamento usa apenas os status **Ativo**, **Inativo**, **Cancelado** e **Concluído**. Diagnóstico, desenvolvimento, implantação e outras atividades podem ocorrer em paralelo e não são etapas formais do projeto.

## Cadastro e status

O cadastro recebe cliente ativo, nome e descrição opcional; o projeto inicia como `PROJECT / ATIVO`. O criador é incluído como participante. Edição permite alterar os dados cadastrais; a exclusão é lógica e as operações geram auditoria.

Os endpoints de conclusão e cancelamento definem, respectivamente, `CONCLUIDO` e `CANCELADO`. A alteração de status alterna entre `ATIVO` e `INATIVO`. O cadastro de novas tarefas exige projeto ativo. As permissões aplicáveis incluem `projects.view`, `projects.create`, `projects.update`, `projects.inactivate`, `projects.complete`, `projects.cancel`, `projects.delete` e `projects.participants`.

## API

Rotas principais sob `/api/v1`:

`GET/POST /projects`, `GET/PUT/PATCH/DELETE /projects/{project}`, `PATCH /projects/{project}/status`, `POST /projects/{project}/complete`, `POST /projects/{project}/cancel` e rotas de participantes. O histórico antigo permanece consultável por `GET /projects/{project}/movements`.

Não há rota de Kanban de projetos, movimentação de etapa ou início de nova iteração. A visualização Kanban é exclusiva de tarefas, em `GET /projects/{project}/tasks/kanban`.

## Interface

A listagem permite consultar projetos, filtrar por cliente e status e abrir o detalhe pelo nome. Ela não possui link “Ver tarefas”. No detalhe, o botão “Ver tarefas” leva à seção de tarefas; ações de gerenciamento dependem das permissões. O detalhe não mostra etapa atual, movimentação nem histórico de etapas.

## Compatibilidade com dados anteriores

Os campos legados `projects.current_process_stage_id` e `iteration_number`, as tabelas de etapas e o histórico de movimentações permanecem no banco. Novos projetos não recebem etapa e não geram movimento inicial. O número de iteração permanece como dado interno de compatibilidade; não há ação de iniciar nova iteração na interface ou API. A preservação não recria nem apaga o histórico existente.

Cada projeto pode ter sprints sequenciais para organizar suas tarefas. Consulte [Sprints por projeto](12-sprints.md), [Tarefas](07-tarefas.md), [Fluxo das tarefas](06-configuracao-fluxo-tarefas.md) e [Dashboard](10-dashboard-visao-gerencial.md).
