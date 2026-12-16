# Changelog

## 1.9.4 – Dec. 16, 2026

- The card markup is shared with the Drupal Canvas Image card component. No change to pages.

## 1.9.3 – Dec. 16, 2026

- 18px text and the two-per-row phone cards use the Meck design tokens. Looks the same.

## 1.9.2 – Dec. 16, 2026

- Sharp card photos: an Acquia DAM photo is offered up to 1400 pixels wide (it stopped at 480, and
  cards are wider than that on high-density screens). A wide photo, which the card enlarges to its
  height and crops, asks for a larger size.

## 1.9.1 – Dec. 15, 2026

- Cropped images keep the image's focal point in view, when an editor set one.

## 1.9.0 – Dec. 15, 2026

- Card title level: Automatic (one below the heading level, as before) or H2 to H6, next to the
  Card title style. Saved blocks do not change.

## 1.8.0 – Dec. 15, 2026

- Cards per row on phones: 1, 2 or the swipe-through carousel. Two per row uses smaller padding
  and text; phones narrower than 336px still show one. Saved blocks do not change.

## 1.7.3 – Dec. 15, 2026

- Cards per row is always the number chosen; leftover cards drop to a new, centered row (4 cards
  at 3 per row are 3 + 1). Before, 4 cards set to 3 or 4 per row showed only 2 across. This
  replaces the automatic column count from 1.6.1 and 1.7.2 (#988) in this component. Narrow
  sections still show fewer per row, so cards are not squeezed.

## 1.7.2 – Dec. 12, 2026

- #988: the cards per row follow the number of cards, so no card sits alone on the
  last row (Meck Component Base `GridColumns`).

## 1.7.1 – Dec. 11, 2026

- Card button choices: wider grid columns (15rem) in the Layout Builder dialog, so each solid and outline pair sits side by side (meck_buttons 1.5.3).

## 1.7.0 – Dec. 10, 2026

- One button style for every card, chosen once under Card buttons (cards no longer pick their own):
  "Learn More >" links, or a Meck Button color. With a color, button 1 is the solid button and
  button 2 the outline button of the same color. Each color shows as its solid and outline pair.
- Buttons fill the card's width, button 2 under button 1. "Learn More >" links keep their own width.
- With "Learn More >" links, button 2 is a second "Learn More >" link; a card with one link is
  still clickable as a whole.
- Saved blocks keep their look as far as one style allows: the first card with a link decides
  ("Learn More >" stays links; a button keeps its color).
- Needs Meck Buttons 1.5.2 for the focus ring around the chosen style.

## 1.6.1 – Dec. 10, 2026

UX/UI round 3 (Mike, Dec. 10):

- Balanced rows on desktop (C-3): a short last row is centered under the others, and 4 cards in
  a 3-per-row grid make 2 rows of 2 (5 or 6 in a 4-per-row grid make rows of 3). Phones and
  tablets keep the grid and the phone carousel.
- Card text line height 1.5 (A-7; was 1.33). Card titles use the Typography card title color
  #213F7D, not #283E79 (RC-5).

## 1.6.0 – Dec. 9, 2026

- Heading style: a Heading style choice next to the heading level, and a Card title style, so the
  heading and the card titles can look like any level (the heading can also be screen-reader only)
  wherever the block is placed. Saved blocks look the same.



## 1.5.2 – Dec. 7, 2026

- Link text, Button 1 and 2 text and the See More text: up to 80 characters (was 40).

## 1.5.1 – Dec. 7, 2026

- Card titles are kept whole (up to 255 characters, a page title's own limit). They were cut
  mid-word at a shorter limit when saved and when shown.

## 1.5.0 (Dec. 3, 2026)

- Cards per row: 5 and 6 (as well as 2, 3 and 4). Cards and gaps are smaller at 5 and 6 so they fit; a narrow section still gets fewer, and phones one.

## 1.3.0 (Nov. 28, 2026)

- A card can have no button, one or two: an optional **Button 2** (link,
  text and a Meck Button style) next to button 1. With button 2 a "Learn
  More >" button 1 is an ordinary link (the card is no longer one big link).

## 1.2.0 (Nov. 26, 2026)

- Renamed "Image text cards" in Layout Builder.
- Default image: a block setting (Meck media picker, DAM first) shown on cards that have no image of their own, as a decorative image.
- On phones: one card per row (default) or a swipe-through carousel with Previous and Next buttons and a "1 of N" status (Figma "Mobile Click thru"). Without JavaScript the cards still swipe.

## 1.1.0 (Nov. 26, 2026)

- Cards are added and removed in the settings form: "Add card" adds an empty
  card and each card has a "Remove card" button (Ajax, no save and reopen).
  Starts with the saved cards (or one empty card); up to 12.

## 1.0.1 (Nov. 26, 2026)

- In a Card container (the only section type that allows it), the block spans
  the whole card row instead of one card cell; it lays out its own cards.

## 1.0.0 (Nov. 26, 2026)

- First release: Meck Image Text Card from Figma "Image Text Card", with the
  Meck media picker (Acquia DAM first), Meck Button styles and the Meck color
  picker.
