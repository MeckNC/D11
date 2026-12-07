# Data Stat Cards module: WCAG 2.1 AA report

Original test 22 Oct 2026; see the 1.3.0 retest at the end. Tested 22 Oct 2026 on Drupal 10.6.20 and 11.4.11 (Olivero front end, Claro and Layout Builder for editing), headless Chromium (Playwright) with axe-core (wcag2a/2aa/21a/21aa + best practice) and the Chromium accessibility tree. All data in tests and screenshots is EXAMPLE data.
Scope: the module's section, cards, count-up script, block form/builder and Layout Builder preview notes.

## 1.5.0 (Dec. 7, 2026): number-first reading order

| Criterion | Result | Notes |
|---|---|---|
| 1.3.1 Info and relationships | Pass | `listitem > link > div` of value, label and trend. The `dl` is gone because a value-first `dt`/`dd` pair isn't valid; the list and the single card link stay. |
| 1.3.2 Meaningful sequence | Pass | DOM order value, label, trend, meta, the same as the visual order (no CSS `order`). |
| 2.4.4 / 2.5.3 Link purpose, label in name | Pass | Link name reads number then label, e.g. "8% Of all individuals living in Mecklenburg County have a disability.", matching the visible text order. |
| 4.1.2 Name, role, value | Pass | The animated number stays `aria-hidden`; the final value is visually hidden text, so it is announced once. |
| 2.3.3 Animation from interactions | Pass | Count-up never runs with prefers-reduced-motion: reduce, and stops at the final value if the setting turns on mid-count. |

Earlier reports below describe the 1.4 and older `dl` structure.

## Summary

- axe on the front end: 0 violations at 1280, 768, 390 and 320 px on both versions (4-card faded purple, 3-card white with h3 and count-up, 1-card no heading).
- axe on the block form and Layout Builder page: 0 violations from the module. Remaining hits are core Claro/Olivero status messages flagged as `contentinfo` landmarks.
- Accessibility tree: region (named by heading) > heading > list > listitem > description list (term = label, definitions = value, trend), source links named.
- 320 px and WCAG text spacing: no horizontal scroll, nothing clipped. Grid 4/3/auto columns at 1280, 2 at 768, 1 at 390 and 320.
- Count-up: animates (mid-way values seen at 250 ms) and ends on the exact original text; skipped under reduced motion; all values present with JavaScript off.

## Success criteria

