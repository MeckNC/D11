<?php

declare(strict_types=1);

namespace Drupal\meck_department_listing;

use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;

/**
 * The Font Awesome icon field on Department terms (field_department_icon).
 *
 * A plain text field holding "style:name" (for example "solid:briefcase"),
 * edited with the Meck Font Awesome icon picker (FaIconWidget).
 */
final class DepartmentIcon {

  public const FIELD = 'field_department_icon';
  public const VOCABULARY = 'department';

  /**
   * Adds the field and its picker to the Department vocabulary when there.
   */
  public static function ensureField(): bool {
    if (!\Drupal::entityTypeManager()->getStorage('taxonomy_vocabulary')->load(self::VOCABULARY)) {
      return FALSE;
    }
    if (!FieldStorageConfig::loadByName('taxonomy_term', self::FIELD)) {
      FieldStorageConfig::create([
        'field_name' => self::FIELD,
        'entity_type' => 'taxonomy_term',
        'type' => 'string',
        'settings' => ['max_length' => 80],
        'cardinality' => 1,
      ])->save();
    }
    if (!FieldConfig::loadByName('taxonomy_term', self::VOCABULARY, self::FIELD)) {
      FieldConfig::create([
        'field_name' => self::FIELD,
        'entity_type' => 'taxonomy_term',
        'bundle' => self::VOCABULARY,
        'label' => 'Icon',
        'description' => 'The icon on this department\'s card in the Department Listing.',
      ])->save();
    }
    $display = EntityFormDisplay::load('taxonomy_term.' . self::VOCABULARY . '.default')
      ?? EntityFormDisplay::create(['targetEntityType' => 'taxonomy_term', 'bundle' => self::VOCABULARY, 'mode' => 'default', 'status' => TRUE]);
    if (($display->getComponent(self::FIELD)['type'] ?? NULL) !== 'meck_fa_icon') {
      $display->setComponent(self::FIELD, ['type' => 'meck_fa_icon', 'weight' => 2])->save();
    }
    return TRUE;
  }

  /**
   * [name, style] from a stored "style:name" value.
   */
  public static function parse(?string $value): array {
    $value = trim((string) $value);
    if ($value === '') {
      return ['', 'solid'];
    }
    [$style, $name] = str_contains($value, ':') ? explode(':', $value, 2) : ['solid', $value];
    return [trim($name), trim($style) ?: 'solid'];
  }

}
