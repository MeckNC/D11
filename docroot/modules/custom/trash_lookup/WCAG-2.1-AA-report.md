# WCAG 2.1 AA report: Trash and Recycling Day Lookup 1.0.0

Tested 23 Oct 2026 on Drupal 10.6.20 and 11.4.11 (Olivero front end, Claro
admin) with Playwright, Chromium and axe-core. Demo mode (EXAMPLE data), plus
live mode against a local TEST-only mock service on Drupal 11.

| Check | Result |
|---|---|
| axe on the editor form (D10, D11) | 0 violations. Contrast "incomplete" on one item, checked by hand |
| axe on the front end: idle, found, not found, invalid, minimal, at 1280 and 390; after JS updates; live found, error and not found | 0 violations |
| Form | `role="search"`, visible label, hint and error linked by `aria-describedby`, `aria-invalid` on error, `autocomplete="street-address"` |
| Errors | Error text starts with a hidden "Error:". With JS, focus moves to the field |
| Status messages (4.1.3) | Results, not found and errors are announced in a polite live region without moving focus |
| No JavaScript | GET form submits and the page shows the same results |
| JavaScript | Results swap in with no reload. The URL updates and Back restores the previous result. If the fetch fails, the form submits |
| Headings | H2 title, H3 form heading, H4 "Results" (levels follow the chosen heading level) |
| Reflow: 320 px, 640 px (200% zoom), and 390 px with WCAG text spacing | No overflow. Cards 4 per row at 56rem+ container width, 2 below, 1 below 30rem; no words split |
| Contrast | All text 6.20:1 or more. Error text #b50909 6.98:1. Links 9.62:1. Button 16.46:1 |
| Color alone | Card icons are decorative (aria-hidden). Every day is written in words |
| Focus | 3 px solid #1a4480 on the field, button and links |
| Reduced motion | No animation with `prefers-reduced-motion: reduce` |
| Forced colors | Borders and focus use system colors |
| Layout Builder preview | No nested form (the button is `type="button"`) and a preview note |
| Console errors | None |

Success criteria covered: 1.3.1, 1.3.2, 1.3.5, 1.4.1, 1.4.3, 1.4.4, 1.4.10,
1.4.11, 1.4.12, 2.1.1, 2.4.3, 2.4.6, 2.4.7, 3.2.2, 3.3.1, 3.3.2, 4.1.2 and
4.1.3.

Not tested here: real county data, and screen readers other than through
the automated checks (NVDA/JAWS/VoiceOver checks are recommended before
go-live).

## 1.0.1 retest: title settings (23 Oct 2026)

Added the shared HeadingSettingsTrait (Title, Heading level H1 to H6 default
H2, Display heading style, Highlight, Text align center). The heading level
sets the real `<hN>`; the display style and highlight only change the look
(1.3.1, 2.4.6). Inner headings stay one level below the title, so the outline
has no skipped levels. Retested on D10 and D11: the form fields have labels
and descriptions, an editor-built block with level H2, display H4, gold
highlight and centred text rendered
`<h2 class="… meckco-heading-4 meckco-highlight secondary-color-gold meckco-heading-text-align--center">`,
and axe found 0 violations in the module on every page tested.

## 1.0.2 retest: text format fallback (23 Oct 2026)

Retested on Drupal 10 and 11 with `basic_html`, `full_html` and
`restricted_html` deleted and "Simple" as the only HTML format. Blocks saved
with "Simple" and blocks still pointing at the deleted `basic_html` both
render (the latter as plain text through the fallback format). The block
form opens with "Simple" selected and no disabled editors. axe-core
(WCAG 2.1 A/AA tags) found no violations in the block output or the block
form. No change to any criterion result.
