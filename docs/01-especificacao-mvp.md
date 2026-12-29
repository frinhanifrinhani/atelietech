# Atelie Tech - Especificacao Funcional do MVP

> Documento histórico: as descrições de etapas, iterações, RN22 e Kanban de projetos abaixo foram substituídas pelo modelo atual. Consulte [Projetos](modules/03-projetos.md), [Tarefas](modules/07-tarefas.md) e [Dashboard](modules/10-dashboard-visao-gerencial.md). Os campos legados continuam no banco para preservar o histórico.

## 1. Visao do produto

O Atelie Tech sera uma plataforma para gerenciamento do atendimento e desenvolvimento dos projetos realizados pelo Atelie.

O sistema devera centralizar informacoes sobre:

- usuarios, perfis e permissoes;
- clientes;
- projetos;
- iteracao atual do projeto;
- etapas configuraveis do processo;
- tarefas e subtarefas;
- fluxo configuravel das tarefas;
- responsaveis principais e colaboradores;
- documentos e anexos;
- historico e auditoria.

O fluxo funcional ativo do MVP passa a ser:

```text
Cliente
  -> Projeto
      -> iteration_number
      -> current_process_stage
          -> Tarefas
```

Nao existe entidade intermediaria de passagem pelo processo no MVP. O proprio Projeto e o card operacional que percorre as etapas.

---

## 2. Arquitetura da aplicacao

## 2.1 Backend

O backend sera desenvolvido em PHP com Laravel.

A arquitetura obrigatoria sera:

```text
Controller -> Service -> Repository -> Model
```

Controllers recebem requisicoes HTTP, validam dados da requisicao, encaminham operacoes para Services e retornam respostas da API.

Services concentram regras de negocio, transacoes, validacoes funcionais, movimentacao de projetos, inicio de nova iteracao, conclusao/cancelamento de projetos, tarefas, subtarefas e auditoria.

Repositories abstraem consultas e persistencia.

Models representam entidades via Eloquent, relacionamentos e casts.

## 2.2 API

O backend disponibiliza API REST para comunicacao com o frontend. As rotas seguem o prefixo real `v1`.

Exemplos conceituais:

```text
/api/v1/clients
/api/v1/projects
/api/v1/projects/{project}/move
/api/v1/projects/{project}/start-iteration
/api/v1/tasks/{task_code}
```

## 2.3 Autenticacao

A autenticacao e realizada com Laravel Sanctum. Somente usuarios autenticados acessam recursos internos.

Usuarios criados pelo fluxo administrativo recebem e-mail com link unico de primeiro acesso. Senha inicial, token em texto claro e link nao devem ser retornados por API nem registrados em log.

---

Links de primeiro acesso expirados podem ser reenviados. Contas ativas que já concluíram o primeiro acesso podem recuperar a senha via e-mail. Em **Meu perfil**, o usuário pode alterar a foto e confirmar a senha atual para definir uma nova. Consulte o [módulo de autenticação e usuários](modules/01-autenticacao-usuarios.md).

## 3. Banco de dados

O banco de dados sera PostgreSQL. Toda criacao ou alteracao estrutural deve ser feita por Laravel Migrations. Migrations historicas ja aplicadas nao devem ser reescritas silenciosamente; mudancas estruturais posteriores usam migrations incrementais.

---

## 4. Usuarios, perfis e permissoes

## 4.1 Perfis oficiais

```text
Administrador Geral
Gerente
Product Owner
Scrum Master
Desenvolvedor
```

Cada usuario possui um unico perfil por `users.role_id`.

## 4.2 Autorizacao

A autorizacao segue:

```text
User -> Role -> Permissions
```

Nao deve haver regra baseada no nome do perfil. Administrador Geral tambem recebe acesso por `role_permissions`.

## 4.3 Permissoes oficiais

O Administrador Geral edita as permissões dos demais perfis ativos em [Administração → Permissões](modules/11-administracao-permissoes.md). O Dashboard exige `dashboard.view`. O Kanban de projetos exige `kanban.view` em conjunto com `projects.view`.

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
projects.move
projects.start_iteration
projects.complete
projects.cancel
projects.inactivate
projects.delete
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

## 4.4 Escopo das permissoes de atribuicao

`tasks.assign` e `subtasks.assign` autorizam definir/remover responsavel principal e adicionar/remover colaboradores.

## 4.5 Matriz inicial de perfis

Administrador Geral:

- possui todas as permissoes cadastradas.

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

Product Owner:

```text
projects.view
projects.create
projects.update
projects.delete
```

