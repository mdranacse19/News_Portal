# Editorial playbooks

Day-to-day guides for the three newsroom roles. Everything here happens in the admin at `/dashboard`;
nobody needs the Developer Console to publish. What each role may do is set under **Roles & Permissions**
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
5. Leave the status on **Draft** while you work. Save as often as you like; every save keeps a revision.
6. When it is ready, set the status to **In review** and save. The desk is told by seeing it in the list (filter *Status → In review*).

**After you submit**: you can still edit your own story, but you cannot publish it. If an editor sends it back, it returns to *Draft* with their notes outside the system (chat or email).

**Rules of thumb**

* Headline: say what happened, under about 90 characters. Summary: one or two sentences (it is the search and social description).
* Pictures need alt text that describes the content, not "image of…".
* Never paste straight from a web page or Word without checking the result; use *Clear formatting* if it looks odd.

## Editor

**Morning routine**

1. **Dashboard**: check the article counts, then open **Articles**.
2. **Articles**, filter *Status → In review*. Open each story:
   * Read both language versions. Check headline, summary, category, byline, featured image and alt text, tags.
   * Use **Preview** in the article editor to open the unpublished story on the public site through a private preview link.
3. Choose one of:
   * **Publish now**: status *Published*.
   * **Schedule**: status *Scheduled* and a publish date and time. The scheduler publishes it within about a minute of that time.
   * **Send back**: set *Draft* and tell the reporter what to change.

**Homepage and breaking news**

* **Featured**: switch *Featured* on in the story, or arrange blocks in **Homepage → Sections**.
* **Breaking**: switch *Breaking* on for the story; it appears in the breaking-news strip until you switch it off. Switch it off when the news is no longer breaking.
* **Homepage → Sections**: reorder blocks by dragging and edit each block. Public pages are cached, so allow a short delay before changes appear.

**Fixing a published story**

1. Open it, edit, save. Earlier versions are kept: the article editor lists revisions and can restore one.
2. For a material correction, say so in the body ("Correction: …") rather than silently changing facts.
3. To take something down, set the status to **Archived** (reversible) rather than deleting.

**Media**

* Upload once, reuse everywhere. Pictures are converted to web sizes by the system; upload the original.
* Galleries: *Photo galleries* for sets of pictures, *Video galleries* for YouTube or Vimeo links.

**Contact messages**: read tips and corrections in **Contact Messages** and pass them to the right person.

## Admin

Everything an Editor does, plus:

* **Users**: invite staff (there is no public sign-up). Give the **lowest role** that fits. Remove access promptly when someone leaves. Two-factor sign-in (Settings → Security) is **mandatory for Admins**; encourage everyone else to enable it.
* **Roles & Permissions**: adjust what Editors, Reporters and Moderators may do. Admin and Developer roles are locked.
* **Site Settings**
  * *General*: public contact email and phone, **support hours**, the optional **chat link**, and the address that receives contact-form notifications.
  * *Social*: profile links; the Facebook page widget loads only after readers accept cookies.
  * *Analytics*: GA4 / GTM IDs. Keep *Require consent* on unless legal advice says otherwise.
  * *AdSense* and **Advertisements / Banners**: slots, schedules and where each shows. Always check a new ad on the live site on a phone.
  * *SEO*: site name, default title and description (used when a page has none), default share image.
* **AI Assistant** (*Administration → AI Assistant*): choose the provider and model, save the API key (write-only; your password is asked), set per-person daily limits, switch individual tools off (for example *Draft from notes*) and add house-style rules. Press **Test connection** after changing a key. The usage box shows requests and tokens for the last 30 days, which is what the provider bills.
* **Activity log**: who changed what and when.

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
* Scheduled stories did not go out, or pictures stay unprocessed for more than a few minutes.
* You need a role or permission that does not exist.
* Anything in the Developer Console (database, logs, backups, restores).

Please send: what you did, what you expected, what happened, the page address, and the time.