| SC | Result | Evidence |
|---|---|---|
| 1.1.1 Non-text content | Pass | Trend arrows and accent bars `aria-hidden`; meaning is in trend text |
| 1.3.1 Info and relationships | Pass | `section` labelled by its heading (H1–H6 chosen per placement, display style independent of level), `ul`/`li` list, `dl` with `dt` label and `dd` value/trend; `role=list` keeps list semantics in Safari with `list-style:none` |
| 1.3.2 Meaningful sequence | Pass | DOM order label, value, trend, meta; value is moved above the label with CSS `order` only |
| 1.3.3 Sensory characteristics | Pass | No instructions rely on colour, shape or position |
| 1.4.1 Use of color | Pass | Accents decorative; trend direction always in words (trend text required when a direction is set) |
| 1.4.3 Contrast (minimum) | Pass | White / faded purple #f5f5fa: label/trend #1b1b1b 17.2 / 15.9; value and heading #211746 16.5 / 15.2; meta #5d594d 7.0 / 6.4; link #1a4480 9.6 / 8.9 |
| 1.4.4 Resize text | Pass | rem/clamp sizes; values scale with card width (`cqi`) and wrap |
| 1.4.10 Reflow | Pass | 320 px: one column, no horizontal scroll |
| 1.4.11 Non-text contrast | Pass | Focus ring 3 px #1a4480 (9.6:1). Card border (#dfe1e2) and accent bar are decorative, not needed to identify content |
| 1.4.12 Text spacing | Pass | No clipping at 390 and 320 px |
| 2.1.1 Keyboard | Pass | Only links are focusable on the front end; builder buttons are real buttons |
| 2.2.2 Pause, Stop, Hide | Pass | Count-up off by default, lasts 1 s, starts only when visible, skipped with reduced motion, can be disabled site-wide |
| 2.3.3 Animation from interactions (AAA, info) | Pass | Reduced motion honoured |
| 2.4.4 Link purpose | Pass | Link text is the source name (in a "Source:" paragraph); source text is required with a URL and the help text advises against "click here" |
| 2.4.6 Headings and labels | Pass | Heading level chosen per placement (1.1.0: H1–H6, visual style set separately, highlight bar decorative); preview note when the heading is missing; all form fields labelled, cards in fieldsets "Card N (label: value)" |
| 2.4.7 Focus visible | Pass | 3 px outline, 2 px offset; screenshot `stat-cards-d11-focus-ring-1280.png` |
| 3.3.1 Error identification | Pass | "Card 1: Enter a label that says what the value measures…" etc.; invalid fields get `aria-invalid` |
| 3.3.2 Labels or instructions | Pass | Descriptions for spoken value, trend text, source URL; required fields marked |
| 3.3.3 Error suggestion | Pass | Messages say what to enter (e.g. trend text example, URL format) |
| 4.1.2 Name, role, value | Pass | Builder buttons named "Move card 2 up", "Remove card 3"; spoken value via visually hidden text with the visual value `aria-hidden` |
| 4.1.3 Status messages | Pass | Add/Move/Remove announced with `Drupal.announce` ("Card 5 removed. 4 cards left."); focus moves to the changed card |

## Not tested

- Real screen readers (NVDA, JAWS, VoiceOver, TalkBack); only the browser accessibility tree.
- The production mecknc.gov theme and its own `bg-meckco` classes; tested in Olivero only.
- Real phones and tablets; Windows High Contrast beyond the forced-colors CSS.
- Translation UI (strings use `t()`/`|t` and are translatable).
- The MikeT IDE (deliberately not touched; box-only test sites).

## Editor guidance

- Always add a heading unless the page already has one directly above.
- Add a spoken value for abbreviations and symbols ("$2.4B" → "2.4 billion dollars").
- Write trend text that stands alone ("Down 3 days from last year"), and do not imply good/bad with colour.
- Give a source and "as of" date for every public figure.
- Leave count-up off unless there is a reason to animate.

## 1.1.0 retest (23 Oct 2026)

- axe (WCAG 2.1 A/AA) on the block form and on an H3 styled as H2 with the
  Teal highlight: 0 violations on Drupal 10 and 11.
- The highlight bar is a decorative pseudo-element; the heading text colour
  and contrast are unchanged.

## 1.1.1 retest: text format fallback (23 Oct 2026)

Retested on Drupal 10 and 11 with `basic_html`, `full_html` and
`restricted_html` deleted and "Simple" as the only HTML format. Blocks saved
with "Simple" and blocks still pointing at the deleted `basic_html` both
render (the latter as plain text through the fallback format). The block
form opens with "Simple" selected and no disabled editors. axe-core
(WCAG 2.1 A/AA tags) found no violations in the block output or the block
form. No change to any criterion result.

## 1.2.0 retest: linked cards and hover/focus states (26 Oct 2026)

Tested on Drupal 10.6.20 and 11 (Olivero front end, Claro/Layout Builder
form) in headless Chromium (Playwright) with axe-core (WCAG 2.1 A/AA + best
practice) and the Chromium accessibility tree. Test block: 4 EXAMPLE cards,
one linked to a node (`entity:node/N`), one to an internal path with a query
(`/search?keyword=parks`), one to an external `https://` site and one not
linked (a 1.1.x-style card with no `link` key).

