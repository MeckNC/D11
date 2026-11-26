# Changelog

## 1.3.3 – Nov. 26, 2026

- The "Directions" and "See this game" buttons are Meck Buttons.

## 1.3.2 – Nov. 15, 2026

Muted gray (Mike approved; brief drewb-muted-gray-29-modules, Jarvis 9:17 PM ET).

- Muted text uses MeckNC Colors County 2020 Dark Grey #5d594d instead of the off-palette
  #565c65 (root `--meck-block-muted` reset and literal fallbacks): 7.0:1 on white, 6.5:1 on the
  #f7f7f8 filter panel. Tints keep #3d4551 from meck_component_base.
- Library version bumped to 1.3.2 so browsers fetch the new CSS.

## 1.3.1 – Nov. 15, 2026

Hardcoded gray text now uses --meck-block-muted.

- Tints follow-up 2 (Checker, 2:35 PM ET): muted text (--tb-muted) that was a literal #4a4a4a now uses
  var(--meck-block-muted, #565c65) (or the component muted variable that
  already points at it), so it reaches 4.5:1 on the 7 mid-tone tint
  backgrounds. Borders and backgrounds are unchanged.
- Requires `meck_component_base (>=1.5.1)`.
- Install: replace the module folder, then `drush updb -y` and `drush cr`.
  No update hook, no config change; saved blocks render as before.

## 1.2.5 – Nov. 14, 2026

- `css/bracket.css`: the fallback of `--tb-logo-blue` on the secondary
  button focus.
- County 2020 colors left as raw hex in the CSS are now written as
  `var(--meck-county-2020-*, #hex)` with the same hex as fallback, so the
  look is unchanged and a color changed on the MeckNC Colors page reaches
  them (Addendum 15).

## 1.2.3 – Nov. 14, 2026

- Accent color and heading highlight use the MeckNC Colors picker (the old
  list shows when MeckNC Colors is off). Saved `poppy` / `teal` / `gold` /
  `purple` / `logo-blue` become `primary-color-poppy-red` /
  `primary-color-teal` / `secondary-color-gold` / `primary-color-purple` /
  `secondary-color-logo-blue` through
  `tournament_bracket_post_update_palette_colors` (block layout blocks,
  Layout Builder defaults and overrides). Same accent class and colors on
  the page; old names still render the same before the update runs.
- `tournament_bracket_update_10003` turns on MeckNC Colors. Requires
  `meck_component_base (>=1.4.2)` and `meck_colors (>=1.0.2)`. Run
  `drush updb` then `drush cr`.

## 1.2.2 – Nov. 13, 2026

- **Watch how to update this component.** The Layout Builder configure form
  now calls `HowtoVideo::addToForm()`, so a **Watch how to update this
  component** button sits at the top of the form (above Title). It opens the
  shared accessible player from `meck_component_base` (captions on by
  default, transcript, Close and Esc). The button is a plain
  `type="button"`: it never submits, rebuilds or autosaves the form and
  stores no config.
- Ships the how-to video in this module: `howto/tournament_bracket.mp4` (2:14),
  `howto/tournament_bracket.vtt` captions and `howto/tournament_bracket.txt` transcript.
- No stored data or config changes; no update hook. Still depends on
  `meck_component_base` (heading library rules unchanged).

