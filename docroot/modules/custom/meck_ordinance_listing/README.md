# Ordinance Listing (meck_ordinance_listing)

A Layout Builder block that lists the **published Ordinance pages** on the
site with a keyword search, a Topic filter, a Sort, a result count, cards and
pagination. Built from the approved mockup (County Ordinances, Nov 10, 2026).

Add it in Layout Builder: **Add block > Mecklenburg Components > Ordinance
listing**.

## What visitors get

- **Search ordinances**: a labeled search box. Every word must appear in the
  ordinance title or its Summary (part of a word counts, not case sensitive).
  Matching words are highlighted with `<mark>`. Text is escaped first, so
  neither the content nor the search can add HTML.
- **Topic**: the Ordinance topics terms (published terms only). Hidden when
  there are none.
- **Sort**: Recently updated (default), A to Z, or Z to A (title, descending;
  `?sort=za`).
- **Apply** button for the filters (no auto-submit on change, WCAG 3.2.2), and
  **Clear search and filters** when anything is set.
- Count line in an `aria-live="polite"` region, for example
  `Showing 1 to 10 of 24 ordinances for "land" in Stormwater`.
- Cards: title link, Summary, topics, "Updated" date, and the number of
  articles (or sections when an ordinance has no articles).
- Pagination: the core pager (`?page=`), with USWDS-style markup in a
  `<nav aria-label="Pagination for ordinance results">`.
- Empty state with tips and a clear link.
- A plain GET form: every search, filter, sort and page has a shareable URL
  and works without JavaScript. The form, the pager links and **Clear search
  and filters** end in `#<block id>-results`, so without JavaScript the
  reloaded page lands on the results.
- With JavaScript (1.0.6, library `meck_ordinance_listing/listing`), Search,
  Apply, the pager and Clear fetch the same URL and replace only the results
  in place: no reload and no jump to the top. The address bar follows
  (`history.replaceState`), the count line announces the new count, Search
  and Apply keep focus where it was, a pager link moves focus to the results,
  and Clear moves it to the search box. If the request fails the browser
  just loads the URL. 1.0.15: a click on Search or Apply (the button, its
  icon or its label) always submits that listing; Enter in the search box
  is unchanged.

## Block settings

| Setting | Default |
| --- | --- |
| Title (optional) | Find an ordinance |
| Heading level | H2 (cards are one level below) |
| Display heading style | Same as the heading level (includes Hidden, screen readers only) |
| Highlight, Text align center | shared meck heading settings |
| No heading | off |
| Search box hint | Search by keyword or ordinance name. Matches are highlighted. |
| Ordinances per page | 24 (1 to 50; multiples of 3 such as 24, 36 or 48 fill the 3-column rows) |
| Default topic | All topics |

With a default topic, the Topic filter starts on that topic; choosing
All topics adds `?topic=` to the URL and shows everything.

Leave Title empty to keep the hidden name "Ordinance listing" on the
listing (no heading element). Check **No heading** for the same result
when a title is saved but should not print. The older "Hide heading
(screen readers still hear it)" checkbox is now the Hidden display
style; existing blocks keep that screen-reader-only heading.


## Fields it reads (Ordinance content type from meck_ordinance 1.1.6)

The content type is used as is. This module adds no fields and no config.

| Card part | Source |
| --- | --- |
| Title | node title |
| Summary | `field_ord_summary` (string, 200 characters) |
| Topic filter and topic names | `field_ord_tags` (taxonomy, vocabulary `ordinance_topics`) |
| Article count | `field_ord_sections` items with level `article`; falls back to level `section` |
| Updated date / Recently updated sort | node `changed` (date the page was last saved) |

There is **no department field and no "last amended" field** on the
Ordinance type, so the cards show topics where the mockup showed a
department, and the page "Updated" date where the mockup showed "Last
amended". If any of the fields above is removed, that part of the card or
filter is simply left out.

Only published ordinances the visitor may view are listed (`accessCheck`).
Card data is read with a few small queries, so the large Sections field is
never loaded for the listing.

