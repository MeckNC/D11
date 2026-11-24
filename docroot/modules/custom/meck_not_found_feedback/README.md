# 404 feedback / Broken links (Mecklenburg) — `meck_not_found_feedback` 1.1.3

Turns the “page not found” page into something useful for visitors and editors.

- **Visitors** get a friendly **Page not found** block: a heading, a short intro, “You tried to open: /path”, a site search box, up to 8 editable popular links, and an optional “What were you looking for?” comment box (500 characters, live counter, personal-information warning with a Contact us link). After sending, a thank-you message gets focus and is announced.
- **Editors** get **Reports → Broken links** (`/admin/reports/broken-links`): every 404 grouped by broken address, how many hits came from our own pages, external sites or no referrer, the linking pages (with *Edit page* shortcuts), visitor comments, CSV export, *Mark as fixed*, *Ignore this URL*, and *Create redirect* when the Redirect module is enabled.

Requires Drupal core ^10.3 or ^11 (tested on 10.6.20 and 11.4.11), and Drush 12 or 13 for the commands. Built for WCAG 2.1 AA. Hits are stored in the module’s own tables (`meck_404_hit`, `meck_404_url`). **No IP address, user ID or cookie is stored**, and no entity, media or content types are added.

## Install

1. Copy `meck_not_found_feedback/` to `web/modules/custom/`.
2. `drush en meck_not_found_feedback -y` (or Extend).
3. Permissions (People → Permissions):
   - **View 404 feedback (Broken links report):** report, detail pages and CSV export. For editors and content owners.
   - **Administer 404 feedback:** settings, Mark as fixed, Ignore. Restricted.
4. Settings: **Configuration → Content authoring → Page not found feedback** (`/admin/config/content/404-feedback`).
5. Show the block on the 404 page — either:
   - Set **Basic site settings → Default 404 (not found) page** to a node (e.g. `/page-not-found`) and place the **Page not found** block (category *Mecklenburg Components*) in that node’s layout (Layout Builder) or in Block Layout limited to that path; or
   - Place the block in Block Layout in the content region. With **Show only when the page was not found** checked (default), it renders nothing on other pages.

Logging does **not** depend on the block: every 404 page view is logged as soon as the module is enabled. The block adds the comment box and the page-cache confirmation described below.

## Block settings

Block **Page not found** (category *Mecklenburg Components*), usable in Block Layout and Layout Builder:
- Shared heading settings: level H1–H6 (default and fallback **H2** — the 404 page already has an H1 title), display style, highlight color, center.
- Heading, intro text (plain text; no editor, HTML stripped).
- Search: on/off, search page path (default `/search`), parameter (default `keyword`), **Search label** (plain text, up to 80 characters; default “Search this site”, also used when the field is left empty, e.g. by blocks saved with 1.0.0).
- Popular links: up to 8, each a page (autocomplete) or URL plus a label; drag to reorder (keyboard: “Show row weights”).
- Button color (county colors; poppy red `#ef3e3d` is not offered). Buttons use the theme’s `usa-button usa-button--secondary` / `--outline` classes; a fallback stylesheet is attached when the theme doesn’t provide them.
- Contact link override (otherwise the site-wide setting).

## Layout

The block is a self-contained, centered white card (max 860 px wide, 32 px padding, rounded corners, light shadow), so it looks the same in a narrow theme column or a full-width Layout Builder section. The comment card spans the whole card width; popular links sit in a 3-column grid (1 column on small screens).

## Preview

**1.1.3.** The theme-region block no longer previews on every Layout Builder editor page. It still appears on real 404s and when viewing or editing the layout of the site’s 404 page.

When someone opens the node set as the site 404 page (or any node whose Layout Builder layout holds the block) directly, it returns HTTP 200 and the block shows a **preview** instead of nothing: “You tried to open: /example-old-page”. Users with *Administer 404 feedback* also see “Preview: visitors see this on broken links.”; visitors don’t. Nothing is logged in preview: no hit is recorded, and Send does not post — it only shows “Thank you. This is a preview, so nothing was sent or saved.” A copy of the block placed in Block Layout on other pages still renders nothing there.

