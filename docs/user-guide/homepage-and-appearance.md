# Homepage Layout and Appearance Studio

The homepage is built from three things:

```mermaid
flowchart TB
    A["Top story area<br/>(Appearance Studio → layout and pinned story)"] --> B["Rows of stories<br/>(Homepage Layout)"]
    F["Featured switch on stories"] -.->|fills| A
    B --> C["Footer<br/>(Appearance Studio)"]
```

## Appearance Studio (admins)

**Sidebar:** Storefront & Revenue → Appearance Studio. How the public site looks.

* **Brand and colours**: the **site name** per language (used everywhere: header, footer, browser tab, Google), logo, favicon and colours.
* **Header masthead, menus & footer**: the header layout, the links in the top bar, the date shown in the header, and the footer text and links. Published [Site Pages](site-pages.md) marked "Footer" are added to the footer automatically.
* **Top story area**: the layout of the top of the homepage (for example *Featured Story Slider* or *4-Card Bento Grid*) and an optional **pinned story**. Left on *Automatic*, the newest **Featured** story is used.
* **Live storefront preview** shows the result before you save.

## Homepage Layout (editors)

**Sidebar:** Storefront & Revenue → Homepage Layout. The rows of stories below the top story area.

* **Add section** and pick a **Type**:

| Type | Shows |
|---|---|
| Latest | The newest stories |
| Featured | Stories with the Featured switch on |
| Popular | The most read stories |
| Category | Stories from one **Category** |
| Video | Stories with a video |
| Photo galleries / Video galleries | The newest galleries |

* **Items**: how many stories; **Layout**: how they are arranged; **Surface tone**: the row's background (*Paper*, *Soft Wash* or *Dark Broadcast*).
* Drag rows to change their order.
* **Title** per language is optional: left empty, a category row uses the category name and other rows use the standard wording from **Languages → Interface text** (for example "Latest news").
* Changes appear on the site in a moment, or within a few minutes; see [workflow.md](../workflow.md#from-save-to-readers-see-it).
