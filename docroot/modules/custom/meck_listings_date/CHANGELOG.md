# Changelog

## 1.1.1 – Dec. 5, 2026

- ListingSearch: refresh the Views results-cache key after adding keywords and sorts, so a
  cached unfiltered result is never served for a search.

## 1.1.0 – Dec. 5, 2026

- `ListingSearch` and the `meck_listings_date/search` library: the shared Figma listing search
  row (keywords, Search, Sort by, results count) used by Meck News Listing and Meck Events
  Listing. Keywords are plain text (tags stripped, 128 characters at most).
