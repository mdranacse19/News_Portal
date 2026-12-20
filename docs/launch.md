# Soft launch

What was measured before launch, the support set-up, and the checklist to sign off.
Environment and runbooks are in [operations.md](operations.md); newsroom how-tos are in [playbooks.md](playbooks.md).

## 1. Seed data

| Command | What it does | Safe in production |
|---|---|---|
| `php artisan db:seed` | Permissions, roles, the nine categories, SEO defaults; outside production also the five staff accounts and the demo newsroom | Yes: demo users and content are skipped when `APP_ENV=production` |
| `php artisan db:seed --class=CategorySeeder` | The category structure only. Re-runnable; renamed categories are not reset | Yes |
| `php artisan db:seed --class=SeoDefaultSeeder` | Site name and default description per language. Existing rows are kept | Yes |
| `php artisan db:seed --class=DemoContentSeeder` | 18 fictional bilingual stories, 3 authors, 6 tags, 3 galleries, generated images, a homepage layout. Skipped when articles exist | **Refuses to run** |
| `php artisan news:seed-demo` | A larger test newsroom that works on a database that already has content; see below | **Refuses to run** without `--force` |

### Demo news for testing (`news:seed-demo`)

Fills the site with realistic sample news so every page can be tested: 26 original bilingual stories by default, covering National, International, Politics, Sports, Business and economy, Technology, Education, Health, Entertainment, Environment and Lifestyle.

| Option | Effect |
|---|---|
| *(none)* | 26 hand-written stories (21 published, 2 scheduled, 1 in review, 1 draft, 1 archived) with kickers, summaries, SEO fields, tags, captioned images, featured / breaking flags and view counts for "most read" |
| `--count=60` | Make sure 60 demo stories exist; stories beyond the 26 are short district briefs (up to 202) |
| `--photos` | Download freely licensed stock photos (Lorem Picsum, Unsplash licence) instead of generated artwork; falls back to artwork offline |
| `--fetch` | Also add up to `--fetch-limit=10` real headlines from public RSS feeds (BBC, Al Jazeera). Only the headline, the publisher's own summary and a link are stored, with attribution; bodies are never copied, images are generated |
| `--feed=URL` | Read these RSS feeds instead of the built-in list (repeatable) |
| `--purge` | Remove everything the command created; tags, categories, authors and images that real content now uses are kept |

It also adds subcategories (Politics, Education, Health, Environment, Banking & Finance, Cricket, Football) under the existing sections, 11 journalist profiles with photos and bios, 32 tags, 5 breaking-news ticker items, 2 photo galleries and a video gallery of Creative Commons films, 4 banners, 5 ads with delivery numbers, a homepage layout (on an empty homepage; otherwise only missing Featured / Video blocks are appended) and 6 reader messages in the contact inbox.

Re-running never duplicates or changes anything: existing categories and tags are reused by slug, stories whose slug is already taken are skipped, and every row the command creates is recorded in `settings` (group `demo_content`). Demo authors use `@demo.newsportal.test` addresses and demo ads and banners start with `[Demo]`.

The schema has no comments or SEO-keywords fields, so tags act as keywords and reader messages stand in for comments.
`php artisan db:seed --class=DemoNewsSeeder` runs the same generator with its defaults.

Categories (confirm with the client before launch): News, Bangladesh, World, Sports, Business, Entertainment, Technology, Lifestyle, Opinion.
Rename or reorder them in **Categories**; the slugs of renamed categories change, so do this before the site is public.

## 2. Quality measurements

Measured on a production build with a seeded database, Lighthouse 12, mobile profile (simulated slow 4G, 4x CPU slowdown).
These are lab numbers from a development machine, so treat them as a floor to compare against, not as field data.

| Page | Performance | Accessibility | Best practices | SEO | LCP | CLS | TBT |
|---|---|---|---|---|---|---|---|
| Home (en) | 93 | 100 | 100 | 100 | 2.7 s | 0 | 80 ms |
| Article (en) | 96 | 100 | 100 | 100 | 2.3 s | 0 | 100 ms |
| Home (bn) | 78 | 100 | 100 | 100 | 4.1 s | 0 | 80 ms |
| Category (en) | 83 | 100 | 100 | 100 | 3.5 s | 0 | 60 ms |

Budget check ([operations.md](operations.md)): only the article page is inside the 2.5 s LCP budget. The Bengali home page and the category page were each the first request to a freshly started server, so they include a cold cache render, and the two pages were not re-measured; the English home page, measured warm, is 0.2 s over. **Open item:** re-measure all four pages on staging (warm, behind the CDN) and compare against the budget before launch. CLS is 0 everywhere and accessibility, best practices and SEO are 100 on all four.

Things found and fixed during this pass:

* A hydration crash on every page (the consent banner), which also produced a console error and wasted client work.
* Wrong language-switch links in the server HTML on story, category, author and tag pages.
* Render-blocking web fonts; the font stylesheet now loads without blocking the first paint.
* JS and CSS were sent uncompressed; they are now pre-compressed (gzip and brotli).

