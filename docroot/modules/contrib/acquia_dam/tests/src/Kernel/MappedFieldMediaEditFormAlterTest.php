<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\acquia_dam\Entity\ManagedFileField;
use Drupal\acquia_dam\Entity\ManagedImageField;
use Drupal\acquia_dam\Form\MappedFieldMediaEditFormAlter;
use Drupal\Core\Form\FormState;
use Drupal\media\Entity\Media;
use Drupal\media\MediaForm;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the MappedFieldMediaEditFormAlter form alter.
 *
 * Verifies that metadata-mapped fields and managed fields are disabled
 * in the media edit form for DAM media types.
 *
 * @group acquia_dam_kernel
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
class MappedFieldMediaEditFormAlterTest extends AcquiaDamKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'datetime',
    'taxonomy',
    'node',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system', 'media', 'media_library']);
  }

  /**
   * Tests that the form remains unchanged when nothing should be locked.
   *
   * @param bool $is_dam_media
   *   Whether the media is an Acquia DAM asset.
   * @param string|null $mapped_target
   *   The mapped target field name, or NULL if none.
   * @param bool $include_field_sut
   *   Whether to include the 'field_sut' field in the form.
   * @param bool $include_name
   *   Whether to include the 'name' field in the form.
   */
  #[DataProvider('unchangedFormProvider')]
  public function testFormRemainsUnchangedWhenNothingShouldBeLocked(bool $is_dam_media, ?string $mapped_target, bool $include_field_sut, bool $include_name): void {
    $media_type = $this->createImageMediaType();

    if ($mapped_target !== NULL) {
      $this->enableDescriptionMapping($media_type, $mapped_target);
    }

    $form_state = $this->createMediaFormState($media_type->id(), $is_dam_media);
    $form = $this->createTestForm($include_field_sut, $include_name);
    $alter = new MappedFieldMediaEditFormAlter();
    $alter->formAlter($form, $form_state);

    $this->assertFormNotLocked($form, $include_field_sut, $include_name);
  }

  /**
   * Data provider for testFormRemainsUnchangedWhenNothingShouldBeLocked().
   *
   * @return array
   *   An array of test cases, each containing:
   *   - is_dam_media: Whether the media is an Acquia DAM asset.
   *   - mapped_target: The mapped target field name, or NULL if none.
   *   - include_field_sut: Whether to include the 'field_sut' field in the form.
   *   - include_name: Whether to include the 'name' field in the form.
   */
  public static function unchangedFormProvider(): array {
    return [
      'non_dam_media' => [FALSE, NULL, TRUE, TRUE],
      'dam_media_without_mapped_fields' => [TRUE, NULL, TRUE, TRUE],
      'synthetic_target_is_skipped' => [TRUE, ManagedFileField::DESCRIPTION_MAP_KEY, TRUE, FALSE],
      'missing_mapped_field_in_form' => [TRUE, 'field_sut', FALSE, TRUE],
    ];
  }

  /**
   * Tests that mapped fields are disabled and notice is added.
   */
  public function testMappedFieldsAreDisabled(): void {
    $media_type = $this->createImageMediaType();
    $this->enableDescriptionMapping($media_type, 'field_sut');

    $form_state = $this->createMediaFormState($media_type->id());
    $form = $this->createTestForm(TRUE, FALSE);
    $alter = new MappedFieldMediaEditFormAlter();
    $alter->formAlter($form, $form_state);

    self::assertTrue($form['field_sut']['#disabled'], 'Mapped field should be disabled.');
    $this->assertManagedFieldsNotice($form);
  }

  /**
   * Tests that download_assets mode locks managed image and file fields.
   */
  public function testDownloadAssetsModeLocksManagedFields(): void {
    $media_type = $this->createImageMediaType(['download_assets' => TRUE]);
    $this->container->get('acquia_dam.bundle_field_map')->registerBundleFields();
    $this->enableDescriptionMapping($media_type, 'field_sut');

    $form_state = $this->createMediaFormState($media_type->id());
    $form = $this->createTestForm(TRUE, FALSE, TRUE);
    $alter = new MappedFieldMediaEditFormAlter();
    $alter->formAlter($form, $form_state);

    self::assertTrue($form['field_sut']['#disabled']);
    self::assertTrue($form[ManagedImageField::MANAGED_IMAGE_FIELD_NAME]['widget']['#disabled']);
    $this->assertManagedFieldsNotice($form);
  }

  /**
   * Tests that the managed fields notice content changes by locked field type.
   *
   * @param bool $download_assets
   *   Whether the media type has download_assets enabled.
   * @param array $expected_strings
   *   An array of strings expected to be in the notice message.
   * @param array $unexpected_strings
   *   An array of strings not expected to be in the notice message.
   */
  #[DataProvider('managedFieldsNoticeProvider')]
  public function testManagedFieldsNoticeMessage(bool $download_assets, array $expected_strings, array $unexpected_strings): void {
    $media_type = $this->createImageMediaType(['download_assets' => $download_assets]);

    if ($download_assets) {
      $this->container->get('acquia_dam.bundle_field_map')->registerBundleFields();
    }

    $this->enableDescriptionMapping($media_type, 'field_sut');

    $form_state = $this->createMediaFormState($media_type->id());
    $form = $this->createTestForm(TRUE, FALSE, $download_assets);
    $alter = new MappedFieldMediaEditFormAlter();
    $alter->formAlter($form, $form_state);

    $message = $this->assertManagedFieldsNotice($form);

    foreach ($expected_strings as $expected_string) {
      self::assertStringContainsString($expected_string, $message);
    }

    foreach ($unexpected_strings as $unexpected_string) {
      self::assertStringNotContainsString($unexpected_string, $message);
    }
  }

  /**
   * Data provider for testManagedFieldsNoticeMessage().
   *
   * @return array
   *   An array of test cases, each containing:
   *   - download_assets: Whether the media type has download_assets enabled.
   *   - expected_strings: An array of strings expected to be in the notice message.
   *   - unexpected_strings: An array of strings not expected to be in the notice message.
   */
  public static function managedFieldsNoticeProvider(): array {
    return [
      'metadata_only' => [
        FALSE,
        ['Some fields are managed by Acquia DAM'],
        ['downloaded asset file', 'download the latest version'],
      ],
      'metadata_and_asset_file' => [
        TRUE,
        ['downloaded asset file', 'download the latest version'],
        [],
      ],
    ];
  }

  private function enableDescriptionMapping($media_type, string $target): void {
    $this->mapDamAttributeToField($media_type, 'description', $target);
    $this->config('acquia_dam.settings')
      ->set('allowed_metadata', ['description' => 'description'])
      ->save();
  }

  /**
   * Creates a media form state for testing.
   *
   * @param string $bundle_id
   *   The media bundle ID.
   * @param bool $is_dam_media
   *   Whether the media is an Acquia DAM asset.
   *
   * @return \Drupal\Core\Form\FormState
   *   The form state.
   */
  private function createMediaFormState(string $bundle_id, bool $is_dam_media = TRUE): FormState {
    $values = [
      'bundle' => $bundle_id,
      'name' => $is_dam_media ? 'Test Asset' : 'Regular Image',
    ];

    if ($is_dam_media) {
      $values['acquia_dam_asset_id'] = [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
        'version_id' => '7b67948f-ee7e-405c-a0cd-344a24d8afb2',
      ];
    }

    $media = Media::create($values);
    $media->save();

    $form_object = $this->createMock(MediaForm::class);
    $form_object->method('getEntity')->willReturn($media);

    $form_state = new FormState();
    $form_state->setFormObject($form_object);

    return $form_state;
  }

  /**
   * Creates a test form with optional fields.
   *
   * @param bool $include_field_sut
   *   Whether to include the 'field_sut' field.
   * @param bool $include_name
   *   Whether to include the 'name' field.
   * @param bool $include_managed_image
   *   Whether to include the managed image field.
   *
   * @return array
   *   The form array.
   */
  private function createTestForm(bool $include_field_sut = TRUE, bool $include_name = FALSE, bool $include_managed_image = FALSE): array {
    $form = [];

    if ($include_field_sut) {
      $form['field_sut'] = [
        '#type' => 'textfield',
      ];
    }

    if ($include_name) {
      $form['name'] = [
        'widget' => [
          0 => [
            'value' => [
              '#type' => 'textfield',
            ],
          ],
        ],
      ];
    }

    if ($include_managed_image) {
      $form[ManagedImageField::MANAGED_IMAGE_FIELD_NAME] = [
        'widget' => [
          '#type' => 'image_widget',
        ],
      ];
    }

    return $form;
  }

  /**
   * Asserts that the given form is not locked.
   *
   * @param array $form
   * @param bool $has_field_sut
   * @param bool $has_name
   *
   * @return void
   */
  private function assertFormNotLocked(array $form, bool $has_field_sut, bool $has_name): void {
    if ($has_field_sut) {
      self::assertArrayNotHasKey('#disabled', $form['field_sut']);
    }

    if ($has_name) {
      self::assertArrayNotHasKey('#disabled', $form['name']['widget'][0]['value']);
    }

    self::assertArrayNotHasKey('acquia_dam_managed_fields_notice', $form);
  }

  /**
   * Asserts that the managed fields notice is present and returns its message.
   *
   * @param array $form
   *   The form array.
   *
   * @return string
   *   The notice message.
   */
  private function assertManagedFieldsNotice(array $form): string {
    self::assertArrayHasKey('acquia_dam_managed_fields_notice', $form);
    self::assertSame(-100, $form['acquia_dam_managed_fields_notice']['#weight']);

    $message = (string) $form['acquia_dam_managed_fields_notice']['message']['#markup'];
    self::assertStringContainsString('managed by Acquia DAM', $message);

    return $message;
  }

}
