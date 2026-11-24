# AQ Data Widgets 1.0.2 — functioning native blocks, accessibility verification pending

Five independent Layout Builder blocks under **AQ Widgets**, Drupal ^10.3 || ^11. No iframe, remote
executable widget scripts, keys, new account or paid provider. Existing homepage `meck_air_quality`1.0.3
is untouched. Read PROVENANCE.md for exact public sources and station-coordinate matches.

## Working by default
- `maq_current`: county AQI, per-instance Bar(default)/Dial, full number/category/pollutant text.
- `maq_stations`: current county monitoring readings, semantic desktop table/mobile labelled lists.
- `maq_weather`: existing exact Garinger hourly request; six metric groups, instrument flags, zero
  rainfall and16-point wind plus degrees. Source timestamp shown as supplied, timezone not supplied.
- `maq_camera`: actual current county JPEG, actual good-conditions/landmark references, fixed-scene
  description, transcribed landmark names/distances, manual refresh/error/status. No approval gate.
- `maq_map`: six official EPA AQS station locations on the real Census Mecklenburg County outline;
  current readings plus unavailable states, keyboard zoom/pan/reset, native Locate buttons and Escape,
  equivalent full station list, noncolor marker numbers matched to list. No street tiles or EPA iframe.

The map displays the highest available AQI across reported pollutants at a station (including NO2 where
reported), not interpolated contours. Exact per-pollutant values remain in the list and selected-station
status. University Meadows is shown even when its reading is absent. Unknown new stations remain in
list without guessed coordinates. County geography is generalized reference, not legal/surveying data.

## Install/upgrade on MikeT IDE TEST only
Replace only `docroot/modules/custom/meck_aq_data_widgets` (or standard `web/modules/custom`).
For existing1.0.1 installation: **`drush cr`**, then refresh node525 `/aq-data`.
No config import, layout resave, key entry, registry entry, camera approval, uninstall or migrations.
For a new install: `drush en meck_aq_data_widgets -y && drush cr`, then place each independent block in
Layout Builder. Block title off because each renders its own heading. Heading H2–H4; Current block
Display style Bar/Dial. Keep unrelated homepage modules/settings intact.
Parent handles actual IDE changes and tests; no production deployment included.

## Data safety and caching
Feed queries are fixed to the original public /data county requests; TLS verified, redirects off,
3s connect/5s total timeout,256KB cap, identified application User-Agent. Backend cache15min,
failure backoff5min, last-good≤6h explicitly marked potentially stale. Errors don't expose exception
URLs. No arbitrary URLs or query builder/admin SQL. Missing/sentinel never becomes zero or Good.
No fetch time substituted for observation time. County Date without zone stays explicitly unzoned.
Pages containing blocks opt out of Drupal page/render caching so values and editorial equivalence
expiry cannot freeze indefinitely. Backend feed caching still applies; real Acquia performance testing
remains. No automatic polling/carousel; reload subject to feed cache. Image refresh does not claim
new source capture, and timeout restores its control.

## Optional trusted runtime overrides (not required)
`$settings['meck_aq_data_widgets.stations']`: validated additional/replacement records with exact source
`id`,lat,lon,datum=WGS84,source=https provenance,verified=true. Defaults include authoritative six-station
registry. Invalid records ignored. Overrides do not create fetch targets. Keep aliases/provenance reviewed.
`$settings['meck_aq_data_widgets.camera']`: optional approved, nonexpired current textual assessment
(`approved`, `equivalent`, `equivalent_source`, `equivalent_valid_until` Unix expiry). Without this, real
images remain functional with an explicit statement that current visibility text is unavailable.
Old approved=false/expired camera gate no longer hides images. Old weather_contract settings are unused.

## Important accessibility limitation
The camera's fixed-scene/landmark description is NOT a complete textual equivalent of changing
atmospheric visibility. The UI says a current textual assessment is unavailable. No machine inference,
false visibility claim, fabricated freshness or blanket WCAG2.2AA certification. A reliable current
text equivalent remains necessary if changing conditions convey essential information.
Manual screen-reader/touch/zoom/actual-theme/sticky-header and image-equivalent review remain.

## Tests
`DRUPAL_ROOT=/path/to/drupal php tests/run.php`; `node tests/js.mjs`. See TESTING.md.
Frozen older artifacts retained. Rollback by restoring previous module directory and `drush cr` (but
previous versions deliberately gated camera/map). Do not uninstall during upgrades.

## Theme-independent colors and type (1.0.16)

<!-- theme-independent 1.0.16 -->
The component styles itself from MeckNC Colors and MeckNC Typography tokens
with literal fallbacks, so it looks the same on the meck theme, Olivero or
any other theme, and with meck_colors or meck_typography turned off.

- Small text and the month heading use --meck-type-small-size /
  --meck-type-paragraph-size with the old literals as fallbacks. EPA AQI
  colors are unchanged.

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
