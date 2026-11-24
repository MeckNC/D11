# Quick links (meck_quick_links) 1.0.0

Link tiles like the home page "Find a Department" section (v16 mockup): an
optional heading and intro line, any number of link tiles in a grid, and an
optional "Browse all" outline button. Layout Builder / Block layout block
**Quick links** (category Mecklenburg Components), rendered by the SDC
`meck_quick_links:quick-links`.

Requires: Drupal 10.3+ or 11, **meck_component_base 1.4.2+**, **meck_colors
1.0.2+**.

## Editor fields
- **Heading and intro** (both optional): section heading, heading level H1-H6
  (default H2), intro line. With no heading the block is a plain `<div>` (no
  empty landmark).
- **Link tiles**: any number of tiles, each tile text + link (the shared page
  autocomplete: pick a page or paste a /path or https:// address). The whole
  tile is the link. "Add another tile" adds a row (AJAX, keeps what was typed);
  drag or weights to reorder; Remove or clear a row to drop it. Outside links
  open in a new tab and screen readers hear "(opens in a new tab)".
- **Columns**: Auto (default: as many 16rem+ tiles as fit the section or region
  it is placed in) or fixed 1, 2, 3 or 4. Fixed columns drop to one column on
  phones (window 40em/640px or narrower, including 200% zoom) and step down in
  regions too narrow for them (4 -> 3 under 40rem, 3/4 -> 2 under 30rem, all ->
  1 under 24rem), so text never overflows.
- **Trim color**: ONE MeckNC Colors swatch for the 6px left trim; the arrow
  always matches it. Default County 2020 Teal #00768A. Only colors with 3:1
  against the tile (WCAG 1.4.11) are offered; a failing pick cannot be saved.
  The tile is always warm gray #EFEEED (not editable), tile text County 2020
  Black #333333 (10.9:1).
- **Browse all button**: on/off (default on); button text + link (both required
  while on); outline style (County 2020 Teal on white). Off = not rendered at
  all.
- "Watch how to update this component" plays `howto/meck_quick_links.mp4`
  (captions + transcript), served by the site from the module folder.

## Front end
- Fills the width of its Layout Builder region; the grid reacts to the region
  width (container queries), not only the window. Equal-height tiles (every row
  as tall as the tallest tile).
- `<ul role="list">` of links; decorative SVG arrow (`aria-hidden`); 3px orange
  focus ring (Light Orange Darker #BF472D, offset 3px); forced-colors borders.
- No JavaScript, no images. Lato text has a metric-matched local fallback so
  tiles do not re-wrap when the web font arrives (no layout shift).
- Uses the theme's heading styles; only the tile, arrow and button are styled
  here.

## Not in 1.0.0 (Round 2 if wanted)
Per-tile icons or descriptions, other tile background colors, per-tile colors.
