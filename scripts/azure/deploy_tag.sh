#!/usr/bin/env bash

set -ev

$BLT_DIR/bin/blt artifact:deploy --commit-msg "Automated commit by Azure Devops for Build $BUILD_BUILDID of workflow $BUILD_DEFINITIONNAME" --tag "$AZURE_DEVOPS_REF_NAME" --ignore-dirty --no-interaction --verbose

set +v
