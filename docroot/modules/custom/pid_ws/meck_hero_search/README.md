# Hero search (meck_hero_search) 1.6.0

A homepage hero: heading, optional intro, a real site search form, editor-approved
"Popular searches" pills and an optional feature card on the right. Layout Builder /
Block layout block **Hero search** (category Mecklenburg Components), rendered by the
SDC `meck_hero_search:hero-search`.

Requires: Drupal 10.3+ or 11, media, image, **meck_component_base 1.5.7+**, **meck_colors 1.0.2+**,
**meck_keys 1.0.0+**. Optional: **Search suggest** (`meck_search_suggest` 1.0.0) for autosuggest and
SearchStax popular searches (1.4.0).

## Editor fields
- **Design and background photo** (1.6.0): **Photo** (default for new blocks) is a full-width
  photo under a Meck color tint with white text, an accent bar and a curved wave at the bottom.
  **Classic** is the flat background with dark text (every block saved before 1.6.0, by update
  10005). For Photo, choose the **background photo** (Meck media picker, Acquia DAM tab first,
  saved by UUID, decorative), **Keep in view when cropped** (center, left, right, top, bottom)
  and **Curved edge (wave)** (on or off).
- **Heading and intro**: heading (required), heading level H1-H6 (default H1), intro (optional).
- **Search box**: label (default "Search mecknc.gov", always visible), placeholder, button text
  (default "Search"), results page (default `/search`) and parameter (default `keyword`).
  The form is `<form role="search" method="get">`, so a search lands on `/search?keyword=...`.
- **Popular searches**: heading (default "Popular searches", level default H2), 0-8 pills.
  Each pill is a label plus either a search term or a direct link. Drag to reorder, tick Remove.
- **Which pills to show** (1.2.0): **Pick pills by hand** (default) shows only the pills in the
  table. **Top N automatic** shows the N (4-12, default 8) most searched terms for the block's
  time range, refreshed nightly, with no approval; dismissed suggestions, terms with no searches
  in the range and terms that look like personal data (an e-mail address or 6+ digits) never
  show. Hand-picked pills are kept for switching back.
- **Sort pills** (1.2.0, hand-picked pills): **My order** (default) or **Most popular first**
  (re-sorted on the page by searches in the time range, nightly; the saved order is kept, pills
  with no search data stay in your order after the others).
- **Time range for search counts** (1.2.0): site default, 7, 30, 90, 365 days or custom 1-730,
  saved with the block and refreshed nightly. **Re-rank suggestions for this range** asks Google
  Analytics now (AJAX; counts only, nothing saved; 10 per editor per hour). The block form only
  says whether Google Analytics is connected, with a link to the settings page; the key is never
  in the block form or block config.
- **Suggested pills**: suggestions from connected sources or imported top searches, with counts
  for the block's range. On "Pick pills by hand" they are never shown on a page until an editor
  ticks Approve in the block form and saves. Dismiss hides one for every block (and from every
  Top N block at once).
