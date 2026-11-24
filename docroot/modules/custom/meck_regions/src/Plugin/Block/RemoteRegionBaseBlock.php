<?php

namespace Drupal\meck_regions\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\Cache;
use Drupal\meck_regions\CountySource;

abstract class RemoteRegionBaseBlock extends BlockBase {

  abstract public function getRegionId(): string;

  /**
   * {@inheritdoc}
   */
  public function build() {
    $markup = $this->getMarkup();
    if ($markup === '') {
      return ['#cache' => ['max-age' => 60, 'tags' => $this->getCacheTags()]];
    }
    $build = [];
    $build['content'] = [
      '#type' => 'inline_template',
      '#template' => '{{ block_html|raw }}',
      '#context' => [
        'block_html' => $markup,
      ],
      '#cache' => [
        'max-age' => 1800,
        'tags' => $this->getCacheTags(),
      ],
    ];

    return $build;
  }

  /**
   * Get the markup for a remote region.
   *
   * @return mixed|string
   *   The markup for a remote region.
   */
  public function getMarkup() {
    $markup = $this->getPayload()['markup'] ?? NULL;
    return is_string($markup) ? $markup : '';
  }

  /**
   * Fetches a JSON payload from the configured county region endpoint.
   */
  public function getPayload(?string $region = NULL): array {
    $region ??= $this->getRegionId();
    $element = match ($region) {
      'header_main_nav', 'banner_links' => 'menu',
      'footer_menu', 'footer_about', 'footer_right', 'footer_secondary' => 'footer',
      'footer_social' => 'social',
      'header_utility_nav' => 'utility',
      default => NULL,
    };
    $source = \Drupal::service('meck_regions.county_source');
    if ($element !== NULL && $source->elementMode($element) === 'local') {
      return [];
    }
    return $source->fetch('/meck_regions/get-region/' . $region, 1800) ?? [];
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheTags(): array {
    return Cache::mergeTags(parent::getCacheTags(), CountySource::ROLE_TAGS);
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheMaxAge() {
    // Force remote region blocks to update every 30min.
    return 60 * 30;
  }

}
