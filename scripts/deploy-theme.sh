#!/usr/bin/env bash

if [ -z "$1" ]
  then
    echo "The deploy directory must be passed."
    exit 1
fi

# Install the theme reqs
# Move to the scripts directory
SCRIPT_DIR=$(dirname "${BASH_SOURCE[0]}")
cd $SCRIPT_DIR

if [ ! -d "$HOME/.nvm" ]; then
  bash local/install-nvm.sh
fi

. ~/.nvm/nvm.sh
. ~/.profile
. ~/.bashrc

DEPLOY_DIR=$1

# Move to the theme
cd ../docroot/themes/custom/meck/

nvm install
nvm use
npm install -g yarn

# Build the theme.
echo "Theme build: yarn install"
yarn install
echo "Theme build: yarn build 1"
yarn build || yarn build
echo "Theme build: yarn build 2"
yarn build