| SC | Result | Evidence |
|---|---|---|
| 1.3.1 Info and relationships | Pass | Linked card: `listitem > link > description list (term, definitions)`; unlinked card unchanged. One link per card, no nested interactive elements (Source link is a sibling, not inside the card link) |
| 1.4.1 Use of color | Pass | Hover/focus is not colour alone: border, shadow, underline and (keyboard) a 3 px ring. Linked cards also carry an arrow icon |
| 1.4.11 Non-text contrast | Pass | Focus ring 3 px #1a4480 around the card, 3 px offset: 9.6:1 on white, 8.9:1 on faded purple, 8.8:1 on overlay gray. Hover border #1a4480 9.6:1 on white |
| 1.4.10 / 1.4.12 Reflow, text spacing | Pass | 320 and 768 px with WCAG text spacing: no horizontal scroll, label/arrow/value not clipped (D10 and D11) |
| 2.1.1 Keyboard | Pass | Tab order: card 1 link, its Source link, card 2 link, card 3 link, card 4 Source link; unlinked card is not a tab stop |
| 2.3.3 Animation from interactions (AAA, info) | Pass | `translateY(-2px)` and its transition only inside `@media (prefers-reduced-motion: no-preference)`; with reduce, computed transform is `none` (border/shadow still change) |
| 2.4.4 Link purpose (in context) | Pass | Accessible names: "Total county budget 2.4 billion dollars Up 4% from FY2025", "Residents 1.19 million Up 2% since 2024", "Parks and greenway sites 235" (label, then spoken value or value, then trend). The arrow is `aria-hidden` |
| 2.4.7 Focus visible | Pass | `:focus-visible` gives the same border/shadow/underline as hover plus the ring; the ring is never removed (in browsers without `:has()` it stays on the link with a 2 px offset). Forced colors: Highlight border and ring, arrow LinkText |
| 2.5.3 Label in name | Pass | The visible label text starts the link's name |
| 1.4.13 Content on hover or focus | N/A | Hover adds no new content |
| 3.3.1 / 3.3.3 Errors | Pass | `javascript:alert(1)` in Link gives "Card 3: Choose a page from the suggestions, or enter a path on this site that starts with / (for example /node/123 or /search?keyword=parks), or a full address that starts with https://." and `aria-invalid="true"` on the field |
| 3.3.2 Labels or instructions | Pass | Field labelled "Link (optional)" with a description tied by `aria-describedby`; autocomplete suggestions are core's accessible entity autocomplete |
| 4.1.2 Name, role, value | Pass | Card link exposes role link with the name above |

axe: 0 violations on the front end (D10/D11, default and reduced motion, 1400/768/320 px) and on the block form. Source links on linked cards are hit-tested above the card overlay and stay clickable.

Screenshots: `cards-default.png`, `cards-hover.png`, `cards-focus.png`,
`form-link-field.png` (plus D11, reduced-motion and 320 px variants).

Not tested: real screen readers (the link name is long on cards with trend
text; NVDA/VoiceOver should read it once as one link), the production
mecknc.gov theme, Safari/Firefox (`:has()` fallback reviewed in CSS only).

## 1.3.0 retest: icons, trend chips, dates, corners, count-up on (27 Oct 2026)

Tested on Drupal 10 (:8810) and 11 (:8811) after upgrading from 1.2.0 with
`drush updb -y` (Olivero front end, Claro/Layout Builder form), headless
Chromium (Playwright) with axe-core (WCAG 2.1 A/AA + best practice) and the
Chromium accessibility tree, at 1280 and 390 px. Test page: the upgraded
1.2.0 block (count-up off, 1.2.0 trend text), a new 4-card block with icons,
trends, dates and links, and a 3-card Square block on faded purple with
"Up is bad" / "Up is good" trends. Two Font Awesome states: without the meck
theme (fallback) and with a temporary stub `meck` theme whose `icon-fa`
library loads Font Awesome Free 6 SVG+JS (removed after the test).

