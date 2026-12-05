<?php

declare(strict_types=1);

namespace Drupal\meck_event_page\Plugin\Field\FieldType;

use Drupal\Core\Field\Attribute\FieldType;
use Drupal\Core\Field\FieldItemBase;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\TypedData\DataDefinition;

/**
 * One date of a Meck Event, with its own time, place and links.
 *
 * start and end are Unix timestamps. A place is a county facility (its page
 * address, name and street address are copied in, so the page shows them
 * even when the facility list cannot be read) or a typed name and address;
 * neither means the date has no physical location. signup and online are
 * optional links for this date only (online falls back to the event's Join
 * Online link). note is a short line such as "Moved to the Library".
 */
#[FieldType(
  id: 'meck_event_date',
  label: new TranslatableMarkup('Meck event date'),
  description: new TranslatableMarkup('A date and time with its own location, sign-up and online links.'),
  default_widget: 'meck_event_date',
  default_formatter: 'meck_event_date',
)]
class EventDateItem extends FieldItemBase {

  public const TEXT = ['place' => 255, 'note' => 160, 'facility' => 2048, 'signup' => 2048, 'online' => 2048];

  /**
   * {@inheritdoc}
   */
  public static function propertyDefinitions(FieldStorageDefinitionInterface $field_definition): array {
    return [
      'start' => DataDefinition::create('timestamp')->setLabel(new TranslatableMarkup('Starts'))->setRequired(TRUE),
      'end' => DataDefinition::create('timestamp')->setLabel(new TranslatableMarkup('Ends')),
      'facility' => DataDefinition::create('string')->setLabel(new TranslatableMarkup('Facility page address')),
      'place' => DataDefinition::create('string')->setLabel(new TranslatableMarkup('Location name')),
      'address' => DataDefinition::create('string')->setLabel(new TranslatableMarkup('Street address')),
      'signup' => DataDefinition::create('string')->setLabel(new TranslatableMarkup('Sign up link')),
      'online' => DataDefinition::create('string')->setLabel(new TranslatableMarkup('Join online link')),
      'note' => DataDefinition::create('string')->setLabel(new TranslatableMarkup('Note')),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public static function mainPropertyName(): string {
    return 'start';
  }

  /**
   * {@inheritdoc}
   */
  public static function schema(FieldStorageDefinitionInterface $field_definition): array {
    return [
      'columns' => [
        'start' => ['type' => 'int', 'size' => 'big', 'not null' => FALSE],
        'end' => ['type' => 'int', 'size' => 'big', 'not null' => FALSE],
        'facility' => ['type' => 'varchar', 'length' => 2048, 'not null' => FALSE],
        'place' => ['type' => 'varchar', 'length' => 255, 'not null' => FALSE],
        'address' => ['type' => 'text', 'size' => 'normal', 'not null' => FALSE],
        'signup' => ['type' => 'varchar', 'length' => 2048, 'not null' => FALSE],
        'online' => ['type' => 'varchar', 'length' => 2048, 'not null' => FALSE],
        'note' => ['type' => 'varchar', 'length' => 160, 'not null' => FALSE],
      ],
      'indexes' => ['start' => ['start']],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function isEmpty(): bool {
    return !is_numeric($this->get('start')->getValue());
  }

  /**
   * TRUE when this date has a physical location.
   */
  public function hasPlace(): bool {
    return trim((string) $this->get('facility')->getValue()) !== '' || trim((string) $this->get('place')->getValue()) !== '' || trim((string) $this->get('address')->getValue()) !== '';
  }

}
