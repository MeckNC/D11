<?php

namespace Drupal\meck_search\Plugin\views\argument;

use Drupal\meck_search\SiteScope;
use Drupal\search_api\Plugin\views\argument\SearchApiStandard;

/**
 * Defines a contextual filter for site hashes.
 *
 * @ingroup views_argument_handlers
 *
 * @ViewsArgument("meck_site_hash")
 */
class MeckSiteHash extends SearchApiStandard {

  /**
   * {@inheritdoc}
   */
  public function query($group_by = FALSE) {
    // Which sites: Listing settings, through \Drupal\meck_search\SiteScope.
    $sites = SiteScope::forView($this->view->id());
    if ($sites === NULL) {
      return;
    }
    // Dec. 5, 2026: on a department site, County News and Calendar items
    // only when tagged with the site's (or the block's) departments.
    $departments = SiteScope::departmentsFor($this->view);
    $index = method_exists($this->query, 'getIndex') ? $this->query->getIndex() : NULL;
    if ($departments && $index && $index->getField(SiteScope::DEPARTMENTS_FIELD)) {
      [$full, $shared] = SiteScope::splitForDepartments($sites);
      if ($shared) {
        $or = $this->query->createConditionGroup('OR');
        if ($full) {
          $or->addCondition('hash', $full, 'IN');
        }
        $kept = $this->query->createConditionGroup('AND');
        $kept->addCondition('hash', $shared, 'IN');
        $kept->addCondition(SiteScope::DEPARTMENTS_FIELD, $departments, 'IN');
        $or->addConditionGroup($kept);
        $this->query->addConditionGroup($or);
        return;
      }
    }
    $this->query->addCondition('hash', $sites, 'IN');
  }

}
