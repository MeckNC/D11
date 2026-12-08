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
    // After SearchStax's own subscriber (priority 0) switched the handler.
    return [SearchApiSolrEvents::PRE_QUERY => [['preQuery', -100]]];
  }

  /**
   * Puts listing queries back on the standard handler.
   */
  public function preQuery(PreQueryEvent $event): void {
    $solarium = $event->getSolariumQuery();
    if (!method_exists($solarium, 'getHandler') || $solarium->getHandler() !== 'emselect') {
      return;
    }
    $view = $event->getSearchApiQuery()->getOption('search_api_view');
    if ($view && in_array($view->id(), self::SITE_SEARCH_VIEWS, TRUE)) {
      return;
    }
    $solarium->setHandler('select');
    foreach (['language', 'model'] as $param) {
      $solarium->removeParam($param);
    }
  }

}
