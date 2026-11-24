# Interactive Timeline: WCAG 2.1 AA report

Current version: 1.0.10. Later sections are retests.

## 1.0.7 recheck: Read more footer row (Nov. 1, 2026)

Drupal 10.6.20, Olivero, Playwright with axe-core (wcag2a, wcag2aa, wcag21a,
wcag21aa). Rich-summary and converted plain-text test pages.

| SC | Result | Evidence |
|---|---|---|
| axe | Pass | 0 violations, collapsed and expanded, 1280 and 320 px, motion on and reduced |
| 1.3.1, 4.1.2 | Pass | Real `button`, `aria-expanded` false/true/false, `aria-controls` to the extra text; name "Read more about [title]" / "Show less about [title]" |
| 1.4.1 | Pass | State shown by label text and chevron direction, not color |
| 1.4.3 | Pass | #211746 on white 16.5:1; on the hover tint #f5f5fa 15.1:1 |
| 1.4.10 | Pass | Full-width row at 320 px, no overflow |
| 2.1.1 | Pass | Enter opens, Space closes; Tab reaches the row right after the summary link |
| 2.4.3 | Pass | Extra text opens above the row (in DOM order before it), so the toggle stays at the card bottom |
| 2.4.7, 1.4.11 | Pass | 3px #1a4480 outline drawn inside the row so the card does not clip it |
| 2.5.5 (AAA, info only) | n/a | 44 px tall, full card width |
| 2.3.3 / motion | Pass | Chevron flip and open animation off with reduced motion |


## 1.0.6 recheck (Nov. 1, 2026)

Tested on Drupal 10.6.20 (Olivero, Claro and Layout Builder) with Playwright
and axe-core (wcag2a, wcag2aa, wcag21a, wcag21aa).

- 1.0.5 had **no WCAG 2.1 AA failures**. 1.0.6 changes are county standards
  (USWDS button classes, 12px corners) and the formatted Summary.
- Rich summaries (bold, link, bulleted list, two paragraphs) and converted
  plain-text summaries: **0 axe violations** in vertical (1280 and 320 px,
  with and without reduced motion) and horizontal (1280 and 320 px, before
  and after navigating) layouts.
- Valid structure: the summary is a `div`, so there is no `p` inside a `p`
  and no block content inside a button. Headings stay H2 then H3.
- Keyboard, focus, reflow at 320 px, text spacing and reduced motion
  rechecked: same results as below.
- Note: axe run while cards are still fading in can report low contrast on
  half-faded text. Once the reveal finishes (under 1 second) text meets
  contrast; with reduced motion there is no fade.
- Note: in the Layout Builder side panel, Drupal core's grey buttons
  (#f5f5f5 on #777, about 4.1:1, for example "Add media" and the
  move/remove buttons) are flagged by axe. That is core off-canvas styling,
  not this module, and it is in the editing UI only.

## 1.0.5 report (Oct. 23, 2026)

Tested Oct. 23, 2026 on Drupal 10.6.20 and 11.4.11 (Olivero front end, Claro
plus Layout Builder for editing).

- Tools: headless Chromium (Playwright) with axe-core (wcag2a, wcag2aa,
  wcag21a, wcag21aa and best practice), plus manual contrast measurements.
- Test content is EXAMPLE park history, with DAM and core images.

## Summary

- **axe**: 0 violations in all of these:
  - vertical layout at 1280 and 390 px
  - horizontal layout at 1280 (before and after navigating) and 390 px
  - the Layout Builder block form
- **Contrast**: axe left some checks "incomplete" because of the cards'
  pseudo-element arrows. Measured manually instead; all pass (below).
- **Reflow and text spacing**: no horizontal scroll and no clipping at
  320 px, or at 390 px with WCAG text spacing applied.
- **No JavaScript**: all 7 titles, all 7 "more" texts and all 3 links are
  visible in both layouts. No dead buttons are shown.
- **Reduced motion**:
  - No reveal and no transitions.
  - The line is full and every entry is visible.
  - Horizontal slides change with no animation.

## Success criteria

| SC | Result | Evidence |
|---|---|---|
| 1.1.1 Non-text content | Pass | Image alt text comes from the media item (DAM alt text). Arrows, dots and lines are `aria-hidden` |
| 1.3.1 Info and relationships | Pass | `section` labelled by the heading (h2–h4). Entries are an `ol` with an entry title one level down; dates use `<time datetime>` |
| 1.3.2 Meaningful sequence | Pass | DOM order is chronological. The alternating layout is CSS only |
| 1.4.1 Use of color | Pass | Past and current states are shown by fill, ring and underline, plus `aria-current` |
| 1.4.3 Contrast | Pass | Text #1b1b1b 17.2:1 / 15.9:1; heading and date #211746 15.2:1; links #1a4480 9.6:1; muted #5d594d 6.4:1 on #f5f5fa |
| 1.4.10 Reflow | Pass | 320 px: one column, no horizontal scroll |
| 1.4.11 Non-text contrast | Pass | Focus ring 3 px #1a4480; button borders #211746 / #565c65 |
| 1.4.12 Text spacing | Pass | No overflow at 390 px |
| 1.4.13 Content on hover or focus | N/A | No hover-only content |
| 2.1.1 Keyboard | Pass | Read more buttons, date buttons (arrows, Home, End), Previous/Next, and the slide strip are focusable when it scrolls |
| 2.1.2 No keyboard trap | Pass | Roving tabindex: one tab stop for the dates |
| 2.2.2 Pause, stop, hide | Pass | No auto-advance. Animations are short and one-time |
| 2.3.1 Three flashes | Pass | The pulse runs once per dot, and not at all with reduced motion |
| 2.4.3 Focus order | Pass | Focus stays on the date button you pressed; hidden slides are `inert` |
| 2.4.6 Headings and labels | Pass | Buttons are named "Read more about TITLE", "Previous entry", "Next entry"; the nav is "HEADING: dates" |
| 2.4.7 Focus visible | Pass | 3 px #1a4480 outline on every control |
| 2.5.3 Label in name | Pass | Visible text starts each accessible name |
| 3.3.1 / 3.3.3 Errors (builder) | Pass | Errors are named per entry ("Entry 1: Link URL must start with..."), with `aria-invalid` and inline messages |
| 4.1.2 Name, role, value | Pass | `aria-expanded`, `aria-controls`, `aria-current`, `aria-disabled` |
| 4.1.3 Status messages | Pass | The live region announces the selected entry. The builder announces "Entry 2 added." and "Entry 3 moved to position 2." |

