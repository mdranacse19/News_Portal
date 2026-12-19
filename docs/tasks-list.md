# News Portal — Tasks List

> Working checklist derived from the development plan.
> Architecture (locked): **Laravel 13 + Inertia/Vue 3 admin** + **Nuxt SSR public** + **Tailwind** + **bn/en**.
> Reference: TileCore RBAC + Developer Console · Public UX inspired by BBC Bengali.
>
> Status legend: `[ ]` todo · `[~]` in progress · `[x]` done

---

## Phase 0 — Foundations

**Goal:** Runnable monorepo skeleton. Login to empty admin; Nuxt homepage shell with locale switcher.

- [x] **P0.1** Scaffold Laravel 13 in `apps/api` (Fortify, Vite, Inertia, Tailwind 4, PrimeVue 4)
- [x] **P0.2** Scaffold Nuxt in `apps/web` (SSR, Tailwind, `@nuxtjs/i18n` with `bn` default + `en`, image module)
- [x] **P0.3** Docker Compose: MySQL, Redis, Mailpit, MinIO (S3-compatible media)
- [x] **P0.4** Coding standards: Pint, ESLint/Prettier, Pest, conventional commits
- [x] **P0.5** Base domain folders: `app/Domains/{News,Media,Ads,Cms,Core}/` + Policies/Actions layout
- [x] **P0.6** Root README with how to run `api` + `web` locally
- [x] **P0.7** Shared `.env.example` files for api and web

**Exit criteria:** Admin login works; Nuxt shows branded shell + `বাংলা` / `English` toggle.

---

## Phase 1 — Identity, RBAC, Developer Console

**Goal:** TileCore-style roles/permissions (single-tenant) + Developer Console + impersonation.

### 1.1 Auth & users

- [x] **P1.1** Fortify login / logout / password reset / email verify
- [x] **P1.2** User model + admin Users CRUD (list, create, edit, soft delete)
- [x] **P1.3** Seed Developer + Admin users for local/dev

### 1.2 Roles & permissions (TileCore pattern)

- [x] **P1.4** Install `spatie/laravel-permission` (teams **off** for single-tenant)
- [x] **P1.5** Custom `Role` model (soft deletes + metadata flags if needed)
- [x] **P1.6** `Permissions` enum + attributes (`Module`, `Group`, `Abilities`, `Description`)
- [x] **P1.7** Permission modules: `user`, `role`, `article`, `category`, `tag`, `author`, `media`, `gallery_photo`, `gallery_video`, `banner`, `advertisement`, `adsense`, `breaking_news`, `homepage_section`, `contact_message`, `setting`, `seo`, `analytics`, `activity_log` (+ optional `newsletter`)
- [x] **P1.8** Naming convention `{module}_{ability}` (`article_access`, `article_publish`, …)
- [x] **P1.9** `PermissionSeeder` + `RoleSeeder` (Developer, Admin, Editor, Reporter, Moderator)
- [x] **P1.10** `Gate::before` bypass for Developer role
- [x] **P1.11** Route `can:` middleware + Policies pattern
- [x] **P1.12** Share `auth.permissions` / `auth.roles` / `auth.isDeveloper` to Inertia
- [x] **P1.13** Frontend `hasPermission()` helper; gate sidebar/actions
- [x] **P1.14** Roles UI: Index / Create / Edit with PrimeVue permission tree

### 1.3 Developer Console (TileCore port)

- [x] **P1.15** `config/developer.php` + `DEVELOPER_*` env flags
- [x] **P1.16** `EnsureDeveloper` middleware (404 hide, no access while impersonating)
- [x] **P1.17** Password confirm (+ optional 2FA) on console tools
- [x] **P1.18** Overview tab (health, clear caches, maintenance mode)
- [x] **P1.19** SQL tab (schema browser, runner, write confirm)
- [x] **P1.20** Artisan tab (allowlisted commands)
- [x] **P1.21** Database dumps tab (upload / import)
- [x] **P1.22** Backups tab (Spatie backup list/create/download/restore)
- [x] **P1.23** Logs tab (tail / filter / download / clear)
- [x] **P1.24** Activity tab (`log_name = developer`)
- [x] **P1.25** Impersonation from Users list + banner + leave action
- [x] **P1.26** Feature tests for Developer access, SQL/Artisan gates, impersonation

