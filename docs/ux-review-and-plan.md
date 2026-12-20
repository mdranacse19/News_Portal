# Usability review and improvement plan

Review date: 19 Dec 2026. Scope: the admin dashboard (`apps/api`), the public site (`apps/web`), and the operational workflow that connects them (setup, background processes, caching, documentation).

The goal is simple: **an average person — a reporter, an editor, an admin, or a junior operator — should be able to understand the whole workflow without asking a developer.**

---

## 1. Summary

The product is feature-rich and technically solid, but it assumes the user already knows how the pieces fit together. The biggest problems fall into five themes:

1. **Silent data loss and unsafe actions.** A language tab without a headline is thrown away on save, there is no unsaved-changes warning, bulk Publish has no confirmation, and media deletes are permanent.
2. **An editorial workflow that lives outside the software.** Nobody is notified when a story is submitted, approved or sent back; there is no place for review notes; a reporter can edit a live story and the change goes public immediately.
3. **"Why isn't my change showing?"** Public pages are cached for 1–5 minutes, scheduled stories need a background scheduler that the dev command doesn't start, and language changes need a rebuild of the public site. None of this is visible in the admin.
4. **Jargon and inconsistent naming.** Slugs, placement keys, BCP 47 tags, `.env`, "Nuxt", "color tokens"; one page called four different names; three different "site name" settings.
5. **Gaps on the public site.** No About/Privacy/Terms pages, a cookie choice that can't be changed, a language switch that silently drops the reader on the homepage, and Bangla text leaking onto English pages.

| Severity | Count | Meaning |
|---|---|---|
| High | 15 | Loses work, publishes by accident, blocks a normal task, or breaks legal/trust expectations |
| Medium | 36 | Regularly confuses users or wastes time |
| Low | 8 (several bundle many small items) | Polish, wording, edge cases |

---

## 2. How the workflow works today

A short description of the system as implemented, so the findings make sense.

**People and permissions** (seeded in `app/Services/RoleService.php`):

| Role | What they can do |
|---|---|
| Reporter | Write and edit **their own** stories, create tags, upload media, use the AI assistant. Cannot publish or delete. |
| Editor | Everything about content: all stories, publishing, categories, tags, authors, breaking news, media, galleries, homepage sections, contact messages. No site settings, ads, appearance, languages or users. |
| Moderator | Contact messages only. |
| Admin | Everything except the Developer Console. Protected role. |
| Developer | Hidden role; everything plus the Developer Console and Horizon. |

**Story lifecycle** (`app/Enums/ArticleStatus.php`): Draft → In review → Scheduled or Published → Archived. Moving into or out of Scheduled, Published or Archived needs the publish permission.

**From save to visible on the public site:**

1. The editor saves; a revision is stored and the API cache is cleared.
2. Scheduled stories go live only when the scheduler runs `articles:publish-scheduled` every minute.
3. The public site (Nuxt) keeps its own page cache for 60–300 seconds, and API responses carry `s-maxage=300` for CDNs. Nothing clears these on save, so edits and takedowns appear after a delay.
4. Images are converted to WebP synchronously during upload.
5. The language list is read when the public site is built or started, so adding or removing a language needs a rebuild.

**Existing documentation:** `README.md`, `docs/operations.md`, `docs/playbooks.md`, `docs/launch.md`, `docs/tasks-list.md`. Missing: a per-screen user guide, a glossary, and a "my change isn't showing" troubleshooting page.

---

## 3. Findings

Paths are relative to `apps/api/` for the admin and backend, and `apps/web/` for the public site.

### 3.1 Data safety and accidental actions

