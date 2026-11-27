# Meck Service Categories

Appearance > Meck Service Categories: the shared **Departments**,
**Categories** and **Audiences** that services are tagged with and that the
service search (Meck Listing Filter) filters by. See
`docs/search-and-content-plan.md`.

## How it works

- **www edits, every site follows** (the Meck Tabs method). www keeps the
  lists in State and publishes them at `/meck-service-categories.json`
  (public, read-only: option keys and labels only). Other sites read the
  feed on cron (every 10 minutes at most), on the settings page and with
  **Load now**. A failed or bad read keeps the last good copy.
- Which site is www comes from meck_fontawesome (`meck_fontawesome_role`,
  `meck_fontawesome_source_url`).
- Every option has a **fixed key** (for example `seniors`). Renaming a label
  never breaks the services tagged with it, and a key means the same option
  on every site.
- Each site keeps three vocabularies matching the lists, by key:
  `meck_department`, `meck_service_category`, `meck_audience` (Key field
  `field_meck_key`). Hidden or removed options are **unpublished, never
  deleted**, so nothing pointing at them breaks.
- On www, nothing is shared until the page is saved; until then it shows the
  starting Categories and Audiences from the plan. Departments are filled
  from the approved mapping spreadsheet.

## Not yet

- Pointing the service fields (`field_department`, `field_service_type`,
  `field_user_type`) at these vocabularies, and moving existing services
  across with the approved mapping: a separate, reviewed step.
- Merging one option into another (retagging services).
- On Acquia Dev, Shield must let other sites read the feed path.

Permission: **Edit Meck Service Categories** (www admins only).
