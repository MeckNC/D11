<?php

declare(strict_types=1);

// phpcs:disable Drupal.Arrays.Array.LongLineDeclaration
namespace Drupal\Tests\meck_component_base\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\file\Entity\File;
use Drupal\KernelTests\KernelTestBase;
use Drupal\media\Entity\Media;
use Drupal\media\Entity\MediaType;
use Drupal\meck_component_base\AltText;
use Drupal\meck_component_base\Element\MediaPicker;
use PHPUnit\Framework\Attributes\Group;

/**
 * The DAM image picker as the default (1.5.7, Mike's lock Nov. 19, 2026).
 *
 * Lock 1 A: the shared picker opens on the Acquia DAM image tab
 * ('#dam_default' => TRUE or MediaPicker::damImage()). Lock 3 B: on a site
 * with Acquia DAM the dialog offers DAM images only (no upload tab); a site
 * without it keeps every type. Lock 4 A: the DAM tab is the core Media
 * Library list, so DAM images already on the site are listed. Saved values
 * never change: a saved local image is still shown and kept.
 *
 * @group meck_component_base
 */
#[Group('meck_component_base')]
class DamPickerDefaultKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system', 'user', 'file', 'image', 'field', 'media', 'media_library', 'views', 'meck_component_base',
  ];

  /**
   * A local (non-DAM) image media item.
   */
  protected Media $local;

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
    foreach (['acquia_dam_image', 'image', 'photo'] as $id) {
      $type = MediaType::create(['id' => $id, 'label' => $id, 'source' => 'image']);
      $type->save();
      $field = $type->getSource()->createSourceField($type);
      $field->getFieldStorageDefinition()->save();
      $field->save();
      $type->set('source_configuration', ['source_field' => $field->getName()])->save();
    }
    FieldStorageConfig::create(['field_name' => AltText::DESCRIPTION_FIELD, 'entity_type' => 'media', 'type' => 'string'])->save();
    FieldConfig::create(['field_name' => AltText::DESCRIPTION_FIELD, 'entity_type' => 'media', 'bundle' => 'acquia_dam_image', 'label' => 'Description'])->save();
    // A second DAM-like type marked by the DAM Alt Text field only.
    FieldStorageConfig::create(['field_name' => 'acquia_dam_alt_text', 'entity_type' => 'media', 'type' => 'string'])->save();
    FieldConfig::create(['field_name' => 'acquia_dam_alt_text', 'entity_type' => 'media', 'bundle' => 'photo', 'label' => 'Alt text'])->save();
    file_put_contents('public://local.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));
    $file = File::create(['uri' => 'public://local.png']);
    $file->save();
    $source = MediaType::load('image')->getSource()->getConfiguration()['source_field'];
    $this->local = Media::create(['bundle' => 'image', 'name' => 'courthouse.jpg', $source => ['target_id' => $file->id(), 'alt' => 'Courthouse']]);
    $this->local->save();
  }

  /**
   * Runs the picker's #process on an element.
   */
  protected function process(array $element): array {
    $element += \Drupal::service('element_info')->getInfo('meck_media_picker');
    $element += ['#parents' => ['image'], '#array_parents' => ['image']];
    $form_state = new FormState();
    $element['#value'] = MediaPicker::valueCallback($element, FALSE, $form_state);
    $complete = [];
    return MediaPicker::processPicker($element, $form_state, $complete);
  }

  /**
   * DAM types are found by source or by the DAM fields, in their order.
   */
  public function testDamBundles(): void {
    $this->assertSame(['acquia_dam_image', 'photo'], MediaPicker::damBundles(['image', 'acquia_dam_image', 'photo']));
    $this->assertSame(['photo', 'acquia_dam_image'], MediaPicker::damBundles(['photo', 'image', 'acquia_dam_image', 'missing']));
    $this->assertTrue(MediaPicker::isDamType(MediaType::load('acquia_dam_image')));
    $this->assertFalse(MediaPicker::isDamType(MediaType::load('image')));
  }

  /**
   * The dialog types: DAM only on a DAM site, unchanged otherwise.
   */
  public function testDialogBundles(): void {
    $this->assertSame(['acquia_dam_image'], MediaPicker::dialogBundles(['image', 'acquia_dam_image'], TRUE));
    $this->assertSame(['image', 'acquia_dam_image'], MediaPicker::dialogBundles(['image', 'acquia_dam_image'], FALSE));
    $this->assertSame(['image'], MediaPicker::dialogBundles(['image'], TRUE), 'No DAM type: the upload tab stays.');
  }

  /**
   * The dialog state opens on the DAM tab; the default stays as before.
   */
  public function testDialogState(): void {
    $on = $this->process(['#allowed_bundles' => ['image', 'acquia_dam_image'], '#dam_default' => TRUE]);
    $state = $on['actions']['open']['#mmp_state'];
    $this->assertSame(['acquia_dam_image'], $state->getAllowedTypeIds());
    $this->assertSame('acquia_dam_image', $state->getSelectedTypeId());
    $off = $this->process(['#allowed_bundles' => ['image', 'acquia_dam_image']]);
    $this->assertSame(['image', 'acquia_dam_image'], $off['actions']['open']['#mmp_state']->getAllowedTypeIds(), 'Without #dam_default nothing changes.');
    // A document picker never switches.
    $doc = $this->process(['#allowed_bundles' => ['image', 'acquia_dam_image'], '#dam_default' => TRUE, '#media_kind' => 'document']);
    $this->assertSame(['image', 'acquia_dam_image'], $doc['actions']['open']['#mmp_state']->getAllowedTypeIds());
  }

  /**
   * A saved local image is still shown and kept on a DAM site.
   */
  public function testSavedLocalImageKept(): void {
    $element = $this->process(['#allowed_bundles' => ['image', 'acquia_dam_image'], '#dam_default' => TRUE, '#default_value' => $this->local->id()]);
    $this->assertSame('media:' . $this->local->id(), $element['target_id']['#value']);
    $this->assertStringContainsString('Selected image: <em class="placeholder">courthouse.jpg</em>', (string) $element['status']['#value']);
    $this->assertSame((string) MediaPicker::words($element)['replace'], (string) $element['actions']['open']['#value']);
  }

  /**
   * The one-line helpers and the help text.
   */
  public function testHelpers(): void {
    $this->assertTrue(MediaPicker::damImage(['#type' => 'meck_media_picker'])['#dam_default']);
    $this->assertFalse(\Drupal::service('element_info')->getInfo('meck_media_picker')['#dam_default']);
    $spec = MediaPicker::specElement(['title' => 'Image'], ['image', 'acquia_dam_image'], NULL, 'image', TRUE);
    $this->assertTrue($spec['#dam_default']);
    $this->assertStringContainsString('pick an Acquia DAM (Widen) image', (string) $spec['#description']);
    $plain = MediaPicker::specElement(['title' => 'Image'], ['image', 'acquia_dam_image'], NULL);
    $this->assertFalse($plain['#dam_default']);
    $this->assertStringContainsString('or the site\'s Image media', (string) $plain['#description']);
    $this->assertFalse(MediaPicker::specElement(['title' => 'File'], ['image'], NULL, 'document', TRUE)['#dam_default']);
  }

  /**
   * The picker library returns focus to its button when the dialog closes.
   */
  public function testFocusReturnLibrary(): void {
    $library = \Drupal::service('library.discovery')->getLibraryByName('meck_component_base', 'media_picker');
    $this->assertSame('1.5.7', $library['version']);
    $this->assertContains('core/once', $library['dependencies']);
    $files = array_column($library['js'], 'data');
    $this->assertNotEmpty(array_filter($files, static fn($f) => str_ends_with($f, 'js/media-picker.js')));
    $js = file_get_contents(dirname(__DIR__, 3) . '/js/media-picker.js');
    $this->assertStringContainsString('dialog:afterclose', $js);
  }

}
