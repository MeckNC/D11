# Accessibility audit — Property map 1.0.5

Scope: module-owned directory/map integration and editor, assessed against WCAG 2.2 A/AA on November 6, 2026. This is a remediation/evidence report, **not a whole-page conformance claim or certification**. No IDE/live Google/assistive-technology session was performed. Tests use synthetic records and a clearly named test-only Google API contract adapter; it cannot prove Google's real accessibility tree, keyboard handling or dialogs.

## 1.0.5 exact-opener keyboard refinement

Parent-reported live104 acceptance now confirms all21 initial/AJAX and popup external cues/names, internal-link preservation, inside-popup Google Escape/Close returning the exact card/nonfirst marker and stale-filter behavior. Remaining reported UX gap: with shouldFocus=false, Escape at the still-focused opener did not dismiss. This alone is **not an automatically demonstrated WCAG2.1.1 or2.1.2 failure**: comparable keyboard Close/inside Escape and Tab exit were already available. W3C Keyboard guidance explicitly distinguishes encouraged conventions from normative requirements; a focus trap was not reported.105 adds predictable scoped dismissal rather than asserting a new blanket compliance guarantee.

The production delta only extends the existing key handler: unhandled, unmodified, noncomposing Escape with target===document.activeElement===this.popupOpener, live instance/map and documented InfoWindow.isOpen===true marks explicit user intent and calls public close(). Existing documented close event returns/retains the exact opener. shouldFocus=false remains, and no new Google DOM inspection is used. Stale/closed/other-instance/filter/outside focus and programmatic/API/failure/new-selection/detach remain untouched. The handler prevents/stops propagation only for the specifically handled opener Escape.

Five new checks use actual native card/nonfirst-marker Escape and two simultaneously open instances; defensive synthetic defaultPrevented/composition/modifier checks are labeled as such. The unchanged104 baseline failed3 native dismissal cases;105 passes them with the retained18 SVG/inside-close/focus/cancellation checks. The adapter deliberately never restores focus itself and is NOT live Google. Fresh local contrast is remeasured; actual AT/touch/live-cascade contrast and105 real-Google opener Escape still require acceptance.

## Retained1.0.4 integration and focus remediation

Parent-reported live evidence: supported extlink2.0.5 SVG mode now preserves initial visible title names; internal links remain untouched. Previously appended cards had no addon processing, and actual Google Escape lost its marker opener. This executor did not access the live site. The unpublished component optout/custom link policy was removed after the supported SVG choice; no such workaround is shipped.

New cards and popup content receive only the installed native external-link behavior, scoped to their fragment—not global Drupal.attachBehaviors. Exact unmodified2.0.5 source tests initial/AJAX names, native processed markers/SVG/target/rel/window cues, append/prepend placement, repeated attaches without duplicate icons/map initialization, and single native handler invocation per title/icon/Enter activation without card selection. Optional addon absence and noJS retain normal server links. Font Awesome's generic replacing aria-label is reproduced as a known upstream incompatibility, not a passing fix or a supported conformance claim. Named SVG icons supply meaning; decorative aria-hidden icons require equivalent text. Author/site configuration must keep new-window cues truthful.

The explicitly non-restoring Google DOM/API adapter verifies card and nonfirst-marker Escape return, both close/closeclick orders, popup name, no auto-focus-on-open, stale/programmatic/outside/filter/failure/detach cancellation and listener cleanup. A measured offscreen card return initially failed (focused at ~1990px below viewport); user-close-only nearest scrolling now keeps it visible. No other map/AJAX action scrolls as a result of this fix. Actual Google behavior remains a required live retest, not proven by the adapter.

Fresh local screenshots confirm exact foreground/background pixels and ratios on both cores, including the3 axe-incomplete glyph/pager cases. Body17.2244:1, address6.7427:1, title9.6221:1, category8.4872:1, selected/check6.4552:1, pager7.4501:1. Raw incomplete flags remain visible, not relabeled as axe passes. **Actual live-site contrast is unmeasured**, and manual AT/touch/whole-page acceptance remains outside this local build. No legal ADA or WCAG certification.

## Retained1.0.2 gaps and corrections

