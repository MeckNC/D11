<?php

namespace Drupal\meck_search\Plugin\views\argument;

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
    $config = \Drupal::config('meck_search.listing_settings');

    // No need to add a query if we are showing all sites.
    $allSites = $config->get('views')[$this->view->id()]['all_sites'] ?? FALSE;
    if ($allSites) {
      return;
    }

    $include = $config->get('views')[$this->view->id()]['include'] ?? [];

    $enabled = [];
    foreach ($include as $site) {
      if ($site !== 0) {
        $enabled[] = $site;
      }
    }

    if (isset($GLOBALS['gardens_site_settings']['conf']['gardens_site_id'])) {
      $enabled[] = $GLOBALS['gardens_site_settings']['conf']['gardens_site_id'];
    }

    $this->query->addCondition('hash', $enabled, 'IN');
  }

}
