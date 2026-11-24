# WCAG 2.1 AA report – Location and Map Card 1.1.2

## 1.1.2 retest (Nov. 1, 2026)

1.1.2 changes one CSS rule: the **Get directions** button (`.lmc .lmc__buttons a.usa-button`) has 12px corners instead of the theme's 8px. Retested on the local Drupal 10.6 and Drupal 11.4 test sites after copying in 1.1.2 and running `drush updb -y && drush cr` (no pending updates), with the meck theme CSS loaded:

| Site | Cards checked (1280 and 390) | Get directions computed `border-radius` | Load interactive map | axe WCAG A/AA violations |
|---|---|---|---|---|
| Drupal 10 | Google map left, Google map top, click to load, Map image, None (10 scans) | 12px | 8px | 0 |
| Drupal 11 | Google map left, Google map top, click to load, None (8 scans) | 12px | 8px | 0 |

- Without the meck theme CSS (`button_fallback` only) Get directions is also 12px and Load interactive map 8px.
- Contrast, focus outline, accessible names and layout are unchanged; corner radius has no WCAG requirement.
- `php -l`: no errors in any PHP file.
- Screenshots: `lmc-112-button-corners-1280.png`, `lmc-112-button-corners-390.png`, `lmc-112-d11-button-corners-1280.png`.

## 1.1.1 retest (Nov. 1, 2026)

1.1.1 changes only the Hours help text in the form (and a code comment). Retested on the local Drupal 10 and Drupal 11 test sites after `drush updb -y && drush cr`:

| Site | What was scanned | axe violations |
|---|---|---|
| Drupal 10 | Full-page Configure block form (Hours and contact group open) at 1280 | 0 |
| Drupal 10 | Card with Embedded Google map and three hours rows at 1280 and 390 (card and whole page) | 0 |
| Drupal 11 | Full-page Configure block form at 1280; card at 1280 (card and whole page) | 0 |

- The Hours help text now reads: 'Add one row per day or range of days: pick the First day, an optional Last day for a range, and the Opens and Closes times, or check "Closed all day". The card lists the days and the times side by side in AP Style, for example "Monday to Friday" with "8 a.m. to 5 p.m.", "Saturday" with "9 a.m. to noon" and "Sunday" with "Closed". Leave the first day empty to hide the Hours rows.' The old text ('Shown as "Monday to Friday: 8 a.m. to 5 p.m."') no longer appears on either site.
- The card's hours list is unchanged: "Monday to Friday | 8 a.m. to 5 p.m.", "Saturday | 9 a.m. to noon", "Sunday | Closed". No horizontal overflow at 390.
- 3.3.2 Labels or Instructions: the help text now matches the controls (select lists and a checkbox) and the two-column display.
- `php -l`: no errors. No pending database updates.
- axe "needs review" only: `frame-tested` (Google iframe) and `color-contrast` (Claro admin form and Olivero page chrome), as in 1.1.0.

## 1.1.0 report

Tested Nov. 1, 2026 on local test sites:

- Drupal 10.6.20 (SQLite, Olivero front end, Claro admin)
- Drupal 11.4.11

The Mecklenburg (meck) theme stylesheet (`themes/custom/meck/dist/style.css`) was injected on the front end. Tools: Playwright (Chromium) and axe-core. Test content used EXAMPLE text.

## Automated results

| Site | What was scanned | axe violations |
|---|---|---|
| Drupal 10 | Embedded Google map, left and top, at 1280 and 320 | 0 |
| Drupal 10 | Click to load at 1280 and 320 (before loading) | 0 |
| Drupal 10 | Map image at 1280; None at 1280 and 320 | 0 |
| Drupal 10 | 1.0.1 blocks (LB override, LB defaults) before `drush updb` on 1.0.1, on 1.1.0 before updb (lazy upgrade), and after updb | 0 |
| Drupal 10 | Off-canvas Add block form; full-page Configure block form, including after a submit with errors | 0 |
| Drupal 11 | Google left, Click to load, None, and an updated 1.0.1 node (node 207) at 1280 | 0 |

