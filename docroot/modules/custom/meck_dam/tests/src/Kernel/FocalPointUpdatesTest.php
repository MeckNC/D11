<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_dam\Kernel;

use Drupal\Core\File\FileExists;
use Drupal\file\Entity\File;
use Drupal\image\Entity\ImageStyle;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_component_base\ImageFocus;
use Drupal\media\Entity\Media;
use Drupal\Tests\media\Traits\MediaTypeCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The focal point updates, and the focal point of an uploaded image.
 *
 * @group meck_dam
 */
#[Group('meck_dam')]
#[RunTestsInSeparateProcesses]
class FocalPointUpdatesTest extends KernelTestBase {

  use MediaTypeCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system', 'user', 'field', 'file', 'image', 'media', 'crop', 'focal_point', 'meck_component_base',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    foreach (['user', 'file', 'media', 'crop'] as $type) {
      $this->installEntitySchema($type);
    }
    $this->installSchema('file', 'file_usage');
    $this->installConfig(['field', 'system', 'image', 'file', 'media', 'focal_point', 'crop']);
    require_once __DIR__ . '/../../../meck_dam.post_update.php';
  }

  /**
   * Centered crops change, others stay, twice is harmless.
   */
  public function testStyles(): void {
    foreach (['400x400' => 'center-center', 'rpg_square_400' => 'left-top'] as $name => $anchor) {
      $style = ImageStyle::create(['name' => $name, 'label' => $name]);
      $style->addImageEffect([
        'id' => 'image_scale_and_crop',
        'weight' => 1,
        'data' => ['width' => 400, 'height' => 400, 'anchor' => $anchor],
      ]);
      $style->save();
    }
    $this->assertSame('Image styles now crop around the focal point: 400x400.', meck_dam_post_update_focal_point_image_styles());
    $effects = array_values(ImageStyle::load('400x400')->getEffects()->getConfiguration());
    $this->assertCount(1, $effects);
    $this->assertSame('focal_point_scale_and_crop', $effects[0]['id']);
    $this->assertEquals(['width' => 400, 'height' => 400, 'crop_type' => 'focal_point'], $effects[0]['data']);
    $this->assertSame('No image styles to update.', meck_dam_post_update_focal_point_image_styles());
  }

  /**
   * Uploaded images: the widget update, and the point components read.
   */
  public function testUploadedImage(): void {
    $type = $this->createMediaType('image', ['id' => 'image']);
    $field = $type->getSource()->getSourceFieldDefinition($type)->getName();
    $this->assertSame('field_media_image', $field);
    $display = \Drupal::service('entity_display.repository')->getFormDisplay('media', 'image');
    $display->setComponent($field, ['type' => 'image_image'])->save();
    $this->assertStringContainsString('media.image.default', meck_dam_post_update_focal_point_widget());
    $display = \Drupal::service('entity_display.repository')->getFormDisplay('media', 'image');
    $this->assertSame('image_focal_point', $display->getComponent($field)['type']);

    $uri = \Drupal::service('file_system')->copy($this->root . '/core/misc/druplicon.png', 'public://druplicon.png', FileExists::Replace);
    $file = File::create(['uri' => $uri]);
    $file->save();
    [$width, $height] = getimagesize($uri);
    $media = Media::create(['bundle' => 'image', 'name' => 'Logo', $field => ['target_id' => $file->id(), 'width' => $width, 'height' => $height]]);
    $media->save();
    // Focal Point's default, the center, counts as not set.
    $this->assertSame('', ImageFocus::css($media));
    $manager = \Drupal::service('focal_point.manager');
    $manager->saveCropEntity(25, 75, $width, $height, $manager->getCropEntity($file, 'focal_point'));
    $this->assertSame('25% 75%', ImageFocus::css($media));
  }

}
