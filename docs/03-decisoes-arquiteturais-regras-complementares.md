# Atelie Tech - Decisoes Arquiteturais e Regras Complementares

Fonte analisada:

- `docs/01-especificacao-mvp.md`
- `docs/02-modelo-dados.md`
- `docs/03-decisoes-arquiteturais-regras-complementares.md`

Este documento consolida as decisoes arquiteturais e regras de negocio complementares mais recentes do projeto Atelie Tech.

As decisoes registradas aqui prevalecem sobre regras, lacunas ou recomendacoes conflitantes existentes nos documentos anteriores ate que `01-especificacao-mvp.md` e `02-modelo-dados.md` sejam formalmente atualizados.

Nesta etapa nao foi iniciada implementacao. Nao foram criados codigo PHP, migrations, Models, Controllers, Services, Repositories, Requests, Resources, Policies, Middlewares, rotas, testes, frontend ou alteracoes de banco.

---

## 1. Objetivo do documento

O objetivo deste documento e consolidar as decisoes que ainda estavam pendentes apos a especificacao funcional inicial e a primeira modelagem de dados.

Este documento registra:

- decisoes arquiteturais;
- decisoes de modelagem;
- regras complementares;
- revisao das lacunas anteriormente pendentes;
- impactos futuros em `01-especificacao-mvp.md`;
- impactos futuros em `02-modelo-dados.md`;
- evolucoes futuras fora do escopo do MVP.

Os documentos `01` e `02` nao devem ser alterados automaticamente por este documento. As alteracoes necessarias ficam listadas para aplicacao posterior, mediante aprovacao.

Ao final desta revisao, nao restam pendencias funcionais bloqueantes para implementacao do MVP.

---

## 2. Decisoes arquiteturais

## 2.1 Arquitetura em camadas

Status: **MANTIDO**

Permanece obrigatoria a arquitetura:

```text
Controller -> Service -> Repository -> Model
```

Aplicacao:

- Controllers recebem requisicoes, validam dados da requisicao e retornam respostas;
- Services concentram regras de negocio, transacoes, autorizacoes e validacoes de compatibilidade;
- Repositories abstraem acesso e persistencia;
- Models representam entidades, relacionamentos, casts e configuracoes Eloquent.

## 2.2 Autorizacao por permissoes

Status: **DECIDIDO**

A autorizacao devera seguir:

```text
User -> Role -> Permissions
```

Nao devem ser criadas verificacoes acopladas ao nome do perfil, como:

```php
if ($user->role->name === 'Scrum Master')
```

O perfil `Administrador Geral` tambem nao deve receber tratamento especial por nome. Ele deve possuir todas as permissoes atraves de `role_permissions`.

## 2.3 Um perfil por usuario no MVP

Status: **DECIDIDO**

Para o MVP, cada usuario possui apenas um perfil:

```text
users.role_id
roles 1:N users
```

Nao criar `user_roles` no MVP.

A arquitetura nao deve impedir evolucao futura para multiplos perfis, mas essa evolucao nao sera implementada agora.

## 2.4 Cadastro com link unico de primeiro acesso

Status: **DECIDIDO**

No cadastro administrativo de usuarios, o operador informa apenas nome, e-mail e perfil.

O backend deve:

- gerar senha inicial interna segura;
- gravar somente o hash em `users.password`;
- marcar `users.must_change_password = true`;
- gerar token unico de primeiro acesso usando o broker de senhas do Laravel;
- armazenar apenas o hash do token em `password_reset_tokens`;
- enviar por e-mail um link `/first-access?email=...&token=...` usando as configuracoes `MAIL_*` do `.env`;
- nunca retornar, registrar em log ou persistir senha inicial, token em texto claro ou link de primeiro acesso.

O usuario define a propria senha pelo endpoint publico `auth/first-access`. Ao concluir o fluxo, o backend deve salvar o novo hash, marcar `must_change_password = false`, remover o token de primeiro acesso, revogar tokens anteriores e emitir novo token.

Enquanto `must_change_password = true` por fluxo autenticado ou legado, o acesso fica restrito a `auth/me`, `auth/change-password` e `auth/logout`.

O administrador inicial criado por `INITIAL_ADMIN_*` permanece com `must_change_password = false`.

Estrategia de falha no envio de e-mail: criar o usuario em transacao, tentar enviar o e-mail apos persistencia e, se o envio falhar, retornar erro claro sem expor senha inicial, token ou link e registrar somente a falha tecnica.

Ambiente local com Papercut: usar `MAIL_MAILER=smtp`, `MAIL_HOST=127.0.0.1` e `MAIL_PORT=25` quando o Papercut estiver escutando na porta 25.

---

## 3. Decisoes de modelagem

## 3.1 Status centralizados

Status: **DECIDIDO**

Desconsiderar a proposta anterior de armazenar status diretamente como `varchar` nas entidades.

Criar conceitualmente a tabela:

```text
statuses
```

Campos minimos:

```text
id
entity_type
name
slug
is_active
created_at
updated_at
```

`entity_type` identifica para qual entidade o status e valido.

Valores iniciais de `entity_type`:

```text
CLIENT
PROJECT
CYCLE
TASK
SUBTASK
```

`slug` e o identificador tecnico e estavel do status.

Constraint conceitual:

```text
unique(entity_type, slug)
```

Status com mesmo significado textual em entidades diferentes devem possuir registros independentes.

Nao utilizar PostgreSQL ENUM para status.

## 3.2 Status oficiais

Status: **DECIDIDO**

Registros iniciais de `statuses`:

Cliente:

```text
CLIENT / ATIVO
CLIENT / INATIVO
```

Projeto:

```text
PROJECT / ATIVO
PROJECT / CONCLUIDO
PROJECT / CANCELADO
PROJECT / INATIVO
```

Ciclo:

```text
CYCLE / EM_ANDAMENTO
CYCLE / CONCLUIDO
CYCLE / CANCELADO
```

Tarefa:

```text
TASK / ABERTA
TASK / EM_ANDAMENTO
TASK / CONCLUIDA
TASK / CANCELADA
```

Subtarefa:

```text
SUBTASK / PENDENTE
SUBTASK / CONCLUIDA
SUBTASK / CANCELADA
```

