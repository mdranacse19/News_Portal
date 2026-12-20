# Languages

**Sidebar:** Administration → Languages (admins).

The languages the newsroom writes in and readers can choose. Bengali is the default (no prefix in the address); other languages use a prefix such as `/en/…`.

## Language status

| Status | Editors see a tab for it | Readers see it |
|---|---|---|
| **Active** | yes | yes, after the public site is rebuilt |
| **Editorial only** | yes | no: use this while translating before launch |
| **Archived** | no | no; existing translations are kept and **Restore** brings it back |

## Adding a language

1. **Add language** and **Start from a preset** (fills in everything for common languages), or fill in the **Short code** (e.g. `hi`), **English name**, **Native name** and **Text direction**.
2. The advanced fields (regional code, script, font, digits, **Fallback language**) are folded away; the preset usually sets them correctly. The fallback language is used for interface words that have no translation yet.
3. Save it as **Editorial only**, translate the interface text and some stories, then **Activate**.
4. The dashboard then says "The public site needs a rebuild". Press **Rebuild public site** if it is shown, otherwise ask whoever deploys the site.

## Interface text

**Languages → Interface text**: the fixed words of the public site (menu, buttons, "Read more", error pages) per language. Each line shows where the text appears, with its internal key in small print.
Switching language with unsaved edits asks you first. Words left empty fall back to the fallback language.
