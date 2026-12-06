# Changelog

## 1.7.1 – Dec. 6, 2026

- Every site sends its searches through SearchStax Site Search (update 10107; County already
  did). Ranking, synonyms, promotions and spellcheck now come from the Site Search app.
  Keywords, filters, sorts and paging still come from Drupal.

## 1.7.0 – Dec. 5, 2026

- Site search ranks Title matches 8 times and Summary matches 3 times as high as body text
  (update 10106; query-time boosts, nothing reindexed). "property tax" put niche pages first.
- Duplicate results (the same page indexed by more than one site) show once.
- Clearer no-results text.

## 1.6.0 – Dec. 5, 2026

- **Department sites get only their County News stories and Calendar events.** On a site
  other than County, County News and Calendar, news and events listings show County News /
  Calendar items only when tagged with the site's department (Meck Regions) or the block's
  **Departments** (index field `departments_uuid`); the site's own items always show. County
  still shows every County News story and Calendar event. Before, department sites showed all
  of them. Falls back to the old rule where the index has no departments yet.
- `SiteScope::departmentOptions()`: the shared Department list for the blocks, programs indented.
