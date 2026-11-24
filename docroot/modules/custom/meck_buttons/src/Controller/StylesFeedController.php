<?php

declare(strict_types=1);

namespace Drupal\meck_buttons\Controller;

use Drupal\Core\Cache\CacheableJsonResponse;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\meck_buttons\ButtonStyles;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * GET /meck-buttons/styles.json: the public button styles feed (lock Q14).
 */
final class StylesFeedController implements ContainerInjectionInterface {

  public function __construct(protected ButtonStyles $styles) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static($container->get('meck_buttons.styles'));
  }

  /**
   * Palette color ids only (not secret), no personal data.
   *
   * On www: 200 with the styles (cached, cleared when www saves). On every
   * other site: 404, so no site passes on a copy.
   */
  public function feed(): Response {
    $meta = (new CacheableMetadata())
      ->addCacheTags([ButtonStyles::CACHE_TAG, 'config:meck_fontawesome.settings', 'config:meck_regions.settings'])
      ->addCacheContexts(['url.site'])
      ->setCacheMaxAge(300);
    $body = $this->styles->feed();
    if ($body === NULL) {
      $response = new CacheableJsonResponse([
        'format' => ButtonStyles::FORMAT,
        'error' => 'This site is not www; read the button styles from www.',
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
