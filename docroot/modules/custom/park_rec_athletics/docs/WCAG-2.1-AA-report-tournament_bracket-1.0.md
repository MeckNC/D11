# WCAG 2.1 AA report: Tournament Bracket 1.0.0 and Park and Rec Athletics 1.0.0

**Date:** Oct. 27, 2026
**Tested on:** Drupal 10.6.20 and Drupal 11.4.11, both fresh installs. The
front end used Olivero and the admin used Claro, because the county theme was
not on the test sites.
**Tools:** axe-core run through Playwright/Chromium at 1280 px and 390 px wide,
keyboard checks, and a page-overflow (reflow) check.

## Automated results (axe, WCAG 2.0/2.1 A + AA rules)

| Page | 1280 | 390 |
|---|---|---|
| Public bracket: basketball (8 teams), volleyball (byes), soccer | pass | pass |
| Score entry: new score and correction | pass | pass |
| Tournament games page | pass | pass |
| Tournaments list (filters, pager) | pass | pass |
| Change log | pass | pass |
| My tournaments / Today's games | pass | pass |
| Tournament edit (teams, seeds, schedule) | pass | pass |
| Parks & Rec scorekeepers / Scorekeeper access | pass | pass |
| Park and Rec Athletics Settings (`/admin/config/park-rec-athletics`) | pass | pass |
| Vocabulary overview (facilities with child courts), add-term and edit-term forms (core Claro, plus our help text and "In use" note) | pass | pass |
| Public facility term page (directions link, courts list) | pass | – |

Results were the same on D10 and D11. None of the pages above has a
horizontal scrollbar at 390 px.

**Expected finding, not a defect:** on the soccer test page, the block heading
was set to **H3** on purpose, directly under the page H1, to prove the
heading-level setting works. axe reports `heading-order` there. With the H2
default, the other two pages pass. The heading-level field's help text tells
editors not to skip levels.

## How the key criteria are met

- **1.1.1 / 1.3.1, text and structure:** every icon is `aria-hidden`. Winners
  are bold with a check icon (legend on screen), and screen readers also hear
  "winner, advances" or "eliminated". Each score is tied to its team. Rounds
  and games are labelled sections and articles under a real heading outline,
  and the inner headings follow the level chosen for the block.
- **1.4.1, use of color:** status is never shown by color alone. Text, icons
  or strikethrough always go with it.
- **1.4.3 / 1.4.11, contrast:** county colors on white or purple. Poppy
  (#ef3e3d) is only an accent bar and is never behind text. Stock USWDS
  `usa-button--secondary` red (#d83933) with white text measures 4.0:1, which
  fails. The module forces that button to purple (#211746), with logo blue on
  hover and focus.
- **1.4.10, reflow:** at 390 px the public bracket becomes round tabs. Wide
  admin tables scroll inside their own labelled, keyboard-focusable region
  ("… (scrolls sideways)"), so the page itself never scrolls sideways. This is
  allowed for data tables.
- **2.1.1 / 2.4.7, keyboard and focus:** the round tabs follow the ARIA tabs
  pattern (arrow keys, Home, End). The −/+ steppers are real buttons. Focus
  rings are 3 px and clearly visible. Forced-colors mode is supported.
- **Shared lists:** the settings table has a caption, header cells and a
  scroll region with a label. Action links name their list ("Manage Athletics
  sports"). Retired terms show the word "(retired)" instead of relying on
  color. The "In use" note on the term form is a status message (role=status).
  On a facility term page, the directions link says it opens Google Maps in a
  new tab, and the courts list sits under an H2.
- **2.4.4, link purpose:** score buttons name the game and teams ("Enter score
  for Game 5, …"). Maps links say "(opens Google Maps in a new tab)".
- **2.5.5 (AAA, applied anyway), target size:** score buttons and steppers
  are at least 44 px.
- **3.3.1 / 3.3.2, errors and labels:** fields have visible labels, and
  errors name the team ("Enter a whole number for …").
- **4.1.3, status messages:** the correction warning appears in an
  `aria-live="polite"` region *before* saving. After saving, a status message
  says who advances and which later scores were cleared. Nothing interrupts
  the user with a modal.

## Not covered by this report

- Manual screen-reader passes with NVDA, JAWS or VoiceOver were not run. Only
  automated checks and keyboard checks were done.
- The county theme (meck) was not on the test sites. Re-run axe after
  installing on mecknc.gov, especially for heading and button styles the theme
  overrides.
