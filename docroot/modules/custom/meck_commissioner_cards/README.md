# Commissioner cards (meck_commissioner_cards) 1.0.3

A Layout Builder block for elected officials. Each card is a rounded card
with a party-color bar on top and the photo down the left side. Beside the
photo: a large serif name, a bold role ("Chair"), the title ("County
Commissioner"), a short party-color underline, a row with the party badge and
the district, and a party-color "View Biography" button.

Everything is typed into the block. Nothing is pulled from other pages, so a
change of seat, party or photo is made in the block.

## Using it

1. In Layout Builder, **Add block → Mecklenburg Components → Commissioner
   cards**.
2. Pick **Cards per row**: 2, 3 or 4 (4 is the most). Narrow regions and
   phones get fewer per row automatically.
3. Fill in a card for each official: name, role ("Chair", "Vice Chair",
   "At-Large Commissioner"; optional), title ("County Commissioner"),
   district ("District 4", "At-Large"), party, photo, optional short text and
   the **bio page** (required). The button goes to the bio,
   and so does a click anywhere on the card. The button text is a block
   setting (default "View Biography").
4. Put the Chair first with **Position**. To give the Chair a row of its own
   with a larger photo, tick **This is the Chair** on that card and turn on
   **Give the Chair a row of its own** under Layout. Only one card can be the
   Chair.
5. Use **Position** to set the order of the other cards.

To remove a card, clear all of its fields.

## Party colors

Each party has a Meck button tone (meck_buttons 1.1.0). The button is a Meck
button (solid) in that tone, and the top bar, name underline and icon badge
use the same tone's fill, so the whole card is one color.

| Party | Meck tone (default fill) | Icon |
|---|---|---|
| Democrat | Blue (#2058CA) | democrat |
| Republican | Red (#D93838) | republican |
| Libertarian | Gold (#493C1A) | flag-usa |
| Green | Green (#5B682B) | leaf |
| Unaffiliated | Grey (#5D594D) | circle-user |
| No party shown | Navy (#001E62), no badge | |

Every party gets the same layout; only the color, icon and name change. The
party name is always written out, so color is never the only cue (WCAG
1.4.1). Icons are hidden from screen readers. A kernel test checks every
color carries white button text at 4.5:1 or better.

## Accessibility

- Reading order: name (a heading), role, title, party, district, text, then
  the button.
- The button's accessible name starts with its visible text and adds the
  name: "View Biography, Mark Jerrell" (WCAG 2.5.3).
- Photos are decorative (`alt=""`) because the name is right beside them.
- Each card has one link (the button), so it is one tab stop; a click
  anywhere on the card follows it, and the focus ring shows on the button
  and around the card.
- External links open in a new tab and say so.

## Photos

Photos use the shared picker from meck_component_base: Acquia DAM first, then
the site's Media Library. They are shown with the Staff Directory's image
helper (DAM CDN, local files or the media thumbnail), cropped to 4:5 with the
face kept near the top.

## Requires

meck_buttons 1.1.0+, meck_component_base 1.5.7+, meck_fontawesome,
staff_directory 1.5.5+ and core Media.
