<?php

declare(strict_types=1);

namespace Drupal\meck_ordinance\Plugin\Field\FieldType;

use Drupal\Core\Field\Attribute\FieldType;
use Drupal\Core\Field\FieldItemBase;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\TypedData\DataDefinition;
use Drupal\meck_ordinance\OrdinanceMarkup;

/**
 * One article, section or subsection of an ordinance.
 *
 * Multi-value; the field delta is the reading order (the default multi-value
 * widget makes rows draggable).
 */
#[FieldType(
  id: 'meck_ordinance_section',
  label: new TranslatableMarkup('Ordinance section'),
  description: new TranslatableMarkup('An article, section or subsection: level, number, heading, body (basic HTML) and history notes.'),
  category: 'general',
  default_widget: 'meck_ordinance_section_default',
  default_formatter: 'meck_ordinance_layout',
)]
final class OrdinanceSectionItem extends FieldItemBase {

  /**
   * Levels, in nesting order.
   */
  public const LEVELS = ['article', 'section', 'subsection'];

  /**
   * {@inheritdoc}
   */
  public static function propertyDefinitions(FieldStorageDefinitionInterface $field_definition): array {
    $properties['level'] = DataDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Level'))
      ->addConstraint('AllowedValues', ['choices' => self::LEVELS]);
    $properties['number'] = DataDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Number'));
    $properties['heading'] = DataDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Heading'));
    $properties['body'] = DataDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Body'));
    $properties['history'] = DataDefinition::create('string')
      ->setLabel(new TranslatableMarkup('History notes'));
    return $properties;
  }

  /**
   * {@inheritdoc}
   */
  public static function schema(FieldStorageDefinitionInterface $field_definition): array {
    return [
      'columns' => [
        'level' => ['type' => 'varchar', 'length' => 16, 'not null' => FALSE],
        'number' => ['type' => 'varchar', 'length' => 64, 'not null' => FALSE],
        'heading' => ['type' => 'varchar', 'length' => 255, 'not null' => FALSE],
        'body' => ['type' => 'text', 'size' => 'big', 'not null' => FALSE],
        'history' => ['type' => 'text', 'size' => 'normal', 'not null' => FALSE],
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public static function mainPropertyName(): string {
    return 'heading';
  }

  /**
   * {@inheritdoc}
   */
  public function isEmpty(): bool {
    foreach (['number', 'heading', 'body'] as $key) {
      if (trim((string) $this->get($key)->getValue()) !== '') {
        return FALSE;
      }
    }
    return TRUE;
  }

  /**
   * {@inheritdoc}
   */
  public function preSave(): void {
    parent::preSave();
    $level = (string) $this->get('level')->getValue();
    if (!in_array($level, self::LEVELS, TRUE)) {
      $this->set('level', 'section');
    }
    // Plain text properties.
    foreach (['number', 'heading'] as $key) {
      $this->set($key, trim(strip_tags((string) $this->get($key)->getValue())));
    }
    $history = preg_split('/\R/', strip_tags((string) $this->get('history')->getValue())) ?: [];
    $this->set('history', implode("\n", array_values(array_filter(array_map('trim', $history), 'strlen'))));
    // Basic HTML only.
    $this->set('body', OrdinanceMarkup::filter((string) $this->get('body')->getValue()));
  }

  /**
   * {@inheritdoc}
   */
  public static function generateSampleValue(\Drupal\Core\Field\FieldDefinitionInterface $field_definition): array {
    return [
      'level' => 'section',
      'number' => '1.100',
      'heading' => 'Short Title',
      'body' => '<p>This ordinance will be known as the Sample Ordinance.</p>',
      'history' => '',
    ];
  }

}
