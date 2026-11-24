# WCAG 2.1 AA report: Language Access Notice 1.0.1

Tested 23 Oct 2026 on Drupal 10.6.20 and 11.4.11 (Olivero front end, Claro
admin, and Olivero with the meck theme CSS injected) with Playwright,
Chromium and axe-core (WCAG 2.0/2.1 A and AA rules). The test content is
EXAMPLE data. The phone number used in testing, 980-555-0142, is fictional,
and the notices are sample text that needs review by a qualified translator.

| Check | Result |
|---|---|
| axe on the Layout Builder form (D10, D11) | 0 violations |
| axe on the front end: full purple (8 languages), teal (with Marshallese "Other" and Urdu), white with gold edge (no phone), 5 banners, block-title fallback; 1280 and 390; with and without meck CSS | 0 violations |
| Reflow at 320 px, and at 390 px with WCAG text spacing | No overflow, no horizontal scroll |
| Language of parts (3.1.2) | Every card and banner link has `lang` and `dir`; links have `hreflang`; English names are `lang="en" dir="ltr"`; "Other" uses the typed code (`mh`) |
| Right to left | Arabic and Urdu cards are `dir="rtl"` and render right to left; the phone stays `<bdi dir="ltr">` |
| Phone | `tel:+19805550142` call link in the band and in each notice; empty phone shows XXX-XXX-XXXX and no link |
| Structure | `section` labelled by the title; title h2 > language names h3; cards and banner names in labelled lists |
| Contrast | Lowest 5.31:1 (white on teal, teal links on white); most text 12.6:1 to 16.5:1, on all five colors |
| Focus | 3 to 4 px outline; white on dark bands, teal or purple on light ones; logical tab order (phone, notice phones, links, buttons) |
| Forced colors | Band and card borders kept (CanvasText) |
| Validation | Empty notice in the full layout, "Other" with no code, a `javascript:` button link and a button with no text are rejected, with `aria-invalid` |
| Sample text | New blocks get 8 sample notices; the visible "Sample text" note and an editor note stay until unchecked |
| Title settings | Display H3, gold highlight, centred title rendered on the teal case; an empty Title uses the block Title as the H2 |
| Console errors | None from the module (the test sites' missing theme fonts give 404s) |
| PHP | `php -l` clean; phpstan level 5: no errors |

Success criteria covered: 1.3.1, 1.3.2, 1.4.1, 1.4.3, 1.4.4, 1.4.10,
1.4.11, 1.4.12, 2.1.1, 2.4.4, 2.4.6, 2.4.7, 3.1.1, 3.1.2, 3.3.1, 3.3.2
and 4.1.2.

## Notes

- Two notices with the same title on one page give two regions with the
  same accessible name (axe landmark-unique). Found on the test page with
  five banners and fixed in the test content; the README tells editors to
  use different titles or "No heading".
- The translations are not checked by this test. Correct language tagging
  only helps if the text is a real, reviewed translation.
- The core Claro off-canvas form shows "needs review" color-contrast items
  (core markup over the dimmed page); axe reports no violations.

## 1.0.1 recheck (29 Oct 2026)

Chromium (Playwright) with the meck theme CSS and the 18 languages used on
node 502, with and without Noto Sans Tamil installed. Tamil, Hindi, Telugu,
Burmese, Arabic, Dari, Korean and Traditional Chinese now use a regular
script font at the same size (checked with the browser's rendered-font
report); no card overflows at 1100 px or 390 px (1.0.0 Tamil overflowed);
no horizontal scroll at 390 px. Supports 1.4.4, 1.4.8 (readable text) and
1.4.10. Contrast, `lang`, `dir` and markup are unchanged.