| # | Sev | Finding | Where | Fix |
|---|---|---|---|---|
| S1 | High | A language tab with no headline is **silently discarded** on save, even if body and summary are filled. Clearing a headline deletes that translation. | `app/Http/Requests/Concerns/ValidatesTranslations.php:78` | Validation error "Add a headline or clear this tab" when any other field has content. |
| S2 | High | No warning when leaving the article editor with unsaved changes; no autosave. | `resources/js/components/articles/ArticleForm.vue` | Inertia `router.on('before')` + `beforeunload` guard; draft autosave every 60 s. Reuse for all long forms. |
| S3 | High | Bulk **Publish / Unpublish / Mark breaking** run instantly with no confirmation. | `pages/dashboard/articles/Index.vue:165` | Confirm dialog naming the count and the effect ("Publish 4 stories now?"). |
| S4 | High | Media **delete is permanent** and doesn't say where the file is used. | `pages/dashboard/media/Index.vue:133` | Show "Used in N stories"; soft-delete with a Trash view. |
| S5 | Medium | "Move to category…" applies the moment a category is picked; shown even without permission. | `pages/dashboard/articles/Index.vue:336` | Confirm, and hide without `article_update_any`. |
| S6 | Medium | Unpublish resets the story to Draft and **erases the original publish date**. | `app/Services/ArticleService.php:96` | Keep the first-published date; say "Moves back to Draft" on the button. |
| S7 | Medium | AI "Tags & category" overwrites the chosen category without asking. | `components/articles/AiAssistant.vue:265` | Show a suggestion chip; apply on click. |
| S8 | Medium | Editing a breaking alert (even a typo) resets its expiry to 6 h from now. | `pages/dashboard/breaking/Index.vue:208`, `BreakingNewsController.php:320` | Keep the existing expiry unless changed. |
| S9 | Medium | Galleries say "Move to trash" but there is no trash or restore. Tags and authors delete permanently, categories go to trash. | `routes/dashboard.php:123` | One consistent model: everything goes to Trash with Restore. |
| S10 | Medium | Category delete says "You can restore it later" then fails if it still has stories. | `CategoryController.php:103` | Check before confirming; offer "Move N stories to…". |
| S11 | Medium | "Reply by email" marks the message Replied even if nothing is sent. | `pages/dashboard/contact/Show.vue:118` | Separate "Mark as replied" action. |
| S12 | Medium | Any user, including the only Admin, can delete their own account; changing email locks the user out until verified. | `ProfileController.php:36,49` | Block self-delete for the last Admin; warn before email change. |
| S13 | Medium | Interface-text editor drops unsaved edits when switching language. | `pages/dashboard/languages/Interface.vue:116` | Dirty-state guard. |

### 3.2 Editorial workflow and feedback

| # | Sev | Finding | Where | Fix |
|---|---|---|---|---|
| W1 | High | **No notifications** when a story is submitted for review, approved, sent back or published. No field for reviewer notes. | Only notification in the app is for contact messages | In-app notification bell + optional email; "Send back with note" action storing a review comment. |
| W2 | High | A reporter can keep editing a **published** story and changes go live immediately (same-status saves need no publish right). | `ArticleRequest.php:100`, `ArticlePolicy.php:30` | For users without publish right, editing a live story creates a pending revision or moves it to In review. Needs a product decision (see §5). |
| W3 | Medium | Status is a dropdown plus a generic "Save changes" button; publishing has no confirmation. | `ArticleForm.vue:497,610` | Action-specific primary button: "Save draft", "Submit for review", "Schedule for 21 Dec 09:00", "Publish now". |
| W4 | Medium | Save messages say "Article was saved." with no next step. | `ArticleController` flash messages | Status-aware toast: "Published — live on the site in about 2 minutes. View story". |
| W5 | Medium | Schedule picker shows browser time; server runs UTC; no time zone shown. | `ArticleForm.vue`, `config/app.php:68` | Show the newsroom time zone next to the picker; set `APP_TIMEZONE=Asia/Dhaka` by default. |
| W6 | Medium | Overdue scheduled stories still say "Goes live {past time}" with no warning. | `articles/Index.vue:195` | "Overdue — scheduler not running" badge; dashboard alert. |
| W7 | Medium | Breaking and Featured toggles are greyed out with no reason; screen and server disagree on who may set Breaking. | `ArticleForm.vue:532`, `ArticleService.php:55` | Tooltip "Needs editor rights"; align the checks. |
| W8 | Medium | "Breaking" exists in three places (story toggle, bulk action, Breaking Desk) with no explanation of how they relate. | `breaking/Index.vue` | One help panel on the Breaking Desk; link from the toggle. |
| W9 | Medium | Reporters can't edit their own byline, and new users don't get an author profile. Reporters can upload media but can't add alt text or credit. | `MediaFilePolicy.php:20`, `UserController` | Link users to author profiles; let uploaders edit their own media details. |
| W10 | Low | Stories a user can't open appear as plain unclickable text on the dashboard. | `pages/Dashboard.vue:529,596` | Read-only preview link or tooltip. |