| Root cause in 1.0.1 | Correction | Relevant criteria |
|---|---|---|
| Generic map div had aria-label but no persistent named region/relationship to visible heading | Stable heading ID labels directory; existing map column is a named region linked to visible heading plus optional Map accessible title, with meaningful backward-compatible fallback and instructions | 1.1.1, 1.3.1, 2.4.6, 4.1.2 |
| Reused Google InfoWindow lacked an explicit dialog name | setOptions({ariaLabel: location name}) on every selection; existing descriptive marker title/gmpClickable retained | 2.4.6, 4.1.2 |
| Skip destination was empty/zero-sized; focus recovery could become invisible after late map failure | Named end-of-map target becomes visible on focus, programmatic focus indicators, nearest scrolling for an otherwise off-screen keyboard-focused batch control/completion, and recovery to visible fallback only when a disappearing map control had focus | 2.1.1, 2.1.2, 2.4.3, 2.4.7, 2.4.11 |
| Filter recovery guessed field from URL substring and chose category when removing keyword with category active | Explicit data-filter identity returns focus to the correct input | 2.4.3 |
| Selection/map failure lacked persistent status; failed AJAX left Loading text stale | Live status reports selected name/address, unavailable map and stopped loading. Existing alert/results retained; no focus theft for ordinary marker selections | 4.1.3 |
| Unlinked long words/ordinary fallback text and intrinsic button width overflowed at 200% text + spacing overrides | Inherited overflow wrapping and shrinking/wrapping controls; 1.0.1 gutter rules retained byte-for-byte | 1.4.4, 1.4.10, 1.4.12 |
| Conditional required editor data was not explained near inputs and row-level errors did not mark exact fields | Conditional instructions; exact field errors/aria-invalid; actual message appended to core-linked description even without optional Inline Form Errors | 3.3.1, 3.3.2, 3.3.3, 4.1.2 |
| Pan/zoom alternatives relied on Google defaults, which can hide controls on small maps | Explicit cameraControl + keyboardShortcuts enabled; unrelated drag-based Street View launcher disabled. Documented Google pan/zoom buttons provide non-drag pointer alternative; real engine verification remains required | 2.1.1, 2.5.1, 2.5.7 |

Whitespace-only headings are suppressed at render time (without rewriting saved data), so they cannot create an empty heading/label reference. A further regression caught HTML-escaped entities being spoken literally when a translated selection string was assigned to textContent. Selection feedback now preserves literal names/addresses safely as text. No raw HTML is inserted.

## 1.0.3 compact-card assessment

The user approved compact v2 plus category-matched trim before implementation. New native action is a **sibling** of the semantic image/details and independent title link, never a button wrapping a link or an artificial listbox/role-button card. Its full accessible name is “Show [location] on map”; Tab order is action then title, and only activation selects. Enter/Space are browser-native button behavior, not duplicate keydown handlers. Pointer clicks exclude title/other controls, cancelled/modified/non-primary events and real text drag selection. No pointer-down action exists.

Selected location has a check and “Selected on map” text; only its action receives `aria-current="location"` and description referencing that unique status ID. This describes the current map location, not a toggle to switch off. The3px blue/3px-offset card ring is independent of selection; title has its own focus indicator. Source-generated IDs remain instance/location-specific. Marker selection preserves focus and scroll. Late failure removes stale state/action Tab stops and recovers focus to readable fallback; absent map/no coordinates/noJS retain normal semantic content/detail links/paging.

Trim, category badge, map marker and legend use one existing category token and computed RGB equality is tested. Numbers and full labels convey categories without color. Solid white surfaces enable axe text contrast checks; actual computed styles confirm body17.22:1, address6.74:1, title/focus9.62:1, category text8.49:1, selected text/check6.46:1, white pin/badge text minimum5.54:1. A low-contrast decorative card border is not the sole affordance or state indicator.

Each version runs25 new named native/component checks plus10 render-only Twig assertions and the full inherited regression suite. One-character title hit areas were reproduced at13.5×24px and corrected to at least24×24px. A real24px square in the card action is hit-tested **excluding its independent title**, not by counting overlapping target area; no “equivalent” exception is invented for that overlap. Native/noJS controls retain24px or normative spacing tests. Optional images wrap above text when space is insufficient;320/640/1280px +200% text/spacing, long descriptions/addresses/category labels and image cases retain all text with no clipping/truncation.

Axe reports zero violations in tested scopes. Enhanced snapshots retain **three color-contrast incomplete nodes**: redundant decorative check glyph and two existing pager links over a backdrop pseudo element. They are not reported as axe passes: actual computed colors/source establish6.46:1 for the check and7.45:1 for opaque-blue pager links above a z-index−1 backdrop. Raw incomplete reasons and numerical review remain in JSON. Live theme/Google/AT acceptance is still required. This report is **not legal ADA certification**, independent legal advice or a whole-page WCAG conformance claim.

