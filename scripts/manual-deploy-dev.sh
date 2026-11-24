#!/bin/bash
set -ev

function __deploy() {
  local site="$1"

  drush $site cr
  drush $site updb -y
  drush $site cim -y || drush $site cim -y
  drush $site cim -y
  drush $site cr
  drush $site sapi-r
}

echo ""
echo "======= Template Site ======="
__deploy "@template.01dev"
echo ""
echo "======= Demo Site ======="
__deploy "@demo.01dev"
echo ""
echo "======= Uat Site ======="
__deploy "@uat.01dev"
echo ""
echo "======= County Site ======="
__deploy "@county.01dev"
echo ""
echo "======= Hub Site ======="
__deploy "@hub.01dev"

function __add_user() {
  local user_role="$1"
  local user_name="$2"
  local user_mail="$3"
  local user_pass="$4"
  vendor/bin/drush @template.01dev user:create $user_name --mail="$user_mail" --password="$user_pass" --mail="$user_mail" > /dev/null 2>&1 || true
  vendor/bin/drush @template.01dev user-add-role $user_role $user_name > /dev/null 2>&1 || true

  vendor/bin/drush @demo.01dev user:create $user_name --mail="$user_mail" --password="$user_pass" --mail="$user_mail" > /dev/null 2>&1 || true
  vendor/bin/drush @demo.01dev user-add-role $user_role $user_name > /dev/null 2>&1 || true

  vendor/bin/drush @county.01dev user:create $user_name --mail="$user_mail" --password="$user_pass" --mail="$user_mail" > /dev/null 2>&1 || true
  vendor/bin/drush @county.01dev user-add-role $user_role $user_name > /dev/null 2>&1 || true

  vendor/bin/drush @uat.01dev user:create $user_name --mail="$user_mail" --password="$user_pass" --mail="$user_mail" > /dev/null 2>&1 || true
  vendor/bin/drush @uat.01dev user-add-role $user_role $user_name > /dev/null 2>&1 || true

  vendor/bin/drush @hub.01dev user:create $user_name --mail="$user_mail" --password="$user_pass" --mail="$user_mail" > /dev/null 2>&1 || true
  vendor/bin/drush @hub.01dev user-add-role $user_role $user_name > /dev/null 2>&1 || true
}

echo "Creating test users..."
__add_user "administrator" "dev.admin" "dev.admin@nomail.invalid" "Perficient1!"
__add_user "content_contributor" "dev.content_contrib" "dev.content_contrib@nomail.invalid" "Perficient1!"
__add_user "public_information_officer" "dev.pio" "dev.pio@nomail.invalid" "Perficient1!"
__add_user "webmaster" "dev.webmaster" "dev.webmaster@nomail.invalid" "Perficient1!"
echo "Completed creating test users"

vendor/bin/drush @template.01dev pmu acquia_connector -y && vendor/bin/drush @template.01dev en acquia_connector -y
vendor/bin/drush @demo.01dev pmu acquia_connector -y && vendor/bin/drush @demo.01dev en acquia_connector -y
vendor/bin/drush @county.01dev pmu acquia_connector -y && vendor/bin/drush @county.01dev en acquia_connector -y
vendor/bin/drush @uat.01dev pmu acquia_connector -y && vendor/bin/drush @uat.01dev en acquia_connector -y
vendor/bin/drush @hub.01dev pmu acquia_connector -y && vendor/bin/drush @hub.01dev en acquia_connector -y
