# WCAG 2.1 AA report – Volunteer Opportunities 1.0.0

Tested 2026-10-23 on local Drupal 10.3+ and Drupal 11 test sites, Olivero front end with the Mecklenburg (meck) theme CSS loaded and without it, using Playwright (Chromium) and axe-core (WCAG 2.0/2.1 A and AA tags). Test content used a test bundle and EXAMPLE text.

## Automated results

| Site | axe scans | Violations | Lowest measured text contrast |
|---|---|---|---|
| Drupal 10 | 14 | 0 | 4.59:1 |
| Drupal 11 | 14 | 0 | 4.59:1 |

Scans cover the Layout Builder block form, every front-end case at 1280 and 390 wide in both themes, and interactive states.
`php -l`: no errors. PHPStan level 5 (with phpstan-drupal and deprecation rules): no errors.

## Manual / scripted checks

- Main (6 cards, 3 per row), two-column with teal accent and faded-purple background, and empty cases in both themes at 1280 and 390.
- Keyboard: chip focus visible; Library/Events/All filters; aria-pressed and count verified; focus stays on the chip.
- Clock moved +5 days: past “Last day” card drops off and chips update.
- Validation: bad sign-up link, spots filled greater than total.
- Reflow at 320 CSS px: no horizontal scrolling. Text spacing at 390: no clipping.
- No JavaScript: content still complete (progressive enhancement).

## Success criteria

| Criterion | Result | Notes |
|---|---|---|
| 1.1.1 Non-text Content | Pass | Decorative icons/tiles are `aria-hidden`; meaningful images use the media item alt. |
| 1.3.1 Info and Relationships | Pass | Real headings, lists, labels, fieldsets and tables; heading levels follow the chosen level. |
| 1.3.2 Meaningful Sequence | Pass | DOM order matches visual order at all widths. |
| 1.4.1 Use of Color | Pass | State is always text or icon + text. |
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
| 4.1.3 Status Messages | Pass | Filter count announced in a polite status region. Counts and changes use polite status regions where applicable. |

## Known notes

- Console messages on the test sites were only missing theme font files and media icon thumbnails (test-site artifacts, not module errors).
- Screen reader spot checks with NVDA/JAWS/VoiceOver should still be done on the County site before launch; automated tools cannot confirm announcement wording.

## Screenshots

- `screenshots/vol-d11-main-desktop-1280.png`
- `screenshots/vol-d11-main-mobile-390.png`
- `screenshots/vol-d11-two-desktop-1280.png`
- `screenshots/vol-d11-layout-builder-form.png`
