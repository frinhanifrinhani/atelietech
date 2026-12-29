# Administração de permissões

Em **Administração → Permissões** (`/permissions`), o Administrador Geral seleciona um perfil e consulta as permissões agrupadas por área. Para um perfil ativo e editável, pode marcar ou desmarcar ações, salvar ou descartar as alterações. O perfil Administrador Geral e os perfis inativos são de somente leitura.

As ações `users.create`, `users.update` e `users.activate` continuam reservadas ao Administrador Geral. O backend verifica o perfil pelo slug `administrador-geral` e valida as permissões que podem ser atribuídas.

| Permissão | Efeito |
| --- | --- |
| `dashboard.view` | Exibe o Dashboard no menu e permite acesso à página e à API. Os módulos autorizados determinam quais indicadores aparecem. |
| `sprints.view` | Permite visualizar a seção e a lista completa de sprints de projetos acessíveis, em conjunto com `projects.view`. A seleção de sprint nas tarefas usa as permissões de tarefas. |
| `sprints.create` | Permite criar sprints em projetos acessíveis. |
| `sprints.update` | Permite editar objetivo e datas de sprints. |
| `sprints.start` | Permite iniciar sprints em planejamento. |
| `sprints.finish` | Permite finalizar sprints iniciadas, respeitando as regras de tarefas pendentes. |
| `clients.view` | Libera o filtro por cliente em Projetos. |

O Kanban de tarefas dentro do projeto usa as [permissões de tarefas](07-tarefas.md). As permissões legadas de Kanban de projetos, movimentação, iteração e etapas de processo ficam ocultas na interface de administração, mantendo os registros existentes.

## API e auditoria

- `GET /api/v1/role-permissions` retorna os perfis, as permissões disponíveis e os identificadores já atribuídos por perfil.
- `PUT /api/v1/role-permissions/{role}` recebe `permission_ids` e `previous_permission_ids` com as seleções editáveis atual e anterior. Se outro administrador salvou mudanças enquanto a tela estava aberta, a API retorna `409` e a interface oferece recarregar.
- Cada alteração efetiva registra em `audit_logs` o usuário responsável e as permissões antes e depois, com tipo de entidade `ROLE`.

Veja também [autenticação e usuários](01-autenticacao-usuarios.md), [Dashboard](10-dashboard-visao-gerencial.md) e [Kanban de tarefas](07-tarefas.md).
