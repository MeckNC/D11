#!/usr/bin/env bash

set -ev

export PATH=${COMPOSER_BIN}:$PATH

# Prepare ssh config for deployment to Acquia Cloud.
mkdir -p ~/.ssh
touch ~/.ssh/config
chmod 600 ~/.ssh/config
# Trust all Acquia git/svn hosts.
printf "Host *.prod.hosting.acquia.com\n  StrictHostKeyChecking no\n" >> ~/.ssh/config
printf "Host *.prod.acquia-sites.com\n  StrictHostKeyChecking no\n" >> ~/.ssh/config
printf "Host *.enterprise-g1.acquia-sites.com\n  StrictHostKeyChecking no\n" >> ~/.ssh/config

sudo mkdir -p /root/.ssh
sudo cp ~/.ssh/config /root/.ssh/config

# Set the git configuration
git config --global user.name "azure-devops"
git config --global user.email "noreply@mecknc.gov"

## Print databases which drupal user can see for debugging
#echo "SHOW DATABASES;" | mysql --user="$MYSQL_USER_NAME" --password="$MYSQL_USER_PASSWORD" --host="$MYSQL_HOST" --protocol=tcp

set +v