Para o MVP:

- os status existem em tabela propria;
- devem ser cadastrados por seed/migration;
- nao sao configuraveis livremente pelo usuario;
- nao havera endpoints administrativos para criar, editar, inativar ou excluir status;
- nao havera tela administrativa de status;
- `is_active` deve existir para evolucao futura;
- regras de negocio nao podem depender de ID numerico fixo;
- a aplicacao deve localizar status por `entity_type + slug`.

## 3.3 Relacionamento de status com entidades

Status: **DECIDIDO**

Substituir campos textuais de status por:

```text
clients.status_id
projects.status_id
cycles.status_id
tasks.status_id
subtasks.status_id
```

Todos devem possuir FK para:

```text
statuses.id
```

A FK garante apenas que o status existe. A compatibilidade entre entidade e `statuses.entity_type` deve ser validada na camada Service.

## 3.4 Status iniciais automaticos

Status: **DECIDIDO**

Na criacao normal das entidades, o usuario nao deve informar manualmente o status inicial.

Status iniciais:

```text
Cliente   -> CLIENT / ATIVO
Projeto   -> PROJECT / ATIVO
Ciclo     -> CYCLE / EM_ANDAMENTO
Tarefa    -> TASK / ABERTA
Subtarefa -> SUBTASK / PENDENTE
```

## 3.5 Regras para IDs tecnicos de status

Status: **DECIDIDO**

Nenhuma regra de negocio deve usar IDs numericos fixos.

Nao usar:

```php
$statusId === 3
```

Usar identificadores estaveis:

```text
entity_type + slug
```

A implementacao futura podera usar constantes, enums PHP, Value Objects ou outra estrategia de aplicacao, desde que a persistencia continue baseada na tabela `statuses`.

## 3.6 Documento fiscal do cliente

Status: **DECIDIDO**

Substituir conceitualmente:

```text
clients.cnpj
```

por:

```text
clients.document_type
clients.document_number
```

Valores de `document_type`:

```text
CNPJ
CPF
```

Um documento fiscal e obrigatorio.

`document_number` deve conter somente numeros.

Validacoes:

```text
CPF  -> 11 digitos
CNPJ -> 14 digitos
```

Constraint:

```text
unique(document_type, document_number)
```

A aplicacao deve validar os digitos verificadores de CPF/CNPJ.

Para o MVP, nao sera implementada regra especifica para estrangeiros.

## 3.7 E-mail do cliente

Status: **DECIDIDO**

O e-mail do cliente e obrigatorio.

Regras:

- deve possuir validacao de formato;
- nao precisa ser unico.

## 3.8 Ordenacao de etapas sem unicidade

Status: **DECIDIDO**

`sort_order` em `process_stages` e `task_workflow_stages` deve ser indexado, mas nao deve possuir constraint `UNIQUE`.

A ordenacao deve ser validada e reorganizada pela camada Service, dentro de transacao.

Consultas de exibicao devem ordenar por:

```text
sort_order, id
```

## 3.9 Raias finais com resultado funcional

Status: **DECIDIDO**

`task_workflow_stages` deve possuir:

```text
is_initial
is_final
final_status_id
```

`final_status_id` substitui qualquer proposta textual como `final_status`.

Regras:

```text
is_final = false -> final_status_id = null
is_final = true  -> final_status_id obrigatorio
```

Quando preenchido, `final_status_id` deve apontar para `statuses.id` com:

```text
entity_type = TASK
```

No MVP, somente podem ser usados como resultados finais:

```text
TASK / CONCLUIDA
TASK / CANCELADA
```

`is_final` informa se a raia encerra a tarefa.

`final_status_id` informa qual foi o resultado funcional do encerramento.

## 3.10 Responsavel principal e colaboradores

Status: **DECIDIDO**

Desconsiderar a modelagem anterior de tarefa apenas como relacionamento N:N generico de responsaveis por `task_assignees`.

A nova regra distingue:

```text
Responsavel principal
Colaboradores
```

Essa distincao vale para tarefas e subtarefas.

Tarefas:

```text
tasks.responsible_user_id nullable
task_collaborators(task_id, user_id, added_by_user_id, added_at)
unique(task_id, user_id)
```

Subtarefas:

```text
subtasks.responsible_user_id nullable
subtask_collaborators(subtask_id, user_id, added_by_user_id, added_at)
unique(subtask_id, user_id)
```

---

## 4. Regras relacionadas a tarefas

## 4.1 Status da tarefa como consequencia do workflow

Status: **DECIDIDO**

`tasks.status_id` deve existir, mas nao pode ser alterado manualmente pelo usuario.

O status da tarefa e consequencia da posicao da tarefa no fluxo configurado.

## 4.2 Criacao da tarefa

Status: **DECIDIDO**

Ao criar uma tarefa na raia inicial:

```text
tasks.status_id = TASK / ABERTA
```

Tambem permanecem as regras:

- `opened_at` preenchido automaticamente;
- `current_workflow_stage_id` aponta para a raia inicial ativa;
- `process_stage_id` deve corresponder a etapa atual do ciclo.

## 4.3 Primeira saida da raia inicial

Status: **DECIDIDO**

Na primeira vez que a tarefa sair da raia inicial:

```text
tasks.status_id = TASK / EM_ANDAMENTO
tasks.started_at = data/hora da movimentacao, se ainda estiver null
```

`started_at` nunca deve ser sobrescrito em movimentacoes posteriores.

## 4.4 Finalizacao da tarefa

Status: **DECIDIDO**

Ao entrar em uma raia final cujo `final_status_id` aponte para:

```text
TASK / CONCLUIDA
```

o sistema deve executar:

```text
tasks.status_id = TASK / CONCLUIDA
tasks.completed_at = data/hora da movimentacao
```

## 4.5 Cancelamento da tarefa

Status: **DECIDIDO**

Ao entrar em uma raia final cujo `final_status_id` aponte para:

```text
TASK / CANCELADA
```

o sistema deve executar:

```text
tasks.status_id = TASK / CANCELADA
tasks.completed_at = data/hora da movimentacao
```

## 4.6 Reabertura da tarefa

Status: **DECIDIDO**

