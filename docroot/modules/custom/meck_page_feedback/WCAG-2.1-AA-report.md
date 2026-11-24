# WCAG 2.1 AA report — meck_page_feedback 1.1.3

First tested Oct. 24, 2026 (version 1.0.0), on local Drupal 10.6.20 and 11.4.11 (Olivero front end, Claro admin), at 1280 px and 390 px wide, using axe-core with Playwright and Chromium.

## Results

The tags `wcag2a`, `wcag2aa`, `wcag21a` and `wcag21aa` were checked on the whole page for every screen: widget (start, after No, thanks, return visit), node page with tab badge, tab with data, tab empty, tab “widget isn’t on this page”, report, filtered report, settings. **0 violations** on both sites and both widths. No horizontal scrolling at 390 px.

`best-practice` rules were also checked on the module’s own markup. The only finding is `heading-order` on Claro core’s pager: Claro hard-codes a visually hidden `<h4>Pagination</h4>`, which follows our `<h2>`. That rule is not a WCAG criterion, and the markup is not the module’s.

## How the criteria are met

- **1.1.1:** icons are `aria-hidden`; the tab badge has text (“72% helpful”).
- **1.3.1:**
  - Real headings; the heading level can be set.
  - `fieldset`/`legend` for the reasons; labels for every field.
  - Tables have `caption`, `th scope` and row headers.
  - Dates are in `<time>`.
  - The empty state uses `dl`.
- **1.4.1:** the low % uses a red bar **and** the text “Needs review”. The % number is always shown.
- **1.4.3 and 1.4.11:**
  - Text is at least 4.5:1.
  - Buttons use the site’s usa-button styles, or the fallback styles with the same colors.
  - Poppy red `#ef3e3d` is not offered.
  - Focus rings and borders are at least 3:1.
- **1.4.10 and 1.4.12:** reflows at 320 px, and wide tables scroll inside a focusable region.
- **2.1.1 and 2.4.7:** everything works by keyboard with visible focus. After each step, focus moves to that step’s heading (`tabindex=-1`).
- **2.4.6 and 3.3.2:**
  - Clear labels, “(optional)” on the optional fields, and a live “N characters left” counter.
  - The personal-information warning is linked with `aria-describedby`.
- **3.3.1 and 4.1.3:** errors and confirmations are announced through a `role=status` region. The report count is also `role=status`.
- **Other:** forced-colors (Windows High Contrast) support, and the widget is hidden when printing.

## Plain language

The widget text follows the approved mockup (about 5th-grade reading level).

## 1.0.1 re-test (Oct. 24, 2026, local Drupal 10 and 11 test sites, 1280 px)
- Step 1 shows only the question and Yes / No. axe (wcag2a/aa, wcag21a/aa) on the widget: **0 violations**.
- After Yes: focus moves to the new heading “Anything we could improve? (optional)” (2.4.3). The polite status region says “Thanks, your answer was saved.” (4.1.3). The comment box keeps its visible label and `aria-describedby` for the personal-information warning (with “Need help or an answer? Contact us”) and the character counter (1.3.1, 3.3.2). There are no reason checkboxes; they are hidden and disabled. Send feedback and Skip both lead to the thank-you heading, which gets focus. Tested with the keyboard (Enter on Yes). axe: **0 violations**.
- After No: unchanged (reasons fieldset with legend, comment, warning). axe: **0 violations**.

## 1.0.2 text size re-check (Oct. 26, 2026, local Drupal 10.6 and 11.4, Chrome)
Computed sizes (theme body 17px, theme h2 32px):
- **Small:** body, labels, legend, note, counter, buttons and thank-you are 14px; the question is 17.5px. The smallest text is 14px. Yes/No buttons are about 91 × 39 px, above the 24 × 24 px target size (WCAG 2.2, 2.5.8).
- **Medium:** text is 16px (counter 15px) and the question is 20px. Buttons are about 112 × 44 px.
- **Large:** unchanged from 1.0.1.

Colors, borders and focus outlines (3px #00768a) are unchanged, so 1.4.3 and 1.4.11 results carry over. All sizes use em/rem, so 200% text zoom (1.4.4) and 320px reflow (1.4.10) still work. Text spacing (1.4.12) is not clipped because there are no fixed heights on text.

## 1.1.0 report upgrades (Oct. 28, 2026, Drupal 10 and 11, Claro, Playwright + axe-core)
- Sort links in `<th scope=col>`; the active column has `aria-sort`, and the caption names the current sort. Each link has visually hidden text saying what it does ("sort least helpful first").
- The drill-down link text is the page title plus visually hidden ", view responses". The page context banner links back to all pages.
- Latest comment uses `<time datetime>`; an empty cell is shown as "—" and announced as "No comments".
- axe: the only findings were from Drupal core and not this module: `heading-order` on the core pager heading, and the toolbar's `landmark-unique` and `region` on d10 (best-practice).
- Anonymous users get 403 on the report and on both CSV routes.

## 1.1.2 centered buttons re-test (Nov. 1, 2026, local Drupal 10.6.20 and 11.4.11, Olivero, and Olivero with the meck theme CSS, Playwright + axe-core, Chromium)
- Checked every widget state at 1280 px and 390 px: the question, the follow-up after Yes, the follow-up after No and the thank-you. axe (wcag2a, wcag2aa, wcag21a, wcag21aa) on the whole page: **0 violations** in all 32 checks.
- The button rows are centered: the space left and right of the buttons is equal in every state (1280 px). At 390 px the buttons share the full width, as before. The thank-you is centered with its check mark above the text.
- **1.4.10:** no sideways scrolling at 320 px in any state.
- **2.4.7:** focus outlines are unchanged (with the meck theme CSS, a 4px solid outline on the Yes button when reached by keyboard). Focus still moves to each step's heading (2.4.3).
- **1.3.2:** centering changes only the look. The reading and tab order (question, Yes, No; form fields, Send feedback, Skip) is unchanged.
- **Plain language and reading:** the long follow-up text (note, reasons, comment box) stays left-aligned, which is easier to read than centered text.
- Buttons keep `usa-button usa-button--secondary` / `--outline` and are about 38 px tall at Small text size, above the 24 × 24 px target size.

## 1.1.3 12px corners re-test (Nov. 1, 2026, local Drupal 10.6.20 and 11.4.11, Olivero, and Olivero with the meck theme CSS, Playwright + axe-core, Chromium)
- Checked every widget state at 1280 px and 390 px: the question, the follow-up after Yes, the follow-up after No and the thank-you. axe (wcag2a, wcag2aa, wcag21a, wcag21aa) on the whole page: **0 violations** in all 32 checks.
- Computed corners: every corner of every widget button is **12px** (Yes, No, Send feedback, Skip), and so is a button with custom colors. The widget panel is 12px. The personal-information note is 0 12px 12px 0 (its left edge stays square against the 6px bar). The comment box stays 4px. A `usa-button` outside the widget is not changed.
- **1.4.11:** borders and button colors are unchanged, so contrast is unchanged. Rounder corners do not hide any part of the 2px outline on the No and Skip buttons.
- **2.4.7:** focus outlines are unchanged (with the meck theme CSS, a 4px solid outline that follows the 12px corner; with plain Olivero, the browser outline).
- **1.4.10:** no sideways scrolling at 320 px in any state. Layout and centering are the same as 1.1.2 (equal space left and right of the buttons).
- Buttons are 38–39 px tall, above the 24 × 24 px target size.

