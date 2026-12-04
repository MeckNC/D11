#!/usr/bin/env bash
# Empties and re-indexes the "content" search index on every site, one at a
# time (countynews, calendar and county first, so www's listings fill first).
#
#   bash /var/www/html/scripts/meo-reindex-all.sh &>> /shared/logs/meo-reindex.log
#
# Only for an environment whose sites index into their own SearchStax app
# (Stage with $meck_search_writable = TRUE): a read-only index is skipped.
# Each site: search check (sets its search name), clear, index, count.
set -uo pipefail

ROOT="${MEO_ROOT:-/var/www/html}"
cd "$ROOT" || { echo "No code root at $ROOT"; exit 1; }
DRUSH=./vendor/bin/drush; [ -x "$DRUSH" ] || DRUSH=drush

exec 9> "${TMPDIR:-/tmp}/meo-reindex-all.lock"
flock -n 9 || { echo "$(date '+%F %T') a re-index is already running; skipped."; exit 0; }

hosts=$(cd docroot/sites && php -r '
  $sites = []; @include "sites.php"; $p = [];
  foreach ($sites as $h => $d) { $a = (bool) preg_match("/\.acquia-sites\.com$/", $h); if (!isset($p[$d]) || ($a && !$p[$d][1])) { $p[$d] = [$h, $a]; } }
  ksort($p); foreach ($p as $x) { echo $x[0], PHP_EOL; }')
order=$( (for f in countynews calendar county; do echo "$hosts" | grep "^$f[-.]" ; done; echo "$hosts" | grep -v -E "^(countynews|calendar|county)[-.]") | awk 'NF && !seen[$0]++')

echo "$(date '+%F %T') re-index start"
failed=0
for h in $order; do
  u="https://$h"; s=$(date +%s)
  check=$("$DRUSH" --uri="$u" php:script scripts/meck-search-check.php -- --fix 2>&1 | grep -E '^SEARCH_' | tail -1)
  case "$check" in
    *SEARCH_PROBLEM*|*"reads production"*) echo "  skip   $h: $check"; failed=$((failed + 1)); continue ;;
  esac
  "$DRUSH" --uri="$u" search-api:clear content -q >/dev/null 2>&1
  timeout 1800 "$DRUSH" --uri="$u" search-api:index content --batch-size=50 -q >/dev/null 2>&1
  st=$("$DRUSH" --uri="$u" php:eval '$t = \Drupal\search_api\Entity\Index::load("content")->getTrackerInstance(); echo $t->getIndexedItemsCount(), "/", $t->getTotalItemsCount();' 2>&1 | tail -1)
  echo "  done   $h $st ($(( $(date +%s) - s ))s)"
done
echo "$(date '+%F %T') re-index done ($failed skipped)"