## “Was this page helpful?” is hidden on 404 pages

If `meck_page_feedback` is enabled, its block is suppressed on every 404 response and on the node set as the site 404 page (System → Basic site settings → Default 404 page), whether it comes from automatic placement, Block Layout or a Layout Builder component. This is done from this module (`hook_node_view_alter`, `hook_block_access` and a Layout Builder render event subscriber); `meck_page_feedback` itself is unchanged. Changing the 404 page setting takes effect immediately (cache tag `config:system.site`).

## Settings (mockup 04)

- Show the “What were you looking for?” comment box.
- Show “You tried to open: /path” to visitors. The page the visitor came from is never shown.
- Keep data for N days (default **180**, 30–730). Cron deletes older hits and comments.
- Ignore these paths (one per line, `*` wildcard, case-insensitive, query string ignored). Defaults cover scanner noise: `/wp-admin*`, `/wp-login.php`, `*.php`, `/.env`, `/xmlrpc.php`, `/favicon.ico`, `/wp-content/*`, `/wp-includes/*`, `/.git*`, `/.well-known/*`, `/apple-touch-icon*`.
- Skip known bots (by user agent). Empty user agents are skipped too. Headless Chrome is *not* treated as a bot (accessibility/QA tools).
- Email a weekly summary to (optional): sent by cron at most once every 7 days. Counts and top broken addresses only — no comments, no referrers.
- Advanced: our own domains (`mecknc.gov`, `*.mecknc.gov` plus the site’s own host count as **internal**), Contact us link (default CharMeck 311), most saves per visitor per hour (default 60).

## What is stored per hit

| Field | Notes |
|---|---|
| path + query | Tracking parameters (`utm_*`, `fbclid`, `gclid`, …) dropped. Values of parameters that may hold secrets (`token`, `email`, `phone`, `key`, …) or that look like personal info are replaced by `removed`. |
| referrer | Scheme + host + path only (no query, no fragment). Shown only to report users, **never to the visitor**. |
| referrer type | internal / external / none |
| created | timestamp |
| source | server (logged by Drupal) or browser (404 served from a cache) |
| confirmed | the block loaded in a real browser for this hit |
| comment | optional, 500 characters, scrubbed of personal information |

Not stored: IP address, user ID, session, cookies, user agent.

Only page views are logged: requests for missing images, fonts, CSS or JS (`Sec-Fetch-Dest`/`Accept` headers) are skipped, as are ignored paths, bots and non-GET requests.

## How logging works with the page cache (and Varnish / Acquia CDN)

1. **Server side.** `NotFoundLogger` is an HTTP middleware at priority 250, i.e. *outside* Drupal’s page cache. It sees every 404 response — including page-cache HITs for anonymous visitors — and saves a hit. It adds a `Server-Timing: meck404;desc="<id>.<created>.<signature>"` header: an HMAC-signed marker for that hit (the response body stays identical for everyone, so it remains cacheable).
2. **Browser side.** The block’s JavaScript reads the marker via `performance.getEntriesByType('navigation')[0].serverTiming` and posts it to `POST /meck-404/submit` (JSON, `Cache-Control: no-store`). The server checks the signature, age and URL, marks the hit *confirmed* (once — a replayed marker is refused and gets no token) and returns a signed **comment token**. The comment box appears only after this.
3. **When a CDN serves the 404** (Drupal never sees the request), there is no marker. The browser posts the URL and referrer type; the server claims the newest unconfirmed hit for that URL within 120 seconds, or otherwise saves a new hit with source *browser*. These are flood-limited per visitor.
4. **Comment.** The comment is posted with the comment token, which is bound to exactly one hit, valid for 1 hour and usable once. Personal information is removed on the server before saving.

Settings changes invalidate `config:meck_not_found_feedback.settings`, so cached 404 pages pick them up.

**To test it:** log out (or use a private window), open a missing URL twice. The second response has `X-Drupal-Cache: HIT` and still a `Server-Timing: meck404;…` header, and the report shows 2 hits. Submit a comment on the cached page; it appears on the detail page. `drush meck-404:stats` shows the counts.

## Security and privacy