axe "needs review" items:

- **`frame-tested`:** on the Google iframe. axe cannot scan inside Google's frame (see Known notes).
- **`color-contrast`:** on the Click to load placeholder, which has a background pattern. Measured by script:
  - placeholder text: 11.09:1
  - Load interactive map button: 4.59:1
- **`color-contrast`:** in the Claro form, from core admin styles.

Other automated results:

- **Lowest measured text contrast on the card:** 4.59:1, white on `#d93838` (theme button).
- **Reflow:** no horizontal overflow inside the card at 320 CSS px (every case).
- **Code:** `php -l` reports no errors. Twig compiles on Drupal 10 and 11. Config schema checks pass after the update. The `deprecated` schema keys `hours_text` and `hours_url` raise a deprecation only for blocks that still contain them.

## Scripted checks

- **Embedded Google map:**
  - Loads with the page by default: the keyless embed URL redirects to Google's `/maps/embed` page, and a real map rendered.
  - iframe title is "Google map of EXAMPLE Valerie C. Woodard Center", with `loading="lazy"`.
  - Map left of the details at 1280; on top at 320.
- **Skip map:**
  - Hidden until focused, then visible with a 3px outline.
  - Enter moves focus to the map description (`figcaption`, `tabindex="-1"`). The next Tab goes to Get directions.
  - Works with JavaScript off.
- **Click to load:**
  - No request to Google before activation.
  - Enter on **Load interactive map** inserts the iframe (no lazy loading), removes the placeholder and moves focus to the map.
  - With JavaScript off, the button stays hidden and the note "Loading the interactive map needs JavaScript. Use the directions link instead." shows.
