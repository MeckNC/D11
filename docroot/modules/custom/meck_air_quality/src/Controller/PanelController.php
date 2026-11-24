<?php

declare(strict_types=1);

namespace Drupal\meck_air_quality\Controller;

use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\PageCache\ResponsePolicy\KillSwitch;
use Drupal\Core\Render\RendererInterface;
use Drupal\meck_air_quality\Builder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Returns freshly rendered (Twig-escaped) card markup for the JS refresher.
 *
 * Contains no keys or raw feed data; served from the module's data cache.
 */
final class PanelController implements ContainerInjectionInterface {

  public function __construct(
    private readonly Builder $builder,
    private readonly RendererInterface $renderer,
    private readonly KillSwitch $killSwitch,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static($container->get('meck_air_quality.builder'), $container->get('renderer'), $container->get('page_cache_kill_switch'));
  }

  /**
   * JSON {html}.
   */
  public function panel(string $level): JsonResponse {
    $this->killSwitch->trigger();
    $build = $this->builder->build('', (int) $level, FALSE, TRUE);
    $html = $this->renderer->renderInIsolation($build);
    $response = new JsonResponse(['html' => (string) $html]);
    $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
    $response->headers->set('X-Content-Type-Options', 'nosniff');
    return $response;
  }

}
