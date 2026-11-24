<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\Controller;

use Drupal\Core\Cache\CacheableJsonResponse;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\meck_layouts\Spacing;
use Drupal\meck_layouts\SpacingFeed;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Serves numeric spacing from www.
 */
final class SpacingFeedController implements ContainerInjectionInterface {

  public function __construct(
    private readonly Spacing $spacing,
    private readonly SpacingFeed $feed,
  ) {}

  public static function create(ContainerInterface $container): static {
    return new static($container->get('meck_layouts.spacing'), $container->get('meck_layouts.spacing_feed'));
  }

  public function __invoke(): CacheableJsonResponse {
    $values = $this->spacing->values();
    if (!$this->feed->isSource() || !$values) {
      throw new NotFoundHttpException();
    }
    $response = new CacheableJsonResponse($values);
    $response->addCacheableDependency((new CacheableMetadata())
      ->setCacheTags(['config:' . Spacing::CONFIG, 'config:meck_regions.settings'])
      ->setCacheContexts(['url.site'])
      ->setCacheMaxAge(600));
    return $response;
  }

}
