<?php

declare(strict_types=1);

// phpcs:disable Drupal.Arrays.Array.LongLineDeclaration
namespace Drupal\Tests\staff_directory\Kernel;

use Drupal\staff_directory\Element\StaffDirectoryBuilder;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\media\Entity\MediaType;
use Drupal\meck_component_base\AltText;
use Drupal\meck_component_base\Element\MediaPicker;
use PHPUnit\Framework\Attributes\Group;

/**
 * The image picker is the DAM image picker (staff_directory 1.5.5).
 *
 * Mike's feature lock, Nov. 19, 2026 (items 43 + 43a): the shared picker
 * opens on the Acquia DAM image tab; a site with Acquia DAM offers DAM
 * images only (no upload tab); a site without it keeps the upload tab; a
 * saved image of any image type is still accepted. No DAM sign-in: the DAM
 * type is a core image stand-in with the DAM description field.
 *
 * @group staff_directory
 */
#[Group('staff_directory')]
class DamPickerDefaultTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'file', 'image', 'field', 'media', 'media_library', 'views', 'meck_component_base', 'meck_colors', 'staff_directory'];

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
    FieldStorageConfig::create(['field_name' => AltText::DESCRIPTION_FIELD, 'entity_type' => 'media', 'type' => 'string'])->save();
    FieldConfig::create([
      'field_name' => AltText::DESCRIPTION_FIELD,
      'entity_type' => 'media',
      'bundle' => 'acquia_dam_image',
      'label' => 'Description',
    ])->save();
  }

  /**
   * On a site with Acquia DAM: DAM tab only, saved local images accepted.
   */
  public function testImagePickerIsTheDamPicker(): void {
    $element = $this->picker();
    $this->assertTrue($element['#dam_default'] ?? FALSE, 'The picker is the DAM image picker.');
    $this->assertContains('image', $element['#allowed_bundles'], 'A saved local image is still accepted.');
    $this->assertSame(['acquia_dam_image'], MediaPicker::dialogBundles($element['#allowed_bundles'], TRUE), 'The dialog offers the DAM tab only.');
    $this->assertStringContainsString('Acquia DAM (Widen) image', (string) $element['#description']);
  }

  /**
   * A site without Acquia DAM keeps every image type (the upload tab).
   */
  public function testSiteWithoutDamKeepsUploadTab(): void {
    FieldConfig::loadByName('media', 'acquia_dam_image', AltText::DESCRIPTION_FIELD)->delete();
    $element = $this->picker();
    $this->assertEqualsCanonicalizing(['acquia_dam_image', 'image'], MediaPicker::dialogBundles($element['#allowed_bundles'], TRUE));
    $this->assertStringContainsString('or the site\'s Image media', (string) $element['#description']);
  }

  /**
   * Version 1.5.5 needs meck_component_base 1.5.7 (the DAM picker).
   */
  public function testVersion(): void {
    $info = \Drupal::service('info_parser')->parse(dirname(__DIR__, 3) . '/staff_directory.info.yml');
    // At least the version that added this (exact pins broke on every bump).
    $this->assertTrue(version_compare($info['version'], '1.5.5', '>='), 'Version ' . $info['version'] . ' is at least 1.5.5.');
    $this->assertContains('meck_component_base:meck_component_base (>=1.5.7)', $info['dependencies']);
  }

  /**
   * The component's image picker element.
   */
  protected function picker(): array {
    $method = new \ReflectionMethod(StaffDirectoryBuilder::class, 'mediaElement');
    $element = $method->invoke(NULL, ['type' => 'media', 'title' => 'Image'], '');
    $this->assertContains($element['#type'], ['meck_media_picker', 'staff_directory_media_picker']);
    return $element;
  }

}
