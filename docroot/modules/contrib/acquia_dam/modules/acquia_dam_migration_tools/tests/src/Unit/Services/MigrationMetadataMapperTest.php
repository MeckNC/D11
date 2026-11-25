<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam_migration_tools\Unit\Services;

use Drupal\acquia_dam\Client\AcquiaDamClient;
use Drupal\acquia_dam\Client\AcquiaDamClientFactory;
use Drupal\acquia_dam_migration_tools\Services\AcquiaDamMigrationUtilityService;
use Drupal\acquia_dam_migration_tools\Services\MigrationMetadataMapper;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ImmutableConfig;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\media\MediaInterface;
use Drupal\media\MediaSourceInterface;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the MigrationMetadataMapper service.
 *
 * @group acquia_dam_migration_tools
 *
 * @coversDefaultClass \Drupal\acquia_dam_migration_tools\Services\MigrationMetadataMapper
 */
#[Group('acquia_dam_migration_tools')]
#[RunTestsInSeparateProcesses]
final class MigrationMetadataMapperTest extends UnitTestCase {

  /**
   * The config factory mock.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface|\PHPUnit\Framework\MockObject\MockObject
   */
  protected $configFactory;

  /**
   * The entity type manager mock.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface|\PHPUnit\Framework\MockObject\MockObject
   */
  protected $entityTypeManager;

  /**
   * The DAM client mock.
   *
   * @var \Drupal\acquia_dam\Client\AcquiaDamClient|\PHPUnit\Framework\MockObject\MockObject
   */
  protected $client;

  /**
   * The DAM client factory mock.
   *
   * @var \Drupal\acquia_dam\Client\AcquiaDamClientFactory|\PHPUnit\Framework\MockObject\MockObject
   */
  protected $clientFactory;

  /**
   * The logger mock.
   *
   * @var \Drupal\Core\Logger\LoggerChannelInterface|\PHPUnit\Framework\MockObject\MockObject
   */
  protected $logger;

  /**
   * The logger factory mock.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface|\PHPUnit\Framework\MockObject\MockObject
   */
  protected $loggerFactory;

  /**
   * The migration utility service.
   *
   * @var \Drupal\acquia_dam_migration_tools\Services\AcquiaDamMigrationUtilityService
   */
  protected $migrationUtilityService;

  /**
   * The DAM metadata field definitions returned by the client.
   *
   * @var array
   */
  protected $displayKeys = ['fields' => []];

  /**
   * Whether the metadata field definitions request should throw.
   *
   * @var bool
   */
  protected $displayKeysThrows = FALSE;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->migrationUtilityService = new AcquiaDamMigrationUtilityService();
    $config = $this->createMock(ImmutableConfig::class);
    $config->method('get')
      ->with('stored_values')
      ->willReturn($this->defaultStoredValues());
    $this->configFactory = $this->createMock(ConfigFactoryInterface::class);
    $this->configFactory->method('get')
      ->with($this->migrationUtilityService->getModuleSettingsName())
      ->willReturn($config);
    $this->entityTypeManager = $this->createMock(EntityTypeManagerInterface::class);

