# WCAG 2.1 AA report: Holiday and Closure Schedule 1.0.0

Tested 23 Oct 2026 on Drupal 10.6.20 and 11.4.11 (Olivero front end, Claro
admin) with Playwright, Chromium and axe-core. The test content is EXAMPLE
data.

| Check | Result |
|---|---|
| axe on the editor form (D10, D11) | 0 violations |
| axe on the front end: full schedule and "hide past" schedule, at 1280 and 390 | 0 violations. axe reported color contrast as "incomplete" on the pills; measured by hand (below) |
| Table semantics | Caption, column headers (`scope="col"`) and row headers (`scope="row"`) |
| Cards (narrow) | The holiday name is a heading at the next level, with services in a `dl`. Only one view is displayed at a time |
| Reflow: 320 px, 640 px (200% zoom), and 390 px with WCAG text spacing | No overflow. Cards are used below 48rem |
| Contrast | Text 6.20:1 or more. Pills: Closed 7.08, Open 8.32, Delayed 8.31, Limited 13.49. Table header 16.46 |
| Color alone | Every status is written in words; the icons are aria-hidden |
| Focus | 3 px solid #1a4480 on the calendar link |
| Validation | A bad URL scheme, a last day before the date, "Changed" with no text and a link with no text are each rejected, with aria-invalid |
| No JavaScript | Module ships no JS; all rows render |
| Console errors | None |

Success criteria covered: 1.3.1, 1.3.2, 1.4.1, 1.4.3, 1.4.4, 1.4.10,
1.4.11, 1.4.12, 2.4.4, 2.4.6, 2.4.7, 3.3.1, 3.3.2 and 4.1.2.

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
