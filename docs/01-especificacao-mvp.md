# Atelie Tech - Especificacao Funcional do MVP

## 1. Visao do produto

O Atelie Tech sera uma plataforma para gerenciamento do ciclo de atendimento e desenvolvimento dos projetos realizados pelo Atelie.

O sistema devera centralizar informacoes sobre:

- usuarios, perfis e permissoes;
- clientes;
- projetos;
- ciclos de atendimento/desenvolvimento;
- etapas configuraveis do processo;
- tarefas e subtarefas;
- fluxo configuravel das tarefas;
- responsaveis principais e colaboradores;
- documentos e anexos;
- historico e auditoria.

O objetivo e permitir que todo o processo, desde o planejamento ate manutencao e evolucao do software, seja acompanhado dentro da plataforma.

---

## 2. Arquitetura da aplicacao

## 2.1 Backend

O backend sera desenvolvido em PHP com Laravel.

A arquitetura obrigatoria sera:

```text
Controller -> Service -> Repository -> Model
```

Controllers:

- recebem requisicoes HTTP;
- realizam validacoes relacionadas a requisicao;
- encaminham operacoes para Services;
- retornam respostas da API.

Controllers nao devem conter regras de negocio.

Services:

- concentram regras de negocio;
- executam validacoes funcionais;
- controlam transacoes;
- criam ciclos;
- movimentam ciclos;
- concluem ou cancelam ciclos;
- criam e gerenciam tarefas e subtarefas;
- movimentam tarefas entre raias;
- gerenciam responsaveis principais e colaboradores;
- validam permissoes;
- registram historico quando aplicavel.

Repositories:

- abstraem acesso e persistencia de dados;
- concentram consultas ao banco e aos Models.

Models:

- representam entidades via Eloquent ORM;
- definem relacionamentos;
- definem casts;
- configuram persistencia.

## 2.2 API

O backend devera disponibilizar uma API REST para comunicacao com o frontend.

As rotas deverao seguir padroes REST sempre que aplicavel.

Exemplos:

```text
/api/clientes
/api/clientes/{id}
/api/projetos
/api/projetos/{id}
/api/tarefas
/api/tarefas/{task_code}
```

## 2.3 Autenticacao

A autenticacao sera realizada com Laravel Sanctum.

Somente usuarios autenticados poderao acessar recursos internos.

Usuarios criados pelo fluxo administrativo recebem por e-mail um link unico de primeiro acesso com token/hash gerado pelo backend. A senha inicial gerada internamente deve ser gravada apenas como hash e nao deve ser retornada por API, registrada em log ou persistida em texto claro.

O primeiro acesso deve ocorrer pelo link enviado por e-mail. Nesse fluxo, o usuario define a propria senha, o token e invalidado apos o uso e o sistema libera o acesso sem manter `must_change_password = true`. Enquanto houver obrigatoriedade de troca de senha por fluxo legado ou administrativo, o usuario autenticado podera acessar apenas perfil autenticado, troca de senha e logout.

---

## 3. Banco de dados

O banco de dados sera PostgreSQL.

Toda criacao ou alteracao de estrutura devera ser feita por Laravel Migrations.

Nao deverao ser criadas ou alteradas tabelas manualmente no banco.

As migrations deverao permitir reconstruir integralmente a estrutura em qualquer ambiente.

---

## 4. Usuarios, perfis e permissoes

## 4.1 Perfis oficiais

Os perfis oficiais do MVP sao:

```text
Administrador Geral
Gerente
Product Owner
Scrum Master
Desenvolvedor
```

Cada usuario possuira apenas um perfil:

```text
users.role_id
```

No cadastro de usuario, o operador informa apenas nome, e-mail e perfil. O sistema gera uma senha inicial interna segura, grava apenas o hash, cria um token unico de primeiro acesso e envia por e-mail um link para o usuario definir a propria senha. A resposta da API nao retorna senha nem token.

Relacionamento:

```text
roles 1:N users
```

## 4.2 Autorizacao

