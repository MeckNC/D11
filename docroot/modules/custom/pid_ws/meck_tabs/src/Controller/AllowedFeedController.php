<?php

declare(strict_types=1);

namespace Drupal\meck_tabs\Controller;

use Drupal\Core\Cache\CacheableJsonResponse;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\meck_tabs\AllowedComponents;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * GET /meck-tabs/allowed.json (1.3.0): the public allowed-components feed.
 */
final class AllowedFeedController implements ContainerInjectionInterface {

  public function __construct(protected AllowedComponents $allowed) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static($container->get('meck_tabs.allowed'));
  }

  /**
   * Component type names only (not secret), no personal data.
   *
   * On www: 200 with the types that are not allowed (cached, cleared when
   * www saves). On every other site: 404, so no site passes on a copy.
   */
  public function feed(): Response {
    $meta = (new CacheableMetadata())
      ->addCacheTags([AllowedComponents::CACHE_TAG, 'config:meck_fontawesome.settings'])
      ->addCacheContexts(['url.site'])
      ->setCacheMaxAge(300);
    $body = $this->allowed->feed();
    if ($body === NULL) {
      $response = new CacheableJsonResponse([
        'format' => AllowedComponents::FORMAT,
        'error' => 'This site is not www; read the list from www.',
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
