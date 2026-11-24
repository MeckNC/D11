#!/bin/bash

if [ -z "$1" ]
  then
    echo "The source branch must be passed."
    exit 1
fi

if [ -z "$2" ]
  then
    echo "The target branch must be passed."
    exit 2
fi

SOURCE="$1"
TARGET="$2"

echo "Ensuring the $SOURCE and $TARGET branches are up to date."
echo ""
git fetch

echo "Printing all tickets in the $SOURCE branch that have not yet been merged to $TARGET."
echo ""

TICKET_LIST=`git log origin/$SOURCE --no-merges --pretty=format:"%B" --not "origin/$TARGET" | tr a-z A-Z | tr ' ,' '\n' | grep -o '[A-Z]\+-[0-9]\+' | sort --version-sort | uniq`

if [ -z "$TICKET_LIST" ]
then
  echo "No new tickets found."
fi

echo "$TICKET_LIST"
