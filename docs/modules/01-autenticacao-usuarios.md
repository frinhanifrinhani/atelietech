# Modulo 01 - Autenticacao, Usuarios, Papeis e Permissoes

Fonte funcional: `docs/01-especificacao-mvp.md`, `docs/02-modelo-dados.md` e `docs/03-decisoes-arquiteturais-regras-complementares.md`.

## Escopo implementado

- Backend Laravel com API REST.
- Autenticacao via Laravel Sanctum.
- Arquitetura Controller -> Service -> Repository -> Model.
- Usuarios com um unico papel ativo por `users.role_id`.
- Autorizacao por permissoes efetivas em `roles -> role_permissions -> permissions`.
- Nenhuma decisao de autorizacao baseada no nome do papel.
- Cadastro administrativo de usuarios com link unico de primeiro acesso enviado por e-mail.
- Recuperação de senha, reenvio de primeiro acesso e edição de foto e senha da própria conta.
- [Administração de permissões por perfil](11-administracao-permissoes.md).

## Tabelas do modulo

- `roles`
- `permissions`
- `role_permissions`
- `users`
- `password_reset_tokens` para primeiro acesso
- `account_recovery_tokens` para recuperação de senha
- `user_avatars` para fotos de perfil
- `personal_access_tokens`

As tabelas padrao de infraestrutura do Laravel, como cache, jobs e sessoes, podem existir por scaffold, mas nao representam modulos funcionais do MVP.

## Endpoints

### Autenticacao

- `POST /api/v1/auth/login`
- `POST /api/v1/auth/first-access`
- `POST /api/v1/auth/first-access/resend`
- `POST /api/v1/auth/forgot-password`
- `POST /api/v1/auth/reset-password`
- `POST /api/v1/auth/logout`
- `GET /api/v1/auth/me`
- `PUT /api/v1/auth/change-password`
- `POST /api/v1/auth/profile/avatar`

Usuarios inativos nao podem fazer login. Caso um usuario autenticado seja inativado, as proximas requisicoes autenticadas sao rejeitadas com HTTP 401 e o token atual e revogado.

O endpoint publico `POST /api/v1/auth/first-access` recebe `email`, `token`, `password` e `password_confirmation`. Ele valida o token gerado no cadastro, define a senha do usuario, remove o token de primeiro acesso, marca `must_change_password = false`, revoga tokens anteriores e retorna novo token Sanctum.

Usuarios com `must_change_password = true` por fluxo autenticado podem fazer login, consultar `/api/v1/auth/me`, alterar senha em `/api/v1/auth/change-password` e fazer logout. Demais rotas protegidas retornam HTTP 403 ate a troca da senha.

### Reenvio, recuperação e perfil

- `POST /api/v1/auth/first-access/resend` recebe `email` e envia novo link para uma conta ativa com primeiro acesso pendente. O novo token substitui o anterior.
- `POST /api/v1/auth/forgot-password` recebe `email` e envia o link `/reset-password` para contas ativas que concluíram o primeiro acesso. Ambos os pedidos de envio retornam confirmação genérica e têm limites por IP e por conta.
- `POST /api/v1/auth/reset-password` recebe `email`, `token`, `password` e `password_confirmation`. O token de recuperação expira em 60 minutos e é consumido uma única vez. A redefinição revoga as sessões anteriores e exige novo login.
- `PUT /api/v1/auth/change-password` exige `current_password` na troca voluntária. O fluxo de troca obrigatória mantém a validação existente. A API revoga tokens anteriores e devolve um novo token para a sessão atual.
- `POST /api/v1/auth/profile/avatar` recebe `avatar` em `multipart/form-data`. O endpoint exige sessão ativa e primeiro acesso concluído e altera apenas a foto da própria conta. A API aceita JPG, PNG e WebP de até 1 MB e 4096 × 4096 pixels. `GET /api/v1/auth/me` retorna a foto da própria conta no campo `avatar`.

### Usuarios

- `GET /api/v1/roles` requer uma das permissoes: `users.view`, `users.create` ou `users.update`
- `GET /api/v1/users` requer `users.view`
- `GET /api/v1/users/{user}` requer `users.view`
- `POST /api/v1/users` requer `users.create`
- `PUT /api/v1/users/{user}` requer `users.update`
- `PATCH /api/v1/users/{user}` requer `users.update`
- `PATCH /api/v1/users/{user}/status` requer `users.activate`

`GET /api/v1/users` retorna colecao paginada e aceita parametros opcionais de listagem:

```text
search
status
sort
direction
per_page
page
```

Regras dos parametros:

- `search`: busca por nome, e-mail ou nome do perfil.
- `status`: aceita `active` (conta ativa com senha inicial definida), `pending` (conta ativa com `must_change_password = true`) ou `inactive` (conta desativada). Vazio retorna todos.
- `sort`: aceita `name`, `email`, `role` ou `created_at`; valores invalidos usam `name`.
- `direction`: aceita `asc` ou `desc`; valores invalidos usam `asc`.
- `per_page`: aceita apenas `5`, `10`, `25` ou `50`; o padrao e `10`.
- `page`: pagina atual da colecao paginada.

Decisao registrada: o endpoint de ativacao/inativacao foi definido como `PATCH /api/v1/users/{user}/status`, recebendo `is_active: boolean`. Esta escolha preserva a regra da especificacao de tratar ativacao/inativacao como permissao propria (`users.activate`) e evita misturar essa acao ao update cadastral comum.

