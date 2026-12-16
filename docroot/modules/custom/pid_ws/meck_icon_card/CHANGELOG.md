# Changelog

## 1.5.1 – Dec. 16, 2026

- Each card has its own template, shared with the Drupal Canvas component. No change to pages.

## 1.5.0 – Dec. 15, 2026

- Card title level: Automatic (one below the heading level, as before) or H2 to H6, next to the
  Card title style. Saved blocks do not change.

## 1.4.1 – Dec. 12, 2026

- #988: the cards per row follow the number of cards (Automatic counts as 3 per row), so no card sits alone on the
  last row (Meck Component Base `GridColumns`).

## 1.4.0 – Dec. 9, 2026

- Heading style: a Heading style choice next to the heading level, so the heading can look like
  any level (or be screen-reader only) wherever the block is placed, and a Card title style for
  the card titles (any level, not hidden). Neither changes a heading level. Saved blocks look the
  same (empty style: no class). Card titles with a style keep the card's text color.
- IconCardRenderer reads the optional `heading_display` and `card_display` keys of the data it is
  given (also when added after `IconCardData::normalize()`, as Department listing does).

## 1.3.4 – Dec. 9, 2026

- The "All services and departments" link (Mike, Dec. 9): on phones (600px and narrower) it is
  18px, the same as "Read more news" and "See more events" on the News and Events tabs; it
  stayed 22px.

## 1.3.3 – Dec. 7, 2026

- "Also popular" label: up to 80 characters (was 40).

## 1.3.2 – Dec. 7, 2026

- Card titles are kept whole (up to 255 characters, a page title's own limit). They were cut
  mid-word at a shorter limit when saved and when shown.

## 1.3.1 – Dec. 7, 2026

- The "View all" link is in the component's accent color (the heading bar's; Light Orange
  Darker #bf472d by default, 4.9:1 on white), like "Read more news" on the News and Events
  tabs (Mike, Dec. 7).

## 1.3.0 – Dec. 7, 2026

"View all" link (Mike, Dec. 7).

- The "All services and departments" link is its own option: a "View all" link group in the
  block form with a "Show a view all link" checkbox, the link text and the link. Turning it
  off keeps the saved text and address. Blocks saved before 1.3.0 keep showing their link.
- It looks like the "Read more news" link on the News and Events tabs (meck_tabs): 22px
  Lato in the link color (teal by default), no underline until hover, the same long arrow,
  48px tall target, 3px focus ring.
- New setting `show_all` (boolean) in the block schema. No update hook needed.

## 1.2.0 (Dec. 3, 2026)

- Columns: 5 and 6 (as well as Auto and 1-4), with a smaller minimum card width so they fit; a narrow region gets fewer, phones one.

## 1.1.0 (Nov 16, 2026)
- Icons now use meck_fontawesome (self-hosted webfont, no kit/CDN/key) and its visual icon
  picker, limited to the icons allowed on www. The `meck/icon-fa` library is no longer attached.
- Update `meck_icon_card_update_10101` turns on meck_fontawesome and checks every saved Icon
  card block (Block layout, Layout Builder defaults and overrides, current revisions). Saved
  icon names and styles are kept (nothing deleted, no new revisions); www adopts icons in use.

## 1.0.0 (Nov 16, 2026)
- New: Icon card (Popular Services) block and SDC: optional heading (H1-H6, default H2),
  intro, optional "All services" link, cards (Font Awesome icon in a circle, title + arrow,
  description, whole card links), optional "Also popular" text links.
- Per-card MeckNC Colors color for the icon circle, top trim and arrow; only colors that pass
  4.5:1 on the white card are offered; failing picks are refused on save.
- Columns Auto (default) or 1-4, fills the section/region, 1 column on phones; equal-height cards.
- Font Awesome Pro through the meck theme's icon-fa library (no key); built-in SVG fallback.
- How-to video (mp4 + captions + transcript) in `howto/`, hosted on the site.
