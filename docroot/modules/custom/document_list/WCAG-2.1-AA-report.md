# WCAG 2.1 AA report – Document List 1.3.0

Tested 2026-10-23 on local Drupal 10.3+ and Drupal 11 test sites, Olivero front end with the Mecklenburg (meck) theme CSS loaded and without it, using Playwright (Chromium) and axe-core (WCAG 2.0/2.1 A and AA tags). Test content used a test bundle and EXAMPLE text.

## 1.3.0 (tested Nov. 1, 2026)

Tested on local Drupal 10.6 and Drupal 11.4 test sites with Playwright (Chromium) and axe-core (WCAG 2.0/2.1 A and AA tags). The front end used the meck theme CSS. Font Awesome Free 6.5.2 stood in for the meck theme's Font Awesome Pro 7.3.1 (same class names). The Layout Builder form was tested in the off-canvas tray. Scripted checks: Drupal 10 76/76, Drupal 11 76/76. PHP kernel-style checks: 31/31 on both. On Drupal 11, `drush updb` reported no pending updates, and `pml` shows 1.3.0 enabled.

**What changed for accessibility**

- File icons by extension in all three styles. Icons are `aria-hidden` and the link name still carries the type and size ("Annual report (PDF, 2.4 MB)"). The visible "PDF · 2.4 MB" badge stays decorative (`aria-hidden`), so the facts are not read twice. The module has no external-link icon of its own.
- File type, File size and Updated date were removed from the form, so there are fewer fields to fill in (3.3.2).
- Title auto-fill: the note "Filled in from the DAM. You can change it." is a visible text note, not color alone. Its id comes first in the Title's `aria-describedby`, and the change is announced through `Drupal.announce` (4.1.3 Status Messages). Focus does not move (3.2.2 On Input). Typed titles are never overwritten. Typing clears the note.
- The Title help text says the title is the link text and should describe the document, not the file name (2.4.4, 2.4.6).

**Results (Drupal 10 and Drupal 11, same results on both)**

- Front end: List, Grid and Compact at 1280, 390 and 320 wide. axe at 1280 and 320 gave 6 scans and 0 violations. Every item has the right icon glyph and family color. Icons and badges are `aria-hidden`. The sr-only "(PDF, 2.6 MB)" is in the link name. Dates are in AP Style ("Aug. 18, 2021"). Card rows have equal heights. "Newest first" follows the DAM upload date. There is no horizontal scrolling at 320 (1.4.10). No external-link icons from the module.
- Form, in the Layout Builder tray: the removed fields are absent. After a local-file pick and after a DAM pick, axe gave 2 scans and 0 violations. The auto-fill, note, `aria-describedby` and announcement were checked. Re-picking, typing and keeping a typed title were checked. Font Awesome glyphs render in the tray.
- Saved block: after saving the layout, the front end shows the DAM title, `fa-file-pdf`, "(PDF, 2.6 MB)" and "Aug. 18, 2021". axe gave 1 scan and 0 violations.
- Console: no JavaScript errors. The ignored network messages were font 404s from the copied meck CSS and, on Drupal 11 only, a 404 for a core Media Library AVIF thumbnail of the test fixture. Neither comes from this module.

**Contrast in the tray** (dark tray `#444`)

| Item | Colors | Ratio |
|---|---|---|
| Auto-fill note | `#e5e5e5` on `#444` | 7.73:1 |
| Auto-filled Title field text | `#1b1b1b` on `#f5f5fa` | 15.85:1 |
| Picker status text | `#1b1b1b` on `#f7f7f9` | 16.10:1 |
| Type/size/date chips | `#3d4551` on white | 9.68:1 |
| PDF icon (non-text, 1.4.11) | `#b3261e` on `#f7f7f9` | 6.11:1 |

The auto-filled state does not rely on color: the visible note says what happened, and the field's border is 2px thick, which still shows in forced-colors mode. The picker's file box and chips get a `CanvasText` border in forced colors.

**Screenshots (1.3.0)** are in `screenshots/` next to the zip (not inside the module): `{d10,d11}-front-{list,grid,compact}-{1280,390,320}.png`, `{d10,d11}-form-offcanvas-autofilled.png`, `{d10,d11}-form-picker-autofilled.png`, `{d10,d11}-form-offcanvas-dam.png`, `{d10,d11}-form-picker-dam.png` and `{d10,d11}-front-saved-from-form.png`.

