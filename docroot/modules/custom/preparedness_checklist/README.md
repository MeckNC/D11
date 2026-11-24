# Preparedness Checklist

Version 1.0.3 · Drupal ^10.3 || ^11 · WCAG 2.1 AA

An emergency kit checklist for Layout Builder: groups of real checkboxes with headings (a new block starts with an example basic kit of 6 groups and 23 items that the editor can edit), a progress count and bar, and Print checklist and Clear all buttons. Checks can be remembered in the visitor's own browser (localStorage); nothing is sent to the server.

## Requirements

- Drupal 10.3 or newer, or Drupal 11 (`core_version_requirement: ^10.3 || ^11`).
- Core Filter module (`drupal:filter`, on by default). Layout Builder to place the block in a page layout (the block also works in the block layout).
- No media, content types or fields. The block needs no media.
- Buttons use the meck theme's USWDS button classes. On any other theme the `button_fallback` library styles them.

## Install

1. Copy `preparedness_checklist` to `web/modules/custom/` (`docroot/modules/custom/` on Acquia) and enable it: `drush en preparedness_checklist -y && drush cr`.
2. In Layout Builder choose **Add block → Mecklenburg Components → Preparedness checklist**.

## Update

1. Delete the old `preparedness_checklist` folder, then copy in the new one.
2. Run `drush updb -y && drush cr`. Version 1.0.3 has no database updates and no setting changes, so `updb` reports nothing to do. Placed blocks keep their settings.

## Editor form

The form has a short help line, then **Title and intro** (open), **Groups** and **Saving, buttons and display** (closed).

| Setting (form label) | Key | Default | Notes |
|---|---|---|---|
| Title (optional) | `heading` | Empty | Up to 150 characters. Empty: the block **Title** (top of the form) is used as the heading, and an editor-only note says so. |
| Heading level | `heading_level` | H2 | H1–H6. Each group heading uses the next level down (at most H6). With no heading, group headings use the chosen level. |
| Display heading style | `heading_display` | Same as the heading level | Changes only the look. |
| Highlight | `heading_highlight` | None | Teal, Poppy red, Poppy red adjusted, Purple, Black, Adjusted cool gray, White, Cool gray, Gold, Blue, Green, Logo blue. |
| Text align center | `heading_center` | Off | |
| No heading (the page title already says it) | `heading_none` | Off | With an empty Title field, shows no heading at all, not even the block Title. |
| Intro (optional) | `intro` | Empty | Plain text, up to 600 characters; line breaks are kept. |
| Group heading | `groups[].name` | Example kit | Required for each group, up to 100 characters. |
| Checklist items, one per line | `groups[].items` | Example kit | Required for each group. Up to 30 items per group; leading bullets (`-`, `*`, `•`, `–`, `1.`, `1)`) are removed; the same item twice in a group is an error. |
| Remember checks in the visitor's browser | `remember` | On | Saves checks in localStorage on that device only. |
| Note under the checklist | `privacy_note` | "Your checks are saved only in this browser on this device. Nothing is sent to the county. Clearing your browser data removes them." | Up to 400 characters. Shown only when checks are remembered (and the browser allows storage). Empty hides it. |
| Show the progress count and bar | `show_progress` | On | "N of M items checked" plus a bar. |
| Show the Print button | `show_print` | On | |
| Print button text | `print_text` | Print checklist | Up to 40 characters. |
| Show the Clear all button | `show_clear` | On | |
| Clear button text | `clear_text` | Clear all | Up to 40 characters. |
| Groups per row on wide screens | `columns` | 3 | 3, 2 or 1. One per row on phones. |
| Group heading color | `group_color` | Purple | Purple, Teal, Logo blue, Black. |
| Button color | `button_color` | Theme color (no override) | Purple, Teal, Poppy red (adjusted), Logo blue, Blue, Gold, Green, Cool gray, Black, Adjusted cool gray. |
| Background | `background` | None (use the section background) | White, Faded purple, Overlay gray. |