## Caching

Cache tags `node_list:ordinance`, `taxonomy_term_list:ordinance_topics`,
`config:system.date`, `config:node.type.ordinance`; contexts `url.path`,
`url.query_args`, `user.node_grants:view`, `languages:language_content`.
Saving any ordinance or topic term refreshes the listing.

## Styling and accessibility

- Headings use the shared `meck_component_base/heading` library (declared
  dependency `meck_component_base:meck_component_base`); no heading CSS here.
- The component CSS (`components/ordinance-listing/ordinance-listing.css`,
  auto-attached Single Directory Component) styles the search, filters,
  cards and pager in County purple `#211746` and teal `#00768a`; text
  inherits Lato from the theme, card titles use Merriweather.
- Layout (1.0.1): the block sits in the theme's site container
  (`grid-container > grid-row grid-gap > grid-col`), so its width and side
  gutters match neighboring blocks; inside an existing `.grid-container` it
  adds no second gutter.
- Buttons (1.0.1): Search and Apply are the theme's filled red button,
  `usa-button usa-button--secondary`.
- Responsive: result cards in 3 equal-height columns from 64em, 2 from 40em,
  1 on phones; filter controls stack below 64em.
- Whole card is the link (1.0.10): the card title link stretches over the
  card (CSS `::after`), so a tap or click anywhere on a card opens the
  ordinance. Still one link per card, named by the title; focus shows on the
  card.
- Tap feedback (1.0.11): a tap or press tints and outlines only that card.
  No native tap highlight, and no focus ring on the results box or section
  after a tap or click; keyboard focus still rings the focused card.
- Selectable summary (1.0.12): with JavaScript on, a mouse drag over a card
  summary selects its text and does not open the card; a plain click or
  tap on the summary still opens it.
- WCAG 2.2 AA: every control has a visible label, focus is a 4px
  `#2491ff` outline, all text passes 4.5:1, the listing is a named
  `<section>`, the form is `role="search"`, the current page has
  `aria-current="page"`, targets are at least 24px, and `<mark>` uses system
  colors in forced-colors mode.

## Limits

- Two or more listings on one page each get their own HTML ids (1.0.13;
  from the Layout Builder component UUID or the block entity id), but they
  share the core pager element 0 and the `q`, `topic` and `sort` query
  keys. With JavaScript, a search in one listing updates only that
  listing; a page loaded with those keys in the address applies them to
  every listing. 1.0.14 also writes that placement id into a runtime
  block configuration key and only calls `setInstanceId()` when it exists,
  so a stale PHP opcache cannot 500 the page; if neither is set the id
  falls back to `Html::getUniqueId()`.
- The card summary can be selected (1.0.12), so on the summary: right
  click shows the text menu (no "Open link in new tab" or "Copy link";
  use the title), the pointer is a text cursor, a double click opens the
  card instead of selecting a word, and a drag must start on the text, not
  in the space between lines. Middle click opens a new tab (1.0.13).
- Search is a database `LIKE` on title and Summary, not the section text
  (the meck_ordinance search page covers full text).

## Card top bar color (1.0.9)

The block form's **Card top bar color** picks the color of the top bar on
each ordinance card in the Ordinance listing block from the MeckNC Colors
palette. It starts on the color the bar has always had (teal); colors under
3:1 against white are refused.

## Theme-independent colors and type (1.1.0)

<!-- theme-independent 1.1.0 -->
The component styles itself from MeckNC Colors and MeckNC Typography tokens
with literal fallbacks, so it looks the same on the meck theme, Olivero or
any other theme, and with meck_colors or meck_typography turned off.

- The card top bar picker offers every visible palette group (3:1 checks
  unchanged); a palette pick prints its inline bar variable from the palette
  token with its hex fallback.
- The root .meck-ol resets the block roles; the default purple/teal
  (heading, default teal card bar) follow a .meck-colors--{group} section.
- The root also resets `--meck-ol-bar: initial`, so a nested copy never
  inherits a parent's card bar color.

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
