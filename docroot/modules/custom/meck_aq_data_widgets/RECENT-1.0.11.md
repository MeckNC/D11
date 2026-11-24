# 1.0.11 — Recent AQI calendar + Highest Daily AQIs (maq_recent)

Block: `maq_recent` · "Recent AQI calendar and Highest Daily AQIs" · category **AQ Widgets**.

Live sources (same public requests as https://airquality.mecknc.gov/data/recent, server-side only):
- Calendar: `https://maps.mecklenburgcountync.gov/rest/v1/ws_aq_hdv.php?format=json`
- Day table: `.../ws_aq_attributequery.php` fixed table `highestdailyvalue`, fixed fields, `date='YYYY-MM-DD' order by airqualityindex desc`.
  The date is the only variable and must pass strict `Y-m-d` + checkdate + 2014-01-01..today (America/New_York).
- 5 s timeout, no redirects, size caps (4 MB index / 256 KB day), 15-min cache, 6-h stale fallback,
  shared 5-min failure backoff, lock. Invalid/blank AQI rows dropped; missing days show "No data" (never 0).
- Category from AQI number (Aqi::CATEGORIES); site/pollutant names from public helper.js mappings.
  Concentration is not displayed (feed supplies no units). All valid pollutant rows kept year-round; the source's
  obsolete legacy 02_O349 ozone-season filter is intentionally not carried over.
- Florence outage 2018-09-13..17 note retained. Default date = latest available date.
- URL `?aqr_date=YYYY-MM-DD` / `?aqr_month=YYYY-MM` work without JavaScript; js/recent.js swaps the
  instance in place, arrow keys move between days, a polite status announces the update.
- Selected day: aria-current="true" + "selected" in its name; today: "today" in its name (not aria-current).
- Day cells show AQI + category word (abbreviated on small screens: Good/Mod/USG/Unhlth/V Unh/Haz).
  All instances on a page share the same query parameter (same date).

## Import/export (portability)
Daily readings/calendar are live feeds and are **not** importable. The only maintained metadata is the
AQ station directory, which already has a reviewed importer: **location_exchange `aq_stations`**
(schema_version 1, preview + hash check before apply, `administer location exchange` permission, form CSRF,
no URLs to feeds, no SQL). maq_recent reads that same registry and tags each table row with
`data-station-id` (IDs preserved; alias `I-85 Equipment Dr` → `I-85 Equipment Drive`).
The maq_recent block form links to the same exchange page. No competing route was added.
- `exchange/aq-stations-bundled-export.json` — bundled 6-station registry in exchange format.
- `exchange/aq-stations-DESTRUCTIVE-empty-replacement.json` — ⚠ DESTRUCTIVE format reference: applying it
  empties the registry and removes all map pins. Do not apply. Apply is always a full replacement; see exchange/README.md.
Block settings (heading, heading level) travel with normal Drupal config / Layout Builder.
