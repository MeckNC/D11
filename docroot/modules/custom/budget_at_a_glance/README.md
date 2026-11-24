# Budget at a Glance

Version 1.1.0 · Drupal ^10.3 || ^11 · WCAG 2.1 AA

Shows a budget total in a stat card and how it splits across categories as brand-color horizontal bars in a chart card, each with its amount and share as text beside the bar, a summary sentence, a data table (in a disclosure or always visible), a “Full budget” button and an optional CSV download generated from the same numbers.

## Install

1. Copy `budget_at_a_glance` to `web/modules/custom/` and enable it (`drush en budget_at_a_glance`).
2. In Layout Builder choose **Add block → Mecklenburg Components → Budget at a Glance**.
3. No new entity or media types are created. The block needs no media.

## Editor form

- **Heading** (text) with **Heading level** H1–H6 (default H2), **Display heading style**, **Highlight color** and **Text align center**. Sub-headings follow one level below (and two below for nested items) automatically, so the outline never skips levels.
- If the heading is empty, the block **Title** is used as the heading and an editor-only note says so (visitors never see editor notes).
- All text fields are **plain text**; pasting from Word or Outlook keeps no formatting.
- Repeating items use add / remove / reorder rows with a visible count and limits.
- Buttons use the theme classes: primary `usa-button usa-button--secondary`, secondary `usa-button usa-button--outline`. **Button color** lists the meck palette colors that reach 4.5:1 with their text; plain poppy red `#ef3e3d` is never offered (“Poppy red (adjusted)” is). A `button_fallback` library styles buttons when the meck theme is not active.

| Field | Label |
|---|---|
| `intro` | Intro (optional) |
| `fiscal_year` | Fiscal year |
| `units` | Amounts are entered in |
| `total` | Total budget (optional) |
| `total_label` | Total label |
| `format` | Number style in the chart |
| `chart_heading` | Chart heading |
| `column_label` | Category column name |
| `summary` | Chart summary (optional) |
| `sort` | Order |
| `table` | Data table |
| `full_text` | Full budget button text |
| `full_url` | Full budget link (optional) |
| `csv` | Data download |
| `csv_url` | Data file link |
| `csv_text` | Data download text |
| `button_color` | Button color |
| `background` | Background |
| `name` | Category |
| `amount` | Amount |
| `pattern` | Bar color |

## Look (1.1.0)

Matches the complete budget book components:

- **Total:** a stat card (white, 1px `#dfe1e2` border, 12px corners, light shadow, 6px teal `#00768a` top bar). The amount is Lato 700, 2.75rem (2.25rem in narrow containers), purple `#211746`, with the label below it. When the meck theme's `icon-fa` library exists, a Font Awesome `fa-sack-dollar` badge (teal on `#e6f3f5`) sits above the amount; otherwise there is no badge.
- **Chart:** a chart card (white, 2px `#dfe1e2` border, 12px corners). The chart heading is Lato 700 1.2rem purple, the summary `#3d4551`. Bars are 22px, square-ended, with no outline, beside a 1px `#565c65` axis line. The value sits beside each bar as “$800M (40.0%)”.
- **Bar colors**, in automatic order (brand chart order): teal `#00768a`, purple `#211746`, poppy red `#ef3e3d`, adjusted cool gray `#5d594d`, warm gray `#8e8b82`, then light gray `#aeaca6`, green `#b0d239` and light green `#c8e074`. The last three carry a 2px `#211746` 45° hatch. The table swatches use the same fills.
- **Table toggle:** the `<details>` summary looks like an outline button: purple text, 2px purple inset border, 12px corners, at least 44px tall, with a CSS-drawn chevron that turns when open (plus a Font Awesome `fa-table` icon when the theme library exists).
- **Table:** 1px `#dfe1e2` border, 12px corners, Merriweather caption, `#f5f5fa` header with a 2px purple top rule, zebra rows `#fafafc`, bold total row with a 2px purple rule.
- **Phones** (container 36rem and below): the table shows stacked rows: each category is a card with its name on a `#f5f5fa` bar, the total row on purple with white text, and each value labeled “Amount” or “Share” from `data-label`. Explicit ARIA table roles (`table`, `rowgroup`, `row`, `columnheader`, `rowheader`, `cell`) keep the table semantics when CSS changes the display. At 40rem and below, the stat card and intro stack, chart labels sit above their bars and buttons go full width.
- **Heading:** unchanged; the theme heading classes style it. For the budget book's red bar before the title, set **Highlight color** to Poppy red.
- Buttons keep the theme `usa-button` classes; nothing about them changed.

