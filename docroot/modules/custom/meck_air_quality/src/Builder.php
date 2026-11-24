<?php

declare(strict_types=1);

namespace Drupal\meck_air_quality;

use Drupal\Component\Utility\Html;
use Drupal\Core\Url;

/**
 * Builds the render array shared by the block and the refresh route.
 */
final class Builder {

  public function __construct(private readonly AirQualityFetcher $fetcher) {}

  /**
   * Render array; heading level is clamped to 2–5.
   */
  public function build(string $heading, int $level, bool $refresh, bool $bodyOnly = FALSE, string $headingClasses = ''): array {
    $level = max(2, min(5, $level));
    $data = $this->fetcher->get();
    return [
      '#theme' => 'meck_air_quality',
      '#heading' => $heading !== '' ? $heading : 'Air Quality Data',
      '#heading_tag' => 'h' . $level,
      '#card_tag' => 'h' . min(6, $level + 1),
      '#heading_id' => Html::getUniqueId('maq-heading'),
      // Shared heading style, highlight and alignment classes.
      '#heading_classes' => $headingClasses,
      '#current' => $data['current'],
      '#forecast' => $data['forecast'],
      '#link_url' => Endpoints::DATA_PAGE,
      '#refresh_url' => Url::fromRoute('meck_air_quality.panel', ['level' => $level])->toString(),
      '#auto_refresh' => $refresh,
      '#body_only' => $bodyOnly,
      '#attached' => ['library' => ['meck_air_quality/widget', 'meck_component_base/heading']],
      '#cache' => ['max-age' => AirQualityFetcher::FRESH_SECONDS],
    ];
  }

}
