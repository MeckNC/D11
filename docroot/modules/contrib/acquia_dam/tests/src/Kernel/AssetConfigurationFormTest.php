<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\media\Entity\Media;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Drupal\media\MediaTypeForm;

/**
 * Tests the Asset media source buildConfigurationForm logic.
 *
 * @group acquia_dam_kernel
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
class AssetConfigurationFormTest extends AcquiaDamKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system', 'media', 'media_library', 'acquia_dam']);
  }

  /**
   * Tests buildConfigurationForm when no media items exist.
   *
   * - download_assets NOT disabled
   * - uri_scheme NOT disabled, has #states (visible only when
   * download_assets checked)
   * - preserve_filename_case NOT disabled, no #states (always visible)
   */
  public function testNoMediaItems(): void {
    $media_type = $this->createImageMediaType(['download_assets' => FALSE]);
    $form_state = $this->createFormState($media_type);
    $form = $media_type->getSource()->buildConfigurationForm([], $form_state);

    $this->assertFalse($form['download_assets']['#disabled']);
    $this->assertFalse($form['uri_scheme']['#disabled']);
    $this->assertArrayNotHasKey('#states', $form['preserve_filename_case']);
  }

  /**
   * Test buildConfigurationForm with existing media, no local file, URI scheme.
   *
   * - download_assets DISABLED (media exist && !downloaded && !scheme)
   * - uri_scheme NOT disabled, no #states (no local data to protect)
   * - preserve_filename_case NOT disabled, no #states (always visible)
   */
  public function testMediaItemsNoLocalFilesNoUriScheme(): void {
    $media_type = $this->createImageMediaType(['download_assets' => FALSE]);
    $this->createMediaItem($media_type);

    $form_state = $this->createFormState($media_type);
    $form = $media_type->getSource()->buildConfigurationForm([], $form_state);

    $this->assertTrue($form['download_assets']['#disabled']);
    $this->assertFalse($form['uri_scheme']['#disabled']);
    $this->assertArrayNotHasKey('#states', $form['preserve_filename_case']);
  }

  /**
   * Tests buildConfigurationForm when local files exist.
   *
   * - download_assets NOT disabled (has_local_data is TRUE)
   * - uri_scheme DISABLED, has #states
   * - preserve_filename_case NOT disabled, has #states.
   */
  public function testLocalFilesExist(): void {
    $media_type = $this->createImageMediaType(['download_assets' => FALSE]);

    $file_repository = $this->container->get('file.repository');
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    $file = $file_repository->writeData($png, 'public://test.png');

    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => $this->randomString(),
      'acquia_dam_asset_id' => [
        'asset_id' => 'f2a9c03d-3664-477c-8013-e84504ed5adc',
      ],
      'acquia_dam_managed_image' => [
        'target_id' => $file->id(),
        'alt' => $this->randomString(),
      ],
    ]);
    $media->save();

    $form_state = $this->createFormState($media_type);
    $form = $media_type->getSource()->buildConfigurationForm([], $form_state);

    $this->assertFalse($form['download_assets']['#disabled']);
    $this->assertTrue($form['uri_scheme']['#disabled']);
    $this->assertArrayHasKey('#states', $form['preserve_filename_case']);
  }

  /**
   * Creates a FormState suitable for buildConfigurationForm.
   */
  private function createFormState($media_type, string $operation = 'edit'): FormState {
    $form_state = new FormState();
    $form_state->set('operation', $operation);
    $form_state->set('type', $media_type);

    $form_object = $this->createMock(MediaTypeForm::class);
    $form_object->method('getEntity')->willReturn($media_type);
    $form_object->method('getOperation')->willReturn($operation);
    $form_state->setFormObject($form_object);

    return $form_state;
  }

  /**
   * Creates a minimal media item for the given media type.
   */
  private function createMediaItem($media_type): void {
    Media::create([
      'bundle' => $media_type->id(),
      'name' => $this->randomString(),
      'acquia_dam_asset_id' => [
        'asset_id' => 'f2a9c03d-3664-477c-8013-e84504ed5adc',
      ],
    ])->save();
  }

}
