<?php

declare(strict_types=1);

namespace Drupal\meck_layouts;

use Drupal\Core\Render\RendererInterface;
use Drupal\meck_colors\Palette;
use Drupal\meck_page_title_color\TitleColors;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Resolves title band colors for the Meck page title component.
 */
final class PageTitleTwigExtension extends AbstractExtension {

  public function __construct(
    private readonly RendererInterface $renderer,
    private readonly ?TitleColors $colors,
  ) {}

  public function getFunctions(): array {
    return [new TwigFunction('meck_page_title_band_color', $this->resolveColor(...))];
  }

  public function resolveColor(string $ref): ?array {
    if ($ref === '' || !$this->colors) {
      return NULL;
    }

    // Bubble palette invalidation even when this ref currently cannot resolve.
    $cacheability = ['#cache' => ['tags' => Palette::TAGS]];
    $this->renderer->render($cacheability);
    return $this->colors->resolve($ref);
  }

}