| SC | Result | Evidence |
|---|---|---|
| 1.1.1 Non-text content | Pass | Icons `<i … aria-hidden="true">` in an `aria-hidden` badge; Font Awesome's generated `svg` is `aria-hidden`; SVG fallback arrows `aria-hidden` |
| 1.3.1 Info and relationships | Pass | Same list / description list structure as 1.2.0; badge sits before the `dl` and is not exposed; As of dates are `<time datetime="2026-09-30">Sept. 30, 2026</time>` |
| 1.4.1 Use of color | Pass | Direction always in words ("Up 4%", "Down 5 days", "No change") with a matching arrow; good/bad colour is backed by ", an improvement" / ", a decline" in visually hidden text |
| 1.4.3 Contrast (minimum) | Pass | Chip text on chip: good #005f6f on #e6f3f5 6.46:1, bad #a8201f on #fbeaea 6.25:1, neutral #3d4551 on #eff0f1 8.49:1. Other text unchanged from 1.2.0 |
| 1.4.11 Non-text contrast | Pass (decorative) | Icons are decorative but every offered icon colour is at least 3:1 on its badge: purple 14.2, teal 4.67, logo blue 13.0, poppy red 3.39, poppy red adjusted 3.98, black 10.6, cool gray 6.04 |
| 1.4.10 / 1.4.12 Reflow, text spacing | Pass | 390 px: one column, no horizontal scroll on D10/D11; chip and comparison wrap |
| 2.2.2 Pause, Stop, Hide | Pass | Count-up (now on for new blocks) runs once for about 1 s when scrolled into view (mid value "$0.6B" seen at 120 ms), ends on the exact saved text; with reduced motion the first read is already "$2.4B"; can be turned off per block and site-wide |
| 2.4.4 Link purpose | Pass | Linked card names: "Total county budget 2.4 billion dollars Up 4% from FY2025", "Residents 1.19 million Up 2% since 2024, an improvement", "Parks and greenway sites 235 No change from last year" |
| 3.3.1 / 3.3.3 Errors | Pass | "Card 1: Use either an As of date or a period, not both. Clear one of them."; "Card 2: Choose a direction (Up, Down or No change) for the change, or clear Change and Compared with."; invalid icon names and dates get their own messages. Cards with errors open automatically |
| 3.3.2 Labels or instructions | Pass | Icon, Trend and Source and date groups are fieldsets with legends; "Is up good or bad?" radios in a fieldset with a description |
| 4.1.2 Name, role, value | Pass | Card panels are `details`/`summary` named "Card N: label". 1.3.0 also removes a core quirk where each "Is up good or bad?" radio pointed `aria-describedby` at a missing id (the fieldset already carries the description) |
| 4.1.3 Status messages | Pass | Add/Move/Remove still announced; focus moves to the new card's Value field after "Add another card" |

axe: 0 violations on the front end (D10/D11, 1280/390, default and reduced
motion, with and without Font Awesome) and on the block form (before and
after a failed save). The only "incomplete" items are colour-contrast checks
on Olivero/Claro chrome (breadcrumb, footer, gradient backgrounds), not the
module.

Font Awesome fallback (no meck theme): sections get `dsc--no-fa`, icon
badges are hidden (0 visible), SVG arrows visible on every trend, no console
errors. With Font Awesome: `fontawesome-i2svg-active` on `html`, sections
`dsc--fa-lib dsc--fa`, all badges and Font Awesome arrows visible, SVG
fallbacks hidden.

Poppy red: #ef3e3d is used only as the 4 px accent bar and as an icon colour
on its pale badge (3.39:1, decorative). It is never a background behind
text in any section, card or chip.

Screenshots (`shots/`): `{d10,d11}-{fa,nofa}-{1280,390}-section{1,2,3|5,6}.png`,
`d10-form-card1-{1280,390}.png`, `d10-form-error-trend-1280.png`.

Not tested: real screen readers, Safari/Firefox, the production mecknc.gov
theme and its Font Awesome Pro kit (Light, Thin and Duotone styles need the
kit), Windows High Contrast with real Font Awesome (forced-colors CSS
reviewed only).
