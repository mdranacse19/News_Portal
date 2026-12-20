# Site Settings and AI Assistant

**Sidebar:** Administration (admins). Some tabs need their own permission, so an admin can give, say, only the Analytics tab to a marketing colleague.

## Site Settings

| Tab | What to fill in |
|---|---|
| **General** | **Public contact email** and **Public phone** (shown on the contact page), **support hours** per language, an optional **Chat link** (e.g. WhatsApp), and **Notify on new contact message**: the address that receives contact-form emails. |
| **Social** | Links to your Facebook, X, YouTube and other profiles, shown in the header and footer. The Facebook page box loads only after a reader accepts cookies. |
| **Analytics** | **GA4 measurement ID** (`G-…`, from Google Analytics → Admin → Data streams) and/or **Tag Manager container ID** (`GTM-…`). Leave **Ask readers for cookie consent first** on: tracking starts only after a reader accepts cookies. |
| **AdSense** | **Publisher ID** (`ca-pub-…`, from AdSense → Account → Account information). The site creates `ads.txt` from it. See [ads and banners](ads-and-banners.md). |
| **Search and sharing** | How pages look in Google and when shared: **Homepage title**, **Default description** (used when a page has none), **Default share image**, **Title separator** and **X (Twitter) handle**. The site name itself is set in Appearance Studio. |

## AI Assistant

**Sidebar:** Administration → AI Assistant. Off until an admin switches it on.

1. Choose a **provider** (OpenAI, Anthropic or Google Gemini) and model, paste the **API key** (you are asked for your password; keys are never shown again), and press **Test connection**.
2. Switch it on and save.
3. Optional: a daily limit per person, which tools editors get (e.g. turn off *Draft from notes*), and house-style rules added to every request.

The usage box shows requests and tokens for the last 30 days, which is what the provider bills.
Story text is sent to the provider. Agree with your editors what may not be sent (embargoed or confidential material).

If your developer locked the settings to the server configuration, the page says so and the fields are read-only.
