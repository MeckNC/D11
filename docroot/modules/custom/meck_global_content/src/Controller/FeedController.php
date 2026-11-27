<?php

declare(strict_types=1);

namespace Drupal\meck_global_content\Controller;

use Drupal\Core\Cache\CacheableJsonResponse;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\meck_global_content\GlobalContent;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * GET /meck-global-content.json: what www shares with every site.
 */
final class FeedController implements ContainerInjectionInterface {

  public function __construct(protected GlobalContent $global) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static($container->get('meck_global_content.sync'));
  }

  /**
   * Shared blocks (their public text) and redirects; nothing private.
   *
   * On www: 200, cached until www saves or a shared block changes. On every
   * other site: 404, so no site passes on a copy.
   */
  public function feed(): Response {
    $body = $this->global->feed();
    $meta = (new CacheableMetadata())
      ->addCacheTags([GlobalContent::CACHE_TAG, 'block_content_list', 'config:meck_fontawesome.settings'])
      ->addCacheContexts(['url.site'])
      ->setCacheMaxAge(300);
    if ($body === NULL) {
      $response = new CacheableJsonResponse(['format' => GlobalContent::FORMAT, 'error' => 'This site is not www.'], 404);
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
