# Modulo 05 - Decisao historica: Projeto + Iteracao

> Documento histórico. O modelo atual de projetos e tarefas está descrito em [Projetos](03-projetos.md) e [Tarefas](07-tarefas.md).

## Status

O modulo funcional anteriormente planejado como entidade intermediaria de passagem pelo processo foi removido do MVP.

Esta documentacao nao descreve funcionalidade ativa. Ela registra apenas a decisao historica para evitar reintroducao acidental do modelo substituido.

## Arquitetura substituida

Modelo anterior:

```text
Cliente -> Projeto -> entidade intermediaria -> Etapa
```

Modelo vigente:

```text
Cliente -> Projeto -> iteration_number -> current_process_stage -> Tarefas
```

## Implementacao vigente

A responsabilidade passou para o Modulo 03 - Projetos:

- `projects.current_process_stage_id`
- `projects.iteration_number`
- `project_stage_movements`
- `ProjectService::moveStage()`
- `ProjectService::startNewIteration()`
- `ProjectService::complete()`
- `ProjectService::cancel()`

## Banco de dados

Como as tabelas antigas chegaram a ser aplicadas no banco local, a remocao ocorre por migration incremental:

```text
2026_08_29_000001_replace_cycles_with_project_iterations.php
```

Essa migration remove as estruturas antigas quando existem, limpa permissoes/status obsoletos e adiciona a arquitetura Projeto + Iteracao.

## Frontend

Nao ha menu, rota, listagem, cadastro ou detalhe independente para a entidade intermediaria removida.

O usuario opera diretamente em Projetos.

## Escopo futuro

O Kanban do Processo foi documentado em `docs/modules/05-kanban-processo.md`, usando Projetos como cards e reutilizando o `ProjectService` para movimentacao.