## Title and data authoring requirements

* **Visible component heading:** use a meaningful title and a semantic level appropriate to the surrounding page. It now labels the directory and participates in its map region's accessible name. Existing meaningful headings work automatically—no resave or migration is required.
* **Map accessible title (new, optional, maximum 200 characters):** supplements the visible heading; used alone when the heading is hidden. Blank derives from existing heading; with no usable heading, fallback is Locations map. Give multiple maps distinct meaningful headings/titles, especially if headings are hidden. A generic fallback avoids unnamed regions but cannot infer an author's subject.
* **Every nonblank location:** meaningful name, textual usable address and defined category. Name also supplies marker title and details-window name. Optional description must be clear plain text. List links expose the same permitted details as the map. All authorized records remain reachable with filtering and ordinary no-JS pagination; markers only represent currently loaded valid coordinates.
* **Images:** meaningful alternative text is required when selecting an image. Existing access checks can omit inaccessible images. Human authors must review whether alt text conveys the actual image's useful information; automation cannot establish meaning. Do not embed essential untranscribed information only in an image.
* **Page/document title:** the host node's title and theme/head rendering are the site's responsibility (SC 2.4.2). The module must not overwrite a page's document title when several components exist. A tooltip-style HTML title attribute is NOT a magic WCAG requirement or substitute for these names. This is Maps JavaScript, not an iframe embed; no artificial iframe/title was added. Any iframe a future theme/integration actually introduces must be reviewed separately.
* No new API credential, coordinate field, category data, location record, content type or View is required by this patch. Google-derived coordinate retention, cache/access restrictions and key separation are unchanged.

## WCAG 2.2 A/AA coverage matrix (55 criteria)

Evidence below is scoped, not a statement that every installed page satisfies a criterion. “Site/live” identifies an acceptance responsibility, not a passing test. “No feature” means this component does not introduce that feature, not that the entire hosting page is exempt.