**Not verified:** the real meck theme with Font Awesome Pro 7.3.1, live Widen data, a DAM pick through the real Media Library DAM tab (the test site has no mock DAM assets in the library, so the test used the same hidden-field path that the Media Library insert uses), and manual screen reader checks.

## 1.2.0 (tested 2026-10-29)

No markup, CSS or JavaScript change. 1.2.0 only fills in the file size (and type when the DAM file name has no extension) for Acquia DAM documents from the DAM metadata, so more link names now include the size (“Budget ordinance (PDF, 2.6 MB)”), which helps 2.4.4 Link Purpose. Rendered HTML for core File documents in all three styles is identical to 1.1.0 (same checksum), so the 1.1.0 axe and keyboard results below still apply. When the DAM cannot be reached, the link name has the type only, as in 1.1.0, and an editor-only note asks for a size.

## 1.1.0 card styles (tested 2026-10-29)

Local Drupal 10 sandbox, Olivero front end with the meck theme CSS and Font Awesome loaded, Playwright (Chromium) and axe-core (WCAG 2.0/2.1 A and AA). Drupal 11 was not re-run for 1.1.0.

- Upgrade from 1.0.1: two saved blocks (List one list, List grouped) render the same HTML after the upgrade (whitespace-normalised diff). The only difference is the new “Category A to Z” option in Sort by on the one-list block. `drush updb`: no pending updates.
- Six cases (List, Grid, Compact × One list, Grouped) at 1280, 390 and 320 wide. axe at 1280 and 320: 12 scans, 0 violations.
- Grid: 3 / 1 / 1 columns at 1280 / 390 / 320 in the sandbox content column (2 columns in medium containers). Compact: 2 / 1 / 1. Rows have equal heights and the date is pinned to the bottom.
- Every card has exactly one link (the title), and there are no HTML-version links on cards. Each list is `ul > li`. Tags are hidden when grouped. Corners are 12px and the font is Lato.
- Reflow at 320: no horizontal scrolling in any case.
- Filter typing in Grid and Compact (“rep”): 2 suggestions, list filtered to 2 cards, count and status announced. Category filter (Forms) and Sort by Category A to Z (categories A–Z, titles A–Z within) work the same in all three styles. Sort by announces “Sorted by Category A to Z.”
- Category sort option: present in Sort by for one-list blocks, absent for grouped blocks.
- Focus ring on card links: solid 3px.
- Without Font Awesome: a colored file-type tile shows. Without JS: all 7 documents show and the tools are hidden.
- Contrast: badge `#3d4551` on `#f0f0f2` 8.51:1, tag `#005f6f` on white 7.33:1, muted text `#5d594d` 7.00:1, PDF icon `#b3261e` 6.54:1, teal accent border 5.31:1. The light grey card outline (1.65:1) is decorative; the card is not a control, and the teal accent and the link carry the boundary.
- Console: no JavaScript errors. The only messages were missing theme font files from the injected test CSS.

## Automated results

| Site | axe scans | Violations | Lowest measured text contrast |
|---|---|---|---|
| Drupal 10 | 14 | 0 | 6.54:1 |
| Drupal 11 | 14 | 0 | 6.54:1 |

Scans cover the Layout Builder block form, every front-end case at 1280 and 390 wide in both themes, and interactive states.
`php -l`: no errors. PHPStan level 5 (with phpstan-drupal and deprecation rules): no errors.

## Manual / scripted checks

- Main list (7 documents) and grouped (title sort, faded-purple background) in both themes at 1280 and 390, and the editor-built block.
- Combobox: “rep” suggestions, arrows + aria-selected, Enter, Escape, accent match, “zzz” no-match message, Clear filter, Category + “fee”, sort, click on a suggestion, grouped “minutes”, mobile 390.
- Tab order: filter → Clear → Category → Sort by → document links.
- Document picker (1.0.1), in the Layout Builder tray: **Choose document** opens the Media Library dialog with Enter; picking a document and **Insert selected** shows “Selected document: TITLE (XLSX, 48 KB)” and moves focus to **Replace document**; **Remove document** clears it and returns focus to **Choose document**; the picked document renders on the page. axe on the picker and on the whole tray: 0 violations.
- axe with the suggestion list open (desktop, mobile and grouped).
- Validation: document required, same document twice, bad HTML link, bad size format. Editor notes for missing file, unknown size, file-name-looking title, inconsistent category casing.
- Reflow at 320 CSS px: no horizontal scrolling. Text spacing at 390: no clipping.
- No JavaScript: content still complete (progressive enhancement).

