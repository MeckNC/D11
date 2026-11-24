#!/bin/bash
set -ev

function __deploy() {
  local site="$1"

  drush $site cr
  drush $site updb -y
  drush $site cim -y || drush $site cim -y
  drush $site cim -y
  drush $site cr
}

echo ""
echo "======= Template Site ======="
__deploy "@template.01test"
echo ""
echo "======= Demo Site ======="
__deploy "@demo.01test"
echo ""
echo "======= Uat Site ======="
__deploy "@uat.01test"
echo ""
echo "======= County Site ======="
__deploy "@county.01test"
echo ""
echo "======= County Site ======="
__deploy "@hub.01test"

function __add_user() {
  local user_role="$1"
  local user_name="$2"
  local user_mail="$3"
  local user_pass="$4"
  vendor/bin/drush @template.01test user:create $user_name --mail="$user_mail" --password="$user_pass" --mail="$user_mail" > /dev/null 2>&1 || true
  vendor/bin/drush @template.01test user-add-role $user_role $user_name > /dev/null 2>&1 || true

  vendor/bin/drush @demo.01test user:create $user_name --mail="$user_mail" --password="$user_pass" --mail="$user_mail" > /dev/null 2>&1 || true
  vendor/bin/drush @demo.01test user-add-role $user_role $user_name > /dev/null 2>&1 || true

  vendor/bin/drush @county.01test user:create $user_name --mail="$user_mail" --password="$user_pass" --mail="$user_mail" > /dev/null 2>&1 || true
  vendor/bin/drush @county.01test user-add-role $user_role $user_name > /dev/null 2>&1 || true

  vendor/bin/drush @uat.01test user:create $user_name --mail="$user_mail" --password="$user_pass" --mail="$user_mail" > /dev/null 2>&1 || true
  vendor/bin/drush @uat.01test user-add-role $user_role $user_name > /dev/null 2>&1 || true

  vendor/bin/drush @hub.01test user:create $user_name --mail="$user_mail" --password="$user_pass" --mail="$user_mail" > /dev/null 2>&1 || true
  vendor/bin/drush @hub.01test user-add-role $user_role $user_name > /dev/null 2>&1 || true
}

echo "Creating test users..."
__add_user "administrator" "test.admin" "test.admin@nomail.invalid" "Perficient1!"
__add_user "content_contributor" "test.content_contrib" "test.content_contrib@nomail.invalid" "Perficient1!"
__add_user "public_information_officer" "test.pio" "test.pio@nomail.invalid" "Perficient1!"
__add_user "webmaster" "test.webmaster" "test.webmaster@nomail.invalid" "Perficient1!"
echo "Completed creating test users"

vendor/bin/drush @template.01test pmu acquia_connector -y && vendor/bin/drush @template.01test en acquia_connector -y
vendor/bin/drush @demo.01test pmu acquia_connector -y && vendor/bin/drush @demo.01test en acquia_connector -y
vendor/bin/drush @county.01test pmu acquia_connector -y && vendor/bin/drush @county.01test en acquia_connector -y
vendor/bin/drush @uat.01test pmu acquia_connector -y && vendor/bin/drush @uat.01test en acquia_connector -y
vendor/bin/drush @hub.01test pmu acquia_connector -y && vendor/bin/drush @hub.01test en acquia_connector -y
