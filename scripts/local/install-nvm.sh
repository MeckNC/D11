#!/usr/bin/env bash

# Hardcode lts for now
#if [ $# -ne 1 ]; then
#    echo $0: usage: install-node.sh 4.4.1
#    exit 1
#fi

if [ ! -d "$HOME/.nvm" ]; then
  echo "Downloading and installing nvm"
  curl -o- https://raw.githubusercontent.com/nvm-sh/nvm/v0.39.1/install.sh | bash
fi

#NODE_VERSION=$1
export NVM_DIR="$HOME/.nvm"
[ -s "$NVM_DIR/nvm.sh" ] && . "$NVM_DIR/nvm.sh"  # This loads nvm
#if [[ $(nvm ls $NODE_VERSION | grep "N/A") ]]; then
#  echo "Downloading and installing node version $NODE_VERSION"
#  nvm download $NODE_VERSION
#  nvm install $NODE_VERSION
  echo "Downloading and installing LTS node version"
  nvm download --lts
  nvm install --lts
#fi

. ~/.nvm/nvm.sh
. ~/.profile
. ~/.bashrc
