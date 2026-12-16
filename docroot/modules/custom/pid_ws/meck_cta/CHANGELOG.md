# Changelog

## 1.2.2 – Dec. 16, 2026

- Each card has its own template, shared with the Drupal Canvas component. No change to pages.

## 1.2.1 – Dec. 12, 2026

- #988: the cards per row follow the number of cards (up to 3 per row), so no card sits alone on the
  last row (Meck Component Base `GridColumns`).

## 1.2.0 (Dec. 9, 2026)
- Card heading style: a Card heading style choice next to the card heading level, so the card
  headings can look like any level wherever the block is placed. It does not change the heading
  level. Saved blocks look the same (empty style: no class). A chosen style sets the card
  heading's size, weight and line height; the card text color is kept.

## 1.1.0 (Nov 16, 2026)
- Icons now use meck_fontawesome (self-hosted webfont, no kit/CDN/key) and its visual icon
  picker, limited to the icons allowed on www. The theme's `meck/icon-fa` library is no longer
  attached by this module.
- Update `meck_cta_update_10101` turns on meck_fontawesome and checks every saved CTA block
  (Block layout, Layout Builder defaults and overrides, current revisions). Saved icon names and
  styles are kept as is (nothing deleted, no new revisions); www's list adopts icons in use.

## 1.0.0 (Nov 16, 2026)
- New: CTA cards block and SDC `meck_cta:cta`. 1-6 cards, each with an optional Font Awesome
  icon (theme's existing Pro setup), a heading, short text and a button. The whole card is one
  accessible link.
- New: 1, 2 or 3 cards per row. Cards stack on phones and adapt to narrow regions (container
  queries). Cards are equal height, with buttons aligned at the bottom. The row fills its LB
  region (no fixed width).
- New: MeckNC Colors swatches for background, trim and button. Text color is automatic and
  always passes contrast, and failing colors are not offered or saved.
- How-to video (mp4 + captions + transcript) in `howto/`, served by the site.