Scrum Master:

```text
projects.view
projects.move
```

Desenvolvedor:

```text
projects.view
tasks.view
tasks.move
subtasks.view
subtasks.create
subtasks.update
subtasks.assign
```

`projects.start_iteration`, `projects.complete` e `projects.cancel` ficam inicialmente apenas com Administrador Geral ate decisao funcional explicita para outros perfis.

---

## 5. Status estruturais

Status sao centralizados na tabela `statuses` e identificados por `entity_type + slug`.

Entidades com status:

```text
clients
projects
tasks
subtasks
```

Status oficiais:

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

Status iniciais automaticos:

```text
Cliente   -> CLIENT / ATIVO
Projeto   -> PROJECT / ATIVO
Tarefa    -> TASK / ABERTA
Subtarefa -> SUBTASK / PENDENTE
```

---

## 6. Clientes

Um cliente pode possuir varios projetos. O cadastro aceita CPF ou CNPJ por `document_type` e `document_number`, telefone, CEP, rua, cidade, UF, complemento, e-mail obrigatorio, ramo de atividade, resumo inicial, data de cadastro e status.

Documento fiscal e obrigatorio, numerico, validado por digitos verificadores e unico por tipo e numero. E-mail e obrigatorio, com formato valido, sem unicidade obrigatoria.

---

O cadastro e a edição consultam o ViaCEP após o preenchimento dos oito dígitos do CEP. Rua, cidade e UF podem ser preenchidas manualmente.

## 7. Projetos e iteracoes

Um cliente pode possuir varios projetos. Um projeto pertence obrigatoriamente a um cliente. Novos projetos e alteracoes de vinculo so podem usar Cliente `CLIENT / ATIVO`. Cliente `CLIENT / INATIVO` permanece associado a projetos historicos existentes, mas nao pode receber novo projeto nem ser selecionado como novo vinculo.

O Projeto e a entidade operacional que percorre diretamente as etapas do processo. Cada projeto possui:

```text
current_process_stage_id
iteration_number
```

`iteration_number` representa quantas vezes o projeto iniciou uma passagem pelo processo.

Regras:

- inicia em `1` na criacao;
- e controlado pelo backend;
- nao e informado nem editado pelo frontend;
- so incrementa pela operacao formal de nova iteracao;
- deve ser maior ou igual a `1`.

Ao criar um projeto, o backend atribui automaticamente a primeira etapa ativa por `sort_order, id`. Se nenhuma etapa ativa existir, a criacao e bloqueada com mensagem funcional clara.

---

## 8. Etapas do processo

As etapas do processo sao configuraveis em `process_stages`.

Etapas iniciais:

```text
Planejamento
Diagnostico
Design
Implementacao
Implantacao
Evolucao
Manutencao
```

Campos conceituais:

- nome;
- descricao;
- `sort_order`;
- `is_active`;
- `require_completed_tasks`;
- datas de criacao e atualizacao.

Nao permitir inativar etapa quando existir Projeto `PROJECT / ATIVO` com `current_process_stage_id` apontando para ela.

---

## 9. Ordenacao

`process_stages.sort_order` e `task_workflow_stages.sort_order` nao possuem unicidade obrigatoria no banco. A reordenacao e transacional pela camada Service. Exibicoes ordenam por `sort_order, id`.

---

## 10. Kanban do processo

O Kanban do processo exibe Projetos como cards, agrupados por etapa ativa.

Exemplo:

```text
PLANEJAMENTO        DIAGNOSTICO       IMPLEMENTACAO
Empresa ABC         Empresa XYZ       Empresa DEF
Projeto ERP         Portal            App Mobile
Iteracao 2          Iteracao 1        Iteracao 1
```

A movimentacao por drag-and-drop reutiliza o `ProjectService` responsavel pela movimentacao direta do projeto.

---

## 11. Movimentacao do projeto

O projeto pode ser movimentado livremente entre etapas ativas, incluindo saltos e retornos. A movimentacao nao precisa seguir `sort_order`.

Rota conceitual real:

```http
POST /api/v1/projects/{project}/move
```

Payload:

```json
{
  "to_process_stage_id": 4,
  "justification": null
}
```

Regras:

- requer `projects.move`;
- destino deve existir e estar ativo;
- destino deve ser diferente da etapa atual;
- atualizacao da etapa e registro historico ocorrem em transacao;
- registrar auditoria `MOVE`.

---

## 12. Nova iteracao

A operacao `Iniciar nova iteracao`:

