# CTA cards 1.0.0: WCAG 2.1 / 2.2 AA check (box sandboxes, Nov 16, 2026)

Tools: axe-core (wcag2a, wcag2aa, wcag21a, wcag21aa, wcag22aa) in Chrome via Playwright, plus
scripted checks. Drupal 11.4.11 (meck theme) and Drupal 10.6.20 (Olivero).

| Check | Result |
|---|---|
| axe on the cards: mockup (2 cols), 3 cols, 1 col, 6 cards, narrow + wide LB regions; 1440, 390, 320 px and 200% zoom | 0 issues (D11 and D10) |
| axe on the whole page, same views | 0 issues |
| axe on the block form, the how-to player, the page with a saved block | 0 issues |
| 2.4.4 / 4.1.2 link purpose | one link per card, name = heading + button text; button look-alike is aria-hidden |
| 2.5.3 label in name | the visible button text is inside the link name |
| 2.1.1 keyboard | one tab stop per card, Enter follows the link |
| 2.4.7 / 2.4.11 focus visible | 3px County Dark Blue ring around the whole card + inner ring in the text color |
| 1.4.3 contrast | text auto White/Black at 4.5:1 or more; failing backgrounds/buttons not offered and refused on save (tamper test) |
| 1.4.11 non-text contrast | button edge added under 3:1; icon circle falls back to the text color under 3:1; light cards get a Cool Grey outline |
| 1.4.10 reflow (320 px, 200% zoom) | no horizontal scroll; 1 column on phones; narrow regions fit |
| Long words, narrow regions | overflow-wrap and hyphens; checked down to a 25% region and 320 px |
| 1.1.1 icons | decorative (aria-hidden) |
| 3.2.5 new tab | external links say "(opens in a new tab)" |
| 1.3.1 headings | editor picks H2-H6 for card headings |
| Layout shift | CLS under 0.01 with slow icons (1.5 s) and slow fonts (0.8 s) at 1440 / 390 / 320 |
| Forced colors | borders, buttons and focus ring kept |

Font Awesome Pro itself was not loaded on the box (no kit, no key). Tests used Font Awesome
Free from npm through the same `meck/icon-fa` hook.

## 1.1.0 addendum (Nov 16, 2026)
Icons now come from meck_fontawesome (self-hosted webfont, Font Awesome Free stand-in on the
box until the Pro files are added). Retested on the box (D10 Olivero, D11 meck theme): axe 0
on the component at 1440, 390, 320 and 200% zoom; icons stay `aria-hidden`; CLS 0 with the icon
font held back 1.5 s (fixed 1.25em x 1em icon box, font-display: swap); the icon picker in the
block form has axe 0 and works by keyboard (radios).
