# Changelog

## 1.0.4 (Nov. 23, 2026)

- The existing render paths now include a core SDC, `components/meck_button/meck_button.component.yml`
  and `meck_button.twig`, so Canvas can list and place the button (`sdc.meck_buttons.meck_button`).
- The render element, the theme hook and the `@meck_buttons/meck-button.html.twig` include all render
  through the SDC. Rendered HTML stays the same.

## 1.0.3

- Use the county resolver for button styles and keep the last validated styles.


## 1.0.2 (Nov 21, 2026)

- Drupal 11 readiness: replaced deprecated FileSystemInterface::EXISTS_REPLACE (and renderPlain) with 10.3+ APIs; no feature changes.

## 1.0.1 (Nov 20, 2026)

- Shared Disabled colors for all Solid and White variants.
- Native disabled buttons and unavailable links through the render element and Twig include.
- Disabled previews on Appearance > Meck Buttons.

## 1.0.0 (Nov 19, 2026)

New module, built to Mike's feature lock (meck-buttons-LOCK.md, Nov 19, 2026; the recommended option on
every question, Q7 = B, Q8 = B).

- Appearance > Meck Buttons (/admin/appearance/meck-buttons): the Figma "Variant matrix" (node 1518:36)
  on a County 2020 Overlay Gray panel, with labeled static hover samples, then one fieldset per tone with
  three Meck Colors swatch pickers (fill, hover fill, White button text). A pick that fails 4.5:1 (label),
  3:1 (outline) or 3:1 (focus ring) is not saved, and the message names the tone, color and ratio.
- New permission "Administer Meck buttons" (restricted, given to no role; Administrator has it).
- www keeps the styles in State and publishes /meck-buttons/styles.json (palette color ids only). Every
  other county site reads it on cron and when the page opens (10 minutes, meck_fontawesome's settings),
  keeps the last good copy, and shows the page read-only. Shield on Acquia Dev lets the feed through.
- .meck-button classes, --meck-button-* tokens (generated as references to the Meck Colors core tokens),
  the meck_button render element and the meck-button.html.twig include. Solid and White styles, six
  tones, Default and Hover; a two-tone focus ring (2px White next to the button, 2px Navy #001E62 outside
  it) on :focus-visible. No Disabled state (Round 2).
- No configuration, no update hook. No existing component, .usa-button or --meck-color-button-* token is
  changed.
