# Changed from1.0.4 to1.0.5

Production only: js/property-map.js replaces the popupKey single-line handler with exact-focused-current-opener/open/live/unhandled/unmodified/noncomposing Escape→documented close(). Retains public close-event recovery and shouldFocus=false; consumes only that handled event. No other production behavior/style/data change. property_map.info.yml and property_map.libraries.yml bump1.0.5.

All CSS/Twig/PHP/loader/SVG/AJAX/inside-close/stale/API/failure/editor/access/cache/schema/settings/install/seed/routing/permissions and saved data stay unchanged.104 and older releases remain frozen. No deployment/source control/directions/private Google DOM addition.

Exact changed/new files:
- ACCESSIBILITY-AUDIT.md
- CHANGED-FILES.md
- CHANGELOG.md
- README.md
- TEST-EVIDENCE.md
- js/property-map.js
- property_map.info.yml
- property_map.libraries.yml
- tests/README.md
- tests/integration-accessibility.mjs

Exact patch/source SHA256s: property-map-1.0.5.patch and release-manifest.json outside module ZIP. Parent reviews/installs code only, rebuilds caches/assets and performs real Google/AT/touch/live-contrast acceptance. No WCAG/ADA certification.
