# Meck Accordion 1.0.1: WCAG 2.2 AA check (box sandboxes, Nov 17, 2026)

Tools: axe-core 4.14 (wcag2a, wcag2aa, wcag21a, wcag21aa, wcag22aa) via Playwright, plus scripted checks.
Drupal 11.4.11 (meck theme) and Drupal 10.6.20 (Olivero, Gin + gin_lb). Desktop Chrome 1280 wide and
iPhone 13 WebKit (390 wide).

| Check | Result |
|---|---|
| axe on the three accordions (Divider, Cards, Numbered steps), 1280 and 390 | 0 violations (D10 and D11) |
| axe on the editor panel rows | 0 violations |
| 4.1.2 / 1.3.1 | `<button type="button">` inside the heading (H2-H6, editor's choice), `aria-expanded`, `aria-controls`; panels `role="region"` + `aria-labelledby` |
| 2.1.1 keyboard | Enter / Space native; Up / Down (wrap), Home / End between headers; Tab skips closed panels |
| 2.4.7 / 2.4.11 focus | 3px solid Meck purple (#211746), 16.5:1 on white, 15.2:1 on faded purple; not obscured |
| 2.5.8 target size | headers 56px+ tall, Expand all 44px+ (min measured 44px) |
| 1.4.3 contrast | text 12.6:1, titles 16.5:1, links 5.3:1 (4.9:1 on faded purple), meta 7.0:1, white on purple 16.5:1 / teal 5.3:1 |
| 1.4.11 non-text | icon ring teal 5.3:1; dividers and card borders decorative |
| 1.4.10 reflow | no page overflow at 390; tables wrap |
| 2.3.3 / reduced motion | `prefers-reduced-motion: reduce` turns off the reveal and the icon turn |
| No JavaScript | every panel open and truthful (`aria-expanded="true"`), Expand all hidden, `#link-id` jumps |
| Forced colors | focus ring uses Highlight |
