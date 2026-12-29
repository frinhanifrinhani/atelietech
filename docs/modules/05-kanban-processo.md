# Módulo 05 — Kanban de projetos (descontinuado)

O Kanban de projetos e a rota `GET /api/v1/projects/kanban` foram removidos. Projetos são acompanhados na listagem e no detalhe por status.

O Kanban permanece exclusivo das tarefas no detalhe do projeto, com alternância entre quadro e lista. Suas colunas são raias ativas de `task_workflow_stages`; o endpoint é `GET /api/v1/projects/{project}/tasks/kanban` e exige `tasks.view`. A movimentação das tarefas depende de `tasks.move`.

O quadro considera tarefas do projeto inteiro, inclusive as registradas em etapas ou iterações anteriores. Veja [Tarefas](07-tarefas.md) e [Fluxo das tarefas](06-configuracao-fluxo-tarefas.md).
