<?php

namespace Drupal\meck_search\Plugin\views\argument_default;

use Drupal\views\Plugin\views\argument_default\ArgumentDefaultPluginBase;

/**
 * Defines a contextual filter for site hashes.
 *
 * @ingroup views_argument_handlers
 *
 * @ViewsArgumentDefault(
 *   id="meck_site_hash",
 *   title="Mecklenburg site hash"
 * )
 */
class MeckSiteHash extends ArgumentDefaultPluginBase {

  /**
   * The Views query object used by this contextual filter.
   *
   * @var \Drupal\search_api\Plugin\views\query\SearchApiQuery
   */
  public $query;

  /**
   * {@inheritdoc}
   */
  public function getArgument() {
    $config = \Drupal::config('meck_search.listing_settings');

    // No need to add a query if we are showing all sites.
    $allSites = $config->get('views')[$this->view->id()]['all_sites'] ?? FALSE;
    if ($allSites) {
      return 'all';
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

    return implode('+', $enabled);
  }

}
