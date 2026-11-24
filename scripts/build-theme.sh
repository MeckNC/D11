#!/usr/bin/env bash

echo "$PWD"

if [[ "$(pwd)" != "/tmp/acli-push-artifact" ]]; then
  exit;
fi

# Set the root directory relative to the script location
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
DRUPAL_ROOT="$(dirname "$SCRIPT_DIR")/docroot"
SCRIPTS_DIR="$(dirname "$SCRIPT_DIR")/scripts"
THEMES_DIR="$DRUPAL_ROOT/themes/custom"

. "$SCRIPTS_DIR"/azure/common.sh

# Check if THEMES_DIR exists and is a directory
if [ ! -d "$THEMES_DIR" ]; then
  error_message "Error: Custom themes directory does not exist: $THEMES_DIR"
  exit 1
fi

# Iterate through all subdirectories in the custom themes directory
for theme_path in "$THEMES_DIR"/*/; do
  if [ -d "$theme_path" ]; then
    theme_name=$(basename "$theme_path")
    echo "Building theme: $theme_name"

    # Determine the build command based on theme name
    (cd "$theme_path" && rm .gitignore && rm -rf node_modules && yarn install && yarn build && yarn build && yarn build && rm -rf node_modules)

    # Check if the build command succeeded
    if [ $? -ne 0 ]; then
      error_message "Error: Build command failed for theme $theme_name"
      exit 1
    fi
    success_message "Build completed successfully for theme $theme_name."
  fi
done
git status
git remote -v
success_message "Theme building process completed for all custom themes."

# Deploy storybook.
info_message "Info: deploy storybook from theme: $THEMES_DIR/meck."

# Change directory to custom meck theme folder.
cd $THEMES_DIR/meck/

echo "$PWD"

yarn deploy-storybook

# Move storybook to docroot folder.
mv $THEMES_DIR/meck/storybook $DRUPAL_ROOT/