# Changelog

## 1.1.7 – Dec. 15, 2026

- Fix: with the page pinch-zoomed on a computer, the color and icon picker
  dialog opened too low and Save and Cancel were off the screen. The dialog
  is now centered in the visible area, not the whole window.

## 1.1.6 – Dec. 2, 2026

- The color picker can offer gradients: an `#extra` choice may have a
  `gradient` (a linear-gradient() list), and its swatch and the field's
  current-color chip show it. Used by the Gradient Hero's Gradient color.

## 1.1.5 – Dec. 2, 2026

- The approved Hero gradients. Each gradient has a **mobile** value too
  (`css_mobile`): one gradient over the photo on phones, solid at the lower
  left. Tokens `--meck-gradient-{id}-mobile` and the mirrored
  `--meck-gradient-{id}-mobile-right`; the Gradients table shows a Mobile
  chip. The desktop values are the approved ones (84deg and 114deg angles).
  Dark Orange's phone gradient uses #B25231. Post-update
  `gradients_1_1_5` sets them on existing sites.

## 1.1.4 – Nov. 22, 2026

- New gradient tokens for the Gradient Hero (meck_gradient_hero 1.1.0):
  Dark Blue, Dark Gold, Dark Green, Dark Teal, Dark Purple and Dark Orange,
  from Figma (Hero and Page Titles, node 15:1265, left side). New config
  entity type `meck_gradient` (`meck_colors.gradient.*`, schema included),
  six in config/install.
- The right side is derived in code: angle to 360 minus angle, stops kept.
- New service `meck_colors.gradients` (`Drupal\meck_colors\Gradients`):
  `options()`, `css($id, 'left'|'right')`, `cssVar()`, `solid()`, `all()`.
- The token stylesheet adds, per gradient, `--meck-gradient-{id}-left`,
  `--meck-gradient-{id}-right` (mirrored) and `--meck-gradient-{id}-solid`
  (plus `--meck-gradient-{id}`, the same as `-left`), and
  `.meck-gradient--{id}` classes. Only plain `linear-gradient()` values are
  printed.
- New `.meck-gradient-fade` helper (`--meck-gradient-fade-left`, `-right`,
  `-up`): a token color fading to transparent, so components such as the
  Gradient Hero write no gradient or color CSS of their own.
- The MeckNC Colors page lists the gradients with left and right previews,
  the solid color and its contrast with white text.
- `meck_colors_post_update_gradients_1_1_4()` adds the six on existing
  sites (1.1.3). Existing colors, groups and settings are not changed.

## 1.1.3 – Nov. 21, 2026

- Drupal 11 readiness: replaced deprecated FileSystemInterface::EXISTS_REPLACE (and renderPlain) with 10.3+ APIs; no feature changes.

## 1.1.2 – Nov. 16, 2026

