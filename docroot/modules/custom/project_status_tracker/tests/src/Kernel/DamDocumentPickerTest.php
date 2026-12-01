<?php

declare(strict_types=1);

// phpcs:disable Drupal.Arrays.Array.LongLineDeclaration
namespace Drupal\Tests\project_status_tracker\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\file\Entity\File;
use Drupal\KernelTests\KernelTestBase;
use Drupal\media\Entity\Media;
use Drupal\media\Entity\MediaType;
use Drupal\meck_component_base\AltText;
use Drupal\meck_component_base\Element\MediaPicker;
use Drupal\project_status_tracker\Element\ProjectTrackerBuilder;
use Drupal\project_status_tracker\Element\ProjectTrackerDocumentPicker;
use PHPUnit\Framework\Attributes\Group;

/**
 * The document picker is the DAM document picker (tracker 1.3.5).
 *
 * Mike's ask, Nov. 19, 2026 (8:20 PM and 8:34 PM ET), with the DAM image
 * picker's feature lock: the dialog opens on the Acquia DAM document tab; a
 * site with Acquia DAM document types offers those only (no upload tab); a
 * site without them keeps every document type; a saved document of any
 * document type is still shown and kept; focus returns to the button when
 * the dialog closes. No DAM sign-in: the DAM types are core File stand-ins
 * with the DAM description field (the same rule as the image picker).
 *
 * @group project_status_tracker
 */
