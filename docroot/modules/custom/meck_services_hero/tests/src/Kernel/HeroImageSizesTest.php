<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_services_hero\Kernel;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\file\Entity\File;
use Drupal\image\Entity\ImageStyle;
use Drupal\media\Entity\Media;
use Drupal\media\Entity\MediaType;
use Drupal\meck_services_hero\HeroImage;
use Drupal\Tests\acquia_dam\Kernel\AcquiaDamKernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The hero and cards ask for an image in the size the screen needs.
 *
 * @group meck_services_hero
 */
#[Group('meck_services_hero')]
#[RunTestsInSeparateProcesses]
class HeroImageSizesTest extends AcquiaDamKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['meck_component_base'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system']);
    $this->drupalSetUpCurrentUser([], [], TRUE);
    // The block needs many modules; only the image class is tested here.
    require_once dirname(__DIR__, 3) . '/src/HeroImage.php';
    foreach (['small' => 480, 'middle' => 1090, 'huge' => 3000] as $name => $width) {
      $style = ImageStyle::create(['name' => $name, 'label' => $name]);
      $style->addImageEffect(['id' => 'image_scale', 'data' => ['width' => $width, 'height' => NULL, 'upscale' => FALSE]]);
      $style->save();
    }
    $crop = ImageStyle::create(['name' => 'crop', 'label' => 'crop']);
    $crop->addImageEffect(['id' => 'image_scale_and_crop', 'data' => ['width' => 600, 'height' => 600]]);
    $crop->save();
  }

  /**
   * An Acquia DAM image never loads at full size.
   */
  public function testDam(): void {
    $media = Media::create([
      'bundle' => $this->createImageMediaType()->id(),
      'name' => 'Wheel Illustration.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
        'version_id' => '7b67948f-ee7e-405c-a0cd-344a24d8afb2',
      ],
    ]);
    $media->save();
    $html = $this->html($media);
    $this->assertMatchesRegularExpression('~ src="https://[^"]+w=1024&amp;quality=80"~', $html);
    $this->assertMatchesRegularExpression('~ srcset="https://[^"]+w=480&amp;quality=80 480w, [^"]+w=1920&amp;quality=80 1920w"~', $html);
    $this->assertStringContainsString('sizes="(min-width: 48rem) 55vw, 100vw"', $html);
    $this->assertStringContainsString('fetchpriority="high"', $html);
  }

  /**
   * An uploaded image uses the styles that scale, never one that crops.
   */
  public function testUpload(): void {
    $image = imagecreatetruecolor(2000, 1000);
    imagejpeg($image, 'public://big photo.jpg');
    $file = File::create(['uri' => 'public://big photo.jpg', 'status' => 1]);
    $file->save();
    $type = MediaType::create(['id' => 'upload', 'label' => 'Upload', 'source' => 'image']);
    $type->save();
    $source_field = $type->getSource()->createSourceField($type);
    $source_field->getFieldStorageDefinition()->save();
    $source_field->save();
    $field = $source_field->getName();
    $type->set('source_configuration', ['source_field' => $field])->save();
    $media = Media::create(['bundle' => $type->id(), 'name' => 'Big', $field => ['target_id' => $file->id(), 'width' => 2000, 'height' => 1000]]);
    $media->save();
    $html = $this->html($media);
    $this->assertMatchesRegularExpression('~ src="[^"]*/styles/middle/[^"]+"~', $html);
    $this->assertMatchesRegularExpression('~ srcset="[^" ]*/styles/small/[^" ]+ 480w, [^" ]*/styles/middle/[^" ]+ 1090w"~', $html);
    $this->assertStringNotContainsString('/styles/crop/', $html);
    $this->assertStringNotContainsString('/styles/huge/', $html);
  }

  /**
   * The printed image.
   */
  private function html(Media $media): string {
    $build = HeroImage::build($media, TRUE, '', new CacheableMetadata());
    $this->assertNotEmpty($build);
    return (string) $this->container->get('renderer')->renderInIsolation($build);
  }

}