## Accessibility

- The chart is an HTML list, not an image or canvas; each bar has a visible text label with amount and percent, and amounts are also given in words for screen readers (“$800M” → “800 million dollars”). Bars are `aria-hidden` decoration.
- Every bar has its name and value as text, so color is never the only cue. Fills under 3:1 on white (light gray, green, light green) carry a dark hatch at 16.46:1; in forced-colors mode bars get a system-color outline.
- A real `<table>` with caption, `scope` headers and explicit ARIA table roles holds the same data, in a `<details>` (“Show the data as a table”) or always visible; the table region is focusable and labeled.
- The CSV is generated from the entered numbers so it never disagrees with the page.
- Shares and bar lengths are computed server-side; no JS needed.

## Design decisions

Chart approach: a list-based bar chart with text labels plus a data table and CSV, instead of a pie/donut or chart library, so every number is real text and there is no SVG/canvas to describe. 1.1.0 keeps the 1.0.0 settings and stored data and changes the markup and CSS to match the budget book.

## Upgrading from 1.0.0

- Replace the module folder, then run `drush updb` and `drush cr`. There are no update hooks: no settings, defaults or stored data changed.
- The stored bar keys (`p1`–`p8`) are the same; only what they look like changed. A block with automatic colors gets teal, purple, poppy red and so on in order. A block that picked a pattern now shows that slot's color (for example, “Purple diagonal stripes” (`p1`) is now Teal); check those blocks.

## Files

- `src/Plugin/Block/BudgetBlock.php` – the Layout Builder block.
- `src/*Spec.php`, `src/*Data.php`, `src/*Renderer.php` – field spec, validation/normalising, render array.
- `components/` – Single Directory Component (Twig, CSS).
- `screenshots/` – 1.1.0 test screenshots (Drupal 11 with the meck theme CSS, 1280, 390 and 320 wide, and the block form).
- `WCAG-2.1-AA-report.md` – test report.

## Card top bar color (1.1.7)

The **Card accent bar color** setting picks the color of the bar on
the total card (its 6px top bar) from the MeckNC Colors palette. Only the
bar changes. It starts on the color the bar has always had (teal); colors
under 3:1 against the card or the section background are refused.

## Section name for screen readers (1.1.8)

The section is named "Budget at a Glance: " plus its title (or the chart
heading when No heading is checked), so pages that reuse a heading still
have unique landmark names. The component name is a hidden span; nothing
visible changes.

## Theme-independent colors and type (1.2.1)

<!-- theme-independent 1.2.1 -->
Darker muted text on tinted backgrounds.

- Tints follow-up (Mike, 1:53 PM ET): muted/secondary text on the 7 mid-tone
  tint backgrounds uses #3d4551 via --meck-block-muted (reset on the root,
  with a literal #565c65 fallback) so it reaches 4.5:1.
- Requires `meck_component_base (>=1.5.1)`. Install: replace the module
  folder, then `drush updb -y` and `drush cr`. No update hook, no config
  change; saved blocks render as before.

## Theme-independent colors and type (1.2.0)

<!-- theme-independent 1.2.0 -->
The component styles itself from MeckNC Colors and MeckNC Typography tokens
with literal fallbacks, so it looks the same on the meck theme, Olivero or
any other theme, and with meck_colors or meck_typography turned off.

- Picker everywhere (Mike, 12:16 PM ET): the per-category "Bar color" uses
  the MeckNC Colors picker (button + dialog) with the eight chart colors as
  swatches (hatched ones shown hatched); saved values stay p1-p8 or
  Automatic. Without meck_colors it stays the select.
- Background picker offers every visible palette group (County 2020, County
  2027, Park and Rec) with the 4.5:1 text check; a palette pick is printed
  only as an inline --meck-block-bg on the root (class meck-block-bg). Saved
  theme names render exactly as before.
- The card top bar picker offers every visible palette group (3:1 checks
  unchanged); a palette pick prints its inline bar variable from the palette
  token with its hex fallback.
- Heading highlight refs from any visible group print one inline
  --meck-block-highlight on the root (shared .meckco-highlight--block rule
  in meck_component_base).
- The root .bag resets the block roles; the default purple/teal follow a
  .meck-colors--{group} section.
- Removed the unused .bag--accent-primary-color-* rules and the unused
  --bag-accent variable (no accent setting reads them).
- Text sizes equal to MeckNC Typography values use --meck-type-* tokens with
  the old literal as fallback.
- The root also resets `--bag-bar: initial`, so a nested copy never inherits
  a parent's card bar color.

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
