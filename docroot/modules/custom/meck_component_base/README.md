# Meck component base

One CSS library, `meck_component_base/heading`, replaces the per-component
`heading` and `heading_fallback` libraries.

The CSS is the zero-specificity `:where()` heading file shared by 15
components (`budget_at_a_glance/css/heading.css` and the identical copies).
On the meck theme those rules do not override the theme. `meck_page_feedback`
was the same file without the poppy-red highlight rule; this copy includes
that rule.

Eight components ship a different `heading-fallback.css` (real class
selectors, uppercase heading 1, different line heights). That file is only
attached when the active theme is not meck. It is not folded into this
library, because those selectors would change headings on the public theme.
Those modules can still attach `meck_component_base/heading` off-theme, and
the public page then loads one library instead of one per component.

## Design tokens (1.7.0)

Component CSS reads tokens, not raw values. Each kind has one home:

| Kind | Tokens | Where to change them |
|---|---|---|
| Colors | `--meck-{group}-{color}` | MeckNC Colors |
| Text styles | `--meck-type-body-size`, `--meck-type-h2-size`, `--meck-type-small-size`, ... | Meck Typography |
| Section and column spacing | `--meck-section-*`, `--meck-column-gap-*` | Appearance > Meck Layouts |
| Space in components | `--meck-space-2xs` to `--meck-space-2xl` | `css/tokens.css` |
| Corners | `--meck-radius-xs` to `--meck-radius-xl`, `--meck-radius-round` | `css/tokens.css` |
| Cards | `--meck-card-padding`, `--meck-card-gap` (and `-compact`), `--meck-card-border-width`, `--meck-card-text-size-compact` | `css/tokens.css` |
| Icons | `--meck-icon-{size}`, `--meck-icon-in-circle-{size}`, `--meck-icon-circle-{size}` (xs to 3xl), `--meck-icon-label-*` | `css/tokens.css` |
| Focus ring | `--meck-focus-ring-width` | `css/tokens.css` |

Read a token with its value as the fallback, for example `padding: var(--meck-card-padding, 1.5rem)`.
`DesignTokensTest` fails when a fallback and `css/tokens.css` differ. Widths that belong to one component's
layout (such as the narrowest a card may get) stay in that component.

## Switch a component

1. Depend on `meck_component_base:meck_component_base` in the `.info.yml`.
2. Attach `meck_component_base/heading` instead of `yourmodule/heading` or
   `yourmodule/heading_fallback`.
3. Delete the `heading:` / `heading_fallback:` library and its CSS file.
4. Install this module from the component update hook, and add
   `meck_component_base: 0` to `core.extension.yml`.

## Shared heading API (1.2.0)

Every component stores its heading with the same six keys: `heading`,
`heading_level` ('1'–'6'), `heading_display` ('', '1'–'6' or 'hidden'),
`heading_highlight`, `heading_center`, `heading_none`.

- Spec-builder components: put `...Heading::specFields('intro')` in the
  section fields of the spec. Others: `Heading::formElements($values)`.
  Both give the "Title and intro" fields in the standard order with the
  shared labels and help.
- At render: `$values = Heading::resolve($values, $block_label,
  $label_display)` (empty Title uses the Admin label unless "No heading"),
  then `Heading::build($values)` or `Heading::props($values)`.
- In `buildConfigurationForm()`: `Heading::adminLabelField($form)`.
- Update hooks: `ComponentConfigUpdater::run($sandbox, 'plugin_id',
  fn (array $configuration) => ...)` with `Heading::migrate()` (flat keys)
  or `Heading::migrateNested()` (old nested `heading` mapping).
- Schema: `type: meck_component_base.heading_settings` describes the six keys.

## Shared editor helpers (1.3.0)

- `ButtonStyles`, `FormattedText`, `ApDate`: extend them under the
  component's own class name, for example
  `final class FormattedText extends \Drupal\meck_component_base\FormattedText {}`.