- **Groups**: 1 to 20, shown as "Groups (6 of up to 20)". Buttons: **Add group**, **Move group N up**, **Move group N down**, **Remove group N** (each change is announced). At 20 groups the form says "This block has the maximum of 20. Use a second block for more."
- All text fields are **plain text**; pasting from Word or Outlook keeps no formatting.
- If core **Display title** is checked and the Title field is empty, the block Title becomes the heading, and Display title is turned off on save so the title is not shown twice.
- Editor-only notes in the Layout Builder preview (visitors never see them): the block Title is being used as the heading; a button says something vague such as "Click here"; more than 80 items in total.
- Validation messages: "Group N: Group heading is required.", "Group N: Checklist items, one per line is required.", "Group N: N items is more than 30. Split it into two groups." and "Group N lists "item" twice. Remove one." The field gets `aria-invalid="true"`.

## Buttons

- Both are `<button type="button">`. **Print checklist** uses the theme's primary button, `usa-button usa-button--secondary`. **Clear all** uses the secondary (outline) button, `usa-button usa-button--outline`.
- With a **Button color**, both buttons also get `prep__button--custom` and `prep__button--<color>` plus inline `--prep-btn-*` custom properties. Text is white or dark, whichever reaches 4.5:1. Plain poppy red `#ef3e3d` is never offered, because no text on it reaches 4.5:1 ("Poppy red (adjusted)" is offered).
- With the theme color on a **Faded purple** or **Overlay gray** background, Clear all also gets `prep__button--custom` with darker outline colors, because the theme red would be below 4.5:1 there.

## Saving checks (privacy)

- Each block stores its checks under one localStorage key, `meck-checklist:` plus a 16-character hash of the block's saved settings. Each checked item is stored as a 12-character hash of its group heading and item text. No names or personal data are stored, and nothing is sent to the County.
- Because the key comes from the block's settings, saving any change to the block (wording, order, a setting) starts every visitor over with an empty list on their next visit.
- With **Remember checks** off, nothing is stored and the note is hidden. Checks then last only until the page is reloaded.
- If the browser blocks storage, checks still work for that visit and the note stays hidden.

## Accessibility

- Native `<input type="checkbox">` with `<label>`. Each group has a visible heading and is a `<fieldset>` whose (visually hidden) legend is the group heading. The group's own count ("1 of 3") is a line inside the fieldset.
- The block is a `<section>` named by its heading (or "Checklist" when there is none).
- Progress "2 of 23 items checked" is text. After each check, and after Clear all, the new count is announced through a separate `role="status"` line; the first count on page load is silent. The bar is decoration (`aria-hidden`).
- **Clear all** asks for confirmation naming the count ("Clear all 2 checked items?", or "Clear 1 checked item?") and announces "All checks cleared." with the new count. With nothing checked it announces "Nothing is checked."
- The component adds no external-link icon and no images.
- Without JavaScript the progress, buttons and storage note stay hidden and the checkboxes still work as a printable list.

## Printing

- **Print checklist** prints only that one checklist: its heading, intro, progress count, all groups with their counts, and the note. Everything else on the page (header, menus, other blocks and checklists, banners, feedback tabs, admin toolbar, contextual links, Editoria11y marks) is left out, and the buttons and progress bar are not printed. Checked items print as a ticked black box and unchecked items as an empty box, so it reads in black and white. Items and group boxes don't split across pages. The default kit fits on 1 Letter page.
- The browser's own Print (Ctrl+P / Cmd+P) still prints the whole page.
- How it works (1.0.3): on click the script makes a copy of just that checklist, with its current checks drawn as boxes (each with visually hidden "Checked:" or "Not checked:" text), without `id`, `style`, `role="status"`, `aria-live` or behavior attributes.
  - iPhone and iPad (Safari and other iOS browsers): page swap. The copy goes in `div#prep-print-root` at the end of `<body>`, every other body child gets an inline `display: none !important` (old inline styles are saved), the page scrolls to the top and `window.print()` is called in the click. The screen shows the copy with a "Back to page" button (focused), which is hidden in print. The page is restored on `afterprint` (ignored in the first second), on the next tap or key press after one second, with Back to page, or when Print is pressed again; scroll position and focus on the Print button come back.
  - All other browsers: print frame. The copy goes into a same-origin frame, 816 × 1056 px, fixed at `left: -10000px`, `aria-hidden`, `tabindex="-1"`, and the frame's `print()` is called once its document is ready. The frame is removed on `afterprint`, on the next tap or key press after printing, or when Print is pressed again, and focus goes back to the button.
  - Test hook: `?prep_print=swap` or `?prep_print=frame` in the page URL forces a method.
