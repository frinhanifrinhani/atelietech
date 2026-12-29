# Módulo 04 — Etapas do processo (descontinuado)

A configuração de etapas de projeto deixou de ser uma funcionalidade operacional. Projetos são acompanhados por status; atividades como diagnóstico, design e implantação são implícitas e podem ocorrer simultaneamente.

A interface e as rotas `/api/v1/process-stages` foram removidas. Tabelas e dados antigos são preservados para compatibilidade e histórico; o seeder padrão não cria etapas de projeto para instalações novas.

As raias configuráveis do Kanban de tarefas continuam disponíveis em [Fluxo das tarefas](06-configuracao-fluxo-tarefas.md). Elas representam o andamento das tarefas e não posicionam o projeto em uma etapa.
