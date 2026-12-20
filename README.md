# News Portal

Bengali / English news portal.

| App | Path | Stack | Purpose |
|-----|------|-------|---------|
| API + Admin | `apps/api` | Laravel 13, Inertia 3, Vue 3, Tailwind 4, Fortify, Spatie Permission, Laravel AI SDK | Newsroom CMS, RBAC, Developer Console, AI writing assistant, public JSON API |
| Public site | `apps/web` | Nuxt 4 (SSR), Tailwind 4, `@nuxtjs/i18n` | Reader-facing site (Bengali at `/`, English at `/en`) |

Planning docs live in [`docs/`](docs/) — the day-to-day checklist is [`docs/tasks-list.md`](docs/tasks-list.md).

| Read this | If you are |
|---|---|
| [User guide](docs/user-guide/README.md) — one page per admin screen | a reporter, editor or admin |
| [How a story gets on the site](docs/workflow.md) | anyone, start here |
| [Glossary](docs/glossary.md) | unsure what a word in the dashboard means |
| [Troubleshooting](docs/troubleshooting.md) | wondering why a change isn't showing, an email didn't arrive, a story didn't publish |
| [Playbooks](docs/playbooks.md) | looking for newsroom routines per role |
| [Operations](docs/operations.md), [Launch](docs/launch.md) | running or deploying the system |
| [`apps/api/README.md`](apps/api/README.md), [`apps/web/README.md`](apps/web/README.md) | a developer working on one app |
URLs: Bengali (the default) has no language prefix (`/article/...`); English uses `/en/...`. The same rule is applied by the API (`App\Support\PublicUrl`, default `CONTENT_DEFAULT_LOCALE`) and Nuxt (`prefix_except_default`), so change them together.
Running it: [`docs/operations.md`](docs/operations.md). Using it: [`docs/playbooks.md`](docs/playbooks.md). Launching it: [`docs/launch.md`](docs/launch.md).

## Requirements

- PHP 8.3+ with `intl`, `gd` or `imagick`, `redis` (or Predis), `pdo_mysql`
- Composer 2
- Node.js **22.21+** (see `.nvmrc`; run `nvm use`)
- MySQL 8, Redis 7
- Optional: Docker (for MySQL, Redis, Mailpit, MinIO via `docker-compose.yml`)

## 1. Infrastructure

Either use locally installed MySQL + Redis, or start the bundled services:

```bash
docker compose up -d
```

| Service | URL |
|---------|-----|
| MySQL | `127.0.0.1:3306` (root / `password`) |
| Redis | `127.0.0.1:6379` |
| Mailpit | http://localhost:8025 (SMTP `1025`) |
| MinIO | http://localhost:9001 (console), bucket `news-media` |

## 2. API + Admin (`apps/api`)

```bash
cd apps/api
cp .env.example .env          # set DB_PASSWORD etc.
composer install
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install
composer dev                  # serves http://localhost:8000 + Vite + queue + scheduler + logs
```

`composer setup` does the copy, install, key, migrate-and-seed, `storage:link` and front-end build in one go.

Admin lives at http://localhost:8000/dashboard. Outside production the seeder creates these accounts (password `password`):

| Email | Role |
|-------|------|
| `developer@newsportal.test` | Developer — full access + Developer Console |
| `admin@newsportal.test` | Admin — every permission |
| `editor@newsportal.test` | Editor — content, media, homepage |
| `reporter@newsportal.test` | Reporter — own drafts, tags, uploads |
| `moderator@newsportal.test` | Moderator — contact inbox |

`php artisan migrate --seed` outside production also loads the nine categories, SEO defaults and a fictional bilingual newsroom (18 stories, galleries, a homepage layout) from `DemoContentSeeder`; it is skipped in production, where only permissions, roles, categories and SEO defaults are seeded.

For a fuller test newsroom on any non-production database, run `php artisan news:seed-demo`. It adds 26 original bilingual stories across every section, plus authors, tags, breaking news, galleries, ads and reader messages. It is safe to re-run, and `--purge` removes what it added. See [docs/launch.md](docs/launch.md#demo-news-for-testing-newsseed-demo) for `--count`, `--photos` and `--fetch`.

There is no public sign-up; staff accounts are created under **Administration → Users**.
Permissions are defined in `app/Enums/Permissions.php`. After adding one, run `php artisan db:seed --class=PermissionSeeder` (creates it) and then `php artisan db:seed --class=RoleSeeder` (gives it to Admin). Other roles get it from **Administration → Roles**.
The Developer Console (`/dashboard/developer`) is only visible to the Developer role and is configured with the `DEVELOPER_*` env flags (`config/developer.php`).

The **AI writing assistant** in the article editor (headlines, summary, SEO, translation, rewrite, tags, draft from notes) uses the [Laravel AI SDK](https://laravel.com/docs/ai-sdk) and is off by default.
To try it, run the migrations and open **Administration → AI Assistant** (Admin): add a provider key, press *Test connection*, switch it on and save. Alternatively set `AI_ASSISTANT_ENABLED=true`, `AI_ASSISTANT_PROVIDER` (`openai`, `anthropic` or `gemini`) and that provider's key (`OPENAI_API_KEY`, `ANTHROPIC_API_KEY` or `GEMINI_API_KEY`) in `.env`; saved panel values override these, and `AI_ASSISTANT_LOCK_ENV=true` ignores the panel.
Limits, privacy and cost tracking are in [`docs/operations.md`](docs/operations.md#6-ai-writing-assistant); the newsroom guide is in [`docs/playbooks.md`](docs/playbooks.md#using-the-ai-assistant).

Quality gate:

```bash
composer lint                 # Pint (auto-fix)
composer types:check          # PHPStan / Larastan
npm run check                 # Vite+ lint and format
npm run types:check           # vue-tsc
php artisan test              # Pest
composer ci:check             # everything CI runs
```

## 3. Public site (`apps/web`)

```bash
cd apps/web
nvm use
cp .env.example .env          # NUXT_PUBLIC_API_BASE → http://localhost:8000/api/v1
npm install
npm run dev                   # http://localhost:3000 → Bengali at /, English at /en (old /bn links redirect to /)
```

Quality gate:

```bash
npm run lint
npm run typecheck
npm test                      # Vitest (component + SSR e2e)
npm run build
```

## Conventions

- Commits follow [Conventional Commits](https://www.conventionalcommits.org/) (`feat:`, `fix:`, `chore:`, `docs:`, `test:`, `refactor:`).
- PHP style: Laravel Pint preset. JS/Vue: Vite+ (`vp check`) in the admin, ESLint + Prettier in the public site. Four-space indentation everywhere (YAML: two).
- Backend domain code lives in `apps/api/app/Domains/{News,Media,Ads,Cms,Core}`.
- Permissions follow the TileCore `{module}_{ability}` convention defined in `App\Enums\Permissions`.