- Outline buttons on tints (1.5.3): build every theme-red outline button
  that sits on the block background with
  `ButtonStyles::build('secondary', $color, $prefix, $background_hex)` and
  print its `classes` and `style`. When the color misses 4.5:1 on the
  background, `ButtonStyles::outlineColor()` gives a darker shade of it
  (the theme red becomes `THEME_COLOR_ON_TINT`, Poppy red (dark) #811818)
  for text, border and the filled hover, and the component's
  `.<prefix>__button--custom` rules apply it. On white the theme styles
  the button unchanged. NoBareOutlineButtonTest fails on a literal
  `usa-button--outline` in block templates or scripts that sits on the
  block background.
- `LinkField::element($element, $value)`: page autocomplete plus full web
  addresses; values are stored as plain strings (`/node/12`,
  `https://…`). Use `LinkField::attributes($url)` when rendering so
  outside links open in a new tab and say so.
- `DisplayOptions::BACKGROUNDS`, `DisplayOptions::BUTTON_COLORS`: the
  standard option lists.


## Shared image picker and alt text (1.4.0, 1.4.1, 1.5.6)

- Form element `meck_media_picker` and `AltText` (three radios: use the
  image's own alt text, Decorative, or write alt text for this block).
- Since 1.4.1, `AltText::mediaAlt()` uses the DAM Alt Text first, then
  the DAM Description (`field_acquiadam_asset_descrip`), then the
  previous image-field fallbacks. A live warning under the alt text
  field appears when the text is over 150 characters; the text is not
  cut off and saving is not blocked at 150. Library
  `meck_component_base/alt_text`.
- Depend on `meck_component_base:meck_component_base (>=1.4.1)` for the
  Description fallback and the length warning.
- Since 1.5.6, picking an image updates the alt-text radios right away:
  "Use the image's own alt text" shows the picked image's DAM
  description (a DAM image's alt is its description only, never the DAM
  Alt Text field or the title), and screen readers hear it. Choosing "Write
  alt text for this block only" with an empty field pre-fills it with
  that text, which the editor can edit. Typed text is never replaced; an
  empty description leaves the alt empty, so the usual error applies. The
  radios must follow their picker in the form (as `AltText::elements()`
  and `AltText::decorate()` are used today); no change is needed in the
  components.

## Component colors from MeckNC Colors (1.4.2)

`ComponentColors` is the one list of colors the components use. Each theme
color name the components save (`primary-color-purple`,
`color-faded-purple`, ...) has a MeckNC Colors reference with the same hex
in the County 2020 group (`meck_colors` 1.0.2).

- `ComponentColors::specField($role, $def, $empty, $names)`: a spec-builder
  field (type `select` plus `color_role`). Builders that know `color_role`
  show the `meck_color_picker`; older ones keep the select.
- `ComponentColors::element($role, $value, ...)`: the picker for a form
  (NULL when `meck_colors` is off, so keep a select fallback).
- `ComponentColors::key($value, $role, $aliases, $names)`: the value to
  save and render. `ComponentColors::migrateValues()` for update hooks.
- `DisplayOptions::backgroundField()` / `buttonColorField()`: the shared
  Background and Button color fields.
- Roles: `button` (10 theme colors, plus other palette colors with readable
  text), `background` (white, faded purple, overlay gray), `highlight` (12),
  `accent` (11). No shades in component pickers.

This module does not depend on `meck_colors` (that module depends on this
one). Components that use the picker depend on `meck_colors (>=1.0.2)`.

## How-to video button (1.1.0)

Put the files in the component module:

```
my_module/howto/my_module.mp4   # required; H.264/AAC, small (under 4 MB)
my_module/howto/my_module.vtt   # WebVTT captions (default track)
my_module/howto/my_module.txt   # transcript; blank lines split paragraphs
```

In the block plugin:

```php
use Drupal\meck_component_base\HowtoVideo;

public function blockForm($form, FormStateInterface $form_state) {
  HowtoVideo::addToForm($form, 'my_module', $this->t('My component'));
  // ... the component's own fields.
  return $form;
}
```

Depend on `meck_component_base:meck_component_base (>=1.1.0)` in the
component's `.info.yml`. Without the `.mp4` the button is not shown.

## Muted text from the palette (1.5.5)

<!-- muted-gray 1.5.5 -->
Muted/secondary text (dates, counts, notes) is palette County 2020 Dark Grey
#5d594d (`ComponentColors::MUTED_TEXT`). Before 1.5.5 it was #565c65 (USWDS
gray-50), which is not a MeckNC Colors palette color.

- #5d594d is 7.00:1 on white. On every background the picker offers it
  keeps at least 4.5:1, or the darker #3d4551 is used as before (the 7
  mid-tone tints). The background picker offers the same colors as 1.5.4.
