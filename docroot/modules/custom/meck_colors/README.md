# MeckNC Colors (meck_colors) 1.1.4

One managed color palette for Mecklenburg County sites, with CSS custom
property tokens and an accessible color picker form element for components.

## Where

Appearance > MeckNC Colors (`/admin/config/mecknc/colors`; under Admin >
Appearance since 1.1.0, same path and permission).
Needs the restricted permission **Administer MeckNC Colors**
(`administer meck colors`). Give it to site administrators only.

Tabs: **Colors** (groups and colors), **Picker preview**, **Tokens**
(every token and value), **Site token overrides**, **Export** and
**Import** (1.0.3).

## What editors can do

- **Add group**: a name, which sites it applies to (all sites, or a list of
  site folder names), whether it has shades, and its semantic map.
- **Add color**: type a hex (`#337687`) or use the native color input; the
  "Aa" chip shows the best text color and the WCAG contrast live.
- **Generate shades**: fills 6 darker and 6 lighter steps (n x 10% toward
  black or white). Every step stays editable.
- **Reorder** colors by dragging (or the weight fields), and pick the
  **site default group**.
- **Hide** a color instead of deleting it. Hidden colors drop out of the
  picker, but their tokens stay in the stylesheet so nothing already using
  them breaks.
- Every save shows the "Aa" contrast result, and the list shows it per
  color with an AAA / AA / AA large / Fail badge.

Colors and groups are config entities. Nothing needs `config:import` or
`config:export`; the three seed groups install with the module.

## Gradients (1.1.4)

Six gradient tokens for the Gradient Hero, from Figma "Final Meck Design
Files", Hero and Page Titles (node 15:1265): Dark Blue (`dark_blue`), Dark
Gold (`dark_gold`), Dark Green (`dark_green`), Dark Teal (`dark_teal`), Dark
Purple (`dark_purple`) and Dark Orange (`dark_orange`). They are config
entities (`meck_colors.gradient.*`), each holding the left-side CSS
background value. The right side is the same gradient mirrored in code: each
angle becomes 360 minus the angle (83.88deg to 276.12deg), and the stops stay.

The MeckNC Colors page lists them below the color groups with left and right
previews, the solid color under the text and its contrast with white text.
There is no edit form; change them in config.

For components:

    $gradients = \Drupal::service('meck_colors.gradients');
    $gradients->options();                  // ['dark_blue' => 'Dark Blue', ...]
    $gradients->css('dark_teal', 'right');  // CSS background value
    $gradients->cssVar('dark_teal');        // var(--meck-gradient-dark-teal-left)
    $gradients->cssVar('dark_teal', 'solid'); // var(--meck-gradient-dark-teal-solid)
    $gradients->solid('dark_teal');         // #1F4751

### Gradient tokens

The token stylesheet (`meck_colors/tokens`) sets these on `:root` for every
gradient (`{id}` with underscores as hyphens, such as `dark-blue`):

| Custom property | Value |
|---|---|
| `--meck-gradient-{id}-left` | The gradient as stored, solid on the left |
| `--meck-gradient-{id}-right` | The same gradient mirrored, solid on the right |
| `--meck-gradient-{id}-solid` | The solid color under the text (first stop) |
| `--meck-gradient-{id}` | Same as `-left` (1.1.4 name, kept) |

So the six seeds give `--meck-gradient-dark-blue-left`, `-right`, `-solid`,
and the same for `dark-gold`, `dark-green`, `dark-teal`, `dark-purple` and
`dark-orange`. Classes: `.meck-gradient--{id}` (left background) and
`.meck-gradient--{id}.meck-gradient--right`.

### Fade helper

`.meck-gradient-fade` (on an element; its `::before` and `::after` get it
too) provides `--meck-gradient-fade-left`, `--meck-gradient-fade-right` and
`--meck-gradient-fade-up`: a token color fading to transparent toward the
right, the left or the top. Set on the element, a pseudo-element or an
ancestor:

