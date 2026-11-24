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

## What is in the repo

- `composer.json`, `composer.lock`: PHP dependencies. `vendor/`, `docroot/core`, `docroot/modules/contrib`, `docroot/themes/contrib` and `docroot/libraries` are committed, but run `composer install` anyway: a few build files are gitignored (for example in the `ai` and `ai_ckeditor` modules).
- `config/default`: exported site configuration (875 files). `settings.php` points the sync directory at `../config`.
- `config/sites`, `config/site_type`, `config/envs`: Acquia Site Factory per-site and per-environment overrides.
- `docroot/profiles/custom/mecklenburg`: the install profile.
- `docroot/modules/custom`: custom modules (43 `meck_*` modules are enabled).
- `.ddev/`: DDEV local environment config (needs updating, see Setup).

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

`meck` also needs core's Components (single-directory components) module.

Compiled theme assets are committed (`meck/dist`, `meck_uswds/assets`), so the themes work without Node. Rebuild only after changing theme source.

## Not included

- The database.
- Uploaded files (`docroot/sites/*/files`).
- `docroot/themes/custom/meck/node_modules`: excluded because it holds files over GitHub's 100 MB limit. Recreate it with `yarn install` (see Theme development).
- Environment secrets such as API keys or SSO settings, if the site uses them. Set these per environment; do not commit them.

## Setup

### 1. Get the code

```bash
git clone https://github.com/MeckNC/D11.git
cd D11
```

### 2. Local environment (DDEV)

`.ddev/config.yaml` still pins MariaDB 10.3 and Node 16, which are too old for Drupal 11. Update it before the first start:

```bash
ddev config --database=mysql:8.0 --nodejs-version=22
ddev start
ddev composer install
```

Without DDEV: PHP 8.3 with Drupal's required extensions, MySQL 8.0, Composer 2. Run `composer install`, point the web server at `docroot/`, and put database credentials in `docroot/sites/default/settings.local.php`.

### 3a. Full copy (with database and files)

```bash
ddev import-db --file=path/to/dump.sql.gz
ddev import-files --source=path/to/files.tar.gz
ddev drush deploy   # updb, config import, cache rebuild, deploy hooks
```

### 3b. Structure only (no database)

The `mecklenburg` profile implements `hook_install()`, so `drush site:install --existing-config` is not supported. Install the profile, match the site UUID, then import config:

```bash
ddev drush site:install mecklenburg -y
ddev drush config:set system.site uuid "$(grep '^uuid:' config/default/system.site.yml | awk '{print $2}')" -y
ddev drush config:import -y
```

If the import stops on entities the profile created (for example shortcut sets), delete them (`ddev drush entity:delete shortcut_set`) and run the import again.

This gives you content types, fields, views, block placements, menus and theme settings, but no content. Placed custom blocks whose content is missing show as broken until content is added.

### 4. Log in

```bash
ddev drush user:login
```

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

In DDEV, run these inside `ddev ssh`.

## Notes

- Hidden backup folders made in the IDE (names like `.something-backup-<timestamp>`) were removed from this copy and are ignored via `.gitignore`.
- The codebase was built for Acquia Site Factory (`meck_acsf` module, `config/sites`). On other hosting, Site Factory-specific modules or settings may need to be disabled or adjusted.
