# Icon card (meck_icon_card) 1.1.0

The homepage "Popular Services" section (mockup v16): an optional heading, intro and
"All services" link, then cards with a Font Awesome icon in a colored circle, a title with
an arrow and a one-line description, and an optional "Also popular" row of text links.
Layout Builder / Block layout block **Icon card (Popular Services)** (category Mecklenburg
Components), rendered by the SDC `meck_icon_card:icon-card`. No JavaScript.

Requires: Drupal 10.3+ or 11, **meck_component_base 1.4.2+**, **meck_colors 1.0.2+**,
**meck_fontawesome 1.0.0+**.
Icons come from **meck_fontawesome 1.0.0** (required): the self-hosted Font Awesome webfont
and the visual icon picker. Editors pick from the icons allowed on www (Appearance > Font
Awesome icons). No kit, CDN, key or token. The font loads only on pages that show an icon.

## Editor fields
- **Heading and intro**: heading (optional, default "Popular Services"), heading level H1-H6
  (default H2), intro line (optional), "All services" link text (default "All services and
  departments") and link (optional; shown top right only when it has a link).
- **Columns**: Auto (default, fits the section width, cards at least 18rem) or 1, 2, 3 or 4.
  A fixed number is the most per row: a narrow region gets fewer columns (cards never under
  12rem). Phones (under 40em) always show 1 column. The block fills its section or region.
- **Cards** (up to 12; 8 empty rows to start, save and reopen for more): title, description,
  link (page autocomplete or full address), an icon from the visual icon picker (pick a
  style, type to find an icon, click it; only icons allowed on www are offered), and a **color** from the MeckNC Colors palette for the icon circle,
  the 6px top trim and the arrow. Drag or weights to reorder, Remove to take a card off.
- **Also popular** (optional): label (default "Also popular:") and up to 8 text links.
- "Watch how to update this component" plays `howto/meck_icon_card.mp4` (captions + transcript),
  hosted by the site inside the module.

## Colors and contrast
Palette colors only. The card color picker offers only colors with at least 4.5:1 against
the white card, so the white glyph on the circle (4.5:1), the arrow (4.5:1) and the trim
(3:1) always pass; anything else is refused on save. New cards alternate the mockup colors
County 2020 Teal #00768A and Light Orange Darker #BF472D. Fixed parts (palette): heading and
links Teal, heading bar Light Orange Darker, text County 2020 Black, border County 2020 Cool
Grey (decorative), focus ring County 2027 County Dark Blue. If a saved card color is later
hidden or no longer passes, the card falls back to its mockup default.

## Accessibility
Each card is a list item; the title link is stretched over the whole card, so the whole card
is clickable while screen readers hear the title as the link name and the description as
text. Card titles are one heading level below the section heading. Icon and arrows are
decorative (`aria-hidden`). Outside links open in a new tab and say so. Visible focus ring
around the whole card. Equal-height cards. See WCAG-2.1-AA-report.md.

## Font Awesome
1.1.0: the icon is meck_fontawesome webfont markup (`<span class="meck-fa meck-fa--{style}">`,
self-hosted, loaded only on pages with an icon). A card with no icon shows a built-in SVG glyph
in the circle. The circle and the icon box have fixed sizes, so the font loading late never
shifts the page (CLS 0).