- No personal data stored; comments are scrubbed (emails, phones, SSNs, ID/account numbers → “[personal info removed]”).
- Flood control (core `flood` table): *most saves per visitor per hour*, counted separately for hits and comments. Core keeps the IP there for up to one hour; the module never saves it.
- Submit endpoint: JSON only, size-limited, same-origin (Origin/Referer); signed-in users must send the core CSRF token; honeypot field.
- Signed markers and tokens use an HMAC with the site’s private key and hash salt.
- CSV cells starting with `= + - @` are prefixed with `'` (formula injection). CSV files are UTF-8 with BOM for Excel.

## Report (mockups 02 and 03)

- KPIs: 404 hits in the period, broken URLs, URLs linked from our own pages, visitor comments.
- Filters: from/to dates (swapped if reversed), keyword (URL or comment), status (open / fixed / ignored), internal referrers only, has comments.
- Table grouped by URL, sorted by hits: broken URL (links to its detail page), hits, linking pages with internal/external/none badges and *Edit page* for internal nodes, comment count, last seen and (with the Redirect module) *Create redirect*.
- Detail: referring pages with hits and *Edit page* for internal nodes, visitor comments (newest first), *Export this URL (CSV)*, *Mark as fixed* (hidden until a new hit after that time), *Ignore this URL* / *Stop ignoring* (adds/removes an ignore pattern).
- **Create redirect** appears only when the `redirect` module is enabled. It opens Redirect’s own add form (`/admin/config/search/redirect/add`) prefilled with `source`, `source_query`, `redirect` (from the detail page “To” field, page autocomplete or path/URL) and `destination` back to the report. Nothing is saved until the editor saves in the Redirect form.

## Drush

```
drush meck-404:stats                      # last 30 days, top 25 open URLs
drush meck-404:stats --days=7 --limit=10 --status=fixed --format=csv
drush meck-404:purge                      # delete hits older than the retention setting
drush meck-404:purge --older-than=90 -y
```
Aliases: `mnf-stats`, `mnf-purge`.

## Uninstall

Drops `meck_404_hit` and `meck_404_url` and deletes the settings and state. Export a CSV first to keep the data.

## Notes

- On Site Factory each site has its own data and settings.
- Without JavaScript the block still shows the heading, path, search and links; only the comment box (and hit confirmation) needs JavaScript.
- Plain-text only: every field is a plain text input or textarea (no rich-text editor), so pasted formatting is dropped, and HTML is stripped on save.

## 1.0.2 notes
- The comment box shows on every real 404 (not on ignored addresses or the preview's thank-you). If the browser hit call gives no token (flood limit reached, call blocked, token expired), the note is sent with the page address and the server ties it to the hit it logged, or records one.
- Behind a reverse proxy, set `$settings['reverse_proxy']` and `reverse_proxy_addresses` in settings.php so flood limits count per visitor, not per proxy IP.
- `Referrer-Policy: origin` / `strict-origin` is supported; `no-referrer` is also fine (no Referer means the address check is skipped and the signed token / flood limits apply).
- The admin preview note on the 404 node needs a signed-in user with *Administer 404 feedback*.

## 1.0.3 notes
- The search box uses the site's own search, like the mecknc.gov header: it submits `GET /search?keyword=…` (the Search API view page), with `maxlength="128"`. Change the page or field name under the block's Search settings if a site uses something else.
- Fields are styled with 3-class selectors so theme/USWDS rules for `[type=search]`, `.usa-input` or `textarea` (width, max-width, float, attached-button borders) can't make them overflow or look cut off. Only `!important` theme rules could override this.

## Theme-independent colors and type (1.1.0)

<!-- theme-independent 1.1.0 -->
The component styles itself from MeckNC Colors and MeckNC Typography tokens
with literal fallbacks, so it looks the same on the meck theme, Olivero or
any other theme, and with meck_colors or meck_typography turned off.

- Heading highlight picker keeps palette refs from any visible group instead
  of dropping them; the heading prints one inline --meck-block-highlight.
- The root .mnf resets the block roles; the default purple (link hover,
  warning icon) follows a .meck-colors--{group} section. Focus outlines are
  unchanged.

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
