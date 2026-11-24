#!/usr/bin/env bash

set -evx

. "$SCRIPT_DIR"/azure/common.sh

# @todo Get destination environment from ENV variable.
export ACQUIA_CLOUD_TARGET_ENVIRONMENT_ID="${ACQUIA_APPLICATION_NAME}.${ACQUIA_TARGET_ENV}"

git status
git diff
git stash

export ACLI_PUSH_ARTIFACT_COMMIT_MSG="Automated commit by Azure Pipeline for Build ${BUILD_BUILDID} of pipeline ${BUILD_DEFINITIONNAME}"

# Build and push a code artifact to a Cloud Platform environment.
acli push:artifact --destination-git-branch="$ACQUIA_BRANCH_NAME" --no-interaction --verbose

set +vx
