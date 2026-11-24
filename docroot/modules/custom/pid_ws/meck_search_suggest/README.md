# Search suggest (meck_search_suggest) 1.0.1

Shared site search suggestions for Meck components. One combobox widget and one Drupal route,
used by Hero search, header search and the `/search` Views exposed form. Also gives Hero search a list of
SearchStax popular searches and turns on SearchStax search tracking.

Requires: Drupal 10.3+ or 11, **meck_keys 1.0.0+**, **searchstax 1.12+**, **search_api_solr**.
No config, no schema, no update hooks. `drush cex` shows no change from this module.

## Keys and settings
Configuration > Meck Components > **Keys and settings** (`/admin/config/meck-components/keys`),
group **Site search (SearchStax)**. Values live in the Meck keys store, never in config or code.
Secrets are write-only (Set / Not set). Saving the page takes effect without `drush cr`.

| Store id | Label | Type |
|---|---|---|
| `meck_search_suggest.autosuggest_endpoint_dev` / `_stage` / `_prod` | SearchStax auto-suggest endpoint (Dev / Stage / Prod) | plain, per env |
| `meck_search_suggest.autosuggest_token_dev` / `_stage` / `_prod` | SearchStax read-only search token (Dev / Stage / Prod) | secret, optional, per env |
| `meck_search_suggest.tracking_key_dev` / `_stage` / `_prod` | SearchStax search tracking key (Dev / Stage / Prod) | secret, per env |
| `meck_search_suggest.popular_api_url` | SearchStax Popular Search API URL | plain, shared |
| `meck_search_suggest.popular_app_id` | SearchStax app ID for popular searches | plain, shared |
| `meck_search_suggest.popular_api_key` | SearchStax Popular Search API key | secret, shared |

- The environment comes from the same `EnvironmentDetector::getEnvironments()` call
  `global.settings.php` uses. Local, the Acquia IDE and anything that is not dev, stage or prod
  read the `_dev` entries. A prod value copied to dev by a database copy is never used on dev.
- Checks (messages never repeat the value): endpoints https on `*.searchstax.com` ending in
  `/emsuggest`; popular URL https on searchstax.com; app ID digits only.
- Autosuggest assets are attached when the environment has usable autosuggest settings.

## Autosuggest
- `GET /meck-search/suggest?q=<text>` returns `{"q": "...", "suggestions": ["...", ...]}`.
  Input is trimmed, spaces collapsed, control characters dropped, cut to 128 characters; under 2
  characters returns an empty list without calling SearchStax. Terms are plain text, de-duplicated,
  at most 100 characters, at most 8.
- Auth: the env's read-only token, when set, goes in the `Authorization: Token` header. Without
  it, the env's SearchStax server connector is used when that server is on (as the contrib
  suggester does). The searchstax server `update_token` is never read by this module.
- Cache: context `url.query_args:q`, tag `meck_search_suggest:autosuggest`, 900 s public
  (also `Expires` for the page cache); empty answer or failure 60 s. No usable endpoint: empty list,
  900 s, and the library is not attached.
- Flood: event `meck_search_suggest.suggest`, 15 per 10 s per client IP (only cache misses reach
  PHP). Over the limit: 429, empty list, `Retry-After: 10`, not cached. `Env::FLOOD` turns the
  check off per environment if the load balancer hides visitor IPs (lock R5).
- Upstream timeout 2 s. Failures are silent for visitors; one warning an hour at most, naming the
  environment and HTTP status only.

## The combobox (`meck_search_suggest/combobox`)
The module attaches the library on Drupal pages when autosuggest is usable and marks the existing
`keyword` field on the search View displays with path `search`. The header and other hosts can
mark their inputs with `data-meck-suggest`. Hosts can also merge the service's existing
`attachments()` result into their render arrays (`attached` into `#attached`, `tags` into
`#cache` tags). ARIA 1.2 combobox, list autocomplete, no automatic
selection: Down / Up / Alt+Down / Enter / Esc / Tab, a polite status message with the count,
focus stays in the input. Colors are `--mss-*` variables with Meck Colors fallbacks.
No roles or extra markup without JavaScript; the form submits as it would without the script.

## SearchStax popular searches (`meck_search_suggest.popular`)
Calls the Popular Search API (URL, app ID and key above; `{app_id}` in the URL is replaced, or the
app ID is added as `app_id=`), all county sites, 5 s timeout, at most one call an hour, none for
24 hours after a 401 or 403. Called from Hero search's nightly cron and its Get suggestions /
Re-rank buttons. State `meck_search_suggest.popular` keeps the status, time and, when ok, terms
with view counts; saving invalidates `meck_search_suggest:popular` and
`meck_hero_search_suggestions`. "Available" means the latest fetch worked and is under 7 days old.

## Tracking
Runtime config override of `searchstax.settings` (nothing exported): when the env's tracking key
is set, `analytics_key` gets it and `eu_cookie_compliance.enabled` is FALSE, so the contrib's own
tracking script runs on search results pages for every visitor. Blank key: no override, no
tracking. The tracking key is the only entry that reaches the browser (the contrib script needs
it by design).

## Tests
`tests/src/Unit` (input and output cleaning, emsuggest parsing, popular parsing, the 12 entries
and their checks) and `tests/src/Kernel` (install, Keys and settings entries, route with empty
keys, mocked upstream, failures, flood, tracking override, popular 403 and ok). All values in
tests are random strings made at run time.