**Exit criteria:** Role tree admin works; only Developer sees console; impersonation works.

---

## Phase 2 — Core CMS data model

**Goal:** Editorial content model + admin CRUD + media pipeline.

### 2.1 Schema & models

- [x] **P2.1** Migrations: `categories` (nested `parent_id`, locale slugs, sort, status)
- [x] **P2.2** Migrations: `articles` + `article_translations` (workflow statuses, flags, SEO)
- [x] **P2.3** Migrations: `tags` + translations + `article_tag`
- [x] **P2.4** Migrations: `authors` (bio, photo, social)
- [x] **P2.5** Migrations: `media_files`
- [x] **P2.6** Migrations: `galleries` + `gallery_items`
- [x] **P2.7** Migrations: `banners` / `advertisements` (placements, schedule)
- [x] **P2.8** Migrations: `homepage_sections`
- [x] **P2.9** Migrations: `contact_messages`, `settings`, `seo_defaults`
- [x] **P2.10** Spatie activity log for content changes
- [x] **P2.11** Indexes: unique `(locale, slug)`; `(status, publish_at)`; FULLTEXT search fields

### 2.2 Editorial workflow

- [x] **P2.12** Status flow: `draft → review → scheduled → published → archived`
- [x] **P2.13** Soft deletes on articles/categories
- [x] **P2.14** Preview token for unpublished articles
- [x] **P2.15** Bulk actions: publish, unpublish, feature, assign category
- [x] **P2.16** (Optional v1.1) `article_revisions` history

### 2.3 Media pipeline

- [x] **P2.17** Admin upload (Intervention Image)
- [x] **P2.18** Image variants: thumb, card, hero, og
- [x] **P2.19** Disk strategy: private → public/CDN URL; size/mime limits
- [x] **P2.20** Video: upload or external YouTube/Facebook URL

### 2.4 Admin CRUD

- [x] **P2.21** Categories CRUD (tree, bn/en fields)
- [x] **P2.22** Tags CRUD
- [x] **P2.23** Authors CRUD
- [x] **P2.24** Media library UI
- [x] **P2.25** Articles CRUD (rich editor, locale tabs, SEO panel, featured/breaking flags)
- [x] **P2.26** Policies wired for article/category/media permissions
- [x] **P2.27** Stub public API read endpoints (minimal) for smoke tests

**Exit criteria:** Editors can create/publish a bilingual article with media in admin.

---

## Phase 3 — Public API for Nuxt

**Goal:** Versioned `/api/v1` with Redis cache/purge and SEO payloads.

- [x] **P3.1** API route group `/api/v1` + CORS / Sanctum SPA config for Nuxt origin
- [x] **P3.2** `GET /locales`
- [x] **P3.3** `GET /home` (breaking, featured, latest, popular, sections, banners)
- [x] **P3.4** `GET /categories` + `GET /categories/{slug}`
- [x] **P3.5** `GET /articles` (filters, pagination) + `GET /articles/{slug}` (related)
- [x] **P3.6** `GET /search?q=`
- [x] **P3.7** `GET /galleries` + `GET /galleries/{slug}`
- [x] **P3.8** `GET /authors/{slug}`
- [x] **P3.9** `POST /contact` (validation + rate limit)
- [x] **P3.10** `GET /ads/{placement}`
- [x] **P3.11** SEO payload on responses (`title`, `description`, `og`, `canonical`, `hreflang`)
- [x] **P3.12** Redis tagged cache (home / article / category)
- [x] **P3.13** Cache purge on publish/update/delete
- [x] **P3.14** API resource transformers / consistent JSON shape
- [x] **P3.15** Feature tests for public endpoints

**Exit criteria:** Nuxt can fetch home + article with cache headers.

---

## Phase 4 — Public UX (BBC Bengali–inspired)

