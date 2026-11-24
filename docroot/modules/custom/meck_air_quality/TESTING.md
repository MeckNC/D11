# Test summary – meck_air_quality 1.0.3 (2026-11-06, box-local; not run on the IDE)

| Suite | Command | Result |
|---|---|---|
| PHP unit/fixture (Aqi, Normalizer, Endpoints, Redactor, Fetcher w/ Guzzle MockHandler) | `DRUPAL_ROOT=/path/to/drupal php tests/run.php` | 35 passed, 0 failed |
| JS behaviour (multi-instance, once, single request per URL, focus guard, bad payload, offline) | `node tests/js/widget.test.mjs` | 4 passed |
| Drupal smoke (enable, block category, live county render, no-key forecast state, 2 instances, heading levels/escaping, fixture forecast dates, panel JSON, uninstall) | `drush php:script` | 14/14 on Drupal 11.4.11 and 10.6.20 (sqlite) |
| Coding standards | `phpcs --standard=Drupal,DrupalPractice` | 0 errors; 1 warning (`version` in info.yml, kept to match site convention) |
| Static analysis | `phpstan -l 5` | 0 errors |
| Layout | headless Chrome 1280 / 390 / 320 px, fixture data | 3 columns → single column, no clipping |

Covered cases: AQI 0, category boundaries 0/50/51…301/999, negative/non-numeric/oversize AQI, malformed rows,
non-target pollutants, highest-row selection, AirNow AQI -1 (category only), Eastern date for UTC server clock,
midnight rollover from cache, non-adjacent date labels, legacy lowercase forecast shape, zoneless timestamp
rejected, EST/EDT formatting, network error, HTTP 5xx, malformed JSON, >256 KB, redirect refused, stale (≤6 h)
and expiry, backoff, missing key, invalid ZIP, key redaction in logs and payload, legacy key absent (hash check),
badge contrast for all 6 categories.

Not verified: real AirNow responses with a real key (schema from public examples), screen readers, touch,
200%/400% browser zoom on the actual site theme, Acquia Varnish behaviour, live homepage placement.

1.0.3: exact category metadata + plugin ID assertion added. Box-local Drupal 10/11 enable, category, and instance configuration checks rerun; no IDE installation performed.

1.0.3: endpoint regression first failed against 1.0.1; changed endpoint and removed distance. Added observed lowercase-schema fixture (no key), absent ozone, Eastern rollover and HTTP410/backoff tests. No real-key call was made for this release; the prior diagnosis verified HTTP200 from the current endpoint.

1.0.3: missing ozone, missing PM2.5 and complete forecast tests failed before implementation, then
passed after normalization/template updates. Whole-feed unavailable remains empty of invented rows.
All 35 PHP and 4 JS tests rerun. Local Drupal 10.6.20/11.4.11 enable/category/configuration/render checks
passed with missing ozone and a long category fixture. Headless Chrome screenshots at 320/390/1280 px
are in the external release evidence directory, labelled “Test fixture — not live data”. At 320px the
long category wraps within its column without clipping. Actual-theme computed styles and browser
200%/400% zoom, touch and screen-reader checks remain for installation verification. No speculative
min-height or paragraph-margin resets were introduced; source CSS has no card fixed/min-height.
