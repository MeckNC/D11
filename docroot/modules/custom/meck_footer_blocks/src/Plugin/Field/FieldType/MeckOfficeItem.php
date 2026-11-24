<?php

declare(strict_types=1);

namespace Drupal\meck_footer_blocks\Plugin\Field\FieldType;

use Drupal\Core\Field\Attribute\FieldType;
use Drupal\Core\Field\FieldItemBase;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\TypedData\DataDefinition;

/**
 * One office (label, address line 1, address line 2, map link).
 *
 * Only used by Drupal Canvas to store the items of the `locations` list prop
 * of the meck_footer_blocks:meck_office_location SDC. It is hidden from the
 * Field UI (no_ui), so no new field can be added to any entity with it.
 *
 * @see meck_footer_blocks_canvas_storable_prop_shape_alter()
 */
#[FieldType(
  id: 'meck_office',
  label: new TranslatableMarkup('Meck office'),
  description: new TranslatableMarkup('An office label, two address lines and an optional map link. Used by the Meck office location component in Drupal Canvas.'),
  default_widget: 'meck_office_default',
  no_ui: TRUE,
)]
final class MeckOfficeItem extends FieldItemBase {

  /**
   * The office keys, in display order.
   */
  public const KEYS = ['label', 'line1', 'line2', 'url'];

  /**
   * {@inheritdoc}
   */
  public static function propertyDefinitions(FieldStorageDefinitionInterface $field_definition): array {
    return [
      'label' => DataDefinition::create('string')->setLabel(new TranslatableMarkup('Label')),
      'line1' => DataDefinition::create('string')->setLabel(new TranslatableMarkup('Address line 1')),
      'line2' => DataDefinition::create('string')->setLabel(new TranslatableMarkup('Address line 2')),
      'url' => DataDefinition::create('string')->setLabel(new TranslatableMarkup('Map link')),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public static function mainPropertyName(): string {
    return 'line1';
  }

  /**
   * {@inheritdoc}
   */
  public static function schema(FieldStorageDefinitionInterface $field_definition): array {
    return [
      'columns' => [
        'label' => ['type' => 'varchar', 'length' => 255, 'not null' => FALSE],
        'line1' => ['type' => 'varchar', 'length' => 255, 'not null' => FALSE],
        'line2' => ['type' => 'varchar', 'length' => 255, 'not null' => FALSE],
        'url' => ['type' => 'varchar', 'length' => 2048, 'not null' => FALSE],
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public static function defaultFieldSettings(): array {
    // `title` is only read by the Drupal Canvas "link" client transform,
    // which this item's widget reuses to turn the multi-value widget into a
    // list of {label, line1, line2, url} objects. 1 = DRUPAL_OPTIONAL: keep
    // each whole item, not only a `uri`.
    // @see meck_footer_blocks_field_widget_info_alter()
    return ['title' => 1] + parent::defaultFieldSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function isEmpty(): bool {
    foreach (self::KEYS as $key) {
      if (trim((string) $this->get($key)->getValue()) !== '') {
        return FALSE;
      }
    }
    return TRUE;
  }

}