### 3.3 "Why isn't my change showing?" — hidden operational requirements

| # | Sev | Finding | Where | Fix |
|---|---|---|---|---|
| O1 | High | `composer dev` doesn't start the **scheduler**, so scheduled stories never publish locally, cache warming and backups never run. | `composer.json` `dev` script | Add `schedule:work` to the dev processes; document it. |
| O2 | High | Nothing clears the **public site's page cache** on save; takedowns stay visible 2–5 min (longer behind a CDN). No "purge now" for urgent or legal removals. | `apps/web/nuxt.config.ts` routeRules, `PublicCache` | Protected Nitro purge endpoint called from `PublicCache::flush`; "Clear public cache" button for Editors+. Document expected delays. |
| O3 | High | **No system status** for Admins/Editors. A stopped scheduler or queue silently breaks scheduling and contact emails. | `DashboardController`, `HealthChecker` | Small status strip on the Admin dashboard: Scheduler, Queue, Email, Public site build — green/amber/red with plain-language fixes. |
| O4 | High | `CONTACT_NOTIFY_EMAIL` in `.env` **does nothing**; contact emails only go to Site Settings → General → Notify email (empty by default). | `config/news.php:50`, `app/Support/SiteSettings.php:35` | Use the env value as the setting's default; warn in Site Settings when empty. |
| O5 | High | Adding a language requires a **public-site rebuild**; without a deploy hook the admin is told to "Rebuild the public site" with no way to do it. | `pages/dashboard/languages/Index.vue:368`, `apps/web/i18n/module.ts` | Plain instructions on who to contact; health check for "public site is out of date"; redirect inactive language prefixes. |
| O6 | Medium | Queue setup is inconsistent: `database` locally, Redis + Horizon in production docs; health check reports "Horizon not running" when a plain worker is fine, and never checks the database queue. | `.env.example`, `HealthChecker::queue()` | Check oldest pending job age instead of Horizon presence; document both modes. |
| O7 | Medium | Uploads now convert to WebP synchronously, but docs still say "generated on the queue"; PHP upload limits (10 MB images, 100 MB video) are not documented. `GenerateImageVariants` job is dead code. | `docs/operations.md`, `docs/playbooks.md`, `app/Jobs/GenerateImageVariants.php` | Update docs; remove the job; document `upload_max_filesize`, `post_max_size`, `max_execution_time`. |
| O8 | Medium | `composer setup` doesn't seed or run `storage:link`, producing an install nobody can log in to. | `composer.json` `setup` | Add `--seed` and `storage:link`. |
| O9 | Medium | README says run `PermissionSeeder` after adding a permission, but only `RoleSeeder` re-syncs Admin. | `README.md`, `RoleSeeder` | Fix the instruction. |
| O10 | Low | Confusing `.env.example` defaults: empty `DB_PASSWORD` vs docker `password`; MinIO vars filled while `MEDIA_DISK=public`; 2FA comments contradict values. | `apps/api/.env.example` | Align values and comments. |
| O11 | Low | Backups default to the same server and fail silently. | `config/backup.php` | Document off-site destination; surface failures in the status strip. |

### 3.4 Jargon, naming and missing guidance (admin)

