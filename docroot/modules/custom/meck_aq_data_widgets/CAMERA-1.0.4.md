# AQ Data Widgets 1.0.4 — camera unavailable state only

## Install on MikeT IDE TEST
Replace ONLY the existing `meck_aq_data_widgets` code directory with this module, then run `drush cr` and reload the IDE page with fresh assets. Keep `property_map` 1.0.6 and `location_exchange` 1.0.0 installed as before. No uninstall, database update, config import, layout resave, registry import, settings/key edits or page changes. All current map/JSON/registry and Bar/Dial settings remain intact. Separate homepage `meck_air_quality` is untouched.

## Behavior
The current image starts hidden and is shown only after a completed load with positive natural width AND height. Zero-byte HTTP200, 404, decode errors, errors before Drupal behavior attachment and 10-second timeout show **Current visibility image unavailable** and **Retry image**. While loading, the native button stays focusable with aria-disabled and ignores duplicate activation. It is not replaced, and no focus is moved programmatically. Retry is explicit only; no automatic loop. Each new request uses its own image element and generation guard, so late events cannot alter a newer attempt. Error/success/timeout all clear the timer and remove attempt listeners. A valid retry restores the image and Refresh image label.

Both reference photographs, fixed-scene captions, changing-visibility text-equivalence limitation and unverified capture-time disclaimers remain. A reference photo or stale photo is never substituted as current. Without JavaScript the broken image remains hidden, the unavailable message stays visible, and a clearly labeled source-image link is provided; the inactive script-only refresh button stays hidden.

## Why
At 3:05:23–3:05:24 p.m. EST on November 7, 2026, three public current-image GETs (base/cache-busted/base) returned HTTP200 with Content-Length0 and no image bytes. Both references were valid. This release handles failure honestly; it does NOT repair the upstream camera publisher or claim current visibility readings.

## Verification and limits
- Failing-before camera controller regression: 11 failures; same 11 cases now pass using a deterministic DOM/image-event/timer harness (no real browser or external requests).
- Covers initial empty/errored source, error-before-attach, invalid load dimensions, initial success/loading, refresh failure/success/recovery, timeout, late events, two independent instances and once-only attach.
- Existing 18 PHP AQ/feed/weather/camera/geography groups, 6 existing JS viewport assertions, shared JSON schema/merge suite8 groups, JavaScript syntax and all module PHP lint pass.
- Isolated Drupal10.6.20 and11.4.11 render actual camera Twig: hidden initial image, native button, fallback, role=status, both references, source-time/text-equivalence disclaimers; map plugin still AQWidgets. Fixture symlinks restored after tests.
- All non-camera production files are byte-identical to1.0.3; frozen original module/release files remain unchanged.
- Actual browser Enter/Space, screen reader announcements, real Meck theme/CSP and simulated HTTP failures/recovery need parent IDE testing. No browser-through-Shell was used. No blanket WCAG claim.

Only production changes: module version, camera Twig branch, camera JS branch and scoped hidden-state CSS. Tests/documentation added. No IDE/live changes were performed by this executor.
