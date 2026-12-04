#!/bin/bash
# Fresh, no-content install of this site (tested on Acquia Cloud IDE, Drupal 11.4.13;
# updated Nov. 30, 2026 for the config splits and Config Ignore's search entries).
# WARNING: replaces the current database. Usage: bash scripts/d11-fresh-install.sh
set -o pipefail
cd "$(dirname "$0")/../docroot" || exit 1
# Folders of its own, so several sites can install at once (batch builds,
# Dec. 2026).
SRC=$(mktemp -d /tmp/cfg-merged.XXXXXX) || exit 1
CI=$(mktemp -d /tmp/ci.XXXXXX) || exit 1
trap 'rm -rf "$SRC" "$CI"' EXIT
cp ../config/default/*.yml ../config/fresh-install/*.yml $SRC/
# On Acquia environments the code is read-only and cp keeps that: make the
# copies writable, or the edits below fail silently (Dec. 1, 2026, Stage).
chmod -R u+w $SRC || exit 1
# Leave out config that needs a module only a site split turns on (the hl and
# parkandrec splits add meck_property_page and meck_park, so for example the
# Meck Historic Property display), and config that depends on what is left out.
# Those sites get it from their own setup steps (scripts/STAGING.md).
SRC=$SRC php -r '
require "../vendor/autoload.php";
$src = getenv("SRC");
$ext = Symfony\Component\Yaml\Yaml::parseFile("$src/core.extension.yml");
$on = array_merge(array_keys($ext["module"]), array_keys($ext["theme"] ?? []), ["core"]);
$gone = [];
do {
  $more = FALSE;
  foreach (glob("$src/*.yml") as $f) {
    $name = basename($f, ".yml");
    $d = Symfony\Component\Yaml\Yaml::parseFile($f) ?: [];
    $missing = array_diff($d["dependencies"]["module"] ?? [], $on);
    $needs = array_intersect($d["dependencies"]["config"] ?? [], $gone);
    if ($missing || $needs) {
      echo "left out: $name (needs " . implode(", ", array_merge($missing, $needs)) . ")\n";
      unlink($f);
      $gone[] = $name;
      $more = TRUE;
    }
  }
} while ($more);
' || exit 1
U=$(grep '^uuid:' $SRC/system.site.yml | awk '{print $2}')
YAML='require "../vendor/autoload.php"; $e = Symfony\Component\Yaml\Yaml::parseFile("../config/default/core.extension.yml");'
THEMES=$(php -r "$YAML echo implode(',', array_keys(\$e['theme']));")
CONTRIB=$(php -r "$YAML foreach (array_keys(\$e['module']) as \$n) { if (\$n !== 'mecklenburg' && !glob(\"modules/custom/{,*/,*/*/}\$n/\$n.info.yml\", GLOB_BRACE)) echo \"\$n \"; }")
# Stage keeps caches in memcache, outside the database: dropping the tables
# leaves the last attempt's container and config there, so modules looked
# installed without their tables and config "already existed" (Dec. 2026).
# Clear caches before and after the install, and before the first import.
drush cache:rebuild 2>/dev/null || echo "cache clear before the install skipped (no site yet)"
drush site:install mecklenburg -y --account-name=admin || exit 2
drush cache:rebuild || exit 2
drush config:set system.site uuid "$U" -y || exit 3
drush theme:enable -y "$THEMES" && drush config:set system.theme admin gin -y || exit 4
# Contrib/core first: many custom modules use them without declaring the dependency.
# Drush may error afterwards printing a module "configure" link; the modules are installed.
# migrate_tools goes last, on its own: its "configure" link needs
# migrate_plus's migration_group routes, which this codebase does not have,
# so Drush fails while printing it. Drupal installs a list of modules as one
# batch, so that error used to leave every module after it on without its
# tables (Stage, Dec. 2026: dblog's watchdog, menu_link_content_data).
# path_redirect_import needs migrate_tools, so it waits too (otherwise Drupal
# pulls migrate_tools back into the first batch).
CONTRIB_LAST=""
for m in migrate_tools path_redirect_import; do
  case " $CONTRIB " in *" $m "*) CONTRIB=$(echo " $CONTRIB " | sed "s/ $m / /"); CONTRIB_LAST="$CONTRIB_LAST $m" ;; esac
done
drush pm:enable -y $CONTRIB || exit 8
[ -z "$CONTRIB_LAST" ] || drush pm:enable -y $CONTRIB_LAST || echo "pm:enable$CONTRIB_LAST printed an error (migrate_tools' configure link); the repair below fills any missing tables"
# A pm:enable error can stop partway and leave a module on without its tables
# (Stage, Dec. 2026: dblog on, no watchdog table, so the config import failed
# when it logged). Create the missing tables of every module that is on.
drush php:eval '
$mh = \Drupal::moduleHandler();
$schema = \Drupal::database()->schema();
foreach (array_keys($mh->getModuleList()) as $m) {
  $mh->loadInclude($m, "install");
  $f = $m . "_schema";
  if (!function_exists($f)) { continue; }
  foreach ($f() as $t => $spec) {
    if (!$schema->tableExists($t)) { $schema->createTable($t, $spec); echo "created missing table $t ($m)\n"; }
  }
}
$etm = \Drupal::entityTypeManager();
$up = \Drupal::entityDefinitionUpdateManager();
foreach ($etm->getDefinitions() as $id => $type) {
  $table = $type->getBaseTable();
  if ($table && !$schema->tableExists($table) && $etm->getStorage($id) instanceof \Drupal\Core\Entity\Sql\SqlContentEntityStorage) {
    $up->installEntityType($type);
    echo "created missing entity tables for $id\n";
  }
}' || exit 4
drush entity:delete crop -y; drush entity:delete media -y
drush config:set jsonapi_extras.settings validate_configuration_integrity 0 -y
CFG_SOURCE=$SRC drush php:script ../scripts/uuid-sync.php
# Config Ignore off for the first import too: it keeps search_api.*,
# searchstax.*, meck_colors.* and others out of imports on running sites, but
# a new site needs them (facets and search views depend on the index). Config
# Ignore reads its list from the config being imported, so the merged folder
# gets an empty list here; the steps below put the real one back. The index
# stays read-only outside Dev (docroot/sites/settings/global.settings.php), so
# nothing is written to SearchStax.
SRC=$SRC php -r '
require "../vendor/autoload.php";
$f = getenv("SRC") . "/config_ignore.settings.yml";
$d = Symfony\Component\Yaml\Yaml::parseFile($f);
$d["ignored_config_entities"] = [];
file_put_contents($f, Symfony\Component\Yaml\Yaml::dump($d, 4, 2)) !== FALSE || exit(1);
' || { echo "Could not empty the Config Ignore list in $SRC"; exit 1; }
drush php:eval "\Drupal::configFactory()->getEditable('config_ignore.settings')->set('ignored_config_entities', [])->save();"
drush cache:rebuild || exit 5
drush config:import -y --source=$SRC || exit 5
# Some referenced_image displays block the partial import; the final full import recreates them.
for c in $(drush sqlq "SELECT name FROM config WHERE name LIKE 'core.entity_view_display.%.referenced_image'"); do drush config:delete $c -y; done
# Config Ignore filters blocks and system.site, so import those with it paused.
drush php:eval "\Drupal::configFactory()->getEditable('config_ignore.settings')->set('ignored_config_entities', [])->save();"
CFG_SOURCE=../config/fresh-install drush php:script ../scripts/uuid-sync.php
drush config:import --partial --source=../config/fresh-install -y; R=$?
cp -f ../config/default/config_ignore.settings.yml "$CI"/ && chmod u+w "$CI"/*.yml && drush config:import --partial --source="$CI" -y
[ $R -eq 0 ] || exit 6
# Final full import with Config Ignore on, from the filtered folder (so config
# for split-only modules stays out) with the real Config Ignore list back.
cp -f ../config/default/config_ignore.settings.yml $SRC/ && chmod u+w $SRC/config_ignore.settings.yml
drush config:import -y --source=$SRC || exit 7
# Modules a site split switches on during the import (Parks: meck_park and
# meck_property_page) are installed without their own default config, and
# the split folders are empty, so create what they are missing (Dec. 2026).
SPLIT_MODULES=$(php -r '
require "../vendor/autoload.php";
$m = [];
foreach (glob("../config/default/config_split.config_split.*.yml") as $f) {
  $m = array_merge($m, array_keys(Symfony\Component\Yaml\Yaml::parseFile($f)["module"] ?? []));
}
echo implode(" ", array_unique($m));')
[ -z "$SPLIT_MODULES" ] || drush php:script ../scripts/meck-install-missing-config.php -- $SPLIT_MODULES || exit 7
# An administrator account for the person running the install (optional):
# MECK_ADMIN_EMAIL=name@mecklenburgcountync.gov bash scripts/d11-fresh-install.sh
if [ -n "${MECK_ADMIN_EMAIL:-}" ]; then
  bash ../scripts/meck-admin-user.sh "$MECK_ADMIN_EMAIL" "${DRUSH_OPTIONS_URI:-default}" || echo "Admin account not created; run scripts/meck-admin-user.sh."
fi
# Can this site index? Sets its search name; warns (never fails the
# install) when this environment's SearchStax write token is missing.
drush php:script ../scripts/meck-search-check.php -- --fix \
  || echo "SEARCH WARNING: this site cannot index yet; see the SEARCH_PROBLEM line above."
drush cache:rebuild && echo INSTALL_OK
