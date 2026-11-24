<?php

declare(strict_types=1);

namespace Drupal\Tests\responsive_photo_gallery\Kernel;

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\file\Entity\File;
use Drupal\KernelTests\KernelTestBase;
use Drupal\media\Entity\Media;
use Drupal\media\Entity\MediaType;
use Drupal\media\MediaInterface;
use Drupal\meck_component_base\AltText;
use Drupal\responsive_photo_gallery\GalleryBuilder;
use Drupal\responsive_photo_gallery\Plugin\Block\ResponsivePhotoGalleryBlock;
use PHPUnit\Framework\Attributes\Group;

/**
 * Gallery alt is the DAM description only, never the media name.
 *
 * Mike, Nov. 17, 2026 (4:11 PM ET): never use the image name as alt text.
 * Like the IDE report, the DAM Alt Text field and the image alt hold the
 * title. No DAM sign-in: the DAM image type is a core image stand-in with
 * the same two DAM fields.
 *
 * @group responsive_photo_gallery
 */
#[Group('responsive_photo_gallery')]
class DamDescriptionAltTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'file',
    'image',
    'field',
    'media',
    'meck_component_base',
    'meck_colors',
    'responsive_photo_gallery',
  ];

  /**
   * The test image file.
   */
  protected File $file;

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
    foreach (['acquia_dam_image', 'image'] as $id) {
      $type = MediaType::create(['id' => $id, 'label' => $id, 'source' => 'image']);
      $type->save();
      $field = $type->getSource()->createSourceField($type);
      $field->getFieldStorageDefinition()->save();
      $field->save();
      $type->set('source_configuration', ['source_field' => $field->getName()])->save();
    }
    foreach ([AltText::DESCRIPTION_FIELD => 'Description', 'acquia_dam_alt_text' => 'Alt text'] as $name => $label) {
      FieldStorageConfig::create(['field_name' => $name, 'entity_type' => 'media', 'type' => 'string'])->save();
      FieldConfig::create([
        'field_name' => $name,
        'entity_type' => 'media',
        'bundle' => 'acquia_dam_image',
        'label' => $label,
      ])->save();
    }
    file_put_contents('public://statue.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));
    $this->file = File::create(['uri' => 'public://statue.png']);
    $this->file->save();
  }

  /**
   * A media item; the DAM fields only on the DAM type.
   */
  protected function media(string $bundle, string $name, string $image_alt, ?string $dam_alt = NULL, ?string $description = NULL): MediaInterface {
    $source = MediaType::load($bundle)->getSource()->getConfiguration()['source_field'];
    $values = [
      'bundle' => $bundle,
      'name' => $name,
      $source => ['target_id' => $this->file->id(), 'alt' => $image_alt],
    ];
    if ($dam_alt !== NULL) {
      $values['acquia_dam_alt_text'] = $dam_alt;
    }
    if ($description !== NULL) {
      $values[AltText::DESCRIPTION_FIELD] = $description;
    }
    $media = Media::create($values);
    $media->save();
    return $media;
  }

  /**
   * The source image item of a media item.
   */
  protected function item(MediaInterface $media) {
    return $media->get($media->getSource()->getConfiguration()['source_field'])->first();
  }

  /**
   * The gallery's own alt for a media item (no override), as rendered.
   */
  protected function galleryAlt(MediaInterface $media): string {
    $builder = $this->container->get(GalleryBuilder::class);
    $method = new \ReflectionMethod($builder, 'mediaAlt');
    return $method->invoke($builder, $media, $this->item($media));
  }

  /**
   * DAM image with a description: the description, not the title.
   */
  public function testDamDescriptionIsTheAlt(): void {
    $media = $this->media('acquia_dam_image', 'Lady Justice.jpg', 'Lady Justice', 'Lady Justice', 'Photo of the Lady Justice Statue');
    $this->assertSame('Photo of the Lady Justice Statue', $this->container->get(GalleryBuilder::class)->mediaAltOrNull($media));
    $this->assertSame('Photo of the Lady Justice Statue', ResponsivePhotoGalleryBlock::pickerAlt($media), 'The picker shows the description as the photo\'s own alt.');
    $this->assertSame('Photo of the Lady Justice Statue', $this->galleryAlt($media));
  }

  /**
   * DAM image without a description: no alt (the picker then requires one).
   */
  public function testNoDescriptionGivesNoAlt(): void {
    $media = $this->media('acquia_dam_image', 'County seal.png', 'County seal', 'County seal', '');
    $this->assertNull($this->container->get(GalleryBuilder::class)->mediaAltOrNull($media));
    $this->assertNull(ResponsivePhotoGalleryBlock::pickerAlt($media), 'No own alt: the picker asks for alt text (required).');
    $this->assertSame('', $this->galleryAlt($media), 'Empty, never "County seal".');
  }

  /**
   * Non-DAM image: its own alt counts, but never its name.
   */
  public function testNonDamImageNeverUsesTheName(): void {
    $own = $this->media('image', 'courthouse.jpg', 'Courthouse steps at noon');
    $this->assertSame('Courthouse steps at noon', $this->galleryAlt($own));
    $named = $this->media('image', 'courthouse.jpg', 'courthouse');
    $this->assertNull($this->container->get(GalleryBuilder::class)->mediaAltOrNull($named));
    $this->assertSame('', $this->galleryAlt($named));
    $none = $this->media('image', 'IMG_2041.jpg', '');
    $this->assertSame('', $this->galleryAlt($none), 'Empty, not "IMG_2041".');
  }

}
