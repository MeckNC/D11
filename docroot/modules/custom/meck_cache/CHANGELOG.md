# Changelog

## 1.0.0 – Dec. 14, 2026

- New. Homepages live at most 15 minutes; pages with a Meck News or Meck Events listing
  (also inside Meck Tabbed) live as long as the listing asks (15 minutes). Sets
  Cache-Control and Expires, so Varnish and Drupal's internal page cache both refresh.
- Works with Cache Control Override (contrib) and the 1-day page lifetime in Performance.
