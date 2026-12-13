#!/usr/bin/env bash
# Syncs the Acquia DAM collections that are due on every site (Document List
# and Photo Gallery blocks that list a DAM collection; meck_dam_collections).
#
# For an Acquia Cloud scheduled job in each environment (Scheduled jobs),
# every 5 minutes:
#   bash /var/www/html/scripts/meo-dam-collections-sync.sh &>> /shared/logs/meo-dam-collections-sync.log
#   */5 * * * *
#
# This is lighter than full cron (meo-cron-all.sh, every 30 minutes): it only
# runs "drush meck-dam:collections-sync", which reads the collections whose
# interval (meck_dam_collections.settings:sync_interval, default 300 s) has
# passed. Full cron does the same from hook_cron, so nothing breaks if this
# job is missing; changes then show within 30 minutes instead of 5.
#
# - Sites come from docroot/sites/sites.php, like meo-cron-all.sh.
# - A lock stops a run starting while the last one is still going.
# - A site without the module is skipped.
set -uo pipefail

ROOT="${MEO_ROOT:-/var/www/html}"
PER_SITE="${MEO_DAM_SYNC_TIMEOUT:-240}"
LOCK="${TMPDIR:-/tmp}/meo-dam-collections-sync.lock"

cd "$ROOT" || { echo "No code root at $ROOT"; exit 1; }
DRUSH=./vendor/bin/drush; [ -x "$DRUSH" ] || DRUSH=drush

exec 9> "$LOCK"
if ! flock -n 9; then
  echo "$(date '+%F %T') the last DAM collection sync is still running; skipped."
  exit 0
fi

mapfile -t URIS < <(cd docroot/sites && php -r '
  $sites = []; @include "sites.php";
  $pick = [];
  foreach ($sites as $host => $dir) {
    $acq = (bool) preg_match("/\.acquia-sites\.com$/", $host);
    if (!isset($pick[$dir]) || ($acq && !$pick[$dir][1])) { $pick[$dir] = [$host, $acq]; }
  }
  ksort($pick);
  foreach ($pick as $p) { echo "https://", $p[0], PHP_EOL; }
')

echo "$(date '+%F %T') DAM collection sync on ${#URIS[@]} site(s)"
for uri in "${URIS[@]}"; do
  out=$(timeout "$PER_SITE" "$DRUSH" --uri="$uri" meck-dam:collections-sync 2>&1)
  code=$?
  if echo "$out" | grep -q 'is not defined'; then
    continue
  fi
  if [ $code -ne 0 ]; then
    echo "  FAILED $uri: $(echo "$out" | tail -n 2 | tr '\n' ' ')"
  elif ! echo "$out" | grep -q 'Nothing due'; then
    echo "  $uri: $(echo "$out" | tr '\n' ';')"
  fi
done
echo "$(date '+%F %T') done"
