# Implantação do Ateliê Tech v1.0.0

Use PHP 8.3 ou compatível com o lockfile, Composer 2, PostgreSQL e Node.js compatível com o Vitest 4 (20, 22 ou 24+). A combinação verificada foi PHP 8.3.33, Node 20.20.2 e npm 10.8.2. No PHP, habilite PDO PostgreSQL e as extensões exigidas por `composer check-platform-reqs`. Os testes locais do backend também precisam de PDO SQLite.

## API e banco

1. Provisione um banco PostgreSQL e o schema `"atelie-tech"`. Conceda acesso somente aos papéis do aplicativo e da implantação. Verifique que a conta de implantação pode aplicar as migrations.
2. Em `backend`, instale com `composer install --no-dev --optimize-autoloader`. Crie o arquivo de ambiente a partir de `.env.example`. Em uma instalação nova, gere a chave com `php artisan key:generate`. Preserve a chave nas atualizações e na recuperação.
3. Defina `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` com a URL HTTPS da API e `FRONTEND_URL` com a origem HTTPS do frontend. Preencha `PUBLIC_SITE_ORIGIN` quando houver site público autorizado. Origens consistem em protocolo, host e porta, quando aplicável, sem caminho ou barra final.
4. Configure `DB_CONNECTION=pgsql`, `DB_SCHEMA=atelie-tech`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` e o `DB_SSLMODE` da infraestrutura.
5. Faça backup do banco e do storage. Confira `php artisan migrate:status` e aplique `php artisan migrate --force` na janela de implantação.
6. Para um ambiente novo, configure `INITIAL_ADMIN_NAME`, `INITIAL_ADMIN_EMAIL` e `INITIAL_ADMIN_PASSWORD` com um segredo forte, rode `php artisan db:seed --force` e remova os valores de bootstrap do ambiente depois de validar o acesso. Faça essa etapa antes de `config:cache`. O seeder inicializa papéis, status e fluxos. A repetição do seeder de administrador com o mesmo e-mail pode atualizar a conta e sua senha.
7. Configure SMTP com as variáveis `MAIL_*`, confirme o remetente e valide o recebimento dos links de primeiro acesso e recuperação. Configure `CACHE_STORE` com um backend compartilhado entre instâncias para manter os limites de requisições.
8. Mantenha `ATTACHMENTS_DISK=local` em volume privado e persistente, ou use um disco privado já configurado. Garanta acesso de escrita em `storage` e `bootstrap/cache`. Configure limites de corpo HTTP e PHP para comportar os uploads permitidos. Sirva apenas `backend/public` via HTTPS.
9. Rode `php artisan config:cache` após configurar o ambiente. Envie logs para o canal operacional configurado em `LOG_CHANNEL` com retenção e acesso restrito. Verifique `GET /up`, `GET /api/v1` e um endpoint protegido com um perfil de homologação. O endpoint `/up` verifica o boot da aplicação. Use a verificação funcional autenticada para confirmar acesso ao banco.

As migrations `2027_01_01_000001_add_movement_history_permissions.php` e `2027_01_01_000002_add_task_sprint_transfer_permission.php` cadastram as permissões e as atribuem inicialmente apenas ao Administrador Geral. Após implantá-las, configure os demais perfis em Administração → Permissões. A migration `2027_01_01_000003_remove_task_stage_from_audit_states.php` remove os campos de raia dos estados de auditoria de tarefas; ela não altera as raias nem a posição atual no Kanban e não oferece reversão automática. Confirme um backup restaurável antes de executá-la.

## Frontend

1. Em `frontend`, configure `VITE_API_BASE_URL=https://api.exemplo.invalid/api/v1`.
2. Rode `npm ci`, `npm test` e `npm run build`. Variáveis `VITE_*` são públicas no bundle.
3. Sirva `frontend/dist` via HTTPS. Configure fallback para `index.html` nas rotas do Vue Router. Valide CORS e chamadas autenticadas a partir da origem publicada.

## Backup e rollback

Mantenha backup consistente do banco, anexos, demais arquivos persistentes e configurações protegidas. Teste a restauração em ambiente isolado. Se a versão anterior for compatível com o schema, recoloque os artefatos anteriores da API e do frontend e repita o smoke test. Para mudanças incompatíveis, avalie o ponto de restauração e as escritas feitas após o backup antes de restaurar em produção. Registre versão, janela, responsáveis e resultados pós-implantação.

Consulte o [checklist de homologação](../qa/checklist-homologacao-v1.0.0.md).
