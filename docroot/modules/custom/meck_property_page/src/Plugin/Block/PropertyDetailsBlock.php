<?php

declare(strict_types=1);

namespace Drupal\meck_property_page\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Plugin\Context\EntityContextDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_property_page\Icons;
use Drupal\meck_property_page\PropertyData;

/**
 * The property sidebar.
 *
 * A park's All Amenities list (icons, "See all"), or a historic property's
 * details (region, type, year built, architect, style, designation, open
 * to the public).
 */
#[Block(
  id: 'meck_property_details',
  admin_label: new TranslatableMarkup('Meck property details'),
  category: new TranslatableMarkup('Mecklenburg Components'),
  context_definitions: [
    'entity' => new EntityContextDefinition('entity:node', new TranslatableMarkup('Content')),
  ],
)]
class PropertyDetailsBlock extends PropertyBlockBase {

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $node = $this->node();
    if (!$node) {
      return [];
    }
    $data = PropertyData::details($node);
    if ($data['kind'] === '') {
      return ['#cache' => $this->cacheFor($node)];
    }
    return [
      '#theme' => 'meck_property_details',
      '#kind' => $data['kind'],
      '#heading' => $data['kind'] === 'amenities' ? $this->t('All Amenities') : $this->t('Property details'),
      '#amenities' => Icons::withMarkup($data['amenities']),
      '#rows' => $data['rows'],
      '#shown' => PropertyData::AMENITIES_SHOWN,
      '#attached' => ['library' => ['meck_property_page/page', ...Icons::library()]],
      '#cache' => $this->cacheFor($node),
    ];
  }

}