Caso uma tarefa saia de uma raia final para uma raia nao final:

```text
tasks.status_id = TASK / EM_ANDAMENTO
tasks.completed_at = null
```

`started_at` deve permanecer inalterado.

A movimentacao deve permanecer registrada no historico.

## 4.7 Tarefa pendente na RN22

Status: **DECIDIDO**

A RN22 continua usando como criterio funcional principal:

```text
task_workflow_stages.is_final = false
```

Uma tarefa em raia nao final e considerada pendente.

Mesmo com `tasks.status_id`, a RN22 nao deve depender exclusivamente do status, pois o status e consequencia do workflow.

Consulta conceitual de pendencias:

```text
tasks.cycle_id = ciclo avaliado
tasks.process_stage_id = etapa de origem avaliada
task_workflow_stages.is_final = false
```

## 4.8 Criacao de tarefas retroativas

Status: **DECIDIDO**

Uma nova tarefa somente pode ser criada na etapa atual do ciclo.

Na criacao:

```text
tasks.process_stage_id = cycles.current_process_stage_id
```

Essa regra afeta apenas criacao de novas tarefas.

Tarefas criadas em etapas anteriores podem permanecer abertas mesmo apos o ciclo avancar, conforme RN22.

## 4.9 Responsavel principal da tarefa

Status: **DECIDIDO**

A tarefa pode possuir um responsavel principal opcional:

```text
tasks.responsible_user_id nullable
```

O responsavel principal representa o usuario com responsabilidade principal pela execucao.

## 4.10 Colaboradores da tarefa

Status: **DECIDIDO**

Uma tarefa pode possuir zero ou mais colaboradores.

Tabela conceitual:

```text
task_collaborators
```

Campos minimos:

```text
task_id
user_id
added_by_user_id
added_at
```

Regras:

- o mesmo usuario nao pode aparecer mais de uma vez como colaborador da mesma tarefa;
- deve existir `unique(task_id, user_id)`;
- `added_by_user_id` registra quem associou;
- `added_at` registra quando a associacao foi feita.

## 4.11 Responsavel principal e colaborador nao podem duplicar

Status: **DECIDIDO**

O usuario definido como responsavel principal de uma tarefa nao pode simultaneamente aparecer como colaborador da mesma tarefa.

Se um colaborador for definido como responsavel principal, o sistema deve remove-lo automaticamente da lista de colaboradores da mesma tarefa.

A operacao deve ser transacional.

Se o usuario ja for responsavel principal, a tentativa de inclui-lo como colaborador deve ser rejeitada com mensagem clara.

## 4.12 Escopo de `tasks.assign`

Status: **DECIDIDO**

Para o MVP, manter:

```text
tasks.assign
```

como permissao ampla para gerenciamento das pessoas associadas a tarefa.

Ela autoriza:

```text
ASSIGN_RESPONSIBLE
REMOVE_RESPONSIBLE
ADD_COLLABORATOR
REMOVE_COLLABORATOR
```

Nao criar no MVP permissoes separadas como:

```text
tasks.assign_responsible
tasks.remove_responsible
tasks.add_collaborator
tasks.remove_collaborator
```

A granularidade podera ser aumentada futuramente caso exista necessidade.

---

## 5. Regras relacionadas a subtarefas

## 5.1 Status inicial e status oficiais

Status: **DECIDIDO**

Subtarefas usam status centralizados com:

```text
entity_type = SUBTASK
```

Status inicial:

```text
SUBTASK / PENDENTE
```

Status oficiais:

```text
SUBTASK / PENDENTE
SUBTASK / CONCLUIDA
SUBTASK / CANCELADA
```

## 5.2 Responsavel principal da subtarefa

Status: **DECIDIDO**

Manter:

```text
subtasks.responsible_user_id nullable
```

A subtarefa pode existir sem responsavel principal.

## 5.3 Colaboradores da subtarefa

Status: **DECIDIDO**

Uma subtarefa pode possuir zero ou mais colaboradores.

Tabela conceitual:

```text
subtask_collaborators
```

Campos minimos:

```text
subtask_id
user_id
added_by_user_id
added_at
```

Regras:

- o mesmo usuario nao pode aparecer mais de uma vez como colaborador da mesma subtarefa;
- deve existir `unique(subtask_id, user_id)`;
- `added_by_user_id` registra quem associou;
- `added_at` registra quando a associacao foi feita.

## 5.4 Responsavel principal e colaborador nao podem duplicar

Status: **DECIDIDO**

O usuario definido como responsavel principal de uma subtarefa nao pode simultaneamente aparecer como colaborador da mesma subtarefa.

Se um colaborador for definido como responsavel principal, o sistema deve remove-lo automaticamente da lista de colaboradores da mesma subtarefa.

A operacao deve ser transacional.

Se o usuario ja for responsavel principal, a tentativa de inclui-lo como colaborador deve ser rejeitada com mensagem clara.

## 5.5 Perfis dos responsaveis e colaboradores

Status: **DECIDIDO**

A associacao de responsavel principal ou colaborador nao deve ser limitada pelo perfil.

Qualquer usuario ativo pode ser associado a uma tarefa ou subtarefa, desde que o usuario que realiza a operacao possua a permissao necessaria.

## 5.6 Permissoes especificas de subtarefas

Status: **DECIDIDO**

Criar permissoes proprias para subtarefas:

```text
subtasks.view
subtasks.create
subtasks.update
subtasks.assign
subtasks.delete
```

Significados:

- `subtasks.view`: permite visualizar subtarefas.
- `subtasks.create`: permite criar subtarefas vinculadas a uma tarefa.
- `subtasks.update`: permite editar os dados da subtarefa.
- `subtasks.assign`: permite definir/remover responsavel principal e adicionar/remover colaboradores.
- `subtasks.delete`: permite realizar exclusao logica da subtarefa.

## 5.7 Escopo de `subtasks.assign`

Status: **DECIDIDO**

Para o MVP, manter:

```text
subtasks.assign
```

como permissao ampla para gerenciamento das pessoas associadas a subtarefa.

Ela autoriza:

```text
ASSIGN_RESPONSIBLE
REMOVE_RESPONSIBLE
ADD_COLLABORATOR
REMOVE_COLLABORATOR
```

