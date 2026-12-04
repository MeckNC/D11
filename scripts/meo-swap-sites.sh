#!/usr/bin/env bash
# Swaps the content of two sites in this environment: their databases and
# their public files folders. For sites whose content was built on the wrong
# site (Stage dss and dssmain, Dec. 4, 2026).
#
#   bash scripts/meo-swap-sites.sh dss dssmain            (checks only)
#   bash scripts/meo-swap-sites.sh dss dssmain --apply
#
# Backs up both databases first (/mnt/files/<group>.<env>/backups/swap-*),
# then: dump A and B, load A's dump into B and B's into A, swap the two files
# folders, clear caches, run database updates, set each site's search name
# (it comes from the address) and re-index both. Prints counts before and
# after. Never touches any other site.
set -euo pipefail

A="${1:?site A}"; B="${2:?site B}"; APPLY="${3:-}"
ROOT="${MEO_ROOT:-/var/www/html}"
cd "$ROOT"
DRUSH=./vendor/bin/drush; [ -x "$DRUSH" ] || DRUSH=drush
ENV_DIR="/mnt/files/${AH_SITE_GROUP:?}.${AH_SITE_ENVIRONMENT:?}"
uri() { echo "https://$1-mecklenburgmeostage.prod.acquia-sites.com"; }
[ "${AH_SITE_ENVIRONMENT}" = "stage" ] || uri() { echo "https://$1-mecklenburgmeo${AH_SITE_ENVIRONMENT}.prod.acquia-sites.com"; }

counts() {
  "$DRUSH" --uri="$(uri "$1")" php:eval 'echo implode(", ", array_map(fn($t, $c) => "$t $c", array_keys($r = \Drupal::database()->query("SELECT type, COUNT(*) FROM {node_field_data} WHERE default_langcode = 1 GROUP BY type")->fetchAllKeyed()), $r)), " | site name: ", \Drupal::config("system.site")->get("name");' 2>/dev/null | tail -1
}
files_dir() {
  "$DRUSH" --uri="$(uri "$1")" php:eval 'echo realpath(\Drupal::service("file_system")->realpath("public://"));' 2>/dev/null | tail -1
}

echo "== Before"
echo "  $A: $(counts "$A")"
echo "  $B: $(counts "$B")"
FA=$(files_dir "$A"); FB=$(files_dir "$B")
echo "  files: $A=$FA  $B=$FB"
[ -n "$FA" ] && [ -n "$FB" ] && [ "$FA" != "$FB" ] || { echo "Could not tell the two files folders apart; nothing changed."; exit 1; }

if [ "$APPLY" != "--apply" ]; then
  echo "Checks only; run again with --apply to swap."
  exit 0
fi

STAMP=$(date +%Y%m%d-%H%M%S)
BK="$ENV_DIR/backups/swap-$A-$B-$STAMP"
mkdir -p "$BK"
echo "== Backups in $BK"
"$DRUSH" --uri="$(uri "$A")" sql-dump --gzip --result-file="$BK/$A.sql" >/dev/null
"$DRUSH" --uri="$(uri "$B")" sql-dump --gzip --result-file="$BK/$B.sql" >/dev/null
ls -la "$BK"

echo "== Swapping databases"
"$DRUSH" --uri="$(uri "$A")" sql-drop -y >/dev/null
zcat "$BK/$B.sql.gz" | "$DRUSH" --uri="$(uri "$A")" sql-cli
"$DRUSH" --uri="$(uri "$B")" sql-drop -y >/dev/null
zcat "$BK/$A.sql.gz" | "$DRUSH" --uri="$(uri "$B")" sql-cli

echo "== Swapping files folders"
mv "$FA" "$FA.swap-$STAMP"
mv "$FB" "$FA"
mv "$FA.swap-$STAMP" "$FB"

for s in "$A" "$B"; do
  u=$(uri "$s")
  "$DRUSH" --uri="$u" cr >/dev/null
  "$DRUSH" --uri="$u" updb -y >/dev/null 2>&1 || true
  "$DRUSH" --uri="$u" php:script scripts/meck-search-check.php -- --fix 2>&1 | grep -E '^SEARCH_' || true
  "$DRUSH" --uri="$u" search-api:clear content -q >/dev/null 2>&1 || true
  "$DRUSH" --uri="$u" search-api:index content -q >/dev/null 2>&1 || true
  "$DRUSH" --uri="$u" cr >/dev/null
done

echo "== After"
echo "  $A: $(counts "$A")"
echo "  $B: $(counts "$B")"
echo "Backups: $BK (restore: zcat <file>.sql.gz | drush --uri=<site> sql-cli)"
