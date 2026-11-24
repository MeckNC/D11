# WCAG 2.1 AA report – Due Date Reminder 1.1.0

## 1.1.0 retest (Oct. 31, 2026)

Drupal 10.6.20 and 11.4.11 test sites, Olivero, Playwright (Chromium) + axe-core (WCAG 2.0/2.1 A/AA + best practice).
Upgrade tested over a block saved by 1.0.1 with plain-text Details and If you are late.

| Check | Drupal 10 | Drupal 11 |
|---|---|---|
| Legacy block renders the same after upgrade (only a wrapper `div.ddr__details` added) | Pass | Pass |
| Legacy text opens in CKEditor 5 as the same paragraphs/lists, with a note | Pass | Pass |
| CKEditor 5 on Details and If you are late, every row, after Add/Remove deadline | Pass | Pass |
| Front end renders bold, lists, links, h4 and ordered list; buttons primary/outline | Pass | Pass |
| axe on the block, 1280 and 390 wide | 0 violations | 0 violations |
| Reflow at 390: no horizontal scrolling | Pass | Pass |

- 1.3.1 / 2.4.6: headings inside rich text are the editor's responsibility; the help text asks for one level below the deadline name. The module cannot check this.
- 2.4.4: link text in rich text is the editor's responsibility; the help text asks for descriptive link text. Links in rich text are underlined (1.4.1).
- Tray axe: on a fresh tray load, 0 color-contrast violations. Right after an AJAX add/remove, axe reported the row Move/Remove buttons mid-transition (same result in faq_list 1.2.0; not new). On the Drupal 11 site a separate style-check CKEditor plugin added `landmark-unique`, and an h4 typed into the editor tripped `heading-order` inside the tray: both are from editor content/another module, not this block.

---

## 1.0.0 report

Tested 2026-10-23 on local Drupal 10.3+ and Drupal 11 test sites, Olivero front end with the Mecklenburg (meck) theme CSS loaded and without it, using Playwright (Chromium) and axe-core (WCAG 2.0/2.1 A and AA tags). Test content used a test bundle and EXAMPLE text.

## Automated results

| Site | axe scans | Violations | Lowest measured text contrast |
|---|---|---|---|
| Drupal 10 | 22 | 0 | 4.59:1 |
| Drupal 11 | 22 | 0 | 4.59:1 |

Scans cover the Layout Builder block form, every front-end case at 1280 and 390 wide in both themes, and interactive states.
`php -l`: no errors. PHPStan level 5 (with phpstan-drupal and deprecation rules): no errors.

## Manual / scripted checks

- Card, banner, “due today”, empty (all passed) and label-fallback cases in both themes at 1280 and 390.
- JS recount with the clock moved +13 and +365 days (hero switches to the next deadline; list empties).
- Keyboard: focus visible on the disclosure and pay button; Enter opens the disclosure.
- Validation: missing due date, bad link, link without text — errors name the deadline and mark the fields `aria-invalid`.
- Reflow at 320 CSS px: no horizontal scrolling. Text spacing at 390: no clipping.
- No JavaScript: content still complete (progressive enhancement).

## Success criteria

| Criterion | Result | Notes |
|---|---|---|
| 1.1.1 Non-text Content | Pass | Decorative icons/tiles are `aria-hidden`; meaningful images use the media item alt. |
| 1.3.1 Info and Relationships | Pass | Real headings, lists, labels, fieldsets and tables; heading levels follow the chosen level. |
| 1.3.2 Meaningful Sequence | Pass | DOM order matches visual order at all widths. |
| 1.4.1 Use of Color | Pass | Days-left and “passed” states are words; the color band is decoration. State is always text or icon + text. |
| 1.4.3 Contrast (Minimum) | Pass | Measured text contrast at least 4.59:1; button colors limited to passing pairs. |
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
| 4.1.2 Name, Role, Value | Pass | Native elements first; ARIA only where needed. |
| 4.1.3 Status Messages | Pass | Counts and changes use polite status regions where applicable. |
| 2.2.1 | Pass | No time limits; the countdown is static text recalculated on load. |

## Known notes

- Console messages on the test sites were only missing theme font files and media icon thumbnails (test-site artifacts, not module errors).
- Screen reader spot checks with NVDA/JAWS/VoiceOver should still be done on the County site before launch; automated tools cannot confirm announcement wording.

## Screenshots

- `screenshots/ddr-d11-card-desktop-1280.png`
- `screenshots/ddr-d11-card-mobile-390.png`
- `screenshots/ddr-d11-banner-desktop-1280.png`
- `screenshots/ddr-d11-layout-builder-form.png`
