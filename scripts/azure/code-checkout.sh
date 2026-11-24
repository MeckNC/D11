#!/usr/bin/env bash

set -evx

. "$SCRIPT_DIR"/azure/common.sh

# Deploy artifact to Acquia env.
printf "🚧 Initiating Code update ${ACQUIA_TARGET_ENV} environment \n"

echo "Register Site Factory API credentials"
acli auth:acsf-login --no-interaction --verbose --username=${ACSF_API_USERNAME} --key=${ACSF_API_KEY} --factory-url=${ACSF_FACTORY_URL}
# Start an update.
acli auth:acsf-login --no-interaction --verbose --username=${ACSF_API_USERNAME} --key=${ACSF_API_KEY} --factory-url=${ACSF_FACTORY_URL}
task_id=$(acli acsf:updates:start --sites_ref="$ACQUIA_BRANCH_NAME" --sites_type="code" --no-interaction | jq -r '.task_id')

# To avoid infinite loop, following logic will wait for site factory update status to get normal for five min
# (twenty retries each after fifteen seconds) and then time out.
num_try=0
# Get update progress
while [ $(acli acsf:updates:status "${task_id}" -n | jq -r '.percentage') != '100' ]
do
  printf "🟡 🕘 Waiting for the site factory update to be completed...\n"
  sleep 30
  num_try=$((num_try+1))
  if [ $num_try = 30 ]
  then
    printf "❌ Timed out while waiting for site factory update to be completed\n"
    echo "Check your site factory update status:"
    echo "$ACSF_FACTORY_URL/admin/gardens/site-update/progress"
  fi
done

update_status=$(acli acsf:updates:status "${task_id}" -n | jq -r '.statuses.completed')
if [ "${update_status}" != "1" ]; then
  handle_error "🔴 Site factory update failed"
else
  success_message "🎯 Site factory update successful."
fi

echo "Remove Site Factory API credentials"
acli auth:acsf-logout --no-interaction --verbose

set +vx
