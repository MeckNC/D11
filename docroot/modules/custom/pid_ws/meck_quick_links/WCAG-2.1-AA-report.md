# Quick links 1.0.0: WCAG 2.1 / 2.2 AA check (box sandboxes, Nov 16, 2026)

Tools: axe-core (wcag2a, wcag2aa, wcag21a, wcag21aa, wcag22aa) in Chrome via
Playwright, plus scripted checks. Drupal 11.4.11 (meck theme, Layout Builder)
and Drupal 10.6.20 (Olivero, Block layout).

| Check | Result |
|---|---|
| axe, whole page: mockup, wide region (Auto, 1-4), narrow regions (33%, 25%, sidebar), trims/toggles; 1440, 390, 320 px and 200% zoom | 0 issues (D11 and D10) |
| axe on the block form and on the page after editing | 0 issues |
| 1.3.1 structure | `<section>` labelled by the heading when there is one; `<ul role="list">` of links |
| 2.4.6 headings | editor level H1-H6 (default H2) |
| 2.4.4 link purpose | tile text is the link name; arrow is `aria-hidden` |
| 3.2.5 new tab | outside links say "(opens in a new tab)" |
| 1.4.3 text contrast | tile text #333333 on #EFEEED 10.9:1; button teal on white 5.3:1 |
| 1.4.11 non-text contrast | trim and arrow 3:1+ against the tile, enforced on save; failing palette colors not offered |
| 1.4.10 reflow (320 px, 200% zoom) | one column, no horizontal scroll, no text overflow |
| 2.4.7 / 2.4.11 focus visible | 3px solid ring, offset 3px, on every tile and the button; Tab order = reading order |
| Layout shift | CLS < 0.01 with web fonts held back 1.2 s; block height unchanged |
| Forced colors | tile borders kept |
