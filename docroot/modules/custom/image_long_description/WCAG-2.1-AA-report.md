# WCAG 2.1 AA report: Image with Long Description 1.0.0

Current version: 1.1.3. Later sections are retests.

Tested Oct. 23, 2026 on local Drupal 10.6.20 and 11.4.11 (Olivero front end,
Claro admin), Chromium with axe-core, at 1280px and 390px, plus 320px
reflow, text spacing, reduced motion, forced colors and JavaScript off.
Acquia DAM tested in embed mode ("Download and sync assets" off). All
content is fictional EXAMPLE data.

## Result

0 axe violations on both sites: 10 front-end page states each (full,
closed, DAM, minimal, deleted image; desktop and mobile), the closed panel
after opening it, and the Layout Builder form. axe "incomplete" on the form
is core CKEditor/Claro contrast it cannot compute.

## Checks

| Criterion | Result | Notes |
|---|---|---|
| 1.1.1 Non-text content | Pass | Short alt text (block override, else DAM alt, media alt, name) plus a long description and data table right after the image. Editor note when the media's own alt is used. |
| 1.3.1 Info and relationships | Pass | `figure`/`figcaption`; `section` labelled by the title; image title one level down; table with `caption`, `th scope=col` and `th scope=row`. |
| 1.3.2 Meaningful sequence | Pass | Title, intro, image title, image, caption, description, table, footnote. |
| 1.4.1 Use of color | Pass | Accent is decoration only. |
| 1.4.3 Contrast | Pass | Title 15.15:1, body 17.22:1, caption 6.74:1, toggle 8.44:1, table header 16.46:1 (teal 5.3:1), footnote 6.20:1. |
| 1.4.4 / 1.4.10 Resize and reflow | Pass | No page overflow at 320px. A wide table scrolls inside its own region (data table exception). |
| 1.4.11 Non-text contrast | Pass | Toggle chevron and focus outline use #1a4480. |
| 1.4.12 Text spacing | Pass | No clipping at 390px with the text spacing bookmarklet. |
| 2.1.1 Keyboard | Pass | Native `summary`: Enter and Space toggle it; the table scroll region takes focus (`tabindex=0`, `role=region`, labelled by the caption). |
| 2.4.6 Headings and labels | Pass | Editable button text, for example "Text description of this chart". |
| 2.4.7 Focus visible | Pass | 3px solid #1a4480 outline. |
| 2.5.5 (AAA, info) Target size | Info | Toggle is 48px tall. |
| 3.3.1 / 3.3.3 Errors | Pass | Required image and description; table line errors name the line and cell counts; fields get `aria-invalid`. |
| 4.1.2 Name, role, value | Pass | `details`/`summary` exposes expanded state natively. |
| Motion | Pass | Chevron turn is turned off with prefers-reduced-motion. |
| Forced colors | Pass | Card and toggle get CanvasText borders. |
| No JavaScript | Pass | The module ships no JavaScript; the panel opens and shows the table with JS off. |

## Acquia DAM (embed mode)

- A Lake Wylie DAM image was picked in the Layout Builder Media Library
  ("Acquia DAM" source) and saved on both sites. It renders from
  `embed.widencdn.net` (`w=480`/`w=1090` srcset) with the DAM alt text.
- A deleted media item is skipped and logged; the description still shows.

## Known issues

- Chart text is small on phones; the description and table carry the data.
- Closed panels do not print; use "Show the description open" for pages
  that are often printed.
- Screen readers not tested beyond automated checks.

## 1.0.1 retest: text format fallback (Oct. 23, 2026)

Retested on Drupal 10 and 11 with `basic_html`, `full_html` and
`restricted_html` deleted and "Simple" as the only HTML format. Blocks saved
with "Simple" and blocks still pointing at the deleted `basic_html` both
render (the latter as plain text through the fallback format). The block
form opens with "Simple" selected and no disabled editors. axe-core
(WCAG 2.1 A/AA tags) found no violations in the block output or the block
form. No change to any criterion result.

## 1.1.2 retest: DAM picker images only (Nov. 1, 2026)

Retested on local Drupal 10.6 and 11.4 (Claro pop-up, meck theme CSS
added), Chromium with axe-core 4.x (WCAG 2.0/2.1 A and AA tags), at 1280
and 390 px: the "Add media" pop-up on its first page, every AJAX pager page
and the last page, the pop-up after a refused PDF pick, and the block form
after a real image pick. Result: 0 violations. Fixed on the way: tab bar
`ul role="navigation"` (aria-allowed-role, listitem), pager `h4` after the
status `h2` (heading-order), unlabeled checkboxes after AJAX paging (label).
The error is announced as a status message and names the item and its type
(3.3.1). Only images were listed (36 of 36 on Drupal 10, 37 of 37 on
Drupal 11); a forged PDF pick was refused and nothing was added. No overflow
at 390 px.

## 1.1.3 retest: remote DAM view (Nov. 1, 2026)

Retested on local Drupal 10.6 and 11.4 with a remote DAM view like the
site's (`acquia_dam_assets`, Entity Browser display, select and rendered
entity fields, 12 per page) and a mocked Acquia DAM API (seven images, two
PDFs, one Office file). Chromium with axe-core 4.x (WCAG 2.0/2.1 A and AA
tags), at 1280 and 390 px: the pop-up list, the list after a search, and the
pop-up after a refused PDF pick. Result: 0 violations. Axe flagged one
aria-prohibited-attr item and one color-contrast item as "needs review"; check
them by hand. The DAM was asked for `ft:(image)` only, and only the seven
images were listed ("Displaying 1 - 7 of 7"). No overflow at 390 px. Not
tested: the real Acquia DAM, the site's own select field plugin and a real
pick from the remote list (the sandbox can't load a DAM asset that isn't
imported yet).
