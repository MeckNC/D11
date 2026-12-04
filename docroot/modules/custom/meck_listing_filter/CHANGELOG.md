# Changelog

## 1.3.3 – Dec. 3, 2026

- Popular list: ranked only from pages of the listing's content type (parks: contentType meck_park from the Meck dataLayer). No fallback to other pages when GA4 has no contentType dimension; the refresh reports the error and Override analytics is the way to show a list.

## 1.3.2 – Dec. 3, 2026

- Historic properties: the Region filter is labeled Location (Explorer and filter page).
- Filter page Clear All and Apply buttons are smaller.

## 1.3.1 – Dec. 3, 2026

- Explorer default headings capitalize every word ("Historic Property Explorer", "Popular Historic Properties").

## 1.3.0 – Dec. 3, 2026

- Explorer "Popular" list is set up in the component (Layout Builder), on the site that shows it:
  - How many to show (1-24), Columns (1-4; items split evenly top to bottom, one column on phones), and Most viewed over 7, 30 or 90 days.
  - Ranking asks this site's Google Analytics only for pages of the listing's content type (Park pages: contentType meck_park, pushed by Meck dataLayer and registered in GA4 as customEvent:contentType). When the property has no contentType dimension yet, it ranks every page and matches them to the list as before. Re-ranked once a day per period (cron).
  - "Override analytics": pick the items yourself in an autocomplete (type a name, pick it; shown in that order; unpublished picks are skipped).
- The site-wide pins and hides (Appearance > Meck Listing Filter) still apply to the analytics list.

## 1.2.1 – Dec. 3, 2026

- Park and Historic Property Explorer: Keyword is the same width as the other filters (it took double), and Apply is only as wide as its text, so Keyword and three filters fit one row.
- Shorter placeholders: "Search parks" and "Any park type" / "Any amenities" (were "Type to search parks", "Type to search for park type").

## 1.1.1 – Dec. 1, 2026

- Depends on meck_component_base, so its blocks get the 1rem side gutter
  on phones in a full-width section, like the other Meck components.

## 1.1.0

- Historic properties: a **Neighborhood** filter (this site's Meck Historic
  Property pages), after Region and Property type.
- A listing can mark a filter group as starting closed (Neighborhood does).
  It applies until the block's settings form is saved; after that,
  "Groups that start closed" decides, as before.

## 1.0.0

- First version: the Meck Listing Filter block (Figma Services Search and
  Park Search layouts) for filtering one list (services, historic
  properties; parks to come). Not a whole-site search: "Showing 1 - 10 of
  36 services", "Filter by name or keyword", and a "Search the whole site"
  link when nothing matches.
- Results from saved copies of the index, refreshed on a schedule
  (Appearance > Meck Listing Filter), synonyms, `drush
  meck-listing-filter:refresh`.
- Keyword box suggestions (names, filter options, synonyms) from the saved
  copy, matched in the browser.
- Parks (Meck Park, parkandrec) and historic properties on hl read from the
  site's own content, rebuilt as soon as one is saved; amenity icons in the
  filters, cards and suggestions.
- Facilities list (one per building), also used by Meck Service Locations.
- Meck Listing Explorer block (Figma "Park Explorer"): Keyword, dropdowns,
  type-to-search Amenities, Apply opens the filter page; Popular list from
  Google Analytics page views (the Hero search's GA4 key), with pins and
  hides, re-ranked daily.
- Synonyms also accept the SearchStax (Solr) format.