- **Hours and Contact:**
  - The Hours and Contact headings are one level below the card heading.
  - Hours are a `<dl>` in AP Style: each row is a `<dt>` (days) and `<dd>` (time) pair shown side by side, for example "Monday to Friday" / "8 a.m. to 5 p.m.", "Saturday" / "9 a.m. to noon", "Sunday" / "Closed". (The colon form "Monday to Friday: 8 a.m. to 5 p.m." is only the form's row legend.)
  - The More hours information link's accessible name includes the place ("More hours information for NAME").
  - The component adds no external-link icon of its own. Card radius 12px (was 8px in 1.0.1). Get directions button radius 12px from 1.1.2 (the theme's 8px before).
  - Get directions and Load interactive map use `usa-button usa-button--secondary`; there is no outline button in 1.1.0.
- **Update from 1.0.1:**
  - Old Hours button links became More hours information links: in an LB override, in LB defaults and in a block layout block.
  - Map type became Map image or None as expected.
  - Output was identical before updb (lazy upgrade) and after updb.
- **Form:**
  - New-block defaults: Embedded Google map, Click to load off, Automatic zoom, Show on the map "Street address and city", new tab on, one hours row (8 a.m. to 5 p.m.).
  - Map type radio descriptions are tied with `aria-describedby`.
  - `#states` show only the fields for the chosen Map type (including the read-only map title).
  - Hours row legends summarize each row. Closed all day disables the times.
  - Errors are named and set `aria-invalid`: the required Map description, a missing map image, closing before opening, last day before first day, bad links, and a link text without a link.

## Success criteria

| Criterion | Result | Notes |
|---|---|---|
| 1.1.1 Non-text Content | Pass | The Google map has a title and a required, always-visible text description. The map image has alt text plus the description. Icons are `aria-hidden`. |
| 1.3.1 Info and Relationships | Pass | Real headings, `<dl>` hours, lists, `figure`/`figcaption`, labels, fieldsets with legends. |
| 1.3.2 Meaningful Sequence | Pass | DOM order matches visual order at all widths. |
| 1.4.1 Use of Color | Pass | Nothing relies on color alone. |
| 1.4.3 Contrast (Minimum) | Pass | At least 4.59:1 for measured text. Button colors are limited to passing pairs. |
| 1.4.4 Resize Text | Pass | rem-based sizes. |
| 1.4.10 Reflow | Pass | No horizontal scrolling at 320 CSS px. Google's own map content pans inside the frame (exempt: 2D content). |
| 1.4.11 Non-text Contrast | Pass | Focus outlines and control borders are at least 3:1. |
| 2.1.1 Keyboard | Pass | Skip map, Load interactive map, links and every form control work with the keyboard. |
| 2.1.2 No Keyboard Trap | Pass | Skip map lets keyboard users bypass the iframe. Leaving the inside of the Google frame by keyboard was not tested (Google content). |
| 2.4.1 Bypass Blocks | Pass | Skip map link. |
| 2.4.3 Focus Order | Pass | Follows visual order. Focus moves to the map after Load interactive map and to the description after Skip map. |
| 2.4.4 Link Purpose | Pass | Directions, More hours information and Skip map links include the place name. |
| 2.4.6 Headings and Labels | Pass | Heading level H1–H6 (default H2); sub-headings one level below. The form's Contact sub-heading is an H2, so the form passes `heading-order`. |
| 2.4.7 Focus Visible | Pass | Verified on Skip map, the Load button and the description. |
| 3.2.2 On Input | Pass | Choosing a Map type only shows or hides related fields. |
| 3.2.5 Change on Request | Pass | The directions new tab is announced in the link name and can be turned off. |
| 3.3.1 Error Identification | Pass | Named errors and `aria-invalid`. |
| 3.3.2 Labels or Instructions | Pass | Every field has a visible label and help text. |
| 4.1.2 Name, Role, Value | Pass | The iframe is titled; the button is a native `<button>` described by the map title. |

## Known notes

- **Google's iframe content** is Google's own and was not audited; axe cannot scan it. Skip map and the required description give an equivalent path.
- **Keyed embed:** the Maps Embed API (keyed) URL was not loaded in testing because the test sites have no Responsive Google Map key. Only the keyless embed was exercised.
- **Theme:** the meck theme was not the active theme. Its CSS was injected into Olivero, and its font files return 404 on the test sites (a test artifact).
- **Screen readers:** NVDA, JAWS and VoiceOver spot checks should still be done on the County site before launch.

## Screenshots

Files in `screenshots/` (22):

- Google map: `lmc-110-google-left-1280.png`, `lmc-110-google-left-320.png`, `lmc-110-google-top-1280.png`
- Click to load: `lmc-110-click-to-load-1280.png`, `lmc-110-click-to-load-after-click-1280.png`, `lmc-110-click-to-load-no-js-1280.png`
- Skip map focus: `lmc-110-skip-map-link-focus-1280.png`
- Map image: `lmc-110-image-1280.png`
- None: `lmc-110-none-1280.png`, `lmc-110-none-320.png`
- 1.0.1 Layout Builder override before and after updb: `lmc-110-legacy-override-before-updb-1280.png`, `lmc-110-legacy-override-after-updb-1280.png`
- Editor form: `lmc-110-form-new-block-offcanvas-1280.png`, `lmc-110-form-hours-and-contact-group-1280.png`, `lmc-110-form-map-group-1280.png`, `lmc-110-form-validation-errors-1280.png`
- Drupal 11: `lmc-110-d11-google-left-1280.png`, `lmc-110-d11-legacy-207-1280.png`
- 1.1.1 Hours help text: `lmc-111-form-hours-help-1280.png`, `lmc-111-d11-form-hours-help-1280.png`; hours list: `lmc-111-hours-1280.png`, `lmc-111-hours-390.png`

The LB defaults and block layout update checks, Google top at 320 and Click to load at 320 were scanned but their screenshots are not included in the module.
