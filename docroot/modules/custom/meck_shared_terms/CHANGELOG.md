# Changelog

## 1.0.1 – Dec. 5, 2026

- A term unpublished on County that a site never had is skipped, not reported as a clash
  (County's five old service-type copies, unpublished after its pages moved to the shared terms).

## 1.0.0 – Dec. 5, 2026

- New. Replaces Content Hub for the shared vocabularies: **Department, Service type, Program
  type and Age group** are created and changed on County only, and every other site follows.
- County publishes `/meck-shared-terms.json` (names, IDs, parents, order, published state and
  the department link; public, cached by Drupal and Varnish). Every other site reads it on cron,
  at most every 10 minutes (meck_fontawesome's `cache_ttl`), sending If-None-Match so an
  unchanged feed is a small 304, and makes its terms match **by UUID** (what the cross-site
  listings and the services search match on).
- Terms are created and updated, never deleted. A term that came from County and is gone there
  is unpublished. Terms made locally are left alone; a County term whose name is already used
  here by another ID is reported, not duplicated (as `scripts/meck-www-terms.php`).
- On the other sites these four lists are read-only (no add, edit, delete or reorder), with a
  note pointing to County.
- **Configuration > Meck Components > Shared terms**: last check, result and **Load now**.
  `drush meck-shared-terms:sync` does the same; the Stage deploy runs it after each deploy.
