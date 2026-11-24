<?php

declare(strict_types=1);

namespace Drupal\ravnur_live_stream\Plugin\Field\FieldType;

use Drupal\Core\Field\Attribute\FieldType;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemBase;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\TypedData\DataDefinition;
use Drupal\Core\TypedData\MapDataDefinition;
use Drupal\ravnur_live_stream\StreamData;

/**
 * A Ravnur live stream card (no media entity).
 *
 * The parsed embed (host, kind, id), the player title and the live-captions
 * confirmation are columns; the card text, layout, buttons and options are
 * kept in a serialized "options" map of clean values.
 *
 * @property string $host
 * @property string $kind
 * @property string $stream_id
 * @property string $title
 * @property bool $captions_live
 * @property array $options
 */
#[FieldType(
  id: 'ravnur_live_stream',
  label: new TranslatableMarkup('Ravnur live stream'),
  description: new TranslatableMarkup('A Ravnur (MeckTV) live stream or video from an embed link, shown as an accessible click-to-load card.'),
  category: 'mecklenburg_components',
  default_widget: 'ravnur_live_stream',
  default_formatter: 'ravnur_live_stream',
)]
class LiveStreamItem extends FieldItemBase {

  /**
   * {@inheritdoc}
   */
  public static function propertyDefinitions(FieldStorageDefinitionInterface $field_definition) {
    $properties['host'] = DataDefinition::create('string')->setLabel(new TranslatableMarkup('Embed host'))->setRequired(TRUE);
    $properties['kind'] = DataDefinition::create('string')->setLabel(new TranslatableMarkup('Kind (live, event or media)'));
    $properties['stream_id'] = DataDefinition::create('string')->setLabel(new TranslatableMarkup('Channel, event or media id'));
    $properties['title'] = DataDefinition::create('string')->setLabel(new TranslatableMarkup('Video title'));
    $properties['captions_live'] = DataDefinition::create('boolean')->setLabel(new TranslatableMarkup('Live captions provided'));
    $properties['options'] = MapDataDefinition::create()->setLabel(new TranslatableMarkup('Card options'));
    return $properties;
  }

  /**
   * {@inheritdoc}
   */
  public static function mainPropertyName() {
    return 'stream_id';
  }

  /**
   * {@inheritdoc}
   */
  public static function schema(FieldStorageDefinitionInterface $field_definition) {
    return [
      'columns' => [
        'host' => ['type' => 'varchar_ascii', 'length' => 253, 'not null' => FALSE],
        'kind' => ['type' => 'varchar_ascii', 'length' => 8, 'not null' => FALSE],
        'stream_id' => ['type' => 'varchar_ascii', 'length' => 64, 'not null' => FALSE],
        'title' => ['type' => 'varchar', 'length' => StreamData::TITLE_MAX, 'not null' => FALSE],
        'captions_live' => ['type' => 'int', 'size' => 'tiny', 'not null' => FALSE],
        'options' => ['type' => 'blob', 'size' => 'big', 'serialize' => TRUE, 'not null' => FALSE],
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function isEmpty() {
    $id = $this->get('stream_id')->getValue();
    return $id === NULL || trim((string) $id) === '';
  }

  /**
   * {@inheritdoc}
   */
  public function preSave(): void {
    parent::preSave();
    // Whatever the source (form, API, migration), store clean values.
    foreach (StreamData::toFieldItem((array) $this->getValue()) as $key => $value) {
      $this->set($key, $value);
    }
  }

  /**
   * Returns the normalized stream values.
   *
   * @return array<string, mixed>
   *   See StreamData::defaults().
   */
  public function toStream(): array {
    return StreamData::normalize((array) $this->getValue());
  }

  /**
   * {@inheritdoc}
   */
  public static function generateSampleValue(FieldDefinitionInterface $field_definition) {
    return StreamData::toFieldItem([
      'host' => 'mecklenburg-embed.ravnur.com',
      'kind' => 'live',
      'stream_id' => 'ny1WRe',
      'title' => 'MeckTV live stream',
      'heading' => 'Watch MeckTV',
    ]);
  }

}