A autorizacao devera seguir:

```text
User -> Role -> Permissions
```

Nao deverao existir regras dependentes diretamente do nome do perfil.

Nao usar verificacoes como:

```php
if ($user->role->name === 'Scrum Master')
```

O perfil Administrador Geral tambem devera possuir permissoes por `role_permissions`, sem tratamento especial por nome.

## 4.3 Permissoes oficiais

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

## 4.4 Escopo das permissoes de atribuicao

`tasks.assign` autoriza, para tarefas:

```text
ASSIGN_RESPONSIBLE
REMOVE_RESPONSIBLE
ADD_COLLABORATOR
REMOVE_COLLABORATOR
```

`subtasks.assign` autoriza, para subtarefas:

```text
ASSIGN_RESPONSIBLE
REMOVE_RESPONSIBLE
ADD_COLLABORATOR
REMOVE_COLLABORATOR
```

Nao havera granularidade adicional dessas permissoes no MVP.

## 4.5 Matriz inicial de perfis

Administrador Geral:

- possui todas as permissoes cadastradas no sistema.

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
cycles.view
cycles.move
```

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

---

## 5. Status estruturais

## 5.1 Estrategia centralizada

Status serao centralizados na tabela:

```text
statuses
```

As entidades que possuem status deverao referenciar `statuses` por:

```text
status_id
```

Entidades:

```text
clients
projects
cycles
tasks
subtasks
```

Status sao dados estruturais:

- criados por seed/migration;
- identificados por `entity_type + slug`;
- nao administraveis pelo usuario no MVP;
- sem CRUD no MVP;
- administracao de status fica como evolucao futura.

Regras de negocio nao devem depender de IDs numericos fixos de status.

## 5.2 Status oficiais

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

## 5.3 Status iniciais automaticos

Na criacao normal, o usuario nao devera selecionar manualmente o status inicial.

Status iniciais:

```text
Cliente   -> CLIENT / ATIVO
Projeto   -> PROJECT / ATIVO
Ciclo     -> CYCLE / EM_ANDAMENTO
Tarefa    -> TASK / ABERTA
Subtarefa -> SUBTASK / PENDENTE
```

---

## 6. Clientes

O sistema devera permitir cadastrar e gerenciar clientes atendidos pelo Atelie Tech.

Cada cliente devera possuir inicialmente:

- nome;
- documento fiscal;
- telefone;
- endereco;
- e-mail;
- ramo de atividade;
- resumo inicial do projeto ou necessidade apresentada;
- data de cadastro;
- status.

## 6.1 Documento fiscal

O cadastro devera aceitar CPF ou CNPJ.

Campos conceituais:

```text
document_type
document_number
```

Valores de `document_type`:

```text
CPF
CNPJ
```

Regras:

```text
CPF  -> 11 digitos
CNPJ -> 14 digitos
```

O documento fiscal e obrigatorio, deve conter apenas numeros e deve ser unico por tipo e numero.

O sistema devera validar os digitos verificadores de CPF/CNPJ.

Para o MVP nao havera tratamento especifico para clientes estrangeiros.

## 6.2 E-mail

O e-mail do cliente e obrigatorio.

Devera ter formato valido.

Nao precisa ser unico.

---

## 7. Projetos e ciclos

Manter a relacao:

```text
Cliente
  -> Projeto
      -> Ciclos