| Input | Default |
|---|---|
| `--meck-gradient-fade-color` | `var(--meck-gradient-dark-blue-solid)` |
| `--meck-gradient-fade-strength` | `100%` (how much color at the solid end) |
| `--meck-gradient-fade-from` | `0%` (where the solid part ends) |
| `--meck-gradient-fade-to` | `100%` (where the fade is transparent) |

Components (such as meck_gradient_hero 1.1.1) use these tokens only and
write no gradient or color values of their own.

Existing sites get the six with `drush updb`
(`meck_colors_post_update_gradients_1_1_4`). Colors are not changed.

## Seed groups

| Group | Colors | Shades | Sites |
|---|---|---|---|
| County 2027 (site default) | 19 | 6 darker + 6 lighter each (Figma values; Navy generated) | all |
| Park and Rec | 13 | generated | none yet (set on the group) |
| County 2020 | 14 (8 brand guide + 6 current meck theme colors, 1.0.2) | solid only | none |

## Tokens (3 layers)

1. **Core**: `--meck-{group}-{color}` and `--meck-{group}-{color}-dark-1`
   .. `-dark-6`, `-light-1` .. `-light-6`, e.g. `--meck-county-2027-teal`,
   `--meck-county-2027-teal-dark-3`. All groups, always in `:root`.
2. **Semantic**: `--meck-color-{role}` for 39 roles (primary, on-primary,
   text, link, focus, button-bg, header-bg, footer-bg, success, ...). Each
   group has a map; use it in a section with `class="meck-colors--park-and-rec"`
   or `data-meck-colors="park_and_rec"`.
3. **Site**: the site default group's map (plus Site token overrides) is
   printed in `:root`, so `var(--meck-color-primary)` follows the site.

Use semantic tokens in components:

```css
.my-button { background: var(--meck-color-button-bg); color: var(--meck-color-button-text); }
.my-button:focus-visible { outline: 3px solid var(--meck-color-focus); }
```

Semantic map values are references: `key` or `key:dark-2` (this group),
`group/key[:light-4]` (another group), `#RRGGBB`, or `auto:{role}` (white or
black text, whichever passes contrast on that role).

The stylesheet is written to `public://meck-colors/meck-colors-{hash}.css`
and attached on every page as the `meck_colors/tokens` library. Saving any
group, color or setting rebuilds it (cache tag `meck_colors_tokens`). If the
files folder cannot be written, the tokens are printed inline instead and
the status report warns.

## Color picker form element

```php
$form['color'] = [
  '#type' => 'meck_color_picker',
  '#title' => $this->t('Background color'),
  '#default_value' => $config['color'] ?? 'county_2027/teal',
  '#groups' => NULL,          // NULL = all visible groups, or ['county_2027'].
  '#shades' => TRUE,          // Show the optional Shades row.
  '#empty_option' => FALSE,   // or e.g. $this->t('None') to allow no color.
  '#preview' => FALSE,        // or e.g. $this->t('Apply now') for a sample row.
  '#refs' => NULL,            // or a list of refs: only offer those (1.0.2).
];
```

The value is a reference such as `county_2027/teal` or
`county_2027/teal:dark-2`. Turn it into CSS with the palette service:

```php
$palette = \Drupal::service('meck_colors.palette');
$palette->cssVar('county_2027/teal:dark-2'); // var(--meck-county-2027-teal-dark-2)
$palette->hex('county_2027/teal');           // #337687
$palette->semanticVar('primary');            // var(--meck-color-primary)
```

Store the reference, not the hex, so a palette change flows through.

The picker is a radio group: one fieldset per group (site default first),
arrow keys move between swatches, each swatch has its name, hex and the
contrast as its accessible name, selected swatches get an outline and a
check mark, and focus shows a 3px ring. County 2020 is solid only.

### Current meck theme colors (1.0.2)

