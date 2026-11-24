<?php

declare(strict_types=1);

namespace Drupal\meck_layouts;

use Drupal\Core\Render\RendererInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Builds attributes for standalone section components.
 */
final class SectionTwigExtension extends AbstractExtension {

  public function __construct(
    private readonly RendererInterface $renderer,
  ) {}

  public function getFunctions(): array {
    return [
      new TwigFunction('meck_full_width_attributes', $this->fullWidthAttributes(...)),
      new TwigFunction('meck_column_section_attributes', $this->sectionAttributes(...)),
      new TwigFunction('meck_section_attributes', $this->sectionAttributes(...)),
    ];
  }

  public function fullWidthAttributes(string $bg_color, string $spacing_outer, string $spacing_inner): array {
    $cacheability = ['#cache' => ['tags' => ['meck_colors_tokens']]];
    $this->renderer->render($cacheability);

    $settings = SectionSettings::normalize('full_width', [
      'bg_color' => $bg_color,
      'spacing_outer' => $spacing_outer,
      'spacing_inner' => $spacing_inner,
    ]);
    return SectionAttributes::build('full_width', $settings);
  }

  public function sectionAttributes(string $kind, array $settings): array {
    $cacheability = ['#cache' => ['tags' => ['meck_colors_tokens']]];
    $this->renderer->render($cacheability);

    return SectionAttributes::build($kind, SectionSettings::normalize($kind, $settings));
  }

}
