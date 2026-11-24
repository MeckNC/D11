# WCAG 2.1 AA report: Job Listings 1.0.6

Current version: 1.0.6. The first test below was on 1.0.0; later sections
are retests.

Tested Oct. 23, 2026 (1.0.0) on Drupal 10.6.20 and 11.4.11 (Olivero front end, Claro
admin) with Playwright, Chromium and axe-core. Typed-in EXAMPLE jobs, plus a
TEST-only local mock feed (RSS and JSON) for the feed, empty, error and
not-configured states.

| Check | Result |
|---|---|
| axe on the Layout Builder form (D10, D11) | 0 violations. Contrast "incomplete" on 2 items in the off-canvas tray, checked by hand |
| axe on the settings form | D11: 0. D10: 2 from core's admin toolbar (landmark-unique, region), not from this module |
| axe on the front end: full, feed, department, minimal (1280 and 390), no-match, empty feed, feed error, not configured | 0 violations |
| Form validation | Errors for an empty filter heading, no jobs in "Typed in" mode, link URL without text, `javascript:` URLs, non-https feed URLs and URLs with keys. Invalid fields get `aria-invalid` |
| Filters | `role="search"` GET form with visible labels. The hint is linked by `aria-describedby` |
| No JavaScript | The server hides jobs that do not match. Department, keyword and no-match all work |
| JavaScript | Filters in place, updates the URL, announces "N jobs found" in a polite live region. Focus stays where it was |
| Headings | Title at the chosen level (default H2), filter heading and job titles one level below (capped at H6). Display style only changes classes |
| Title markup | `<hN class="meckco-heading-D meckco-highlight COLOR meckco-heading-text-align--center">`, with each class only when set. The highlight bar is decorative (`::before`, no text) |
| Job cards | Each is a list item (`li`, `aria-labelledby` its title) with a heading, a definition list (Department, Salary, Closes) and a link "View job: <title>" |
| Reflow: 320 px, 640 px (200% zoom), and 390 px with WCAG text spacing | No overflow. Form becomes 1 column; card button goes full width |
| Contrast | Text 6.20:1 or more (hint and facts #5d594d 7.00:1). Title #211746 15.15:1 on faded purple. Links 8.85:1. Button 16.46:1 (purple, 1.0.0 to 1.0.5; see the 1.0.6 retest for the red buttons) |
| Non-text contrast | Field borders #5c5f66 (6.40:1). Card accent bars are decorative |
| Color alone | Job type is written in a labeled pill. Closed jobs say "Closed:" |
| Focus | 3 px solid #1a4480 on the select, field, button and links. Tab order follows the visual order |
| Target size | 44 px or more (46–54 px measured) |
| Reduced motion | No animation with `prefers-reduced-motion: reduce` |
| Forced colors | Borders, bars and focus use system colors |
| Layout Builder preview | No nested form, and a preview note |
| Console errors | None |

Success criteria covered: 1.3.1, 1.3.2, 1.4.1, 1.4.3, 1.4.4, 1.4.10, 1.4.11,
1.4.12, 2.1.1, 2.4.3, 2.4.4, 2.4.6, 2.4.7, 2.5.3, 3.2.2, 3.3.1, 3.3.2, 4.1.2
and 4.1.3.

Not tested here: the real county jobs feed (not connected yet), and screen
readers other than through the automated checks (NVDA/JAWS/VoiceOver checks
are recommended before go-live).

## 1.0.1 retest: text format fallback (Oct. 23, 2026)

Retested on Drupal 10 and 11 with `basic_html`, `full_html` and
`restricted_html` deleted and "Simple" as the only HTML format. Blocks saved
with "Simple" and blocks still pointing at the deleted `basic_html` both
render (the latter as plain text through the fallback format). The block
form opens with "Simple" selected and no disabled editors. axe-core
(WCAG 2.1 A/AA tags) found no violations in the block output or the block
form. No change to any criterion result.

## 1.0.4 retest: short description and external-link icon (Oct. 29, 2026)

Rendered on a local Drupal 11.4.11 test site with EXAMPLE jobs (one saved
without a description, as in 1.0.3), then checked in Chrome with hostile
site rules that color `.extlink` and `svg.svg-inline--fa` dark.

| Check | Result |
|---|---|
| Short description markup | Plain text `<p class="job-card__desc">` inside the card, after the facts list. HTML in the text is escaped (feed text is stripped of tags) |
| Short description contrast | #1b1b1b on white, 17.22:1 (1.4.3) |
| Editor field | Labelled textarea, `maxlength` 300, description with a live "N characters left" count that the field is described by; the count is announced at 20, 10 and 0 left (4.1.3). Over-long values are refused with a text error (3.3.1) |
| Keyword filter | Matches words in the description, with and without JavaScript |
| Old saved jobs | Render as before, no description paragraph |
| External-link icon on purple button (added by extlink or the theme, not by this component) | Computed fill and color #ffffff at rest, hover and focus; button #211746, 16.46:1 (1.4.11 met; icon also has the extlink module's text label) |
| Outline/secondary variant | Not a setting in 1.0.4: the module output only `job-btn` (filled purple; replaced in 1.0.6). If a theme adds an outline/secondary class, the icon follows the button text color (tested teal #00768a on white) |
| Forced colors | Icon uses LinkText |

No change to any other criterion result. Not retested here: the Gin/meck
theme on mecknc.gov itself; check node 502 after install.

## 1.0.5 retest: 12px corners and AP Style dates (Oct. 29, 2026; Nov. 1, 2026)

Oct. 29, 2026: rendered on the local Drupal 10.6.20 test site with EXAMPLE
jobs. Measured corners: `.job-card`, `.job__panel`, `.job .job-btn` and
`.job__msg` 12px. Closing dates read "Nov. 6, 2026" and "March 15, 2027"
with ISO `datetime` attributes. axe-core: 0 violations.

Nov. 1, 2026 (for the Job Openings guide), same Drupal 10.6.20 site,
Olivero/Claro, Chromium and axe-core (WCAG 2.0/2.1 A and AA tags):

| Check | Result |
|---|---|
| Front end at 1280, 390 and 320 px | 0 violations, no overflow |
| Keyword filter with JavaScript ("nurse") | "1 job found", URL `?job_q=nurse` |
| No-match state | Message shown, 0 violations |
| Department filter without JavaScript (`?job_dept=Library`) | "1 job found" |
| Feed not configured | Visitors see the "feed unavailable" message |
| Dates | "Nov. 13, 2026", "Nov. 20, 2026", "Dec. 1, 2026"; a job with no date shows "Open until filled"; a job closed Oct. 15, 2026 is hidden |
| Corners | Buttons 12px; button class `job-btn job-card__btn` (1.0.5; replaced in 1.0.6) |
| Settings form | 0 violations |
| Layout Builder form, all groups open | 1 color-contrast result: the small **Add job** button is #f5f5f5 on #777777 (4.11:1, needs 4.5:1). These colors come from Drupal core's off-canvas button style (`core/misc/dialog/off-canvas/css/button.css`), not from this module, and affect editors only. Not fixed in 1.0.5; a module CSS override would be needed |

The 1.0.0 run reported 0 violations on the Layout Builder form. This
retest opened every group and found the core off-canvas button contrast
above, which applies to all versions of the module.

## 1.0.6 retest: USWDS button classes (Nov. 1, 2026)

Local Drupal 10.6.20 and 11.4.11 test sites (Olivero/Claro), Chromium and
axe-core (WCAG 2.0/2.1 A and AA tags), EXAMPLE jobs. Each site was tested
with the meck theme CSS added and without it (module fallback CSS only).
One extra run on Drupal 10 removed the fallback CSS and used the meck theme
CSS alone.

| Check | Result |
|---|---|
| Classes | **Show jobs** `usa-button usa-button--secondary`; **View job** `usa-button usa-button--outline job-card__btn`; no `job-btn` left in the page |
| axe, block and whole page, 1280 and 390 px | 0 violations on both sites, with and without meck CSS, and with meck CSS alone |
| Layout Builder preview | 0 violations; same classes and colors |
| Contrast at rest (1.4.3) | Show jobs white on #d93838, 4.59:1; View job #d93838 on white, 4.59:1 |
| Contrast on hover | Show jobs #d93838 on white, 4.59:1; View job white on #d93838, 4.59:1 |
| Button edge (1.4.11) | 2px inset #d93838 border on white, 4.59:1 |
| Focus (2.4.7) | 3px solid #1a4480 outline on both buttons, reached by Tab |
| Corners and size | 12px; 44px tall with the module CSS (48px with meck padding) |
| Reflow at 390 px | No overflow; both buttons go full width |
| Forced colors | Buttons keep a CanvasText border; icon uses LinkText |

Not tested here: the real meck theme on mecknc.gov (only its compiled CSS
was injected), so the theme check that skips the fallback library was not
run live; check node 502 after install.

