# Page Feedback (Mecklenburg) — `meck_page_feedback` 1.3.0

A “Was this page helpful?” widget for mecknc.gov. People choose **Yes** or **No**. After **Yes**, they can leave an optional “Anything we could improve?” comment or skip. After **No**, they can pick reasons and write a short comment (500 characters at most). Before a comment is saved, personal information in it (emails, phone numbers, SSNs and ID or account numbers, including spelled-out emails) is replaced with “[personal info removed]”.

Requires Drupal core ^10.3 or ^11, and Drush 12 or 13 for the commands. Built for WCAG 2.1 AA.

What the module includes:
- **Report:** Reports → Page feedback report (`/admin/reports/page-feedback`).
- **Node tab:** a **Page feedback** tab on every node, with a badge such as “72% helpful” or “No feedback”.
- **CSV export:** individual responses, and (1.1.0) a per-page summary.
- **Content page column (1.3.0):** a **Page feedback** bar on Content (`/admin/content`).

## Report (1.1.0)

`/admin/reports/page-feedback` (Reports → Page feedback report), permission **View page feedback** (`view page feedback`).
- Date-range filter (and page, answer, reason and comment filters).
- **Helpful rate by page:** responses, Yes, No, Helpful % (flags “Needs review”) and **Latest comment** date. Every column heading is a sort link with `aria-sort`; default is least helpful first (`?sort=percent&order=asc`). Sort keys: `page`, `responses`, `yes`, `no`, `percent`, `latest_comment`.
- **Drill-down:** click a page title to see that page’s individual responses (the report filtered to the page, `?page_filter=NID-or-path#mpf-resp-h`), with a “Show all pages” link back.
- **Export responses (CSV)** — `/admin/reports/page-feedback/export`; **Export by page (CSV)** — `/admin/reports/page-feedback/export-pages` (same filters and sort; UTF-8 with BOM; cells starting with `= + - @` are escaped).
- **Weekly digest email** (optional).
- **Retention purge.**

Responses go in the module’s own table, `meck_page_feedback`. It does **not** store names, emails, IP addresses or user IDs. It adds no entity, media or content types.

## Content page column (1.3.0)

