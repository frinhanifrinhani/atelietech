# Changelog

## Histórico e permissões de tarefas

- Projetos, sprints e tarefas exibem os registros de status disponíveis em ordem decrescente de data e de numeração; tarefas também exibem transferências de sprint. O histórico do projeto fica em Informações do projeto.
- As permissões `projects.history`, `sprints.history` e `tasks.history` controlam os históricos de forma independente. O histórico de encerramento da sprint também exige `tasks.view`.
- A transferência de tarefa, inclusive por “Levar para próxima sprint”, exige `tasks.update` e `tasks.transfer_sprint`; a seleção da sprint na criação continua independente dessa permissão.
- A migration `2027_01_01_000003_remove_task_stage_from_audit_states.php` remove dos estados de auditoria de tarefas os campos de raia antigos. A posição atual das tarefas e as raias do Kanban permanecem no banco.

## Ajustes operacionais de projetos, sprints e tarefas

- Tarefas em raias finais inativas continuam visíveis; alterações simultâneas não sobrescrevem campos não enviados.
- Conclusão de projeto exige resolução de pendências e fim da sprint iniciada; cancelamento exige justificativa e cancela tarefas abertas e sprints abertas. Projetos encerrados não são reabertos.
- Histórico de fechamento de sprint preserva tarefas e correções posteriores; início e fim reais são registrados, com avisos de datas.
- Atribuições novas exigem participantes ativos. Conclusão de tarefa com subtarefas pendentes exige confirmação explícita.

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