Repeat on staging with: `npx lighthouse https://staging.example.com/ --only-categories=performance,accessibility,best-practices,seo`.

## 3. Accessibility (WCAG 2.2 AA)

**Public site**: automated audit passes (Lighthouse accessibility 100). It also has a skip link, visible focus outlines and `prefers-reduced-motion` support (the breaking strip stops moving).

**Admin** (axe-core run against the main admin screens as the Developer user): colour contrast, page headings, table-header names, the tag input's name, the sign-in screens' `main` landmark and the Security page were fixed. Changes: primary buttons use a darker green, muted text and destructive text are darker, every page title is now the page's `h1`, icon-only action columns have a screen-reader header.

Known remaining items:

| Item | Where | Why it is left |
|---|---|---|
| Interactive tag chips inside the tag combobox | Article form | Structural limit of the PrimeVue multi-select AutoComplete; every ARIA workaround produced a worse violation. The field is named and fully keyboard-operable |
| Page content outside landmarks (best practice, not a WCAG failure) | Sidebar group labels | Cosmetic for screen readers; fix when the sidebar component is next touched |

**Manual checks before launch** (do on staging, on a phone and a desktop):

- [ ] Tab through home, an article, search and the contact form: order is logical and the focus ring is always visible.
- [ ] Contact form errors are announced and tied to their fields.
- [ ] Zoom to 200 % and 400 %: nothing is cut off or overlaps.
- [ ] Switch language: `lang` changes, the switch link lands on the translated story.
- [ ] Screen reader pass (NVDA/TalkBack) on one article.

## 4. Support channels

Readers can reach the newsroom through:

| Channel | Where it is set | Who handles it |
|---|---|---|
| **Contact form** | Always on; messages land in **Contact Messages** and an email goes to the *notify* address | Moderator, then Editor for tips and corrections |
| **Email** | *Site Settings → General → Public contact email* (shown in the footer) | Moderator |
| **Phone** | *Site Settings → General → Public phone* (shown in the footer) | Desk on duty |
| **Chat** (optional) | *Site Settings → General → Chat link*: any https link, such as WhatsApp (`wa.me`) or Messenger (`m.me`). Shown in the footer and on the contact page. No third-party script is loaded | Desk on duty |
| **Hours** | *Site Settings → General → Support hours* (shown on the contact page) | n/a |

Suggested response targets: contact form and email within one working day; corrections the same day; chat during published hours.

Internal escalation: Reporter → Editor → Admin → Developer (see *When to call a developer* in the playbooks).
Keep a short list of names and phone numbers for each step with the launch sign-off.

## 5. Soft launch checklist

**Content and editorial**
- [ ] Category structure confirmed with the client; names and order final.
- [ ] Demo content **not** present (`php artisan tinker --execute 'echo App\Models\Article::count();'` shows real counts only).
- [ ] Real About, Contact details, social links, support hours, optional chat link saved in Site Settings.
- [ ] SEO defaults edited to the real site name and description in both languages; a default share image is set.
- [ ] Editors and reporters have accounts with the right roles; each has finished the playbook walk-through.
- [ ] A test story went Draft → Review → Scheduled → Published on staging, and Archived.

**Security and access** (see [operations.md](operations.md#2-security-checklist))
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, HTTPS everywhere, `ADMIN_REQUIRE_2FA=true`.
- [ ] Every Admin and the Developer have set up two-factor sign-in.
- [ ] Seeded `@newsportal.test` accounts do not exist in production; passwords are unique.
- [ ] `DEVELOPER_SQL_WRITE_ENABLED=false`, `DEVELOPER_DB_IMPORT_ENABLED=false`.
- [ ] `HEALTH_CHECK_TOKEN` set and the uptime monitor uses it.

**Performance and SEO**
- [ ] Staging Lighthouse run on home, an article and a category meets the budgets.
- [ ] `NUXT_PUBLIC_INDEXABLE=true` in production only (staging stays `false`).
- [ ] `robots.txt` and `/sitemap.xml` open and list real pages; sitemap submitted in Search Console.
- [ ] Analytics fires only after consent; the consent banner works on mobile.
- [ ] Ads: placements checked on a phone; no layout shift when they load.

**Operations**
- [ ] Horizon running under a supervisor; the scheduler cron is installed once.
- [ ] `/health` shows `ok` (database, cache, media, queue, scheduler, backup).
- [ ] A backup exists and was restored into staging at least once.
- [ ] Alerts go to a person who will see them; log shipping or retention agreed.
- [ ] Rollback plan: previous release kept, last backup identified, who decides.

**Sign-off**

| Area | Name | Date | OK |
|---|---|---|---|
| Editorial lead | | | |
| Technical lead | | | |
| Client | | | |

Launch is done when editors can publish a story without developer help, as in the exit criterion of the task list.
