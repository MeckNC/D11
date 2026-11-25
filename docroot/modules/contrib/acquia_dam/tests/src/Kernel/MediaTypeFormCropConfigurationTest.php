<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\acquia_dam\Entity\ManagedImageField;
use Drupal\acquia_dam\Form\MediaTypeFormAlter;
use Drupal\Core\Form\FormState;
use Drupal\media\MediaSourceInterface;
use Drupal\media\MediaTypeForm;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests gating of the crop configuration fieldset on the media type form.
 *
 * @group acquia_dam_focal_point
 */
#Group('acquia_dam_focal_point')
#[RunTestsInSeparateProcesses]
class MediaTypeFormCropConfigurationTest extends AcquiaDamKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'views',
    'file',
    'image',
    'media',
    'media_library',
    'views_remote_data',
    'token',
    'acquia_dam',
    'acquia_dam_test',
    'datetime',
    'crop',
    'focal_point',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system', 'media', 'media_library', 'acquia_dam']);
  }

  /**
   * Tests formAlter registers the crop configuration after-build callback.
   */
  public function testFormAlterAttachesCropAfterBuild(): void {
    $media_type = $this->createImageMediaType();
    [$form, $form_state] = $this->buildFormScenario($media_type);

    $this->createFormAlter()->formAlter($form, $form_state);

    $found = FALSE;
    foreach ($form['#after_build'] ?? [] as $callback) {
      if (is_array($callback) && $callback[1] === 'alterCropConfiguration') {
        $found = TRUE;
        break;
      }
    }
    self::assertTrue($found, 'alterCropConfiguration should be registered as an #after_build callback.');
  }

  /**
   * Tests image asset types receive the download_assets visibility rule.
   */
  public function testAlterCropConfigurationAddsStatesForImageType(): void {
    $media_type = $this->createImageMediaType();
    [$form, $form_state] = $this->buildFormScenario($media_type);
    $form['crop'] = ['#type' => 'fieldset'];

    $result = $this->createFormAlter()->alterCropConfiguration($form, $form_state);

    self::assertArrayNotHasKey('#access', $result['crop']);
    self::assertSame(
      TRUE,
      $result['crop']['#states']['visible'][':input[name="source_configuration[download_assets]"]']['checked']
    );
  }

  /**
   * Tests the managed image field is offered as a crop image field option.
   */
  public function testAlterCropConfigurationInjectsManagedImageFieldOption(): void {
    $media_type = $this->createImageMediaType();
    [$form, $form_state] = $this->buildFormScenario($media_type);
    $form['crop'] = [
      '#type' => 'fieldset',
      'image_field' => ['#type' => 'select', '#options' => []],
    ];

    $result = $this->createFormAlter()->alterCropConfiguration($form, $form_state);

    self::assertSame(
      'On-site stored asset image',
      $result['crop']['image_field']['#options'][ManagedImageField::MANAGED_IMAGE_FIELD_NAME]
    );
  }

  /**
   * Tests crop's "no eligible fields" message is replaced with a select.
   *
   * When no configurable image fields exist, crop renders #type => value plus
   * an informational message. The managed image field must still be selectable.
   */
  public function testAlterCropConfigurationRebuildsValueElementAsSelect(): void {
    $media_type = $this->createImageMediaType();
    [$form, $form_state] = $this->buildFormScenario($media_type);
    $form['crop'] = [
      '#type' => 'fieldset',
      'message' => ['#markup' => 'No eligible fields.'],
      'image_field' => [
        '#type' => 'value',
        '#value' => MediaSourceInterface::METADATA_FIELD_EMPTY,
      ],
    ];

    $result = $this->createFormAlter()->alterCropConfiguration($form, $form_state);

    self::assertArrayNotHasKey('message', $result['crop']);
    self::assertSame('select', $result['crop']['image_field']['#type']);
    self::assertSame(
      'On-site stored asset image',
      $result['crop']['image_field']['#options'][ManagedImageField::MANAGED_IMAGE_FIELD_NAME]
    );
  }

  /**
   * Tests non-image asset types have the crop fieldset removed.
   */
  public function testAlterCropConfigurationHidesForNonImageType(): void {
    $media_type = $this->createVideoMediaType();
    [$form, $form_state] = $this->buildFormScenario($media_type);
    $form['crop'] = ['#type' => 'fieldset'];

    $result = $this->createFormAlter()->alterCropConfiguration($form, $form_state);

    self::assertFalse($result['crop']['#access']);
    self::assertArrayNotHasKey('#states', $result['crop']);
  }

  /**
   * Tests the callback is a no-op when crop did not add its fieldset.
   */
  public function testAlterCropConfigurationIgnoresMissingFieldset(): void {
    $media_type = $this->createImageMediaType();
    [$form, $form_state] = $this->buildFormScenario($media_type);

    $result = $this->createFormAlter()->alterCropConfiguration($form, $form_state);

    self::assertArrayNotHasKey('crop', $result);
  }

  /**
   * Builds a minimal form and form state for the given media type.
   *
   * @param \Drupal\media\MediaTypeInterface $media_type
   *   The media type.
   *
   * @return array
   *   The form array and form state.
   */
  private function buildFormScenario($media_type): array {
    $form_object = $this->createMock(MediaTypeForm::class);
    $form_object->method('getEntity')->willReturn($media_type);
    $form_object->method('getOperation')->willReturn('edit');

    $form = [
      '#validate' => [],
      '#after_build' => [],
      'source_dependent' => [
        'source_configuration' => [
          '#prefix' => '',
          '#suffix' => '',
          'download_assets' => ['#type' => 'checkbox'],
          'uri_scheme' => ['#type' => 'radios'],
        ],
        'field_map' => ['#title' => ''],
      ],
    ];
    $form_state = new FormState();
    $form_state->setFormObject($form_object);

    return [$form, $form_state];
  }

  /**
   * Creates a MediaTypeFormAlter instance from the container.
   */
  private function createFormAlter(): MediaTypeFormAlter {
    return MediaTypeFormAlter::create($this->container);
  }

}
