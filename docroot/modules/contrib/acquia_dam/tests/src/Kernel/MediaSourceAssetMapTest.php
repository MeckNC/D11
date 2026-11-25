<?php

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\datetime\Plugin\Field\FieldType\DateTimeItem;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\media\Entity\Media;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\Entity\Vocabulary;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests mapping of metadata.
 *
 * @group acquia_dam_kernel
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
class MediaSourceAssetMapTest extends AcquiaDamKernelTestBase {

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
    $this->installConfig(['system']);
    $this->installEntitySchema('taxonomy_term');
    $this->installEntitySchema('node');
    $this->installConfig(['node']);
    $this->config('system.date')
      ->set('timezone.default', 'UTC')
      ->save();
  }

  /**
   * Tests Media metadata mapping.
   *
   * @param string $metadata_field_name
   *   The metadata field name.
   * @param string $field_type
   *   The field's type.
   * @param array $field_storage_settings
   *   The field's storage setting.
   * @param array $expected_value
   *   The expected mapped value.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   *
   * @dataProvider metadataMappingData
   */
  #[DataProvider('metadataMappingData')]
  public function testMetadataMapWithVersion(string $metadata_field_name, string $field_type, array $field_storage_settings, array $expected_value) {
    $this->drupalSetUpCurrentUser();

    $configFactory = $this->container->get('config.factory');
    $configFactory->getEditable('acquia_dam.settings')
      ->set('allowed_metadata', [$metadata_field_name])
      ->save();
    $media_type = $this->createImageMediaType();

    $field_storage = FieldStorageConfig::create([
      'entity_type' => 'media',
      'field_name' => 'field_sut',
      'type' => $field_type,
      'settings' => $field_storage_settings,
    ]);
    FieldConfig::create([
      'field_storage' => $field_storage,
      'bundle' => $media_type->id(),
      'label' => 'field_sut',
    ])->save();
    $field_storage->save();

    $media_type->setFieldMap([
      $metadata_field_name => 'field_sut',
    ])->save();
    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Wheel Illustration.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
        'version_id' => '7b67948f-ee7e-405c-a0cd-344a24d8afb2',
      ],
    ]);
    $media->save();
    $media = $this->reloadEntity($media);
    self::assertEquals($expected_value, $media->get('field_sut')->getValue());

    // Clear the value to verify cron + version bump sync metadata.
    $media->set('field_sut', NULL);
    self::assertTrue($media->get('field_sut')->isEmpty());
    $this->container->get('cron')->run();

    // Reload media instance after cron run. The version will have updated,
    // which causes a change in the source field and re-syncs the metadata.
    $media = $this->reloadEntity($media);
    $updated_version_id = $media->get('acquia_dam_asset_id')->version_id;
    self::assertEquals('4f656c07-6a08-47b3-9403-16082d2fcda5', $updated_version_id);
    self::assertEquals($expected_value, $media->get('field_sut')->getValue());
  }

  /**
   * The metadata mapping test data.
   *
   * @return \Generator
   *   The data.
   */
  public static function metadataMappingData() {
    yield 'assettype string' => [
      'assettype',
      'string',
      [],
      [['value' => 'image']],
    ];
    yield 'assettype text' => [
      'assettype',
      'text',
      [],
      [['value' => 'image', 'format' => NULL]],
    ];
    yield 'dateSent string' => [
      'dateSent',
      'string',
      [],
      [['value' => '2022-06-19']],
    ];
    yield 'dateSent timestamp' => [
      'dateSent',
      'timestamp',
      [],
      [['value' => '1655640000']],
    ];
    yield 'dateSent datetime' => [
      'dateSent',
      'datetime',
      ['datetime_type' => DateTimeItem::DATETIME_TYPE_DATETIME],
      [['value' => '2022-06-19T12:00:00']],
    ];
    yield 'dateSent date' => [
      'dateSent',
      'datetime',
      ['datetime_type' => DateTimeItem::DATETIME_TYPE_DATE],
      [['value' => '2022-06-19']],
    ];
    yield 'expiration_date datetime' => [
      'expiration_date',
      'datetime',
      ['datetime_type' => DateTimeItem::DATETIME_TYPE_DATETIME],
      [],
    ];
    yield 'expiration_date date' => [
      'expiration_date',
      'datetime',
      ['datetime_type' => DateTimeItem::DATETIME_TYPE_DATE],
      [],
    ];
    yield 'release_date date' => [
      'release_date',
      'datetime',
      ['datetime_type' => DateTimeItem::DATETIME_TYPE_DATE],
      [['value' => '2021-09-23']],
    ];
    yield 'release_date datetime' => [
      'release_date',
      'datetime',
      ['datetime_type' => DateTimeItem::DATETIME_TYPE_DATETIME],
      [['value' => '2021-09-23T05:00:00']],
    ];
    yield 'last_update_date date' => [
      'last_update_date',
      'datetime',
      ['datetime_type' => DateTimeItem::DATETIME_TYPE_DATE],
      [['value' => '2021-09-23']],
    ];
    yield 'last_update_date datetime' => [
      'last_update_date',
      'datetime',
      ['datetime_type' => DateTimeItem::DATETIME_TYPE_DATETIME],
      [['value' => '2021-09-23T22:35:27']],
    ];
    yield 'file_upload_date date' => [
      'file_upload_date',
      'datetime',
      ['datetime_type' => DateTimeItem::DATETIME_TYPE_DATE],
      [['value' => '2021-09-23']],
    ];
    yield 'file_upload_date datetime' => [
      'file_upload_date',
      'datetime',
      ['datetime_type' => DateTimeItem::DATETIME_TYPE_DATETIME],
      [['value' => '2021-09-23T22:34:29']],
    ];
    yield 'deleted_date date' => [
      'deleted_date',
      'datetime',
      ['datetime_type' => DateTimeItem::DATETIME_TYPE_DATE],
      [],
    ];
    yield 'deleted_date datetime' => [
      'deleted_date',
      'datetime',
      ['datetime_type' => DateTimeItem::DATETIME_TYPE_DATETIME],
      [],
    ];
    yield 'format_type string' => [
      'format_type',
      'string',
      [],
      [['value' => 'image']],
    ];
    yield 'format string' => [
      'format',
      'string',
      [],
      [['value' => 'IllustratorNative']],
    ];
  }

  /**
   * Tests metadata mapping to entity reference fields targeting taxonomy terms.
   *
   * The MetadataRefreshTrait::forceMappedFieldRefresh() resolves string
   * metadata values to taxonomy term target IDs during cron/manual sync.
   *
   * @param string $metadata_field_name
   *   The metadata field name.
   * @param string $vocabulary_id
   *   The vocabulary ID to create.
   * @param string $term_name
   *   The term name that should match the metadata value.
   * @param array $field_storage_settings
   *   The field's storage settings.
   * @param array $field_config_settings
   *   Additional field config settings.
   * @param array $expected_after_refresh
   *   Expected value after cron refresh resolves the entity reference.
   *
   * @dataProvider metadataMappingEntityReferenceData
   */
  #[DataProvider('metadataMappingEntityReferenceData')]
  public function testMetadataMapWithVersionEntityReference(
    string $metadata_field_name,
    string $vocabulary_id,
    string $term_name,
    array $field_storage_settings,
    array $field_config_settings,
    array $expected_after_refresh,
  ): void {
    $this->drupalSetUpCurrentUser();

    $configFactory = $this->container->get('config.factory');
    $configFactory->getEditable('acquia_dam.settings')
      ->set('allowed_metadata', [$metadata_field_name])
      ->save();

    $media_type = $this->createImageMediaType();

    // Create the vocabulary and the expected term.
    $vocabulary = Vocabulary::create([
      'vid' => $vocabulary_id,
      'name' => $vocabulary_id,
    ]);
    $vocabulary->save();
    $term = Term::create([
      'vid' => $vocabulary_id,
      'name' => $term_name,
    ]);
    $term->save();

    $field_storage = FieldStorageConfig::create([
      'entity_type' => 'media',
      'field_name' => 'field_sut',
      'type' => 'entity_reference',
      'settings' => $field_storage_settings,
    ]);
    FieldConfig::create([
      'field_storage' => $field_storage,
      'bundle' => $media_type->id(),
      'label' => 'field_sut',
      'settings' => $field_config_settings,
    ])->save();
    $field_storage->save();

    $media_type->setFieldMap([
      $metadata_field_name => 'field_sut',
    ])->save();

    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Wheel Illustration.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
        'version_id' => '7b67948f-ee7e-405c-a0cd-344a24d8afb2',
      ],
    ]);
    $media->save();
    $media = $this->reloadEntity($media);

    // Initial save should already resolve the entity reference correctly.
    self::assertEquals($expected_after_refresh, $media->get('field_sut')->getValue());

    // Clear the value to verify cron + version bump sync metadata.
    $media->set('field_sut', NULL);
    self::assertTrue($media->get('field_sut')->isEmpty());
    $this->container->get('cron')->run();

    // Reload media instance after cron run.
    $media = $this->reloadEntity($media);
    $updated_version_id = $media->get('acquia_dam_asset_id')->version_id;
    self::assertEquals('4f656c07-6a08-47b3-9403-16082d2fcda5', $updated_version_id);
    self::assertEquals($expected_after_refresh, $media->get('field_sut')->getValue());
  }

  /**
   * Data provider for entity reference metadata mapping tests.
   *
   * @return \Generator
   *   The data.
   */
  public static function metadataMappingEntityReferenceData(): \Generator {
    yield 'assettype entity_reference taxonomy_term' => [
      'assettype',
      'asset_types',
      'image',
      ['target_type' => 'taxonomy_term'],
      [
        'handler' => 'default',
        'handler_settings' => [
          'target_bundles' => ['asset_types' => 'asset_types'],
        ],
      ],
      [['target_id' => '1']],
    ];
  }

  /**
   * Tests metadata mapping to generic entity reference fields (node, user).
   *
   * @param string $metadata_field_name
   *   The metadata field name.
   * @param array $field_storage_settings
   *   The field's storage settings.
   * @param array $field_config_settings
   *   Additional field config settings.
   * @param array $expected_after_refresh
   *   Expected value after resolve.
   * @param string $entity_type_id
   *   The target entity type ID (e.g., 'node', 'user').
   * @param string $bundle_id
   *   The bundle ID to create (empty string if not applicable).
   * @param string $label_value
   *   The label of the entity to create for matching.
   * @param array $extra_values
   *   (optional) Additional entity creation values.
   *
   * @dataProvider metadataMappingGenericEntityReferenceData
   */
  #[DataProvider('metadataMappingGenericEntityReferenceData')]
  public function testMetadataMapWithGenericEntityReference(
    string $metadata_field_name,
    array $field_storage_settings,
    array $field_config_settings,
    array $expected_after_refresh,
    string $entity_type_id,
    string $bundle_id,
    string $label_value,
    array $extra_values = [],
  ): void {
    $this->drupalSetUpCurrentUser();

    $configFactory = $this->container->get('config.factory');
    $configFactory->getEditable('acquia_dam.settings')
      ->set('allowed_metadata', [$metadata_field_name])
      ->save();

    $media_type = $this->createImageMediaType();

    // Create the target entity to match against.
    $storage = $this->container->get('entity_type.manager')->getStorage($entity_type_id);
    $entity_type = $storage->getEntityType();
    $label_field = $entity_type->getKey('label');
    $bundle_key = $entity_type->getKey('bundle');

    $values = $extra_values;
    if ($bundle_id && $bundle_key) {
      $values[$bundle_key] = $bundle_id;
    }
    if ($label_field) {
      $values[$label_field] = $label_value;
    }
    $entity = $storage->create($values);
    $entity->save();
    $expected_id = (int) $entity->id();

    $field_storage = FieldStorageConfig::create([
      'entity_type' => 'media',
      'field_name' => 'field_sut',
      'type' => 'entity_reference',
      'settings' => $field_storage_settings,
    ]);
    FieldConfig::create([
      'field_storage' => $field_storage,
      'bundle' => $media_type->id(),
      'label' => 'field_sut',
      'settings' => $field_config_settings,
    ])->save();
    $field_storage->save();

    $media_type->setFieldMap([
      $metadata_field_name => 'field_sut',
    ])->save();

    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Wheel Illustration.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
        'version_id' => '7b67948f-ee7e-405c-a0cd-344a24d8afb2',
      ],
    ]);
    $media->save();
    $media = $this->reloadEntity($media);

    $expected = [['target_id' => (string) $expected_id]];
    self::assertEquals($expected, $media->get('field_sut')->getValue());

    // Clear the value to verify cron + version bump sync metadata.
    $media->set('field_sut', NULL);
    self::assertTrue($media->get('field_sut')->isEmpty());
    $this->container->get('cron')->run();

    // Reload media instance after cron run.
    $media = $this->reloadEntity($media);
    $updated_version_id = $media->get('acquia_dam_asset_id')->version_id;
    self::assertEquals('4f656c07-6a08-47b3-9403-16082d2fcda5', $updated_version_id);
    self::assertEquals($expected, $media->get('field_sut')->getValue());
  }

  /**
   * Data provider for generic entity reference metadata mapping tests.
   *
   * @return \Generator
   *   The generator yielding test data.
   */
  public static function metadataMappingGenericEntityReferenceData(): \Generator {
    yield 'assettype entity_reference node' => [
      'assettype',
      ['target_type' => 'node'],
      [
        'handler' => 'default',
        'handler_settings' => [
          'target_bundles' => ['page' => 'page'],
        ],
      ],
      [['target_id' => '1']],
      'node',
      'page',
      'image',
    ];

    yield 'author entity_reference user' => [
      'author',
      ['target_type' => 'user'],
      [
        'handler' => 'default',
        'handler_settings' => [],
      ],
      [['target_id' => '3']],
      'user',
      '',
      'dam.user',
      ['name' => 'dam.user', 'mail' => 'user@example.com', 'status' => 1, 'pass' => 'test'],
    ];
  }

}
