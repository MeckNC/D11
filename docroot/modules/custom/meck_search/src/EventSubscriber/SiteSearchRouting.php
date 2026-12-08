<?php

declare(strict_types=1);

namespace Drupal\meck_search\EventSubscriber;

use Drupal\search_api_solr\Event\PreQueryEvent;
use Drupal\search_api_solr\Event\SearchApiSolrEvents;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Only the site search goes through SearchStax Site Search (1.8.1).
 *
 * Mike, Dec. 7, 2026 ("improve SearchStax integration and results"):
 * update 10107 sends every search through Site Search's handler
 * (emselect), so it applies the Site Search relevance model, synonyms and
 * promotions. That is right for /search, but the component listings
 * (services, news, events, facilities, landmarks) read the index page by
 * page, and through Site Search their pages came back the same (Find a
 * Service saw 1,000 rows but only 346 services) without the fields Site
 * Search does not return (audience, category, location). Those listings now
 * use the standard search handler; /search keeps Site Search.
 */
final class SiteSearchRouting implements EventSubscriberInterface {

  /**
   * Listing queries as they were before SearchStax altered them (1.8.7).
   *
   * @var \SplObjectStorage<object, array{sorts: array, components: array, params: array}>|null
   */
  private ?\SplObjectStorage $before = NULL;

  /**
   * Views that keep the Site Search handler.
   */
  public const SITE_SEARCH_VIEWS = ['search'];

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    if (!class_exists(SearchApiSolrEvents::class)) {
      return [];
    }
    // Before and after SearchStax's own subscriber (priority 0).
    return [SearchApiSolrEvents::PRE_QUERY => [['remember', 100], ['preQuery', -100]]];
  }

  /**
   * Notes a listing query's sorts, components and parameters (1.8.7).
   *
   * SearchStax's "discard parameters" setting (sort, facets, keys on most
   * sites) is meant for Site Search; applied to the listings it dropped
   * their sort, so "Newest first" news came back in index order.
   */
  public function remember(PreQueryEvent $event): void {
    $solarium = $event->getSolariumQuery();
    if (!method_exists($solarium, 'getSorts') || $this->isSiteSearch($event)) {
      return;
    }
    $this->before ??= new \SplObjectStorage();
    $this->before[$solarium] = [
      'sorts' => $solarium->getSorts(),
      'components' => $solarium->getComponents(),
      'params' => $solarium->getParams(),
    ];
  }

  /**
   * Whether the query is the site search (it keeps Site Search).
   */
  private function isSiteSearch(PreQueryEvent $event): bool {
    $view = $event->getSearchApiQuery()->getOption('search_api_view');
    return $view && in_array($view->id(), self::SITE_SEARCH_VIEWS, TRUE);
  }

  /**
   * Puts listing queries back on the standard handler.
   */
  public function preQuery(PreQueryEvent $event): void {
    $solarium = $event->getSolariumQuery();
    if (!method_exists($solarium, 'getHandler') || $solarium->getHandler() !== 'emselect') {
      return;
    }
    if ($this->isSiteSearch($event)) {
      return;
    }
    $solarium->setHandler('select');
    foreach (['language', 'model'] as $param) {
      $solarium->removeParam($param);
    }
    // 1.8.7: the listing's own sorts, components and parameters again.
    if ($this->before && $this->before->contains($solarium)) {
      $saved = $this->before[$solarium];
      $this->before->detach($solarium);
      $solarium->setSorts($saved['sorts']);
      foreach ($saved['components'] as $key => $component) {
        $solarium->setComponent((string) $key, $component);
      }
      foreach (array_keys($solarium->getParams()) as $param) {
        if (!array_key_exists($param, $saved['params'])) {
          $solarium->removeParam((string) $param);
        }
      }
      foreach ($saved['params'] as $param => $value) {
        $solarium->removeParam((string) $param);
        $solarium->addParam((string) $param, $value);
      }
    }
  }

}
