# Meck services hero

Meck services hero is a Layout Builder block for Drupal 10.3 and 11. Enable
`meck_services_hero`, then add **Meck services hero** from the Meck category.
Use a new line in the headline wherever you want an explicit line break.

Version 1.0.2 adds a core Single Directory Component with the same name in
the Drupal Canvas component library. The Layout Builder block renders this
component with its existing image, icon, palette, and page heading settings.
In Canvas, keep the default H2 unless the page title is hidden.

Choose a background swatch and the block uses the palette’s recommended text
color for the copy and link. The link uses a circle arrow by default. Use the
Font Awesome picker to change it.

Choose an existing image from the Media Library. The picker uses the Acquia
DAM image tab on sites with that source. Enter alternative text on the media
item or override it in the block. Select **Decorative** for an image that adds
no information. The block stores the media UUID, so the referenced media must
also exist on any site that receives a copied layout.

## Page heading

The hero defaults to h2. Choose h1 only when the page title is hidden. On the
node’s canonical page, the block honors the hide flag when
`meck_page_title_color` is enabled. It reads the `hide_title` property of
`field_page_title_color`, introduced in Page Title Color 1.2.0. The Layout
Builder integration gives the first
eligible services hero the h1 and suppresses the Meck page-title block. A
hidden Meck page-title block remains visually hidden when no hero takes over.
When the flag is absent or off, the hero uses h2. If the site renders its title
outside Layout Builder, its title integration must honor the same flag.

## Uninstall

Remove the hero from per-content Layout Builder overrides before running
`drush pm:uninstall meck_services_hero -y`. Drupal manages dependencies for
default layouts and placed block configuration. The module creates no media,
fields, or standalone configuration on install.
