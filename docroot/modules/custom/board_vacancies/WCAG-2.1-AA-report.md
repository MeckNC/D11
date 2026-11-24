# WCAG 2.1 AA report: Board and Commission Vacancies 1.0.0

Tested 23 Oct 2026 on Drupal 10.6 and 11.4 (Olivero front end, Claro admin)
with Playwright, Chromium and axe-core. All content is EXAMPLE data.

| Check | Result |
|---|---|
| axe on the editor form (D10, D11) | 0 violations. Contrast "incomplete" on 3 items, checked by hand |
| axe on the front end: full, past (closed), minimal, empty, at 1280 and 390 | 0 violations |
| Headings | `section` labelled by the H2 title; H3 per board (one level below the chosen heading level, capped at H6; same level when there is no title) |
| Title settings | Level H1-H6, display style, highlight and centering render as the meck subheading classes; verified e.g. `<h2 class="brd__title meckco-heading-4 meckco-highlight secondary-color-gold meckco-heading-text-align--center">` |
| Structure | Each board is an `article`; facts are a `dl`; deadline written as a date in words |
| Link purpose (2.4.4) | Apply and Learn more links add hidden text naming the board, e.g. "Apply to Example Parks Advisory Council" |
| Closed boards | "Applications closed" in text (not color alone), no Apply link |
| Form errors (3.3.1) | Invalid link scheme, missing link text, bad email, empty required text: listed and fields get `aria-invalid="true"` |
| Reflow: 320 px, 640 px (200% zoom), 390 px with WCAG text spacing | No overflow. 1 column below 860 px, 2 at 860-1280, 3 at 1440 |
| Contrast | Body 17.22:1, title 15.15:1, muted text 6.74:1 (6.20:1 on faded purple), seats pill 16.46:1, deadline badge 7.08:1, button 16.46:1, links 9.62:1 (8.85:1 on faded purple) |
| Focus | 3 px solid #1a4480 on the button and links |
| Target size | Apply buttons 48 px tall |
| No JavaScript | Module ships no JavaScript; all cards render |
| Reduced motion / forced colors | No animation; borders and focus use system colors in forced colors |
| Console errors | None |

Success criteria covered: 1.3.1, 1.3.2, 1.4.1, 1.4.3, 1.4.4, 1.4.10,
1.4.11, 1.4.12, 2.1.1, 2.4.4, 2.4.6, 2.4.7, 3.3.1, 3.3.2 and 4.1.2.

Not tested here: real county data, and screen readers beyond the automated
checks (NVDA/JAWS/VoiceOver checks recommended before go-live).

## 1.0.1 retest: text format fallback (23 Oct 2026)

Retested on Drupal 10 and 11 with `basic_html`, `full_html` and
`restricted_html` deleted and "Simple" as the only HTML format. Blocks saved
with "Simple" and blocks still pointing at the deleted `basic_html` both
render (the latter as plain text through the fallback format). The block
form opens with "Simple" selected and no disabled editors. axe-core
(WCAG 2.1 A/AA tags) found no violations in the block output or the block
form. No change to any criterion result.
