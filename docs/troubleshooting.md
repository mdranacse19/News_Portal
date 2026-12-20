# Troubleshooting

Start with the **dashboard**: yellow and red notices at the top name most problems in plain words and say who can fix them.
Each section below says what you will see, what to check, and who fixes it. Terms are explained in the [glossary](glossary.md).

## My change isn't showing on the site

**You see:** you saved a story, setting or homepage change, but the public site still shows the old version.

1. Check the green message after saving. "Appears in a moment" means instant refresh is set up; "within a few minutes" means it is not, so wait up to 5 minutes.
2. Reload the page in the browser with **Ctrl+Shift+R** (Mac: **Cmd+Shift+R**) to skip the browser's own copy.
3. Urgent? Editors can press **Articles → Refresh public site**.
4. Still old after 10 minutes: check the story's status is *Published* (not *Draft*, *In review* or *Scheduled*), and, if you are a reporter, whether your edit is **waiting for approval** (yellow banner on the story).

**Server fix (developer):** set the same secret in `PUBLIC_API_SERVER_KEY` (`apps/api/.env`) and `NUXT_API_SERVER_KEY` (`apps/web/.env`), and keep `FRONTEND_CACHE_PURGE=true`, so every save clears the public site's copy at once. If a CDN sits in front of the site, purge it too or lower its cache time.

## A scheduled story didn't go live

**You see:** the Articles list says "Overdue: was due …" for the story, and the dashboard says "1 scheduled story is overdue" (or "Scheduled stories will not go live on time").

1. Publish it by hand: open it, set *Published*, **Publish now**.
2. Ask whoever runs the server to start the scheduler.

**Server fix:** locally, `composer dev` starts it. In production add the cron entry `* * * * * cd /path/to/apps/api && php artisan schedule:run >> /dev/null 2>&1`. Check with `php artisan schedule:list`; the dashboard notice clears within a minute.

## Notification or contact-form emails aren't arriving

**You see:** the bell shows a notification but no email arrives, or readers say they used the contact form and nobody got an email. The dashboard may say "Emails are waiting to be sent".

1. Check **Settings → Profile → Notifications** is on for the person missing emails.
2. For contact messages: **Site Settings → General → Notify on new contact message** must have an address. Messages are always kept in **Contact Messages** even when email fails.
3. Look in the spam folder.

**Server fix:** emails are sent by the queue worker. Locally `composer dev` runs it and Mailpit shows the mail at `http://localhost:8025`. In production run Horizon or `php artisan queue:work`, and check the `MAIL_*` settings in `.env`. `php artisan queue:failed` lists emails that could not be sent; `php artisan queue:retry all` resends them.

## A new language isn't on the public site

**You see:** you added or activated a language under **Languages**, but the public site has no switch for it, and the dashboard says "The public site needs a rebuild".

1. Check the language is **active**. Editorial-only languages appear in the editor tabs but are hidden from readers.
2. Translate the interface text (**Languages → Interface text**) and at least a few stories.
3. Ask whoever deploys the site to rebuild it.

**Server fix:** rebuild and restart `apps/web` (`npm run build`). If `FRONTEND_DEPLOY_HOOK` is set, an admin can press **Rebuild public site** on the Languages page instead.

## The language switch is greyed out on a story

The story has no translation in that language. Add a headline and text in that language's tab and save; the switch works from then on.

## An upload fails

**You see:** "The file failed to upload", a size error, or the upload stops.

* Pictures may be up to 10 MB and videos up to 100 MB (the Media Library header shows the current limits). Shrink the file or, for video, use a YouTube or Vimeo link in a video gallery.
* Only JPG, PNG, GIF, WebP, MP4/WebM video and PDF are accepted.

**Server fix:** raise `upload_max_filesize`, `post_max_size` and the web server's body limit (nginx `client_max_body_size`) to at least the video limit; see [operations.md → Images](operations.md#images).

## I deleted something by mistake

Open the list it came from (Articles, Categories, Tags, Authors, Galleries or Media Library), switch on **Show trash**, and press the restore arrow (Media Library: open the file, then **Restore**).
Media files are deleted for good 30 days after being moved to trash.

## A link to an old address shows a different page or "not found"

If the web address (slug) of a story, category, tag, author, gallery or page was changed in the dashboard, old links forward to the new address automatically.
A "not found" page means the item is unpublished, archived, in trash, or was never at that address. Check its status in the dashboard.

## I can't sign in

* **Forgot password**: use *Forgot your password?* on the sign-in page.
* **Lost the phone with the authenticator app**: an admin opens **Users → (your name) → Reset two-factor**; you set it up again at the next sign-in. Admins who are locked out need another admin, or the developer.
* **Invitation link expired (links last 60 minutes), or password forgotten and the email never came**: ask an admin to open **Users → (your name) → Email password link**.

## The dashboard says "The nightly backup did not run"

Backups are switched on but the newest one is missing or more than 30 hours old. Tell whoever runs the server; the usual causes are a stopped scheduler or a full or unreachable backup disk. See [operations.md → Backups](operations.md#4-backups-and-restore).

## When to call a developer

The site is down or blank, the dashboard will not load, a notice on the dashboard stays after the steps above, or anything involving the database, logs or restores.
Send: what you did, what you expected, what happened, the page address and the time.
