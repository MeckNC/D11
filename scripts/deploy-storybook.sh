#!/usr/bin/env bash

if [ -z "$1" ]
  then
    echo "The deploy directory must be passed."
    exit 1
fi

DEPLOY_DIR=$1

# Move to the scripts directory
SCRIPT_DIR=$(dirname "${BASH_SOURCE[0]}")
cd $SCRIPT_DIR

if [ ! -d "$HOME/.nvm" ]; then
  bash local/install-nvm.sh
fi

. ~/.nvm/nvm.sh
. ~/.profile
. ~/.bashrc

# Move to the theme
cd ../docroot/themes/custom/meck/

echo "$PWD"

yarn deploy-storybook


