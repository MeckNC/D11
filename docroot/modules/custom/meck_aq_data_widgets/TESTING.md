# Verification — integration-gated candidate

- Pure/feed PHP runner: **13 tests passed**, including multiple assertions for zero/invalid AQI,
  highest-target selection, categories, contrasts, offset-required/calendar-valid observation time,
  per-instance style validation, weather zero/flags/missing, registry validation, >500 cap, cache,
  backoff/stale/expiry, unknown source, malformed JSON/redirect/oversized responses.
- Test-first evidence: new Data/Feed tests failed because classes/methods were absent, then passed.
- JS: six map viewport assertions (zoom/pan/reset and lower bound). Initial missing-script test failed;
  subsequent limit test caught zoom underflow, corrected with clamp and deterministic rounding.
- Drupal **10.6.20 and 11.4.11**: five plugin discovery/categories, independent Bar/Dial configurations,
  unique render IDs, escaped heading, five native outputs/no iframes, all default gates, configured
  synthetic camera/map, expired equivalent rejection, weather zero and six metrics, both gauge styles.
- Static PHP analysis level5: no reported errors after constructor consistency annotation.
- One exact existing public AQI request: successful,12 normalized rows. 1.0.1 weather exact public legacy query now tested successfully on both Drupal10/11; no arbitrary SQL query was used.
- Headless Chrome rendered synthetic clearly labelled fixture pages at **320,390,640,1280px**; no horizontal
  overflow. Keyboard Enter activates map zoom; viewBox changes. axe WCAG2A/AA,2.1AA,2.2AA tags: **0 violations**
  for those rendered fixtures. This does NOT establish AA conformance for real content/site.
- Evidence is external under `/workspace/aq-data-widgets-100/evidence/` (screenshots, browser-results.json,
  live-source-check.txt); synthetic camera images replace remote images only in the test HTML.

Limits: real 200%/400% browser zoom and text-spacing override testing, VoiceOver/NVDA, real Meck theme,
mobile touch, sticky-header focus obstruction, anonymous caching through Acquia, camera equivalent
quality/editorial upkeep, confirmed weather semantics, authoritative coordinate mapping and permitted
basemap integration remain. 640/320 viewport checks are reflow proxies, not a claim of browser-zoom testing.
No camera/coordinates are provided as live-ready data; default unconfigured states are intentional.

Plan deviations made explicit: compact Data/Feed/Builder classes replace the proposed many small DTO
files; display modes share one autoescaped Twig template. Configuration gates use trusted runtime
settings rather than an unreviewed admin interface. Map is a no-tile coordinate map, not a completed
street-basemap integration. Page caching disabled intentionally to preserve expiry correctness; backend
feed cache still applies. These choices avoid pretending source rights/semantics are already resolved.

## 1.0.1 weather regression verification
- Default weather test failed before change: unconfigured instead of ok. Summer branch also failed.
- Actual public-source fixture validates all7 parameters/6 display metrics; original16-point wind
  comparison caught NE vs NNE, corrected to NNE (32°). Default source gate removed.
- HTTP public request succeeded November7,2026 about1:29p.m. EST. Source Date was
  `2026-11-07 12:00:00.000` with NO zone. No assertion it is Eastern or UTC.
- Live adapter/render checks passed on Drupal10.6.20 and11.4.11, including categories and unchanged
  independent Dial configuration. Source labels/gates verified in rendered HTML.
- Full13 PHP tests and6 map-JS assertions pass. Other camera/map gates intentionally unchanged.
- No full AA claim; real-theme/screen-reader/phone checks still required after parent installation.

# 1.0.2 — camera and real map functionality
Current release supersedes earlier camera/map gate statements above.
- Added tests initially failed on absent Geography/Camera classes, then passed.
- Full suite:18 PHP tests,6 JS map assertions; official station IDs/coordinates, real boundary projection,
  unmatched stations preserved/unmapped, fixed camera hosts/no keyed URLs, real fixed-reference descriptions.
- Drupal10.6.20 and11.4.11 live-source rendering: all5 categories/no config activation, real camera links,
  six-station native map, live AQI/weather, absent University Meadows reading, preserved Bar/Dial and
  multiple map/camera unique IDs. No fixture camera/coordinates in the live default render.
- Chrome320/390/640/1280px public-source snapshots: zero horizontal overflow; axe targeted WCAG tags zero
  violations; keyboard Locate centers real station, focus retained; Escape resets. Two map instances
  independently controlled; first camera refresh status changes while second remains unchanged.
- Real camera/reference images downloaded and read directly. Screenshot copies are local test snapshots,
  not bundled/rebranded live imagery. Descriptions transcribe reference labels, no current-condition inference.
- Evidence: /workspace/aq-data-widgets-102/evidence (browser-results.json, camera/map/full screenshots).
- 320/640 widths are reflow checks, not proof of browser400%/200% zoom. Screen-reader/mobile touch/actual
  Meck theme and real capture-freshness semantics remain unverified. Camera dynamic text limitation is explicit.

# 1.0.11
- Tests first: tests/recent.php added (9 failing: missing classes/template/plugin), then green.
- Full PHP runner: 45 passed (34 baseline regressions + 11 recent); widgets JS 11; map JS 6; recent JS 6.
- Covers malicious/invalid/future dates, leap years, month boundaries, weekday start, category bounds,
  sorting, invalid rows, no-zero fill, feed fixed query/timeout/no-redirect/cache/backoff/stale, invalid
  query no HTTP, template a11y strings, no verbose cache copy, exchange decode/roundtrip/duplicate/unknown key.
- Fixtures are real public responses retrieved Nov 8, 2026 (index subset; day 2026-11-07, 12 rows).
- phpstan L5: only the same DI/impure-cache notices as baseline style.
- Static Twig preview with real public data screenshotted headless at 1280/320 (evidence outside module).
- NOT done: Drupal install/render, real theme, Layout Builder, screen readers, 200/400% zoom, touch.