Nao criar permissoes mais granulares no MVP.

---

## 6. Regras relacionadas a ciclos

## 6.1 Movimentacao livre

Status: **DECIDIDO**

Ciclos podem ser movimentados livremente entre etapas, incluindo pulos e retornos, desde que:

- o usuario possua permissao;
- as regras da etapa de origem sejam respeitadas;
- a movimentacao seja auditada.

Nao ha obrigatoriedade de seguir apenas a proxima etapa por `sort_order`.

## 6.2 Inativacao de etapas do processo

Status: **DECIDIDO**

Nao permitir inativar uma etapa do processo quando existir pelo menos um ciclo em andamento atualmente posicionado nela.

A verificacao deve considerar:

```text
cycles.status_id -> CYCLE / EM_ANDAMENTO
cycles.current_process_stage_id -> etapa que se deseja inativar
```

O usuario deve primeiro movimentar os ciclos para outras etapas validas.

Depois que nao existirem ciclos em andamento posicionados nela, a etapa pode ser inativada.

Etapas historicas ja utilizadas permanecem preservadas.

## 6.3 Numeracao de ciclos

Status: **DECIDIDO**

`cycles.cycle_number` sera sequencial dentro de cada projeto.

Regras:

- iniciar em `1`;
- gerar automaticamente;
- nao ser informado manualmente;
- nao ser editavel;
- ser unico dentro do projeto.

Constraint:

```text
unique(project_id, cycle_number)
```

A implementacao futura deve tratar concorrencia para impedir duplicidade em criacoes simultaneas.

---

## 7. Regras relacionadas a etapas configuraveis

## 7.1 Etapas do processo

Status: **DECIDIDO**

Etapas do processo continuam configuraveis em banco e administradas pelo sistema.

Regras:

- nao ficam fixas no codigo;
- podem ser criadas, editadas, ordenadas, ativadas e inativadas;
- `sort_order` nao e unico no banco;
- reordenacao deve ser transacional;
- nao podem ser inativadas se houver ciclo em andamento posicionado nelas.

## 7.2 Raias do fluxo das tarefas

Status: **DECIDIDO**

Raias continuam configuraveis em banco e administradas pelo sistema.

Campos conceituais:

```text
is_initial
is_final
final_status_id
```

Regras:

- deve existir somente uma raia inicial ativa;
- uma ou mais raias finais podem existir;
- raia final exige `final_status_id`;
- raia nao final exige `final_status_id = null`;
- `final_status_id` deve apontar para status `TASK`;
- no MVP, resultados finais permitidos sao `TASK / CONCLUIDA` e `TASK / CANCELADA`.

## 7.3 Inativacao das raias das tarefas

Status: **DECIDIDO**

Nao permitir inativar uma raia enquanto existirem tarefas nao finalizadas atualmente posicionadas nela.

Verificacao principal:

```text
tasks.current_workflow_stage_id = raia que se deseja inativar
task_workflow_stages.is_final = false
```

Antes da inativacao, essas tarefas devem ser movimentadas para outra raia valida.

Raias utilizadas historicamente permanecem preservadas no banco.

## 7.4 Historico sem snapshots de etapas

Status: **DECIDIDO**

Nao utilizar snapshots de nome ou ordem das etapas no MVP.

Historicos devem referenciar os IDs das etapas.

Se uma etapa for renomeada, historicos que referenciam o mesmo ID passam a exibir o novo nome.

A identidade da etapa e determinada pelo ID.

Nao criar no MVP:

```text
from_stage_name_snapshot
to_stage_name_snapshot
from_stage_order_snapshot
to_stage_order_snapshot
```

---

## 8. Perfis e permissoes oficiais

## 8.1 Perfis oficiais

Status: **DECIDIDO**

Perfis iniciais:

```text
Administrador Geral
Gerente
Product Owner
Scrum Master
Desenvolvedor
```

Cada usuario continua possuindo apenas um perfil no MVP.

## 8.2 Permissoes oficiais

Status: **DECIDIDO**

Usuarios:

```text
users.view
users.create
users.update
users.activate
```

Clientes:

```text
clients.view
clients.create
clients.update
clients.inactivate
clients.delete
```

Projetos:

```text
projects.view
projects.create
projects.update
projects.inactivate
projects.delete
```

Ciclos:

```text
cycles.view
cycles.create
cycles.move
cycles.complete
cycles.cancel
cycles.delete
```

Etapas do processo:

```text
process_stages.view
process_stages.create
process_stages.update
process_stages.reorder
process_stages.inactivate
```

Tarefas:

```text
tasks.view
tasks.create
tasks.update
tasks.assign
tasks.move
tasks.delete
```

Subtarefas:

```text
subtasks.view
subtasks.create
subtasks.update
subtasks.assign
subtasks.delete
```

Raias das tarefas:

```text
task_workflow_stages.view
task_workflow_stages.create
task_workflow_stages.update
task_workflow_stages.reorder
task_workflow_stages.inactivate
```

Anexos:

```text
attachments.view
attachments.upload
attachments.delete
```

As permissoes `clients.delete`, `projects.delete` e `cycles.delete` existem porque cliente, projeto e ciclo podem possuir exclusao logica.

## 8.3 Mapeamento inicial de permissoes por perfil

Status: **DECIDIDO**

Administrador Geral:

- todas as permissoes cadastradas no sistema via `role_permissions`, incluindo as permissoes `subtasks.*`.

Gerente:

```text
clients.view
clients.create
clients.update
clients.delete
projects.view
projects.create
projects.update
projects.delete
```

Nao adicionar permissoes de subtarefas ao Gerente neste momento.

Product Owner:

```text
projects.view
projects.create
projects.update
projects.delete
```

Nao adicionar permissoes de subtarefas ao Product Owner neste momento.

Scrum Master:

```text
cycles.view
cycles.move
```

Nao adicionar permissoes de subtarefas ao Scrum Master neste momento.

Desenvolvedor:

```text
tasks.view
tasks.move
subtasks.view
subtasks.create
subtasks.update
subtasks.assign
```

O Desenvolvedor nao tera inicialmente:

```text
subtasks.delete
```

