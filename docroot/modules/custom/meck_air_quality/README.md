# Meck Air Quality (meck_air_quality) 1.0.3

Layout Builder block "Air quality" (category **AQ Widgets**) that replaces the legacy
homepage widget (jQuery 1.11.2 + XDate + blog.mecknc.gov scripts). Drupal ^10.3 || ^11. No contrib
dependencies, no composer changes, no external JS/CSS.

## What it shows
- **Current AQI** – highest valid ozone/PM2.5 row from the county feed: number, category text badge, main pollutant.
  An "Observed …" time appears only if the source row carries a timestamp with an explicit zone; it is
  shown in Eastern (EST/EDT). The fixed county query currently returns no timestamp, so none is shown.
  Fetch time and browser clock are never used as observation time.
- **Forecast cards** – ozone and PM2.5 for the next two forecast dates (DateForecast compared with the
  current America/New_York date): "Today · Nov. 6", "Tomorrow · Nov. 7"; other dates use the weekday.
- Native link "View all air quality data" → https://airquality.mecknc.gov/data.
- Missing/failed data → per-card "unavailable" text. Last good data up to 6 h old is shown with
  "may be out of date". No sample data is ever rendered.

## Data sources (fixed, allowlisted, server-side)
| Panel | Endpoint | Auth |
|---|---|---|
| Current | `https://maps.mecklenburgcountync.gov/rest/v1/ws_aq_attributequery.php` (exact legacy read-only query) | none |
| Forecast | `https://www.airnowapi.org/aq/forecast/current/` (ZIP from settings) | **private AirNow API key** |

HTTPS with TLS verification, 3 s connect / 5 s total timeout, no redirects, 256 KB cap. Data cached
15 min (cache.default), stale fallback 6 h, 5 min backoff after a failure. Keys are redacted from logs.

## AirNow API key (required for forecasts)
The key published in the legacy public script is **not** used and must not be reused; request a key
at https://docs.airnowapi.org/account/request/ (free account). Configure ONE of (first found wins):
1. `settings.php` (recommended, e.g. Acquia secrets file):
   `$settings['meck_air_quality.airnow_api_key'] = getenv('MECK_AIRNOW_API_KEY') ?: '';`
2. Environment variable `MECK_AIRNOW_API_KEY`.
3. Admin form `/admin/config/services/meck-air-quality` (write-only; stored in State, not exported config).
Without a key the forecast card says "Forecast unavailable".

## Install (test site)
1. Upload/extract so the path is `docroot/modules/custom/meck_air_quality` (Acquia) or `web/modules/custom/…`.
2. `drush en meck_air_quality -y && drush cr`
3. Optional: set the key (above) and ZIP (default 28202) at `/admin/config/services/meck-air-quality`.
4. Layout Builder → Add block → AQ Widgets → **Air quality**. Set heading (default
   "Air Quality Data") and heading level to fit the page outline; "Display title" stays off (the block
   renders its own heading). Save layout.
5. Remove or disable the old block that contains `aqiwidget` / `aqi-widget.js`, otherwise both appear and
   the old one still loads jQuery 1.11.2 and the exposed key. See `placement-plan.json`.
Uninstall: `drush pmu meck_air_quality` (removes its config; State key: `drush state:delete meck_air_quality.airnow_api_key`).

## Accessibility notes (not a WCAG conformance claim)
Real headings (configurable level), native link with visible focus, category always as text (colour dot is
decorative), badge contrast ≥ 4.5:1 for all 6 categories (tests), no fixed heights, single column below
48rem, no animation, no aria-live/focus changes. The optional refresh script swaps escaped server markup
once after load and skips if focus is inside.

## Caching caveat
Drupal Internal Page Cache ignores block max-age, so anonymous pages may hold old markup; the optional
"Quietly refresh" behaviour (on by default) fetches `/meck-air-quality/panel/{level}` (public, max-age 300,
no keys, served from the module's data cache) to keep readings current.

## Tests
`php tests/run.php` (set `DRUPAL_ROOT` to a Drupal codebase for the fetcher tests) and
`node tests/js/widget.test.mjs`. See TESTING.md.

## Upgrade 1.0.0 → 1.0.3 (code-only)
Replace only the `meck_air_quality` module directory with this release, then run `drush cr`.
Do NOT uninstall, run migrations, change settings, or resave layouts. Existing block instances keep
their plugin ID and configuration. Only new/add-block picker grouping changes to **AQ Widgets**.
No visible AQ Widgets heading is added to the page.

## Upgrade 1.0.1 → 1.0.3 (forecast endpoint compatibility)
Replace only the module directory. Preserve settings.php/environment and private State key.
Do not uninstall or resave layouts. Then run:
```sh
drush php:eval '\Drupal::cache("default")->delete("meck_air_quality:forecast:28202"); \Drupal::cache("default")->delete("meck_air_quality:forecast:28202:backoff");'
drush cr
```
The targeted deletes clear only this ZIP's forecast data/backoff. `drush cr` rebuilds
Drupal render/container caches so the new code and rendered output are used. It does not delete State.
The replacement endpoint is `/aq/forecast/current/`; `/aq/forecast/zipCode/` retired October 1, 2026.
Current responses can omit a pollutant; its row reads “Forecast not provided”, without an invented AQI/category.

## Upgrade 1.0.2 → 1.0.3
Code-only module directory replacement, then `drush cr`. No uninstall, migrations, key re-entry or
layout resave. Private key State/settings and saved block configuration remain unchanged.
Mobile cards use smaller padding/gaps and aligned three-column rows; long category text wraps.
Missing pollutant rows explicitly read “Forecast not provided”; whole-feed failure still shows
“Forecast unavailable”. No observation timestamp is substituted. Desktop spacing is unchanged.
