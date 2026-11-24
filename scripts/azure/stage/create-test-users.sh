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
__add_user "administrator" "stage.admin" "stage.admin@nomail.invalid" "Perficient1!"
__add_user "content_contributor" "stage.content_contrib" "stage.content_contrib@nomail.invalid" "Perficient1!"
__add_user "public_information_officer" "stage.pio" "stage.pio@nomail.invalid" "Perficient1!"
__add_user "webmaster" "stage.webmaster" "stage.webmaster@nomail.invalid" "Perficient1!"
__add_user "blog_admin" "stage.blog_admin" "stage.blog_admin@nomail.invalid" "Perficient1!"
__add_user "blog_contributor" "stage.blog_contributor" "stage.blog_contributor@nomail.invalid" "Perficient1!"
__add_user "content_admin" "stage.content_admin" "stage.content_admin@nomail.invalid" "Perficient1!"
__add_user "department_services_contributor" "stage.department_services_contributor" "stage.department_services_contributor@nomail.invalid" "Perficient1!"
__add_user "facilities_contributor" "stage.facilities_contributor" "stage.facilities_contributor@nomail.invalid" "Perficient1!"
__add_user "pages_contributor" "stage.pages_contributor" "stage.pages_contributor@nomail.invalid"
echo "Completed creating test users"