A exclusao logica de subtarefas fica restrita a perfis que possuam explicitamente essa permissao, incluindo o Administrador Geral.

## 8.4 Evolucao das permissoes

Status: **DECIDIDO**

A matriz acima e a matriz inicial do MVP.

A estrutura deve permitir alterar associacoes entre:

```text
roles
permissions
role_permissions
```

sem alteracao de codigo.

---

## 9. Anexos

Status: **DECIDIDO**

Usar Laravel Filesystem.

O storage deve ser configuravel. A aplicacao nao deve depender diretamente do disco local.

Deve permitir futuramente:

- local;
- S3;
- storage compativel com S3;
- demais drivers suportados pelo Laravel.

Tamanho maximo:

```text
10 MB por arquivo
```

Exclusao:

- exclusao logica;
- manter `deleted_at`;
- metadados permanecem disponiveis para auditoria;
- remocao fisica podera ocorrer futuramente por politica de retencao/limpeza.

Antivirus:

- nao implementar antivirus no MVP;
- registrar como requisito tecnico a avaliar antes da disponibilizacao em producao.

---

## 10. Auditoria

Status: **DECIDIDO**

Utilizar:

```text
audit_logs
```

Quando aplicavel, registrar:

- usuario;
- operacao;
- entidade;
- ID da entidade;
- estado anterior;
- estado posterior;
- justificativa;
- data e hora.

Clientes:

```text
CREATE
UPDATE
DELETE
```

Projetos:

```text
CREATE
UPDATE
DELETE
```

Ciclos:

```text
CREATE
UPDATE
DELETE
MOVE
COMPLETE
CANCEL
```

Alteracoes de status de ciclo devem registrar valores anteriores e posteriores de `status_id` e, quando util para leitura, `entity_type/slug`.

Movimentacoes de etapa continuam tambem registradas no historico estruturado de movimentacoes.

Tarefas:

```text
CREATE
UPDATE
DELETE
MOVE
COMPLETE
CANCEL
REOPEN
ASSIGN_RESPONSIBLE
REMOVE_RESPONSIBLE
ADD_COLLABORATOR
REMOVE_COLLABORATOR
```

Os eventos de tarefas:

```text
ASSIGN_RESPONSIBLE
REMOVE_RESPONSIBLE
ADD_COLLABORATOR
REMOVE_COLLABORATOR
```

sao autorizados funcionalmente pela permissao:

```text
tasks.assign
```

Subtarefas:

```text
CREATE
UPDATE
DELETE
COMPLETE
CANCEL
REOPEN
ASSIGN_RESPONSIBLE
REMOVE_RESPONSIBLE
ADD_COLLABORATOR
REMOVE_COLLABORATOR
```

Os eventos de subtarefas:

```text
ASSIGN_RESPONSIBLE
REMOVE_RESPONSIBLE
ADD_COLLABORATOR
REMOVE_COLLABORATOR
```

sao autorizados funcionalmente pela permissao:

```text
subtasks.assign
```

Mudancas automaticas de `tasks.status_id` causadas pelo workflow devem ser auditadas dentro da movimentacao correspondente.

---

## 11. Exclusao logica

Status: **DECIDIDO**

Cliente, Projeto e Ciclo podem possuir exclusao logica.

Manter:

```text
deleted_at
```

em:

```text
clients
projects
cycles
```

Nenhum desses registros deve ser fisicamente removido pelo fluxo comum.

Permissoes relacionadas:

```text
clients.delete
projects.delete
cycles.delete
```

Exclusao logica deve gerar `audit_logs`.

Responsabilidades:

```text
status_id  -> estado funcional da entidade
deleted_at -> remocao logica da operacao normal
```

Um mecanismo nao substitui o outro.

---

## 12. Administracao de status no MVP

Status: **DECIDIDO**

A administracao de status por usuarios fica fora do escopo do MVP.

Os status:

- serao armazenados na tabela `statuses`;
- serao criados por seed/migration;
- serao identificados por `entity_type + slug`;
- nao terao endpoints administrativos;
- nao terao tela administrativa;
- nao poderao ser criados, editados, inativados ou excluidos pelo usuario no MVP.

O campo:

```text
statuses.is_active
```

permanece na modelagem para permitir evolucao futura, mas sua administracao nao sera exposta pela aplicacao durante o MVP.

---

## 13. Revisao das lacunas do `02-modelo-dados.md`

## 13.1 Estados de cliente, projeto, ciclo e subtarefa

Status: **DECIDIDO**

Decisao:

Status serao centralizados em `statuses`, com `entity_type`, `slug`, `name`, `is_active` e unicidade por `entity_type + slug`.

Campos textuais de status devem ser substituidos por `status_id`.

## 13.2 Permissoes por perfil

Status: **DECIDIDO**

Decisao:

Permissoes oficiais e mapeamento inicial por perfil foram definidos neste documento, incluindo permissoes de subtarefas.

## 13.3 Um ou multiplos perfis por usuario

Status: **DECIDIDO**

Decisao:

Um perfil por usuario no MVP via `users.role_id`.

## 13.4 Regra de conclusao de tarefa

Status: **DECIDIDO**

Decisao:

Conclusao/cancelamento da tarefa e definido pela entrada em raia final. O resultado vem de `task_workflow_stages.final_status_id`.

## 13.5 Data de inicio da tarefa

Status: **DECIDIDO**

Decisao:

`started_at` e preenchido na primeira saida da raia inicial e nao e sobrescrito.

## 13.6 Movimentacao livre ou sequencial do ciclo

Status: **DECIDIDO**

Decisao:

Movimentacao livre, respeitando permissao e regras da etapa de origem.

## 13.7 Ciclos em etapas inativadas

Status: **DECIDIDO**

Decisao:

Nao permitir inativar etapa do processo se houver ciclo com status `CYCLE / EM_ANDAMENTO` posicionado nela.

## 13.8 Criacao de tarefas retroativas

Status: **DECIDIDO**

Decisao:

Nova tarefa somente pode ser criada na etapa atual do ciclo.

## 13.9 Anexos: tamanho, antivirus, storage e exclusao fisica

Status: **DECIDIDO**

Decisao:

