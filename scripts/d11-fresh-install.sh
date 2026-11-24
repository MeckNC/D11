#!/bin/bash
# Fresh, no-content install of this site (tested on Acquia Cloud IDE, Drupal 11.4.13).
# WARNING: replaces the current database. Usage: bash scripts/d11-fresh-install.sh
set -o pipefail
cd "$(dirname "$0")/../docroot" || exit 1
SRC=/tmp/cfg-merged; rm -rf $SRC; mkdir $SRC; cp ../config/default/*.yml ../config/fresh-install/*.yml $SRC/
U=$(grep '^uuid:' $SRC/system.site.yml | awk '{print $2}')
YAML='require "../vendor/autoload.php"; $e = Symfony\Component\Yaml\Yaml::parseFile("../config/default/core.extension.yml");'
THEMES=$(php -r "$YAML echo implode(',', array_keys(\$e['theme']));")
CONTRIB=$(php -r "$YAML foreach (array_keys(\$e['module']) as \$n) { if (\$n !== 'mecklenburg' && !glob(\"modules/custom/{,*/,*/*/}\$n/\$n.info.yml\", GLOB_BRACE)) echo \"\$n \"; }")
drush site:install mecklenburg -y --account-name=admin || exit 2
drush config:set system.site uuid "$U" -y || exit 3
drush theme:enable -y "$THEMES" && drush config:set system.theme admin gin -y || exit 4
# Contrib/core first: many custom modules use them without declaring the dependency.
# Drush may error afterwards printing a module "configure" link; the modules are installed.
drush pm:enable -y $CONTRIB || echo 'pm:enable reported an error; continuing'
drush entity:delete crop -y; drush entity:delete media -y
drush config:set jsonapi_extras.settings validate_configuration_integrity 0 -y
CFG_SOURCE=$SRC drush php:script ../scripts/uuid-sync.php
drush config:import -y --source=$SRC || exit 5
# Some referenced_image displays block the partial import; the final full import recreates them.
for c in $(drush sqlq "SELECT name FROM config WHERE name LIKE 'core.entity_view_display.%.referenced_image'"); do drush config:delete $c -y; done
# Config Ignore filters blocks, webforms and system.site, so import those with it paused.
drush php:eval "\Drupal::configFactory()->getEditable('config_ignore.settings')->set('ignored_config_entities', [])->save();"
CFG_SOURCE=../config/fresh-install drush php:script ../scripts/uuid-sync.php
drush config:import --partial --source=../config/fresh-install -y; R=$?
mkdir -p /tmp/ci && cp ../config/default/config_ignore.settings.yml /tmp/ci/ && drush config:import --partial --source=/tmp/ci -y
[ $R -eq 0 ] || exit 6
drush config:import -y || exit 7
drush cache:rebuild && echo INSTALL_OK