    // By default no DAM metadata field is backed by a vocabulary, so the
    // vocabulary filtering is a no-op unless a test opts in.
    $this->client = $this->createMock(AcquiaDamClient::class);
    $this->client->method('getDisplayKeysV1')
      ->willReturnCallback(function () {
        if ($this->displayKeysThrows) {
          throw new \Exception('API down');
        }
        return $this->displayKeys;
      });
    $this->clientFactory = $this->createMock(AcquiaDamClientFactory::class);
    $this->clientFactory->method('getSiteClient')->willReturn($this->client);
    $this->logger = $this->createMock(LoggerChannelInterface::class);
  }

  /**
   * Creates the mapper under test.
   */
  private function createMapper(): MigrationMetadataMapper {
    return new MigrationMetadataMapper($this->configFactory, $this->entityTypeManager, $this->clientFactory, $this->logger, $this->migrationUtilityService);
  }

  /**
   * Marks the given DAM display keys as backed by a vocabulary.
   *
   * @param array $display_keys
   *   The display keys.
   */
  private function withVocabularyFields(array $display_keys): void {
    $fields = [];
    foreach ($display_keys as $display_key) {
      $fields[] = [
        'display_key' => $display_key,
        'field_type' => 'selection_list_multi',
      ];
    }
    $this->displayKeys = ['fields' => $fields];
  }

  /**
   * Configures the vocabulary returned for a DAM display key.
   *
   * @param string $display_key
   *   The display key.
   * @param array $items
   *   The vocabulary item names.
   */
  private function withVocabulary(string $display_key, array $items): void {
    $this->client->method('getDisplayKeyVocabulary')
      ->with($display_key)
      ->willReturn(['vocabulary' => $items]);
  }

  /**
   * Builds the default stored config used across tests.
   */
  private function defaultStoredValues(): array {
    return [
      'core_media_types' => [
        'image' => [
          'media_type_label' => 'Image',
          'metadata_mapping' => [
            'field_keywords' => 'keywords',
            'field_description' => 'description',
          ],
        ],
        'video' => [
          'media_type_label' => 'Video',
          'metadata_mapping' => [
            'field_tags' => 'tags',
          ],
        ],
      ],
    ];
  }

  /**
   * Creates a media entity mock backed by the given fields.
   *
   * @param array $fields
   *   Field name => FieldItemListInterface mock.
   */
  private function createMediaMock(array $fields): MediaInterface {
    $media = $this->createMock(MediaInterface::class);
    $media->method('hasField')
      ->willReturnCallback(static fn($name) => isset($fields[$name]));
    $media->method('get')
      ->willReturnCallback(static function ($name) use ($fields) {
        if (!isset($fields[$name])) {
          throw new \InvalidArgumentException("Field $name not found.");
        }
        return $fields[$name];
      });
    return $media;
  }

  /**
   * Creates a field item list mock from raw values.
   *
   * @param array $values
   *   The raw values, e.g. [['value' => 'a'], ['value' => 'b']].
   */
  private function createFieldListMock(array $values): FieldItemListInterface {
    $storage = $this->createMock(FieldStorageDefinitionInterface::class);
    $storage->method('getMainPropertyName')->willReturn('value');
    $definition = $this->createMock(FieldDefinitionInterface::class);
    $definition->method('getFieldStorageDefinition')->willReturn($storage);

    $list = $this->createMock(FieldItemListInterface::class);
    $list->method('getValue')->willReturn($values);
    $list->method('getFieldDefinition')->willReturn($definition);
    return $list;
  }

  /**
   * Creates an entity reference field item list mock.
   *
   * @param array $target_ids
   *   The referenced entity IDs.
   * @param string $target_type
   *   The entity type of the referenced entities.
   */
  private function createReferenceFieldListMock(array $target_ids, string $target_type): FieldItemListInterface {
    $definition = $this->createMock(FieldDefinitionInterface::class);
    $definition->method('getType')->willReturn('entity_reference');
    $definition->method('getSetting')
      ->with('target_type')
      ->willReturn($target_type);

    $values = array_map(static fn(int $id): array => ['target_id' => $id], $target_ids);

    $list = $this->createMock(FieldItemListInterface::class);
    $list->method('getValue')->willReturn($values);
    $list->method('getFieldDefinition')->willReturn($definition);
    return $list;
  }

  /**
   * Creates an entity mock with the given label.
   *
   * @param string $label
   *   The entity label.
   */
  private function createEntityMock(string $label): EntityInterface {
    $entity = $this->createMock(EntityInterface::class);
    $entity->method('label')->willReturn($label);
    return $entity;
  }

  /**
   * @covers ::getMetadataFields
   */
  public function testNoMappingReturnsEmpty(): void {
    $config = $this->createMock(ImmutableConfig::class);
    $config->method('get')->with('stored_values')->willReturn([]);
    $this->configFactory = $this->createMock(ConfigFactoryInterface::class);
    $this->configFactory->method('get')->with($this->migrationUtilityService->getModuleSettingsName())->willReturn($config);

    $mapper = $this->createMapper();
    self::assertSame([], $mapper->getMetadataFields($this->createMediaMock([]), 'image'));
  }

  /**
   * @covers ::getMetadataFields
   */
  public function testMappingWithSingleValueFields(): void {
    $fields = [
      'field_keywords' => $this->createFieldListMock([['value' => 'drupal']]),
      'field_description' => $this->createFieldListMock([['value' => 'A caption']]),
    ];

    $mapper = $this->createMapper();
    $result = $mapper->getMetadataFields($this->createMediaMock($fields), 'image');

    self::assertSame([
      'keywords' => ['drupal'],
      'description' => ['A caption'],
    ], $result);
  }

  /**
   * @covers ::getMetadataFields
   */
  public function testMappingWithMultiValueField(): void {
    $fields = [
      'field_keywords' => $this->createFieldListMock([
        ['value' => 'drupal'],
        ['value' => 'media'],
      ]),
    ];

    $mapper = $this->createMapper();
    $result = $mapper->getMetadataFields($this->createMediaMock($fields), 'image');

    self::assertSame(['keywords' => ['drupal', 'media']], $result);
  }

  /**
   * @covers ::getMetadataFields
   */
  public function testOnlyMappingForGivenMediaTypeIsUsed(): void {
    $fields = [
      'field_tags' => $this->createFieldListMock([['value' => 'tag']]),
    ];

    $mapper = $this->createMapper();
    $result = $mapper->getMetadataFields($this->createMediaMock($fields), 'video');

    self::assertSame(['tags' => ['tag']], $result);
  }

  /**
   * @covers ::getMetadataFields
   */
  public function testSkipsFieldNotOnEntity(): void {
    $mapper = $this->createMapper();
    $result = $mapper->getMetadataFields($this->createMediaMock([]), 'image');

    self::assertSame([], $result);
  }

  /**
   * @covers ::getMetadataFields
   */
  public function testSkipsEmptyValues(): void {
    $fields = [
      'field_keywords' => $this->createFieldListMock([['value' => '']]),
    ];

    $mapper = $this->createMapper();
    $result = $mapper->getMetadataFields($this->createMediaMock($fields), 'image');

    self::assertSame([], $result);
  }

  /**
   * @covers ::getMetadataFields
   */
  public function testCastsValuesToStrings(): void {
    $fields = [
      'field_keywords' => $this->createFieldListMock([['value' => 123]]),
    ];

    $mapper = $this->createMapper();
    $result = $mapper->getMetadataFields($this->createMediaMock($fields), 'image');

    self::assertSame(['keywords' => ['123']], $result);
  }

  /**
   * @covers ::getMetadataFields
   */
  public function testReferenceFieldResolvesToEntityLabel(): void {
    $fields = [
      'field_keywords' => $this->createReferenceFieldListMock([1], 'user'),
    ];

    $storage = $this->createMock(EntityStorageInterface::class);
    $storage->method('load')->with(1)->willReturn($this->createEntityMock('pravin.gaikwad'));
    $this->entityTypeManager->method('getStorage')->with('user')->willReturn($storage);

    $result = $this->createMapper()->getMetadataFields($this->createMediaMock($fields), 'image');

    self::assertSame(['keywords' => ['pravin.gaikwad']], $result);
  }

  /**
   * @covers ::getMetadataFields
   */
  public function testMultiValueReferenceFieldResolvesLabelsInOrder(): void {
    $fields = [
      'field_keywords' => $this->createReferenceFieldListMock([1, 2], 'taxonomy_term'),
    ];

    $storage = $this->createMock(EntityStorageInterface::class);
    $storage->method('load')
      ->willReturnMap([
        [1, $this->createEntityMock('Migration')],
        [2, $this->createEntityMock('DAM')],
      ]);
    $this->entityTypeManager->method('getStorage')->with('taxonomy_term')->willReturn($storage);

    $result = $this->createMapper()->getMetadataFields($this->createMediaMock($fields), 'image');

    self::assertSame(['keywords' => ['Migration', 'DAM']], $result);
  }

  /**
   * @covers ::getMetadataFields
   */
  public function testSkipsMissingReferencedEntity(): void {
    $fields = [
      'field_keywords' => $this->createReferenceFieldListMock([1], 'taxonomy_term'),
    ];

    $storage = $this->createMock(EntityStorageInterface::class);
    $storage->method('load')->with(1)->willReturn(NULL);
    $this->entityTypeManager->method('getStorage')->with('taxonomy_term')->willReturn($storage);

    $result = $this->createMapper()->getMetadataFields($this->createMediaMock($fields), 'image');

    self::assertSame([], $result);
  }

  /**
   * @covers ::getMetadataFields
   */
  public function testReferenceFieldWithoutTargetTypeReturnsEmpty(): void {
    $fields = [
      'field_keywords' => $this->createReferenceFieldListMock([1], ''),
    ];

    $result = $this->createMapper()->getMetadataFields($this->createMediaMock($fields), 'image');

    self::assertSame([], $result);
  }

  /**
   * @covers ::getMetadataFields
   */
  public function testSkipsMappingRowsWithMissingKeys(): void {
    $config = $this->createMock(ImmutableConfig::class);
    $config->method('get')->with('stored_values')->willReturn([
      'core_media_types' => [
        'image' => [
          'media_type_label' => 'Image',
          'metadata_mapping' => [
            'field_ok' => 'ok',
            '' => 'broken',
            'field_empty' => '',
          ],
        ],
      ],
    ]);
    $this->configFactory = $this->createMock(ConfigFactoryInterface::class);
    $this->configFactory->method('get')->with($this->migrationUtilityService->getModuleSettingsName())->willReturn($config);

    $fields = ['field_ok' => $this->createFieldListMock([['value' => 'fine']])];

    $mapper = $this->createMapper();
    $result = $mapper->getMetadataFields($this->createMediaMock($fields), 'image');

    self::assertSame(['ok' => ['fine']], $result);
  }

  /**
   * @covers ::getMetadataFields
   * @covers ::getAltTextDescriptionValues
   */
  public function testAltTextFieldReadsFromSourceField(): void {
    $config = $this->createMock(ImmutableConfig::class);
    $config->method('get')->with('stored_values')->willReturn([
      'core_media_types' => [
        'image' => [
          'media_type_label' => 'Image',
          'metadata_mapping' => [
            $this->migrationUtilityService->getAltTextField() => 'altText',
          ],
        ],
      ],
    ]);
    $this->configFactory = $this->createMock(ConfigFactoryInterface::class);
    $this->configFactory->method('get')->with($this->migrationUtilityService->getModuleSettingsName())->willReturn($config);

    $source = $this->createMock(MediaSourceInterface::class);
    $source->method('getConfiguration')->willReturn(['source_field' => 'field_media_image']);

    $item = $this->createMock(FieldItemInterface::class);
    $item->method('getValue')->willReturn(['alt' => 'A descriptive alt']);

    $image_field = $this->createMock(FieldItemListInterface::class);
    $image_field->method('first')->willReturn($item);
    $image_field->method('isEmpty')->willReturn(FALSE);

    $media = $this->createMediaMock(['field_media_image' => $image_field]);
    $media->method('getSource')->willReturn($source);

    $mapper = $this->createMapper();
    $result = $mapper->getMetadataFields($media, 'image');

    self::assertSame(['altText' => ['A descriptive alt']], $result);
  }

  /**
   * @covers ::getMetadataFields
   * @covers ::getAltTextDescriptionValues
   */
  public function testAltTextFieldReturnsEmptyWhenNoAltValue(): void {
    $config = $this->createMock(ImmutableConfig::class);
    $config->method('get')->with('stored_values')->willReturn([
      'core_media_types' => [
        'image' => [
          'media_type_label' => 'Image',
          'metadata_mapping' => [
            $this->migrationUtilityService->getAltTextField() => 'altText',
          ],
        ],
      ],
    ]);
    $this->configFactory = $this->createMock(ConfigFactoryInterface::class);
    $this->configFactory->method('get')->with($this->migrationUtilityService->getModuleSettingsName())->willReturn($config);

    $source = $this->createMock(MediaSourceInterface::class);
    $source->method('getConfiguration')->willReturn(['source_field' => 'field_media_image']);

    $item = $this->createMock(FieldItemInterface::class);
    $item->method('getValue')->willReturn(['alt' => '']);

    $image_field = $this->createMock(FieldItemListInterface::class);
    $image_field->method('first')->willReturn($item);
    $image_field->method('isEmpty')->willReturn(FALSE);

    $media = $this->createMediaMock(['field_media_image' => $image_field]);
    $media->method('getSource')->willReturn($source);

    $mapper = $this->createMapper();
    $result = $mapper->getMetadataFields($media, 'image');

    self::assertSame([], $result);
  }

  /**
   * @covers ::getMetadataFields
   * @covers ::getAltTextDescriptionValues
   */
  public function testAltTextFieldSkipsMissingSourceField(): void {
    $config = $this->createMock(ImmutableConfig::class);
    $config->method('get')->with('stored_values')->willReturn([
      'core_media_types' => [
        'image' => [
          'media_type_label' => 'Image',
          'metadata_mapping' => [
            $this->migrationUtilityService->getAltTextField() => 'altText',
          ],
        ],
      ],
    ]);
    $this->configFactory = $this->createMock(ConfigFactoryInterface::class);
    $this->configFactory->method('get')->with($this->migrationUtilityService->getModuleSettingsName())->willReturn($config);

    $source = $this->createMock(MediaSourceInterface::class);
    $source->method('getConfiguration')->willReturn(['source_field' => 'field_media_image']);

    $media = $this->createMediaMock([]);
    $media->method('getSource')->willReturn($source);

    $mapper = $this->createMapper();
    $result = $mapper->getMetadataFields($media, 'image');

    self::assertSame([], $result);
  }

  /**
   * @covers ::getMetadataFields
   * @covers ::filterToVocabulary
   * @covers ::getVocabularyFields
   * @covers ::fetchVocabulary
   */
  public function testFiltersValuesAgainstDamVocabulary(): void {
    $this->withVocabularyFields(['tags']);
    $this->withVocabulary('tags', ['DAM', 'Support']);
    $this->logger->expects(self::once())
      ->method('warning')
      ->with(self::stringContains('not present in the field vocabulary'));

    $fields = [
      'field_tags' => $this->createFieldListMock([
        ['value' => 'Migration'],
        ['value' => 'DAM'],
      ]),
    ];

    $result = $this->createMapper()->getMetadataFields($this->createMediaMock($fields), 'video');

    self::assertSame(['tags' => ['DAM']], $result);
  }

  /**
   * @covers ::getMetadataFields
   * @covers ::filterToVocabulary
   * @covers ::getVocabularyFields
   */
  public function testDropsEntireFieldWhenNoValueIsInVocabulary(): void {
    $this->withVocabularyFields(['tags']);
    $this->withVocabulary('tags', ['DAM']);

    $fields = [
      'field_tags' => $this->createFieldListMock([
        ['value' => 'Migration'],
        ['value' => 'Other'],
      ]),
    ];

    $result = $this->createMapper()->getMetadataFields($this->createMediaMock($fields), 'video');

    self::assertSame([], $result);
  }

  /**
   * @covers ::getMetadataFields
   * @covers ::filterToVocabulary
   */
  public function testFreeTextFieldPassesThroughUnfiltered(): void {
    $fields = [
      'field_keywords' => $this->createFieldListMock([
        ['value' => 'any free text'],
      ]),
    ];

    $result = $this->createMapper()->getMetadataFields($this->createMediaMock($fields), 'image');

    self::assertSame(['keywords' => ['any free text']], $result);
  }

  /**
   * @covers ::getMetadataFields
   * @covers ::filterToVocabulary
   * @covers ::fetchVocabulary
   */
  public function testPassesValuesThroughWhenVocabularyFetchFails(): void {
    $this->withVocabularyFields(['tags']);
    $this->client->method('getDisplayKeyVocabulary')
      ->with('tags')
      ->willThrowException(new \Exception('API down'));
    $this->logger->expects(self::once())
      ->method('warning')
      ->with(self::stringContains('Unable to fetch vocabulary'));

    $fields = [
      'field_tags' => $this->createFieldListMock([
        ['value' => 'Migration'],
        ['value' => 'DAM'],
      ]),
    ];

    $result = $this->createMapper()->getMetadataFields($this->createMediaMock($fields), 'video');

    self::assertSame(['tags' => ['Migration', 'DAM']], $result);
  }

  /**
   * @covers ::getMetadataFields
   * @covers ::getVocabularyFields
   */
  public function testPassesValuesThroughWhenDefinitionsFetchFails(): void {
    $this->displayKeysThrows = TRUE;
    $this->logger->expects(self::once())
      ->method('warning')
      ->with(self::stringContains('Unable to fetch DAM metadata field definitions'));

    $fields = [
      'field_tags' => $this->createFieldListMock([
        ['value' => 'Migration'],
        ['value' => 'DAM'],
      ]),
    ];

    $result = $this->createMapper()->getMetadataFields($this->createMediaMock($fields), 'video');

    self::assertSame(['tags' => ['Migration', 'DAM']], $result);
  }

  /**
   * @covers ::getMetadataFields
   * @covers ::filterToVocabulary
   */
  public function testFiltersReferenceFieldLabelsAgainstVocabulary(): void {
    $this->withVocabularyFields(['keywords']);
    $this->withVocabulary('keywords', ['pravin.gaikwad']);

    $storage = $this->createMock(EntityStorageInterface::class);
    $storage->method('load')
      ->willReturnMap([
        [1, $this->createEntityMock('pravin.gaikwad')],
        [2, $this->createEntityMock('rohan.sinha')],
      ]);
    $this->entityTypeManager->method('getStorage')->with('user')->willReturn($storage);

    $fields = [
      'field_keywords' => $this->createReferenceFieldListMock([1, 2], 'user'),
    ];

    $result = $this->createMapper()->getMetadataFields($this->createMediaMock($fields), 'image');

    self::assertSame(['keywords' => ['pravin.gaikwad']], $result);
  }

}
