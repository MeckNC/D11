# WCAG 2.1 AA report — meck_not_found_feedback 1.0.3

Tested on 2026-10-24 (1.0.0) and re-tested on 2026-10-25 (1.0.1–1.0.3) on local Drupal 10.6.20 and 11.4.11 (Olivero front end with the MECK theme CSS, Claro admin) at 1280 px, with axe-core in Playwright/Chromium (tags `wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa`, whole page).

## Results — 0 violations on both sites

| Screen | d10 | d11 |
|---|---|---|
| 404 page with block (comment box open) | 0 | 0 |
| Thank-you state | 0 | 0 |
| Settings | 0 | 0 |
| Broken links report | 0 | 0 |
| Report with Create redirect | 0 | 0 |
| Detail page | 0 | 0 |
| Detail page with Create redirect form | 0 | 0 |
| Block configuration form | 0 | 0 |
| 1.0.1 real 404 (card layout) | 0 | 0 |
| 1.0.1 404 node opened directly — preview, visitor | 0 | 0 |
| 1.0.1 404 node opened directly — preview, admin note | 0 | 0 |

The comment flow was tested by keyboard only (Tab to the textarea, type, Enter on Send).

## How the criteria are met

- **1.1.1:** icons are `aria-hidden`; links and buttons have text. “Create redirect” in the table has visually hidden “for /path” so each link is unique.
- **1.3.1:** real headings (block heading level configurable, default H2 under the page H1); labels for every field; tables have `caption` and `th scope`; dates in `<time>`; referrer types are text badges.
- **1.3.5:** no personal-data fields are collected (the comment box is free text).
- **1.4.1:** referrer type and status are shown as text, never color only.
- **1.4.3 / 1.4.11:** text ≥ 4.5:1, focus rings and borders ≥ 3:1; county colors only, poppy red `#ef3e3d` not offered for highlights. Buttons use the theme’s `usa-button` styles or the fallback with the same colors.
- **1.4.10 / 1.4.12:** popular links grid collapses to one column on narrow screens; wide admin tables scroll inside a focusable, labelled region.
- **2.1.1 / 2.4.7:** all controls work by keyboard with visible focus; popular links reorder with “Show row weights”.
- **2.4.3:** after sending a comment, focus moves to the thank-you heading (`tabindex=-1`).
- **2.4.4:** links describe their target (“Edit page” plus the page name in visually hidden text, the broken URL itself linking to its detail page, “Back to all broken links”).
- **3.3.1 / 3.3.2:** visible labels, “(optional)” on the comment, live “N characters left” counter and the personal-information warning tied with `aria-describedby`; server errors (too long, too many) are shown as text in a status region; settings validation errors use core form errors.
- **4.1.2:** native controls only.
- **4.1.3:** the thank-you and errors are announced through a polite `role=status` region.
- **1.0.1 card:** body text on the white card is #333 (12.6:1); the card edge is decorative (the content is readable without it). Preview note: #1b1b1b on #e7f6f8 (15.5:1), eye icon #00596a (7.2:1, `aria-hidden`), teal bar #00768a (4.8:1); the note is plain text, not color only, and is hidden in print. Forced-colors mode draws a border around the card and the note.
- **1.0.1 preview honesty (4.1.3 / 3.3):** in preview the status region announces “Thank you. This is a preview, so nothing was sent or saved.” and the thank-you text says the same, so nobody is told their note was received when it wasn’t. Focus still moves to the thank-you heading.
- **Other:** forced-colors (Windows High Contrast) support; all inputs are plain text (no rich-text editor).

## Privacy note (not a WCAG criterion)

The page the visitor came from is never shown to the visitor; only the broken address (optional) is shown.

- **1.0.2:** no markup or style change. The comment box is now shown on page load on every real 404 (no late appearance or layout shift after the hit call); keyboard, labels, counter, status announcement and focus handling are unchanged and re-tested on both sites.
- **1.0.3 reflow (1.4.10) and resize (1.4.4):** at 320, 375, 390 and 430 px, with the mecknc.gov theme CSS and with extra USWDS-like field rules, the search field (full 2 px #565c65 border, 3:1+ on white), Search button, comment box and popular links stay inside the card, with no horizontal scrolling. Field text is at least 16 px, so iOS Safari does not zoom on focus. Focus outline is unchanged (3 px #00768a).
