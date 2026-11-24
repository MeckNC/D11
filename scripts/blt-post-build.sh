#!/usr/bin/env bash

if [ -z "$1" ]
  then
    echo "The deploy directory must be passed."
    exit 1
fi

DEPLOY_DIR=$1

SCRIPT_DIR=$(dirname "${BASH_SOURCE[0]}")
cd $SCRIPT_DIR

echo "Run theme build scripts"
bash deploy-theme.sh $DEPLOY_DIR
bash deploy-storybook.sh $DEPLOY_DIR

rm -rf $DEPLOY_DIR/docroot/themes/custom/meck/dist
# Move theme assets to the blt artifact
mv ../docroot/themes/custom/meck/dist $DEPLOY_DIR/docroot/themes/custom/meck/
# Move storybook output to the blt artifact
mv ../docroot/themes/custom/meck/storybook $DEPLOY_DIR/docroot/

echo "Create saml symlinks"
rm -rf $DEPLOY_DIR/vendor/simplesamlphp/simplesamlphp/config
ln -s ../../../simplesamlphp/config/ $DEPLOY_DIR/vendor/simplesamlphp/simplesamlphp/config
rm -rf $DEPLOY_DIR/vendor/simplesamlphp/simplesamlphp/metadata
ln -s ../../../simplesamlphp/metadata/ $DEPLOY_DIR/vendor/simplesamlphp/simplesamlphp/metadata
