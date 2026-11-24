#!/bin/bash
set -e
set -E

function __add_user() {
  local user_role="$1"
  local user_name="$2"
  local user_mail="$3"
  local user_pass="$4"
  ssh -t $REMOTE "export DRUSH_PATHS_CACHE_DIRECTORY=$CACHE_DIR && cd $SITE_DIR && drush acsf-tools:mlc ucrt \"$user_name\" \"password=$user_pass\" --concurrency-limit=5"
  ssh -t $REMOTE "export DRUSH_PATHS_CACHE_DIRECTORY=$CACHE_DIR && cd $SITE_DIR && drush acsf-tools:mlc user-add-role \"'$user_role' '$user_name'\" --concurrency-limit=5"
}

echo "Creating test users..."
__add_user "administrator" "dev.admin" "dev.admin@nomail.invalid" "Perficient1!"
__add_user "content_contributor" "dev.content_contrib" "dev.content_contrib@nomail.invalid" "Perficient1!"
__add_user "public_information_officer" "dev.pio" "dev.pio@nomail.invalid" "Perficient1!"
__add_user "webmaster" "dev.webmaster" "dev.webmaster@nomail.invalid" "Perficient1!"
__add_user "blog_admin" "dev.blog_admin" "dev.blog_admin@nomail.invalid" "Perficient1!"
__add_user "blog_contributor" "dev.blog_contributor" "dev.blog_contributor@nomail.invalid" "Perficient1!"
__add_user "content_admin" "dev.content_admin" "dev.content_admin@nomail.invalid" "Perficient1!"
__add_user "department_services_contributor" "dev.department_services_contributor" "dev.department_services_contributor@nomail.invalid" "Perficient1!"
__add_user "facilities_contributor" "dev.facilities_contributor" "dev.facilities_contributor@nomail.invalid" "Perficient1!"
__add_user "pages_contributor" "dev.pages_contributor" "dev.pages_contributor@nomail.invalid" "Perficient1!"
echo "Completed creating test users"
