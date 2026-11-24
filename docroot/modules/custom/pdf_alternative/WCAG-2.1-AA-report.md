# WCAG 2.1 AA report: Accessible PDF Alternative 1.0.0

Tested 23 Oct 2026 on Drupal 10.6.20 and 11.4.11 (Olivero front end, Claro
admin) with Playwright, Chromium and axe-core. The test content is EXAMPLE
data.

| Check | Result |
|---|---|
| axe on the editor form (D10, D11) | 0 violations |
| axe on the front end (full and plain, 1280 and 390, D10 and D11) | 0 violations |
| Reflow at 320 px, and at 390 px with WCAG text spacing | No overflow |
| Heading outline | h2 title, h3 for the TOC, sections and panel, h4 for sub-sections; an h3 title shifts everything one level down |
| TOC targets | Every link points to an existing id. Activating one moves focus to the heading |
| Contrast | 6.20:1 or more (muted text on faded purple is the lowest) |
| Focus | 3 px solid #1a4480 on links, buttons and focused headings |
| Target size | Buttons are 44 px or taller |
| No JavaScript | Fully works; the module loads no script |
| Forced colours | Buttons keep a visible border |
| Validation | Errors are listed and the fields get aria-invalid. A bad URL scheme, a link with no text, and an updated date before the published date are each rejected |
| Console errors | None |

Success criteria covered: 1.3.1, 1.3.2, 1.4.3, 1.4.10, 1.4.11, 1.4.12,
2.1.1, 2.4.1 (TOC and the jump link), 2.4.3, 2.4.4, 2.4.6, 2.4.7, 2.5.5
(beyond AA), 3.3.1, 3.3.2 and 4.1.2.

Not covered: the PDF file itself, which needs its own remediation.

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
