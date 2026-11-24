# Test evidence — Property map1.0.5

Standalone /workspace/property-map-105/property_map. Disposable independent Drupal10.6.20 and11.4.11, PHP8.3.32, Chrome156.0.8078.47, Playwright1.59.1, axe4.14.0. No IDE/repository/user-computer/browser session, deployment or real Google key/API call. Headless local Chromium is a test harness, not Google/AT certification.

## Final verification

`bash /workspace/property-map-105/run-regression.sh 10` and `11`:19 suite groups each. Pure data11 checks plus all PHP lint/JS syntax separately. Exact source snapshot and ZIP byte checks guard final delivery.

| Suite | Evidence scope |
|---|---|
| Integration/access/translations/schema | Inherited18 integration/6 entity-media access assertions, actual translated publication access, typed schema/YAML. Geocode mocks include expected synthetic failure warning. |
| Accessibility/Twig data |15 title/heading/error/name assertions and10 native sibling/full description/order/image-alt/no-coordinate assertions per core. |
| Standalone detail links |9 render-only assertions per core: authorized external/same-origin/local links retain visible names and normal noJS navigation; no component optout/forced policy/custom icon. No config/entity writes. |
| Native SVG + popup focus |23 named checks per core with exact unmodified upstream extlink2.0.5. Initial/AJAX/native names, one icon/handler, targets/rel/window cues, repeated attach without component reinit, title/icon/Enter independence, popup prepend policy, axe, actual card/nonfirst-marker native Escape/Close and both API event orders, exact focused card/nonfirst-marker opener Escape, two open instances and strict stale/outside/closed/defaultPrevented/composition/modifier exclusions, measured offscreen return, no stale/API/outside/filter/failure/detach focus theft, listener cleanup. FA reproduces its known generic replacing label; it is not claimed fixed. |
| Compact cards |25 retained native checks per core: Tab/Enter/Space/mouse/title independence, drag/modifiers/image, selection/current versus focus, same-token6px trim/card/pin/legend,24px nonoverlapping targets, no coords/JS/config/rejected import/late failure, AJAX/multiple instances, full text/reflow/contrast. |
| Inherited accessibility |16 targeted checks/core; noJS native focus/skip/exit/24px-or-spacing at1280/640/320 and all23 authorized records over3 pages; no dead card action. |
| Editors |Exact accessible field errors and recovery, rows/categories/title, actual core Media Library alt/node picker persistence and cloned synthetic Layout Builder save/reopen. No real DAM session. |
| Gutters |105 geometry cases per core,210 total, copied Meck CSS both orders,15 widths/full/contained/narrow/multiple/fallback. All production CSS remains byte-identical to103. |
| Axe/reflow |Zero reported component violations in fallback, enhanced and exact SVG list scopes. Enhanced scan retains3 incomplete contrast nodes (check/pager), not passes.320/640/1280 plus200% text and1.5line/2em paragraphs/.12em letter/.16em word spacing, long full copy/images, no truncation/clipping; actual browser zoom not claimed. |
| Fresh painted contrast |Both cores: exact screenshot foreground/background pixels verify body17.2244, address6.7427, title9.6221, category8.4872, selected/check6.4552, pager7.4501. Check has2 exact foreground/179 background pixels, pager74/7469. White badge minimum5.54:1 retained. Raw axe incompletes and numerical review remain. NOT live-site contrast. |

## Red→green and boundaries

Unchanged frozen104 production copied into the new105 workspace failed3 native opener dismissal checks: card, nonfirst marker and the owning one of two simultaneously open instances. Negative-scope checks and all retained18 cases already passed.105 extends only the existing popupKey handler using documented isOpen/close and existing close-event return. Valid red evidence: opener-escape-red10.json/log. An initial post-edit run still used copied old aggregated JS until the normal cache rebuild; raw served source and aggregation path were checked, and the unchanged fix then passed. No second module fix was made for that cache artifact. Installation must rebuild caches/assets.

This is a keyboard-predictability improvement, not evidence104 automatically failed WCAG: keyboard Close/inside Escape and Tab exit were already available, and W3C distinguishes conventions from normative functionality. Parent reports real104 inside-popup return,21 initial/AJAX/popup external cues/names and stale filter passed. That is separate from this executor's local105 tests. Real105 opener Escape remains to be accepted.

Production delta versus frozen104 is ONLY the popup key-handler JS and module/library versions. All production PHP/CSS/Twig/settings/schema/install/geocoder/access/cache/editor/seed/routing and loader/native SVG integration remain byte-identical. No new dependency, focus-on-open/private Google DOM addition, contrib/theme/global setting, directions, repository/commit/push or deployment. Before editor suites, code-only cache-rebuild settings/placement/LB snapshots were identical; later editor changes affect synthetic fixtures only. All101/102/103/104 sources/packages are hash-preserved.

## Artifacts and limits

regression10/11.log, integration-accessibility-green10/11.json and actual native-SVG rendered PNGs, compact-green10/11.json/PNGs, paint10/11.json/PNGs, paint-contrast-review.json, source snapshot, exact property-map-1.0.5.patch and release manifest. SVG screenshots show actual Drupal cards, not a mock map UI; Google adapter itself is explicitly fake.

The55-criterion matrix remains scoped, not whole-page WCAG/legal ADA certification. Parent-reported live104 SVG/inside-return acceptance is separate from this executor's local tests. After installation retest actual Google Escape at the exact still-focused card/nonfirst-marker opener, retained inside Escape/Close and strict unrelated/stale/other-instance exclusion, live initial/AJAX/popup external cues, actual theme contrast and overlays. No manual NVDA/JAWS/VoiceOver, Safari/Firefox/touch/actual zoom/magnifier/Acquia acceptance or minimum10.3 runtime/core full-suite/PHPCS/independent-review pass is claimed. Parent handles review and deployment.