- Fallback: if the frame can't be made (non-iOS), the 1.0.1 method is used. It adds `prep-printing` to `<html>`, `prep--print-target` to the checklist and `prep--print-ancestor` to each parent, then calls `window.print()`, and a print stylesheet scoped to `html.prep-printing` hides everything else.
- The print stylesheets are inline `<style>` elements. If the site adds a Content Security Policy that blocks inline styles, allow them for these pages, or the printout loses its print styling.

## Files

- `preparedness_checklist.info.yml`, `.libraries.yml`, `.services.yml` – module definition, the `builder`, `heading` and `button_fallback` libraries, and the Layout Builder preview subscriber (editor notes).
- `config/schema/preparedness_checklist.schema.yml` – settings schema.
- `src/Plugin/Block/PreparednessBlock.php` – the block (`preparedness_checklist`, "Preparedness checklist", category Mecklenburg Components).
- `src/PreparednessSpec.php`, `src/PreparednessData.php`, `src/PreparednessRenderer.php` – field spec, validation/normalizing, render array.
- `src/Element/PreparednessBuilder.php` – the editor form element (groups with add, move and remove).
- `src/ButtonStyles.php`, `src/HeadingSettingsTrait.php`, `src/FormattedText.php`, `src/EventSubscriber/LayoutBuilderPreviewSubscriber.php` – button classes and colors, heading settings, text format helper, editor notes in the preview.
- `components/preparedness-checklist/` – Single Directory Component (Twig, CSS, JS).
- `css/` – editor form, heading and button fallback styles.
- `screenshots/` – test screenshots, listed in `WCAG-2.1-AA-report.md`.
- `WCAG-2.1-AA-report.md` – test report.

## Theme-independent colors and type (1.1.1)

<!-- theme-independent 1.1.1 -->
Darker muted text on tinted backgrounds.

- Tints follow-up (Mike, 1:53 PM ET): muted/secondary text on the 7 mid-tone
  tint backgrounds uses #3d4551 via --meck-block-muted (reset on the root,
  with a literal #565c65 fallback) so it reaches 4.5:1.
- Requires `meck_component_base (>=1.5.1)`. Install: replace the module
  folder, then `drush updb -y` and `drush cr`. No update hook, no config
  change; saved blocks render as before.

## Theme-independent colors and type (1.1.0)

<!-- theme-independent 1.1.0 -->
The component styles itself from MeckNC Colors and MeckNC Typography tokens
with literal fallbacks, so it looks the same on the meck theme, Olivero or
any other theme, and with meck_colors or meck_typography turned off.

- Group heading color picker offers every visible palette color with 4.5:1
  on white; a palette pick is the prep--g-block modifier plus an inline
  --meck-block-accent.
- Background picker offers every visible palette group (County 2020, County
  2027, Park and Rec) with the 4.5:1 text check; a palette pick is printed
  only as an inline --meck-block-bg on the root (class meck-block-bg). Saved
  theme names render exactly as before.
- Heading highlight refs from any visible group print one inline
  --meck-block-highlight on the root (shared .meckco-highlight--block rule
  in meck_component_base).
- The root .prep resets the block roles; the default purple follows a
  .meck-colors--{group} section.
- Removed the unused .prep--accent-primary-color-* rules and --prep-accent.
- Known and kept as is: the .prep rule after the .prep--g-* modifiers means
  saved teal/logo blue/black group colors render purple (unchanged from
  1.0.7).

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
