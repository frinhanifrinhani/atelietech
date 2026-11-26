# Modulo 01 - Frontend de Autenticacao, Usuarios, Perfis e Permissoes

Fonte funcional e tecnica analisada:

- `docs/01-especificacao-mvp.md`
- `docs/02-modelo-dados.md`
- `docs/03-decisoes-arquiteturais-regras-complementares.md`
- `docs/modules/01-autenticacao-usuarios.md`
- rotas, Controllers, Requests e Resources reais do backend do Modulo 01

## Stack

- Vue 3
- Vite
- Vue Router
- Pinia
- Axios
- Bootstrap 5
- Vitest

## Estrutura criada

```text
frontend/src
├── assets/main.css
├── components
├── layouts
├── router/index.js
├── services
├── stores/auth.js
├── views/auth
├── views/dashboard
├── views/errors
└── views/users
```

## Dependências e atualização local

O Git ignora `frontend/package-lock.json`. Em um checkout novo, execute `npm install` no diretório `frontend` para instalar as dependências e gerar o lockfile local.

Em instalações existentes, execute `php artisan migrate` no diretório `backend` antes de usar os novos campos de endereço, permissões, recuperação de senha e foto de perfil. Configure o serviço de e-mail e `FRONTEND_URL` para os links de primeiro acesso e recuperação.

## Configuracao de ambiente

A URL da API deve ser definida por:

```text
VITE_API_BASE_URL=http://api.atelietech.local/v1
```

O arquivo `.env` local nao deve ser versionado. O `.env.example` contem apenas o nome da variavel.

## Integracao com API

Endpoints consumidos com base `http://api.atelietech.local/v1`:

- `POST /auth/login`
- `POST /auth/first-access`
- `POST /auth/first-access/resend`
- `POST /auth/forgot-password`
- `POST /auth/reset-password`
- `POST /auth/profile/avatar`
- `POST /auth/logout`
- `GET /auth/me`
- `PUT /auth/change-password`
- `GET /roles`
- `GET /users`
- `GET /users/{id}`
- `POST /users`
- `PATCH /users/{id}`
- `PATCH /users/{id}/status`

Contratos considerados:

- Login retorna `user`, `token` e `permissions`.
- Primeiro acesso recebe `email`, `token`, `password` e `password_confirmation`, retorna `user`, `token`, `permissions` e mensagem de sucesso.
- Login e `/auth/me` expoem `user.must_change_password`.
- Troca de senha retorna `user`, `token`, `permissions` e mensagem de sucesso.
- `GET /auth/me` retorna `data`.
- Recursos de usuarios retornam `data`.
- Colecao paginada de usuarios retorna `data` e `meta`.
- `GET /users` aceita `search`, `status`, `sort`, `direction`, `per_page` e `page`.
- Erros 422 seguem o formato Laravel com `message` e `errors`.
- Erros 401/403 retornam `message`.

## Autenticacao

A store `auth` controla:

- `user`
- `token`
- `role`
- `permissions`
- `authenticated`
- `loading`

O token Sanctum e enviado via:

```http
Authorization: Bearer <token>
```

Ao inicializar a aplicacao, o frontend verifica token local e consulta `/auth/me`. Se o token estiver invalido, a sessao local e limpa.

## Axios

`src/services/api.js` centraliza a instancia Axios.

Interceptores:

- adicionam automaticamente o Bearer Token;
- em 401, removem token local e limpam sessao;
- em 403, preservam a sessao e registram mensagem de acesso negado;
- em 422, mantem os erros disponiveis para exibicao nos formularios.

## Router e Guards

Rotas frontend implementadas:

- `/login`
- `/first-access`
- `/forgot-password`
- `/reset-password`
- `/profile`
- `/permissions`
- `/change-password`
- `/dashboard`
- `/users`
- `/users/create`
- `/users/:id`
- `/users/:id/edit`
- `/403`
- rota 404

Rotas internas usam `requiresAuth`.

Quando `must_change_password` estiver verdadeiro, o guard redireciona o usuario autenticado para `/change-password` e bloqueia as demais rotas internas ate a troca ser concluida. A rota `/change-password` exige autenticacao e possui `allowsPasswordChange`.

A rota `/first-access` e publica/guest e recebe `email` e `token` pela query string do link enviado por e-mail. Ela reutiliza a tela de definicao de senha e chama `POST /auth/first-access`; ao concluir, a sessao e iniciada com o token retornado e o usuário segue para o Dashboard ou para outro módulo autorizado. Se o link estiver ausente, inválido ou expirado, a tela oferece o reenvio e preenche o e-mail quando disponível.

