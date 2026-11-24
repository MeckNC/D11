# WCAG 2.1 AA report – Mecklenburg Ordinance 1.1.6

## 1.1.6 (tested Nov. 1, 2026)

1.1.6 lines up the Contents entries for articles with no sections with the
entries that have a chevron (template spacer plus CSS; see CHANGELOG). Retested
on the local Drupal 10.6 and Drupal 11.4 test sites after copying in 1.1.6 and
running `drush updb -y && drush cr` (no pending updates), with the Font Awesome
6 icon CSS loaded as the meck theme provides it.

- Alignment: the left edge of every top-level Contents name was measured.
  Before (1.1.5): 35px for articles with a chevron, 30px for articles without
  one. After (1.1.6): 35.5px for all of them on `/subdivision` and `/zoning`,
  in the desktop sidebar (1280 wide) and in the phone Contents panel (390
  wide), on Drupal 10 and Drupal 11. The chevron buttons did not move.
- axe (WCAG 2.0/2.1 A and AA): 4 scans per site (`/subdivision` and `/zoning`,
  desktop Contents and open phone Contents panel), 0 violations. No page errors.
- The spacer is empty and `aria-hidden="true"`, so link names are unchanged
  (for example "9. Enforcement"); the chevron buttons keep their names and
  `aria-expanded`. Focus outlines are unchanged.
- `php -l`: no errors. `node --check`: no errors in the module JavaScript.

All 1.1.5 results below still apply.

## 1.1.5 (tested Nov. 1, 2026)

Tested on local Drupal 10.6 and Drupal 11.4 test sites (Olivero front end,
Claro admin) with Playwright (Chromium) and axe-core (WCAG 2.0/2.1 A and AA
tags). Content: the Subdivision Ordinance (76 items) and the Zoning
Ordinance (430 items) from the import scripts.

1.1.5 changes only help text and documentation, so the rendered pages are the
same as 1.1.4.

**Results (same on Drupal 10 and Drupal 11)**

- axe: 12 scans per site, 0 violations. `/subdivision`, `/zoning` and
  `/ordinances` at 1280 and 390 wide, plus the filtered ordinance
  ("sidewalk"), the list with a full-text search ("buffer") and the phone
  Contents panel open.
- Reflow (1.4.10): no sideways page scroll at 390 or 320 wide on all three
  pages. Wide tables scroll inside their own labelled box.
- Phone Contents panel: opens with `aria-expanded="true"`, focus moves to
  Close, Tab stays inside the panel, Escape closes it and focus goes back to
  the Contents button (2.1.2, 2.4.3).
- In-page jumps move focus to the target heading (2.4.3) and update the
  address bar. No smooth scrolling when the visitor asks for reduced motion
  (2.3.3 best practice).
- Filter counts ("5 sections match “sidewalk”") and list results ("Showing 2
  of 2 ordinances matching “buffer”. 75 matching sections in the full text")
  are announced in status regions (4.1.3).
- Exactly one H1 per ordinance page; articles, sections and subsections use
  the next heading levels in order (1.3.1, 2.4.6).
- Cross-reference links use the reference text as the link name, for example
  "Section 11.208" (2.4.4).
- The In plain words box is a labelled region, and the reading-grade note is
  shown only to editors.
- Icons are Font Awesome classes with `aria-hidden="true"`; every button has
  visible text.
- Console: no JavaScript errors.

**Not verified:** the live meck theme with Font Awesome Pro, Acquia Site
Factory, and manual screen reader checks.

## Earlier versions

1.0.0 to 1.1.4 were checked the same way when they were built (axe 0
violations at desktop and phone widths, keyboard checks of Contents, Copy link,
Back to top and Print).
