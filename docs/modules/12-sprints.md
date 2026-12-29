# Sprints por projeto

Cada sprint pertence a um projeto e recebe um número sequencial próprio, iniciado em zero. O nome é gerado pelo sistema: `Sprint-0`, `Sprint-1`, e assim por diante. Não é possível informar ou alterar o nome manualmente. A sprint possui objetivo opcional, datas de início e fim e status `PLANEJAMENTO`, `INICIADA` ou `FINALIZADA`. O objetivo continua armazenado e transmitido no campo técnico `description`.

Novas sprints exigem datas; a data final não pode ser anterior à inicial. É possível editar objetivo e datas antes da finalização. Somente uma sprint por projeto pode estar iniciada. Uma sprint precisa estar em planejamento para ser iniciada e precisa estar iniciada para ser finalizada. Para finalizar, todas as tarefas não excluídas devem estar concluídas ou ser transferidas para outra sprint. Uma tarefa cancelada não é concluída e também impede a finalização até ser movida ou concluída. Uma tarefa de sprint finalizada não pode voltar a ficar pendente sem antes ser transferida.

## Tarefas e interface

Ao criar uma tarefa é obrigatório selecionar uma sprint do mesmo projeto em planejamento ou iniciada. Com `tasks.update`, a sprint da tarefa pode ser alterada para outra sprint elegível do mesmo projeto. No detalhe da tarefa, a ação “Levar para próxima sprint” seleciona a próxima sprint elegível com número maior; se não existir, é necessário cadastrar uma sprint antes de transferir. O Kanban e a lista exibem a sprint da tarefa e podem ser filtrados por sprint, inclusive finalizadas; por padrão mostram todas. O filtro está disponível a quem visualiza tarefas, independentemente da permissão de visualizar a seção Sprints.

No detalhe do projeto, a seção Sprints mostra objetivo, datas e status. A visualização exige `projects.view`, `sprints.view` e acesso ao projeto. As ações são controladas separadamente por `sprints.create`, `sprints.update`, `sprints.start` e `sprints.finish`. Para criar ou transferir uma tarefa, as permissões `tasks.create` ou `tasks.update` permitem consultar as opções de sprint elegíveis, sem conceder acesso à seção de sprints. As alterações de sprint e de vínculo da tarefa são registradas na auditoria.

O cadastro e a edição de uma sprint abrem uma janela modal com um campo de objetivo de múltiplas linhas. As datas são preenchidas na modal e exibidas na listagem no formato `dd/mm/aaaa`.

Na tela Administração → Permissões, o grupo **Sprints** permite configurar cada ação por perfil. Ao instalar a migration de permissões, perfis que já tinham `projects.view` recebem `sprints.view`; perfis que já tinham `projects.update` recebem as quatro ações de gerenciamento. As demais permissões existentes são preservadas. As concessões podem ser alteradas depois na administração.

## API

- `GET /api/v1/projects/{project}/sprints` lista as sprints.
- `GET /api/v1/projects/{project}/task-sprints` retorna somente identificador, número, nome e status das sprints em planejamento ou iniciadas, para usuários com acesso ao projeto e permissão `projects.view` e `tasks.create` ou `tasks.update`.
- `POST /api/v1/projects/{project}/sprints` cria a próxima sprint, recebendo `description`, `starts_on` e `ends_on`.
- `PATCH /api/v1/projects/{project}/sprints/{sprint}` atualiza o objetivo (`description`) e as datas.
- `PATCH /api/v1/projects/{project}/sprints/{sprint}/status` recebe `status` igual a `INICIADA` ou `FINALIZADA`.
- `POST /api/v1/tasks` exige `sprint_id`; `PATCH /api/v1/tasks/{task}` aceita `sprint_id` para transferência.
- `GET /api/v1/projects/{project}/tasks/kanban?sprint_id={id}` filtra as tarefas do projeto.

As operações verificam o acesso ao projeto e a relação entre sprint e projeto no backend. A numeração e as transições são serializadas por projeto para evitar duplicação e sprints iniciadas simultaneamente.

## Migração de dados

A migration `2026_12_29_000001_create_sprints_and_link_tasks.php` cria uma `Sprint-0` em planejamento para cada projeto existente, com início e fim vazios, e vincula a ela todas as tarefas existentes do projeto, inclusive as excluídas logicamente. Antes de iniciar essas sprints, é necessário preencher as datas. Projetos criados depois da migration recebem sua `Sprint-0` quando a primeira sprint é cadastrada.

A migration não oferece reversão automática, pois isso apagaria as sprints e seus vínculos. Para desfazê-la é necessário um plano específico de migração ou restauração de backup.
