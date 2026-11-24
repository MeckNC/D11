# WCAG 2.1 AA report – Budget at a Glance 1.1.0

Tested Nov. 1, 2026 on local Drupal 10 (port 8870) and Drupal 11.4 (port 8871) test sites, each updated from 1.0.0 with `drush updb` (no pending updates) and `drush cr`. Olivero front end with the Mecklenburg (meck) theme CSS loaded and without it, using Playwright (Chromium) and axe-core (WCAG 2.0/2.1 A and AA tags). Test content used EXAMPLE text and the 1.0.0 test blocks, unchanged.

## Automated results

| Site | axe scans | Violations | Lowest measured text contrast |
|---|---|---|---|
| Drupal 10 | 20 | 0 | 4.59:1 (theme Primary button) |
| Drupal 11 | 20 | 0 | 4.59:1 (theme Primary button) |

Scans cover the Layout Builder block form, every front-end case (main, table closed on the faded-purple background, table visible) at 1280, 390 and 320 wide in both themes, and the opened table.
`php -l`: no errors in any PHP file. The module has no JavaScript, so there is nothing for `node --check`. PHPStan was not re-run for 1.1.0.

## Measured contrast (text)

| Pair | Ratio |
|---|---|
| Body, names, values, table cells `#1b1b1b` on white | 17.22:1 |
| Title, total amount, chart heading, caption, toggle `#211746` on white | 16.46:1 |
| Table header and stacked row names `#211746` on `#f5f5fa` | 15.15:1 |
| Zebra rows: `#1b1b1b` on `#fafafc` | 16.52:1 (calculated) |
| Stacked total row white on `#211746` | 16.46:1 |
| Chart summary `#3d4551` on white | 9.68:1 |
| Theme Primary button (white on red) | 4.59:1 |

## Chart fills (1.4.11) against the white chart card

| Bar color | Fill | Ratio | Extra cue |
|---|---|---|---|
| Teal (`p1`) | `#00768a` | 5.31:1 | text label |
| Purple (`p2`) | `#211746` | 16.46:1 | text label |
| Poppy red (`p3`) | `#ef3e3d` | 3.87:1 | text label |
| Adjusted cool gray (`p4`) | `#5d594d` | 7.00:1 | text label |
| Warm gray (`p5`) | `#8e8b82` | 3.41:1 | text label |
| Light gray (`p6`) | `#aeaca6` | 2.27:1 | `#211746` hatch, 16.46:1 |
| Green (`p7`) | `#b0d239` | 1.73:1 | `#211746` hatch, 16.46:1 |
| Light green (`p8`) | `#c8e074` | 1.46:1 | `#211746` hatch, 16.46:1 |

Every bar's name, amount and share are also visible text, and the same numbers are in the data table.

## Manual / scripted checks

- Main, table-closed with faded-purple background, and table-visible cases in both themes at 1280, 390 and 320.
- Keyboard: the table toggle (`<summary>`) takes focus with a 3px `#1a4480` outline, opens with Enter and closes and reopens with Space; then Tab reaches the table region and the buttons.
- Phones (390): the table shows stacked rows (`display: block`), the header row is visually hidden, and the ARIA roles `table`, `rowgroup`, `row`, `columnheader`, `rowheader` and `cell` are present. The “Amount”/“Share” labels come from `data-label` with empty alt text for the generated content, so screen readers rely on the column headers.
- CSV download checked: file name and contents match the table.
- Validation: fiscal year required, at least 2 categories, amounts must be numbers, CSV link required when chosen.
- Reflow at 320 CSS px: no horizontal scrolling in any case. Text spacing at 390: no clipping.
- No JavaScript: content still complete.

## Success criteria

| Criterion | Result | Notes |
|---|---|---|
| 1.1.1 Non-text Content | Pass | Bars, swatches, the chevron and Font Awesome icons are `aria-hidden` decoration; the values are text. |
| 1.3.1 Info and Relationships | Pass | Real headings and list; data table with caption, header `scope` and explicit ARIA table roles so stacked phone rows keep table semantics. Heading levels follow the chosen level. |
| 1.3.2 Meaningful Sequence | Pass | The stat card reads label then amount (the amount shows first visually); the meaning is the same either way. Otherwise DOM order matches visual order. |
| 1.4.1 Use of Color | Pass | Every bar has its name and value as text; light fills also carry a hatch. |
| 1.4.3 Contrast (Minimum) | Pass | Lowest measured text contrast 4.59:1; poppy red is never behind text. |
| 1.4.4 Resize Text | Pass | rem-based; tested with text spacing. |
| 1.4.10 Reflow | Pass | No horizontal scrolling at 320 CSS px (every case); the table stacks on phones. |
| 1.4.11 Non-text Contrast | Pass | Fills at least 3:1, or hatched at 16.46:1; toggle border 16.46:1; focus rings at least 3:1. |
| 1.4.12 Text Spacing | Pass | WCAG text-spacing values applied at 390; no clipping. |
| 2.1.1 Keyboard | Pass | Toggle with Enter and Space, table region and buttons by Tab (tested). |
| 2.4.3 Focus Order | Pass | Tab order follows the visual order (tested). |
| 2.4.6 Headings and Labels | Pass | Descriptive headings and visible labels. |
| 2.4.7 Focus Visible | Pass | 3–4px focus outlines verified on the toggle, table region and buttons. |
| 2.5.5 Target Size (AAA, for reference) | Met | The toggle is at least 44px tall. |
| 3.3.1 Error Identification | Pass | Server-side validation names the item and field; fields get `aria-invalid`. |
| 3.3.2 Labels or Instructions | Pass | Every form field has a label and help text. |
| 4.1.2 Name, Role, Value | Pass | Native `<details>`/`<summary>` for the toggle; ARIA only for the table roles. |
| 4.1.3 Status Messages | Pass | Form counts and changes use polite status regions (unchanged from 1.0.0). |

## Known notes

- Font Awesome icons (badge and toggle icon) print only when the meck theme with its `icon-fa` library is active. The test sites do not run the meck theme, so the icons were checked in rendered markup only (classes and `aria-hidden`), not on screen.
- Forced-colors mode: bars and swatches keep their fills with a system-color outline, and the toggle gets a ButtonText border (code review, not tested in a forced-colors browser).
- Console messages on the test sites were only theme font files missing from the injected theme CSS (test-site artifact).
- Screen reader spot checks with NVDA/JAWS/VoiceOver should still be done on the County site before launch, especially the stacked phone table.

## Screenshots

- `screenshots/bag-d11-main-desktop-1280.png`
- `screenshots/bag-d11-main-mobile-390.png`
- `screenshots/bag-d11-closed-phone-320.png`
- `screenshots/bag-d11-visible-desktop-1280.png`
- `screenshots/bag-d11-visible-mobile-390.png`
- `screenshots/bag-d11-layout-builder-form.png`
