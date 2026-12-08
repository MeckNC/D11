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
   * 1.8.3 (Mike, Dec. 8, 2026): "all" is never Views' skip value here.
   *
   * The default value for "every site" is "all", Views' exception value,
   * so Views skipped query() and none of its filters reached the search:
   * not "This site only", not the current-sites filter, not the term-page
   * filter. query() decides the sites itself (SiteScope), so it always runs.
   */
  public function isException($arg = NULL) {
    return FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public function query($group_by = FALSE) {
    if ($this->view->id() === 'search') {
      // 1.8.0 (Mike, Dec. 7, 2026): bare taxonomy term pages are not search
      // results (the same terms were listed once per site).
      $this->query->addCondition('search_api_datasource', 'entity:taxonomy_term', '<>');
      // "Search this site only": the site's own pages.
      if (SiteScope::searchThisSite() && ($own = SiteScope::own()) !== '') {
        $this->query->addCondition('hash', [$own], 'IN');
        return;
      }
    }
    // Which sites: Listing settings, through \Drupal\meck_search\SiteScope.
    $sites = SiteScope::forView($this->view->id());
    if ($sites === NULL) {
      // 1.8.2: every site means the sites on this platform, so old items
      // left in the index under earlier site ids never show.
      $current = SiteScope::currentSites();
      if ($current) {
        $this->query->addCondition('hash', $current, 'IN');
      }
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
        // 1.8.8 (Mike, Dec. 8, 2026): a County News story also counts when
        // one of its news categories is the department's name ("Asset and
        // Facility Management"), not only when its Departments field has it.
        $match = $this->query->createConditionGroup('OR');
        $match->addCondition(SiteScope::DEPARTMENTS_FIELD, $departments, 'IN');
        $names = SiteScope::departmentNames($departments);
        if ($names && $index->getField(SiteScope::NEWS_CATEGORY_FIELD)) {
          $match->addCondition(SiteScope::NEWS_CATEGORY_FIELD, $names, 'IN');
        }
        $kept->addConditionGroup($match);
        $or->addConditionGroup($kept);
        $this->query->addConditionGroup($or);
        return;
      }
    }
    $this->query->addCondition('hash', $sites, 'IN');
  }

}
