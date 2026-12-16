# Changelog

## 1.8.3 – Dec. 16, 2026

- The component's Heading style has no empty choice any more ("default" instead), so Drupal Canvas
  can offer it. Saved blocks and how they look do not change.

## 1.8.2 – Dec. 16, 2026

- Acquia DAM photos are asked for at quality 80 (`ImageSizes::HERO_QUALITY`).

## 1.8.1 – Dec. 12, 2026

- The hero title takes the font, size, weight and line height of its heading level from MeckNC Typography
  (theme meck_uswds 1.0.157, meck-headings.css); the component no longer sets its own heading
  size. Colors are unchanged.

## 1.8.0 – Dec. 9, 2026

- Heading style: a Heading style choice next to the heading level, so the
  heading can look like any level (or be screen-reader only) wherever the
  block is placed. Saved blocks look the same.
- Heading level H1 is offered again, for a page whose title is hidden
  (Hide page title): the hero heading is then the page's h1 (meck_page_title_color
  removes the hidden title h1). H2 stays the default; with the page title
  showing, keep H2-H6 so the page has one h1.

## 1.7.2 – Dec. 9, 2026

- Gradient choices (Mike, Dec. 9): every approved gradient is offered again, and saved Dark Gold,
  Dark Green and Dark Purple heroes show as saved. 1.7.1's three-gradient limit is undone.

## 1.7.1 – Dec. 9, 2026

- Hero gradient choices are Dark Blue, Dark Teal and Dark Orange. A saved Dark
  Gold, Dark Green or Dark Purple hero renders as Dark Blue.

## 1.5.0 – Dec. 2, 2026

- Gradient color is the Meck color picker: each approved gradient shows as
  its swatch (meck_colors 1.1.6). The saved value is still the gradient id.

## 1.4.0 – Dec. 2, 2026

- The approved Hero gradients (meck_colors 1.1.5). On phones the photo gets
  the chosen color's approved mobile gradient
  (`--meck-gradient-{id}-mobile`, mirrored on the right side) instead of
  the light shade; desktop uses the approved desktop values. Needs
  meck_colors 1.1.5 and its database update.

## 1.3.0 – Dec. 2, 2026

- An optional second button (Second button URL and label), beside the
  first in the same white Meck Button style. On phones the buttons stack
  full width. Blocks saved before 1.3.0 keep one button.

## 1.2.1 – Dec. 1, 2026

- Depends on meck_component_base and is listed as self-contained there: it
  runs to the screen edge by design, so it gets no extra phone gutter.

## 1.2.0

- The page title always shows. A Gradient Hero no longer hides the page
  title block or the node title; only the page's own "Hide page title"
  option hides it.
- The hero heading is no longer the page h1: its level is selectable
  (H2-H6) and defaults to H2, so the page keeps one h1 (the page title).
  Blocks saved before 1.2.0 render with an H2.

## 1.1.2

- Add Gradient Hero as a core Single Directory Component listed in Drupal Canvas.

## 1.1.1

- No gradient or color values in the module (Mike: "add the gradients to
  the colors component"). The color select lists the meck_colors.gradients
  service; the hero only points its custom properties at meck_colors
  tokens (`var(--meck-gradient-<id>-left|right|solid)`). Text, ring and
  fades use meck_colors tokens (`--meck-county-2027-white`, `-navy`,
  `.meck-gradient-fade`) with no fallback values. An unknown or removed
  gradient uses the Dark Blue tokens by name. The built-in Dark Blue copy
  (FALLBACK_LEFT, FALLBACK_RIGHT, FALLBACK_SOLID) is removed.
- New `meck_gradient_hero_entity_has_hero()`, used by meck_uswds 1.0.11 to
  skip the node title h1 under a hero. The page title is still hidden only
  on a page whose layout has a Gradient Hero.
- Released with meck_uswds 1.0.11 and meck_colors 1.1.4 (round 7).

## 1.1.0

- New block settings **Gradient color** (the meck_colors 1.1.4 gradients:
  Dark Blue, Dark Gold, Dark Green, Dark Teal, Dark Purple, Dark Orange;
  default Dark Blue) and **Gradient side** (Left or Right, default Left).
  Schema updated (`gradient`, `gradient_side`).
- The solid bright blue block is replaced by the chosen gradient over the photo
  (Figma Hero panels, node 15:1265). Wide screens: the text column sits on
  the chosen side, over a solid block in the gradient's solid color that
  fades into the photo, with the Figma gradient on top. Phones: the photo
  stacks above a block in the solid color. Without a photo, the gradient
  lies over its solid color.
- White text on every solid color is 6.27:1 or more (the per-color
  ratios are on the MeckNC Colors page, Gradients table).
- The white button (meck_buttons, blue tone, navy label) keeps its ring,
  with the colors swapped inside the hero: a 2px white outline against the
  gradient (the ratios above) and a 2px navy ring against the white button.
- Depends on meck_colors 1.1.4 or later.
- Blocks saved by 1.0.0 render as Dark Blue, left.
  `meck_gradient_hero_post_update_gradient_settings()` adds the two keys
  to placed blocks and Layout Builder default layouts.

## 1.0.0

- New Gradient Hero Layout Builder block (category Meck): a DAM or Media
  Library photo, the bright blue text block with the page h1 and an
  optional summary, and an optional white Meck button. Shipped with
  meck_uswds 1.0.9, which removes the node-template hero.
