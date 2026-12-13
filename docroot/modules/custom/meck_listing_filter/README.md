# Meck Listing Filter

Listing filters for services, historic properties and parks: they narrow
one list, they do not search the whole site (that stays at /search). Built
from the
Figma designs ("Services Search" in Final Meck Design Files, "Park Search"
in Park and Rec Figma CN). See `docs/search-and-content-plan.md`.

## What editors get

Place the **Meck Listing Filter** block (Mecklenburg Components) and choose
what it lists:

| Listing | Needs | Facets | Cards |
|---|---|---|---|
| Services | Meck Services Cards | Department, Facility, Audience, Category | Wide (image left) |
| Historic properties | Meck Historic Property Cards | Region, Property type | Two columns, no icons |
| Parks | (Park type, coming) | Region, Amenities | Two columns, amenity icons |
| Facilities | Meck Facility Listing | Category, Region, Amenities | Grid or list |

Block settings: filters heading, results per page, options shown before
"Show more", groups that start closed, group labels, and the Meck Buttons
tone (Navy for services, Green for parks).

## How filtering works

- Wording says what it is: "Filter by name or keyword", "Showing 1 - 10
  of 36 services". When nothing matches, a link offers "Search the whole
  site for …" (/search?keyword=…, set in `meck_listing_filter.settings`
  site_search); only that click can cause a SearchStax query.

- The form is a plain GET form: nothing changes until **Apply** is pressed;
  **Clear All** (gray and disabled until something is ticked or typed)
  opens the list unfiltered. Every filter is a normal address
  (`?keys=…&f[department][]=public-health&sort=az&page=1`).
- Ticked options in one group widen the results; groups narrow each other.
  Counts in a group ignore that group's own ticks.
- Keywords must all match (title, summary, facet labels, extra text); title
  matches rank first. Synonyms are set in Appearance > Meck Listing Filter.
- Sort: Relevance (with keywords), A to Z, Z to A. Ten results per page.

## Suggestions as you type

The Keyword box suggests, after two letters:

- names (a service, property or park): picking one opens its page;
- filter options (a department, a region, an amenity): picking one ticks
  that box, and the results change when Apply is pressed;
- synonyms: picking one fills the Keyword box.

The list comes from the saved copy (`/meck-listing-filter/suggestions/
{source}`, public, cached until the copy or synonyms change), is loaded once
when the box is first used, and is matched in the browser. Typing never
queries SearchStax. It is an ARIA combobox: arrow keys, Enter and Escape.

## No SearchStax queries from visitors

Each listing works on a saved copy of the search index (key/value storage,
so clearing caches never forces a query). The copy is rebuilt:

- by cron, when due: by default every hour from 8am to 6pm Eastern, Monday
  to Friday (Appearance > Meck Listing Filter);
- with **Refresh … now** on that page;
- with `drush meck-listing-filter:refresh [source]`.

A failed rebuild, or an index answering with nothing, keeps the last good
copy. A listing with no copy yet builds one on first view (once).

## Adding a listing

Implement `ListingSourceInterface` and tag the service
`meck_listing_filter.source`. Sources never mix content types.
