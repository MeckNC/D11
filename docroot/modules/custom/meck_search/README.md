
# About

A custom Drupal module built for Mecklenburg County that extends the Search API and Apache Solr integration to support
a multi-site ACSF (Acquia Cloud Site Factory) architecture with customized indexing and search behavior.

The module was originally integrated with **Acquia Search** and has been migrated to use **SearchStax** as the Solr
backend, with three dedicated SearchStax servers — one per Acquia environment.

---

## Search Backend

| Acquia Environment | SearchStax Server ID                 |
|--------------------|--------------------------------------|
| DEV                | `searchstax_studio_dev_server`       |
| STAGE / TEST       | `searchstax_studio_stage_server`     |
| PROD               | `searchstax_studio_prod_server`      |
| Local / DDEV / CI  | `local_solr_server` (read-only)      |
Environment-to-server mapping and read-only enforcement is handled in `docroot/sites/settings/global.settings.php`
using `EnvironmentDetector::isProdEnv()`, `isStageEnv()`, and `isDevEnv()`. On unrecognised environments (local/DDEV),
both indexes (`search_api.index.content` and `search_api.index.services`) are forced into read-only mode via
Drupal config overrides to prevent accidental writes to the shared SearchStax index.

---

## Admin Configuration

Two admin forms are provided under **Configuration → Search → Mecklenburg search**:

| Page             | Path                                        | Purpose                                                                 |
|------------------|---------------------------------------------|-------------------------------------------------------------------------|
| Site Settings    | `/admin/config/search/meck/site-settings`   | Toggle indexing per ACSF sub-site and set a site name label             |
| Listing Settings | `/admin/config/search/meck/listing-settings`| Control which ACSF sub-sites contribute content to each listing view    |

---

## Architecture / Data Flow

```
ACSF Sub-site
     │
     ▼
SiteSettings.php ──► enable_indexing + site_name
     │
     ▼
global.settings.php (EnvironmentDetector)
     │ Maps Acquia environment → SearchStax server
     │ Forces read_only = TRUE on local/DDEV/CI
     ▼
Search API indexes node/term
     │
     ├── EventDate processor ──────────► adds `event_date` (closest upcoming
     │                                   date) to event nodes
     ├── AbsoluteUrlComputedField ─────► adds computed `absolute_url` to
     │                                   nodes and taxonomy terms
     └── SearchResultsAlterSubscriber
           ├── POST_FIELD_MAPPING ──────► exposes `hash` field to Solr
           │                             (used for per-site filtering)
           └── POST_CREATE_INDEX_DOCS ─► enriches documents before indexing:
                                         • resolves image style URLs
                                         • renders address fields as HTML
                                         • adds parent taxonomy UUID, name,
                                           and highlight data for facilities
     │
     ▼
SearchStax Solr Index (shared across all ACSF sites)
     │
     ▼
Views Query
     │
     ├── MeckSiteHash (argument_default) ─► provides default `hash IN [...]`
     │                                      argument based on ListingSettings
     └── MeckSiteHash (argument) ─────────► applies `hash IN [...]` condition
                                            to the Solr query; skipped when
                                            "all sites" is enabled
     │
     ▼
Search Results
     │
     └── departmentListingProcessingResults ─► deduplicates department listing
                                               results post-query by name +
                                               department URL composite key

```