Usar Laravel Filesystem configuravel, limite de 10 MB por arquivo, exclusao logica, sem antivirus no MVP.

## 13.10 CNPJ e e-mail

Status: **DECIDIDO**

Decisao:

Substituir `cnpj` por `document_type` + `document_number`, aceitando CPF ou CNPJ obrigatorio. E-mail obrigatorio e nao unico.

## 13.11 Numeracao de ciclos

Status: **DECIDIDO**

Decisao:

`cycle_number` automatico, sequencial por projeto, iniciado em 1, nao editavel e unico por projeto.

## 13.12 Auditoria de alteracoes alem de tarefa

Status: **DECIDIDO**

Decisao:

Escopo inicial de auditoria definido para clientes, projetos, ciclos, tarefas e subtarefas, incluindo atribuicoes de responsaveis e colaboradores.

## 13.13 Exclusao versus inativacao de cliente/projeto/ciclo

Status: **DECIDIDO**

Decisao:

Cliente, Projeto e Ciclo podem possuir exclusao logica com `deleted_at`. `status_id` representa estado funcional e nao substitui `deleted_at`.

## 13.14 Responsavel da subtarefa

Status: **DECIDIDO**

Decisao:

Subtarefa possui responsavel principal opcional e colaboradores N:N.

## 13.15 Alteracoes de nome/ordem das etapas e exibicao historica

Status: **DECIDIDO**

Decisao:

Nao usar snapshots de nome ou ordem no MVP. Historicos referenciam IDs das etapas.

---

## 14. Decisoes concluidas

1. Status centralizados em `statuses`.
2. Status oficiais por entidade definidos.
3. Campos textuais de status substituidos por `status_id`.
4. Compatibilidade `status_id` x `entity_type` validada no Service.
5. Status iniciais automaticos definidos.
6. Regras nao dependem de IDs numericos fixos de status.
7. `tasks.status_id` e consequencia do workflow e nao e alteravel manualmente.
8. `task_workflow_stages.final_status_id` define resultado funcional de raias finais.
9. Resultados finais iniciais de tarefa: `TASK / CONCLUIDA` e `TASK / CANCELADA`.
10. Permissoes oficiais definidas, incluindo `subtasks.*`.
11. Perfil `Gerente` incluido.
12. Perfis oficiais definidos.
13. Mapeamento inicial de permissoes por perfil definido.
14. Desenvolvedor recebe `subtasks.view`, `subtasks.create`, `subtasks.update` e `subtasks.assign`.
15. `tasks.assign` cobre responsavel principal e colaboradores de tarefas.
16. `subtasks.assign` cobre responsavel principal e colaboradores de subtarefas.
17. Administracao de status por usuario fica fora do MVP.
18. Inativacao de etapa do processo bloqueada se houver ciclo em andamento nela.
19. Inativacao de raia bloqueada se houver tarefa nao finalizada nela.
20. Criacao de tarefa apenas na etapa atual do ciclo.
21. `cycle_number` sequencial por projeto.
22. Cliente aceita CPF ou CNPJ obrigatorio.
23. E-mail do cliente obrigatorio e nao unico.
24. Anexos usam Laravel Filesystem configuravel, limite de 10 MB e exclusao logica.
25. Antivirus nao sera implementado no MVP.
26. Auditoria inicial definida por entidade e operacao.
27. Cliente, Projeto e Ciclo possuem exclusao logica.
28. Tarefas e subtarefas possuem responsavel principal opcional e colaboradores.
29. Responsavel principal nao pode ser duplicado como colaborador.
30. Cadastro administrativo de usuario envia link unico de primeiro acesso por e-mail para definicao da senha.
31. Nao usar snapshots de nome/ordem de etapas no MVP.
32. RN22 continua baseada em `task_workflow_stages.is_final = false`.

---

## 15. Decisoes ainda pendentes

Status: **SEM PENDENCIAS FUNCIONAIS BLOQUEANTES PARA O MVP**

As pendencias funcionais residuais registradas anteriormente foram encerradas:

- permissoes especificas de subtarefas: **DECIDIDO**;
- escopo de `tasks.assign`: **DECIDIDO**;
- administracao de status no MVP: **DECIDIDO**, ficando fora do escopo do MVP.

Nao ha pendencias funcionais bloqueantes para iniciar a implementacao do MVP apos a atualizacao futura de `01-especificacao-mvp.md` e `02-modelo-dados.md`.

---

## 16. Evolucoes futuras

Itens classificados como evolucao futura, nao como pendencia bloqueante do MVP:

1. Administracao de status por usuarios.
   - Criacao de novos status.
   - Edicao de status.
   - Inativacao de status.
   - Exclusao de status.
   - Regras configuraveis por entidade.
2. Aumento de granularidade das permissoes de atribuicao.
   - Exemplo: dividir `tasks.assign` em permissoes separadas para responsavel e colaboradores.
   - Exemplo: dividir `subtasks.assign` em permissoes separadas para responsavel e colaboradores.
3. Suporte a multiplos perfis por usuario.
4. Suporte a clientes estrangeiros ou documentos fiscais diferentes de CPF/CNPJ.
5. Antivirus para anexos antes da disponibilizacao em producao.
6. Politica automatizada de retencao/limpeza fisica de anexos removidos logicamente.
7. Snapshots historicos de nome/ordem de etapas, caso seja exigida fidelidade historica textual no futuro.

---

## 17. Alteracoes futuras no `01-especificacao-mvp.md`

Nao alterar `01-especificacao-mvp.md` nesta etapa. Alteracoes propostas:

