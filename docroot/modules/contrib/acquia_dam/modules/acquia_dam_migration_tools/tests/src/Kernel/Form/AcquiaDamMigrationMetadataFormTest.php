<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam_migration_tools\Kernel\Form;

use Drupal\acquia_dam_migration_tools\Form\AcquiaDamMigrationMetadataForm;
use Drupal\Core\Form\FormState;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\Tests\acquia_dam_migration_tools\Kernel\AcquiaDamMigrationToolsKernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the AcquiaDamMigrationMetadataForm wizard step.
 *
 * @group acquia_dam_migration_tools
 *
 * @coversDefaultClass \Drupal\acquia_dam_migration_tools\Form\AcquiaDamMigrationMetadataForm
 */
#[Group('acquia_dam_migration_tools')]
#[RunTestsInSeparateProcesses]
final class AcquiaDamMigrationMetadataFormTest extends AcquiaDamMigrationToolsKernelTestBase {

  /**
   * The metadata form under test.
   *
   * @var \Drupal\acquia_dam_migration_tools\Form\AcquiaDamMigrationMetadataForm
   */
  protected $metadataForm;

  /**
   * The created core media type ID.
   *
   * @var string
   */
  protected string $mediaTypeId;

  /**
   * The source field name for the media type.
   *
   * @var string
   */
  protected string $sourceFieldName;

  /**
   * The allowed_metadata map seeded into acquia_dam.settings.
   *
   * @var array
   */
  protected array $allowedMetadata = [];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $media_type = $this->createCoreMediaType('image');
    $this->mediaTypeId = $media_type->id();
    $this->sourceFieldName = $media_type->getSource()->getConfiguration()['source_field'];

    // Add a real content field so the mapping grid has a Drupal field other
    // than the synthetic alt text entry.
    $field_storage = FieldStorageConfig::create([
      'entity_type' => 'media',
      'field_name' => 'field_keywords',
      'type' => 'string',
    ]);
    $field_storage->save();
    $field_config = FieldConfig::create([
      'entity_type' => 'media',
      'bundle' => $this->mediaTypeId,
      'field_name' => 'field_keywords',
      'label' => 'Keywords',
    ]);
    $field_config->save();

    $this->allowedMetadata = [
      'keywords' => 'Keywords',
      'author' => 'Author',
      'asset_type' => 'Asset Type',
      'checkboxfield' => 'Checkbox field',
    ];

    $this->container->get('config.factory')
      ->getEditable('acquia_dam.settings')
      ->set('allowed_metadata', $this->allowedMetadata)
      ->save();

    // The form alphabetizes options by display name (asort).
    $this->allowedMetadata = [
      'asset_type' => 'Asset Type',
      'author' => 'Author',
      'checkboxfield' => 'Checkbox field',
      'keywords' => 'Keywords',
    ];

