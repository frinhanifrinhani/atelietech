# Frontend do Ateliê Tech

Interface operacional em Vue 3, Vue Router, Pinia, Axios e Bootstrap 5. Use Node.js compatível com Vitest 4. O Node 20.20.2 foi usado na regressão.

1. Rode `npm ci`.
2. Copie `.env.example` para `.env` e configure `VITE_API_BASE_URL` com a URL da API, incluindo `/api/v1`.
3. Execute `npm run dev -- --port 5174 --strictPort`.
4. Use `npm test` para rodar a suíte e `npm run build` para gerar `dist`.

A API deve incluir a origem do frontend em `FRONTEND_URL`. Veja o [guia de implantação](../docs/deploy/guia-implantacao.md) e a [documentação dos módulos](../docs/modules).

Para publicar em /hub/, defina `VITE_BASE_PATH=/hub/` antes de gerar o build. Para publicar na raiz de um subdomínio, use `VITE_BASE_PATH=/`. Após alterar essa variável, gere o build novamente.
