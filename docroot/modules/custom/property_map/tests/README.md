# Disposable-site tests only

Never run fixtures, access helpers, mock configuration or browser editing tests on an existing/customer/IDE site. They deliberately create synthetic pages, block placements, media and translations. Use fresh isolated SQLite test sites.

Production dependencies are core only. Development tools used on the build box: PHP 8.3.32, existing Drush, Playwright Core 1.59.1 + local Chrome, axe-core. To reproduce elsewhere, install Playwright/axe-core in your separate development test tooling; do not add them to the production module.

1. `php tests/data.php` (pure data assertions; requires mbstring).
2. In a fresh Drupal standard test install with synthetic admin password set by your test operator: enable property_map, then run `drush php:script .../tests/integration.php`.
3. `drush php:script .../tests/fixtures.php > fixtures.json`; `drush php:script .../tests/editor-fixture.php > editor-fixture.json`.
4. Expose `tests/modules/property_map_test` ONLY in that disposable site's custom module discovery path, enable it plus language/content_translation, then `drush php:script .../tests/access.php` and `.../tests/translations.php`.
5. Create a disabled `synthetic_editor` Property map standard placement with empty data; `editor.mjs` populates it and `picker.mjs` later selects the core image and node created by access.php. Browser fixtures use the deliberately synthetic local admin account/password declared in the test scripts. Never use those credentials outside disposable local tests.
6. Start the site's ordinary local server from its docroot. Run `node tests/browser.mjs http://127.0.0.1:PORT fixtures.json`, then interactions.mjs with the same arguments; editor.mjs and picker.mjs take just base URL; lb-editor.mjs takes base URL + editor-fixture.json; a11y.mjs takes base URL + fixtures.json + screenshot output prefix.

Set `PLAYWRIGHT_MODULE` to an installed module import specifier/path if Playwright is not resolvable normally, `BROWSER_PATH` to local Chrome/Chromium, and `AXE_PATH` to axe.min.js for a11y.mjs. The build box's original test tooling paths are defaults only. `interactions.mjs` inserts a clearly named fake browser key into its intercepted test HTML and supplies a **mock** Google adapter before Drupal JS loads. It blocks Google network requests. Neither that key nor adapter is in production JS/settings.

Assertions cover full-set keyword/category filtering, stable ordering/ties, partial/empty pages, counts, bounds, safe URLs, no initial data, Drupal block discovery, geocode expiry and physical deletion, mocked save/retry/error/request-count behavior, manual override, duplicate UUID repair, hook type contracts, real core image/entity field access, canonical publication/revision access, two LB/standard instances, no-JS fallback, responsive layout, editor category/add/save/reopen, actual LB save/reopen, actual Media Library/node selection, mocked marker/list focus/legend/viewport/lifecycle, stale abort and error retry. Accessibility automation tests the component at 1280px and 390px with no live map. Translation tests check core translated entity resolution/publication, not exhaustive multilingual URL/AJAX negotiation or per-translation LB editing.

Geocoding mocks emit one expected editor warning when ZERO_RESULTS is tested. Earlier red/failure logs are preserved outside the ZIP as regression evidence, not reported as passing final results. No full Drupal core test suite, live Google Maps, live Acquia DAM, Acquia infrastructure, minimum Drupal 10.3 runtime, or manual screen-reader certification is claimed.

## 1.0.1 margin regression

`node tests/margins.mjs BASE_URL FIXTURES_JSON /absolute/path/to/meck.css OUTPUT_DIRECTORY`

Run only against a disposable fixture site, after a cache rebuild. The runner obtains both component instances from actual Drupal/Twig output, then measures CSS-only fixtures using the supplied copied real theme stylesheet in both load orders. It blocks all subsequent browser network requests and disables website JavaScript; existing `browser.mjs` and `interactions.mjs` separately verify actual Drupal JS/AJAX functionality. No production theme CSS or API credentials are bundled.

105 geometry cases per Drupal version cover 1920, 1600, 1400, 1399, 1171, 1024, 1023, 922, 768, 767, 640, 639, 625, 390 and 320px, full-width/contained/narrow placements, two independent instances and a no-theme fallback. Directory/heading/grid edges must match the sibling content edges within 1px; vertical margins and internal gap/stacking must stay unchanged; no component/page overflow or duplicate IDs is allowed. Narrow test columns stack at the mobile breakpoint, as a responsive layout would.

The copied theme stylesheet is a test input, not proof of live IDE installation or every possible theme override. The 1.0.1 release tests are recorded separately from historical 1.0.0 evidence.

## 1.0.2 accessibility regressions

