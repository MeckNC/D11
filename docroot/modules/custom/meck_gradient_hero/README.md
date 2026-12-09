# Meck gradient hero

Version 1.1.2 provides **Gradient Hero** as a core Single Directory Component
listed in Drupal Canvas. It also provides the **Gradient Hero** Layout Builder
block in the **Meck** category. On wide screens (1024px and up), the photo fills the band under a MeckNC Colors
gradient (meck_colors 1.1.4 or later). The white heading (H2 by default), an
optional summary and an optional white Meck button with a navy label sit on
the solid side of the gradient, left or right, over a solid block in the
gradient's solid color, so text is never placed on the photo alone. On
phones, the photo stacks above a block in the solid color.

## Settings (block configuration only)

- **Image.** Pick it with the shared Meck image picker (`meck_media_picker`
  from meck_component_base 1.5.7 or later). The picker opens the core Media
  Library dialog on the Acquia DAM image tab, and on sites without DAM it
  offers every image media type. Without meck_component_base or the core
  Media Library module, the field becomes a media autocomplete limited to
  image media types. The media UUID is stored. The image renders through the
  `meck_gradient_hero` (1920 wide) and `meck_gradient_hero_phone` (960 wide)
  image styles, or the Widen CDN `w=` size for DAM embeds. Alt text comes
  from the media item (`AltText::mediaAlt()`: for DAM, the DAM description).
  A missing or inaccessible media item leaves the hero without a photo.
- **Gradient color.** Dark Blue (default), Dark Gold, Dark Green, Dark
  Teal, Dark Purple or Dark Orange, read from the `meck_colors.gradients`
  service. White text on each solid color is 6.27:1 or more.
- **Gradient side.** Left (default) or Right: the side where the gradient
  is solid and the text sits. The right side is the Figma gradient mirrored.
  Blocks saved before 1.1.0 render as Dark Blue, left.
- **Title.** Required. The hero heading: H2 by default, with a selectable
  **Heading level** (H1-H6). The page title always shows above the layout
  (the page's h1); only the page's **Hide page title** option hides it
  (1.2.0; before, a hero hid the page title and was the h1). Choose H1 only
  on a page whose title is hidden (1.8.0).
- **Heading style.** How big the heading looks: the same as the level
  (default), like H1-H6, or hidden (screen readers only). It does not change
  the heading level (1.8.0).
- **Summary.** Optional plain text.
- **Button URL and Button label.** The URL accepts a page picked in the
  autocomplete, a site path such as /node/1, or a full https:// address.
  The label is required when a URL is set. With an empty URL, no button
  renders. External links get visually hidden text, "(opens external site)".

## CSS

The module holds no color or gradient values. The block sets
`--meck-gradient-hero-bg: var(--meck-gradient-<id>-left)` (or `-right`) and
`--meck-gradient-hero-solid: var(--meck-gradient-<id>-solid)` inline, where
`<id>` is the meck_colors gradient id with hyphens (an unknown id uses
`dark-blue`). Text and focus colors are `--meck-county-2027-white` and
`--meck-county-2027-navy`; the fades into the photo use the meck_colors
`.meck-gradient-fade` helper. See the meck_colors README for the tokens.

`css/meck-gradient-hero.css` is compiled from `scss/meck-gradient-hero.scss`
with the theme's Sass 1.69.5:

    ../meck_uswds/node_modules/.bin/sass --no-source-map --no-error-css \
      scss/meck-gradient-hero.scss:css/meck-gradient-hero.css
