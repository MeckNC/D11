<?php

declare(strict_types=1);

namespace Drupal\meck_service_locations\Plugin\Field\FieldType;

use Drupal\Core\Field\Attribute\FieldType;
use Drupal\Core\Field\FieldItemBase;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\TypedData\DataDefinition;

/**
 * One place a service is offered: Online, or a facility, with a note.
 *
 * Key: "online", or the facility's page address as compared (the main copy
 * when a building has copies on several sites). title and url are kept so
 * the page shows the place even if the facility list cannot be read.
 */
#[FieldType(
  id: 'meck_service_location',
  label: new TranslatableMarkup('Meck service location'),
  description: new TranslatableMarkup('Online or a county facility, with an optional note.'),
  default_widget: 'meck_service_location_checklist',
  default_formatter: 'meck_service_location_list',
)]
class ServiceLocationItem extends FieldItemBase {

  public const ONLINE = 'online';

  /**
   * {@inheritdoc}
   */
  public static function propertyDefinitions(FieldStorageDefinitionInterface $field_definition): array {
    return [
      'key' => DataDefinition::create('string')->setLabel(new TranslatableMarkup('Key'))->setRequired(TRUE),
      'title' => DataDefinition::create('string')->setLabel(new TranslatableMarkup('Name')),
      'url' => DataDefinition::create('string')->setLabel(new TranslatableMarkup('Page address')),
      'note' => DataDefinition::create('string')->setLabel(new TranslatableMarkup('Note')),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public static function mainPropertyName(): string {
    return 'key';
  }

  /**
   * {@inheritdoc}
   */
  public static function schema(FieldStorageDefinitionInterface $field_definition): array {
    return [
      'columns' => [
        'key' => ['type' => 'varchar', 'length' => 255, 'not null' => FALSE],
        'title' => ['type' => 'varchar', 'length' => 255, 'not null' => FALSE],
        'url' => ['type' => 'varchar', 'length' => 2048, 'not null' => FALSE],
        'note' => ['type' => 'varchar', 'length' => 160, 'not null' => FALSE],
      ],
      'indexes' => ['key' => ['key']],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function isEmpty(): bool {
    return trim((string) $this->get('key')->getValue()) === '';
  }

  /**
   * {@inheritdoc}
   */
  public function getConstraints(): array {
    $constraints = parent::getConstraints();
    $manager = \Drupal::typedDataManager()->getValidationConstraintManager();
    $constraints[] = $manager->create('ComplexData', [
      'note' => ['Length' => ['max' => 160]],
      'title' => ['Length' => ['max' => 255]],
    ]);
    return $constraints;
  }

}
