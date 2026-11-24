# Meck Layouts (meck_layouts) 2.0.4

2.0.4 adds compatibility aliases for stored Datum section IDs so existing sections render without migrating content.

2.0.3 no longer hard-requires Layout Builder Plus. Meck full width, the one-, two-,
three- and four-column sections, and Card container are core Single Directory
Components listed in Drupal Canvas and shared by Layout Builder.

2.0.2 adds Meck page title as a core Single Directory Component listed in
Drupal Canvas. It accepts the title as text and supports an optional header,
summary and Meck palette title band.

The "Padding and background" tab is available in Layout Builder block
settings. The optional adapter in `src/LbPlus` integrates with Layout Builder
Plus 3.6.13 (Drupal 11) and adds a section bar (Move section up/down, Duplicate
section, Export section to file) and toolbar tools (Move up/down, Export
sections, Import from file). The adapter uses the Layout Builder services
`meck_layouts.layout_operations` and `meck_layouts.section_exchange`.
Section files require the "Import and export Meck layout sections" permission.

## 1.0.0 notes

Phase 1 of replacing Datum: six Meck section layouts for Layout Builder and
six new Meck content types that use them. Theme independent: the sections
are styled with the county tokens (meck_colors palette, typography tokens with
fallbacks), so they look the same under the meck theme, Olivero or Claro.

Nothing about the old Datum sections, the old content types or existing pages
changes. Moving pages over is a later phase (the migration tool), and Datum
stays installed until then.

## Sections

Layout Builder > Add section offers these on the Meck content types:

| Section | Regions | Settings |
|---|---|---|
| Meck: Full width | Content | background, space above/below, space inside |
| Meck: One column | Content | same (content in the page container) |
| Meck: Two columns | First, Second | + split (50/50, 25/75, 33/67, 67/33, 75/25), gap |
| Meck: Three columns | First, Second, Third | + split (33/33/33, 50/25/25, 25/50/25, 25/25/50), gap |
| Meck: Four columns | First to Fourth | + split (25 each, 50/16.6x3, 16.6x3/50), gap |
| Meck: Card container | Header, Cards, Footer | + header alignment, width, cards per row |

- Background uses the shared meck_colors picker dialog, so only palette
  colors can be chosen. The text color follows automatically: white or County
  black (#333333), whichever reads better; a background where neither reaches
  4.5:1 is refused.
- Spacing uses Datum's steps (None to Extra large). There are no card
  layouts in this module; cards stay with the card components.
- Columns stack on phones.

## Content types

Meck Event, Meck Facility, Meck Global, Meck News, Meck Page and Meck Service
(`meck_event`, `meck_facility`, `meck_global`, `meck_news`, `meck_page`,
`meck_service`).

- Same fields, widgets and view modes as the originals on www (Event,
  Facility, Global, News, Page, Service). Entity reference fields keep their
  original targets (for example a Meck Event still references the same
  taxonomies and the old content types, so nothing breaks before the
  migration).
- Layout Builder defaults are built only from Meck sections, with the page
  title as the H1 (`Meck: Page title` block, class `meck-page-title`). Like
  Datum's page-title block this assumes the theme's own page title block is
  off on node pages, as it is on www.
- Per-page overrides are allowed. layout_builder_restrictions keeps the Meck
  types to Meck sections; the old types keep Datum sections only (their
  restrictions are not touched).
- No Pathauto patterns are cloned. The migration phase handles paths.
- The config ships in `config/optional` with stable uuids, and the same files
  are in the site's `config/default`, so `config:import` sees no changes.
  It installs only when the fields' modules are on the site (as on www).
- Needs `layout_builder_expose_all_field_blocks` (on www already) so the field
  blocks in the defaults resolve on a fresh install.

## Editorial workflow (on by default, one-line switch)

The six Meck types are in the `editorial` workflow from install, like the
originals: their forms have the moderation state widget, and publishing goes
draft -> review -> in_review_ada -> published (www's transitions). Mike's call,
Nov 17, 2026.

One setting takes them out again (or back in):

```
drush config:set meck_layouts.settings editorial_workflow 0   # out
drush config:set meck_layouts.settings editorial_workflow 1   # in (default)
```

Off removes the Meck types from the workflow and hides those widgets (they
publish with the Published checkbox; saved content keeps its status). The six
original types always stay in the workflow. During a config import the switch
does nothing by itself (the imported workflow and form displays win).
`meck_layouts_update_10101` applies the stored setting on `drush updb`;
re-running it changes nothing.

## Tests

Unit (SectionSettings) and Kernel (layout discovery, types install only when
their fields' modules exist, section build, schema, page title).
