#!/usr/bin/env bash
# Runs scripts/meck-content-compare.php on every site, one at a time.
#   bash /var/www/html/scripts/meo-content-compare-all.sh &> /shared/logs/content-compare.log
# Summary lines start with COMPARE; missing addresses per site are in
# /shared/logs/content-compare/<site>.csv.
set -uo pipefail
cd "${MEO_ROOT:-/var/www/html}" || exit 1
DRUSH=./vendor/bin/drush; [ -x "$DRUSH" ] || DRUSH=drush
hosts=$(cd docroot/sites && php -r '
  $sites = []; @include "sites.php"; $p = [];
  foreach ($sites as $h => $d) { $a = (bool) preg_match("/\.acquia-sites\.com$/", $h); if (!isset($p[$d]) || ($a && !$p[$d][1])) { $p[$d] = [$h, $a]; } }
  ksort($p); foreach ($p as $x) { echo $x[0], PHP_EOL; }')
echo "$(date '+%F %T') compare start"
for h in $hosts; do
  timeout 1800 "$DRUSH" --uri="https://$h" php:script scripts/meck-content-compare.php 2>&1 | grep -v '^\s*$'
done
echo "$(date '+%F %T') compare done"
