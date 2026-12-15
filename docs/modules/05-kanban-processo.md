# Modulo 05 - Kanban do Processo

Fonte funcional e tecnica analisada:

- `docs/01-especificacao-mvp.md`
- `docs/02-modelo-dados.md`
- `docs/03-decisoes-arquiteturais-regras-complementares.md`
- `docs/modules/03-projetos.md`
- `docs/modules/04-configuracao-processo.md`
- implementacao atual do backend, frontend, migrations, seeders, permissoes, rotas e testes

## Objetivo

Representar visualmente os Projetos distribuidos entre as etapas configuradas do processo.

O Kanban e uma visualizacao operacional. Nao existe entidade, tabela, card ou coluna propria para Kanban.

## Arquitetura

A fonte de verdade permanece:

```text
process_stages
projects.current_process_stage_id
project_stage_movements
```

Cada coluna corresponde a uma etapa ativa de `process_stages`, ordenada por `sort_order, id`.

Cada card corresponde a um Projeto real, identificado por `projects.id` e posicionado exclusivamente por `projects.current_process_stage_id`.

## API

Endpoint especifico de leitura criado para evitar adaptar a listagem paginada tradicional:

```http
GET /api/v1/projects/kanban
```

Permissao exigida:

```text
projects.view + kanban.view
```

Resposta resumida para visualizacao:

```json
{
  "data": {
    "stages": [
      {
        "id": 1,
        "name": "Planejamento",
        "sort_order": 1,
        "is_active": true,
        "projects": [
          {
            "id": 10,
            "name": "Sistema ERP",
            "iteration_number": 1,
            "status": { "slug": "ATIVO", "name": "Ativo" },
            "client": { "id": 4, "company_name": "Empresa ABC" }
          }
        ]
      }
    ]
  }
}
```

O endpoint retorna somente dados necessarios ao quadro, sem descricao extensa, auditoria ou historico por card.

## Filtros

Filtros suportados:

- `search`: nome do projeto, nome do cliente ou documento do cliente;
- `client_id`: cliente especifico;
- `status`: `ATIVO`, `INATIVO`, `CONCLUIDO`, `CANCELADO` ou `ALL`.

Decisao do MVP: por padrao, o Kanban abre com `PROJECT / ATIVO`, por ser uma visao operacional. Os demais status podem ser selecionados pelo filtro.

## Etapas Inativas

O quadro operacional carrega somente etapas ativas (`is_active = true`).

Etapas inativas nao aparecem como destino de drop. A validacao definitiva continua em `ProjectService::moveStage()`, que rejeita destino inexistente ou inativo.

## Drag-And-Drop

O frontend usa drag-and-drop nativo do navegador, sem dependencia adicional.

Fluxo:

```text
arrastar card -> soltar em coluna -> POST /api/v1/projects/{project}/move -> atualizar card com resposta do backend
```

A operacao de movimentacao reutilizada e:

```http
POST /api/v1/projects/{project}/move
```

Permissao exigida para mover:

```text
projects.move
```

Usuários com `projects.view` e `kanban.view` acessam o quadro. A movimentação exige também `projects.move`. O Desenvolvedor recebe as permissões de visualização na matriz inicial. Os perfis sem `clients.view` continuam podendo abrir o quadro e a lista de projetos conforme suas permissões, com o filtro de Cliente oculto.

## Rollback E Erros

O frontend usa atualizacao otimista com snapshot do estado anterior.

Em erro:

- o card volta para a coluna original;
- a mensagem retornada pela API e exibida;
- em `404` ou `409`, o quadro e recarregado para refletir a fonte de verdade.

Codigos tratados conforme resposta da API existente: `401`, `403`, `404`, `409` e `422`.

## RN22

A RN22 permanece no backend. O Kanban nao calcula tarefas pendentes nem cria tarefas temporarias.

Se a API exigir justificativa, o frontend abre modal, exige preenchimento e reenvia a mesma operacao com `justification`.

Com o Modulo 07, a RN22 possui validacao real de tarefas pendentes no `ProjectService`. A pendencia considera tarefas nao removidas da iteracao atual e etapa atual do Projeto cuja raia atual em `task_workflow_stages` nao seja final.

Se a etapa exige conclusao, a API bloqueia a movimentacao. Se nao exige, mas houver pendencias, a API exige justificativa e grava a quantidade/justificativa em `project_stage_movements`.

## Frontend

Rota criada:

```text
/projects/kanban
```

Menu:

```text
Operacao -> Kanban
```

A tela exibe:

- busca textual com debounce;
- filtro de cliente reutilizando listagem de Clientes;
- filtro de status por `status.slug`;
- colunas dinamicas com contador;
- empty state por coluna;
- empty state geral;
- mensagem quando nao ha etapas ativas;
- card clicavel para `/projects/{id}`;
- drag desabilitado para usuarios sem `projects.move` ou projetos fora de `ATIVO`.

## Testes

Backend:

- autenticação e permissões `projects.view` e `kanban.view` no endpoint do Kanban;
- etapas ativas ordenadas;
- projetos nas etapas corretas;
- cliente, status e iteracao na resposta;
- filtros por cliente, status e busca;
- soft deleted fora do quadro.

Frontend:

- carregamento de colunas, cards, contadores e empty states;
- modo somente leitura sem `projects.move`;
- movimentacao bem-sucedida usando `/projects/{id}/move`;
- rollback em erro;
- modal e reenvio com justificativa.

## Limitacoes Atuais

- Nao ha swimlanes.
- Nao ha criacao de Projeto diretamente em uma coluna.
- O card do Projeto nao exibe progresso detalhado de tarefas; a gestao de tarefas fica no detalhe do Projeto.
- O endpoint do Kanban nao pagina por coluna no MVP.
- A alternativa acessivel de movimentacao continua preservada no detalhe do Projeto.