| Secao | Regra/conceito afetado | Alteracao necessaria |
| --- | --- | --- |
| 4 - Usuarios e Perfis | Perfis oficiais | Incluir `Gerente` e manter Administrador Geral, Product Owner, Scrum Master e Desenvolvedor. |
| 4 - Usuarios e Perfis | Perfil unico | Registrar `users.role_id` e relacionamento `roles 1:N users` no MVP. |
| 4 - Usuarios e Perfis | Autorizacao | Registrar `User -> Role -> Permissions` e proibir verificacoes por nome do perfil. |
| 4 - Usuarios e Perfis | Permissoes oficiais | Listar permissoes iniciais, incluindo `subtasks.*`, e mapeamento por perfil. |
| 4 - Usuarios e Perfis | `tasks.assign` | Registrar que autoriza responsavel principal e colaboradores de tarefas. |
| 4 - Usuarios e Perfis | `subtasks.assign` | Registrar que autoriza responsavel principal e colaboradores de subtarefas. |
| 4 - Usuarios e Perfis | Desenvolvedor | Registrar permissoes iniciais `tasks.view`, `tasks.move`, `subtasks.view`, `subtasks.create`, `subtasks.update`, `subtasks.assign`. |
| 5 - Clientes | Documento fiscal | Substituir CNPJ isolado por CPF/CNPJ obrigatorio com `document_type` e `document_number`. |
| 5 - Clientes | E-mail | Tornar e-mail obrigatorio, com validacao de formato e sem unicidade obrigatoria. |
| 5 - Clientes | Status | Registrar status inicial `CLIENT / ATIVO` e uso de `status_id`. |
| 6 - Projetos e Ciclos | Status | Registrar status de projeto e ciclo via tabela `statuses`. |
| 6 - Projetos e Ciclos | `cycle_number` | Definir numeracao sequencial por projeto, automatica, nao editavel e unica por projeto. |
| 7 - Configuracao das Etapas do Processo | Inativacao | Bloquear inativacao se houver ciclo `CYCLE / EM_ANDAMENTO` posicionado na etapa. |
| 7 - Configuracao das Etapas do Processo | Ordenacao | Registrar `sort_order` sem unicidade e reordenacao transacional via Service. |
| 8 - Kanban do Processo | Movimentacao | Confirmar movimentacao livre entre etapas, respeitando permissao e RN22. |
| 9 - Tarefas | Status da tarefa | Registrar `tasks.status_id` automatico e consequente do workflow. |
| 9 - Tarefas | Criacao retroativa | Registrar que tarefa nova so pode ser criada na etapa atual do ciclo. |
| 9 - Tarefas | Responsavel principal | Registrar `tasks.responsible_user_id` opcional. |
| 9 - Tarefas | Colaboradores | Registrar colaboradores N:N em tarefas. |
| 10 - Fluxo de Trabalho das Tarefas | `final_status_id` | Incluir `final_status_id` nas raias finais e remover qualquer conceito textual alternativo. |
| 10 - Fluxo de Trabalho das Tarefas | Raias finais | Registrar que `is_final` encerra e `final_status_id` define resultado funcional. |
| 10 - Fluxo de Trabalho das Tarefas | Inativacao | Bloquear inativacao de raia com tarefas nao finalizadas posicionadas nela. |
| 11 - Kanban de Tarefas | Status automatico | Registrar transicoes `ABERTA`, `EM_ANDAMENTO`, `CONCLUIDA`, `CANCELADA`. |
| 11 - Kanban de Tarefas | `started_at` e `completed_at` | Registrar preenchimento automatico e regras de reabertura. |
| 13 - Responsaveis pelas Tarefas | Nova regra | Substituir N:N generico por responsavel principal opcional + colaboradores. |
| 14 - Subtarefas | Permissoes | Registrar lista oficial de permissoes `subtasks.*` e seus significados. |
| 14 - Subtarefas | Responsavel | Registrar responsavel principal opcional. |
| 14 - Subtarefas | Colaboradores | Registrar colaboradores N:N em subtarefas. |
| 15 - Anexos | Storage | Registrar Laravel Filesystem configuravel. |
| 15 - Anexos | Tamanho | Registrar 10 MB por arquivo. |
| 15 - Anexos | Exclusao | Registrar exclusao logica e retencao de metadados. |
| 15 - Anexos | Antivirus | Registrar que nao sera implementado no MVP e deve ser avaliado antes de producao. |
| 16 - Historico e Auditoria | Escopo | Atualizar operacoes auditadas por entidade. |
| 16 - Historico e Auditoria | Responsaveis/colaboradores | Incluir auditoria de responsavel principal e colaboradores. |
| 16 - Historico e Auditoria | Permissoes de atribuicao | Associar eventos de tarefas a `tasks.assign` e eventos de subtarefas a `subtasks.assign`. |
| 17 - RN22 | Pendencia | Definir pendencia por `task_workflow_stages.is_final = false`. |
| 17 - Regras de Negocio | Status centralizados | Adicionar regra geral de status por `statuses` e `status_id`. |
| 17 - Regras de Negocio | Administracao de status | Registrar status como dados estruturais sem administracao por usuario no MVP. |
| 17 - Regras de Negocio | Historico de etapas | Registrar ausencia de snapshots no MVP. |
| 18 - Modulos | Permissoes/status | Ajustar modulos afetados por status, perfis, permissoes, colaboradores e auditoria. |
| Evolucoes futuras | Status | Registrar administracao de status apenas como evolucao futura. |

---

## 18. Alteracoes futuras no `02-modelo-dados.md`

Nao alterar `02-modelo-dados.md` nesta etapa. Alteracoes propostas:

| Tabela/secao afetada | Campo/constraint/regra afetada | Alteracao necessaria |
| --- | --- | --- |
| Entidades do sistema | Status | Adicionar entidade `Status`. |
| Nova tabela `statuses` | estrutura | Criar `id`, `entity_type`, `name`, `slug`, `is_active`, `created_at`, `updated_at`. |
| `statuses` | unicidade | Criar `unique(entity_type, slug)`. |
| `statuses` | seeds | Registrar seeds iniciais CLIENT, PROJECT, CYCLE, TASK e SUBTASK. |
| `statuses` | administracao | Registrar ausencia de endpoints/CRUD de status no MVP. |
| `statuses` | `is_active` | Manter campo para evolucao futura. |
| `clients` | `status` textual | Remover/substituir por `status_id`. |
| `projects` | `status` textual | Remover/substituir por `status_id`. |
| `cycles` | `status` textual | Remover/substituir por `status_id`. |
| `tasks` | novo status | Criar `status_id` FK para `statuses`. |
| `subtasks` | `status` textual | Remover/substituir por `status_id`. |
| `clients/projects/cycles/tasks/subtasks` | FKs | Criar FKs `status_id -> statuses.id`. |
| Services | compatibilidade de status | Registrar validacao de `entity_type` correto por entidade. |
| Constraints | checks textuais de status | Remover `CHECK` baseado em valores textuais antigos. |
| Indices | status | Criar indices para `status_id` nas entidades. |
| `task_workflow_stages` | `final_status_id` | Criar campo nullable com FK para `statuses.id`. |
| `task_workflow_stages` | regra de final | Registrar `is_final=true` exige `final_status_id` e `is_final=false` exige null. |
| `task_workflow_stages` | compatibilidade | Validar no Service que `final_status_id` aponta para `TASK / CONCLUIDA` ou `TASK / CANCELADA`. |
| `tasks` | `status_id` | Registrar regra automatica por workflow. |
| `tasks` | `started_at` | Manter nullable e automatico na primeira saida da raia inicial. |
| `tasks` | `completed_at` | Manter nullable e automatico em finalizacao/cancelamento; limpar na reabertura. |
| `clients` | `cnpj` | Remover/substituir conceitualmente. |
| `clients` | `document_type` | Criar campo obrigatorio com valores CPF/CNPJ. |
| `clients` | `document_number` | Criar campo obrigatorio somente numeros. |
| `clients` | documento fiscal | Criar `unique(document_type, document_number)`. |
| `clients` | e-mail | Tornar obrigatorio, nao unico. |
| `roles` | perfil Gerente | Adicionar seed/registro inicial. |
| `permissions` | permissoes oficiais | Adicionar permissoes oficiais listadas, incluindo `subtasks.*`. |
| `role_permissions` | matriz inicial | Registrar associacoes iniciais por perfil. |
| `role_permissions` | Administrador Geral | Associar todas as permissoes, incluindo `subtasks.*`. |
| `role_permissions` | Desenvolvedor | Associar `subtasks.view`, `subtasks.create`, `subtasks.update`, `subtasks.assign`, alem de `tasks.view` e `tasks.move`. |
| `permissions` | `tasks.assign` | Documentar que cobre responsavel principal e colaboradores de tarefas. |
| `permissions` | `subtasks.assign` | Documentar que cobre responsavel principal e colaboradores de subtarefas. |
| `cycles` | `cycle_number` | Confirmar sequencial por projeto, automatico e nao editavel. |
| `cycles` | unicidade | Manter `unique(project_id, cycle_number)`. |
| `tasks` | `responsible_user_id` | Criar FK nullable para `users.id`. |
| `task_collaborators` | nova tabela | Criar `task_id`, `user_id`, `added_by_user_id`, `added_at`. |
| `task_collaborators` | unicidade | Criar `unique(task_id, user_id)`. |
| `subtasks` | `responsible_user_id` | Manter nullable como responsavel principal. |
| `subtask_collaborators` | nova tabela | Criar `subtask_id`, `user_id`, `added_by_user_id`, `added_at`. |
| `subtask_collaborators` | unicidade | Criar `unique(subtask_id, user_id)`. |
| `task_assignees` | modelagem antiga | Remover/substituir conceitualmente por responsavel principal + colaboradores. |
| `clients/projects/cycles` | `deleted_at` | Manter exclusao logica. |
| `task_attachments` | storage | Registrar Laravel Filesystem configuravel e metadados. |
| `task_attachments` | tamanho | Registrar limite de 10 MB por arquivo como regra de aplicacao. |
| `task_attachments` | exclusao | Manter `deleted_at`. |
| Auditoria | `audit_logs` | Atualizar eventos por entidade. |
| Auditoria | atribuicoes | Incluir eventos de responsaveis e colaboradores. |
| Auditoria | permissoes | Associar eventos de atribuicao de tarefas a `tasks.assign` e de subtarefas a `subtasks.assign`. |
| Historicos de etapa | snapshots | Registrar que snapshots de nome/ordem nao serao criados no MVP. |
| `process_stages` | inativacao | Registrar bloqueio com ciclos `CYCLE / EM_ANDAMENTO`. |
| `task_workflow_stages` | inativacao | Registrar bloqueio com tarefas nao finalizadas posicionadas na raia. |
| Indices | `sort_order` | Manter indices nao unicos e ordenacao por `sort_order, id`. |
| Indices | colaboradores | Criar indices por `task_id`, `user_id`, `subtask_id` e `added_by_user_id`. |

---

## 19. Resumo executivo

Pendencias residuais encerradas:

- permissoes especificas de subtarefas: **DECIDIDO**;
- escopo de `tasks.assign`: **DECIDIDO**;
- escopo de `subtasks.assign`: **DECIDIDO**;
- administracao de status no MVP: **DECIDIDO** e classificada como fora do escopo.

Nao existem mais pendencias funcionais bloqueantes para o MVP registradas neste documento.

Itens classificados apenas como evolucao futura:

- administracao de status;
- granularidade maior para permissoes de atribuicao;
- multiplos perfis por usuario;
- clientes estrangeiros ou documentos diferentes de CPF/CNPJ;
- antivirus para anexos;
- politica automatizada de limpeza fisica de anexos;
- snapshots historicos de etapas.

Impactos futuros no `01-especificacao-mvp.md`:

- incluir permissoes `subtasks.*`;
- registrar significado de `tasks.assign` e `subtasks.assign`;
- registrar permissoes iniciais do Desenvolvedor para subtarefas;
- registrar status como dados estruturais sem administracao no MVP;
- registrar administracao de status apenas como evolucao futura;
- atualizar regras de responsaveis, colaboradores, auditoria e permissoes.

Impactos futuros no `02-modelo-dados.md`:

- adicionar seeds das permissoes `subtasks.*`;
- atualizar associacoes iniciais em `role_permissions`;
- documentar escopo de `tasks.assign` e `subtasks.assign`;
- manter `statuses.is_active`;
- registrar ausencia de endpoints/CRUD de status no MVP;
- registrar status administraveis apenas como evolucao futura.

Confirmacao:

- nenhuma implementacao foi iniciada;
- `01-especificacao-mvp.md` nao deve ser alterado ainda;
- `02-modelo-dados.md` nao deve ser alterado ainda;
- este documento fica sem pendencias funcionais bloqueantes para o MVP.