| # | Sev | Finding | Where | Fix |
|---|---|---|---|---|
| J1 | Medium | One page, four names: "Homepage Layout", "Homepage sections", "Homepage", "Hero & Theme Studio"/"Appearance Studio". | `homepage/Index.vue:30,196,206` | One name per page, used in sidebar, title, breadcrumb and links. |
| J2 | Medium | **Three "site name" settings**: Appearance, SEO defaults, and interface text `site.name` — each used in different places. | `SiteHeader.vue:25`, `SeoBuilder.php:40`, `useSeo.ts:83` | Single source (Appearance); others read from it. |
| J3 | Medium | Homepage control is split across Featured flag, sections list, and Appearance hero/pinned story. | homepage + appearance pages | One "How the homepage is built" explainer with a labelled diagram. |
| J4 | Medium | Ads list shows raw keys (`home_top`, `html`); no sizes or placement map; banners use "lower first", ads use "higher wins"; fill order (direct ad → banner → AdSense) is only explained in the AdSense tab. | `advertisements/Index.vue:175,187`, `AdPlacement.php:24` | Friendly labels, recommended sizes, a placement diagram, and one ordering convention explained on both pages. |
| J5 | Medium | Language form uses "BCP 47 tag", "ISO 15924", "CLDR digits"; interface text shows internal keys as the main label. | `languages/*` | Collapse advanced fields; show "where this text appears" with the key as secondary. |
| J6 | Medium | Site Settings has no "Where do I find this?" help for GA4, Tag Manager, AdSense IDs or ads.txt. | `pages/dashboard/settings/*` | Inline help links and examples. |
| J7 | Medium | Dashboard hard-codes "BN/EN parity" though languages are dynamic; "Both editions" in schedule fields. | `Dashboard.vue:194,327`, `ScheduleFields.vue:38` | "Fully translated" with the active language list. |
| J8 | Medium | Slug changes on published items break old links; no redirects or warning. | category/tag/article forms | Warn on slug change; store old slugs and redirect (backend change). |
| J9 | Low | Developer jargon shown to admins: `.env`, `AI_ASSISTANT_LOCK_ENV`, "Nuxt public header", "color tokens", `TINTED`, "Kicker", "Slug". | `ai/Index.vue:177,300`, `appearance/Index.vue:239,614` | Plain wording + help tooltips; glossary link. |
| J10 | Low | Account "Appearance" (light/dark) vs "Appearance Studio" (public site). | settings layout | Rename account page to "Theme". |
| J11 | Low | Permission names are auto-generated ("Update Any"); separate AdSense/SEO/Analytics permissions hide Site Settings tabs without explanation. | `roles/*` | Human descriptions per permission; group by module. |
| J12 | Low | No first-run guidance or empty-state "what to do next" on most modules. | most index pages | Getting-started checklist on the dashboard; helpful empty states. |

### 3.5 Account and access management

| # | Sev | Finding | Where | Fix |
|---|---|---|---|---|
| A1 | High | Admins **cannot reset another user's two-factor login**; 2FA is mandatory for Admins, so a lost phone needs a developer. | `EnsureSecondFactor.php`, users pages | "Reset 2FA" action on the user edit page (logged in the activity log). |
| A2 | Medium | New users get an admin-typed password; no invite or "set your password" email. | `UserController::store` | Invite email with a set-password link. |
| A3 | Medium | Editors have the Activity Log permission but there's no page for it outside the Developer Console. | `RoleService`, developer module | Read-only Activity Log page for Admins/Editors. |

### 3.6 Public site (readers)

| # | Sev | Finding | Where | Fix |
|---|---|---|---|---|
| P1 | High | **No About, Privacy, Terms or Contact-info pages**; any `/about` link gives 404. Matters for AdSense, GA4 and cookie consent. | `apps/web/pages/` | Simple Pages module (admin CRUD + API + `pages/[slug].vue`); default legal pages linked in the footer. |
| P2 | High | A **cookie choice can't be changed** (stored 180 days, no "Cookie settings" link). Facebook box says "shown after you accept cookies" with no way to accept. | `ConsentBanner.vue`, `useConsent.ts:13`, `FacebookPage.vue:54` | Footer "Cookie settings" link; privacy link in the banner. |
| P3 | High | **Language switch on an untranslated story silently goes to the homepage.** API already returns `available_locales`. | `components/LocaleSwitcher.vue:36` | Grey out unavailable languages with "Not available in English", or show a notice. |
| P4 | Medium | **Bangla leaks onto English pages**: section titles, author names and missing interface keys fall back to Bangla; support hours aren't translatable. | `HomepageSection.php:50`, `AuthorResource.php:40`, `i18n/languages.ts:45` | Hide untranslated blocks; make contact hours per-language. |
| P5 | Medium | Ads reserve no space, so the page jumps as up to five slots load per article. | `assets/css/main.css:132` | Min-height per slot. |
| P6 | Medium | Admin settings the site ignores: "Quick links strip" toggle, sidebar ads outside the homepage, image ads without a link silently skipped, contact email/phone not on the contact page. | `SiteHeader.vue`, `index.vue:237`, `utils/ads.ts:25`, `contact.vue` | Wire them up or remove the setting; validate in admin. |
| P7 | Medium | Error and empty states mislead: past the last page says "No stories yet"; `?page=1001` shows "Something went wrong"; all non-404 errors say "We are looking into it." | `error.vue`, listing pages | Redirect to the last page; specific messages. |
| P8 | Medium | Contact form disables browser validation, doesn't mark required fields, and shows "Please check this field." for every error. | `pages/contact.vue:103` | Required markers and specific messages (e.g. "At least 10 characters"). |
| P9 | Medium | Article body styles assume left-to-right (blockquotes, lists, tables). | `main.css:193-238` | Logical CSS properties. |
| P10 | Low | 404 is a dead end; desktop nav has no subcategories; tag page has no breadcrumbs; search doesn't say it only covers the current language; "Read more" heading for related stories; mixed Latin/Bangla digits; hard-coded English aria-labels; mobile share bar overlaps cookie banner; placeholder grey boxes for imageless stories. | various | Batch of polish fixes. |

