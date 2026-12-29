# Checklist de homologação v1.0.0

> Registro histórico de QA: as verificações de etapas e Kanban de projetos refletem o modelo anterior. Consulte os módulos atuais de [Projetos](../modules/03-projetos.md) e [Tarefas](../modules/07-tarefas.md).

Registre a versão, ambiente, navegador, perfil, evidência e resultado por cenário.

- [ ] Login, logout, contas inativas, primeiro acesso e recuperação com e-mail real.
- [ ] Usuários, ativação e matriz de permissões por perfil, incluindo edição e auditoria de permissões.
- [ ] Clientes com CPF/CNPJ, pesquisa, exclusão lógica e preservação de projetos históricos.
- [ ] Projetos, conclusão, cancelamento, iterações e histórico.
- [ ] Etapas configuráveis e ordenação.
- [ ] Kanban de projetos com filtros, movimentação, justificativa RN22 e recuperação de erro.
- [ ] Fluxo de tarefas com raia inicial e raias finais.
- [ ] Tarefas com contexto correto, edição, responsáveis, colaboradores e movimentos.
- [ ] Subtarefas com conclusão, reabertura, cancelamento e exclusão lógica.
- [ ] Anexos com upload, download autorizado, limite, exclusão lógica e persistência.
- [ ] Dashboard e consistência dos indicadores com os dados operacionais.
- [ ] Permissões negadas na API e na interface para cada perfil relevante.
- [ ] Auditoria de operações e rastreabilidade com dados de homologação.
- [ ] Segurança com HTTPS, CORS, limites de requisição e configuração de produção.
- [ ] Layout responsivo, navegação por teclado e estados de erro, carregamento e vazio.
- [ ] Performance com volume representativo e consultas críticas no PostgreSQL.
- [ ] Backup e restauração do banco e dos anexos em ambiente isolado.
- [ ] Implantação, health check, smoke autenticado e ensaio de rollback.