Decisao registrada: o endpoint `GET /api/v1/roles` lista apenas perfis ativos para preencher seletores de cadastro/edicao de usuarios. Ele nao altera a matriz de permissoes e nao autoriza por nome de perfil.

Decisao registrada: `POST /api/v1/users` recebe apenas `name`, `email` e `role_id`. O backend gera senha inicial interna segura, salva somente o hash, marca `must_change_password = true`, cria token unico em `password_reset_tokens` e envia por e-mail um link `/first-access?email=...&token=...`. A resposta nao retorna senha nem token.

Se o envio do e-mail falhar, a API retorna erro claro sem expor senha inicial, token ou link. A falha tecnica pode ser reportada nos logs sem registrar dados sensiveis.

Para ambiente local com Papercut na porta 25, o `.env` deve usar:

```text
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=25
```

## Seeds

O seeder cria os papeis oficiais, permissoes oficiais e matriz de permissoes por `role_permissions`.

O usuario administrador inicial so e criado quando todas as variaveis abaixo estiverem definidas no `.env` local:

- `INITIAL_ADMIN_NAME`
- `INITIAL_ADMIN_EMAIL`
- `INITIAL_ADMIN_PASSWORD`

Esse usuario inicial permanece com `must_change_password = false`.

O arquivo `.env` permanece ignorado pelo Git. O `.env.example` contem apenas os nomes das variaveis, sem valores reais.

## Matriz inicial de permissões

Os perfis padrão incluem `dashboard.view`; o Kanban de tarefas utiliza permissões de tarefas. As permissões dos perfis ativos podem ser ajustadas em [Administração → Permissões](11-administracao-permissoes.md).

- Administrador Geral: todas as permissoes oficiais cadastradas.
- Gerente: `clients.view`, `clients.create`, `clients.update`, `clients.delete`, `projects.view`, `projects.create`, `projects.update`, `projects.delete`, `tasks.view`, `tasks.create`, `tasks.update`, `tasks.assign`, `tasks.move`, `tasks.delete`.
- Product Owner: `projects.view`, `projects.create`, `projects.update`, `projects.delete`, `tasks.view`, `tasks.create`, `tasks.update`, `tasks.assign`, `tasks.move`, `tasks.delete`.
- Scrum Master: `projects.view`, `projects.move`, `tasks.view`, `tasks.assign`, `tasks.move`.
- Desenvolvedor: `projects.view`, `tasks.view`, `tasks.move`, `subtasks.view`, `subtasks.create`, `subtasks.update`, `subtasks.assign`.

## Testes

Foram previstos testes de feature para:

- Login, logout, perfil autenticado e bloqueio de usuario inativo.
- Primeiro acesso por token/hash unico, invalidacao do token apos uso, bloqueio de rotas internas ate troca de senha em fluxo autenticado e emissao de novo token apos definir senha.
- CRUD/status de usuarios com checagem de permissoes.
- Busca, filtro por status, ordenacao e paginacao da listagem de usuarios.
- Matriz de permissoes.
- Garantia de que a autorizacao nao depende do nome exibido do papel.

## Padrão visual de e-mails

O Módulo 01 possui um layout base reutilizável para e-mails transacionais do Ateliê Tech em:

```text
backend/resources/views/emails/layouts/atelie-tech.blade.php
```

Esse layout define cabeçalho, área central de conteúdo e rodapé padronizados. A estrutura usa tabelas HTML e estilos inline para manter compatibilidade com Gmail, Outlook, clientes web, desktop e dispositivos móveis. O cabeçalho utiliza a marca textual `[A] Ateliê Tech`, sem depender de imagem externa.

O e-mail de criação de usuário/primeiro acesso usa:

```text
backend/app/Mail/WelcomeUserMail.php
backend/resources/views/emails/first-access.blade.php
backend/resources/views/emails/first-access-text.blade.php
```

O assunto adotado é:

```text
Seu acesso ao Ateliê Tech foi criado
```

O template HTML exibe o link de primeiro acesso prioritariamente como botão `Definir minha senha` e mantém uma URL alternativa completa abaixo do botão para clientes de e-mail com restrições de clique. O token continua existindo apenas dentro da URL gerada pelo backend e não deve ser exibido como dado isolado, rótulo técnico ou campo separado.

As configurações utilizadas permanecem externas ao código:

```text
FRONTEND_URL
MAIL_FROM_ADDRESS
MAIL_FROM_NAME
```

A recuperação usa `emails.password-recovery` e `emails.password-recovery-text`, com o mesmo layout HTML e um link alternativo em texto. `FRONTEND_URL` define a origem dos links `/first-access` e `/reset-password`. O remetente deve ser configurado por `MAIL_FROM_ADDRESS` e `MAIL_FROM_NAME`; em ambientes do Ateliê Tech, `MAIL_FROM_NAME` deve identificar o produto como `Ateliê Tech`. Não hardcodar endereço real de remetente em Mailables ou templates.

Novos e-mails transacionais devem reutilizar `emails.layouts.atelie-tech` sempre que aplicável, criando apenas o template de conteúdo específico e, quando necessário, sua versão em texto puro. Evitar novos e-mails HTML completamente independentes para preservar consistência visual.

Teste local recomendado:

```bash
php artisan test
```

Em ambiente com Papercut/Mailpit/Mailhog ou equivalente, criar um usuário pelo fluxo administrativo, abrir a mensagem capturada e conferir cabeçalho, botão, URL alternativa, versão texto e ausência de senha, hash ou token destacado fora da URL.