- **Colors** (Meck color pickers, MeckNC palette only):
  - **Popular searches capsules** (default County 2020 Teal #00768A, white text) and
    **Search button** (default County 2027 Light Orange #DF663D, black text; also the
    photo design's accent bar). Text under 4.5:1 is blocked; the button must be 3:1 against
    the white search bar.
  - Classic: **Background** (default warm neutral #EFEEED). Pills must be 3:1 against it.
  - Photo, **Photo tint**: **Tint color** under the text (default County 2027 Navy; only
    colors where white text passes 4.5:1 at the tint's least opacity over a white photo are
    offered) and **Tint fade color** (default County 2027 Teal; right edge on wide screens,
    bottom on phones; no text on it).
  - Photo, **Wave**: **Wave color** (default Light Turquoise #4DA7B4), **Wave fade color**
    (default Light Turquoise 200 #94CAD2) and **Color under the wave** (default White;
    match the next section, the feature card sits on it on phones).
- **Feature card** (optional): image from the shared media picker (alt text required: the image's
  own alt or block-only alt), tag + tag color, heading + level (default H2), body, button text,
  link and color (default orange), contrast-checked against the white card. Classic: stacks under the
  search below 64em. Photo: beside the search from 56.25em (900px), over the wave; under the
  wave below that, sideways from 37.5em (600px). Default tag for new blocks: "Featured story"
  (a star icon in the photo design).
- A heading level warning appears when a sub-heading is a higher level than the main heading.
- "Watch how to update this component" plays `howto/meck_hero_search.mp4` (captions + transcript).

## Suggestions (Configuration > Search and metadata > Hero search suggestions)
`/admin/config/mecknc/hero-search` (permission "Manage Hero search pill suggestions").
Sources are tagged services (`meck_hero_search.suggestion_source`).

### Google Analytics (GA4) site search (1.1.0)
- **Google Analytics connection** (1.3.0): the JSON key of a Google Cloud service account that has
  Viewer access to the GA4 property is entered on **Configuration > Meck Components > Keys and
  settings** (`/admin/config/meck-components/keys`, module `meck_keys`), store id
  `meck_hero_search.ga4_key`. It is write-only, kept in the Meck keys store (database key/value),
  never in configuration, code or the repository, and never shown again. This page keeps the GA4
  Property ID, **Save connection** / **Test connection**, and only says "Key saved" plus the last
  4 characters of `client_email`, with a link to Keys and settings. If the Key module is installed
  and has a key `meck_hero_search_ga4`, that key is used instead. Database dumps contain the key:
  treat DB dumps as secret. Update 10001 moves a key saved by 1.1.0-1.2.0 (State) there.
- The site paste is the only way a key gets in: the module does not create Google keys. It signs
  a short-lived OAuth assertion with the pasted key to ask Google for a read-only
  (`analytics.readonly`) access token, kept in memory for that request only.
- Report: Data API `runReport`, dimension `searchTerm`, metric `eventCount`, filter
  `eventName = view_search_results`, top 25 after merging. Duplicates are merged (trimmed,
  case-insensitive: "Jobs", "jobs", "Careers " / "careers"), counts summed, the most common
  spelling shown. `(not set)` / `(other)` are skipped.
- **Time range for suggestions**: 7, 30 (default), 90 or 365 days, or a custom number from 1 to
  730. **Re-rank suggestions for this range** asks Google live for exactly that range (GA4
  `dateRanges` `NdaysAgo` to `yesterday`; real counts, not a scaled cache) and shows the counts and
  the dates used ("last 90 days, Aug 18, 2026 to Nov 15, 2026"). **Save as the nightly default**
  sets the range the nightly refresh uses (initial default 30).
- **Nightly refresh** (cron, once per night after 1 AM site time) re-ranks suggestions for each
  range saved in a Hero search block (1.2.0; at most 4, dropped after 180 days unused), then the
  saved default. Saved pills never change; blocks on "Most popular first" or "Top N automatic"
  show the new counts (cache tag `meck_hero_search_suggestions`). Blocks on "My order" with
  hand-picked pills never read the suggestion store.
- Errors are plain words (no key text): can't reach Google, key not accepted, property access
  refused (add the service account as a Viewer in GA4 Admin > Property access management), bad
  Property ID, quota.
- Settings live in State (`meck_hero_search.ga4_settings`), so config import/export never
  touches them. Uninstall deletes them and the key in the Meck keys store.

### SearchStax popular searches (1.4.0)
- Read through Search suggest (`meck_search_suggest.popular`), which calls the SearchStax Popular
  Search API with the entries on **Keys and settings**, group "Site search (SearchStax)." Without
  Search suggest, or without those entries, the source is **Not connected**.
- The block form's **Suggested pills** shows two lists: "Google Analytics (GA4) top searches"
  (always) and "SearchStax popular searches" (only when the latest fetch worked and is under 7
  days old; otherwise "SearchStax popular searches are unavailable right now."). Rows read
  "term (1,234)". Editors approve by hand, as before; nothing is approved automatically.
- The SearchStax list is never merged into the GA4 rows or counts. Top N automatic stays GA4 only.

**Import top searches** keeps working as the fallback: paste terms or a GA / SearchStax CSV export.

## Search box suggestions (1.4.0)
The input carries `data-meck-suggest`. With Search suggest on and a usable auto-suggest endpoint
for this environment, the shared combobox (ARIA 1.2, list autocomplete) shows up to 8 suggestions
under the search box; choosing one submits `/search?keyword=<term>`. The browser calls only
`/meck-search/suggest` on this site. Without JavaScript or without the entries, the form is the
same as 1.3.2.

## No layout shift
The hero reserves its height, the card image box is a fixed 16:9, the suggestion list (1.4.0)
sits out of the page flow, and a
metric-matched local fallback for Lato keeps pills from re-wrapping when the web font arrives.

## Tests
`tests/src/Unit` (colors, data, range, merge, 1.2.0 pills/sort/Top N/defaults) and
`tests/src/Kernel` (render, store, GA4 with a mocked Google API: request, merge, re-rank, cron
never touching saved pills, errors, write-only key, range picker; 1.2.0: per-range counts and
cache tag, sort modes, Top N 4-12 with dismissed never shown, nightly block ranges, block-form
re-rank with flood limit, upgrade defaults; 1.4.0: `SearchStaxListKernelTest`, two lists,
one pill per term, GA4 rows untouched, unavailable note, no Search suggest). Box e2e: Playwright +
axe against a mock Google server.
