# Módulo 10 — Dashboard / Visão Gerencial

O Dashboard oferece uma visão operacional dos clientes, projetos e tarefas a partir das tabelas existentes.

## Indicadores e contagem

Todas as consultas excluem registros com `deleted_at` preenchido no domínio contado. O status é identificado por `statuses.entity_type` e `statuses.slug`.

| Indicador | Regra |
| --- | --- |
| Clientes ativos | `CLIENT / ATIVO` |
| Projetos ativos | `PROJECT / ATIVO` |
| Projetos concluídos | `PROJECT / CONCLUIDO` |
| Tarefas abertas | `TASK / ABERTA` |
| Tarefas em andamento | `TASK / EM_ANDAMENTO` |
| Tarefas concluídas | `TASK / CONCLUIDA` |
| Projetos por Etapa do Processo | Projetos ativos agrupados pela etapa atual, em ordem de `sort_order, id` |
| Tarefas por Status | Todos os status cadastrados para `TASK`, incluindo `CANCELADA` |
| Projetos em andamento | Até 10 projetos ativos, do mais recente para o mais antigo, por `updated_at DESC, id DESC` |

Etapas ativas aparecem mesmo com zero projetos. A aplicação impede a inativação de etapas ocupadas por projetos ativos. Se houver dados legados nessa situação, a etapa inativa ocupada também aparece no gráfico. Um projeto sem etapa aparece na lista com a indicação “Sem etapa”.

Tarefas de iterações anteriores participam dos indicadores e da distribuição global. O gráfico usa o status da tarefa. Para movimentação de projetos, a RN22 continua aplicando seu próprio recorte por etapa e iteração.

## API e permissões

`GET /api/v1/dashboard` usa a proteção Sanctum e as regras vigentes de conta ativa e troca de senha. A página e a API exigem `dashboard.view`. Sem essa permissão, o menu oculta o Dashboard e a API retorna `403`. O login direciona o usuário para outro módulo autorizado quando disponível. Com acesso ao Dashboard, o endpoint retorna `data` com as seções autorizadas. Um perfil sem as permissões de conteúdo abaixo recebe `{"data":{}}`.

| Permissão | Conteúdo |
| --- | --- |
| `clients.view` | `clients.active` e o campo `client` dos projetos recentes quando também houver `projects.view` |
| `projects.view` | Contagens de projetos, distribuição por etapa e projetos recentes |
| `tasks.view` | Contagens de tarefas e distribuição por status |

```json
{
  "data": {
    "clients": { "active": 1 },
    "projects": {
      "active": 1,
      "completed": 0,
      "by_stage": [{ "id": 2, "name": "Design", "count": 1 }],
      "has_more": false,
      "recent": [{
        "id": 10,
        "name": "Portal Cliente",
        "iteration_number": 2,
        "updated_at": "2026-11-17T12:00:00.000000Z",
        "current_process_stage": { "id": 2, "name": "Design" },
        "client": { "id": 1, "name": "Empresa A" }
      }]
    },
    "tasks": {
      "open": 1,
      "in_progress": 0,
      "completed": 0,
      "by_status": [
        { "slug": "ABERTA", "name": "Aberta", "count": 1 },
        { "slug": "EM_ANDAMENTO", "name": "Em andamento", "count": 0 },
        { "slug": "CONCLUIDA", "name": "Concluída", "count": 0 },
        { "slug": "CANCELADA", "name": "Cancelada", "count": 0 }
      ]
    }
  }
}
```

A chave `client` é omitida sem `clients.view`. Para quem tem acesso, o valor é `null` se o cliente associado estiver indisponível. O campo `current_process_stage` pode ser `null`.

## Implementação

O Controller delega ao Service, que resolve permissões antes das consultas. O Repository usa agregações SQL via relações Eloquent, com carregamento em lote da etapa e do cliente dos projetos recentes. A consulta busca um 11º projeto apenas para determinar `has_more`. Com todas as permissões e projetos com relações, são até sete consultas de dados do Dashboard, além das consultas de autenticação e autorização.

A tela Vue faz uma chamada via Axios e usa estado local. Os cartões se adaptam à largura da tela. Projetos por etapa usam barras horizontais com contagens, inclusive zero. Tarefas por status usam um gráfico de rosca com o total no centro e uma legenda com cores e contagens. A tabela responsiva usa as rotas existentes de detalhe e listagem. O link “Ver todos os projetos” aparece quando há mais de dez projetos ativos. A tela preserva os atalhos autorizados e oferece estados de carregamento, ausência de dados e erro com nova tentativa.

O escopo do MVP é leitura do estado atual. Histórico analítico, filtros por período, SLA, produtividade, exportação e métricas de subtarefas ou anexos ficam fora do módulo. A API lê os dados operacionais diretamente, sem persistir métricas ou gerar auditoria de acesso.

## Testes

`DashboardTest` cobre autenticação, permissões parciais, contagens, soft delete, etapas ordenadas com zero, registros legados, tarefas de iterações anteriores e limite e ordem de projetos. `DashboardView.test.js` cobre carregamento, renderização, links, permissões, valores zero, estado vazio e erro com nova tentativa.
