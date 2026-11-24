<?php

declare(strict_types=1);

namespace Drupal\responsive_youtube\Plugin\Field\FieldType;

use Drupal\Core\Field\Attribute\FieldType;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemBase;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\TypedData\DataDefinition;
use Drupal\responsive_youtube\VideoData;
use Drupal\responsive_youtube\YouTubeUrl;

/**
 * A YouTube video from a link, with its accessibility details.
 *
 * A plain field (no media entity): the canonical link, the accessible title
 * and the optional transcript, transcript link and audio-described link.
 *
 * @property string $url
 * @property string $title
 * @property string $aspect
 * @property int $start
 * @property bool $captions_verified
 * @property string $transcript_value
 * @property string $transcript_format
 * @property string $transcript_url
 * @property string $described_url
 */
#[FieldType(
  id: 'responsive_youtube',
  label: new TranslatableMarkup('YouTube video (responsive)'),
  description: new TranslatableMarkup('A YouTube link shown as an accessible, responsive, click-to-load player, with title, transcript and audio-description links.'),
  category: 'mecklenburg_components',
  default_widget: 'responsive_youtube',
  default_formatter: 'responsive_youtube',
)]
class YouTubeItem extends FieldItemBase {

  /**
   * {@inheritdoc}
   */
  public static function propertyDefinitions(FieldStorageDefinitionInterface $field_definition) {
    $properties['url'] = DataDefinition::create('string')->setLabel(new TranslatableMarkup('YouTube link'))->setRequired(TRUE);
    $properties['title'] = DataDefinition::create('string')->setLabel(new TranslatableMarkup('Video title'));
    $properties['aspect'] = DataDefinition::create('string')->setLabel(new TranslatableMarkup('Shape'));
    $properties['start'] = DataDefinition::create('integer')->setLabel(new TranslatableMarkup('Start at (seconds)'));
    $properties['captions_verified'] = DataDefinition::create('boolean')->setLabel(new TranslatableMarkup('Has accurate captions'));
    $properties['transcript_value'] = DataDefinition::create('string')->setLabel(new TranslatableMarkup('Transcript'));
    $properties['transcript_format'] = DataDefinition::create('filter_format')->setLabel(new TranslatableMarkup('Transcript text format'));
    $properties['transcript_url'] = DataDefinition::create('string')->setLabel(new TranslatableMarkup('Transcript link'));
    $properties['described_url'] = DataDefinition::create('string')->setLabel(new TranslatableMarkup('Audio-described version link'));
    return $properties;
  }

  /**
   * {@inheritdoc}
   */
  public static function mainPropertyName() {
    return 'url';
  }

  /**
   * {@inheritdoc}
   */
  public static function schema(FieldStorageDefinitionInterface $field_definition) {
    return [
      'columns' => [
        'url' => ['type' => 'varchar', 'length' => 2048, 'not null' => FALSE],
        'title' => ['type' => 'varchar', 'length' => VideoData::TITLE_MAX, 'not null' => FALSE],
        'aspect' => ['type' => 'varchar', 'length' => 8, 'not null' => FALSE],
        'start' => ['type' => 'int', 'unsigned' => TRUE, 'not null' => FALSE],
        'captions_verified' => ['type' => 'int', 'size' => 'tiny', 'not null' => FALSE],
        'transcript_value' => ['type' => 'text', 'size' => 'big', 'not null' => FALSE],
        'transcript_format' => ['type' => 'varchar_ascii', 'length' => 255, 'not null' => FALSE],
        'transcript_url' => ['type' => 'varchar', 'length' => 2048, 'not null' => FALSE],
        'described_url' => ['type' => 'varchar', 'length' => 2048, 'not null' => FALSE],
      ],
      'indexes' => [
        'transcript_format' => ['transcript_format'],
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function isEmpty() {
    $url = $this->get('url')->getValue();
    return $url === NULL || trim((string) $url) === '';
  }

  /**
   * {@inheritdoc}
   */
  public function preSave(): void {
    parent::preSave();
    // Whatever the source (form, API, migration), store clean values.
    $clean = VideoData::normalize((array) $this->getValue());
    foreach ($clean as $key => $value) {
      $this->set($key, $value);
    }
    $parsed = YouTubeUrl::parse($clean['url']);
    if ($parsed && $parsed['id'] !== NULL && \Drupal::config('responsive_youtube.settings')->get('poster') === 'local') {
      // Warm the local poster now so the first visitor does not wait.
      \Drupal::service('responsive_youtube.thumbnails')->get($parsed['id']);
    }
  }

  /**
   * {@inheritdoc}
   */
  public static function generateSampleValue(FieldDefinitionInterface $field_definition) {
    return [
      'url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
      'title' => 'Big Buck Bunny (Blender Foundation short film)',
    ] + VideoData::defaults();
  }

}
