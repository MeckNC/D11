# Icon CTA (meck_icon_cta)

A Layout Builder block, **Icon CTA** (Mecklenburg Components): a row of icon cards that send people somewhere.
The design is the Figma "Icon Text" page. The whole card is one link,
unless the block is set to **No link**.

- **Square card**: an icon with text below.
- **Large card, icon on top**: a larger icon, text, optional additional text and an optional Meck Button.
- **Large card, icon beside the text**: the same, with the icon on the left.

## Editor fields
- **Heading** (optional), its level (H1-H6) and its style (how big it looks).
- **Card style**, **icon size** (large cards) and **icon background** (none, light, white or solid circle).
- **No link**: plain icon and text items (Figma "No Link"), for a list or to highlight things. No border, card
  background or hover effect. The link and button fields are hidden; saved links are kept but not shown. For a
  list, use "icon beside the text" with 1 card per row. On a colored section the text uses the section's color.
- **Cards per row** (1-6) and **cards per row on phones** (1 or 2).
- **Card color**: the Meck color picker, only colors with 3:1 or better on white. It paints the icon, the border
  and the light hover tint.
- **Button color** (large cards): a Meck Button color.
- **Cards** (up to 12, "Add card" and "Remove"): icon, text, link and, on large cards, the additional text and
  the button text. Switching to square cards keeps the large-card fields but does not show them.

The text is a link label, not a heading, so it has no heading level. The additional text is body text, so it is
left aligned. Colors are palette refs printed as `--meck-*` tokens. Icons are decorative. Outside links open in a
new tab and say so.

The block ID is `meck_icon_cta_card`, so a Card container's card row accepts it too.
