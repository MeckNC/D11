# Changelog

## 1.4.0 – Dec. 12, 2026

- Facilities (meck_service_locations 1.1.0) is a shared list: County's terms reach every site,
  with each facility's page link and address (Mike, Dec. 12).

## 1.3.0 – Dec. 10, 2026

- Raw term pages hidden from visitors (Mike, Dec. 10, D-16): /taxonomy/term/{id} and its RSS
  feed are Drupal's unthemed term listing ("Read more" links, RSS icon). Anonymous visitors now
  get "Page not found" there; signed-in editors and administrators still see the page. A site
  that wants public term pages sets `$settings['meck_public_term_pages'] = TRUE`.

## 1.2.1 – Dec. 7, 2026

- The term list page on a following site (Structure › Taxonomy › a shared list) now shows the
  "managed on County" note and hides the Save and reorder controls. The form alter looked for
  the vocabulary in a form key core doesn't set; it now reads the form state. Edit, delete and
  add were already blocked by the access hooks.

## 1.2.0 – Dec. 7, 2026

- **Facility Category is shared** (Mike, Dec. 7). County makes the terms; every other site
  follows with read-only copies (same IDs), like the six other lists. The County address comes
  from the same resolver as before (meck_fontawesome's source site: County Dev, County Stage or
  www by environment, settings.php override).
- A site's own facility category with the same name as County's **takes County's ID** (same term
  number, so tagged facilities keep it). One County doesn't have is **kept, not deleted**, and is
  listed on Configuration › Meck Components › Shared terms and in the sync message.
- `meck_shared_terms_post_update_facility_category_follows_county` runs the first sync during
  `drush updb`, so the list is there right after the deploy.
- "Load now", `drush meck-shared-terms:sync` and the update ask past Drupal's page cache and
  Varnish (a query string the feed ignores), so they never read a feed cached before a deploy.
  Cron still uses If-None-Match.
- No field changes: field_facility_category stays required.

## 1.1.0 – Dec. 5, 2026

- **News category and Events category are shared too** (Mike, Dec. 5: made on County for
  consistency). County holds every site's categories; the other sites follow and their lists are
  read-only.
- For these two lists, a site's own term with the same name as County's **takes County's ID**
  (same term number, so tagged news and events keep their category; they are sent back to the
  search index) instead of being reported as a clash. Matching is by name, ignoring case; the
  term then gets County's spelling, order and description.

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
