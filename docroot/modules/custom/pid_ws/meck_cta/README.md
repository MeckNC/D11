# CTA cards (meck_cta) 1.1.0

A row of call-to-action cards. Each card has an optional Font Awesome icon, a heading, short text
and a button, and **the whole card is one link**. The Layout Builder / Block layout block
**CTA cards** (category Mecklenburg Components) is rendered by the SDC `meck_cta:cta`.

Requires: Drupal 10.3+ or 11, **meck_component_base 1.4.2+**, **meck_colors 1.0.2+**,
**meck_fontawesome 1.0.0+**.
Icons come from **meck_fontawesome 1.0.0** (required): the self-hosted Font Awesome webfont
and the visual icon picker. Editors pick from the icons allowed on www (Appearance > Font
Awesome icons). No kit, CDN, key or token. The font loads only on pages that show an icon.

## Editor fields
- **Layout**: cards per row, 1, 2 (default) or 3. Cards always stack to 1 column on phones,
  and they drop to fewer columns when the region they sit in is narrow (container queries).
  You also pick the card heading level, H2 to H6 (default H2).
- **Cards 1-6**: each card has these fields.
  - Heading (required, up to 80 characters).
  - Short text (optional, up to 220).
  - Button text (required, up to 40).
  - Card link (required): a page picked with autocomplete or a full https web address.
    External links open in a new tab and say so to screen readers.
  - Icon (optional): the visual icon picker. Pick a style, type to find an icon, click it.
    Only icons allowed on www are offered; a saved icon stays even if www later drops it.
  - **Colors** (MeckNC Colors palette swatches only): background (default County White), trim,
    meaning the left edge and the icon circle (default Light Orange Darker), and button (default
    Light Orange Darker).
  - Position: the order cards show in. Empty cards are skipped.
- Text color is automatic: County White or County Black, whichever reads better, always at least
  4.5:1. The background and button pickers don't offer colors that can't carry readable text,
  and those colors are refused on save too. A button under 3:1 against its card gets an edge in
  the text color. A trim under 3:1 is drawn in the text color for the icon circle. Light cards
  get a Cool Grey outline.
- "Watch how to update this component" plays `howto/meck_cta.mp4` (with captions and a
  transcript), served from the site.

## Layout
The cards have no fixed width. The row fills its Layout Builder section or region, with the
Meck gutter on small screens and small side margins on desktop, so cards in neighboring regions
never touch. Cards in a row are equal height and the buttons line up at the bottom.

## Accessibility
- One link per card. The heading is the link; its `::after` covers the card, so a click anywhere
  works. The button is a look-alike (`aria-hidden`), and its words are inside the link for screen
  readers (link name = heading + button text).
- One tab stop per card, with a 3px County Dark Blue focus ring around the whole card plus an
  inner ring.
- Icons are decorative (`aria-hidden`). Forced colors and print are supported. See
  WCAG-2.1-AA-report.md.

## No layout shift
The icon circle is a fixed 56px box, and a metric-matched local fallback for Lato keeps text from
re-wrapping when the web font arrives.

## Tests
- `tests/src/Unit` covers colors and contrast, and data normalization and validation.
- `tests/src/Kernel` covers install, render, columns and strict config schema.
- Box e2e (Playwright + axe) runs on D10 and D11.
