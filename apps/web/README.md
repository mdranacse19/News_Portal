# News Portal — public site (`apps/web`)

Nuxt 4 server-rendered site that readers use. It has no database: every page is built from the JSON API in [`apps/api`](../api/README.md).

## Running it alone

```bash
nvm use
cp .env.example .env    # point NUXT_PUBLIC_API_BASE at a running API
npm install
npm run dev             # http://localhost:3000 → Bengali at /, English at /en
```

The API must be running (locally `composer dev` in `apps/api`). If it is not, pages show the error page; the language list falls back to the copy bundled in `i18n/`.

## How it talks to the API

| What | Where |
|---|---|
| Page data (`useApiData` → `$api`) | `app/composables/useApiData.ts`, `app/plugins/api.ts` |
| Language list, read at build time | `i18n/languages.ts`, `server/utils/languages.ts` |
| Interface words | `i18n/locales/{locale}.json`, overridden by the admin's **Languages → Interface text** (`app/plugins/interface-text.ts`) |
| Cache purge called by the admin | `server/routes/_cache/purge.post.ts` (needs `NUXT_API_SERVER_KEY`) |
| Sitemaps, `robots.txt`, `ads.txt` | `server/routes/` |
| Old story addresses | the API answers for a previous slug; `redirectIfMoved` in `app/composables/useAlternates.ts` sends a 301 to the current address |

Page caching (production only) is set per route in `nuxt.config.ts` (`routeRules`); see [docs/operations.md → Caching layers](../../docs/operations.md#caching-layers).

## Quality gate

```bash
npm run lint
npm run typecheck
npm test               # Vitest: components and SSR end-to-end
npm run build
```
