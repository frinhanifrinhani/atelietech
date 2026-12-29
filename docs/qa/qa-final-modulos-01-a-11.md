# QA da v1.0.0 — Módulos 01 a 11

> Registro histórico de QA: as verificações de etapas e Kanban de projetos refletem o modelo anterior. Consulte os módulos atuais de [Projetos](../modules/03-projetos.md) e [Tarefas](../modules/07-tarefas.md).

**Parecer técnico atual — REPROVADO para encerramento do Módulo 11.** A regressão automatizada, o build e a instalação limpa do banco passaram. O aceite integral ainda depende do fluxo completo em navegador, da verificação funcional integrada no ambiente de homologação e dos ensaios operacionais abaixo.

## Baseline e regressão em 2 de dezembro de 2026

Ambiente Laragon com PHP 8.3.33, Node.js 20.20.2, npm 10.8.2 e PostgreSQL 16.15. O checkout Laragon estava limpo no início. A suíte PHP usou SQLite em memória. O status das migrations, o catálogo e a instalação limpa foram verificados separadamente em PostgreSQL.

| Indicador | Baseline | Regressão |
| --- | --- | --- |
| Backend | 106 testes, 985 assertions, 0 falhas | 108 testes, 1.031 assertions, 0 falhas, aproximadamente 15 s |
| Frontend | 77 testes em 15 arquivos, 0 falhas | 77 testes em 15 arquivos, 0 falhas, aproximadamente 4 s |
| Rotas /v1 | 79 | 79 |
| Migrations PostgreSQL | 24 aplicadas, 0 pendentes | 24 aplicadas, 0 pendentes |
| Build | Aprovado, Vite 6.2.7 | Aprovado, Vite 6.4.6. Bundle JS principal 448,31 kB bruto e 136,29 kB gzip no checkout local |
| Composer validate | Aprovado | Aprovado |
| Composer audit | 21 avisos em 8 pacotes, incluindo severidades crítica e alta | 0 avisos |
| npm audit | 10 pacotes sinalizados, sendo 3 críticos, 2 altos e 5 moderados | 4 moderados, todos transitivos de desenvolvimento |
| npm audit --omit=dev | 1 alto | 0 |

A contagem Composer é por aviso. A contagem npm é por pacote sinalizado. O Pint global apontou diferenças de estilo em arquivos do projeto e permanece reprovado. A análise estática de tipos e o lint frontend não têm comandos configurados. A cobertura PHP não foi gerada porque Xdebug e PCOV estavam indisponíveis. Também não foi encontrado provedor de cobertura configurado no frontend.

A primeira tentativa de `npm ci` no Laragon encontrou um binário Rollup em uso. A instalação local foi recuperada com `npm install`. Em uma cópia limpa, `npm ci`, suíte e build passaram. Os avisos de depreciação em `glob` e `whatwg-encoding` permaneceram nessa instalação.

## Resultado por módulo

| Módulo | Evidência automatizada | Correção desta rodada |
| --- | --- | --- |
| 01 — Usuários e autenticação | AuthTest, UserManagementTest, PermissionMatrixTest e authStore. Sessões, inativação, primeiro acesso, recuperação e restrições de perfil. | Limites independentes e teste de 429. |
| 02 — Clientes | ClientManagementTest, validação fiscal e criação pelo cenário integrado. | Cobertura integrada. |
| 03 — Projetos | ProjectManagementTest e ProjectListView. Etapa inicial, iteração, movimentos, histórico e exclusão lógica. | Cobertura integrada. |
| 04 — Configuração do processo | ProcessStageManagementTest e processStageService. Ordenação, status e bloqueio de etapa. | Regressão aprovada. |
| 05 — Kanban do processo | ProjectManagementTest e ProjectKanbanView. Colunas, permissões e tratamento de erros. | Regressão aprovada. |
| 06 — Fluxo de tarefas | TaskWorkflowStageManagementTest e frontend da configuração. Raia inicial, raias finais e transições. | Regressão aprovada. |
| 07 — Tarefas | TaskManagementTest e ProjectDetailTasks. Contexto, código, workflow, RN22 e modal. | Cenário integrado de bloqueio e liberação de avanço pela RN22. |
| 08 — Subtarefas | SubtaskManagementTest e ProjectDetailTasks. Status, responsáveis, colaboradores e exclusão lógica. | Criação e conclusão no cenário integrado. |
| 09 — Anexos | AttachmentManagementTest, attachmentService e ProjectDetailTasks. Upload, download, autorização e exclusão lógica. | Upload e download no cenário integrado, com storage simulado. |
| 10 — Dashboard | DashboardTest e DashboardView. Contagens e escopo por permissão. | Conferência dos totais derivados do fluxo integrado. |
| 11 — Hardening | Testes de limite, auditorias, instalação limpa e regressão. | Atualização de dependências, CORS por ambiente, documentação e release planejada. A validação operacional permanece pendente. |