---

## 4. Improvement plan

The plan is ordered so each phase is shippable on its own and the riskiest problems go first. It follows the existing project constraints: keep business logic intact, and avoid database changes unless the fix needs them (marked **DB**).

### Phase 1 — Stop losing work and publishing by accident (≈ 3–4 days)

Goal: nobody loses text or publishes something by mistake.

- S1 partial-translation validation error instead of silent discard.
- S2 unsaved-changes guard for the article editor and all long forms (shared `useUnsavedChanges` composable); S13 uses the same guard.
- S3, S5 confirmation dialogs for bulk Publish/Unpublish/Breaking and Move to category.
- S6 keep the first-published date on unpublish.
- S7 AI category becomes a suggestion, not an overwrite.
- S8 keep breaking-alert expiry on edit.
- S10 category delete pre-check with "move stories to…".
- S11 separate "Mark as replied".
- S12 last-Admin self-delete block; warning before email change.
- W3 action-specific primary button in the editor; W4 status-aware save toasts with "View story".

**Done when:** every destructive or public-facing action either asks first or can be undone, and no save path discards typed content without telling the user.

### Phase 2 — Make "why isn't it showing?" answerable (≈ 3–4 days)

Goal: an editor can see whether the system is healthy and when a change will appear.

- O1 add `schedule:work` to `composer dev`.
- O3 system status strip on the Admin dashboard (scheduler heartbeat, queue backlog age, mail configured, public site up to date), each with a plain-language fix.
- O2 public cache purge: Nitro purge route + call from `PublicCache::flush`; "Clear public cache" button for Editors+.
- W6 overdue-scheduled badge; W5 show the newsroom time zone next to the schedule picker.
- O4 make `CONTACT_NOTIFY_EMAIL` the default for the Site Settings field; warning when empty.
- O5 language rebuild guidance with clear ownership; redirect inactive language prefixes on the public site.
- O6 health check measures queue backlog instead of Horizon presence.

**Done when:** scheduled stories publish locally out of the box, takedowns can be made instant, and a stopped background process is visible on the dashboard within a few minutes.

### Phase 3 — Give the editorial workflow a voice (≈ 4–5 days, **DB**)

Goal: the review loop happens inside the software.

- W1 notifications (database notifications table already supported by Laravel): submitted for review → editors; approved/published/sent back → author. Bell icon in the admin header; optional email.
- W1 "Send back with note" storing a review comment on the article (new `article_reviews` or comments table).
- W2 decide and implement the rule for reporters editing live stories (see §5).
- W7, W8 explain disabled toggles and the three "breaking" entry points.
- W9 link users to author profiles; let uploaders edit their own media details.
- A1 admin "Reset 2FA"; A2 invite email with set-password link; A3 read-only Activity Log page.

**Done when:** a reporter and an editor can complete draft → review → feedback → publish without leaving the dashboard, and an admin can recover a locked-out user alone.

### Phase 4 — Plain language and one name per thing (≈ 3 days)

Goal: the admin reads like a newsroom tool, not a developer console.

