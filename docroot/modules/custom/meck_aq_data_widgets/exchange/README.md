# AQ station registry exchange files (location_exchange `aq_stations`, schema_version 1)

Daily AQI readings and the Recent AQI calendar come live from the county feeds and are NOT imported.
These files only carry the station directory (IDs, names, verified WGS84 coordinates, AQS IDs).

**Apply is a full replacement, not a merge.** Whatever is in `locations` becomes the entire registry.
Always: Export on the target site → edit → Preview (review station count and IDs) → Apply.

- `aq-stations-bundled-export.json` — the 6 bundled stations. Use as the starting point for updates:
  keep existing `id` values unchanged (they link map pins and Recent AQI rows), edit fields, add rows.
  A new station needs `verified: true`, `datum: "WGS84"`, a source URL and real coordinates.
- `aq-stations-DESTRUCTIVE-empty-replacement.json` — ⚠ **DESTRUCTIVE.** Applying it empties the
  registry and removes every map pin. Format reference only. Do not apply.
