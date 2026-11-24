<?php

declare(strict_types=1);

namespace Drupal\meck_fontawesome\Controller;

use Drupal\Core\Cache\CacheableJsonResponse;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\meck_fontawesome\AllowedList;
use Drupal\meck_fontawesome\Catalog;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * The public allowed-list feed (www) and the admin icon catalog.
 */
final class FeedController implements ContainerInjectionInterface {

  public function __construct(
    protected AllowedList $allowed,
    protected Catalog $catalog,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static($container->get('meck_fontawesome.allowed'), $container->get('meck_fontawesome.catalog'));
  }

  /**
   * GET /meck-fontawesome/allowed.json: names only, no personal data.
   *
   * On www: 200 with the list (cached, cleared when www saves). On every
   * other site: 404, so no site ever passes on a copy.
   */
  public function feed(): Response {
    $meta = (new CacheableMetadata())
      ->addCacheTags([AllowedList::CACHE_TAG, 'config:meck_fontawesome.settings'])
      ->addCacheContexts(['url.site'])
      ->setCacheMaxAge(300);
    $body = $this->allowed->feed();
    if ($body === NULL) {
      $response = new CacheableJsonResponse([
        'format' => AllowedList::FORMAT,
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

  /**
   * GET catalog.json (admins): every shipped icon with search words.
   */
  public function catalog(): Response {
    $file = $this->catalog->path('catalog.json');
    if (!is_file($file)) {
      return new JsonResponse(['icons' => []], 404);
    }
    $response = new BinaryFileResponse($file, 200, [
      'Content-Type' => 'application/json; charset=utf-8',
      'X-Content-Type-Options' => 'nosniff',
    ]);
    $response->setPrivate();
    $response->setMaxAge(3600);
    return $response;
  }

}
