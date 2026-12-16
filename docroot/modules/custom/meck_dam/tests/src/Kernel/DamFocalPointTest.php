<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_dam\Kernel;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\image\Entity\ImageStyle;
use Drupal\meck_component_base\ImageFocus;
use Drupal\media\Entity\Media;
use Drupal\staff_directory\StaffDirectoryMedia;
use Drupal\Tests\acquia_dam\Kernel\AcquiaDamKernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * One focal point per Acquia DAM image, used by styles and components.
 *
 * @group meck_dam
 */
#[Group('meck_dam')]
#[RunTestsInSeparateProcesses]
class DamFocalPointTest extends AcquiaDamKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['crop', 'focal_point', 'meck_component_base', 'staff_directory', 'meck_dam'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('crop');
    $this->installConfig(['focal_point', 'system', 'media_library']);
    foreach (['one' => [50, 50], 'two' => [300, 100]] as $name => [$width, $height]) {
      $style = ImageStyle::create(['name' => $name, 'label' => $name]);
      $style->addImageEffect([
        'id' => 'focal_point_scale_and_crop',
        'data' => ['width' => $width, 'height' => $height, 'crop_type' => 'focal_point'],
      ]);
      $style->save();
    }
  }

  /**
   * The edit form has one picker; saving it reaches styles and components.
   */
  public function testOneFocalPoint(): void {
    $media = Media::create([
      'bundle' => $this->createImageMediaType()->id(),
      'name' => 'Wheel Illustration.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
        'version_id' => '7b67948f-ee7e-405c-a0cd-344a24d8afb2',
      ],
    ]);
    $media->save();
    $helper = $this->container->get('acquia_dam.image_style_support');
    $this->assertSame('', ImageFocus::css($media));
    // Saved by Acquia DAM's own form, for one style only.
    $helper->saveCropEntity(80, 60, $media, 'two');
    $this->assertSame('80% 60%', ImageFocus::css($media));

    $this->drupalSetUpCurrentUser([], [], TRUE);
    $url = $media->toUrl('edit-form')->toString();
    $this->assertSame(200, $this->processRequest($this->getMockedRequest($url, 'GET'))->getStatusCode());
    $fields = $this->cssSelect('input.focal-point');
    $this->assertCount(1, $fields);
    $this->assertSame('80,60', (string) $fields[0]['value']);
    $this->assertSame('focal_points[image][focal_point]', (string) $fields[0]['name']);

    $this->doFormSubmit($url, [
      'name' => [['value' => 'Wheel Illustration.ai']],
      'focal_points' => ['image' => ['focal_point' => '10,20']],
    ]);
    $crops = $this->container->get('entity_type.manager')->getStorage('crop')->loadByProperties(['entity_type' => 'media']);
    $this->assertCount(1, $crops);
    $this->assertSame(ImageFocus::damUri($media), reset($crops)->get('uri')->value);
    $media = Media::load($media->id());
    $this->assertSame('10% 20%', ImageFocus::css($media));
    $this->assertSame('nw', ImageFocus::widenAnchor(ImageFocus::position($media)));

    // Every Focal Point style crops around it.
    foreach (['one', 'two'] as $name) {
      $uri = ImageStyle::load($name)->buildUri(ImageFocus::damUri($media));
      $this->assertStringContainsString('k=nw', $this->container->get('file_url_generator')->generateAbsoluteString($uri));
    }
    // And so do components that crop in the browser.
    $image = StaffDirectoryMedia::image((string) $media->uuid(), new CacheableMetadata());
    $this->assertSame('10% 20%', $image['position'] ?? NULL);
  }

}
