# Advertisements and Banners

**Sidebar:** Storefront & Revenue (admins).

## How an ad space is filled

The site has fixed **ad spaces**. For each space, every time a page loads:

```mermaid
flowchart LR
    A{Live advertisement<br/>for this space?} -->|yes| AD[Show the advertisement<br/>highest priority first]
    A -->|no| B{Live banner?}
    B -->|yes| BN[Show the banner<br/>lowest show order first]
    B -->|no| C{AdSense switched on?}
    C -->|yes| G[Google AdSense]
    C -->|no| E[Space stays empty]
```

| Ad space | Best size |
|---|---|
| Every page — below the menu | 728×90 |
| Homepage — below the top stories | 970×90 or 970×250 |
| Homepage — middle | 970×90 or 970×250 |
| Homepage — bottom | 970×90 or 970×250 |
| Homepage side column — top | 300×250 |
| Homepage side column — bottom | 300×250 |
| Story — above the text | 728×90 |
| Story — in the middle of the text | 300×250 |
| Story — after the text | 728×90 |
| Category and tag pages — top | 728×90 |
| Every page — above the footer | 728×90 |

## Advertisements

Paid ads, with view and click counts.

* **Name** (for you), **Where it shows**, and **Priority (higher wins)** when two ads share a space.
* **Type**:
  * **Image + link**: choose the image (**Creative**) and the **Click-through link**. An image ad needs a link.
  * **Ad code from an ad network**: paste the code you were given.
  * **Google AdSense unit**: an **AdSense slot ID** from your AdSense account.
* **Device**: all devices, desktop only or mobile only.
* **Runs**: start and end date and time. Outside those dates the ad is not shown.
* The list shows **Views**, **Clicks** and **Click rate**. Always check a new ad on the live site on a phone.

## Banners

Your own promotions (events, subscriptions, partner logos) that fill a space when no paid ad is live there.

* **Title**, **Where it shows**, **Show order (lower first)**, **Image**, **Link** and the dates it runs.

## AdSense

Switched on and configured under **Site Settings → AdSense**: your publisher ID (`ca-pub-…`). The public site publishes the matching `ads.txt` file by itself.
