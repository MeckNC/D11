# Changelog

## 1.5.3 – Dec. 11, 2026

- Button style choices in the Layout Builder dialog (Meck Button, Image and text, Image and text cards): the radios are plain circles again, the choices sit in a grid, and button names no longer break across lines.

## 1.5.2 (Dec. 10, 2026)

- Button style choices (Meck Button block, Image text cards): the radio stays a circle (it was
  squeezed into an oval in the choice grid, and so was its focus ring), and the keyboard focus
  ring goes around the button preview being chosen. More space between the choices, so a focus
  ring never touches the next one
  or the radio beside it.

## 1.5.1 (Dec. 1, 2026)

- When www is down, answers with an error or sends something other than
  JSON, the Meck Buttons page on other sites now says "www did not send the
  styles" instead of calling it a format problem.
- Tests brought up to date with meck_regions 1.0.12: the test County host
  is listed in `meck_regions_county_allowed_hosts`, the local-address case
  uses a loopback host, and the fake www answers only the test host (the
  fallback to the real County site no longer uses up queued replies). All
  19 tests pass.

## 1.5.0 (Dec. 1, 2026)

- New **Small** size, `.meck-button--small`: the same styles and tones,
  44px high with no minimum width, 8px corners and a 16px label, for
  buttons inside components (toolbars, pagers, sort toggles). It combines
  with `.meck-button--phone-full`.

## 1.4.0 (Nov. 26, 2026)

- New **Meck Button** block (Mecklenburg Components): one or two buttons, each with its own text, link and an approved style (Solid or White in the Meck Buttons tones), aligned left or center. Links use the shared page autocomplete; outside links open in a new tab and say so to screen readers.
- Now requires meck_component_base (the shared link field).

## 1.3.0

- The button styles load on every page (`hook_page_attachments()`), because component buttons are now Meck Buttons (meck_component_base 1.6.0).


## 1.1.0

- Three tones from the County 2020 palette: Red (Poppy Red adjusted
  #D93838, hover County 2027 Burgundy #602138), Navy (Logo Blue #001E62,
  hover County Blue #283E79) and Grey (Dark Grey #5D594D, hover Black
  #333333). County 2020 colors have no shades, so each hover is the nearest
  darker palette color. Every pair passes the same checks as the other tones.
- Classes `.meck-button--red`, `--navy`, `--grey`; the render element, Twig
  include and SDC accept the new tones; the admin page lists them.
- Older feeds and saved picks without the new tones still work: those tones
  use their defaults until www saves again.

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
