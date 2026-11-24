# Step-by-Step Guide

A Layout Builder block for Drupal ^10.3 || ^11 that walks visitors through a
county process (a permit, a records request, a benefit application) as
numbered steps. Each step can have a checklist ("What you'll need"), time,
place, fee and a button. There is an "at a glance" summary with total time,
cost and who it's for.

What it provides:

- **Block** "Step-by-step guide" (category Mecklenburg Components, plugin id
  `step_by_step_guide`) for Layout Builder and the block layout.
- **Single Directory Component** `step_by_step_guide:step-guide` (Twig, CSS
  and a small vanilla JavaScript file, no jQuery).
- **Form element** `step_by_step_guide_builder` (the editor form).

There are no entity types, media types or fields. Everything is stored in the
block configuration (schema `block.settings.step_by_step_guide`).

## Requirements

- Drupal core ^10.3 || ^11, with core module filter.
- Works best with the meck theme. Other themes get `css/heading.css` and
  `css/button-fallback.css` so headings and buttons still look right.

## Install

1. Copy `step_by_step_guide` to `web/modules/custom/`.
2. `drush en step_by_step_guide -y && drush cr`.

## Editor steps

1. In Layout Builder, choose **Add block > Step-by-step guide**. The core
   Title field is labelled **Admin label (editors only)**.
2. **Title and intro**: the title settings below and an optional intro.
3. **At a glance** (optional): Total time, Cost and Who it's for. Empty
   items are left out; if all three are empty the box is not shown.
4. **Steps** (1 to 15, at least 1 required). Each step has:
   - **Step title** (required) and **What to do** (plain text; a blank
     line starts a new paragraph).
   - **What you'll need**: one item per line. Bullets pasted from Word
     (•, -, *, 1.) are removed.
   - **Time**, a location (none, a physical address, or an online link) and **Fee** (each optional). An old plain-text location from 1.0.x is shown only when it still has a value, and can be removed when you save.
   - A button: text, link and style (Primary or Secondary). The button color is set once for the block, in Display.
5. **Display**:
   - **Layout**: Vertical stepper (all steps open) or Expandable steps
     (each step opens and closes, with an "Expand all steps" button).
   - **Step number color**: purple (default), teal, poppy red (adjusted),
     logo blue, blue, gold, green, cool gray, black or adjusted cool gray.
   - **Button color**: once for every step button, with the same county colors
     or "Theme color (no override)".
   - **Show "Mark step done" checkboxes and a progress count** (off by
     default), and **Remember checked steps in the visitor's browser**
     (localStorage on the visitor's device only; nothing is sent to the
     site).
   - **Background**: None, White, Faded purple or Overlay gray.
6. The preview shows editor notes that visitors never see: a guide with only
   one step, a guide with more than 9 steps, and vague button text such as
   "Click here".

Link URLs must start with `/`, `#`, `https://`, `http://`, `mailto:` or
`tel:`. A button needs both text and a link.

## Buttons

- **Primary** is the theme's `usa-button usa-button--secondary` (red in
  meck); **Secondary** is `usa-button usa-button--outline`.
- **Color** offers the county colors except plain poppy red (#ef3e3d, which
  does not reach 4.5:1 with white text). Leave it on "Theme color (no override)" to use
  the theme button. A chosen color is applied with inline CSS variables, and
  the text color is picked to reach 4.5:1.
- On a theme that is not meck, the `button_fallback` library styles
  `usa-button` so buttons do not look like plain links.

## Title settings (HeadingSettingsTrait)

Same settings as Image Text, job_listings and plain_language.

| Setting | Values | Default |
|---|---|---|
| Title | Text (optional) | the block Title |
| Heading level | H1 to H6 | H2 |
| Display heading style | Same as the level, or H1 to H6 | same as level |
| Highlight | None, or the highlight colors | None |
| Text align center | checkbox | off |

An empty Title uses the **Admin label (editors only)**. Tick **No heading** to show none. Step titles are one level below
the title, and "What you'll need" one level below that (capped at H6).

## Accessibility

See `WCAG-2.1-AA-report.md`. In short:

- The steps are an ordered list (`<ol>`), so screen readers announce
  "list, 5 items". Each step heading starts with hidden "Step N:" text.
- Expandable steps use real `<button>`s inside the step headings with
  `aria-expanded` and `aria-controls`. "Expand all steps" toggles to
  "Collapse all steps". A link to `#step-id` opens that step.
- Without JavaScript every step is shown open, and the checkboxes and
  Expand all button stay hidden.
- Done checkboxes have names like "Mark step 2 done: Gather your
  documents". The count ("2 of 5 steps done") is a polite live region, and
  the step heading gets hidden "(done)" text.
- Text contrast is 4.5:1 or more; focus is a 3 px outline.

## Known issues

- Remembered steps are keyed to the title and step titles. Renaming a step
  clears what visitors had checked, by design.
- Drupal 11 core saves Layout Builder's unticked "Display title" as the
  integer 0. Strict config validation reports this for every block placed in
  the UI. It is a core issue and harmless.

## Intro paragraph size (1.2.3)

<!-- intro-typography 1.2.3 -->
The intro paragraph (`.sbs__intro`) uses the MeckNC Typography body tokens,
`font-size: var(--meck-type-body-size, 1.125rem)` and
`line-height: var(--meck-type-body-line-height, 1.5rem)`, so it matches body text
(18px / 24px with the meck_typography 1.0.9 defaults) and follows a
Paragraph size change. Without meck_typography it is 18px / 24px. (1.2.2 used
`--meck-type-paragraph-size` with a 17px fallback.) CSS only; install by
replacing the module folder, then `drush cr`.

## Theme-independent colors and type (1.2.1)

<!-- theme-independent 1.2.1 -->
Darker muted text on tinted backgrounds.

- Tints follow-up (Mike, 1:53 PM ET): muted/secondary text on the 7 mid-tone
  tint backgrounds uses #3d4551 via --meck-block-muted (reset on the root,
  with a literal #565c65 fallback) so it reaches 4.5:1.
- Requires `meck_component_base (>=1.5.1)`. Install: replace the module
  folder, then `drush updb -y` and `drush cr`. No update hook, no config
  change; saved blocks render as before.

## Theme-independent colors and type (1.2.0)

<!-- theme-independent 1.2.0 -->
The component styles itself from MeckNC Colors and MeckNC Typography tokens
with literal fallbacks, so it looks the same on the meck theme, Olivero or
any other theme, and with meck_colors or meck_typography turned off.

- Step number color: a palette ref from any visible group is drawn with its
  own hex (white or dark text chosen for contrast) instead of failing.
- Background picker offers every visible palette group; a palette pick
  renders as sbs--bg-palette with an inline --meck-block-bg (merged into the
  existing root style attribute).
- Heading highlight refs from any visible group print one inline
  --meck-block-highlight on the root (shared .meckco-highlight--block rule
  in meck_component_base).
- The root .sbs resets the block roles; the default purple/teal follow a
  .meck-colors--{group} section.

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
