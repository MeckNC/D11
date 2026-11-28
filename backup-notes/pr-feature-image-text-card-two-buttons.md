Meck Image Text Card 1.3.0: each card can have no button, one or two.

- An optional **Button 2** (link, text and a Meck Button style) sits next to button 1. Button 2 is always a Meck Button; a style that isn't one falls back to the default.
- With button 2 on a card, a "Learn More >" button 1 becomes an ordinary link, so the card is no longer one big link.
- A card with only button 2 counts as filled in.
- The www sync (`scripts/meck-www-sync.php`) brings over a second button from the live cards.

Brought up to date with `main`: it now sits beside 1.2.0's default image and phone carousel, so it is numbered 1.3.0 (library version too, so browsers get the new CSS).

**Checked:** the module's unit and kernel tests (8) pass.
