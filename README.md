# Mecklenburg County DXP (Drupal 11)

Snapshot of the Mecklenburg County Digital Experience Platform codebase, exported from Acquia Cloud IDE on 2026-11-24.

- Source branch: `d11-step1-baseline-20261121` (commit `c539b80b7e`)
- This repo has no history. Full history lives in Azure DevOps (`meck-tfs` / PI - Digital Experience Platform) and the Acquia Site Factory repo (`mecklenburgacsf`).

## Versions

| Component | Version |
|---|---|
| Drupal core | 11.4.13 |
| PHP | 8.3 (IDE ran 8.3.37) |
| Database | MySQL 8.0 (IDE ran Percona 8.0.46). Drupal 11 needs MySQL 8.0+ or MariaDB 10.6+ |
| Composer | 2.x (IDE ran 2.11.1) |
| Node.js | 22 (IDE ran 22.23.2). Only needed to rebuild theme assets |
| Web root | `docroot/` |
| Install profile | `mecklenburg` (`docroot/profiles/custom/mecklenburg`) |

## Changes made in this copy for Drupal 11

- **Install profile:** `mecklenburg.info.yml` declared `core_version_requirement: ^9 || ^10`, so Drupal 11 would refuse it for a new install. Now `^10 || ^11`.
- **Config re-exported:** `config/default` was 437 items behind the running site (319 missing, 73 changed, 45 removed). It is now a fresh export of the working 11.4.13 site.
- **`config/fresh-install` added:** items Config Ignore keeps out of `config/default` but a brand-new site needs (see below).
- **Credentials blanked:** SearchStax key values and update token (see Secrets).
- **Removed:** the meck theme's `node_modules` (over GitHub's 100 MB file limit) and 72 hidden IDE backup folders.

## What is in the repo

- `composer.json`, `composer.lock`: PHP dependencies. `vendor/`, `docroot/core`, `docroot/modules/contrib`, `docroot/themes/contrib` and `docroot/libraries` are committed; run `composer install` anyway to restore a few gitignored build files (for example in the `ai` and `ai_ckeditor` modules).
- `config/default`: the site's configuration (sync directory; `settings.php` points at `../config`).
- `config/fresh-install`: 123 items for new installs only: 83 block placements, 3 webforms, 33 webform option lists, `system.site`, `meck_search.*` and menu link overrides. In this copy `system.site` sets the front page to `/user/login` and clears the 404 page, because the original targets (`/node/536`, `/404`) are content. **Never import this folder into a site that already has a database**: it would overwrite that site's blocks, webforms and site settings.
- `config/sites`, `config/site_type`, `config/envs`: Site Factory, site-type (publisher/subscriber) and per-environment config.
- `factory-hooks/`: Acquia Site Factory settings includes.
- `salt.txt`: the Drupal hash salt, read by Acquia's recommended settings. Keep this repo private.
- `docroot/modules/custom`: custom modules (43 `meck_*` modules are enabled).

### Config Ignore

Config Ignore (with export filtering) keeps these out of `config/default`: `acquia_connector.*`, `acquia_contenthub.admin_settings`, `block.*`, `cohesion_*`, the site-type split statuses, `core.menu.static_menu_link_overrides`, `meck_search.*`, `miniorange_*`, `oauth_*`, `shield.shield_enable`, `system.site`, `webform.webform.*`, `webform.webform_options.*`. A normal `drush config:import` leaves them alone on an existing site.

## Themes

| Theme | Location | Role | Base theme |
|---|---|---|---|
| `meck` | `docroot/themes/custom/meck` | Default front-end theme | `stable9` (core) |
| `meck_uswds` | `docroot/themes/custom/meck_uswds` | USWDS-based theme | `uswds` |
| `uswds` | `docroot/themes/contrib/uswds` | Base for `meck_uswds` | `classy` |
| `classy` | `docroot/themes/contrib/classy` | Base for `uswds` | `stable` |
| `stable` | `docroot/themes/contrib/stable` | Base for `classy` | none |
| `gin` | `docroot/themes/contrib/gin` | Admin theme | `claro` (core) |
| `claro`, `stable9` | `docroot/core/themes` | Core themes | |

