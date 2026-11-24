#!/usr/bin/env bash

set -ev
git status
git stash

$BLT_DIR/bin/blt artifact:deploy --commit-msg "Automated commit by Azure Devops for Build $BUILD_BUILDID of workflow $BUILD_DEFINITIONNAME" --branch "$AZURE_DEVOPS_REF_NAME-build" --no-interaction --verbose

set +v
