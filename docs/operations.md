# Operations guide

How the News Portal runs outside a laptop: environments, hardening, performance budgets and runbooks.
The checklist is [`tasks-list.md`](tasks-list.md); setup steps are in the root [`README.md`](../README.md).

## 1. Environments

Staging must behave like production. Only the values in the right-hand column of the table below may differ.

| Setting (`apps/api/.env`) | Local | Staging | Production |
|---|---|---|---|
| `APP_ENV` / `APP_DEBUG` | `local` / `true` | `production` / `false` | `production` / `false` |
| `APP_URL` | `http://localhost:8000` | staging admin URL (https) | admin URL (https) |
| `FRONTEND_URL` | `http://localhost:3000` | staging site URL | public site URL |
| `DB_*` | local MySQL | own MySQL (never production's) | production MySQL |
| `CACHE_STORE`, `SESSION_DRIVER` | `redis` | `redis` | `redis` |
| `QUEUE_CONNECTION` | `database` or `sync` | **`redis`** | **`redis`** |
| `ADMIN_REQUIRE_2FA` | `false` | **`true`** | **`true`** |
| `DEVELOPER_SQL_WRITE_ENABLED` | optional | `false` | `false` |
| `DEVELOPER_DB_IMPORT_ENABLED` | optional | `true` while testing restores | `false` (switch on only for a restore) |
| `DEVELOPER_BACKUP_DAILY` | `false` | `true` | `true` |
| `PUBLIC_API_WARM_AFTER_PURGE` | `false` | `true` | `true` |
| `PUBLIC_API_SERVER_KEY` | empty | random 32+ chars | random 32+ chars |
| `HEALTH_CHECK_TOKEN` | empty | random | random |
| `SECURITY_CSP_REPORT_ONLY` | `false` | `true` for the first deploy of a change | `false` |
| `MEDIA_VISIBILITY` | `public` | `public` | `public` (or `private` with an S3-style disk) |
| `DB_SLOW_QUERY_MS` | `0` | `500` | `500` |

| Setting (`apps/web/.env`) | Staging | Production |
|---|---|---|
| `NUXT_PUBLIC_SITE_URL` | staging URL | public URL |
| `NUXT_PUBLIC_INDEXABLE` | **`false`** (robots.txt blocks crawlers) | `true` |
| `NUXT_PUBLIC_API_BASE` | staging API (browser-visible) | production API |
| `NUXT_API_BASE_SERVER` | internal API URL | internal API URL |
| `NUXT_API_SERVER_KEY` | equals the API's `PUBLIC_API_SERVER_KEY` | same |

Run `NODE_ENV=production` for the Nuxt build: that is what switches on the SWR route rules in `nuxt.config.ts`.

### Processes

| Process | Command | Notes |
|---|---|---|
| Web (Laravel) | php-fpm + nginx | `public/` is the document root; `storage:link` once |
| Public site | `node .output/server/index.mjs` | behind the CDN / reverse proxy |
| Queue | `php artisan horizon` | supervised (systemd / supervisor); `horizon:terminate` on every deploy |
| Scheduler | `* * * * * php artisan schedule:run` | one server only (`onOneServer` needs a shared cache) |

Locally, `composer dev` runs the web server, Vite, a queue listener, the scheduler (`schedule:work`) and the log viewer together; `npm run dev` in `apps/web` runs the public site.

What the scheduler does: publishes scheduled stories (every minute), writes the heartbeat the dashboard checks, warms the public cache (every four minutes), prunes stale cache tags (hourly), removes media that has been in Trash for 30 days (daily, `model:prune`), and runs the nightly backup when `DEVELOPER_BACKUP_DAILY=true`.

**Queue modes.** Either works; the dashboard checks the age of the oldest waiting job, not which worker runs it.

| Mode | `.env` | Worker | Use for |
|---|---|---|---|
| Database | `QUEUE_CONNECTION=database` | `php artisan queue:work` (or `queue:listen` locally) | Local, small single-server installs |
| Redis + Horizon | `QUEUE_CONNECTION=redis` | `php artisan horizon` | Staging and production; dashboard at `/horizon` for developers |

The queue sends notification, invitation and contact-form emails, and the optional cache warm-up after each purge. When it stops, admins see "Emails are waiting to be sent" on the dashboard.

**Instant public updates.** With `PUBLIC_API_SERVER_KEY` (API) equal to `NUXT_API_SERVER_KEY` (public site) and `FRONTEND_CACHE_PURGE=true`, every save also clears the Nuxt page cache, so readers see changes at once; editors also get a **Refresh public site** button. Without the key, changes appear when the caches expire (up to about five minutes). A CDN in front of the site keeps its own copy: purge it as well, or keep its TTL short.

**Languages.** The public site reads the language list when it is built. After a language is activated or archived, rebuild and restart `apps/web`, or set `FRONTEND_DEPLOY_HOOK` so admins can trigger the build from **Languages → Rebuild public site**.

### Deploy

1. `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build` (admin) and in `apps/web`.
2. `php artisan migrate --force`, `php artisan config:cache route:cache view:cache event:cache`.
3. `php artisan horizon:terminate` (the supervisor restarts it on the new code), restart the Nuxt process.
4. `php artisan cache:warm-public` to refill the public API cache.
5. Check `GET /health` with the monitoring token: expect `ok`.

## 2. Security checklist

| Area | Control | Where |
|---|---|---|
| Admin sign-in | Admin and Developer need an authenticator app or a passkey; others are not forced | `config/security.php`, `EnsureSecondFactor` |
| Developer Console | 404 for everyone else; password re-confirmation; allowlisted Artisan; SQL reads are read-only transactions; writes are off by default and need a confirm click; every action is audit-logged | `config/developer.php`, `SqlRunner`, `ArtisanRunner` |
| Console SQL gate | `/*! … */` comments, `LOAD_FILE()`, `INTO OUTFILE` and `WITH … DELETE` are all classed as writes | `SqlRunner::isRead` |
| Impersonation | Time-limited, password/2FA changes blocked, writes audited | `HandleImpersonation` |
| Rate limits | Login 5/min per email+IP; 2FA 5/min; passkeys 10/min; contact 3/min and 20/day per IP; public API 300/min per IP (Nuxt SSR exempt via server key); `/health` 60/min | `AppServiceProvider`, `FortifyServiceProvider` |
| Headers | `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `COOP`, HSTS over HTTPS; nonce-based CSP on admin pages (Horizon excluded) | `SecurityHeaders`, `apps/web/server/middleware/security-headers.ts` |
| Article HTML | Purified on save with an allowlist; scripts, event handlers, `javascript:`/`data:` links, forms, SVG/MathML and foreign iframes are removed | `config/purify.php`, `ArticleService` |
| Uploads | Extension allowlist, content type must match the extension, pixel cap, stored under a server-chosen name, EXIF stripped | `MediaUploadRequest`, `MediaUploader` |
| Private media | `MEDIA_VISIBILITY=private` stores files privately and links expire after `MEDIA_SIGNED_URL_TTL` minutes (keep it longer than the API cache TTL) | `MediaFile` |
| Third parties | Google scripts, HTML ads and the Facebook widget load only after consent | `useConsent` |

The public site sends a CSP limited to `base-uri`, `object-src`, `frame-ancestors` and `form-action`.
A full `script-src` is deliberately not set there: AdSense and Tag Manager load from many Google origins that change over time.
Tighten it once the exact ad stack is final.

## 3. Performance

### Caching layers

1. **Redis payload cache** (`PUBLIC_API_CACHE_TTL`, default 300 s): every public API response, tagged and purged on publish/edit.
2. **Cache warming**: `cache:warm-public` every four minutes, and a queued, de-duplicated warm-up after every purge when `PUBLIC_API_WARM_AFTER_PURGE=true`.
3. **HTTP caching**: API sends `Cache-Control` with `max-age`, `s-maxage` and `stale-while-revalidate`.
4. **Nuxt SWR** (production only): home and categories 60 s, articles, tags and the gallery index 120 s, authors and single galleries 300 s, the contact page 1 h. Search results and previews are never shared.

The server HTML is identical for every visitor (consent is resolved in the browser), which is what makes the pages cacheable by the CDN.

### Budgets

Core Web Vitals targets on a mid-range phone over 4G (field p75 once there is traffic; Lighthouse until then):

| Metric | Budget |
|---|---|
| LCP | ≤ 2.5 s (home and article) |
| INP | ≤ 200 ms |
| CLS | ≤ 0.1 (images carry width/height and aspect ratio; ad slots reserve their space) |
| Lighthouse SEO | ≥ 90 on article pages |
| Initial JS | ≤ 150 kB gzip on article pages (ads and analytics load after consent and idle) |
| Public API | p95 ≤ 300 ms uncached, ≤ 50 ms cached |

Measured results and how to repeat them are in [launch.md](launch.md#2-quality-measurements). Static assets are pre-compressed at build time (`nitro.compressPublicAssets`); compress HTML and API responses at nginx or the CDN (gzip and brotli), which the Node server does not do.

Query budgets are enforced by `tests/Feature/PublicApi/QueryBudgetTest.php`: no endpoint may issue more queries for 18 stories than for 3, an article page stays within 25 queries and the home page within 30.
Lazy loading of relations is disabled outside production, so a missing `with()` fails a test instead of reaching readers.

### Slow queries

Set `DB_SLOW_QUERY_MS=500` to log every query slower than that to the default log channel.
Review the log weekly; `EXPLAIN` the statement, then add an index in a migration.
Indexes already cover the hot paths: status + publish date, category, featured, breaking, popular (`view_count`), per-locale slugs, placement + schedule for ads, and full-text search on translations.

### Images

Image uploads (JPG, PNG, GIF, WebP) are converted to WebP during the upload request, together with the `thumb`, `card`, `hero` and `og` variants. No queue worker is involved, so a large photo makes the upload itself take a few seconds.
`php artisan media:webp` converts older files and rebuilds their variants.

Upload limits are set in two places, and the smaller one wins:

| Setting | Default | Where |
| --- | --- | --- |
| Largest image | 10 MB | `MEDIA_MAX_UPLOAD_KB=10240` in `.env` |
| Largest video | 100 MB | `MEDIA_MAX_VIDEO_UPLOAD_KB=102400` in `.env` |
| PHP request size | must be at least the video limit | `upload_max_filesize = 110M` and `post_max_size = 110M` in `php.ini` |
| PHP time per request | 60 s or more | `max_execution_time = 120` in `php.ini` (WebP conversion of a large photo) |
| Web server body size | must be at least the video limit | e.g. nginx `client_max_body_size 110m;` |

If uploads fail with "The file failed to upload" or a 413 error, raise the PHP and web-server values first.

Deleted media goes to the Media Library trash and is removed for good, files included, after 30 days by the daily `model:prune` task.
Re-uploading the same file while it is in trash restores it.

Pages request the right variant through `srcset`/`sizes`, below-the-fold images are `loading="lazy"`, and the lead image is `fetchpriority="high"`.
Put a CDN in front of the media disk and set `ASSET_URL`/the disk URL to the CDN host.

## 4. Backups and restore

* **Nightly**: with `DEVELOPER_BACKUP_DAILY=true` the scheduler runs `backup:run --only-db` and `backup:clean` at `DEVELOPER_BACKUP_DAILY_AT` (default 02:00).
  Retention is in `config/backup.php`.
* **Off-site copy (do this in production)**: by default backups are written to the `local` disk, on the same server as the database, so losing the server loses the backups too.
  Fill in the `AWS_*` values in `.env` (any S3-compatible storage works), then set `'disks' => ['local', 's3']` under `backup.destination` in `config/backup.php` and run `php artisan config:cache`.
  Run `php artisan backup:run --only-db` once and check that the file appears in the bucket.
* **Monitoring**: `/health` reports `warn` when the newest backup is more than 30 hours old or missing.
  The same problem shows as a yellow notice on the admin dashboard for anyone who can change site settings, so a silent failure gets noticed.
* **Restore** (Developer Console → Backups, or Database dumps for an uploaded file):
  1. Set `DEVELOPER_DB_IMPORT_ENABLED=true` and reload config.
  2. Pick the backup, type `IMPORT`. A safety backup of the current database is taken first (unless skipped).
  3. After the import: `php artisan cache:clear`, `php artisan cache:warm-public`, `php artisan queue:restart`.
  4. Set `DEVELOPER_DB_IMPORT_ENABLED=false` again.
* **Drill**: restore the latest production backup into staging once a month and check an article page and the admin sign-in.

## 5. Monitoring

| Check | How |
|---|---|
| Liveness | `GET /up` (no auth) |
| Detailed health | `GET /health` with `Authorization: Bearer $HEALTH_CHECK_TOKEN`; 200 for `ok`/`warn`, 503 for `fail`; covers database, cache, media disk, queue/Horizon, scheduler heartbeat, backups |
| Queues | Horizon at `/horizon` (Developer role only); alert on `LongWaitDetected` |
| Errors and logs | Developer Console → Logs; ship `storage/logs` to your log service |
| Uptime | Point the monitor at `/health` and at `NUXT_PUBLIC_SITE_URL/` |

## 6. AI writing assistant

Off until it is switched on **and** the chosen provider has an API key; until then the admin shows no AI buttons and `/dashboard/ai/*` answers 503.
It uses the [Laravel AI SDK](https://laravel.com/docs/ai-sdk) (`config/ai.php` for providers, `config/news.php` → `ai` for the newsroom defaults).

**Two ways to configure it**

1. **Admin panel (recommended):** *Administration → AI Assistant* (permission `ai_assistant_manage`, Admin by default; not given to Editors). Provider, model, backup providers, per-tool switches, limits, house-style notes, **Test connection** and the 30-day usage live there. Changes apply at once; no deploy or config cache needed.
2. **`.env`:** the table below. These values are the **defaults**; anything saved in the panel wins, and *Back to defaults* in the panel forgets the saved values again.

**API keys** can be saved in the panel or set in `.env`. Saved keys:
* are encrypted with `APP_KEY` in `ai_credentials`, never returned to the browser (the page shows only the last four characters), kept out of the activity log and the cache (only ciphertext is cached), and need the user's password to add, replace or remove;
* take priority over a key from `.env` for the same provider; removing a saved key falls back to the `.env` one;
* stop working if `APP_KEY` is changed. The assistant then reports "needs an API key" and the keys must be entered again.

Set `AI_ASSISTANT_LOCK_ENV=true` (for example in production, where keys come from deployment secrets) to make the panel read-only and ignore everything saved in it; only `.env` counts.

| Setting (`apps/api/.env`) | Default | Notes |
|---|---|---|
| `AI_ASSISTANT_ENABLED` | `false` | Master switch |
| `AI_ASSISTANT_PROVIDER` | `openai` | `openai`, `anthropic` or `gemini` |
| `OPENAI_API_KEY` / `ANTHROPIC_API_KEY` / `GEMINI_API_KEY` | empty | Only the chosen provider's key is required |
| `AI_ASSISTANT_MODEL` | provider default | e.g. a cheaper model for the newsroom |
| `AI_ASSISTANT_FAILOVER` | empty | Comma list of providers tried when the main one is rate limited or down (each needs its key) |
| `AI_ASSISTANT_TIMEOUT` | `60` | Seconds per request |
| `AI_ASSISTANT_MAX_INPUT_CHARS` | `12000` | Longer story text is cut before it is sent (caps cost) |
| `AI_ASSISTANT_PER_MINUTE` | `20` | Per user; 429 above it |
| `AI_ASSISTANT_DAILY_LIMIT` | `200` | Per user per day, failed calls included; `0` = unlimited |

* **Enabling**: run `php artisan migrate --force` once, then open *Administration → AI Assistant*, add a key, press **Test connection**, switch it on and save (or set the `.env` values and `php artisan config:cache`). The migrations create `ai_usage_logs` and `ai_credentials` and grant the new permissions: `ai_assistant_access` / `ai_assistant_draft` to Admin and Editor, `ai_assistant_access` to Reporter, and `ai_assistant_manage` to Admin. Adjust them under *Roles & Permissions*.
* **Privacy**: the story text in the editor is sent to the provider. Check the provider's data-retention terms (API data is usually not used for training, but confirm) before switching it on, and tell the newsroom (see [playbooks.md](playbooks.md#using-the-ai-assistant)).
* **Cost**: every request is logged in `ai_usage_logs` with user, tool, provider, model and token counts, never the text. The AI Assistant panel (and Developer Console → Overview) shows the last 30 days: requests, failures, tokens in/out, per-tool counts and top users. *Test connection* requests count too (tool `test`). Compare tokens with the provider's price list monthly.
* **Safety**: answers are suggestions only and are never saved by the server; HTML from translations and drafts goes through the same purifier as saved articles, and field lengths are clipped to the article form's limits.
* **Failures**: a provider error answers 502 with a friendly message and writes a `warning` log line (`AI assistant request failed`) with the tool and error; check the key, the provider's status page and the failover list.

## 7. Developer Console review (Phase 6)

Findings from the review, and what changed:

* Allowlist, blocklist and typed-confirmation lists were consistent; destructive Artisan commands cannot run when `DB::prohibitDestructiveCommands` is active in production.
* The SQL classifier could be fooled by MySQL conditional comments, `LOAD_FILE()` and `WITH … DELETE`; all three are now treated as writes (and therefore refused while `DEVELOPER_SQL_WRITE_ENABLED=false`). Tests added.
* Restoring a backup that does not exist answered 500 instead of 404; fixed.
* Keep `DEVELOPER_SQL_WRITE_ENABLED=false` and `DEVELOPER_DB_IMPORT_ENABLED=false` outside maintenance windows; every use is recorded in the Developer activity log.