County 2020 also holds the six colors the meck theme and the components
use today that the 2020 brand guide does not list: Poppy Red (adjusted)
`#D93838`, Logo Blue `#001E62`, Black `#333333`, White `#FFFFFF`, Faded
Purple `#F5F5FA` and Overlay Gray `#F5F5F6`. With them every color a
component has saved (the theme class names such as `primary-color-purple`
or `color-faded-purple`) has a palette ref with the same hex; see
`Drupal\meck_component_base\ComponentColors` (meck_component_base 1.4.2).
Sites that already have 1.0.1 get them from a post update (`drush updb`).

## Export and import (JSON, 1.0.3)

- **Export** (`/admin/config/mecknc/colors/export`): "Download JSON file"
  gives one file with every group, color, shade, semantic map and the site
  settings, plus `schema` (`meck_colors.export`), `schema_version` (1), the
  module version and the export date. Same from the command line:
  `drush meck-colors:export /path/file.json` (or no path to print it;
  an existing file is only replaced with `--overwrite`).
- **Import** (`/admin/config/mecknc/colors/import`): choose a file, then
  **Preview import**. The file is checked first (schema, machine names, hex
  values, shades, groups, semantic references). A file with errors lists them
  and changes nothing. The preview shows what would be added, changed, left
  alone or kept; nothing is written until **Apply import**.
- Nothing is deleted unless you tick **Also remove groups and colors that
  are on this site but not in the file** (off by default).
- Both tabs need **Administer MeckNC Colors**.

## Install

    drush en meck_colors -y
    drush cr

Requires `meck_component_base` (>=1.4.1). Drupal 10.3+ or 11, PHP 8.3. No
Composer dependencies. Uninstall removes the generated CSS folder.

## Tests

`tests/src/Unit` (shade math vs the Figma codes, contrast, token CSS,
semantic maps per group) and `tests/src/Kernel` (install, entities, CSS
regeneration, picker validation).

## Picker dialog (1.1.0)

<!-- theme-independent 1.1.0 -->
`#type => 'meck_color_picker'` renders one button with the current swatch,
name and hex. The button (`aria-haspopup="dialog"`, `aria-expanded`) opens a
modal dialog with the swatches:

- Arrow keys move between swatches; each is announced with its name, hex and
  text contrast.
- **Save** (or Enter on a swatch) keeps the pick. **Cancel**, **Close** and
  **Esc** put back the value from when the dialog opened.
- Focus moves into the dialog and back to the button on close.
- Works in the Layout Builder off-canvas tray (Esc does not close the tray)
  and with several pickers on one form.
- Without JavaScript the swatches show inline as before.

Element properties, values and validation are unchanged, so no component
code changes. Install: replace the folder, `drush updb -y`, `drush cr`.

## Shared picker dialog (1.1.2)

Library `meck_colors/picker_dialog`: one dialog pattern for the color picker
and the Font Awesome icon picker. The field shows the current value and a
**Choose…** button; the dialog has an **X** (Close without saving),
**Save** and **Cancel**. Save writes the pick back to the form; X, Cancel,
Esc and a tap on the backdrop change nothing. `role="dialog"`,
`aria-modal="true"`, labelled by its heading; focus is kept inside and goes
back to the button. Sized to the visible area (`visualViewport`, then
`100dvh`), so on iPhone Safari the X and Save stay on screen with the
toolbars showing; on phones it is a full-screen sheet where only the middle
scrolls. Works in the Layout Builder tray with Gin Layout Builder and at
320px. API: `Drupal.meckPickerDialog.create({trigger, mount, id, className,
title, content, onOpen, onSave, onCancel, initialFocus})`.

## How-to videos (1.1.1)

Every tab (Colors, Picker preview, Tokens, Site token overrides, Export and Import) starts with a folded **Watch how-to video** panel:
directions, the shared captioned player from `meck_component_base` (button
+ dialog with transcript), and an **Open video in a new window** link. The
files are `howto/meck_colors_<tab>.mp4`, `.vtt` (captions) and `.txt`
(transcript); see `\Drupal\meck_colors\HowtoTabs`. A tab without its `.mp4`
shows no panel.
