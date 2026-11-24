# Changelog

## 1.0.2 – Nov. 24, 2026

- The SearchStax tracking override reads the environment value from `$settings['meck_keys']` (meck_keys 1.1.0) before the site database, the same as every other Meck key.

## 1.0.1 – Nov. 23, 2026

- Attach the shared combobox from this module when SearchStax autosuggest is usable.
- Use the same combobox on the existing keyword field in the `/search` Views exposed form.

## 1.0.0 – Nov. 22, 2026

First version (Search hero to SearchStax, feature lock FINAL, Nov. 22, 2026).

- Route `meck_search_suggest.suggest`: `GET /meck-search/suggest?q=<text>`, open to everyone,
  JSON only, noindex, no session. Calls SearchStax auto-suggest on the server and returns up to 8
  plain-text terms. Cached by `q` (15 minutes; 60 seconds for an empty or failed answer), flood
  limited to 15 cache-missing requests per 10 seconds per IP (429, empty list, Retry-After: 10).
- Library `meck_search_suggest/combobox`: an ARIA 1.2 combobox for any input marked
  `data-meck-suggest` (Hero search 1.4.0 now, the header search later).
- Service `meck_search_suggest.popular`: SearchStax popular searches for Hero search pill
  suggestions, a separate list with view counts (State `meck_search_suggest.popular`).
- Config override of `searchstax.settings` at runtime only: SearchStax search tracking for every
  visitor when the environment's tracking key is set.
- 12 entries on Configuration > Meck Components > Keys and settings, group "Site search
  (SearchStax)." With none entered, the site behaves exactly as before.
- No config, schema or update hooks.