- `blockStyle()` now sets `--meck-block-muted` for every picked background
  (#5d594d, or #3d4551 on the 7 tints), not only on the tints. Other
  component modules still reset `--meck-block-muted` to the old gray on their
  own root until they are updated; with this, a picked background always
  shows the muted color it was checked with.
- Blocks with no background pick print no inline style (as before), so they
  show each component's own root reset.
- No update hook and no config change: no stored configuration holds the
  gray. Install: replace the module folder, then `drush updb -y` and
  `drush cr`.

## Theme-independent colors and type (1.5.1)

<!-- theme-independent 1.5.1 -->
Darker muted text on the 7 tint backgrounds, which stay available.

- Tints follow-up (Mike, 1:53 PM ET): on the 7 mid-tone tint backgrounds
  (green, amber, blush, lime_green, periwinkle, county_blue_600,
  light_turquoise_200), muted/secondary text uses #3d4551 (USWDS gray-60)
  instead of #565c65, set as --meck-block-muted on the component root by
  blockStyle() when #565c65 would miss 4.5:1. The root-class reset keeps the
  default #565c65 (literal fallback) so a nested copy does not inherit the
  override. Those 7 tints stay in the background picker; the contrast test
  now asserts that all 7 pass. Body text and links already reached 4.5:1 on
  each tint. No theme change. AQ colors and tournament-bracket Poppy are
  unchanged.
- Install: replace the module folder, then `drush updb -y` and `drush cr`.
  No update hook, no config change; saved blocks render as before.

## Theme-independent colors and type (1.5.0)

<!-- theme-independent 1.5.0 -->
The component styles itself from MeckNC Colors and MeckNC Typography tokens
with literal fallbacks, so it looks the same on the meck theme, Olivero or
any other theme, and with meck_colors or meck_typography turned off.

- Picker everywhere (Mike, 12:16 PM ET): the shared heading Highlight is the
  MeckNC Colors picker (button + dialog) in every component
  (Heading::formElements() color_picker now defaults to TRUE; FALSE keeps
  the select; without meck_colors the select shows). Spec fields with
  'color_extra' (style choices that are not one palette color) now use the
  picker too: the extras show as swatches in the dialog's own group
  ('color_extra_swatches', 'color_extra_title', 'color_empty_label') and
  keep their saved values. New guard test ColorFieldsUsePickerTest fails if
  any color select or radios is left in a Meck component form.
- ComponentColors: background, highlight and accent pickers (and buttons, as
  before) offer every visible MeckNC Colors group (County 2020, County 2027,
  Park and Rec), filtered per role: accent/highlight 3:1 on white,
  background 4.5:1 for body text, links and the muted gray (#565c65; #5d594d since 1.5.5),
  button text 4.5:1. Theme names stay first and are still saved as theme
  names; other picks are saved as group/key refs.
- key() stays backward compatible: theme names, short names, bg-meckco-* and
  none map exactly as before; a new optional $open argument lets a component
  keep a picker closed (tournament brackets).
- New helpers: token(), cssValue() (var(--meck-group-key, #hex)),
  blockStyle() (--meck-block-{role}: ...), roleColorOk(),
  textRefs()/textOk() (4.5:1 for colors that carry text), refPick(); spec
  fields accept color_open and color_text.
- Heading: a palette highlight gets classes meckco-highlight
  meckco-highlight--block and one inline --meck-block-highlight;
  HeadingSettingsTrait gains backgroundStyle() and rootStyle();
  backgroundClass() returns meck-block-bg for a palette ref.
- css/heading.css is the one shared fallback stylesheet: the section cascade
  ([class*="meck-colors--"], [data-meck-colors] map
  --meck-section-primary/secondary from the group's semantic colors),
  .meckco-highlight--block, .meck-block-bg, and :where() heading sizes from
  --meck-type-hN-* tokens with the old literals as fallbacks.

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.

## Block gutter (1.5.4)

Every block from a module that depends on meck_component_base gets the class
`meck-gutter` on its block wrapper and the `meck_component_base/gutter`
library (`meck_component_base_preprocess_block()`, `Gutter`). Below 64em the
wrapper has the theme's mobile gutter as a side margin, `margin-inline:
var(--meck-gutter-inline, 1rem)`, so a component in a full-width Layout
Builder section never touches the screen edge. From 64em up nothing changes.

- No second gutter inside `.grid-container`, `.container`, `.mbb-wrap` or
  another `.meck-gutter`.
- Blocks that print the theme container or their own gutter are skipped:
  `Gutter::SELF_CONTAINED`.
- A block that is meant to run to the screen edge: add
  `'#meck_full_bleed' => TRUE` to its build() render array.
- A theme can change the gutter with `--meck-gutter-inline`.