| Criteria | Component assessment / remaining responsibility |
|---|---|
| 1.1.1 | Textual list, category names/numbers, exact native action names and preserved single-image alt/intrinsic attributes tested. Author must assess alt meaning; real Google output needs live/AT review. |
| 1.2.1, 1.2.2, 1.2.3, 1.2.4, 1.2.5 | No component audio/video/time-based media. Other page content is outside this module. |
| 1.3.1, 1.3.2, 1.3.3 | Native list/headings, sibling action and independent title, full description-before-address, related region names and non-sensory instructions tested. No nested interactive roles. Site outline remains author-owned. |
| 1.3.4 | No orientation lock; responsive width probes pass. Device orientation/live-theme acceptance still required. |
| 1.3.5 | Filters/location-editor data are not personal-user information inputs listed by this criterion. Host login/personal forms remain site-owned. |
| 1.4.1 | Category trim/pin/badge share an existing token, plus category text/number. Check + Selected on map/current-location state distinguish selection without color; focus is independent. |
| 1.4.2 | No component audio/autoplay. |
| 1.4.3, 1.4.11 | Computed card palette: body17.22:1; address6.74:1; title/focus9.62:1; category8.49:1; selected/check6.46:1; white badge minimum5.54:1. Zero axe violations; three incomplete glyph/pager nodes retained and technically reviewed as detailed above. Actual theme/Google still require review. |
| 1.4.4 | 200% root text with spacing/long-content/optional-image stress passes. Images/details wrap when needed. Actual browser zoom/magnifier/AT session not claimed. |
| 1.4.5 | Module UI uses text, not images of text; editorial images must not replace essential text. |
| 1.4.10 | 320px and640/1280px reflow, image/long category and full descriptions/addresses pass; no truncation/fixed card height. Map is intrinsically two-dimensional, list/filter/pager are not exempt. Actual400% browser zoom remains manual. |
| 1.4.12 | 1.5 line height,2em paragraph spacing,.12em letter and.16em word spacing with200% text and optional image pass. Entire long-copy strings remain present and un-clipped. |
| 1.4.13 | Module focus does not disclose or select; explicit native activation opens details. Real Google hover/tooltips/popups need live review. |
| 2.1.1, 2.1.2 | Actual local native Tab/Shift+Tab/Enter/Space, title navigation independence, skip/exit, paging/filter/late-failure focus pass. Google contract mock verifies only module integration;105 adds exact-focused-opener Escape as advisory predictability, not proof104 automatically violated WCAG; real map/AT keyboard/close behavior remains manual. |
| 2.1.4 | No module single-character shortcuts; map keyboard interactions requested enabled and must be checked in real engine. |
| 2.2.1, 2.2.2 | No timed user task, auto-advancing content, background polling or auto-loading list batches. Request timeout preserves results and permits retry. |
| 2.3.1 | No module flashing content/animation. Editorial image and third-party content require ordinary page review. |
| 2.4.1 | Component map skip provided and tested. Whole-page skip navigation/repeated site blocks remain theme responsibilities. |
| 2.4.2 | Host node/document title is site-owned; see title distinction above. |
| 2.4.3 | Card action precedes independent title in DOM/Tab order; focus never auto-selects. Filter/batch/failure recovery and marker no-focus-theft behavior pass. User-close-only actual card/marker return, stale cancellation and measured offscreen visibility pass in the non-restoring DOM/API adapter; actual105 opener-Escape Google retest remains required. Site overlays/sticky headers need acceptance. |
| 2.4.4 | Named underlined location detail links remain independent from Show [location] on map buttons; both native pointer and Enter navigation tested. Exact native extlink2.0.5 SVG processing preserves full location names and configured cues on initial/AJAX/popup links; FA is explicitly incompatible. Authors must ensure destination purpose matches text. |
| 2.4.5 | Site-wide navigation/search/multiple ways to locate pages is outside this component. |
| 2.4.6 | Meaningful configurable heading/map name, location-named markers/dialogs, native labels; author must provide meaningful actual text. |
| 2.4.7, 2.4.11 | Native overlay covers full card including trim, with3px blue outline/3px offset; title has own ring. Desktop full-ring visibility, native Tab viewport intersection and stress cases checked. Actual site headers/toolbars/consent overlays and real Google need manual review; no AAA Focus Appearance claim. |
| 2.5.1, 2.5.7 | Explicit camera pan/zoom controls + keyboard and list equivalents; Street View launcher removed. Current official docs confirm camera's pointer pan/zoom function, but real engine/device interaction was not tested. Keyboard alone is not treated as a dragging alternative. |
| 2.5.2 | Click/submit/native activation only; pointer-down does not select. Real text drag remains selectable without selection; modified/non-primary/default-prevented/other-control clicks are excluded. Google interactions remain live-owned. |
| 2.5.3 | The visible primary location name is contained verbatim in native Show [location] on map name; title link retains that exact text with native SVG processing; a generic replacing aria-label in upstream FA mode remains a documented incompatible configuration. No visible separate map-button label is removed from its accessible name. |
| 2.5.4 | No module motion/device-shake actuation. |
| 2.5.8 | Title targets at least24×24px including one-character names; card action has an actual24px square excluding the title (overlap not counted). Inherited controls meet size/spacing alternatives at1280/640/320px. Actual Google targets still need live review. |
| 3.1.1, 3.1.2 | Document language and language changes in author-supplied passages are site/author responsibilities. UI strings use Drupal translation; entity translation/access tests pass. |
| 3.2.1, 3.2.2 | Focus never selects or changes context. Explicit native action submits/selects; title navigation is independent. No automatic filter submission; editor rebuild preserves entered values. |
| 3.2.3, 3.2.4, 3.2.6 | Controls are consistently named/ordered across instances; no standalone help/contact mechanism. Site-wide navigation/help consistency remains site-owned. |
| 3.3.1, 3.3.2, 3.3.3 | Exact invalid fields, linked error descriptions, corrective text and conditional instructions tested in real editor; filter labels and AJAX alert/retry verified. |
| 3.3.4 | Module editor validates data and allows correction before save; LB requires explicit Save layout. Site-wide permissions/backups/revision/deletion workflows remain site-owned. |
| 3.3.7 | Existing entries/UUIDs/autocomplete values preserved; no mandatory re-entry introduced. Optional map title derives from existing heading. |
| 3.3.8 | No component authentication mechanism; host login/password-manager/SSO accessibility remains site-owned. Synthetic test login is not authentication conformance testing. |
| 4.1.2 | Real native named button and independent link; no nested interactive roles, no false aria-pressed toggle. Only current location receives aria-current=location and valid unique selected-text description. Failure clears state; names/IDs/editor errors pass. Native SVG integration/reattachment preserves visible link names without duplicate icons/handlers or component reinitialization; real Google/AT remains unverified. Real Google tree remains unverified. |
| 4.1.3 | Persistent polite atomic live status preserves selected name/address/loading/fallback; errors are alerts. Current state/check/words and focus recovery tested in DOM/native harness. Actual spoken timing/verbosity remains AT acceptance. |