```

Um cliente podera possuir varios projetos.

Um projeto devera pertencer obrigatoriamente a um cliente.

Um projeto podera possuir varios ciclos.

Um ciclo representa uma passagem pelo processo de trabalho do Atelie Tech.

Os ciclos anteriores deverao permanecer armazenados e disponiveis para consulta.

## 7.1 Numeracao dos ciclos

O ciclo devera possuir:

```text
cycle_number
```

Regras:

- sequencial dentro do projeto;
- inicia em 1;
- gerado automaticamente;
- nao editavel;
- unico por projeto.

Exemplo:

```text
Projeto ERP
├── Ciclo 1
├── Ciclo 2
└── Ciclo 3
```

---

## 8. Etapas do processo

As etapas do processo de atendimento/desenvolvimento nao deverao ser fixadas diretamente no codigo.

Elas deverao ser armazenadas no banco de dados e administradas pelo sistema.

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

Devera ser possivel:

- criar;
- editar;
- reordenar;
- ativar;
- inativar;
- definir se tarefas concluidas sao obrigatorias para movimentar o ciclo.

Campos conceituais minimos:

- identificador;
- nome;
- descricao;
- ordem;
- ativo/inativo;
- `require_completed_tasks`;
- data de criacao;
- data de atualizacao.

## 8.1 Inativacao

Nao permitir inativar uma etapa quando existir ciclo:

```text
CYCLE / EM_ANDAMENTO
```

posicionado atualmente nela.

O usuario devera primeiro movimentar os ciclos para outras etapas validas.

Etapas historicas ja utilizadas permanecem preservadas.

---

## 9. Ordenacao

Os campos:

```text
process_stages.sort_order
task_workflow_stages.sort_order
```

nao terao unicidade obrigatoria no banco.

A reordenacao sera tratada transacionalmente pela camada Service.

A exibicao devera ordenar por:

```text
sort_order, id
```

---

## 10. Kanban do processo

O frontend devera disponibilizar uma visualizacao Kanban para acompanhamento dos ciclos.

Cada coluna sera criada dinamicamente a partir das etapas ativas e de sua ordem.

O card representa o projeto/ciclo do cliente.

O usuario podera movimentar o card livremente entre etapas disponiveis, incluindo pulos e retornos, desde que:

- possua permissao;
- as regras da etapa de origem sejam respeitadas;
- a movimentacao gere historico.

A movimentacao nao precisa seguir apenas a proxima etapa por ordem.

---

## 11. Tarefas

Dentro de cada etapa de um ciclo sera possivel criar tarefas.

Uma tarefa devera possuir:

- identificador unico e imutavel;
- titulo;
- descricao;
- data de abertura;
- previsao de entrega;
- data de inicio;
- data de conclusao;
- ciclo;
- etapa do processo em que foi criada;
- raia atual do fluxo da tarefa;
- status;
- responsavel principal opcional;
- colaboradores;
- anexos.

A data de abertura sera preenchida automaticamente.

## 11.1 Criacao de tarefas

Uma nova tarefa so podera ser criada na etapa atual do ciclo.

Na criacao:

```text
tasks.process_stage_id = cycles.current_process_stage_id
```

Nao sera permitida criacao retroativa de nova tarefa em etapa anterior.

Tarefas ja existentes poderao continuar abertas em etapas anteriores apos a movimentacao do ciclo.

## 11.2 Identificador da tarefa

Cada tarefa devera possuir um identificador unico e imutavel.

Formato:

```text
TASK-000001
```

A tarefa devera possuir URL propria.

Exemplo:

```text
/tarefas/TASK-000123
```

A tela de detalhes devera possuir opcao de copiar link da tarefa.

---

## 12. Fluxo das tarefas

As tarefas terao fluxo proprio, independente das etapas do processo do projeto.

O fluxo sera configuravel por raias.

Raias iniciais possiveis:

```text
Aberta
Desenvolvimento
Teste
Concluida
Cancelada
```

Esses nomes sao configuracao inicial, nao valores fixos em codigo.

Cada raia devera possuir:

```text
is_initial
is_final
final_status_id
```

Regras:

- somente uma raia inicial ativa podera existir;
- uma ou mais raias finais poderao existir;
- `is_final = false` exige `final_status_id = null`;
- `is_final = true` exige `final_status_id` obrigatorio.

No MVP, resultados finais permitidos:

```text
TASK / CONCLUIDA
TASK / CANCELADA
```

## 12.1 Status automatico da tarefa

`tasks.status_id` nao e editado manualmente.

Criacao:

```text
TASK / ABERTA
```

Primeira saida da raia inicial:

```text
TASK / EM_ANDAMENTO
```

Nesse momento, preencher:

```text
started_at
```

somente se ainda estiver nulo.

Entrada em raia final de conclusao:

```text
TASK / CONCLUIDA
completed_at = data/hora
```

Entrada em raia final de cancelamento:

```text
TASK / CANCELADA
completed_at = data/hora
```

Reabertura ao sair de raia final para raia nao final:

```text
TASK / EM_ANDAMENTO
completed_at = null
```

`started_at` nao devera ser alterado na reabertura.

## 12.2 Kanban de tarefas

As tarefas deverao possuir visualizacao propria em Kanban.

As colunas serao carregadas dinamicamente a partir das raias ativas configuradas.

A movimentacao do card altera a raia atual da tarefa e deve gerar historico.

## 12.3 Inativacao de raias

Nao permitir inativar uma raia enquanto existirem tarefas nao finalizadas posicionadas nela.

Uma tarefa e nao finalizada quando sua raia atual possui:

```text
is_final = false
```

Antes da inativacao, as tarefas deverao ser movimentadas.

Raias antigas utilizadas historicamente deverao permanecer preservadas.

---

## 13. Responsaveis e colaboradores

## 13.1 Tarefas

Uma tarefa:

- pode nao possuir responsavel principal;
- pode possuir um responsavel principal;
- pode possuir zero ou mais colaboradores;
- pode existir apenas com colaboradores;
- pode existir com responsavel principal e colaboradores.

Representacao conceitual:

```text
Tarefa
├── responsavel principal opcional
└── colaboradores N:N
```

O responsavel principal nao pode ser simultaneamente colaborador da mesma tarefa.

Caso um colaborador passe a ser responsavel principal, ele devera ser removido da lista de colaboradores.

## 13.2 Subtarefas

Aplicar o mesmo conceito:

```text
Subtarefa
├── responsavel principal opcional
└── colaboradores N:N
```

O responsavel principal nao pode ser simultaneamente colaborador da mesma subtarefa.

## 13.3 Perfis dos usuarios atribuidos

O perfil do usuario associado a tarefa ou subtarefa nao limita a atribuicao.

Qualquer usuario ativo podera ser:

- responsavel principal;
- colaborador.

A autorizacao sera aplicada sobre o usuario que realiza a operacao.

---

## 14. Subtarefas

Uma tarefa podera possuir uma ou mais subtarefas.

A subtarefa devera pertencer obrigatoriamente a uma tarefa principal.

Subtarefas deverao possuir:

- identificador;
- titulo;
- descricao;
- status;
- responsavel principal opcional;
- colaboradores;
- data de criacao;
- data de conclusao.

Status inicial:

```text
SUBTASK / PENDENTE
```

---

## 15. Anexos

Tarefas deverao permitir upload de multiplos anexos.

Formatos iniciais suportados:

```text
PDF
JPG
JPEG
PNG
GIF
DOCX
XLSX
TXT
```

Regras:

- usar Laravel Filesystem;
- storage configuravel;
- maximo de 10 MB por arquivo;
- exclusao logica;
- metadados preservados;
- arquivos nao armazenados diretamente no PostgreSQL;
- sem antivirus no MVP;
- antivirus fica como requisito tecnico a avaliar antes de producao.

Metadados minimos:

- nome original;
- nome no armazenamento;
- extensao;
- tamanho;
- caminho ou identificador de armazenamento;
- usuario responsavel pelo upload;
- data do upload.

---

## 16. Exclusao logica

Cliente, Projeto e Ciclo deverao utilizar exclusao logica.

Manter conceitualmente:

```text
deleted_at
```

Status e `deleted_at` possuem finalidades diferentes.

`status_id` representa:

```text
estado funcional
```

`deleted_at` representa:

```text
remocao logica
```

Nao usar status como substituto do soft delete.

Nenhum registro operacional devera ser removido fisicamente pelo fluxo comum quando houver necessidade de preservacao historica.

---

## 17. Historico e auditoria

Operacoes importantes deverao gerar historico em `audit_logs` e, quando aplicavel, em historicos estruturados.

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

Eventos de atribuicao de tarefas sao autorizados por `tasks.assign`.

Eventos de atribuicao de subtarefas sao autorizados por `subtasks.assign`.

O historico devera registrar, quando aplicavel:

- usuario;
- operacao;
- entidade afetada;
- ID da entidade;
- estado anterior;
- estado posterior;
- justificativa;
- data e hora.

## 17.1 Historico das etapas

Nao utilizar snapshots de nome ou ordem das etapas no MVP.

Historicos deverao referenciar IDs.

Se uma etapa for renomeada, os historicos passam a exibir o nome atual daquele mesmo ID.

---

## 18. Regras de negocio iniciais

## RN01 - Cliente

Um cliente podera possuir varios projetos.

## RN02 - Projeto

Um projeto devera obrigatoriamente pertencer a um cliente.

## RN03 - Ciclos

Um projeto podera possuir varios ciclos.

## RN04 - Historico de ciclos

A criacao de novo ciclo nao pode alterar ou excluir ciclos anteriormente concluidos.

## RN05 - Etapas do processo

As etapas do processo devem ser cadastradas no banco e configuraveis pelo sistema.

## RN06 - Inativacao de etapas

Etapas ja utilizadas nao devem ser fisicamente excluidas.

Etapas com ciclo `CYCLE / EM_ANDAMENTO` posicionado nelas nao podem ser inativadas.

## RN07 - Etapa atual

Cada ciclo em andamento devera possuir uma etapa atual ativa.

## RN08 - Movimentacao do ciclo

Toda mudanca de etapa do ciclo devera gerar historico.

## RN09 - Tarefas

Toda tarefa devera pertencer a uma etapa de um determinado ciclo.

Nova tarefa somente pode ser criada na etapa atual do ciclo.

## RN10 - Fluxo das tarefas

Toda tarefa devera possuir uma raia atual dentro do fluxo de tarefas.

## RN11 - Raia inicial

Ao criar uma tarefa, ela devera ser automaticamente associada a raia configurada como inicial.

## RN12 - Raias das tarefas

As raias das tarefas deverao ser configuraveis pelo sistema.

## RN13 - Movimentacao da tarefa

Toda movimentacao entre raias devera gerar historico.

## RN14 - Responsaveis e colaboradores

Tarefas e subtarefas podem possuir responsavel principal opcional e colaboradores.

## RN15 - Perfis

A atribuicao de responsavel principal ou colaborador podera ser feita para qualquer usuario ativo, independentemente do perfil.

## RN16 - Subtarefas

Uma subtarefa devera obrigatoriamente estar associada a uma tarefa principal.

## RN17 - Identificador

Toda tarefa devera possuir identificador unico e imutavel.

## RN18 - Data de abertura

A data de abertura da tarefa devera ser definida automaticamente na criacao.

## RN19 - Anexos

Uma tarefa podera possuir varios anexos.

## RN20 - Ciclo concluido

Apos a conclusao de um ciclo, seus dados deverao permanecer disponiveis para consulta e historico.

## RN21 - Novo ciclo

Um novo ciclo podera ser iniciado para um projeto que ja possua ciclos concluidos.

## RN22 - Avanco de etapa com tarefas pendentes

Cada etapa do processo pode definir se a conclusao das tarefas associadas a ela e obrigatoria para movimentar o ciclo.

Configuracao:

```text
require_completed_tasks
```

A identificacao funcional de tarefa pendente considera:

```text
task_workflow_stages.is_final = false
```

Para a etapa de origem:

```text
tasks.cycle_id = ciclo
tasks.process_stage_id = etapa avaliada
task_workflow_stages.is_final = false
```

Quando `require_completed_tasks = true`, bloquear movimentacao do ciclo enquanto houver pendencias.

Quando `require_completed_tasks = false`, permitir movimentacao mediante:

- alerta;
- confirmacao;
- justificativa obrigatoria;
- registro historico.

As tarefas pendentes permanecem vinculadas a etapa em que foram originalmente criadas.

A movimentacao do ciclo nao move automaticamente tarefas pendentes para a nova etapa.

---

## 19. Organizacao inicial dos modulos

Modulo 01 - Autenticacao e Usuarios:

- login;
- logout;
- Laravel Sanctum;
- usuarios;
- perfis;
- permissoes;
- autorizacao.

Modulo 02 - Clientes:

- cadastro;
- edicao;
- consulta;
- listagem;
- documento fiscal;
- status;
- exclusao logica.

Modulo 03 - Projetos:

- criacao;
- associacao com clientes;
- informacoes;
- status;
- exclusao logica.

Modulo 04 - Configuracao do Processo:

- cadastro de etapas;
- edicao;
- reordenacao;
- ativacao;
- inativacao;
- configuracao de obrigatoriedade de conclusao de tarefas.

Modulo 05 - Ciclos:

- criacao;
- numeracao automatica;
- etapa atual;
- movimentacao;
- validacao de tarefas pendentes;
- justificativa para avanco com pendencias;
- conclusao;
- cancelamento;
- abertura de novo ciclo;
- historico;
- exclusao logica.

Modulo 06 - Kanban do Processo:

- geracao dinamica de colunas;
- cards dos projetos/ciclos;
- movimentacao livre;
- validacao das regras da etapa;
- alertas;
- historico.

Modulo 07 - Configuracao do Fluxo de Tarefas:

- cadastro das raias;
- edicao;
- reordenacao;
- raia inicial;
- raias finais;
- `final_status_id`;
- ativacao;
- inativacao.

Modulo 08 - Tarefas:

- criacao;
- edicao;
- visualizacao;
- datas;
- status automatico;
- responsavel principal;
- colaboradores;
- identificacao unica;
- URL;
- compartilhamento.

Modulo 09 - Kanban de Tarefas:

- geracao dinamica das raias;
- cards;
- movimentacao;
- persistencia;
- historico.

Modulo 10 - Subtarefas:

- criacao;
- edicao;
- conclusao;
- cancelamento;
- reabertura;
- responsavel principal;
- colaboradores;
- associacao com tarefa principal.

Modulo 11 - Anexos:

- upload;
- download;
- exclusao logica;
- multiplos arquivos;
- metadados;
- Laravel Filesystem.

Modulo 12 - Historico e Auditoria:

- historico de ciclos;
- historico de movimentacoes;
- historico de tarefas;
- historico de subtarefas;
- historico de atribuicoes;
- movimentacoes realizadas com tarefas pendentes;
- justificativas;
- auditoria das principais operacoes.

---

## 20. Evolucoes futuras fora do MVP

Ficam fora do escopo do MVP:

- administracao de status por usuarios;
- criacao, edicao, inativacao ou exclusao de status pela interface;
- granularidade maior que `tasks.assign` e `subtasks.assign`;
- multiplos perfis por usuario;
- clientes estrangeiros ou documentos diferentes de CPF/CNPJ;
- antivirus para anexos;
- politica automatizada de limpeza fisica de anexos;
- snapshots historicos de nome/ordem das etapas.

---

## 21. Estrategia de desenvolvimento

O sistema nao devera ser desenvolvido integralmente em uma unica etapa.

Primeiro devem ser mantidos documentos globais contendo:

- arquitetura;
- padroes de desenvolvimento;
- modelo de dados;
- modulos;
- regras de negocio;
- escopo do MVP.

Depois, cada modulo devera seguir:

```text
Especificar -> Modelar -> Implementar -> Testar -> Validar -> Proximo modulo
```

A implementacao de cada modulo devera respeitar as decisoes arquiteturais e regras globais estabelecidas.

Nao existem pendencias funcionais bloqueantes conhecidas para iniciar o planejamento de implementacao do Modulo 01 apos a consolidacao documental.
