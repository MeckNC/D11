#!/usr/bin/env bash
# Runs Drupal cron on every site in this environment, one site at a time.
#
# For an Acquia Cloud scheduled job on MEO Stage (meo-stage > Scheduled jobs),
# every 30 minutes:
#   bash /var/www/html/scripts/meo-cron-all.sh &>> /shared/logs/meo-cron-all.log
#
# - Sites come from docroot/sites/sites.php (one address per site folder,
#   Acquia's own *.acquia-sites.com address first), like the deploy does.
# - A lock stops a run starting while the last one is still going.
# - Each site gets at most 10 minutes; one failing site does not stop the rest.
# - Prints one line per site and a summary; exits 1 if any site failed.
set -uo pipefail

ROOT="${MEO_ROOT:-/var/www/html}"
PER_SITE="${MEO_CRON_TIMEOUT:-600}"
LOCK="${TMPDIR:-/tmp}/meo-cron-all.lock"

cd "$ROOT" || { echo "No code root at $ROOT"; exit 1; }
DRUSH=./vendor/bin/drush; [ -x "$DRUSH" ] || DRUSH=drush

exec 9> "$LOCK"
if ! flock -n 9; then
  echo "$(date '+%F %T') cron for all sites is still running from the last time; skipped."
  exit 0
fi

# One address per site folder: the acquia-sites.com address if there is one.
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

if [ "${#URIS[@]}" -eq 0 ]; then
  echo "$(date '+%F %T') no sites found in sites.php; nothing run."
  exit 1
fi

echo "$(date '+%F %T') cron on ${#URIS[@]} site(s)"
ok=0; failed=()
for uri in "${URIS[@]}"; do
  start=$(date +%s)
  if out=$(timeout "$PER_SITE" "$DRUSH" --uri="$uri" cron -q 2>&1); then
    ok=$((ok + 1))
    echo "  ok     $uri ($(( $(date +%s) - start ))s)"
  else
    failed+=("$uri")
    echo "  FAILED $uri ($(( $(date +%s) - start ))s): $(echo "$out" | tail -n 2 | tr '\n' ' ')"
  fi
done

echo "$(date '+%F %T') done: $ok ok, ${#failed[@]} failed"
[ "${#failed[@]}" -eq 0 ]
