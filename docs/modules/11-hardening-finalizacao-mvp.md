# Módulo 11 — Hardening e finalização do MVP

O Módulo 11 consolida a segurança, a regressão integrada e os artefatos da release planejada v1.0.0. A [administração de permissões](11-administracao-permissoes.md) continua documentada em sua página funcional.

## Alterações

- Login e consumo de primeiro acesso passaram a ter limite de 10 requisições por minuto por IP em cada rota. Recuperação, redefinição e reenvio também usam contadores independentes. A regressão verifica o retorno 429 e que esgotar um limite não bloqueia outra rota.
- CORS passou a incluir `FRONTEND_URL` e preserva `PUBLIC_SITE_ORIGIN`. As origens localhost e 127.0.0.1 pré-cadastradas são adicionadas somente em ambiente local.
- Laravel foi atualizado de 13.26.1 para 13.45.0. Symfony, CommonMark e Flysystem receberam atualizações direcionadas. Vite foi atualizado para 6.4.6 e Vitest para 4.1.12. O salto de major do Vitest foi necessário para retirar alertas que ainda alcançam a série 3.
- O frontend passou a usar a versão planejada 1.0.0 e ganhou lockfile versionável. Vite e o plugin Vue ficam entre as dependências de desenvolvimento.
- O cenário integrado usa a API desde o login e cadastro de cliente até projeto, tarefa, subtarefa, anexo, RN22, movimento, dashboard e auditoria.

## Arquitetura e dados

A API Laravel continua com Sanctum, autorização por permissões, requests, resources, services e repositories. As regras de iteração, RN22, status e workflow continuam exercitadas pela regressão. O catálogo ativo confirmou o schema `atelie-tech` no PostgreSQL 16.15 e a sequência de código de tarefa. A instalação limpa aplicou 24 migrations e iniciou cinco perfis, 13 status e uma raia inicial ativa em um schema temporário, revertido ao fim.

A revisão de consultas cobriu o carregamento explícito de relações em Projetos e Tarefas, as agregações do Dashboard e os índices existentes dos principais vínculos. Medições sob carga e validação de concorrência simultânea no PostgreSQL permanecem pendentes.

## Evidências e homologação

O [relatório de QA](../qa/qa-final-modulos-01-a-11.md) registra baseline, regressão, alertas restantes e limites da validação. O [guia de implantação](../deploy/guia-implantacao.md) reúne configuração de ambiente, banco, SMTP, storage e rollback. O [checklist](../qa/checklist-homologacao-v1.0.0.md) concentra a validação humana e operacional.
