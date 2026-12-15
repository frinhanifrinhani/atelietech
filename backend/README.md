# API do Ateliê Tech

API Laravel 13 com Sanctum e PostgreSQL. Os controllers usam Form Requests, services, repositories e API Resources. Os endpoints de negócio ficam em `/api/v1`.

## Desenvolvimento

Use PHP 8.3+, Composer 2 e PostgreSQL com schema `"atelie-tech"`. Rode `composer install`, copie `.env.example` para `.env` e configure o PostgreSQL, a URL do frontend e o SMTP. Em uma instalação nova, execute `php artisan key:generate`, `php artisan migrate` e inicialize o banco conforme o [guia de implantação](../docs/deploy/guia-implantacao.md). Use `php artisan serve` ou aponte o servidor local para `public`.

Execute `php artisan test` com PDO SQLite. A configuração de teste usa banco em memória. Execute `php artisan route:list --path=v1` para listar a API e `composer audit` para verificar dependências.

Consulte a [especificação](../docs/01-especificacao-mvp.md) e a [documentação dos módulos](../docs/modules).
