# WCAG 2.1 AA report: Step-by-Step Guide 1.0.0

Tested 23 Oct 2026 on Drupal 10.6.20 and 11.4.11 (Olivero front end, Claro
admin, and Olivero with the meck theme CSS injected) with Playwright,
Chromium and axe-core (WCAG 2.0/2.1 A and AA rules). The test content is
EXAMPLE data (a fictional home improvement permit).

| Check | Result |
|---|---|
| axe on the Layout Builder form (D10, D11) | 0 violations |
| axe on the front end: stepper, expandable (closed, one open, all open), styled title, block-title fallback, with progress checked; 1280 and 390; with and without meck CSS | 0 violations |
| Reflow at 320 px, and at 390 px with WCAG text spacing | No overflow, no horizontal scroll |
| Structure | `section` labelled by the title; steps in `<ol>` (5 `li`); title h2 > step h3 > "What you'll need" h4; each step heading starts with hidden "Step N:" |
| Expandable keyboard | Enter and Space open and close; `aria-expanded` and `aria-controls` update; toggles 48 px tall; "Expand all steps" becomes "Collapse all steps" and keeps focus |
| Deep link | `/node/N#step-id` opens that step only |
| No JavaScript | All 5 steps shown open; checkboxes and Expand all hidden; buttons still work |
| Done checkboxes | Names like "Mark step 1 done: Check if your project needs a permit"; count "2 of 5 steps done" in `aria-live="polite"`; heading gets hidden "(done)"; remembered after reload when enabled |
| Contrast | Text 12.6:1 to 17.2:1; step number white on teal 5.31:1; Expand all button gets its own colors on faded purple (theme red was 4.2:1 there and is no longer used) |
| Focus | 3 to 4 px solid outline on toggles, checkboxes and buttons |
| Validation | Empty guide ("Add at least 1 step"), a `javascript:` link and a button with no text are rejected, with `aria-invalid` on the fields |
| Title settings | Level H2, display H4, gold highlight, centre: `<h2 class="sbs__title meckco-heading-4 meckco-highlight secondary-color-gold meckco-heading-text-align--center">`; an empty Title uses the block Title as the H2 |
| Console errors | None from the module (the test sites' missing theme fonts give 404s) |
| PHP | `php -l` clean; phpstan level 5: no errors |

Success criteria covered: 1.3.1, 1.3.2, 1.4.1, 1.4.3, 1.4.4, 1.4.10,
1.4.11, 1.4.12, 2.1.1, 2.1.2, 2.4.3, 2.4.4, 2.4.6, 2.4.7, 3.2.2, 3.3.1,
3.3.2, 4.1.2 and 4.1.3.

## Notes

- Found and fixed during testing: the "Expand all steps" button used the
  theme's red outline, which is 4.2:1 on the faded purple background. It now
  uses the shared ButtonStyles contrast check, like the step buttons.
- The core Claro off-canvas form shows "needs review" color-contrast items
  (core markup over the dimmed page); axe reports no violations.
- Step titles are written by editors. The editor notes flag vague button
  text ("Click here", "Learn more") so link purpose stays clear (2.4.4).
