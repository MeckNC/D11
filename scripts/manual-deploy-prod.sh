#!/bin/bash
set -ev

function __deploy() {
  local site="$1"

  drush $site cr
  drush $site updb -y
  drush $site cim -y || drush $site cim -y
  drush $site cim -y
  drush $site cr
}

echo ""
echo "======= Template Site ======="
__deploy "@template.01live"
echo ""
echo "======= Demo Site ======="
__deploy "@demo.01live"
echo ""
echo "======= Uat Site ======="
__deploy "@uat.01live"
echo ""
echo "======= County Site ======="
__deploy "@county.01live"
echo ""
echo "======= County Site ======="
__deploy "@hub.01live"

vendor/bin/drush @template.01live pmu acquia_connector -y && vendor/bin/drush @template.01live en acquia_connector -y
vendor/bin/drush @demo.01live pmu acquia_connector -y && vendor/bin/drush @demo.01live en acquia_connector -y
vendor/bin/drush @county.01live pmu acquia_connector -y && vendor/bin/drush @county.01live en acquia_connector -y
vendor/bin/drush @uat.01live pmu acquia_connector -y && vendor/bin/drush @uat.01live en acquia_connector -y
vendor/bin/drush @hub.01live pmu acquia_connector -y && vendor/bin/drush @hub.01live en acquia_connector -y
