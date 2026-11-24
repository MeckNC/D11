# Camera copy update — 1.0.6

For MikeT IDE TEST: replace ONLY meck_aq_data_widgets code, run `drush cr`, and reload fresh assets. No uninstall, config import, updates, layout resave, settings/key edits or changes to Property Map/location_exchange. Parent handles installation; executor made no IDE/live changes.

Exact visible default copy:
- Caption: Camera view toward the Charlotte skyline. The timestamp is supplied by the camera; its timezone and image freshness haven’t been verified.
- Heading: Reference images and landmark descriptions
- Single note: The reference images and landmark descriptions below do not indicate current visibility.

Removed the fixed-scene disclaimer from the current caption and replaced the long default unavailability paragraph. Default internal source/transcription boilerplate no longer appears. The existing approved runtime camera-equivalent override/source integration is retained; only its defaults and optional empty-source rendering changed.

Reference descriptions, labels, distances, historical overlay, short alt and associations remain unchanged from1.0.5. Camera fallback/timers/Retry, Google map, shared registry/JSON, Bar/Dial and all other widget behavior remain unchanged. Static descriptions still do not indicate changing current visibility. No full WCAG claim.

Evidence: approved visible-copy test failed before implementation, then passed on isolated Drupal10.6.20 and11.4.11. Reference-description render/association/multiple-instance tests pass on both. Existing11 camera JS regressions,18 PHP groups and6 viewport assertions pass. The existing camera default-copy assertion was updated to the explicitly approved wording. JS/CSS are byte-identical to1.0.5. Actual Meck-theme/browser verification remains the parent IDE step.