The picker dialog can always be closed, on every screen (Mike: "can't close
the color picker" on iPhone, Layout Builder tray).

- Cause: the 1.1.0 dialog was sized with `max-height: calc(100vh - 2rem)`.
  On iPhone Safari `100vh` is the height with the toolbars hidden, so with
  the address bar and toolbar showing, the dialog ran past the visible area:
  the Close button sat under the address bar and Save/Cancel under the
  toolbar. iPhone has no Esc key and a tap outside did nothing, so there was
  no way out. Reproduced on the box with Playwright WebKit (iPhone 13) and a
  model of Safari's 100vh.
- New shared dialog, library `meck_colors/picker_dialog`
  (`js/meck-picker-dialog.js`, `css/meck-picker-dialog.css`,
  `Drupal.meckPickerDialog.create()`), used by this picker and by the Font
  Awesome icon picker (meck_fontawesome 1.0.2): `<dialog>` with
  `role="dialog"`, `aria-modal="true"`, labelled by its heading; X ("Close
  without saving"), Save and Cancel; Esc, X, Cancel and a tap on the backdrop
  put the old value back; focus moves in, is kept in (Tab wraps), and returns
  to the button. Sized from `visualViewport` (then `100dvh`, then `100vh`);
  on phones (≤ 40rem wide or ≤ 30rem tall) a full-screen sheet with the
  heading and buttons always on screen and only the middle scrolling. The
  page behind does not scroll while it is open.
- The field shows the current color (swatch, name, hex) next to a
  "Choose…" button (still `class="mcp__trigger"`).
- Tiles: each swatch is a tile (`.mcp__tile`, a span inside the label): the
  chip on top, then name, hex and contrast, centred, never beside or over
  the chip. Gin Layout Builder (production's admin theme stack) forces option
  labels inline with `!important`, which put the names beside and over the
  swatches on phones; the tile and a block label fix that in any theme.
- UI colors are MeckNC Colors palette values only (County 2020 Black, Dark
  Grey, Overlay Gray, White; County 2027 County Dark Blue, Midnight Navy).
  Palette values are unchanged.
- Element properties, values and validation are unchanged. No config,
  schema or update hook change. Install: replace the folder, `drush cr`.

## 1.1.1 – Nov. 15, 2026

How-to videos on every MeckNC Colors tab.

- How-to videos (Mike, 1:57 PM ET): each tab (Colors, Picker preview,
  Tokens, Site token overrides, Export, Import) has a folded "Watch how-to
  video: <tab> tab (n min)" panel at the top. Inside: short directions,
  then the shared meck_component_base player (the same "Watch" button and
  captioned video dialog with transcript that the component forms use;
  theme hook meck_howto_video, library meck_component_base/howto), then an
  "Open video in a new window" link. The panel is a core details element,
  folded shut by default, keyboard operable (Enter/Space, aria-expanded).
  New class HowtoTabs; hook_form_alter() adds it to the 5 tab forms and
  TokensController adds it to the Tokens page. No new player code.
- New library meck_colors/howto_tab (js/howto-tab.js): keeps the panel summary's
  aria-expanded in step with the details toggle. Core details-aria.js
  computes it from the open attribute's value, so closing a natively
  opened details with Enter or Space left aria-expanded="true" (a core
  bug that also affects other details elements; only the panel is fixed).
- Ships howto/meck_colors_{colors,picker,tokens,overrides,export,import}
  .mp4 with .vtt captions and .txt transcripts (lengths: colors 1:19, picker 1:04, tokens 0:43, overrides 0:45, export 0:30, import 0:46).
  Recorded on a box sandbox with example data; nothing was saved.
- New test HowtoTabsTest (files shipped; panel on every tab, folded,
  directions above the player, new-window link below).
- No config, permission, schema or update hook change; the Meck Colors
  permission is still granted to no role. Install: replace the folder,
  `drush cr`.

## 1.1.0 – Nov. 15, 2026

The color picker opens in a dialog.

- Picker dialog: the meck_color_picker element now shows one real <button
  type="button"> with the current swatch, name and hex
  (aria-haspopup="dialog", aria-expanded, aria-controls). It opens a native
  modal <dialog> labelled "Choose <field title>" with the same swatch
  radios; Save keeps the pick, Cancel, Close (x) and Esc put back the value
  the field had when the dialog opened (a change event is sent so previews
  follow).
- Focus moves to the picked swatch (or the first one) when the dialog opens
  and back to the button when it closes; arrow keys move between swatches;
  Enter on a swatch acts as Save instead of submitting the block form.
- Works in the Layout Builder off-canvas tray: Esc closes only the picker
  dialog, not the tray, and the picker CSS is scoped with
  :is(#drupal-off-canvas-wrapper, body) so the tray's reset no longer strips
  the swatches. Every picker on a form gets its own button and dialog (ids
  from the element id); AJAX rebuilds re-attach once().
- Swatch labels: name, hex and contrast are separated by visually hidden
  commas for screen readers.
- New `#extra` (with `#extra_title`): a component's own choices that are
  not one palette color (an edge style, a chart color, a table header
  style) show as swatches in their own group of the same dialog and save
  their own value. Used by every Meck component so no color choice is a
  plain dropdown any more ("Picker everywhere", Mike, 12:16 PM ET).
- Admin menu (Mike, 12:16 PM ET): MeckNC Colors is now under Admin >
  Appearance (parent `system.themes_page`). Same paths
  (`/admin/config/mecknc/colors/...`) and the same permission
  ("administer meck colors", granted to no role; admins only). The old
  "MeckNC" link under Configuration is gone; its path
  /admin/config/mecknc now redirects to Appearance (an empty admin page
  would be a 403).
  `meck_colors_update_10001` rebuilds the router and menu links, removes
  a saved menu override of the link or of the old parent, and moves any
  custom menu link under the old parent to Configuration (nothing is
  deleted), so `drush updb` alone moves it. A fresh install gets it from
  meck_colors.links.menu.yml.
- Without JavaScript (or without <dialog> support) the button stays hidden
  and the swatches show inline, as before. The value, the radios, #refs,
  #shades, #empty_option and validation are unchanged; no config change.
- This is form UI only: no front-end color JavaScript (theme-independent
  components rule 8).
- Install: replace the module folder, then `drush updb -y` and `drush cr`.
  No update hook, no config change; saved blocks render as before.

## 1.0.4 (2026-11-14)

- Import preview: rows that will be **removed** are listed first in each
  table, then changes, adds, kept and unchanged rows (Checker, addendum
  14a).
- Import errors: a wrong type shows the value in plain quotes, for example
  `must be true or false, not "yes".` instead of `&quot;yes&quot;`
  (addendum 14b). Messages are plain text, escaped once when printed.
- No config, schema or update changes. JSON export format unchanged
  (`module_version` reads 1.0.4).

## 1.0.3 (2026-11-14)

- JSON export and import (Mike's addendum 11). New **Export** and **Import**
  tabs under `/admin/config/mecknc/colors` (permission
  `administer meck colors`) and `drush meck-colors:export [path]`.
- One file holds every group, color, shade, semantic map and the site
  settings, with `schema` `meck_colors.export`, `schema_version` 1, the
  module version and the export date.
- Import checks the file, shows a preview (add / change / no change / keep)
  and writes only after **Apply import**. Items not in the file are kept;
  removing them is a separate checkbox, off by default. Invalid files list
  their errors and change nothing.
- The export/import code (`src/Exchange`) is the same as in meck_typography
  1.0.2 apart from the namespace; neither module depends on the other.
- No config schema change and no update hook (run `drush cr` to pick up the
  new routes, tabs, service and Drush command).
- Tests: kernel round trip, invalid files, preview, no deletes by default;
  functional access, download, preview, confirm and cancel.

## 1.0.2 (2026-11-14)

- County 2020 gets the six current meck theme colors the components save
  today: Poppy Red (adjusted) #D93838, Logo Blue #001E62, Black #333333,
  White #FFFFFF, Faded Purple #F5F5FA and Overlay Gray #F5F5F6 (seed config
  plus `meck_colors_post_update_county_2020_theme_colors()` for sites on
  1.0.1; existing colors are never overwritten). County 2020 now lists 14.
- `meck_color_picker` gets `#refs`: offer only the listed refs. The current
  value stays offered, so a saved choice is never lost.
- Tests: theme colors, the post update and `#refs`.

## 1.0.1 (2026-11-14)

- The group color count on the overview page is taken from the colors actually listed for that group (Park and Rec is 13, not a stale 14).

## 1.0.0 (2026-11-14)

First release.

- Configuration > MeckNC > MeckNC Colors admin page with its own restricted
  permission (`administer meck colors`).
- Color group and color config entities. Add group (name, sites, shades,
  semantic map) and add color (hex text plus native color input).
- Generate shades: 6 darker and 6 lighter steps, each editable.
- Drag to reorder, hide instead of delete, site default group.
- Live "Aa" contrast check on the color form, on save and in the list.
- Three-layer CSS custom property tokens (core, semantic, site) in a
  generated stylesheet, rebuilt on save through cache tags.
- `meck_colors.palette` service and `#type => 'meck_color_picker'` form
  element (accessible radio group with optional shade row).
- Seed groups: County 2027 (default, 19 colors with Figma shades),
  Park and Rec (13), County 2020 (8, solid).