1. incrementa `projects.iteration_number`;
2. localiza a primeira etapa ativa;
3. atualiza `projects.current_process_stage_id`;
4. registra movimentacao em `project_stage_movements` com o novo numero de iteracao;
5. preserva integralmente historicos anteriores;
6. muda o status para `PROJECT / ATIVO` quando o projeto estava `PROJECT / CONCLUIDO`.

Projetos cancelados, inativos ou removidos logicamente nao iniciam nova iteracao no MVP.

---

## 13. Historico de movimentacao do Projeto

O historico estruturado fica em `project_stage_movements` com:

```text
project_id
iteration_number
from_process_stage_id
to_process_stage_id
moved_by_user_id
pending_tasks_count
pending_tasks_justification
moved_at
```

Toda movimentacao registra o `iteration_number` vigente. Ao iniciar nova iteracao, registrar a transicao da etapa anterior para a primeira etapa ativa usando o novo `iteration_number`.

Projetos existentes migrados para o novo modelo recebem etapa atual e `iteration_number = 1`, mas nao recebem historico falso de movimentacoes antigas.

---

## 14. Conclusao e cancelamento do Projeto

Conclusao usa `projects.complete` e define `PROJECT / CONCLUIDO`, com auditoria `COMPLETE`.

Cancelamento usa `projects.cancel` e define `PROJECT / CANCELADO`, com auditoria `CANCEL`.

Cancelamento e estado funcional. Exclusao e soft delete por `deleted_at`.

---

## 15. Tarefas

Tarefas usam:

```text
project_id
process_stage_id
iteration_number
```

Uma nova tarefa so pode ser criada para:

```text
tasks.project_id = projeto atual
tasks.process_stage_id = projects.current_process_stage_id
tasks.iteration_number = projects.iteration_number
```

Nao permitir criacao retroativa de tarefa em etapa anterior da mesma iteracao. Tarefas antigas podem permanecer abertas conforme RN22.

---

## 16. Fluxo das tarefas

Tarefas terao fluxo proprio por `task_workflow_stages`, independente das etapas macro do projeto. `tasks.status_id` sera consequencia da raia atual e nao editavel manualmente.

Raias iniciais do MVP:

```text
Aberta
Desenvolvimento
Teste
Concluida
```

Deve existir uma unica raia ativa inicial. Raias finais podem ser multiplas e exigem `final_status_id` apontando para status terminal de `TASK`, inicialmente `CONCLUIDA` ou `CANCELADA`.

Uma raia inicial nao pode ser tambem final, e nao pode ser inativada enquanto permanecer inicial.

---

## 17. Responsaveis, subtarefas e anexos

Tarefas e subtarefas podem possuir responsavel principal opcional e colaboradores. O responsavel principal nao pode ser colaborador da mesma tarefa/subtarefa.

Anexos de tarefas usam Laravel Filesystem, limite inicial de 10 MB por arquivo, metadados persistidos e exclusao logica.

---

## 18. Exclusao logica

Clientes, Projetos, Tarefas, Subtarefas e Anexos usam `deleted_at` quando houver necessidade de preservacao historica. Para o MVP atual, Cliente e Projeto ja usam soft delete.

`status_id` representa estado funcional; `deleted_at` representa remocao logica.

---

## 19. Historico e auditoria

