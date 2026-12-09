# MeckNC Page Title Color

Version 1.2.7 supports the `color_ref` and `hide_title` props of Meck page
title, a core Single Directory Component provided by `meck_layouts` and listed
in Drupal Canvas.

The **Page title color** widget sets the existing title band's background. The
text color is the Meck Colors swatch's high-contrast recommendation. Meck
Colors computes the better of white and black. The picker requires at least
4.5:1. Empty values on Page and Meck page use Light Orange Darker. On the
other supported bundles, Default uses the theme's title styling.

## Hero contract

On a node, `field_page_title_color` stores the palette reference in `value`
and the per-page **Hide page title** checkbox in the boolean property
`hide_title`. Read it from the first item, treating an absent item or a null
flag as false. The hide flag can be saved independently of the swatch.

On canonical pages with the flag set, a rendered hero h1 in the main region
takes the place of the title h1. This includes Gradient Hero and
`meck_services_hero` when its block renders an h1. Without a hero h1, the
existing title is visually hidden or a visually hidden title is inserted if
the layout did not render one. If multiple hero h1s render, the first keeps
its h1 and the subsequent headings become h2s.

When the title is hidden under a hero (1.7.0), the breadcrumb from the title
header moves to just below the hero's layout section, in
`div.meck-title-breadcrumb`.

Other hero modules can mark the heading or its wrapper with a class or ID
containing the word `hero` or with the `data-meck-hero` attribute. Keep the
hero heading in the initial main-region markup so it can be counted with the
page title.
