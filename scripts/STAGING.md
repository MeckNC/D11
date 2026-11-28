# Staging (and later prod) steps

## Deploying code to MEO Stage

GitHub Actions workflow `.github/workflows/deploy-meo-stage.yml`: on GitHub,
**Actions > Deploy to MEO Stage > Run workflow** (the Azure DevOps
`deploy-*.yml` pipelines deploy to the old Site Factory, not MEO):

1. Pushes a branch or tag (default `main`) to the MEO application's Git as
   `stage-release` (plus a dated tag) and switches Stage to it.
2. Runs `drush updb` and `drush cr` on every Stage site (every domain on the
   Stage environment), five at a time.

It never runs `drush cim`, never touches search config or indexes and never
copies databases. Set up once in GitHub (Settings > Secrets and variables >
Actions): secrets `MEO_ACQUIA_API_KEY`, `MEO_ACQUIA_API_SECRET` and
`MEO_SSH_PRIVATE_KEY`, and variable `MEO_KNOWN_HOSTS` (host keys confirmed
by Acquia). Details at the top of the file. Confirm the environment alias
(`mecklenburgmeo.stage`) and the Git URL there before the first run.

A new Stage site also needs, once: to be associated with Stage in Acquia
Cloud (Sites), a D11 database (copied from the IDE or MEO Dev, not from the
old Site Factory prod), its files, and its secrets file in
`/mnt/files/<group>.stage/secrets.settings.php`. Then run the steps below.

Steps to run on staging after a deploy. They are not run on the IDE.
Run each with `--dry-run` first where offered, and check the output.

## Meck Historic Property pages (hl.mecknc.gov landmarks)

Needs PRs #121 (content type, import options) and #122 (hub pages left
out). The IDE keeps no landmark pages: Meck Historic Property Cards there
links to hl.mecknc.gov.

1. Add the Meck Historic Property content type and its fields (Area,
   Property type, Designation, Designation date, Year built, Architect or
   builder, Architectural style, Open to the public) and their vocabularies
   (only this config; no full config import). Re-running adds new fields to
   a site that already has the type:

   ```
   drush php:script scripts/meck-historic-property-config.php -- --dry-run
   drush php:script scripts/meck-historic-property-config.php
   drush cr
   ```

2. Import hl.mecknc.gov's landmarks as Meck Historic Property pages at
   `/historic-properties/...` (town and neighborhood hub pages left out):

   ```
   drush php:script scripts/meck-www-sync.php -- --source=https://hl.mecknc.gov --types=facility:meck_historic_property --path-prefix=/historic-properties --skip-parents --skip-category="Designated Historic Landmarks,Charlotte" --dry-run
   drush php:script scripts/meck-www-sync.php -- --source=https://hl.mecknc.gov --types=facility:meck_historic_property --path-prefix=/historic-properties --skip-parents --skip-category="Designated Historic Landmarks,Charlotte"
   ```

   Re-running updates the same pages; nothing is duplicated. Each page gets
   its Area (the town or neighborhood page above it on hl.mecknc.gov) and
   Property type (its other categories), and Designation "Designated
   historic landmark" when empty. Editors fill in the other details; a
   re-run keeps them. With Meck
   Historic Property Cards 1.0.1 (#124), each imported landmark shows once in
   the cards, linked to its page here.

3. Enable the cards block if the deploy has not: `drush en meck_historic_property_cards`.

## Meck Facility pages (one per building)

Needs PR #125 (Meck Facility Cards and scripts/meck-facility-pages.php)
and #122 (`--path-from-title`). Builds one Meck Facility page for each
building, from the copy Meck Facility Cards shows (copies on several county
sites become one page). See scripts/meck-facility-pages.php. Staging (and
later prod) only: the IDE keeps no facility pages, and Meck Facility Cards
there links to the county sites' copies.

```
drush en meck_facility_cards
drush php:script scripts/meck-facility-pages.php -- --dry-run
drush php:script scripts/meck-facility-pages.php
drush php:script scripts/meck-facility-listing.php -- --dry-run
drush php:script scripts/meck-facility-listing.php
```

## Blog turned off

The Blog content type and the Blog Admin and Blog Contributor roles are
removed from config/default (Blog had no content).
On a site that still has it, remove it without a full config import:

```
drush php:script scripts/meck-remove-blog.php -- --dry-run
drush php:script scripts/meck-remove-blog.php
drush cr
```

It stops if any Blog content exists or if search config would change.