Content (`/admin/content`) gets a **Page feedback** column after **Updated**,
for users with **View page feedback** (others don't see it):
- **Green bar** when at least half of a page's answers are Yes. Its length is
  the helpful share, so 80% helpful fills 80% of the bar.
- **Red bar** when most answers are No. Its length is the not-helpful share,
  so 30% helpful shows a red bar at 70% not helpful.
- Beside the bar, the same in words ("80% helpful", "70% not helpful") and
  the number of responses, so color is never the only cue. Pages without
  answers say "No feedback".
- Each bar links to the page's **Page feedback** tab.
- The column heading sorts by helpful %, least helpful first on the first
  click; pages without answers stay last.

Colors are MeckNC Colors palette variables: County 2027 Green
(`county_2027/green`) and County 2020 Poppy Red adjusted
(`county_2020/poppy_red_adjusted`).

The column is the Views field **Page feedback** (`meck_page_feedback_bar`,
on content), so it can be added to other content views too. Update
`meck_page_feedback_update_10105` (and installing the module) adds it to
each site's Content view, after **Updated**; running it again changes
nothing. Uninstalling the module takes it off again first, so the Content
view stays enabled.

## Install

1. Copy `meck_page_feedback/` to `web/modules/custom/`.
2. Run `drush en meck_page_feedback -y`, or use Extend.
3. Give permissions under People → Permissions:
   - **View page feedback:** the report, the node tab and CSV export. Give it to editors and content owners.
   - **Administer page feedback:** the settings page.
4. Configure at **Configuration → Content authoring → Page feedback** (`/admin/config/content/page-feedback`).

## Put it at the bottom of every page (including new pages)

There are three ways to do it. Use one, or mix them.

**1. Settings page.** Check **Add the widget to the bottom of pages automatically**, then pick the content types. You can also list paths to leave out (one per line, `*` wildcard, matched on the alias and on `/node/123`).

**2. Drush:**
```
drush meck-feedback:enable --types=page,landing_page        # on, for these types
drush meck-feedback:enable --types=page --exclude="/elections/*,/news/*"
drush meck-feedback:disable                                 # automatic placement off
drush meck-feedback:stats                                   # last 30 days, least helpful first
drush meck-feedback:stats --nid=512 --days=90
drush meck-feedback:purge --older-than=365                  # asks first; -y to skip the question
```
Aliases: `mpf-enable`, `mpf-disable`, `mpf-stats`, `mpf-purge`. Use `--uri=https://www.mecknc.gov` with Drush so links in messages are correct.

**3. By hand:** place the **Page feedback** block (category *Mecklenburg Components*):
- In Layout Builder, use **Add block**.
- In Block Layout, use **Place block**.

  The block has the shared heading settings (H1–H6, default H2; display style; highlight; center the follow-up heading) and a button color. Empty settings use the site-wide ones.

### How automatic placement works

`hook_node_view()` adds the widget to the **full** view of a node, on that node’s own page only (not in teasers, views or other nodes’ pages). It goes after all the content, including Layout Builder sections, with weight 1000. It is added only when all of these are true:
- automatic placement is on;
- the node’s type is selected;
- the path isn’t excluded;
- the node’s layout (its override, or the content type’s default layout) doesn’t already contain a Page feedback block;
- no Page feedback block placed in Block Layout is visible on that page.

Nothing is saved to the nodes. New pages get the widget because the rule runs each time a page is rendered. Turning it off removes it everywhere at once.

The widget JavaScript is the backstop against two widgets on one page: a hand-placed widget wins over the automatic one, and only the first widget is kept.

## Dates (1.1.1)

Dates on the report and the node tab follow AP Style, for example “Oct. 29, 2026” and “4:30 p.m.”. Chart week labels stay short (“Oct. 5–11”). CSV exports keep `Y-m-d H:i` so spreadsheets can sort them.

## Layout (1.1.2)

The question, the **Yes** / **No** buttons and the thank-you message are centered. After a vote, the follow-up form (heading, reasons, personal-information note and comment box) stays left-aligned for easier reading, and its **Send feedback** / **Skip** buttons are centered. On phones (767px and narrower) the buttons share the full width. The **Center the heading** setting now only centers the follow-up heading.

## Corners (1.1.3)

The widget panel, its buttons and the personal-information note have 12px rounded corners. The comment box keeps a 4px corner. The 12px button corner applies inside the widget only, so other buttons on the site keep the theme’s corner.

## Text size (1.0.2)

**Settings → Widget text and style → Text size** sets the size of all the widget’s text on every page:

| Option | Body text | Question | Class on the widget |
|---|---|---|---|
| Small (default) | 14px (0.875rem) | 17.5px | `mpf--size-small` |
| Medium | 16px (1rem) | 20px | `mpf--size-medium` |
| Large | theme size (original look) | theme size | `mpf--size-large` |

A placed Page feedback block can pick its own size, or keep “- Use site-wide setting -”. If you choose a heading style (“Looks like H…”), the question keeps that style’s size.

The change shows on every page right away: the widget carries the `config:meck_page_feedback.settings` cache tag. After upgrading from 1.0.1, run `drush updb -y` (sets Small) and `drush cr`.

## Caching

- **Widget:** the page HTML is the same for every visitor, so it works with the page cache, Dynamic Page Cache, Varnish and the Acquia CDN.
  - The node view carries cache context `route`, plus tags `config:meck_page_feedback.settings` and `config:block_list` and the placed blocks’ access cacheability.
  - Changing the settings or block placement refreshes pages automatically.
  - Votes go to `POST /meck-page-feedback/submit` (JSON, `Cache-Control: no-store`), which is never cached.
  - The browser remembers a vote in `sessionStorage` (no cookies), so a returning visitor in the same tab sees “You already told us about this page.”
- **Tab badge:** cached with tag `meck_page_feedback:node:NID` (plus `meck_page_feedback:node` and the settings config). It is invalidated when that page gets new feedback, and it expires after a day at most.
- **Report and tab pages:** tag `meck_page_feedback:list`, which is invalidated by each new response, plus `node_list` and the config. Max-age is one hour (5 minutes for the empty state).

**Acquia Purge note.** Each response invalidates `meck_page_feedback:list` and `meck_page_feedback:node:NID`. Those tags only appear on admin pages, which the CDN doesn’t cache. To keep them out of the purge queue, add `meck_page_feedback` to the blacklist under *Purge → Core tags queuer*. Public pages never carry these tags, so a vote never purges a public page.

## Security and privacy

- **No personal data stored:** no name, email, IP or user ID. Comments are scrubbed on the server before saving.
- **Abuse limits:**
  - Core flood control: *most responses per visitor per hour* (default 20), and 3 per hour for the same page.
  - A hidden honeypot field: bots that fill it get “ok” and nothing is saved.
  - Requests must be JSON, at most 8 KB, from the same site (Origin/Referer).
  - Signed-in users must send the core `/session/token` CSRF header.
- **Adding details to a No:** only allowed with a signed token returned with that vote, within 1 hour, and once.
- **CSV export:** cells starting with `= + - @` are prefixed with `'` (spreadsheet formula injection).
- **Node tab:** needs *View page feedback* **and** view access to the node.

## Other settings

- **Report:** the “Needs review” flag shows below this helpful % (default 60%), once a page has at least this many responses (default 5).
- **Retention:** delete responses older than N days, checked once a day by cron (default 0 = keep).
- **Weekly email (off by default):** totals plus the flagged pages (paths and percentages only, no comment text), sent by cron to one or more addresses.
- **Widget question and heading options, button color, and the “Contact us” link** (default CharMeck 311).

## Uninstall

Uninstalling drops the `meck_page_feedback` table (all responses) and deletes the settings and state. Export a CSV first if you want to keep the responses.

## Notes

- On Site Factory, each site has its own responses and settings.
- Without JavaScript, the widget doesn’t appear (the section is `hidden` until the JS runs).
- Flood control keeps the visitor’s IP in core’s `flood` table for up to an hour, like the login form; the module never saves it.
- When feedback’s node is deleted, its feedback is deleted too.

## Theme-independent colors and type (1.2.0)

<!-- theme-independent 1.2.0 -->
The component styles itself from MeckNC Colors and MeckNC Typography tokens
with literal fallbacks, so it looks the same on the meck theme, Olivero or
any other theme, and with meck_colors or meck_typography turned off.

- Heading highlight picker (widget settings) keeps palette refs from any
  visible group instead of dropping them; the heading prints one inline
  --meck-block-highlight.
- The root .mpf resets the block roles; the default purple warning icon
  follows a .meck-colors--{group} section. Focus outlines are unchanged.
- Text sizes equal to MeckNC Typography values use --meck-type-* tokens with
  fallbacks.

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
