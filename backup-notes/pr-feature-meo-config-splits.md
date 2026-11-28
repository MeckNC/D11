Moves MEO to config splits by environment and by site, as planned in docs/search-and-content-plan.md, section 8. Based on `feature/listing-search`; merge that first.

- `factory-hooks/post-settings-php/meo-splits.php` turns on one environment split from `AH_SITE_ENVIRONMENT` (prod; stage for test and stage; dev; local) and one site split from the host name.
- The site is the first label of the host name, without environment words before or after it (stage, staging, test, dev, qa, ode with a number): www and mecknc are the County split, parkandrec and hl have their own new splits (`site_parkandrec`, `site_hl`), every other site uses the Other split. The same rule is used by the Stage deploy's "Turn on modules" option (`scripts/meck_modules.py`).
- Search configuration (Search API, Search API Solr, autocomplete, SearchStax) is left out of config import with config_ignore, so an import never changes a live index.
- The retired Site Factory rule is removed from `000-includes.php`.
- `scripts/check-meo-splits.php` prints the site and split for a list of host names.

**Checked:** www, www-stage, parkandrec, parkandrec-stage, stage-hl, health and mecknc map to the right splits.

Do not run `drush cim` on MEO until one site has been tried and signed off.
