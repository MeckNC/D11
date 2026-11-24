<?php

declare(strict_types=1);

// phpcs:disable Drupal.Arrays.Array.LongLineDeclaration
namespace Drupal\Tests\office_hours_card\Kernel;

use Drupal\file\Entity\File;
use Drupal\KernelTests\KernelTestBase;
use Drupal\media\Entity\Media;
use Drupal\media\Entity\MediaType;
use Drupal\office_hours_card\OfficeHoursCardData;
use PHPUnit\Framework\Attributes\Group;

/**
 * Bug F1: the map image picker's "media:ID" value was not read (1.4.6).
 *
 * A full block form submit then said "Location 1: choose a Map image".
 *
 * @group office_hours_card
 */
#[Group('office_hours_card')]
class PickerKeepsImageTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'file', 'image', 'field', 'media', 'meck_component_base'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('file');
    $this->installEntitySchema('media');
    $this->installSchema('file', ['file_usage']);
    $this->installConfig(['system', 'image', 'media']);
    $type = MediaType::create(['id' => 'image', 'label' => 'Image', 'source' => 'image']);
    $type->save();
    $field = $type->getSource()->createSourceField($type);
    $field->getFieldStorageDefinition()->save();
    $field->save();
    $type->set('source_configuration', ['source_field' => $field->getName()])->save();
  }

  /**
   * The picker value, an ID and a UUID all give the media UUID.
   */
  public function testPickerValueIsRead(): void {
    file_put_contents('public://m.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));
    $file = File::create(['uri' => 'public://m.png']);
    $file->save();
    $media = Media::create(['bundle' => 'image', 'name' => 'm.png', 'field_media_image' => ['target_id' => $file->id(), 'alt' => 'M']]);
    $media->save();
    $id = (string) $media->id();
    $this->assertSame($media->uuid(), OfficeHoursCardData::mediaUuid(['target_id' => 'media:' . $id, 'actions' => [], 'update' => 'x']));
    $this->assertSame($media->uuid(), OfficeHoursCardData::mediaUuid('media:' . $id));
    $this->assertSame($media->uuid(), OfficeHoursCardData::mediaUuid($id));
    $this->assertSame($media->uuid(), OfficeHoursCardData::mediaUuid($media->uuid()));
    $this->assertSame('', OfficeHoursCardData::mediaUuid('media:99999'));
    $this->assertSame('', OfficeHoursCardData::mediaUuid(['target_id' => '']));
  }

}
