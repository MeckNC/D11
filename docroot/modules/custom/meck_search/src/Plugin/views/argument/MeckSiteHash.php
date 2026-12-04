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
    if ($sites !== NULL) {
      $this->query->addCondition('hash', $sites, 'IN');
    }
  }

}
