# WCAG 2.1 AA report: Plain Language Summary 1.0.0

Tested 23 Oct 2026 on Drupal 10.6.20 and 11.4.11 (Olivero front end, Claro
admin) with Playwright, Chromium and axe-core. The test content is EXAMPLE
data.

| Check | Result |
|---|---|
| axe on the editor form (D10, D11) | 0 violations |
| axe on the front end (titled and open; untitled and collapsed, both closed and opened; 1280 and 390) | 0 violations |
| Reflow at 320 px, and at 390 px with WCAG text spacing | No overflow |
| Heading outline | Title h2 > "In plain words" h3 and full text h3 > sections h4. With no title: h2 > h3 |
| Full text link | Moves focus to the full text heading |
| Expandable section | Native details; Enter opens it; 44 px tall; works with no JS |
| Contrast | 6.20:1 or more |
| Focus | 3 px solid #1a4480 |
| Validation | A bad URL scheme and a link with no text are rejected, with aria-invalid |
| Editor reading grade | The example summary reads at about grade 3.1. Dense legal text gets a "grade 16+" prompt |
| Console errors | None |

Success criteria covered: 1.3.1, 1.3.2, 1.4.3, 1.4.10, 1.4.11, 1.4.12,
2.1.1, 2.4.3, 2.4.4, 2.4.6, 2.4.7, 3.3.1, 3.3.2 and 4.1.2. The summary
also supports 3.1.5 Reading level (AAA).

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