## Layout Builder form

- Add, Move and Remove are announced, and focus moves to the changed
  entry's first field.
- Values survive reordering.
- An empty block fails with "Add at least 2 timeline entries."
- `javascript:` URLs are rejected.
- axe reports 0 violations in the off-canvas form.

## 1.0.2 retest: title settings (Oct. 23, 2026)

Added the shared HeadingSettingsTrait (Title, Heading level H1 to H6 default
H2, Display heading style, Highlight, Text align center). The heading level
sets the real `<hN>`; the display style and highlight only change the look
(1.3.1, 2.4.6). Inner headings stay one level below the title, so the outline
has no skipped levels. Retested on D10 and D11: the form fields have labels
and descriptions, an editor-built block with level H2, display H4, gold
highlight and centred text rendered
`<h2 class="… meckco-heading-4 meckco-highlight secondary-color-gold meckco-heading-text-align--center">`,
and axe found 0 violations in the module on every page tested.

## 1.0.3 retest: text format fallback (Oct. 23, 2026)

Retested on Drupal 10 and 11 with `basic_html`, `full_html` and
`restricted_html` deleted and "Simple" as the only HTML format. Blocks saved
with "Simple" and blocks still pointing at the deleted `basic_html` both
render (the latter as plain text through the fallback format). The block
form opens with "Simple" selected and no disabled editors. axe-core
(WCAG 2.1 A/AA tags) found no violations in the block output or the block
form. No change to any criterion result.

## 1.0.8 – entry image picker (Nov. 1, 2026)

Tested in Drupal 10.6 (Layout Builder, Olivero, off-canvas form) with Entity
Browser and Acquia DAM (mocked Widen) enabled.

- Picker: fieldset with legend "Image (optional)", live status
  (`aria-live="polite"`) "1 image selected." / "No images selected yet.",
  thumbnail with empty alt (the name is printed next to it), Remove named
  "Remove <image name>". No `required`/`aria-required` on the fieldset.
  axe (WCAG 2.1 A/AA) in the off-canvas form: no new violations; the only
  hits are the known core off-canvas button colours on the builder's
  move/remove buttons (white on #777, 4.48:1 at 13px), unchanged from 1.0.7.
- After **Remove**, focus falls back to the page (the removed button is
  gone). Same behaviour as the shared picker in the other components; to be
  fixed in all copies together.
- Front end (DAM image picked), 1280 and 320 px: axe 0 violations; image alt
  comes from the DAM alt text.

## 1.0.9 retest: DAM picker images only (Nov. 1, 2026)

Retested on local Drupal 10.6 and 11.4 (Claro pop-up, meck theme CSS
added), Chromium with axe-core 4.x (WCAG 2.0/2.1 A and AA tags), at 1280
and 390 px: the "Add media" pop-up on its first page, every AJAX pager page
and the last page, the pop-up after a refused PDF pick, and the block form
after a real image pick. Result: 0 violations. Fixed on the way: tab bar
`ul role="navigation"` (aria-allowed-role, listitem), pager `h4` after the
status `h2` (heading-order), unlabeled checkboxes after AJAX paging (label).
The error is announced as a status message and names the item and its type
(3.3.1). Only images were listed (36 of 36 on Drupal 10, 37 of 37 on
Drupal 11); a forged PDF pick was refused and nothing was added. No overflow
at 390 px. The live run used the Image with Long Description block; the
pop-up, `DamBrowserPicker` and `dam-browser.js` are the same in this module,
and unit checks (`drush scr`) confirmed this module's hook and that a
narrower media type list passed by a block is honored.

## 1.0.10 retest: remote DAM view (Nov. 1, 2026)

Retested on local Drupal 10.6 and 11.4 with a remote DAM view like the
site's (`acquia_dam_assets`, Entity Browser display, select and rendered
entity fields, 12 per page) and a mocked Acquia DAM API (seven images, two
PDFs, one Office file). Chromium with axe-core 4.x (WCAG 2.0/2.1 A and AA
tags), at 1280 and 390 px: the pop-up list, the list after a search, and the
pop-up after a refused PDF pick. Result: 0 violations. Axe flagged one
aria-prohibited-attr item and one color-contrast item as "needs review"; check
them by hand. The DAM was asked for `ft:(image)` only, and only the seven
images were listed ("Displaying 1 - 7 of 7"). No overflow at 390 px. Not
tested: the real Acquia DAM, the site's own select field plugin and a real
pick from the remote list (the sandbox can't load a DAM asset that isn't
imported yet).
