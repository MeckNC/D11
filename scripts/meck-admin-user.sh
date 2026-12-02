#!/bin/bash
# Creates (or updates) one administrator account on each listed site.
#
# Usage, on Stage over SSH (from /var/www/html):
#   bash scripts/meck-admin-user.sh EMAIL [SITE_URL ...]
# With no site URLs: County, Parks and Historic Landmarks on MEO Stage.
#
# The account's user name is the email's part before "@". It gets the
# Administrator role and no password: the script prints a one-time sign-in
# link for each site, where you set your own password. An account that
# already exists (same email) keeps its password and only gets the role.
# Fresh installs can do the same: MECK_ADMIN_EMAIL=... bash scripts/d11-fresh-install.sh
set -o pipefail
EMAIL="$1"; shift
if [[ ! "$EMAIL" =~ ^[^@[:space:]]+@[^@[:space:]]+\.[^@[:space:]]+$ ]]; then
  echo "Usage: bash scripts/meck-admin-user.sh EMAIL [SITE_URL ...]" >&2
  exit 1
fi
NAME="${EMAIL%@*}"
SITES=("$@")
if [ ${#SITES[@]} -eq 0 ]; then
  SITES=(
    https://county-mecklenburgmeostage.prod.acquia-sites.com
    https://parks-mecklenburgmeostage.prod.acquia-sites.com
    https://hlc-mecklenburgmeostage.prod.acquia-sites.com
  )
fi
cd "$(dirname "$0")/.." || exit 1
FAILED=0
for URI in "${SITES[@]}"; do
  echo "== $URI"
  EXISTING=$(drush --uri="$URI" user:information --mail="$EMAIL" --field=name 2>/dev/null | tail -1)
  if [ -n "$EXISTING" ]; then
    echo "Account $EXISTING exists; making sure it is an administrator."
    ACCOUNT="$EXISTING"
  else
    if ! drush --uri="$URI" user:create "$NAME" --mail="$EMAIL"; then
      echo "Could not create $NAME on $URI." >&2
      FAILED=1
      continue
    fi
    ACCOUNT="$NAME"
  fi
  drush --uri="$URI" user:unblock "$ACCOUNT" >/dev/null 2>&1
  if ! drush --uri="$URI" user:role:add administrator "$ACCOUNT"; then
    FAILED=1
    continue
  fi
  echo "One-time sign-in link (set your password there):"
  drush --uri="$URI" user:login --name="$ACCOUNT" --no-browser
done
exit $FAILED