**Goal:** Production-quality public reading experience for bn + en.

### 4.1 Design system

- [x] **P4.1** CSS variables: brand red/ink editorial tokens (avoid purple/cream defaults)
- [x] **P4.2** Typography: Bangla-capable fonts (e.g. Hind Siliguri / Noto Sans Bengali + Latin pair)
- [x] **P4.3** Layout primitives: masthead, sticky category nav, section rhythm
- [x] **P4.4** Motion: sticky nav reveal, image fade-in, share bar appear

### 4.2 Pages & routes

- [x] **P4.5** `/{locale}` home — breaking strip, lead hero (full-bleed), supporting stack, sections
- [x] **P4.6** `/{locale}/category/{slug}` — hub + subcategories
- [x] **P4.7** `/{locale}/article/{slug}` — byline, time, body, media, related, share bar
- [x] **P4.8** `/{locale}/search`
- [x] **P4.9** `/{locale}/gallery/...` (photo + video)
- [x] **P4.10** `/{locale}/contact`
- [x] **P4.11** Locale switcher preserving path where possible
- [x] **P4.12** Responsive polish: mobile / tablet / desktop

### 4.3 SEO & social

- [x] **P4.13** SSR meta + Open Graph images
- [x] **P4.14** JSON-LD `NewsArticle`
- [x] **P4.15** Sitemap + robots.txt
- [x] **P4.16** hreflang bn/en
- [x] **P4.17** Web Share API + Facebook / X / WhatsApp links

**Exit criteria:** Home + article + category usable in bn/en; Lighthouse SEO path ready.

---

## Phase 5 — Ads, galleries, integrations

**Goal:** Monetization + galleries + analytics/social live.

- [x] **P5.1** Banner slots admin CRUD (schedule, priority) + public render by placement
- [x] **P5.2** Custom ads (image/HTML/script) + lazy load + consent-aware hooks
- [x] **P5.3** AdSense settings (publisher + slot IDs) + Nuxt injection per page type
- [x] **P5.4** Photo gallery admin (album + ordered images) + public grid/lightbox
- [x] **P5.5** Video gallery admin (YouTube/FB/upload) + public embed player
- [x] **P5.6** Social embeds settings (Facebook page, YouTube channel) + footer/sidebar blocks
- [x] **P5.7** Google Analytics / GTM measurement ID in settings + Nuxt plugin
- [x] **P5.8** Contact inbox in admin + email notification
- [x] **P5.9** Homepage sections admin (breaking, featured grid, category rows)

**Exit criteria:** Ads render by placement; galleries public; GA fires; contact inbox works.

---

## Phase 6 — Security, performance, ops

**Goal:** Hardened, cacheable, monitorable release candidate.

### 6.1 Security

- [x] **P6.1** 2FA required for Admin/Developer
- [x] **P6.2** CSP + secure headers
- [x] **P6.3** Rate limits: login, contact, public API
- [x] **P6.4** XSS-safe article HTML (allowlist / purifier)
- [x] **P6.5** Upload validation; signed URLs for private media
- [x] **P6.6** Review Developer Console allowlists + SQL write gate + audit

### 6.2 Performance

- [x] **P6.7** Redis page/fragment cache tuned for production TTLs
- [x] **P6.8** Eager loading + API pagination budgets
- [x] **P6.9** Nuxt ISR/SWR where appropriate
- [x] **P6.10** Image CDN variants + below-fold lazy load
- [x] **P6.11** Queues: image processing, email, cache warm, sitemap rebuild
- [x] **P6.12** MySQL slow-query review

### 6.3 Ops

- [x] **P6.13** Scheduled Spatie DB backups + Dev Console restore path
- [x] **P6.14** Horizon for queues
- [x] **P6.15** Health check endpoint
- [x] **P6.16** Staging + production env parity docs

**Exit criteria:** Security checklist passed; CWV budget defined; backups verified.

---

## Phase 7 — Soft launch & content ops

**Goal:** Editorial-ready soft launch.

