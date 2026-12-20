# Editorial playbooks

Day-to-day guides for the three newsroom roles. Everything here happens in the admin at `/dashboard`;
nobody needs the Developer Console to publish. Screen-by-screen help is in the [user guide](user-guide/README.md),
the whole flow in [workflow.md](workflow.md), and fixes in [troubleshooting.md](troubleshooting.md). What each role may do is set under **Roles & Permissions**
(defaults come from `RoleService::defaultRoles()`).

| Role | Can do | Cannot do |
|---|---|---|
| **Reporter** | Write and edit **their own** drafts, send them for review, add tags, upload media | Publish, schedule, feature, mark as breaking, edit other people's stories |
| **Editor** | Edit any story, publish and schedule, feature and breaking flags, categories, tags, authors, media, galleries, homepage sections, read contact messages and the activity log | Settings, users and roles, ads and banners |
| **Admin** | Everything above plus ads, banners, AdSense, site settings, SEO, users and roles | Developer Console, and the Developer role itself |
| **Moderator** | Read and answer contact messages | Anything in content |

Story statuses: **Draft → In review → Scheduled or Published → Archived**.

## Reporter

**Writing a story**

1. **Articles → New article**.
2. Fill in both language tabs (Bengali and English) wherever you can; readers browse in either language.
3. Pick the **category** and your **byline** (author), add a **featured image** from the library (upload it first under *Media Library* if needed, and give it alt text).
4. Add **tags**: type to search; if a tag does not exist, choose *Add "…"* to create it.
5. Leave the status on **Draft** while you work and press **Save draft** as often as you like; every save keeps a revision.
6. When it is ready, set the status to **In review**, add a note for the editor if useful, and press **Submit for review**. Editors are told under the bell and by email.

**After you submit**: you can still edit your story, but you cannot publish it. If an editor sends it back, it returns to *Draft*; you get a notification with their note, and the note stays in the story's **Notes and activity** panel.

**Fixing a story that is already live**: edit it and press **Send changes for approval**. Readers keep seeing the published version until an editor approves your changes; you are told either way.

**Rules of thumb**

* Headline: say what happened, under about 90 characters. Summary: one or two sentences (it is the search and social description).
* Pictures need alt text that describes the content, not "image of…".
* Never paste straight from a web page or Word without checking the result; use *Clear formatting* if it looks odd.

## Editor

**Morning routine**

1. **Dashboard**: check the article counts, then open **Articles**.
2. Check the bell, or **Articles** filtered by *Status → In review* and *Changes waiting for approval*. Open each story:
   * Read both language versions. Check headline, summary, category, byline, featured image and alt text, tags.
   * Use **Preview** in the article editor to open the unpublished story on the public site through a private preview link.
3. Choose one of:
   * **Publish now**: status *Published*.
   * **Schedule**: status *Scheduled* and a publish date and time (Asia/Dhaka). The scheduler publishes it within about a minute of that time.
   * **Send back**: set *Draft*, write what to change in **Note for the reporter**, and press **Send back to reporter**.
   * **Suggested changes to a live story**: use the banner at the top: **Approve and publish**, **Review changes** to adjust them first, or **Discard** with a reason.

**Homepage and breaking news**

* **Featured**: switch *Featured* on in the story; the newest featured story leads the top story area unless an admin pins one in **Appearance Studio**.
* **Breaking**: switch *Breaking* on for the story, or use the **Breaking Desk** for a flash alert without a story. Each item leaves the bar at its expiry time (6 hours by default).
* **Homepage Layout**: reorder rows by dragging and edit each row. Changes appear in a moment, or within a few minutes if instant refresh is not set up; **Articles → Refresh public site** forces it.

**Fixing a published story**

1. Open it, edit, save. Earlier versions are kept: the article editor lists revisions and can restore one.
2. For a material correction, say so in the body ("Correction: …") rather than silently changing facts.
3. To take something down, set the status to **Archived** (reversible) rather than deleting. For a legal or urgent removal, press **Articles → Refresh public site** afterwards.
4. Changing a story's web address is safe: old links forward to the new one.

**Media**