`meck` also needs core's Components (single-directory components) module. Compiled assets are committed (`meck/dist`, `meck_uswds/assets`), so the themes work without Node.

## Not included

- The database and uploaded files (`docroot/sites/*/files`). Do not commit them: the database holds user accounts.
- `docroot/themes/custom/meck/node_modules` (recreate with `yarn install`).
- Secrets (next section).

## Secrets to set per environment

Set these in the Acquia environment (for example a `secrets.settings.php` in the environment's `/mnt/files/` folder, or the admin UI). Do not commit them.

- SearchStax: the `key_value` of keys `searchstax_solr_connector_credentials` and `searchstax_analytics_credentials`, and `backend_config.connector_config.update_token` on `search_api.server.searchstax_studio_stage_server`. They are blank in this copy.
- Acquia Connector, Acquia Content Hub, OAuth and miniOrange SSO settings (kept out of git by Config Ignore).

## Move to another Acquia environment

### 1. Deploy the code

```bash
git clone https://github.com/MeckNC/D11.git && cd D11
git remote add acquia <the environment's Acquia git URL>
git push acquia main
```

Then deploy that branch to the environment in the Acquia Cloud UI. On the environment, run `composer install` only if your build process does not already.

### 2a. Copy of the existing site (database and files)

1. Import the database dump, for example `gunzip -c dump.sql.gz | drush sql:cli`, or use the Cloud UI database import.
2. Copy the files into the environment's files folder (for example with `rsync` or `acli push:files`).
3. Run:

```bash
drush deploy          # database updates, config import, cache rebuild, deploy hooks
drush user:login
```

Between environments of the same Acquia application, the Cloud UI can copy the database and files directly.

### 2b. Fresh install (no content)

Run `bash scripts/d11-fresh-install.sh` from the repo root. **It replaces the current database.** It installs the `mecklenburg` profile, sets the site UUID, enables themes and contrib/core modules first, imports `config/default`, then imports `config/fresh-install` with Config Ignore paused. Read the comments in the script for why each step is needed. Then log in with `drush user:login` (from `docroot/`).

On Site Factory, create new sites from the Factory UI instead.

After a fresh install:

- There is no content. Set the front page and 404 page again once pages exist (Configuration > Basic site settings).
- Placed custom blocks whose block content does not exist yet show as broken or missing until that content is created.
- Set the secrets above, then reindex search: `drush search-api:index`.

This was tested on an Acquia Cloud IDE (Acquia MEO) on 2026-11-24. `settings.php` falls back to MEO's `<group>-settings.common.inc` when the classic `<group>-settings.inc` is missing.

## Local development (DDEV, optional)

`.ddev/config.yaml` still pins MariaDB 10.3 and Node 16, which are too old for Drupal 11. Update it first:

```bash
ddev config --database=mysql:8.0 --nodejs-version=22
ddev start
ddev composer install
```

Then follow 2a or 2b with `ddev drush`.

## Theme development

### meck (Yarn, webpack, Storybook)

```bash
cd docroot/themes/custom/meck
yarn install
npm run build     # production build into dist/
npm run develop   # webpack watch plus Storybook on port 6006
```

Other scripts: `npm run lint`, `npm run test`, `npm run format`, `npm run build-storybook`.

### meck_uswds (npm, Sass)

```bash
cd docroot/themes/custom/meck_uswds
npm ci
npm run build     # compiles CSS and tokens, copies USWDS JS, images and fonts into assets/
```

## Notes

- Hidden IDE backup folders (names like `.something-backup-<timestamp>`) were removed and are ignored via `.gitignore`.
- The codebase was built for Acquia Site Factory (`acsf` modules, `meck_acsf`, `config/sites`, `factory-hooks/`). On a plain Acquia Cloud environment these stay enabled; the running IDE site already works with them outside Site Factory.
- The repo root also holds working files from development (zip files, logs, `composer.json.pre-*` backups). Drupal does not use them.