## Achados

| ID | Severidade | Problema | Correção e situação |
| --- | --- | --- | --- |
| SEG-01 | Crítica | Advisories em dependências do backend. | Atualização direcionada de nove dependências. Composer audit sem avisos. |
| SEG-02 | Crítica | npm reportava pacotes críticos e altos. | Atualização da cadeia Vite/Vitest e lockfile reproduzível. Nenhum alerta crítico ou alto no relatório final. |
| SEG-03 | Média | Login e consumo de primeiro acesso sem middleware de limite. | Contadores por rota e IP. Teste de isolamento entre endpoints aprovado. |
| SEG-04 | Média | CORS permitia as origens locais em todos os ambientes e dependia de outra variável para a origem do frontend publicado. | `FRONTEND_URL` incluída e origens locais pré-cadastradas restritas a ambiente local. Preflight automatizado com APP_ENV=production aceitou a origem configurada e rejeitou localhost. Smoke em origem publicada pendente. |
| SEG-05 | Média | Alertas residuais em `glob`, `minimatch` e dependentes transitivos da suíte Vue. | `npm audit fix` não os resolveu. `npm audit --omit=dev` passou. |
| QA-01 | Baixa | O Pint global aponta divergências de estilo. | Pendente. A regressão funcional está verde. |

## Segurança e performance

A regressão cobre autenticação e revogação, matriz de permissões, negações de acesso e proteção de campos controlados pelo backend. A leitura de código verificou que as buscas SQL brutas encontradas usam bindings e não encontrou renderização por `v-html` no frontend operacional. Os testes de anexos exercitam autorização, MIME, tamanho, respostas sem caminho privado e download. Essas evidências cobrem os cenários testados. A revisão sistemática de autorização por objeto, exposição de segredos e CORS pelo navegador permanece pendente.

O catálogo confirmou 32 chaves estrangeiras e 29 checks validados, os índices de vínculos e o índice composto para tarefas por projeto, iteração, etapa e workflow. O schema ativo não continha tabelas de ciclos. No schema isolado, duas chamadas sequenciais à geração do código de tarefa retornaram valores distintos e a transação reverteu o schema. Não houve migration nova nem alteração de índices. Faltam teste simultâneo de concorrência, planos com dados representativos e medição de latência. A leitura de repositories verificou carregamento antecipado nas listagens e agregações do dashboard. Não foi feita medição sistemática de N+1.

## Pendências de aceite

- **Validação essencial** — executar jornada no navegador com perfis distintos, validar CORS real, acessibilidade, responsividade e recuperação de falhas. Completar a verificação integrada com PostgreSQL e storage de homologação.
- **Infraestrutura** — validar entrega SMTP, HTTPS, logs, persistência de arquivos, backup, restauração, rollback e carga representativa no ambiente de destino.
- **Não impeditivas por si só** — avisos npm moderados limitados à suíte e pendências de formatação global.
- **Pós-MVP** — consultar o [roadmap](../roadmap-pos-mvp.md).

Nenhum commit, push, deploy, publicação ou tag foi executado. O banco existente recebeu consultas de leitura. Os testes usaram banco em memória ou um schema novo em transação revertida.

Consulte o [checklist de homologação](checklist-homologacao-v1.0.0.md) e as [notas da release](../releases/v1.0.0.md).