    $this->metadataForm = new AcquiaDamMigrationMetadataForm();
  }

  /**
   * Sets stored config marking the media type as included.
   *
   * @param string $media_type_id
   *   The media type machine name.
   * @param bool $include
   *   Whether the media type is included in the migration.
   */
  private function setIncludedConfig(string $media_type_id, bool $include = TRUE): void {
    $this->setMigrationConfig([
      'core_media_types' => [
        $media_type_id => [
          'media_type_label' => 'Test Media',
          'media_source_field' => $this->sourceFieldName,
          'include' => $include,
        ],
      ],
    ]);
  }

  /**
   * Builds the form under test.
   */
  private function buildForm(): array {
    $form = [];
    $form_state = new FormState();
    return $this->metadataForm->buildForm($form, $form_state);
  }

  /**
   * @covers ::buildForm
   */
  public function testBuildFormRendersMappingGridForIncludedType(): void {
    $this->setIncludedConfig($this->mediaTypeId);
    $form = $this->buildForm();

    self::assertArrayHasKey('metadata_mapping', $form['wrapper']);
    self::assertArrayHasKey($this->mediaTypeId, $form['wrapper']['metadata_mapping']);
    $table = $form['wrapper']['metadata_mapping'][$this->mediaTypeId];
    self::assertSame('table', $table['#type']);
    self::assertSame('Drupal field', (string) $table['#header']['drupal_field']);
    self::assertSame('Acquia DAM metadata field', (string) $table['#header']['dam_field']);

    // One static row per Drupal field, including the synthetic alt text entry
    // for image media types. System/base fields are not offered.
    self::assertArrayHasKey('field_keywords', $table);
    self::assertArrayHasKey('alt_text', $table);
    self::assertArrayNotHasKey($this->sourceFieldName, $table);
    self::assertArrayNotHasKey('name', $table);
    self::assertArrayNotHasKey('thumbnail', $table);
    self::assertArrayNotHasKey('path', $table);
    self::assertArrayNotHasKey('id', $table);

    $row = $table['field_keywords'];
    self::assertSame('Keywords', (string) $row['drupal_field']['#plain_text']);
    self::assertSame('select', $row['dam_field']['#type']);
    self::assertSame('No mapping', (string) $row['dam_field']['#empty_option']);
    self::assertSame($this->allowedMetadata, $row['dam_field']['#options']);
  }

  /**
   * @covers ::buildForm
   */
  public function testBuildFormOffersAllAllowedDamFields(): void {
    $this->setIncludedConfig($this->mediaTypeId);
    $form = $this->buildForm();

    $dam_options = $form['wrapper']['metadata_mapping'][$this->mediaTypeId]['field_keywords']['dam_field']['#options'];
    // No field-type restriction: every allowed_metadata entry is offered.
    self::assertArrayHasKey('keywords', $dam_options);
    self::assertArrayHasKey('author', $dam_options);
    self::assertArrayHasKey('asset_type', $dam_options);
    self::assertArrayHasKey('checkboxfield', $dam_options);
  }

  /**
   * @covers ::buildForm
   * @covers ::getStoredMappingByField
   */
  public function testBuildFormSeedsDefaultValuesFromStoredMapping(): void {
    $this->setIncludedConfig($this->mediaTypeId);
    $this->setMigrationConfig([
      'core_media_types' => [
        $this->mediaTypeId => [
          'media_type_label' => 'Test Media',
          'media_source_field' => $this->sourceFieldName,
          'include' => TRUE,
          'metadata_mapping' => [
            'field_keywords' => 'keywords',
          ],
        ],
      ],
    ]);

    $form = $this->buildForm();
    $table = $form['wrapper']['metadata_mapping'][$this->mediaTypeId];

    self::assertSame('keywords', $table['field_keywords']['dam_field']['#default_value']);
    // Unmapped fields default to the empty option.
    self::assertSame('', $table['alt_text']['dam_field']['#default_value']);
  }

  /**
   * The built form array must not embed non-serializable objects.
   *
   * @covers ::buildForm
   */
  public function testBuiltFormIsSerializable(): void {
    $this->setIncludedConfig($this->mediaTypeId);

    $serialized = serialize($this->buildForm());
    self::assertIsString($serialized);
    self::assertStringNotContainsString('Closure', $serialized);
  }

  /**
   * @covers ::buildForm
   */
  public function testBuildFormShowsNoteForNonIncludedType(): void {
    $this->setIncludedConfig($this->mediaTypeId, FALSE);
    $form = $this->buildForm();

    self::assertArrayNotHasKey($this->mediaTypeId, $form['wrapper']['metadata_mapping']);
    self::assertArrayHasKey($this->mediaTypeId, $form['wrapper']['not_included']);
  }

  /**
   * @covers ::buildForm
   * @covers ::getDamMetadataFieldOptions
   */
  public function testBuildFormShowsNoteWhenNoAllowedMetadata(): void {
    $this->setIncludedConfig($this->mediaTypeId);
    $this->container->get('config.factory')
      ->getEditable('acquia_dam.settings')
      ->set('allowed_metadata', [])
      ->save();

    $form = $this->buildForm();

    self::assertArrayHasKey('no_dam_fields', $form['wrapper']);
    $dam_options = $form['wrapper']['metadata_mapping'][$this->mediaTypeId]['field_keywords']['dam_field']['#options'];
    self::assertSame([], $dam_options);
  }

  /**
   * @covers ::buildForm
   */
  public function testBuildFormExposesAltTextOnlyForImageMediaType(): void {
    $image_type_id = $this->mediaTypeId;

    $video_type = $this->createCoreMediaType('video_file');
    $video_type_id = $video_type->id();
    $video_source_field = $video_type->getSource()->getConfiguration()['source_field'];

    $this->setMigrationConfig([
      'core_media_types' => [
        $image_type_id => [
          'media_type_label' => 'Test Image',
          'media_source_field' => $this->sourceFieldName,
          'include' => TRUE,
        ],
        $video_type_id => [
          'media_type_label' => 'Test Video',
          'media_source_field' => $video_source_field,
          'include' => TRUE,
        ],
      ],
    ]);

    $form = $this->buildForm();

    $image_table = $form['wrapper']['metadata_mapping'][$image_type_id];
    self::assertArrayHasKey('alt_text', $image_table);
    self::assertSame('Alt text', $image_table['alt_text']['drupal_field']['#plain_text']);

    $video_table = $form['wrapper']['metadata_mapping'][$video_type_id];
    self::assertArrayNotHasKey('alt_text', $video_table);
  }

}
