<?php

declare(strict_types=1);

namespace Drupal\meck_event_page\Plugin\Field\FieldType;

use Drupal\Core\Field\Attribute\FieldType;
use Drupal\Core\Field\FieldItemBase;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\TypedData\DataDefinition;

/**
 * An event contact: a name with an email address and/or phone number.
 */
#[FieldType(
  id: 'meck_event_contact',
  label: new TranslatableMarkup('Meck event contact'),
  description: new TranslatableMarkup('A contact name with an email address and phone number.'),
  default_widget: 'meck_event_contact',
  default_formatter: 'meck_event_contact',
)]
class EventContactItem extends FieldItemBase {

  /**
   * {@inheritdoc}
   */
  public static function propertyDefinitions(FieldStorageDefinitionInterface $field_definition): array {
    return [
      'name' => DataDefinition::create('string')->setLabel(new TranslatableMarkup('Name'))->setRequired(TRUE),
      'email' => DataDefinition::create('email')->setLabel(new TranslatableMarkup('Email')),
      'phone' => DataDefinition::create('string')->setLabel(new TranslatableMarkup('Phone')),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public static function mainPropertyName(): string {
    return 'name';
  }

  /**
   * {@inheritdoc}
   */
  public static function schema(FieldStorageDefinitionInterface $field_definition): array {
    return [
      'columns' => [
        'name' => ['type' => 'varchar', 'length' => 120, 'not null' => FALSE],
        'email' => ['type' => 'varchar', 'length' => 254, 'not null' => FALSE],
        'phone' => ['type' => 'varchar', 'length' => 40, 'not null' => FALSE],
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function isEmpty(): bool {
    return trim((string) $this->get('name')->getValue()) === '';
  }

  /**
   * {@inheritdoc}
   */
  public function getConstraints(): array {
    $constraints = parent::getConstraints();
    $manager = \Drupal::typedDataManager()->getValidationConstraintManager();
    $constraints[] = $manager->create('ComplexData', [
      'name' => ['Length' => ['max' => 120]],
      'phone' => ['Length' => ['max' => 40]],
    ]);
    return $constraints;
  }

}
