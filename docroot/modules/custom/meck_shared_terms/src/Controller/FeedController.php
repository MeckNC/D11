<?php

declare(strict_types=1);

namespace Drupal\meck_shared_terms\Controller;

use Drupal\Core\Cache\CacheableJsonResponse;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\meck_shared_terms\SharedTerms;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * County's shared terms as JSON (names, IDs, order, parents; not secret).
 */
final class FeedController implements ContainerInjectionInterface {

  public function __construct(private readonly SharedTerms $terms) {}

  public static function create(ContainerInterface $container): static {
    return new static($container->get('meck_shared_terms.sync'));
  }

  /**
   * The feed, cached by Drupal and Varnish.
   */
  public function feed(): Response {
    $meta = (new CacheableMetadata())
      ->addCacheTags(array_map(static fn($v) => 'taxonomy_term_list:' . $v, SharedTerms::VOCABULARIES))
      ->addCacheTags(['config:meck_fontawesome.settings'])
      ->addCacheContexts(['url.site'])
      ->setCacheMaxAge(300);
    if (!$this->terms->isSource()) {
      $response = new CacheableJsonResponse(['format' => SharedTerms::FORMAT, 'error' => 'This site is not County; read the shared terms from County.'], 404);
      return $response->addCacheableDependency($meta);
    }
    $feed = $this->terms->feed();
    $response = new CacheableJsonResponse($feed);
    $response->setEtag($feed['hash']);
    $response->setPublic();
    $response->setMaxAge(300);
    $response->addCacheableDependency($meta);
    // Drupal's page cache and Varnish answer If-None-Match with a 304 from
    // the cached copy, so an unchanged feed costs other sites almost nothing.
    return $response;
  }

}