Rotas de usuarios usam `requiredPermission`:

- `/users`: `users.view`
- `/users/create`: `users.create`
- `/users/:id`: `users.view`
- `/users/:id/edit`: `users.update`

A autorizacao visual usa exclusivamente permissoes efetivas retornadas pelo backend.

## Telas

- Login
- Primeiro acesso por link unico
- Troca obrigatoria de senha
- [Dashboard](10-dashboard-visao-gerencial.md) com indicadores e gráficos.
- **Esqueci minha senha** no login, com solicitação de link por e-mail e retorno ao login após redefinir a senha.
- **Meu perfil** no menu do avatar, com troca de senha mediante confirmação da senha atual e edição de foto com prévia.
- [Administração → Permissões](11-administracao-permissoes.md) com grupos por área em uma grade responsiva.
- Listagem de usuarios
- Cadastro de usuario
- Edicao de usuario
- Visualizacao de usuario
- Pagina 403
- Pagina 404

A listagem de usuarios possui barra operacional no mesmo padrao de Clientes:

- busca por nome, e-mail ou perfil;
- filtro por status (`Todos`, `Ativos`, `Inativos`);
- ordenacao por nome, e-mail, perfil ou criacao;
- direcao crescente ou decrescente;
- seletor de resultados por pagina com `5`, `10`, `25` e `50`, usando `10` como padrao;
- paginacao numerada com links/botoes para paginas especificas;
- nome do usuario como link para a tela de visualizacao quando houver `users.view`;
- acoes agrupadas em dropdown por linha para reduzir ocupacao horizontal da tabela.

Datas exibidas no frontend sao formatadas no padrao `dd/mm/yyyy`.

O layout administrativo utiliza a logo azul do Atelie Tech em `frontend/src/assets/logo.svg`. Na sidebar, o conjunto logo + nome e link para `/dashboard`, com o subtitulo `Workspace` abaixo da marca.

Na lista e nos detalhes de Usuários, a situação distingue **Ativo**, **Primeiro acesso pendente** e **Inativo**. A listagem oferece os três filtros.

O seletor de foto aceita JPG, PNG ou WebP de até 20 MB. O navegador ajusta a imagem para no máximo 480 pixels no maior lado antes do envio, preservando a proporção. Após salvar, o avatar é atualizado no cabeçalho e na barra lateral. Para contas sem foto, a interface exibe as iniciais.

## Componentes

- `PageHeader`
- `LoadingSpinner`
- `ErrorAlert`
- `ConfirmModal`
- `StatusBadge`
- `UserForm`

## Permissoes

O helper `hasPermission(permission)` fica na store Pinia e consulta `permissions` retornadas pelo backend.

Nao ha verificacao por nome de perfil no frontend.

## Seletor de perfis

O cadastro e a edicao de usuarios carregam perfis ativos por `GET /roles`.

O frontend nao hardcoda IDs nem duplica a matriz de perfis/permissoes. O formulario exibe o nome do perfil e envia apenas o `role_id` selecionado para os endpoints de usuarios.

No cadastro de usuario, o frontend nao exibe nem envia campo de senha. A interface informa que um link exclusivo de primeiro acesso sera enviado por e-mail.

## Testes

Testes criados:

- store de autenticacao;
- `hasPermission`;
- estado `mustChangePassword`;
- limpeza de sessao local;
- metadados de guards e permissoes das rotas.

Comandos:

```bash
npm run test
npm run build
```

## Alteracoes no backend

Foi adicionada configuracao CORS restrita para permitir o frontend local do Vite consumir a API:

```text
C:\laragon\www\AtelieTech\backend\config\cors.php
```

Origens permitidas:

```text
http://localhost:5174
http://127.0.0.1:5174
```

Caminho coberto:

```text
v1/*
```

## Vhost local da API

Foi criado o vhost Apache do Laragon:

```text
C:\laragon\etc\apache2\sites-enabled\api.atelietech.local.conf
```

DocumentRoot:

```text
C:/laragon/www/AtelieTech/backend/public/
```

Para o dominio resolver localmente no Windows, o arquivo `hosts` deve conter:

```text
127.0.0.1 api.atelietech.local
```

Essa alteracao exige permissao de administrador no Windows. Depois de alterar o `hosts`, reinicie o Apache pelo painel do Laragon para carregar o novo vhost.