* `drush php:script .../tests/accessibility-data.php`: legacy/optional/custom/hidden-heading names, real Twig escaping and exact field error identification.
* `node tests/accessibility.mjs BASE FIXTURES_JSON OUTPUT_JSON`: persistent region names/references, documented Google options/InfoWindow label contracts through an explicit mock, literal safe selection text, keyboard skip, correct filter focus, error/fallback recovery and combined 200% text/spacing/long-word probes.
* `node tests/accessibility-layout.mjs BASE FIXTURES_JSON OUTPUT_JSON`: no-JS native controls at 1280/640/320px, >=24px target or normative spacing alternative, focus/Tab exit, meaningful skip and complete 23-record pagination with independent instances.
* `node tests/accessibility-editor.mjs BASE`: synthetic editor's optional title persistence and actual invalid input/linked description. Does not assume optional Inline Form Errors or manufacture a real login.

The existing interactions mock now implements the documented InfoWindow.setOptions API. It is not a replacement Google engine or proof of real screen-reader behavior. See ACCESSIBILITY-AUDIT.md for required live/manual acceptance and title/document-title distinction. The build's `run-regression.sh` runs both new and original suites, including core Media Library and layout editor regressions.

## 1.0.3 compact-card regressions

* `drush php:script /absolute/path/to/tests/compact-card-data.php`:10 render-only assertions, no writes; native sibling/name, no nesting, complete safe long description/order, independent URL, single-image meaningful alt/lazy/intrinsic attributes and no-coordinate fallback.
* `node tests/compact-cards.mjs BASE FIXTURES_JSON OUTPUT_JSON`:25 local native checks using explicit blocked-network Google API mock. Actual Tab/Enter/Space/click/title navigation independence, pointer text drag, optional image/alt/click, current state versus focus, shared trim/marker/legend RGB,24px title/card nonoverlapping target squares, late/initial map failure, noJS/no coordinates/AJAX/multiple instances, full copy/320px/200% text+spacing and computed contrast. Browser screenshot is actual Drupal-rendered first three cards, not a mock map. No live Google/AT/legal ADA certification.
* Enhanced axe scans keep raw incomplete reasons: decorative check and2 existing pager pseudo-backdrop flags receive explicit computed/source color review, not an invented axe pass. Card text has solid white background and zero unresolved gradient text checks.
* Tests are disposable local fixtures only. Editor regression intentionally edits only cloned synthetic fixtures; preservation hashes are taken before those tests. Build evidence records independent database paths and preserved102/source/ZIP hashes. No production dependency/test adapter/credential changes.

## 1.0.4 supported SVG/user-close regression

* `drush php:script .../tests/detail-links.php`:9 render-only no-write assertions; normal authorized noJS destinations/names with no redundant optout/icon/policy.
* `node tests/integration-accessibility.mjs BASE FIXTURES_JSON OUTPUT_JSON /path/to/extlink-2.0.5.js`:18 checks using exact official upstream source (SHA256687ae5a0cbb1d1c44c612fe13940c6b0cfc740c0d63f3c569b73c883b86edd9b). Native SVG initial/AJAX/popup name/target/rel/window cues, prepend/append, repeated attachment/one handler/no component reinit, title/icon/Enter independence and axe. FA is a known upstream incompatibility, explicitly reproduced and documented, not a repaired configuration.
* The Google DOM/API adapter deliberately never restores focus itself. Actual native Escape/Close tests verify exact card/nonfirst-marker opener, both close event orders, measured offscreen return, no stale/API/outside/filter/failure/detach theft and cleanup. It is NOT live Google.
* Legacy adapters expose documented InfoWindow.addListener. Native noJS details remain same-tab with no addon/JS; current server markup is103 byte-identical. No component standalone icon or forced navigation was added.
*19-group full runs/core, fresh screenshot-pixel contrast review, source hash/ZIP-byte equality. All live Google/AT/touch/live-theme criteria remain acceptance. Public source: https://git.drupalcode.org/project/extlink/-/raw/2.0.5/js/extlink.js .

## 1.0.5 exact-opener Escape regression

The integration suite now has23 checks: retained18 plus5 new cases. Native card/nonfirst-marker opener Escape must close only its own open window and keep exact focus; two simultaneous instances remain independent. Stale opener/outside/filter/closed windows do not consume Escape. Defensive defaultPrevented/composition/modifier checks use explicit synthetic KeyboardEvents, not a claimed native IME/OS test. Existing inside Escape/Close/stale/API/failure/detach/SVG/handler/AJAX/axe checks remain unchanged.

The copied104 baseline fails3 native dismissal cases.105 uses only documented InfoWindow.isOpen/close and existing public close-event return; no focus-on-open or new Google DOM reliance. Normal Drupal cache/asset rebuild is required before testing newly changed code. Full19-group/core final runs, frozen source/ZIP verification and fresh contrast review remain. This refinement is not an automatic104 WCAG-failure diagnosis; real105 Google/AT/touch/live-cascade acceptance is open.