SC 4.1.1 Parsing was removed in WCAG 2.2; unique IDs are nevertheless tested because broken associations can still violate other criteria.

## Required live/manual acceptance (not run)

1. Confirm installed1.0.5 and the already approved non-Font-Awesome SVG setting, updated theme Twig overrides, category trim/pin RGB agreement and normal/selected/focused cards. Use native Tab/Enter/Space and title pointer/Enter navigation independently; text drag must not select. Confirm actual host page document title, language, H1/heading outline and distinct component/map titles; review real addresses/descriptions/category text and each image alternative.
2. With configured restricted key/Map ID, use actual Chrome/Firefox + NVDA/JAWS and Safari + VoiceOver (chosen site support matrix): hear distinct region/marker/dialog names; Tab/Shift+Tab enter/exit; arrow/Enter/Space marker navigation; open from a card and a nonfirst marker, Tab→Close→details, then Escape/Close must return to that exact opener visibly. Also press Escape while focus remains on its exact card/nonfirst-marker opener: only its currently open popup must close, with that focus retained; outside/API/filter/new-selection/failure/detach must not steal focus; no keyboard trap or unwanted page scroll.
3. Use one pointer/touch without dragging for arbitrary pan and zoom using Camera controls, including maps narrower than 200px; verify actual Google control/marker targets, contrast and attribution remains intact. No real Maps keys were used in this build.
4. At real 200% text and 200–400% browser zoom, landscape/portrait and text-spacing overrides, inspect actual theme/DAM content and no clipping/horizontal scrolling outside the map. Check focus against sticky headers/admin toolbar/cookie overlays, and Google popup positioning.
5. Inspect initial and appended external/popup links for full location names, one SVG and honest target/rel/window warning; internal links stay unchanged. Measure actual live text/focus/badge/pager/Google contrast. Screen-reader test initial/filtered/no-result counts, cumulative/final batches, retry failures, map-unavailable late failure and selected-location messages. Verify no-JS reaches every authorized record and instances stay independent. Automated axe is not a substitute for these checks.

## Official sources consulted

* WCAG 2.2 normative criteria and full-page conformance requirements: https://www.w3.org/TR/WCAG22/
* Page title: https://www.w3.org/WAI/WCAG22/Understanding/page-titled.html
* Name/role/value and labeling: https://www.w3.org/WAI/WCAG22/Understanding/name-role-value.html
* Pointer alternative to dragging (keyboard alone insufficient): https://www.w3.org/WAI/WCAG22/Understanding/dragging-movements.html
* Focus not obscured: https://www.w3.org/WAI/WCAG22/Understanding/focus-not-obscured-minimum.html
* Marker title/gmpClickable/keyboard contract: https://developers.google.com/maps/documentation/javascript/advanced-markers/accessible-markers
* InfoWindow ariaLabel/setOptions/shouldFocus: https://developers.google.com/maps/documentation/javascript/reference/info-window
* Explicit Camera control includes pan/zoom, even on small maps when enabled: https://developers.google.com/maps/documentation/javascript/controls
* Map options: https://developers.google.com/maps/documentation/javascript/reference/map#MapOptions

* Target-size overlap definition and24px-square guidance consulted for1.0.3: https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum.html (read November6,2026 EST).

* Exact extlink2.0.5 primary source: https://git.drupalcode.org/project/extlink/-/raw/2.0.5/js/extlink.js ; upstream defect https://www.drupal.org/project/extlink/issues/3492645 and open3.0.x MR https://git.drupalcode.org/project/extlink/-/merge_requests/73 .

* Keyboard criterion and convention distinction (read for105): https://www.w3.org/WAI/WCAG22/Understanding/keyboard.html
* No Keyboard Trap: https://www.w3.org/WAI/WCAG22/Understanding/no-keyboard-trap.html
* Public InfoWindow.isOpen readonly boolean, close() and close event verified: https://developers.google.com/maps/documentation/javascript/reference/info-window
