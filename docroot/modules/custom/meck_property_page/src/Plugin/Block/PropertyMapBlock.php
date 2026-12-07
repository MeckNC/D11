<?php

declare(strict_types=1);

namespace Drupal\meck_property_page\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Plugin\Context\EntityContextDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_property_page\PropertyData;
use Drupal\responsive_google_map\MapRenderer;

/**
 * Meck property map: a Google map of the park or property.
 *
 * Drawn by Responsive Google Map (same markup, Skip map link, title, text
 * address, "Open in Google Maps" and "Get directions" as every other county
 * map) from the
 * page's Map location ("lat, lng") or its address. Shows right away (no
 * click to load). Nothing is shown without Responsive Google Map, or when
 * the page has neither.
 */
#[Block(
  id: 'meck_property_map',
  admin_label: new TranslatableMarkup('Meck property map'),
  category: new TranslatableMarkup('Mecklenburg Components'),
  context_definitions: [
    'entity' => new EntityContextDefinition('entity:node', new TranslatableMarkup('Content')),
  ],
)]
class PropertyMapBlock extends PropertyBlockBase {

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $node = $this->node();
    if (!$node) {
      return [];
    }
    $cache = $this->cacheFor($node);
    $source = PropertyData::mapSource($node);
    if ($source === '' || !class_exists(MapRenderer::class) || !\Drupal::moduleHandler()->moduleExists('responsive_google_map')) {
      return ['#cache' => $cache];
    }
    $address = PropertyData::addressLines($node);
    $map = MapRenderer::build([
      'source' => $source,
      'title' => (string) $this->t('Map of @name', ['@name' => $node->label()]),
      'location' => $address ? implode("\n", $address) : '',
      'aspect' => '16x9',
      // Get directions, like every other county map.
      'directions' => TRUE,
      'click_to_load' => FALSE,
      // 1.4.2 (Mike, Dec. 7, 2026): the keyless Google embed, like the
      // landmark maps' pasted embed code. The API key is limited to certain
      // websites and Google refused it on Stage.
      'keyless' => TRUE,
    ], 'meck-property-map-' . $node->id());
    if (!isset($map['#component'])) {
      return ['#cache' => $cache];
    }
    $map['#cache'] = [
      'tags' => array_merge($cache['tags'], $map['#cache']['tags'] ?? []),
      'contexts' => array_merge($cache['contexts'], $map['#cache']['contexts'] ?? []),
    ];
    return [
      '#type' => 'container',
      '#attributes' => ['class' => ['mpp-map']],
      'heading' => [
        '#type' => 'html_tag',
        '#tag' => 'h2',
        '#value' => $this->t('Map'),
        '#attributes' => ['class' => ['mpp-map__heading']],
      ],
      'map' => $map,
      '#attached' => ['library' => ['meck_property_page/page']],
      '#cache' => $map['#cache'],
    ];
  }

}
