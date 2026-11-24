# Icon card 1.0.0: WCAG 2.1 / 2.2 AA check (box sandboxes, Nov 16, 2026)

Tools: axe-core (wcag2a, wcag2aa, wcag21a, wcag21aa, wcag22aa) in Chrome via Playwright, plus
scripted checks. Drupal 11.4.11 (meck theme, Layout Builder) and Drupal 10.6.20 (Olivero,
Block layout).

| Check | Result |
|---|---|
| axe on the Icon cards: Auto and 1-4 columns, wide and narrow regions; 1440, 390, 320 px and 200% zoom | 0 issues (D11 and D10) |
| axe on the whole page, same views | 0 issues |
| axe on the block form (clean and with errors) | 0 issues |
| 1.3.1 structure | `<section>` labelled by the heading (a `<div>` without one); cards in a `<ul>`; card titles one level below the heading |
| 2.4.4 / 4.1.2 links | one link per card (the title), stretched over the card; description read as text |
| 1.4.3 / 1.4.11 contrast | card color 4.5:1 on white enforced (glyph 4.5:1, arrow 4.5:1, trim 3:1); failing colors not offered |
| 1.4.10 reflow (320 px, 200% zoom) | no horizontal scroll; 1 column on phones; fewer columns in narrow regions |
| 2.4.7 / 2.4.11 focus visible | 3px County Dark Blue ring around the whole card; 3px ring on text links |
| 2.1.1 keyboard | tab order: All services link, cards in order, Also popular links |
| 1.1.1 non-text | icons and arrows `aria-hidden` (decorative; the title names the link) |
| 3.2.5 new tab | outside links say "(opens in a new tab)" |
| Layout shift | fixed 56px icon circle; CLS < 0.01 with Font Awesome held back 1.5 s |
| Forced colors | trim and focus ring kept |

## 1.1.0 addendum (Nov 16, 2026)
Icons now come from meck_fontawesome (self-hosted webfont, Font Awesome Free stand-in on the
box until the Pro files are added). Retested on the box (D10 Olivero, D11 meck theme): axe 0
on the component at 1440, 390, 320 and 200% zoom; icons stay `aria-hidden`; CLS 0 with the icon
font held back 1.5 s (fixed 1.25em x 1em icon box, font-display: swap); the icon picker in the
block form has axe 0 and works by keyboard (radios).
