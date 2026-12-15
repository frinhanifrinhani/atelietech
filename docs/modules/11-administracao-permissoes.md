# Administração de permissões

Em **Administração → Permissões** (`/permissions`), o Administrador Geral seleciona um perfil e consulta as permissões agrupadas por área. Para um perfil ativo e editável, pode marcar ou desmarcar ações, salvar ou descartar as alterações. O perfil Administrador Geral e os perfis inativos são de somente leitura.

As ações `users.create`, `users.update` e `users.activate` continuam reservadas ao Administrador Geral. O backend verifica o perfil pelo slug `administrador-geral` e valida as permissões que podem ser atribuídas.

| Permissão | Efeito |
| --- | --- |
| `dashboard.view` | Exibe o Dashboard no menu e permite acesso à página e à API. Os módulos autorizados determinam quais indicadores aparecem. |
| `kanban.view` | Em conjunto com `projects.view`, exibe o Kanban de projetos no menu, na lista de projetos e nos atalhos do Dashboard. A página e a API exigem as duas permissões. |
| `projects.move` | Autoriza a movimentação de projetos, conforme as regras do projeto e da etapa. |
| `clients.view` | Libera o filtro por cliente em Projetos e no Kanban de projetos. |

O Kanban de tarefas dentro do projeto usa as [permissões de tarefas](07-tarefas.md). A matriz inicial é aplicada aos novos perfis padrão. As migrações de Dashboard e Kanban preservam o acesso que os perfis existentes tinham ao serem executadas.

## API e auditoria

- `GET /api/v1/role-permissions` retorna os perfis, as permissões disponíveis e os identificadores já atribuídos por perfil.
- `PUT /api/v1/role-permissions/{role}` recebe `permission_ids` e `previous_permission_ids` com as seleções editáveis atual e anterior. Se outro administrador salvou mudanças enquanto a tela estava aberta, a API retorna `409` e a interface oferece recarregar.
- Cada alteração efetiva registra em `audit_logs` o usuário responsável e as permissões antes e depois, com tipo de entidade `ROLE`.

Veja também [autenticação e usuários](01-autenticacao-usuarios.md), [Dashboard](10-dashboard-visao-gerencial.md) e [Kanban de projetos](05-kanban-processo.md).
