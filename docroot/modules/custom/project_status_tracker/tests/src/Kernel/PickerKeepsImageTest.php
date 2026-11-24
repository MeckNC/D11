<?php

declare(strict_types=1);

// phpcs:disable Drupal.Arrays.Array.LongLineDeclaration
namespace Drupal\Tests\project_status_tracker\Kernel;

use Drupal\project_status_tracker\ProjectTrackerSpec;
use Drupal\file\Entity\File;
use Drupal\KernelTests\KernelTestBase;
use Drupal\media\Entity\Media;
use Drupal\media\Entity\MediaType;
use Drupal\project_status_tracker\ProjectTrackerData;
use PHPUnit\Framework\Attributes\Group;

/**
 * Bug F1: a full block form submit kept losing the picked image (1.3.4).
 *
 * The field "image" shares its name with its group "image". normalize()
 * flattens values that are already flat, so the picker's own value
 * (['target_id' => 'media:ID']) was taken for the group and dropped.
 *
 * @group project_status_tracker
 */
#[Group('project_status_tracker')]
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
   * The submitted picker value survives the builder's and the block's normalize.
   */
  public function testFullSubmitKeepsImage(): void {
    file_put_contents('public://a.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));
    $file = File::create(['uri' => 'public://a.png']);
    $file->save();
    $media = Media::create(['bundle' => 'image', 'name' => 'a.png', 'field_media_image' => ['target_id' => $file->id(), 'alt' => 'A']]);
    $media->save();
    // As submitted by the full-page block form (group "image", field "image").
    $submitted = ['image' => [
      'image' => ['target_id' => 'media:' . $media->id(), 'actions' => ['open' => 'Replace image', 'remove' => 'Remove image'], 'update' => 'Update the selected image'],
      'image_alt' => 'media',
      'image_alt_text' => '',
    ]];
    // validateBuilder() flattens, then normalize() flattens again.
    $this->assertSame($media->uuid(), ProjectTrackerData::normalize(ProjectTrackerData::flatten($submitted), TRUE)['image']);
    // blockSubmit() normalizes the already normalized value.
    $once = ProjectTrackerData::normalize(ProjectTrackerData::flatten($submitted));
    $this->assertSame($media->uuid(), $once['image']);
    $this->assertSame($media->uuid(), ProjectTrackerData::normalize($once)['image']);
    $this->assertSame('media', $once['image_alt']);
  }

  /**
   * A group container is told apart from a field value with the same name.
   */
  public function testIsGroupValue(): void {
    $spec = ProjectTrackerSpec::definition();
    $this->assertTrue(ProjectTrackerData::isGroupValue($spec, 'image', ['image' => [], 'image_alt' => 'media']));
    $this->assertFalse(ProjectTrackerData::isGroupValue($spec, 'image', ['target_id' => 'media:1']));
    $this->assertFalse(ProjectTrackerData::isGroupValue($spec, 'image', 'uuid-string'));
    $this->assertFalse(ProjectTrackerData::isGroupValue($spec, 'heading', ['x' => 1]));
  }

}
