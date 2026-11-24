#!/bin/bash

set -e

. "$SCRIPT_DIR"/azure/common.sh

trap "trap_exit_section post_deploy" EXIT ERR
start_section post_deploy "🟢 Started to execute Post-deployment action(s) in Acquia Cloud"

export ACQUIA_CLOUD_TARGET_ENVIRONMENT_ID="${ACQUIA_APPLICATION_NAME}.${ACQUIA_TARGET_ENV}"

echo "🛫 Clearing all Drupal caches...\n"
acli remote:drush "${ACQUIA_CLOUD_TARGET_ENVIRONMENT_ID}" -- acsf-tools:mlc cache:rebuild --no-interaction --verbose --yes

echo "🚀 Running database updates...\n"
acli remote:drush "${ACQUIA_CLOUD_TARGET_ENVIRONMENT_ID}" -- acsf-tools:mlc updatedb --no-interaction --verbose --yes

echo "🚧 Importing configuration (1/3) ...\n"
acli remote:drush "${ACQUIA_CLOUD_TARGET_ENVIRONMENT_ID}" -- acsf-tools:mlc config:import --no-interaction --verbose --yes

echo "🚧 Importing configuration (2/3) ...\n"
acli remote:drush "${ACQUIA_CLOUD_TARGET_ENVIRONMENT_ID}" -- acsf-tools:mlc config:import --no-interaction --verbose --yes

echo "🛠️ Importing configuration (3/3) ...\n"
acli remote:drush "${ACQUIA_CLOUD_TARGET_ENVIRONMENT_ID}" -- acsf-tools:mlc config:import --no-interaction --verbose --yes

echo "🚔 Verifying configuration sync...\n"
acli remote:drush "${ACQUIA_CLOUD_TARGET_ENVIRONMENT_ID}" -- acsf-tools:mlc config:status --no-interaction --verbose

echo "⏰ Scheduling all search indexes for reindexing...\n"
acli remote:drush "${ACQUIA_CLOUD_TARGET_ENVIRONMENT_ID}" -- acsf-tools:mlc search-api:reset-tracker --no-interaction --verbose --yes

echo "🛡️ Enabling shield authentication...\n"
#acli remote:drush "${ACQUIA_CLOUD_TARGET_ENVIRONMENT_ID}" -- acsf-tools:mlc config:set "shield.settings shield_enable 1" "--no-interaction" --verbose --yes
#acli remote:ssh "${ACQUIA_CLOUD_TARGET_ENVIRONMENT_ID}" --verbose --yes
#drush acsf-tools:mlc "config:set" "'shield.settings' 'shield_enable' '1'" "--yes"
#logout

echo "🛫 Clearing all Drupal caches...\n"
acli remote:drush "${ACQUIA_CLOUD_TARGET_ENVIRONMENT_ID}" -- acsf-tools:mlc cache:rebuild --no-interaction --verbose

success_message "🎯 Post-deployment action(s) execution successful."

exit_section post_deploy