- [x] **P7.1** Seed category IA (News, Bangladesh, World, Sports, Business, Entertainment, Technology, Lifestyle, Opinion — confirm with client) — seeded; client confirmation is on the [launch checklist](launch.md#5-soft-launch-checklist)
- [x] **P7.2** Sample bn/en articles + media for demos
- [x] **P7.3** Editorial role playbooks (Reporter / Editor / Admin) — [playbooks.md](playbooks.md)
- [x] **P7.4** Lighthouse / Core Web Vitals pass on home + article — [launch.md](launch.md#2-quality-measurements); re-measure all pages on staging (bn home and category not yet within budget on a cold run)
- [x] **P7.5** Accessibility: WCAG 2.2 AA (contrast, keyboard, skip links, alt text)
- [x] **P7.6** Support channels documented (email / chat / phone); optional chat widget setting
- [ ] **P7.7** Soft launch checklist sign-off — checklist and sign-off table are in [launch.md](launch.md#5-soft-launch-checklist); needs the team to complete it on staging

**Exit criteria:** Editors can run the site without developers for daily publishing.

---

## Phase 8 — AI writing assistant

**Goal:** Suggestions in the article editor that a person always reviews; nothing is saved or published by the AI.

- [x] **P8.1** Laravel AI SDK (`laravel/ai`) with OpenAI, Anthropic or Gemini chosen in `.env` (`AI_ASSISTANT_*`), optional failover chain; off by default
- [x] **P8.2** `ai_assistant` permission (`access`, `draft`); Admin and Editor get both, Reporter gets `access` (data migration for existing roles)
- [x] **P8.3** Seven structured agents with newsroom rules: headlines + kicker, summary, SEO title/description, translate bn↔en, rewrite selection, tags + category, draft from notes
- [x] **P8.4** `WritingAssistant` service: input cut-off, length limits matching the article form, purified HTML, tag/category matching, per-user daily cap, usage log without story text
- [x] **P8.5** Dashboard endpoints under `/dashboard/ai/*` with form requests and a per-minute rate limit
- [x] **P8.6** Editor UI: AI panel per language tab, **Rewrite** button on the body toolbar, draft-from-notes dialog, confirmation before replacing filled fields
- [x] **P8.7** Developer Console → Overview: 30-day usage, tokens, per-tool counts and top users
- [x] **P8.8** Pest tests with `Agent::fake` (every tool, permissions, limits, sanitising, provider failure); playbook and operations docs
- [x] **P8.9** Administration → **AI Assistant** panel (`ai_assistant_manage`, Admin by default): provider, model, backup providers, per-tool switches, limits, house-style notes, usage, **Test connection**
- [x] **P8.10** API keys saved from the panel: encrypted, write-only (last four shown), password to change, never in the activity log; `.env` stays the fallback and `AI_ASSISTANT_LOCK_ENV` makes the panel read-only

**Exit criteria:** With a provider key set, an Editor can get each suggestion and apply it in one click; with the assistant off, the editor looks and behaves as before.

---

## Admin sidebar (implementation checklist)

Mirror as nav groups when wiring the dashboard:

- [x] Dashboard (KPIs)
- [x] Content — Articles, Categories, Tags, Authors, Breaking
- [x] Media — Library, Photo galleries, Video galleries
- [x] Homepage — Sections, Featured slots
- [x] Monetization — Banners, Ads, AdSense
- [x] Engagement — Contact messages
- [x] Users — Users, Roles
- [x] Settings — Site, SEO, Analytics, Social, Integrations
- [x] Developer Console — Developer only

---

## Out of scope for v1 (backlog)

- [ ] Reader accounts / comments / paywall
- [ ] Native mobile apps
- [ ] Multi-publication tenancy (Spatie teams)
- [ ] Live blogs / election modules

---

## How to use this file

1. Work **one phase at a time**; do not start Phase N+1 until that phase’s exit criteria pass.
2. Check items as you finish; use `[~]` while in progress.
3. Keep architecture decisions in the plan file; keep **this file** as the day-to-day checklist only.
4. Optional: add `Owner: Name` after a task if splitting work.