- J1 naming pass: one label per page across sidebar, title, breadcrumb and links. Proposed: "Homepage Layout", "Appearance Studio", account page "Theme" (J10).
- J2 single site-name source.
- J4 ad placements: friendly names, sizes, placement diagram, one ordering convention, fill-order explanation on both pages.
- J5 collapse advanced language fields; interface text shows "where it appears".
- J6 help links for GA4, GTM, AdSense, ads.txt.
- J7 remove hard-coded BN/EN wording.
- J9 replace developer jargon; add `HelpTip` tooltip component and a glossary page in the admin.
- J11 human permission descriptions grouped by module.
- J12 dashboard "Getting started" checklist (site name and logo, languages, categories, first story, homepage, contact email) and helpful empty states on every index page.

**Done when:** a new admin can set up the site using only the dashboard checklist, and no screen shows an internal key, env var or framework name.

### Phase 5 — Public site trust and clarity (≈ 4–5 days, **DB** for Pages)

Goal: readers never hit a dead end, a wrong language, or a missing legal page.

- P1 Pages module (title/body per language, slug, footer placement) with seeded About, Privacy, Terms.
- P2 "Cookie settings" link and privacy link in the banner.
- P3 language switcher respects `available_locales`.
- P4 hide untranslated blocks; per-language contact hours.
- P5 reserved ad slot heights.
- P6 wire or remove the ignored admin settings.
- P7, P8 accurate error, empty and validation messages.
- P9 logical CSS for RTL; P10 polish batch.

**Done when:** every footer link resolves, language switching never silently changes page, and Lighthouse CLS stays under 0.1 on article pages with ads.

### Phase 6 — Consistency and safety net (≈ 2–3 days, **DB** for trash/redirects)

- S4, S9 one Trash model with Restore for media, galleries, tags, authors; "used in N stories" before media delete.
- J8 slug-change warning and old-slug redirects.
- O7–O11 dead code removal, `.env.example` and `composer setup` fixes, backup destination guidance.

### Phase 7 — Documentation for every audience (≈ 2–3 days, runs alongside the phases above)

| Document | Audience | Contents |
|---|---|---|
| `docs/user-guide/` (one page per admin screen, with screenshots) | Reporters, editors, admins | What the screen is for, step-by-step tasks, who can do what |
| `docs/workflow.md` | Everyone | One diagram from "write" to "visible on the site", with timings and who is involved |
| `docs/glossary.md` | Everyone | Kicker, slug, featured, breaking vs alert, placement, section, revision, preview, scheduled |
| `docs/troubleshooting.md` | Editors, operators | "My change isn't showing", "Scheduled story didn't publish", "Contact emails not arriving", "New language not on the site" |
| `README.md`, `docs/operations.md`, `docs/playbooks.md` updates | Developers, operators | Scheduler in dev, synchronous WebP, PHP upload limits, queue modes, language rebuild, permission seeding |
| Per-app `apps/api/README.md`, `apps/web/README.md` | Developers | How each app runs alone and how they talk to each other |

The admin's glossary tooltip and "Help" links (Phase 4) should point at these pages so the docs and the UI stay in sync.

---

## 5. Decisions needed before Phase 3

1. **Editing live stories without publish rights.** Options: (a) changes go to In review and the live version stays until approved; (b) reporters cannot edit published stories at all; (c) keep current behaviour but notify editors. Option (a) is the safest but needs a pending-revision model.
2. **Notification channels.** In-app only, or in-app plus email?
3. **Public cache purge.** Instant purge on every save, or only via an explicit "Clear public cache" button?
4. **Newsroom time zone.** Confirm `Asia/Dhaka` as the default for scheduling and displayed times.
5. **Legal pages.** Who supplies the Privacy and Terms text?

---

## 6. Suggested order and effort

| Phase | Focus | Effort | DB changes |
|---|---|---|---|
| 1 | Data safety | 3–4 days | No |
| 2 | Visibility and status | 3–4 days | No |
| 3 | Editorial workflow | 4–5 days | Yes (notifications, review notes) |
| 4 | Plain language | 3 days | No |
| 5 | Public site | 4–5 days | Yes (Pages) |
| 6 | Consistency | 2–3 days | Yes (trash, slug redirects) |
| 7 | Documentation | 2–3 days, in parallel | No |

Each phase ends with the usual quality gates: Pint, PHPStan, Pest, `vp check`, `vue-tsc`, and Nuxt lint, typecheck and Vitest.