Operacoes auditadas:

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
MOVE
START_ITERATION
COMPLETE
CANCEL
```

Tarefas seguem a modelagem atual definida para workflow, atribuicoes, conclusao, cancelamento e reabertura. Subtarefas usam audit_logs para criacao, edicao, exclusao, conclusao, cancelamento, reabertura e atribuicoes.

Historicos de etapas referenciam IDs. Nao utilizar snapshots de nome ou ordem no MVP.

---

## 20. Regras de negocio iniciais

## RN01 - Cliente

Um cliente podera possuir varios projetos.

## RN02 - Projeto

Um projeto pertence obrigatoriamente a um cliente.

## RN03 - Iteracao atual

Um projeto possui `iteration_number` atual e pode iniciar novas iteracoes preservando historico.

## RN04 - Etapa atual do projeto

Um projeto operacional deve possuir etapa atual definida pelo backend.

## RN05 - Etapas configuraveis

As etapas do processo ficam em banco e sao administraveis pelo sistema.

## RN06 - Inativacao de etapas

Etapa com Projeto `PROJECT / ATIVO` atualmente posicionado nela nao pode ser inativada.

## RN07 - Movimentacao do projeto

Toda mudanca de etapa do projeto gera historico em `project_stage_movements` e auditoria `MOVE`.

## RN08 - Nova iteracao

Nova iteracao incrementa o contador, retorna para a primeira etapa ativa, registra historico e preserva iteracoes anteriores.

## RN09 - Tarefas

Toda tarefa pertence a um projeto, a uma etapa de origem e a uma iteracao.

## RN10 - Criacao de tarefas

Nova tarefa somente podera ser criada na etapa atual e iteracao atual do projeto.

## RN11 - Fluxo das tarefas

Toda tarefa possui raia atual dentro do fluxo configuravel de tarefas.

## RN12 - Raias das tarefas

Raias das tarefas serao configuraveis pelo sistema.

## RN13 - Movimentacao da tarefa

Toda movimentacao entre raias gera auditoria.

## RN14 - Responsaveis e colaboradores

Tarefas e subtarefas podem possuir responsavel principal opcional e colaboradores.

## RN15 - Perfis

A atribuicao de responsavel ou colaborador pode ser feita para qualquer usuario ativo, independentemente do perfil.

## RN16 - Subtarefas

Uma subtarefa pertence obrigatoriamente a uma tarefa principal.

## RN17 - Identificador

Toda tarefa devera possuir identificador unico e imutavel.

## RN18 - Data de abertura

A data de abertura da tarefa sera definida automaticamente na criacao.

## RN19 - Anexos

Uma tarefa podera possuir varios anexos.

## RN20 - Projeto concluido

Projeto concluido permanece disponivel para consulta e historico.

## RN21 - Nova passagem pelo processo

Um projeto concluido pode iniciar nova iteracao e voltar para `PROJECT / ATIVO`.

## RN22 - Avanco de etapa com tarefas pendentes

Cada etapa pode definir `require_completed_tasks`.

Pendencia funcional futura considera:

```text
tasks.project_id = projeto atual
tasks.process_stage_id = etapa de origem
tasks.iteration_number = projects.iteration_number
task_workflow_stages.is_final = false
```

Quando `require_completed_tasks = true`, bloquear saida da etapa enquanto houver pendencias.

Quando `require_completed_tasks = false` e houver pendencias, permitir movimentacao somente mediante alerta, confirmacao, justificativa obrigatoria e registro historico.

A movimentacao do projeto nao move automaticamente tarefas pendentes para a nova etapa.

---

## 21. Organizacao inicial dos modulos

Modulo 01 - Autenticacao e Usuarios.

Modulo 02 - Clientes.

Modulo 03 - Projetos:

- cadastro;
- associacao com clientes;
- informacoes;
- status;
- etapa atual;
- iteracao atual;
- movimentacao;
- nova iteracao;
- conclusao;
- cancelamento;
- historico por iteracao;
- exclusao logica.

Modulo 04 - Configuracao do Processo:

- cadastro de etapas;
- edicao;
- reordenacao;
- ativacao/inativacao;
- obrigatoriedade futura de tarefas concluidas.

Modulo 05 - Registro historico da substituicao arquitetural: Projeto + Iteracao substitui a entidade intermediaria removida.

Modulo 05 - Kanban do Processo:

- cards de Projeto;
- colunas por etapas;
- movimentacao reutilizando ProjectService.

Modulo 06 - Configuracao do Fluxo das Tarefas:

- cadastro de raias;
- edicao;
- reordenacao;
- ativacao/inativacao;
- raia inicial;
- raias finais.

Modulo 07 - Tarefas:

- cadastro;
- edicao;
- movimentacao no fluxo;
- responsavel;
- colaboradores;
- Kanban contextual ao Projeto;
- RN22 real.

Modulo 08 - Subtarefas:

- decomposicao simples de Tarefas;
- status centralizados;
- responsavel e colaboradores;
- conclusao, cancelamento e reabertura;
- auditoria geral;
- integracao ao detalhe da Tarefa.

Modulo 09 - Anexos:

- anexos privados de Tarefas;
- upload com limite de 10 MB e allowlist de tipos;
- download autenticado;
- exclusao logica preservando arquivo fisico;
- auditoria de upload e exclusao.

Módulo 10 - [Dashboard](modules/10-dashboard-visao-gerencial.md) com indicadores, gráficos de projetos e tarefas e lista de projetos em andamento.

[Administração de permissões](modules/11-administracao-permissoes.md) com edição por perfil e auditoria.

---

## 22. Evolucoes futuras fora do MVP

Ficam fora desta refatoracao:

- administracao de status por usuarios;
- multiplos perfis por usuario;
- clientes estrangeiros;
- antivirus para anexos;
- snapshots historicos de nome/ordem das etapas.



