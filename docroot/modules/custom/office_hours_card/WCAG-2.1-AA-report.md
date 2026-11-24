# WCAG 2.1 AA report – Office Hours Card 1.2.1

## 1.2.1 retest (Nov. 1, 2026)

1.2.1 changes one CSS rule: the **Get directions** button (`.ohc .ohc__dir-buttons a.usa-button`) has 12px corners instead of the theme’s 8px. Retested on the local Drupal 10.6 and Drupal 11.4 test sites after copying in 1.2.1 and running `drush updb -y && drush cr` (no pending updates), with the meck theme CSS loaded:

| Site | Pages checked (1280 and 390) | Get directions computed `border-radius` | Other buttons | axe WCAG A/AA violations |
|---|---|---|---|---|
| Drupal 10 | 11 test pages (22 scans) | 12px on every Get directions button | Load interactive map and grid Details 8px; grid text link 0 | 0 |
| Drupal 11 | 11 test pages (22 scans) | 12px | same | 0 |

- Without the meck theme CSS (`button_fallback` only) the Get directions button is also 12px and the other buttons 8px.
- Contrast, focus outline (3px solid), accessible names and layout are unchanged; corner radius has no WCAG requirement. The best-practice `landmark-unique` note on the Drupal 10 Map type None page (four test blocks, two untitled grids) is unchanged from 1.2.0.
- `php -l`: no errors in any PHP file.
- Screenshots: `d10-121-get-directions-desktop-1280.png`, `d10-121-get-directions-mobile-390.png`, `d11-121-get-directions-desktop-1280.png`, `d10-121-get-directions-button-1280.png`.

The 1.2.0 report follows; it still applies except for the button corners.

## 1.2.0 report

Tested Nov. 1, 2026 on local test sites: Drupal 10.6 and Drupal 11.4, Olivero front end with the Mecklenburg (meck) theme CSS loaded, Claro / off-canvas Layout Builder form. Tools: Playwright (Chromium) and axe-core with the WCAG 2.0/2.1 A and AA tags (best-practice rules were also run and are reported separately). Test content used a test bundle and EXAMPLE text. The 1.0.x and 1.1.0 results for the status states, grid filter, Holiday schedule page and text spacing still apply; 1.2.0 changed the Single and Compact layout, the directions link and what is shown for closed days.

## Automated results

| Site | axe scans | WCAG A/AA violations | Lowest measured text contrast |
|---|---|---|---|
| Drupal 10 | 24 | 0 | 4.59:1 (white on the theme’s red Get directions and Load interactive map buttons) |
| Drupal 11 | 24 | 0 | 4.59:1 |

Scans per site, each at 1280 and 390 wide: eight blocks saved with 1.1.0 and updated in place (Map type None; Google map on the right, under the contact details and across the top; click to load; Map image; Compact sidebar with a Google map; grid), three new 1.2.0 blocks (Single card with a Google map; Single card with no map on a closed day; Compact sidebar with no map), and the Layout Builder add and edit forms.

Best-practice notes (not WCAG failures): `landmark-unique` on one Drupal 10 test page only (Map type None, 1280 and 390). That page holds four test blocks, two of them untitled grids with the same default label; 1.1.0 shows the same note on it, and every other page is clean. axe cannot look inside the cross-origin Google iframe (`frame-tested`, needs review).

Other measured contrast: map description 17.22:1; Hours / Contact headings, labels, badge and hours text 6.7:1 to 10.9:1.

`php -l`: no errors in any PHP file. `node --check`: no errors in the component JavaScript.

## Update from 1.1.0

- 1.1.0 blocks (every Map type and Map position, Compact, grid, and cards with the Make an appointment / Services offered buttons and closures) were on the page; 1.2.0 was copied in and `drush updb -y && drush cr` were run (“No pending updates”). Every page returns 200 with no PHP errors and 0 axe WCAG violations.
- Every stored Map position renders as the new layout; no buttons, closure banner or closures list show (0 found); stored Map type and description are kept in the edit form.
- Config schema check of every stored block: Drupal 10 schema OK for all 25 test blocks. On Drupal 11, two older test blocks report `label_display: not a valid choice` from core block settings written by the test setup script (not this module’s schema).

## Layout and map checks (Drupal 10 and 11)

- 1280, Single card with a map: two columns; the map is flush with the card’s top, left and bottom edges (within 1px) with the Map description under it; name, address, Get directions, Hours and Contact on the right. Matches the v4 mockup.
- 1280, Map type None: address, Get directions and contact on the left, hours on the right.
- 390 and Compact sidebar: one column with the map flush across the top, then the description, then the details. The Get directions button is full width on phones.
- 320: no sideways scrolling (page `scrollX` 0, `scrollWidth` equals the viewport, no element wider than the card) in any case.
- Title and intro sit above the card. Headings: H2 block title, H3 location name, H4 Hours and Contact; when the title is the location name, Hours and Contact are H3.
- Get directions: `usa-button usa-button--secondary`, `https://www.google.com/maps/dir/?api=1&destination=…`, `target="_blank"`, `rel="noopener"`, accessible name “Get directions to EXAMPLE … (opens in a new tab)”. A Directions link to a page on the same site opens in the same tab without the new-tab text; a link to another site opens in a new tab. No component external-link icon. Focus shows a 3px solid outline.
- Closed day (special closure Oct. 30-Nov. 2, 2026): badge reads “Closed today. EXAMPLE Staff training day. Reopens Tuesday at 8 a.m.”; no banner, no closures list.
- Compact: expander labeled “Full hours”.
- Google map iframe: title “Google map of …”, `loading="lazy"`, `referrerpolicy="strict-origin-when-cross-origin"`, `allowfullscreen`, unchanged from 1.1.0.
- Skip map link: visible on focus, moves focus to the map description (`<figcaption tabindex="-1">`).
- Click to load: no Google request before the button is pressed; Enter loads the iframe and moves focus to it.
- Corners: card and map frame 12px; Get directions button 12px from 1.2.1 (8px in 1.2.0); Load interactive map and grid Details buttons keep the theme’s `usa-button` radius (8px).
- Console: only missing test-site font files and Google’s own iframe messages; no errors from the module.

