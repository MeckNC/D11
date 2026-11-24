<?php

declare(strict_types=1);

namespace Drupal\meck_services_hero;

use Drupal\meck_fontawesome\Icon;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Renders optional Font Awesome icons selected in Canvas.
 */
final class ServicesHeroTwigExtension extends AbstractExtension {

  /**
   * {@inheritdoc}
   */
  public function getFunctions(): array {
    return [
      new TwigFunction('meck_services_hero_icon', $this->buildIcon(...)),
    ];
  }

  /**
   * Builds a decorative solid icon for the action link.
   */
  public function buildIcon(string $name): array {
    $name = Icon::cleanName($name);
    return Icon::isValidName($name) ? Icon::build($name, 'solid') : [];
  }

}
