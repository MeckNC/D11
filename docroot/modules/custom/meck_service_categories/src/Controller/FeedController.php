<?php

declare(strict_types=1);

namespace Drupal\meck_service_categories\Controller;

use Drupal\Core\Cache\CacheableJsonResponse;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\meck_service_categories\CategoryLists;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * GET /meck-service-categories.json: the public shared-lists feed.
 */
final class FeedController implements ContainerInjectionInterface {

  public function __construct(protected CategoryLists $lists) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static($container->get('meck_service_categories.lists'));
  }

  /**
   * Option keys and labels only (not secret), no personal data.
   *
   * On www: 200 with the lists (cached, cleared when www saves). On every
   * other site: 404, so no site passes on a copy.
   */
  public function feed(): Response {
    $meta = (new CacheableMetadata())
      ->addCacheTags([CategoryLists::CACHE_TAG, 'config:meck_fontawesome.settings'])
      ->addCacheContexts(['url.site'])
      ->setCacheMaxAge(300);
    $body = $this->lists->feed();
    if ($body === NULL) {
      $response = new CacheableJsonResponse([
        'format' => CategoryLists::FORMAT,
        'error' => 'This site is not www; read the lists from www.',
      ], 404);
    }
    else {
      $response = new CacheableJsonResponse($body, 200);
      $response->setPublic();
      $response->setMaxAge(300);
    }
    $response->headers->set('X-Content-Type-Options', 'nosniff');
    $response->addCacheableDependency($meta);
    return $response;
  }

}