#[Group('project_status_tracker')]
class DamDocumentPickerTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'file', 'image', 'field', 'media', 'media_library', 'views', 'meck_component_base', 'project_status_tracker'];

  /**
   * A local (non-DAM) document media item.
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
    foreach (['acquia_dam_documents_asset', 'acquia_dam_pdf_asset', 'document'] as $id) {
      $type = MediaType::create(['id' => $id, 'label' => $id, 'source' => 'file']);
      $type->save();
      $field = $type->getSource()->createSourceField($type);
      $field->getFieldStorageDefinition()->save();
      $field->save();
      $type->set('source_configuration', ['source_field' => $field->getName()])->save();
    }
    FieldStorageConfig::create(['field_name' => AltText::DESCRIPTION_FIELD, 'entity_type' => 'media', 'type' => 'string'])->save();
    foreach (['acquia_dam_documents_asset', 'acquia_dam_pdf_asset'] as $bundle) {
      FieldConfig::create(['field_name' => AltText::DESCRIPTION_FIELD, 'entity_type' => 'media', 'bundle' => $bundle, 'label' => 'Description'])->save();
    }
    file_put_contents('public://budget.pdf', "%PDF-1.4\n%%EOF\n");
    $file = File::create(['uri' => 'public://budget.pdf', 'status' => 1]);
    $file->save();
    $source = MediaType::load('document')->getSource()->getConfiguration()['source_field'];
    $this->local = Media::create(['bundle' => 'document', 'name' => 'Local budget.pdf', $source => ['target_id' => $file->id()]]);
    $this->local->save();
  }

  /**
   * The component's document picker element (from its builder).
   */
  protected function element(string $uuid = ''): array {
    $method = new \ReflectionMethod(ProjectTrackerBuilder::class, 'documentElement');
    $element = $method->invoke(NULL, ['type' => 'document', 'title' => 'Document'], $uuid);
    $this->assertSame('project_status_tracker_document_picker', $element['#type']);
    return $element;
  }

  /**
   * Runs the picker's #process on an element.
   */
  protected function process(array $element): array {
    $element += \Drupal::service('element_info')->getInfo('project_status_tracker_document_picker');
    $element += ['#parents' => ['items', 0, 'document'], '#array_parents' => ['items', 0, 'document']];
    $form_state = new FormState();
    $element['#value'] = ProjectTrackerDocumentPicker::valueCallback($element, FALSE, $form_state);
    $complete = [];
    return ProjectTrackerDocumentPicker::processPicker($element, $form_state, $complete);
  }

  /**
   * On a site with Acquia DAM: the DAM document tab(s) only, DAM first.
   */
  public function testDocumentPickerIsTheDamPicker(): void {
    $element = $this->element();
    $this->assertTrue($element['#dam_default'] ?? FALSE, 'The picker is the DAM document picker.');
    $this->assertEqualsCanonicalizing(['acquia_dam_documents_asset', 'acquia_dam_pdf_asset', 'document'], $element['#allowed_bundles'], 'A saved local document is still accepted.');
    $this->assertStringContainsString('Acquia DAM (Widen) document', (string) $element['#description']);
    $built = $this->process($element);
    $state = $built['actions']['open']['#pst_state'];
    $this->assertSame(['acquia_dam_documents_asset', 'acquia_dam_pdf_asset'], $state->getAllowedTypeIds(), 'The dialog offers the DAM document tabs only (no upload tab).');
    $this->assertSame('acquia_dam_documents_asset', $state->getSelectedTypeId(), 'The dialog opens on the Acquia DAM document tab.');
  }

  /**
   * Same buttons; the button joins the shared focus return.
   */
  public function testButtonsAndFocusReturn(): void {
    $built = $this->process($this->element());
    $open = $built['actions']['open'];
    $this->assertSame('Choose document', (string) $open['#value']);
    $this->assertSame(['pst-picker__open', 'usa-button', 'usa-button--secondary'], $open['#attributes']['class'], 'Same classes (same look).');
    $this->assertSame($open['#attributes']['data-pst-picker-open'], $open['#attributes']['data-mmp-dialog-return']);
    $this->assertContains('meck_component_base/media_picker', $built['#attached']['library']);
    $this->assertContains('project_status_tracker/picker', $built['#attached']['library']);
  }

  /**
   * A saved local document on a DAM site is still shown and kept.
   */
  public function testSavedLocalDocumentKept(): void {
    $built = $this->process($this->element((string) $this->local->uuid()));
    $this->assertSame('media:' . $this->local->id(), $built['target_id']['#value']);
    $this->assertSame('Replace document', (string) $built['actions']['open']['#value']);
    $this->assertStringContainsString('Local budget.pdf', (string) $built['#pst_status']);
    $this->assertArrayHasKey('remove', $built['actions']);
  }

  /**
   * A site without Acquia DAM document types keeps every type (upload tab).
   */
  public function testSiteWithoutDamKeepsUploadTab(): void {
    foreach (['acquia_dam_documents_asset', 'acquia_dam_pdf_asset'] as $bundle) {
      FieldConfig::loadByName('media', $bundle, AltText::DESCRIPTION_FIELD)->delete();
    }
    $element = $this->element();
    $this->assertSame([], MediaPicker::damBundles($element['#allowed_bundles']));
    $state = $this->process($element)['actions']['open']['#pst_state'];
    $this->assertEqualsCanonicalizing(['acquia_dam_documents_asset', 'acquia_dam_pdf_asset', 'document'], $state->getAllowedTypeIds());
    $this->assertStringContainsString('or the site\'s Document media', (string) $element['#description']);
  }

  /**
   * Without #dam_default the element is unchanged (every type offered).
   */
  public function testWithoutDamDefaultUnchanged(): void {
    $this->assertFalse(\Drupal::service('element_info')->getInfo('project_status_tracker_document_picker')['#dam_default']);
    $element = $this->element();
    unset($element['#dam_default']);
    $state = $this->process($element)['actions']['open']['#pst_state'];
    $this->assertSame($element['#allowed_bundles'], $state->getAllowedTypeIds());
  }

  /**
   * Version 1.3.5 needs meck_component_base 1.5.7 (the shared DAM helpers).
   */
  public function testVersion(): void {
    $info = \Drupal::service('info_parser')->parse(dirname(__DIR__, 3) . '/project_status_tracker.info.yml');
    // At least the version that added this (exact pins broke on every bump).
    $this->assertTrue(version_compare($info['version'], '1.3.6', '>='), 'Version ' . $info['version'] . ' is at least 1.3.6.');
    $base = array_values(preg_grep('/^meck_component_base:meck_component_base \\(>=[0-9.]+\\)$/', $info['dependencies']));
    $this->assertCount(1, $base, 'Depends on meck_component_base with a minimum version.');
    $this->assertTrue(version_compare(preg_replace('/^.*>=([0-9.]+)\\)$/', '$1', $base[0]), '1.5.7', '>='), 'meck_component_base minimum is at least 1.5.7.');
  }

}
