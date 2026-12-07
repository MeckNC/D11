# Data Stat Cards

Accessible "at a glance" number cards for Drupal ^10.3 || ^11. Editors add a
row of key figures (budget, residents, response times...) to any Layout
Builder page. Each card has a big value, a label, an optional trend, an
optional source, an optional "as of" date or period, (1.2.0) an optional
link that makes the whole card clickable and (1.3.0) an optional Font
Awesome icon and a structured trend chip ("Up 4%" from last year).

It provides:

- **Block** "Data stat cards" (category Mecklenburg Components) for Layout Builder and block
  layout.
- **Single Directory Component** `data_stat_cards:stat-cards` that renders the
  meck-styled section, grid and cards.
- **Form element** `data_stat_cards_builder`: the card list with Add another card,
  Move up/down and Remove buttons (AJAX, keyboard and screen reader friendly).
- **Settings page**: Configuration > Content authoring > Data Stat Cards
  (`/admin/config/content/data-stat-cards`).

No entity types, no media types, no fields, no CDN assets. Font Awesome is
not bundled: icons and trend arrows use the meck theme's `meck/icon-fa`
library when it exists and fall back gracefully when it does not (see "Font
Awesome" below). Cards are stored in the block configuration.

## Requirements

- Drupal core ^10.3 || ^11 (SDC is in core).
- The optional intro uses any HTML text format (for example the site's "Simple"); each text keeps
  the format it was saved with. No format machine name is assumed. If that
  format is later deleted or disabled, the text shows as plain text and a
  warning is logged.

## Editor steps

1. In Layout Builder choose **Add block > Data stat cards**.
2. Leave **Display title** unticked (the block title is admin-only). Open
   **Title and heading**, enter a **Title** (e.g. "Budget at a glance") and
   pick the **Heading level** that fits the page outline (H2 under the page
   title, or one below the heading above the block). Use **Display heading
   style** to make it look like another level, and optional **Highlight**
   and **Text align center**. See "Title and heading" below.
3. Optional **Intro** (Basic HTML), e.g. what the numbers cover.
4. **Layout**: Columns (Automatic, 2, 3 or 4 on desktop; tablets show 2,
   phones 1), Background (None (white), Overlay gray or Faded purple),
   **Corner style** (Rounded 12 px, the default, or Square) and **Count up
   the numbers when they scroll into view** (1.3.0: on for new blocks;
   blocks saved before 1.3.0 keep their setting).
5. For each card:
   - **Value** (required), as it should look: `$2.4B`, `92%`, `1.19M`, `14 days`.
   - **Spoken value** (optional): how a screen reader should say it, e.g.
     "2.4 billion dollars". Add it whenever the value is abbreviated (K, M, B)
     or uses symbols. The builder and the Layout Builder preview remind you.
   - **Label** (required): what the number is, e.g. "Total county budget".
   - **Icon** (optional, 1.3.0): **Font Awesome icon** name without `fa-`
     (`users`, `sack-dollar`; find names at https://fontawesome.com/search),
     **Icon style** (Solid, Regular, Light, Thin, Duotone, Brands; the free
     set has Solid, some Regular and Brands) and **Icon color**. It shows in a
     tinted round badge above the number and is hidden from screen readers.
     Leave the name empty for no icon.
   - **Trend** (1.3.0): **Direction** (None, Up, Down, No change),
     **Change** ("4%", "3 points", "5 days"), **Compared with** ("from last
     year", "since 2024") and **Is up good or bad?**. The card shows "Up 4%"
     in a chip with an arrow, then "from last year". Teal = better, red =
     worse, gray = Neither (use Neither when a change is not good or bad,
     like a budget). Screen readers also hear ", an improvement" or ", a
     decline". Cards saved with 1.2.0 keep their **Trend text** ("Up 4% from
     FY2025") until you fill in Change or Compared with.
   - **As of date** (optional, 1.3.0) printed as "As of Sept. 30, 2026", **or
     a period** such as "FY2026" or "Q3 2026" (not both).
   - **Link (optional)** (1.2.0): makes the whole card one link. Start typing a
     page title and choose it from the suggestions, or enter a path on this
     site (`/node/123`, `/search?keyword=parks`) or a full `https://`
     address. Leave empty for a plain card. The link is read out as the label,
     value and trend, so there is no separate link text; make sure the label
     still makes sense as a link ("Total county budget" going to the budget
     page). Links open in the same tab. A card linked to an unpublished or
     deleted page shows as a plain card to visitors who cannot see that page.
   - **Source** text and URL (optional). With a URL the source becomes a link.
     It stays a separate link on linked cards.
   - **Accent**: a meck colour (Teal, Poppy red, Poppy red adjusted, Purple,
     Cool gray, Gold, Blue, Green, Logo blue) for the thin bar at the top of the card. It is
     decorative only; never use colour to mean good or bad. Poppy red
     (#ef3e3d) is fine as an accent bar or icon color; the module never puts
     it behind text.
6. Each card is a collapsible **Card N: label** panel. Use **Add another
   card**, **Move card N up/down** and **Remove card N**. Each action
   is announced and focus moves to the changed card.
7. Keep labels short (2–6 words) and values short (under ~8 characters) so
   they fit at 4 columns.

## Title and heading (meck theme)

The heading settings match the meck theme's subheading and image-text
components:

| Setting | Values |
| --- | --- |
| Title | Optional; empty renders no heading |
| Heading level | H1–H6 (default H2). Pick the level that fits the page outline, not the size. |
| Display heading style | Same as heading level (default), H1–H6 |
| Highlight | None, Teal, Poppy red, Poppy red adjusted, Purple, Black, Adjusted cool gray, White, Cool gray, Gold, Blue, Green, Logo blue |
| Text align center | Checkbox |

Markup (same as the meck theme):
`<hN class="meckco-heading-M meckco-highlight <highlight> meckco-heading-text-align--center">`.
With the meck theme active the theme styles it; with any other theme the
module attaches a small fallback stylesheet (`data_stat_cards/heading_fallback`).
Headings inside the component use the next level down (capped at H6).

Highlight values are the meck `color` enum: `primary-color-teal`,
`primary-color-poppy-red`, `primary-color-poppy-red-adjusted`,
`primary-color-purple`, `text-color-black`, `text-color-adjusted-cool-gray`,
`text-color-white`, `secondary-color-cool-gray`, `secondary-color-gold`,
`secondary-color-blue`, `secondary-color-green`, `secondary-color-logo-blue`.

The section is a `<section aria-labelledby="<heading id>">` when there is a
title, and a plain `<div>` without one.

### Empty heading: the block Title is used (1.1.2)

When the heading is left empty, the block's own **Title** field (the one at
the top of the Layout Builder form, pre-filled with the block name) is shown
as the heading, at the chosen level and style. To show no heading at all,
check **No heading (the page title already says it)**. The core **Display
title** box is switched off on save, so the title is never printed twice.

## Settings

- **Maximum cards per block** (1–24, default 12).
- **Allow count-up animation** (default on). Turn off to disable it site-wide
  regardless of block settings. While it is off the per-block checkbox is
  hidden and each block keeps its own setting.
- **Default accent** for new cards (default Purple).
- A contrast table lists every text colour against both backgrounds, the
  trend chip colours and the icon colours on their badges.

## Font Awesome (1.3.0)

- The module does not ship Font Awesome. The library
  `data_stat_cards/fontawesome` depends on `meck/icon-fa`; it is attached only
  when a card has an icon or a trend. On sites without the meck theme (or
  without that library) `hook_library_info_alter()` removes the dependency,
  and a check in `stat-cards.js` adds `dsc--no-fa` to the section when no
  Font Awesome is found on the page (SVG+JS or webfont). Then icon badges
  are hidden and the trend arrows use built-in SVG arrows. The trend words
  never depend on Font Awesome.
- Icons are printed as
  `<i class="meckco-fa-icon fa-{style} fa-{icon} meckco-{color}" aria-hidden="true">`,
  the same as the theme's icon components. Pro styles (Light, Thin,
  Duotone) only show if the site's kit includes them.

## Accessibility (summary)

- Section is a `<section>` labelled by its heading (a plain `<div>` when there
  is no heading). Cards are a list (`ul`/`li`); each card is a description
  list: `dt` = label, `dd` = value and trend. The value shows first visually
  but is read after its label.
- Spoken value is visually hidden; the visual value is `aria-hidden` when a
  spoken value is given.
- Trend meaning is always in text ("Up 4% from last year"); good/bad colour
  is backed up by ", an improvement"/", a decline" for screen readers.
  Arrows, icons and accent bars are `aria-hidden`. As of dates use `<time
  datetime>`.
- All text is at least 6.2:1; links are underlined with a 3 px focus ring.
- Linked cards (1.2.0): one `<a>` wraps the value, label and trend, read in that
  order since 1.5.0 (no
  nested links or buttons); a CSS `::after` layer stretches the click area to
  the whole card and the Source link sits above it. Hover and `:focus-visible`
  share the same look (blue border, shadow, underlined label, arrow). The
  focus ring is a 3 px #1a4480 outline around the card and is never removed.
  The 2 px lift is skipped under `prefers-reduced-motion`. Unlinked cards are
  not interactive and have no hover effect.
- Count-up (on for new blocks since 1.3.0) lasts about one second, starts
  when the cards scroll into view, is skipped under `prefers-reduced-motion`, and the
  final value is always in the HTML (it works without JavaScript).
- Forced colours and print styles included.

See `WCAG-2.1-AA-report.md`.

## Theming

Component: `components/stat-cards/` (`stat-cards.twig`, `.css`, `.js`,
`.component.yml`). Colours are CSS custom properties on `.dsc`
(`--dsc-heading`, `--dsc-text`, `--dsc-meta`, `--dsc-link`, `--dsc-focus`,
`--dsc-section-bg`, `--dsc-accent`). A theme can override the component with
its own SDC using `replaces: 'data_stat_cards:stat-cards'`.

Grid: 1 column by default, 2 when the block is at least 34rem wide, and the
chosen columns at 64em viewport and a 44rem-wide block (container queries).

1.3.0 classes: `dsc--corners-rounded|square` and `dsc--fa`, `dsc--fa-lib`,
`dsc--no-fa` on the section; `dsc__item--icon`, `dsc__badge`,
`dsc__badge--{color}`; `dsc__trend--up|down|flat`, `dsc__trend--good|bad|neutral`
(`dsc__trend--legacy` for 1.2.0 trend text), `dsc__chip`, `dsc__compare`,
`dsc__arrow` and the SVG fallback `dsc__icon`.

Linked cards add the classes `dsc__item--linked` (on the `li`),
`dsc__cardlink` (the card link), `dsc__label-text` and `dsc__go` (decorative
arrow). Hover/focus colours use `--dsc-link` and `--dsc-focus`.

## Uninstall

`drush pmu data_stat_cards` removes `data_stat_cards.settings`. Layout Builder
removes the module's blocks from defaults and overrides that depend on it
(core dependency handling); the card content is lost, so export anything you
need first.

## Known limits

- The builder has no live "Shown as" preview of the trend chip or icon (the
  mockup showed one); check the Layout Builder preview instead.
- Font Awesome icon names are checked for format only, not against the icon
  list; a misspelled name shows an empty badge where Font Awesome is loaded.

- Card links have no "open in a new tab" option (by design).
- Autocomplete suggests content (nodes) only; for other pages (views,
  taxonomy terms, search) type the path.

- The "looks abbreviated" hint in the builder shows after an AJAX action
  (Add/Move/Remove); after a failed save it shows in the Layout Builder preview
  instead.
- After an AJAX action, old validation messages stay at the top of the form
  until the next save.
- Two blocks with identical settings on one page get ids from the same seed;
  `Html::getUniqueId()` keeps them unique within one request, but cached
  blocks rendered separately could repeat. Change a heading to avoid it.

## Theme-independent colors and type (1.4.0)

<!-- theme-independent 1.4.0 -->
The component styles itself from MeckNC Colors and MeckNC Typography tokens
with literal fallbacks, so it looks the same on the meck theme, Olivero or
any other theme, and with meck_colors or meck_typography turned off.

- Card accent, icon color and section background pickers offer every visible
  MeckNC Colors group (County 2020, County 2027, Park and Rec), kept to
  colors that pass: accent 3:1 on the white card, icon 3:1 on its own badge
  tint, background 4.5:1 for every section text color.
- A palette pick is saved as its ref and printed as one inline variable on
  its own element (--dsc-accent on the card, --dsc-icon on the badge,
  --meck-block-bg on the section). Saved theme names render exactly as
  before (same classes).
- The section root resets --meck-block-primary (purple, or the section group
  primary inside a .meck-colors--{group} section), --meck-block-bg and
  --meck-block-highlight, so nested copies never inherit.
- Small text uses --meck-type-small-size (fallback 0.875rem).

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
