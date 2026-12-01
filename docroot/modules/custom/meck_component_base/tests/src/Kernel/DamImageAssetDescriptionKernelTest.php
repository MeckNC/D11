<?php

declare(strict_types=1);

// phpcs:disable Drupal.Arrays.Array.LongLineDeclaration
namespace Drupal\Tests\meck_component_base\Kernel;

use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\file\Entity\File;
use Drupal\KernelTests\KernelTestBase;
use Drupal\media\Entity\Media;
use Drupal\media\Entity\MediaType;
use Drupal\meck_component_base\AltText;
use Drupal\meck_component_base\DamDescriptionField;
use PHPUnit\Framework\Attributes\Group;

/**
 * DAM round 2 (1.5.8): the DAM description on "Acquia DAM: Image".
 *
 * Decision B (queue line 55): acquia_dam_image_asset gets the Description
 * field and the DAM "description" mapping, so its images get alt text from
 * it. Box stand-in: a core image media type with the real type's ID and the
 * DAM Alt Text field (the real source plugin needs a DAM key).
 *
 * @group meck_component_base
 */
#[Group('meck_component_base')]
class DamImageAssetDescriptionKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system', 'user', 'file', 'image', 'field', 'text', 'media', 'media_library', 'views', 'meck_component_base',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('file');
    $this->installEntitySchema('media');
    $this->installSchema('file', ['file_usage']);
    $this->installConfig(['system', 'image', 'media', 'media_library']);
  }

  /**
   * Creates a stand-in DAM image type with the DAM Alt Text field.
   */
  protected function damType(string $id, array $map = []): MediaType {
    $type = MediaType::create(['id' => $id, 'label' => $id, 'source' => 'image', 'field_map' => $map]);
    $type->save();
    $field = $type->getSource()->createSourceField($type);
    $field->getFieldStorageDefinition()->save();
    $field->save();
    $type->set('source_configuration', ['source_field' => $field->getName()])->save();
    if (!FieldStorageConfig::loadByName('media', 'acquia_dam_alt_text')) {
      FieldStorageConfig::create(['field_name' => 'acquia_dam_alt_text', 'entity_type' => 'media', 'type' => 'string'])->save();
    }
    FieldConfig::create(['field_name' => 'acquia_dam_alt_text', 'entity_type' => 'media', 'bundle' => $id, 'label' => 'Alt text'])->save();
    EntityFormDisplay::create(['targetEntityType' => 'media', 'bundle' => $id, 'mode' => 'default', 'status' => TRUE])->setComponent('name', ['type' => 'string_textfield'])->save();
    EntityFormDisplay::create(['targetEntityType' => 'media', 'bundle' => $id, 'mode' => 'media_library', 'status' => TRUE])->setComponent('name', ['type' => 'string_textfield'])->save();
    return MediaType::load($id);
  }

  /**
   * A media item of the type, with DAM Alt Text = its title.
   */
  protected function media(string $bundle, string $name): Media {
    file_put_contents('public://' . $name, 'x');
    $file = File::create(['uri' => 'public://' . $name]);
    $file->save();
    $source = MediaType::load($bundle)->getSource()->getConfiguration()['source_field'];
    $media = Media::create(['bundle' => $bundle, 'name' => $name, $source => ['target_id' => $file->id(), 'alt' => 'title'], 'acquia_dam_alt_text' => pathinfo($name, PATHINFO_FILENAME)]);
    $media->save();
    return $media;
  }

  /**
   * The field, mapping and widget are added; alt then comes from it.
   */
  public function testAddsFieldMappingAndAlt(): void {
    $this->damType('acquia_dam_image_asset', ['altText' => 'acquia_dam_alt_text', 'filename' => 'name']);
    $old = $this->media('acquia_dam_image_asset', 'old-photo.jpg');
    $this->assertTrue(AltText::isDam($old));
    $this->assertSame('', AltText::mediaAlt($old), 'Before 1.5.8: no description field, empty alt (never the title).');
    $before = $this->container->get('database')->query('SELECT * FROM {media_field_data} ORDER BY mid')->fetchAll(\PDO::FETCH_ASSOC);
    $this->assertSame('NOFIELD+map=none', DamDescriptionField::status());

    $msg = DamDescriptionField::apply();
    $this->assertStringContainsString('field storage, field, field map, edit form widget, hidden in the Media Library form', $msg);
    $this->assertSame('field+map', DamDescriptionField::status());

    $field = FieldConfig::loadByName('media', 'acquia_dam_image_asset', AltText::DESCRIPTION_FIELD);
    $this->assertSame('Description', (string) $field->getLabel());
    $this->assertSame('The asset description from Acquia DAM.', (string) $field->getDescription());
    $this->assertSame('string_long', $field->getType());
    $this->assertFalse($field->isRequired());
    $storage = FieldStorageConfig::loadByName('media', AltText::DESCRIPTION_FIELD);
    $this->assertTrue($storage->isTranslatable());
    $this->assertFalse((bool) $storage->getSetting('case_sensitive'));
    $this->assertSame(['altText' => 'acquia_dam_alt_text', 'filename' => 'name', 'description' => AltText::DESCRIPTION_FIELD], MediaType::load('acquia_dam_image_asset')->getFieldMap());
    $widget = EntityFormDisplay::load('media.acquia_dam_image_asset.default')->getComponent(AltText::DESCRIPTION_FIELD);
    $this->assertSame('string_textarea', $widget['type']);
    $this->assertSame(5, $widget['settings']['rows']);
    $this->assertArrayHasKey(AltText::DESCRIPTION_FIELD, EntityFormDisplay::load('media.acquia_dam_image_asset.media_library')->get('hidden'));

    // Saved values do not change: no media row is written.
    $after = $this->container->get('database')->query('SELECT * FROM {media_field_data} ORDER BY mid')->fetchAll(\PDO::FETCH_ASSOC);
    $this->assertSame($before, $after);
    $old = Media::load($old->id());
    $this->assertTrue($old->get(AltText::DESCRIPTION_FIELD)->isEmpty(), 'Old content is not filled in by this build.');
    $this->assertSame('', AltText::mediaAlt($old));

    // What Acquia DAM writes through the mapping becomes the alt text.
    $new = $this->media('acquia_dam_image_asset', 'new-photo.jpg');
    $new->set(AltText::DESCRIPTION_FIELD, 'Crews repaving Tryon Street at night')->save();
    $this->assertSame('Crews repaving Tryon Street at night', AltText::mediaAlt(Media::load($new->id())));
    $this->assertNotSame('new-photo', AltText::mediaAlt(Media::load($new->id())));

    DamDescriptionField::hideWidgets();
    $display = EntityFormDisplay::load('media.acquia_dam_image_asset.default');
    $this->assertNull($display->getComponent(AltText::DESCRIPTION_FIELD));
    $this->assertNull($display->getComponent('acquia_dam_alt_text'));
    $this->assertSame('field+map', DamDescriptionField::status());
    $this->assertSame('new-photo', Media::load($new->id())->get('acquia_dam_alt_text')->value);


    // Running again changes nothing.
    $this->assertStringContainsString('nothing changed', DamDescriptionField::apply());
  }

  /**
   * A site without the type is not changed.
   */
  public function testNoTypeNoChange(): void {
    $this->damType('acquia_dam_image');
    $names = $this->container->get('config.storage')->listAll();
    $this->assertSame('no-type', DamDescriptionField::status());
    $this->assertStringContainsString('nothing changed', DamDescriptionField::apply());
    $this->assertSame($names, $this->container->get('config.storage')->listAll());
    $this->assertNull(FieldConfig::loadByName('media', 'acquia_dam_image', AltText::DESCRIPTION_FIELD));
  }

  /**
   * An existing description mapping to another field is kept.
   */
  public function testOtherMappingKept(): void {
    FieldStorageConfig::create(['field_name' => 'field_caption', 'entity_type' => 'media', 'type' => 'string'])->save();
    $this->damType('acquia_dam_image_asset', ['description' => 'field_caption']);
    FieldConfig::create(['field_name' => 'field_caption', 'entity_type' => 'media', 'bundle' => 'acquia_dam_image_asset', 'label' => 'Caption'])->save();
    $this->assertStringContainsString('field map kept (description is mapped to field_caption)', DamDescriptionField::apply());
    $this->assertSame('field_caption', MediaType::load('acquia_dam_image_asset')->getFieldMap()['description']);
  }

  /**
   * The post update calls it, and the module is 1.5.8.
   */
  public function testPostUpdateAndVersion(): void {
    $this->damType('acquia_dam_image_asset');
    require_once dirname(__DIR__, 3) . '/meck_component_base.post_update.php';
    $this->assertStringContainsString('field map', meck_component_base_post_update_dam_image_asset_description());
    $this->assertSame('field+map', DamDescriptionField::status());
    $info = $this->container->get('extension.list.module')->getExtensionInfo('meck_component_base');
    // At least the version that added this (exact pins broke on every bump).
    $this->assertTrue(version_compare($info['version'], '1.5.9', '>='), 'Version ' . $info['version'] . ' is at least 1.5.9.');
  }

}
