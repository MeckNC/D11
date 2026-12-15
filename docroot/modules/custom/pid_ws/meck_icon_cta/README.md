# Icon CTA (meck_icon_cta)

A Layout Builder block, **Icon CTA** (Mecklenburg Components): a row of icon cards that send people somewhere.
It is the live site's Icon CTA (`card-icon-cta`) with two card styles.

- **Square card**: an icon with text below. The whole card is one link.
- **Large card**: a larger icon (Large, Extra large or Huge), text, optional additional text and a Meck Button.
  The button is the link and its click area covers the card.

## Editor fields
- **Heading** (optional), its level (H1-H6) and its style (how big it looks).
- **Card style**, **icon size** (large cards), **cards per row** (1-6) and **cards per row on phones** (1 or 2).
- **Icon color**: the Meck color picker, only colors with 4.5:1 or better on the white card.
- **Button color** (large cards): a Meck Button color.
- **Cards** (up to 12, "Add card" and "Remove"): icon, text, link and, on large cards, the additional text and
  the button text. Switching to square cards keeps the large-card fields but does not show them.

The text under the icon is a centered link label, not a heading, so it has no heading level. The additional text
is body text, so it is left aligned. Colors are palette refs printed as `--meck-*` tokens. Icons are decorative.
Outside links open in a new tab and say so.

The block ID is `meck_icon_cta_card`, so a Card container's card row accepts it too.
