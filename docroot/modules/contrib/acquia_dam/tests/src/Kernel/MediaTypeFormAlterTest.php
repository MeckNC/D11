<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\acquia_dam\Form\MediaTypeFormAlter;
use Drupal\Core\Form\FormState;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Drupal\media\Entity\Media;
use Drupal\media\MediaTypeForm;

/**
 * Tests the MediaTypeFormAlter form alter and validation logic.
 *
 * @group acquia_dam_kernel
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
class MediaTypeFormAlterTest extends AcquiaDamKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system', 'media', 'media_library', 'acquia_dam']);
  }

  /**
   * Tests validateDownloadAssets produces an error when requirements are met.
   */
  public function testValidateDownloadAssetsErrorWithoutUriScheme(): void {
    $form_alter = $this->createFormAlter();
    $form = [];
    $form_state = new FormState();
    $form_state->setValue('source_configuration', [
      'download_assets' => TRUE,
      'uri_scheme' => '',
    ]);

    $form_alter->validateDownloadAssets($form, $form_state);
    $errors = $form_state->getErrors();

    $this->assertArrayHasKey('source_configuration][uri_scheme', $errors);
    $this->assertStringContainsString('upload destination', (string) $errors['source_configuration][uri_scheme']);
  }

  /**
   * Tests validateDownloadAssets clears when uri_scheme is set.
   */
  public function testValidateDownloadAssetsNoErrorWithUriScheme(): void {
    $form_alter = $this->createFormAlter();
    $form = [];
    $form_state = new FormState();
    $form_state->setValue('source_configuration', [
      'download_assets' => TRUE,
      'uri_scheme' => 'public',
    ]);

    $form_alter->validateDownloadAssets($form, $form_state);
    $this->assertEmpty($form_state->getErrors());
  }

  /**
   * Tests validateDownloadAssets clears when download_assets is disabled.
   */
  public function testValidateDownloadAssetsNoErrorWhenDisabled(): void {
    $form_alter = $this->createFormAlter();
    $form = [];
    $form_state = new FormState();
    $form_state->setValue('source_configuration', [
      'download_assets' => FALSE,
      'uri_scheme' => '',
    ]);

    $form_alter->validateDownloadAssets($form, $form_state);

    $this->assertEmpty($form_state->getErrors());
  }

  /**
   * Tests formAlter adds validation handler and AJAX wrapper.
   *
   * These additions are independent of media item state and should always
   * be present for any DAM media type edit form.
   */
  public function testFormAlterAddsValidationAndAjax(): void {
    $media_type = $this->createImageMediaType();
    $form_object = $this->createMock(MediaTypeForm::class);
    $form_object->method('getEntity')->willReturn($media_type);
    $form_object->method('getOperation')->willReturn('edit');

    $form = $this->buildMinimalForm($media_type);
    $form_state = new FormState();
    $form_state->setFormObject($form_object);

    $form_alter = $this->createFormAlter();
    $form_alter->formAlter($form, $form_state);

    $this->assertNotEmpty($form['#validate']);
    $handler_found = FALSE;
    foreach ($form['#validate'] as $callback) {
      if (is_array($callback) && $callback[1] === 'validateDownloadAssets') {
        $handler_found = TRUE;
        break;
      }
    }
    $this->assertTrue($handler_found, 'validateDownloadAssets handler should be registered');

    $this->assertStringContainsString('source-configuration-ajax-wrapper', $form['source_dependent']['source_configuration']['#prefix'] ?? '');
    $this->assertStringContainsString('</div>', $form['source_dependent']['source_configuration']['#suffix'] ?? '');
    $this->assertArrayHasKey('#ajax', $form['source_dependent']['source_configuration']['uri_scheme']);
    $this->assertSame('ajaxRefreshSourceConfig', $form['source_dependent']['source_configuration']['uri_scheme']['#ajax']['callback'][1]);
    $this->assertArrayHasKey('#ajax', $form['source_dependent']['source_configuration']['preserve_filename_case']);
    $this->assertSame('ajaxRefreshSourceConfig', $form['source_dependent']['source_configuration']['preserve_filename_case']['#ajax']['callback'][1]);
  }

  /**
   * Tests the button is hidden when uri_scheme is changed on the form.
   */
  public function testFormAlterHidesButtonWhenUriSchemeChanged(): void {
    $media_type = $this->createImageMediaType([
      'download_assets' => TRUE,
      'uri_scheme' => 'public',
    ]);

    Media::create([
      'bundle' => $media_type->id(),
      'name' => $this->randomString(),
      'acquia_dam_asset_id' => [
        'asset_id' => 'f2a9c03d-3664-477c-8013-e84504ed5adc',
      ],
    ])->save();

    $form_object = $this->createMock(MediaTypeForm::class);
    $form_object->method('getEntity')->willReturn($media_type);
    $form_object->method('getOperation')->willReturn('edit');

    $form = $this->buildMinimalForm($media_type);
    $form_state = new FormState();
    $form_state->setFormObject($form_object);
    // Simulate a changed uri_scheme value on the form.
    $form_state->setValue(['source_configuration', 'uri_scheme'], 'private');

    $form_alter = $this->createFormAlter();
    $form_alter->formAlter($form, $form_state);

    $this->assertArrayNotHasKey('download_assets_button', $form['source_dependent']['source_configuration']);
  }

  /**
   * Tests the button is hidden when uri_scheme is not configured.
   */
  public function testFormAlterHidesButtonWhenNoUriScheme(): void {
    $media_type = $this->createImageMediaType([
      'download_assets' => FALSE,
      'uri_scheme' => '',
    ]);

    Media::create([
      'bundle' => $media_type->id(),
      'name' => $this->randomString(),
      'acquia_dam_asset_id' => [
        'asset_id' => 'f2a9c03d-3664-477c-8013-e84504ed5adc',
      ],
    ])->save();

    $form_object = $this->createMock(MediaTypeForm::class);
    $form_object->method('getEntity')->willReturn($media_type);
    $form_object->method('getOperation')->willReturn('edit');

    $form = $this->buildMinimalForm($media_type);
    $form_state = new FormState();
    $form_state->setFormObject($form_object);

    $form_alter = $this->createFormAlter();
    $form_alter->formAlter($form, $form_state);

    $this->assertArrayNotHasKey('download_assets_button', $form['source_dependent']['source_configuration']);
  }

  /**
   * Tests the button is hidden on add operation.
   */
  public function testFormAlterHidesButtonOnAddOperation(): void {
    $media_type = $this->createImageMediaType([
      'download_assets' => TRUE,
      'uri_scheme' => 'public',
    ]);

    $form_object = $this->createMock(MediaTypeForm::class);
    $form_object->method('getEntity')->willReturn($media_type);
    $form_object->method('getOperation')->willReturn('add');

    $form = $this->buildMinimalForm($media_type);
    $form_state = new FormState();
    $form_state->setFormObject($form_object);

    $form_alter = $this->createFormAlter();
    $form_alter->formAlter($form, $form_state);

    $this->assertArrayNotHasKey('download_assets_button', $form['source_dependent']['source_configuration']);
  }

  /**
   * Tests the button is hidden when total <= local.
   */
  public function testFormAlterHidesButtonWhenTotalNotGreaterThanLocal(): void {
    $media_type = $this->createImageMediaType([
      'download_assets' => TRUE,
      'uri_scheme' => 'public',
    ]);

    // No media items => total = 0, local = 0; not greater.
    $form_object = $this->createMock(MediaTypeForm::class);
    $form_object->method('getEntity')->willReturn($media_type);
    $form_object->method('getOperation')->willReturn('edit');

    $form = $this->buildMinimalForm($media_type);
    $form_state = new FormState();
    $form_state->setFormObject($form_object);

    $form_alter = $this->createFormAlter();
    $form_alter->formAlter($form, $form_state);

    $this->assertArrayNotHasKey('download_assets_button', $form['source_dependent']['source_configuration']);
  }

  /**
   * Creates a minimal form structure that formAlter expects.
   */
  private function buildMinimalForm($media_type): array {
    $form = [
      '#validate' => [],
      '#submit' => [],
      'source_dependent' => [
        'source_configuration' => [
          '#prefix' => '',
          '#suffix' => '',
          'download_assets' => [
            '#type' => 'checkbox',
            '#disabled' => FALSE,
          ],
          'uri_scheme' => [
            '#type' => 'radios',
          ],
        ],
        'field_map' => [
          '#title' => '',
        ],
      ],
    ];
    return $form;
  }

  /**
   * Creates a MediaTypeFormAlter instance from the container.
   */
  private function createFormAlter(): MediaTypeFormAlter {
    return MediaTypeFormAlter::create($this->container);
  }

}
