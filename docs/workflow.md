# How a story gets from "write" to "on the site"

One page for everyone: reporters, editors, admins and whoever runs the server.
Words in *italics* are explained in the [glossary](glossary.md); if something does not appear when you expect it, see [troubleshooting](troubleshooting.md).

## The two halves of the system

| Part | Address (local) | Who uses it |
|---|---|---|
| **Admin dashboard** | `http://localhost:8000/dashboard` | Staff: write, review, publish, manage the site |
| **Public site** | `http://localhost:3000` (Bengali at `/`, English at `/en`) | Readers |

The public site never talks to the database directly. It asks the admin's public API for each page and keeps a short-lived copy (a *cache*) so pages load fast.

## The review loop

```mermaid
flowchart LR
    A[Reporter writes<br/>Draft] -->|Submit for review| B[In review]
    B -->|Editor: Send back with a note| A
    B -->|Editor: Publish now| D[Published]
    B -->|Editor: Schedule| C[Scheduled]
    C -->|Scheduler, at the set time| D
    D -->|Unpublish| A
    D -->|Archive| E[Archived]
    D -.->|Reporter edits a live story| F[Changes waiting<br/>for approval]
    F -.->|Editor: Approve and publish| D
    F -.->|Editor: Discard| D
```

| Step | Who | What they press | Who is told (bell + email) |
|---|---|---|---|
| Write | Reporter | **Create draft** / **Save draft** | Nobody |
| Ask for review | Reporter | **Submit for review** (optionally with a note) | Editors and admins |
| Send back | Editor | Status *Draft*, write what to change in the note box, **Send back to reporter** | The story's writer, with the note |
| Publish | Editor | Status *Published*, **Publish now** | The story's writer |
| Schedule | Editor | Status *Scheduled*, pick a time (Asia/Dhaka), **Schedule for …** | The writer, then again when it goes live |
| Fix a live story | Reporter | Edit, **Send changes for approval** | Editors and admins; readers keep seeing the old version |
| Approve a fix | Editor | Banner at the top of the story: **Approve and publish** (or **Review changes** to adjust them first, then **Approve and save**) | The reporter |
| Reject a fix | Editor | Banner: **Discard**, with an optional reason | The reporter, with the reason |
| Leave a note | Anyone on the story | *Notes and activity* panel in the editor | Everyone who worked on the story |

Each person can switch the emails off under **Settings → Profile → Notifications**; the bell always works.

## From "Save" to "readers see it"

```mermaid
flowchart LR
    S[Save in the dashboard] --> API[Public API cache cleared at once]
    API --> P{Public site told<br/>to clear its copy?}
    P -->|Yes: server key set| N[Readers see it in a moment]
    P -->|No| W[Readers see it within a few minutes]
    R[Refresh public site button] --> N
```

| What changed | When readers see it | What it depends on |
|---|---|---|
| A story, category, tag, author, gallery, page or setting | In a moment | `PUBLIC_API_SERVER_KEY` (API) and `NUXT_API_SERVER_KEY` (public site) set to the same value |
| The same, without that key | Within about 5 minutes | Cache expiry |
| Urgent removal (legal, error) | Press **Articles → Refresh public site** | Editor rights |
| A scheduled story | Within a minute of its time | The *scheduler* running (dashboard warns when it is not) |
| A new photo | As soon as the upload finishes | Nothing; pictures are converted during the upload |
| A new or removed language | After the public site is rebuilt | A deploy (dashboard shows "The public site needs a rebuild") |
| A changed web address (*slug*) | At once; old links forward to the new address | Nothing |

After every save the green message tells you what happens next and offers **View story**.

## Deleting things

Nothing is removed at once. Stories, categories, tags, authors, galleries and media files go to **Trash**; switch on **Show trash** on the list to see them and press the restore arrow to bring one back.
Media files stay in Trash for 30 days and are then deleted for good, files included. Before you delete a file, the dashboard tells you how many stories and galleries use it.

## Background processes (for whoever runs the server)

| Process | Started by `composer dev` | In production | If it stops |
|---|---|---|---|
| Web server | yes | PHP-FPM / Octane | Nothing loads |
| Queue worker | yes | Horizon or `queue:work` | Emails (notifications, contact form, invitations) wait; dashboard shows "Emails are waiting to be sent" |
| Scheduler | yes | cron: `* * * * * php artisan schedule:run` | Scheduled stories stay unpublished; dashboard shows an alert. Nightly backups and media trash clean-up also stop |
| Public site | `npm run dev` in `apps/web` | `node .output/server/index.mjs` | Readers see nothing |

Details: [operations.md](operations.md).
