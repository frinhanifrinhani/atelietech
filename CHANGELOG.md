# Changelog

## Sprints por projeto

- Numeração automática, descrição, datas e status de planejamento, iniciada e finalizada.
- Associação obrigatória de tarefas a sprints e filtro no Kanban; finalização bloqueada por tarefas não concluídas.
- Migração das tarefas existentes para Sprint-0 de cada projeto, com datas inicialmente vazias.

## Alterações locais — projetos e tarefas

- Projetos usam os status Ativo, Inativo, Cancelado e Concluído; etapas e Kanban de projetos deixaram de ser operacionais.
- Kanban de tarefas considera todas as tarefas do projeto, inclusive registros legados; histórico e dados antigos foram preservados.
- A lista de projetos não exibe mais o link “Ver tarefas”; o detalhe do projeto mantém o acesso às tarefas.
- A migration `2026_12_28_000001_make_task_process_stage_optional.php` permite tarefas sem etapa de projeto.

## v1.0.0 — planejada

- Autenticação, usuários, permissões, primeiro acesso, recuperação e perfil.
- Clientes e projetos com status; Kanban exclusivo para tarefas.
- Fluxo configurável, tarefas, subtarefas, anexos privados e dashboard.
- Administração e auditoria de permissões.
- Atualização de dependências, limites independentes nas rotas públicas de autenticação e CORS configurável para o frontend.
- Lockfile do frontend incluído para reproduzir instalações. Permanecem avisos moderados em dependências transitivas de testes.