## Success criteria

| Criterion | Result | Notes |
|---|---|---|
| 1.1.1 Non-text Content | Pass | Decorative icons/tiles are `aria-hidden`; meaningful images use the media item alt. |
| 1.3.1 Info and Relationships | Pass | Real headings, lists, labels, fieldsets and tables; heading levels follow the chosen level. |
| 1.3.2 Meaningful Sequence | Pass | DOM order matches visual order at all widths. |
| 1.4.1 Use of Color | Pass | State is always text or icon + text. |
| 1.4.3 Contrast (Minimum) | Pass | Measured text contrast at least 6.54:1; buttons use the theme's USWDS classes. |
| 1.4.4 Resize Text | Pass | rem-based; tested with text spacing. |
| 1.4.10 Reflow | Pass | No horizontal scrolling at 320 CSS px (checked on every case). |
| 1.4.11 Non-text Contrast | Pass | Focus rings and control borders at least 3:1. |
| 1.4.12 Text Spacing | Pass | WCAG text-spacing bookmarklet values applied at 390; no clipping. |
| 2.1.1 Keyboard | Pass | Every control works with the keyboard (tested). |
| 2.4.3 Focus Order | Pass | Tab order follows the visual order (tested). |
| 2.4.6 Headings and Labels | Pass | Descriptive headings and visible labels. |
| 2.4.7 Focus Visible | Pass | 3–4px focus outlines verified on each control. |
| 3.3.1 Error Identification | Pass | Server-side validation names the item and field; fields get `aria-invalid`. |
| 3.3.2 Labels or Instructions | Pass | Every form field has a label and help text. |
| 4.1.2 Name, Role, Value | Pass | Combobox follows the ARIA 1.2 pattern; checked with axe while open. Native elements first; ARIA only where needed. |
| 4.1.3 Status Messages | Pass | Count announced in a polite status region (debounced). Counts and changes use polite status regions where applicable. |
| 2.4.4 | Pass | Link text includes type and size; HTML-version link includes the title. Card badges are `aria-hidden`; type and size are in the title link name. |

## Known notes

- Console messages on the test sites were only missing theme font files and media icon thumbnails (test-site artifacts, not module errors).
- Screen reader spot checks with NVDA/JAWS/VoiceOver should still be done on the County site before launch; automated tools cannot confirm announcement wording.
- Test-site note (1.0.1): Olivero’s own error messages in the Layout Builder tray use `role=contentinfo`, so axe flags a duplicate footer landmark while a validation message is on screen. This is core Olivero markup, not this module; the tray scan was run after the message was dismissed. The picker itself scans clean either way.

## Screenshots

1.1.0 card screenshots are delivered separately (not in the module zip): `docl110-grid-1280.png`, `docl110-compact-1280.png`, `docl110-grid-grouped-1280.png`, `docl110-compact-grouped-1280.png`, the 390 and 320 versions, `docl110-*-filter-typed-1280.png`, `docl110-*-sorted-by-category-1280.png`, `docl110-grid-no-fontawesome-1280.png`.

1.0.1 screenshots (earlier package):

- `screenshots/docl-d11-main-desktop-1280.png`
- `screenshots/docl-filter-suggestions-1280-d11.png`
- `screenshots/docl-filter-no-match-1280-d11.png`
- `screenshots/docl-grouped-filtered-1280-d11.png`
- `screenshots/docl-d11-grouped-mobile-390.png`
- `screenshots/docl-filter-suggestions-390-d11.png`
- `screenshots/docl-d11-layout-builder-form.png`
- `screenshots/docl-d10-media-library-picker.png`
- `screenshots/docl-d11-media-library-picker.png`
- `screenshots/docl-d10-picker-selected.png`
- `screenshots/docl-d11-picker-selected.png`
