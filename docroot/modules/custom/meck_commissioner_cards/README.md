# Commissioner cards (meck_commissioner_cards) 1.0.0

A Layout Builder block for elected officials: a photo, name, seat, short text
and a link, with a colored band that shows the official's party.

Everything is typed into the block. Nothing is pulled from other pages, so a
change of seat, party or photo is made in the block.

## Using it

1. In Layout Builder, **Add block → Mecklenburg Components → Commissioner
   cards**.
2. Pick **Cards per row**: 2, 3 or 4 (4 is the most). Narrow regions and
   phones get fewer per row automatically.
3. Fill in a card for each official: name, seat ("Chair, District 4"),
   party, photo, short text ("First elected in 2018.") and the **bio page**
   (required). The whole card links to the bio page.
4. Tick **This is the Chair** on one card. It shows first, on its own row,
   with a larger photo beside the text. Only one card can be the Chair.
5. Use **Position** to set the order of the other cards.

To remove a card, clear all of its fields.

## Party band

| Party | Band color | Icon | White text contrast |
|---|---|---|---|
| Democrat | #1a4480 | democrat | 9.6:1 |
| Republican | #b50909 | republican | 7.0:1 |
| Libertarian | #6b4c00 | flag-usa | 7.9:1 |
| Green | #216e1f | leaf | 6.3:1 |
| Unaffiliated | #565c65 | circle-user | 6.7:1 |
| No party shown | (no band) | | |

Every party gets the same layout; only the color, icon and name change. The
party name is always written out, so color is never the only cue (WCAG
1.4.1). Icons are hidden from screen readers. A kernel test checks every band
color stays at 4.5:1 or better.

## Accessibility

- Screen readers hear the name (a heading), seat, text and then the party.
  The band is drawn at the top with CSS only.
- Photos are decorative (`alt=""`) because the name is right beside them.
- Each card has one link (the name, to the bio page), so it is one tab stop;
  the focus ring goes around the whole card.
- External links open in a new tab and say so.

## Photos

Photos use the shared picker from meck_component_base: Acquia DAM first, then
the site's Media Library. They are shown with the Staff Directory's image
helper (DAM CDN, local files or the media thumbnail), cropped to 4:5 with the
face kept near the top.

## Requires

meck_component_base 1.5.7+, meck_fontawesome, staff_directory 1.5.5+ and core
Media.
