# Ravnur HLS test (TEST ONLY) 1.0.0

Compares the current Ravnur (MeckTV) embed with a native HLS player at
`/ravnur-hls-test`. Nothing else is added: no blocks, fields, entity or media
types, no config. `ravnur_live_stream` is not touched. Uninstall when done:
`drush pmu ravnur_hls_test -y`.

- Left: the current Ravnur iframe (`autostart=1&mute=1&countdown=1&allowfullscreen=1`).
- Right: `<video controls playsinline>` with hls.js 1.5.20 (bundled in `js/`,
  no CDN) or Safari's native HLS. One tap plays with sound; if the browser
  refuses, it retries muted and says "Playing muted, use the volume to unmute."
  hls.js caption rendering (CEA-608/708, WebVTT) is on.
- Channel picker: Mecklenburg County 24/7 (ny1WRe) and BOCC live (WRkqyx).
  BOCC uses `/ravnur-hls-test/live/{channel}`, which POSTs Ravnur's
  `api/v1.0/live/{channel}` server-side (5 s timeout, cached 15 s) and returns
  `{status, source, channelSource, transcriptions, title, error, cached}`.
  Only the two picker ids are accepted. `source` null = "Not live right now".
- Diagnostics under each player (the iframe's state can't be read cross-origin).

Install: `drush en ravnur_hls_test -y && drush cr`
