<?php

namespace Drupal\meck_search\Plugin\views\argument_default;

use Drupal\meck_search\SiteScope;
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
    // Which sites: Listing settings, through \Drupal\meck_search\SiteScope.
    $sites = SiteScope::forView($this->view->id());
    return $sites === NULL ? 'all' : implode('+', $sites);
  }

}