* Upload once, reuse everywhere. Pictures are converted to web sizes during the upload; upload the original.
* Deleting a file tells you where it is used and moves it to Trash for 30 days.
* Galleries: *Photo galleries* for sets of pictures, *Video galleries* for YouTube or Vimeo links.

**Contact messages**: read tips and corrections in **Contact Messages** and pass them to the right person.

## Admin

Everything an Editor does, plus:

* **Users**: invite staff (there is no public sign-up); they get an email to choose their own password. Give the **lowest role** that fits. Remove access promptly when someone leaves. Two-factor sign-in (Settings → Security) is **mandatory for Admins**; encourage everyone else to enable it. **Reset two-factor** on a user's page helps someone who lost their phone.
* **Roles & Permissions**: adjust what Editors, Reporters and Moderators may do. Admin and Developer roles are locked.
* **Site Settings**
  * *General*: public contact email and phone, **support hours**, the optional **chat link**, and the address that receives contact-form notifications.
  * *Social*: profile links; the Facebook page widget loads only after readers accept cookies.
  * *Analytics*: GA4 / GTM IDs. Keep *Require consent* on unless legal advice says otherwise.
  * *AdSense* and **Advertisements / Banners**: slots, schedules and where each shows. Always check a new ad on the live site on a phone.
  * *Search and sharing*: homepage title, default description (used when a page has none), default share image. The site name is set in **Appearance Studio → Brand and colours**.
* **Loading style** (*Appearance Studio → Loading*): choose what readers and your team see while something loads. *Skeleton + spinner* (default) shows grey placeholders for pages and lists and a spinner for actions; *Skeleton only* and *Spinner only* use just one. It is set separately for the public site and the admin, with a choice of spinner look and a switch for the thin progress bar. Saved changes reach the public site within a minute.
* **Site Pages**: About us, Privacy policy and Terms of use. Replace the starter text before launch.
* **AI Assistant** (*Administration → AI Assistant*): choose the provider and model, save the API key (write-only; your password is asked), set per-person daily limits, switch individual tools off (for example *Draft from notes*) and add house-style rules. Press **Test connection** after changing a key. The usage box shows requests and tokens for the last 30 days, which is what the provider bills.
* **Activity Log**: who changed what and when.

**Weekly**: review user accounts, check the contact inbox is empty, and look at the health page with your developer (see [operations.md](operations.md)).

## Using the AI assistant

When your developer has switched it on, each language tab of the article editor shows an **AI assistant** bar.
Reporters, Editors and Admins can use it; only Editors and Admins can **Draft from notes** (change this under *Roles & Permissions → AI Assistant*).

| Button | What you get |
|---|---|
| **Headlines** | Five headline ideas and a kicker, from the story in that tab |
| **Summary** | A one- or two-sentence summary |
| **SEO** | A search title and description |
| **Tags & category** | Existing tags that fit, new tag ideas (only if you may create tags) and a category |
| **Translate from …** | The other language's title, kicker, summary, body and SEO fields, translated into this tab |
| **Draft from notes** | A full draft (title, kicker, summary, body) written from your notes, in short, standard or long length |
| **Rewrite** (body toolbar) | Select text first, then *Improve*, *Shorten*, *Expand*, *Fix grammar*, *More formal* or *Simpler*. *Replace* swaps it in (undo with Ctrl+Z); *Try another* asks again |

**Rules**

* Everything is a suggestion. Nothing is saved until you press **Save**, and the AI never changes the status.
* **Check every fact, name, number and quote** against your notes and sources. The AI is told not to invent facts, but it can still get them wrong, especially in drafts and translations.
* Never publish AI text you have not read in full. A drafted or translated story goes through review like any other.
* If a field already has text, you are asked before it is replaced.
* The story text is sent to an outside AI company to produce the suggestion. Do not use it for embargoed or confidential material unless your editor has agreed.
* Each person has a daily allowance (200 requests by default) and a short per-minute limit; the message tells you when you have reached either.

## When to call a developer

* The site is down, pages are blank, or the admin will not load.
* A notice on the dashboard stays after following [troubleshooting.md](troubleshooting.md).
* You need a role or permission that does not exist.
* Anything in the Developer Console (database, logs, backups, restores).

Please send: what you did, what you expected, what happened, the page address, and the time.