## Edit form checks (Drupal 10 and 11)

- Map position, Primary / Secondary button and closure notice fields are gone. New **Directions button text** field (default “Get directions”) in **Directions button and display**.
- Groups: Title and intro, Layout, Map, Locations, Closed days (status badge only), Status badge, Closed days from a Holiday schedule page (status badge only), Directions button and display. The closed-days help text says the dates are not shown on the card and only switch the badge to “Closed today”.
- Map description still required when a map shows: “Location 1: add a Map description (where the building is and how to find the entrance), or set Map type to None.”
- Editing a 1.1.0 block keeps its Map type; the Layout Builder preview shows an editor-only note naming the removed buttons.
- axe on the add and edit forms: 0 violations.

## Success criteria

| Criterion | Result | Notes |
|---|---|---|
| 1.1.1 Non-text Content | Pass | Google map iframe has a title and a required text description; Map image uses the media item’s alt text plus the description; decorative icons are `aria-hidden`. |
| 1.3.1 Info and Relationships | Pass | Hours table with caption and header scope; map is a `<figure>` with a `<figcaption>`; Hours and Contact are real headings; labels and fieldsets in the form. |
| 1.3.2 Meaningful Sequence | Pass | DOM order matches the visual order at all widths. |
| 1.4.1 Use of Color | Pass | Status badges use an icon and words; today’s row has a TODAY tag. |
| 1.4.3 Contrast (Minimum) | Pass | Lowest measured text contrast 4.59:1; button colors limited to passing pairs. |
| 1.4.4 Resize Text | Pass | rem-based sizes. |
| 1.4.10 Reflow | Pass | No horizontal scrolling at 320 CSS px. |
| 1.4.11 Non-text Contrast | Pass | Focus rings, card and map borders at least 3:1. |
| 1.4.12 Text Spacing | Pass | Text wraps; the map column keeps its size. |
| 2.1.1 Keyboard | Pass | Get directions, Skip map, Load interactive map, Full hours and every form control work with the keyboard. |
| 2.1.2 No Keyboard Trap | Pass | Skip map link goes around the Google iframe. |
| 2.4.1 Bypass Blocks | Pass | Skip map link before each map. |
| 2.4.3 Focus Order | Pass | Focus follows the visual order. |
| 2.4.4 Link Purpose | Pass | Get directions names the location and says it opens in a new tab; contact links sit under a Contact heading naming the location. |
| 2.4.6 Headings and Labels | Pass | Descriptive headings and visible labels. |
| 2.4.7 Focus Visible | Pass | 3px outline on Get directions; Skip map link appears on focus. |
| 3.3.1 Error Identification | Pass | Server-side validation names the location and field. |
| 3.3.2 Labels or Instructions | Pass | Every field has a label and help text; the required map description is marked. |
| 4.1.2 Name, Role, Value | Pass | Native elements; iframe title; button described by the map title. |
| 4.1.3 Status Messages | Pass | Grid count announced in a polite status region. |

## Known notes

- The keyless Google embed (`output=embed`) is not documented by Google and could change. A Maps Embed API key in Responsive Google Map switches every map to the documented API. The directions link uses Google’s documented Maps URLs and needs no key.
- With a Map image, the image is shown whole (not cropped) in the left column, so a wide photo can leave light bands above and below it on a tall card.
- Icons are inline SVGs in the template (as in 1.1.0), not Font Awesome classes.
- Screen reader spot checks with NVDA, JAWS and VoiceOver should still be done on the County site before launch.

## Screenshots

In `screenshots/` (Drupal 10 `d10-*` and Drupal 11 `d11-*`; the edit form is Drupal 10 only):

- `d10-121-get-directions-button-1280.png` (1.2.1)
- `d10-121-get-directions-desktop-1280.png` (1.2.1)
- `d10-121-get-directions-mobile-390.png` (1.2.1)
- `d11-121-get-directions-desktop-1280.png` (1.2.1)
- `d10-click-to-load-desktop-1280.png`
- `d10-compact-google-map-desktop-1280.png`
- `d10-compact-google-map-mobile-390.png`
- `d10-compact-no-map-mobile-390.png`
- `d10-form-closed-days-group-1280.png`
- `d10-form-directions-display-1280.png`
- `d10-form-edit-top-1280.png`
- `d10-grid-desktop-1280.png`
- `d10-single-google-map-desktop-1280.png`
- `d10-single-google-map-mobile-390.png`
- `d10-single-map-image-desktop-1280.png`
- `d10-single-map-image-mobile-390.png`
- `d10-single-no-map-closed-today-desktop-1280.png`
- `d10-single-no-map-closed-today-mobile-390.png`
- `d10-skip-map-link-focus-1280.png`
- `d11-click-to-load-desktop-1280.png`
- `d11-compact-google-map-desktop-1280.png`
- `d11-compact-google-map-mobile-390.png`
- `d11-compact-no-map-mobile-390.png`
- `d11-grid-desktop-1280.png`
- `d11-single-google-map-desktop-1280.png`
- `d11-single-google-map-mobile-390.png`
- `d11-single-map-image-desktop-1280.png`
- `d11-single-map-image-mobile-390.png`
- `d11-single-no-map-closed-today-desktop-1280.png`
- `d11-single-no-map-closed-today-mobile-390.png`
- `d11-skip-map-link-focus-1280.png`
