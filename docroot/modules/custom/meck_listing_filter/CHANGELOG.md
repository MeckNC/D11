# Changelog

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
