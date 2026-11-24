#!/bin/bash
set -ev

git init
git remote add origin $ACQUIA_REPO

git remote -v | grep origin | grep -q enterprise-g1.hosting.acquia.com

if [ $? -ne 0 ]
then
  echo "You must run this step with the Acquia Repo set as the origin"
  exit 1
fi

# Get the latest staging-build.
git fetch origin staging-build
git checkout staging-build
git pull

# Recreate the develop-deploy branch and push to it.
[[ `git branch --list staging-deploy` ]] && git branch -D staging-deploy
git checkout -b staging-deploy
git push origin staging-deploy

# Take a break for 1 min to wait for Acquia to checkout code
echo "Waiting 1 minute for Acquia to deploy code"
sleep 60
