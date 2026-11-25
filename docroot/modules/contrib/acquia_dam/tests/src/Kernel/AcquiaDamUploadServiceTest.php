<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\acquia_dam\Client\AcquiaDamClient;
use Drupal\acquia_dam\Client\AcquiaDamClientFactory;
use Drupal\acquia_dam\Service\AcquiaDamUploadService;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\media\Entity\Media;
use Drupal\media\Entity\MediaType;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\Entity\Vocabulary;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;

/**
 * Tests for AcquiaDamUploadService.
 *
 * @group acquia_dam_kernel
 *
 * @coversDefaultClass \Drupal\acquia_dam\Service\AcquiaDamUploadService
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
class AcquiaDamUploadServiceTest extends AcquiaDamKernelTestBase {

  /**
   * {@inheritdoc}
   *
   * Taxonomy is required for entity_reference → taxonomy_term tests.
   */
  protected static $modules = [
    'taxonomy',
  ];

  /**
   * The upload service.
   *
   * @var \Drupal\acquia_dam\Service\AcquiaDamUploadService
   */
  protected AcquiaDamUploadService $uploadService;

  /**
   * A temp file used for upload assertions.
   *
   * @var string
   */
  protected string $tempFile;

  /**
   * The mocked DAM client (returned by getSiteClient()).
   *
   * @var \Drupal\acquia_dam\Client\AcquiaDamClient|\PHPUnit\Framework\MockObject\MockObject
   */
  protected $client;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    // taxonomy_term entity schema is needed for the entity_reference tests.
    $this->installEntitySchema('taxonomy_term');

    $this->tempFile = tempnam(sys_get_temp_dir(), 'dam_upload_');
    file_put_contents($this->tempFile, 'fake image content');

    // Wire up: factory → getSiteClient() → $this->client (the mock we control).
    $this->client = $this->createMock(AcquiaDamClient::class);
    $mock_factory = $this->createMock(AcquiaDamClientFactory::class);
    $mock_factory->method('getSiteClient')->willReturn($this->client);

    $logger = $this->createMock(LoggerChannelInterface::class);

    $this->uploadService = new class($mock_factory, $logger) extends AcquiaDamUploadService {

      /**
       * The helper method for prepareMetadata method.
       */
      public function exposePrepareMetadata(string $file_path, array $metadata, ?int $file_size = NULL): array {
        return $this->prepareMetadata($file_path, $metadata, $file_size);
      }

      /**
       * The helper method for performDirectUpload method.
       */
      public function exposePerformDirectUpload(string $path, array $metadata): ?array {
        return $this->performDirectUpload($path, $metadata);
      }

      /**
       * The helper method for performChunkedUpload method.
       */
      public function exposePerformChunkedUpload(string $file_id, array $metadata): ?array {
        return $this->performChunkedUpload($file_id, $metadata);
      }

    };
  }

  /**
   * {@inheritdoc}
   */
  protected function tearDown(): void {
    if (isset($this->tempFile) && file_exists($this->tempFile)) {
      unlink($this->tempFile);
    }
    parent::tearDown();
  }

  /**
   * Creates a mock API response.
   *
   * @param string $body
   *   The JSON response body.
   *
   * @return \Psr\Http\Message\ResponseInterface
   *   The mocked response.
   */
  private function createResponseMock(string $body): ResponseInterface {
    $stream = $this->createMock(StreamInterface::class);
    $stream->method('getContents')->willReturn($body);
    $response = $this->createMock(ResponseInterface::class);
    $response->method('getStatusCode')->willReturn(200);
    $response->method('getBody')->willReturn($stream);
    return $response;
  }

  /**
   * Stubs getDisplayKeyVocabulary() for the given field and vocabulary.
   *
   * @param string $field
   *   The display key field name.
   * @param array $vocabulary
   *   The vocabulary data to return.
   */
  private function stubDisplayKeyVocabulary(string $field, array $vocabulary): void {
    $this->client->expects($this->once())
      ->method('getDisplayKeyVocabulary')
      ->with($field)
      ->willReturn($vocabulary);
  }

  /**
   * Creates a media type backed by a plain file source field.
   *
   * @param string $id
   *   The media type machine name.
   * @param string $label
   *   The media type label.
   *
   * @return \Drupal\media\Entity\MediaType
   *   The created media type.
   */
  protected function createMediaTypeWithSource(string $id, string $label): MediaType {
    $media_type = MediaType::create([
      'id'     => $id,
      'label'  => $label,
      'source' => 'file',
      'source_configuration' => ['source_field' => 'field_media_file'],
    ]);
    $media_type->save();

    $source_field_storage = FieldStorageConfig::loadByName('media', 'field_media_file');
    if (!$source_field_storage) {
      $source_field_storage = FieldStorageConfig::create([
        'field_name'  => 'field_media_file',
        'entity_type' => 'media',
        'type'        => 'file',
      ]);
      $source_field_storage->save();
    }

    FieldConfig::create([
      'field_storage' => $source_field_storage,
      'bundle'        => $id,
      'label'         => 'File',
    ])->save();

    return $media_type;
  }

  /**
   * Creates a test field on a media bundle and returns its storage config.
   *
   * @param string $bundle_id
   *   The media bundle ID.
   * @param string $field_type
   *   The field type (e.g. 'string', 'text_long', 'entity_reference').
   *
   * @return \Drupal\field\Entity\FieldStorageConfig
   *   The created field storage config.
   */
  protected function createTestField(string $bundle_id, string $field_type): FieldStorageConfig {
    if ($field_type === 'entity_reference') {
      // Create vocabulary and terms only once per test run.
      $vid = 'tags_' . $bundle_id;
      $vocabulary = Vocabulary::create(['vid' => $vid, 'name' => 'Tags for ' . $bundle_id]);
      $vocabulary->save();

      $term1 = Term::create(['vid' => $vid, 'name' => 'Technology']);
      $term1->save();
      $term2 = Term::create(['vid' => $vid, 'name' => 'Development']);
      $term2->save();
      $term3 = Term::create(['vid' => $vid, 'name' => 'CMS']);
      $term3->save();

      $storage_settings = [
        'field_name'  => 'field_test',
        'entity_type' => 'media',
        'type'        => 'entity_reference',
        'cardinality' => -1,
        'settings'    => ['target_type' => 'taxonomy_term'],
      ];
      $field_settings = [
        'settings' => [
          'handler'          => 'default:taxonomy_term',
          'handler_settings' => ['target_bundles' => [$vid => $vid]],
        ],
      ];
    }
    else {
      $storage_type     = $field_type === 'text_long' ? 'text_long' : 'string';
      $storage_settings = [
        'field_name'  => 'field_test',
        'entity_type' => 'media',
        'type'        => $storage_type,
        'cardinality' => -1,
      ];
      $field_settings   = [];
    }

    $field_storage = FieldStorageConfig::create($storage_settings);
    $field_storage->save();

    FieldConfig::create(array_merge([
      'field_storage' => $field_storage,
      'bundle'        => $bundle_id,
      'label'         => 'Test Field',
    ], $field_settings))->save();

    return $field_storage;
  }

  /**
   * Data provider for prepareMetadata tests.
   *
   * @return array<string, array{array, array}>
   *   The metadata options list.
   */
  public static function prepareMetadataProvider(): array {
    return [
      'defaults' => [
        [],
        [
          'filename'    => 'tempfile',
          'description' => '',
          'profile'     => 'public',
          'metadata'    => NULL,
        ],
      ],
      'with fields' => [
        [
          'filename'    => 'photo.png',
          'description' => 'A photo',
          'fields'      => ['keywords' => ['drupal', 'media']],
        ],
        [
          'filename'    => 'photo.png',
          'description' => 'A photo',
          'profile'     => 'public',
          'metadata'    => '{"fields":{"keywords":["drupal","media"]}}',
        ],
      ],
    ];
  }

  /**
   * @covers ::prepareMetadata
   * @dataProvider prepareMetadataProvider
   */
  #[DataProvider('prepareMetadataProvider')]
  public function testPrepareMetadata(array $input, array $expected): void {
    $result = $this->uploadService->exposePrepareMetadata($this->tempFile, $input);

    $expectedFilename = $input['filename'] ?? basename($this->tempFile);
    $this->assertSame($expectedFilename, $result['filename']);
    $this->assertSame($expected['description'] ?? '', $result['description']);
    $this->assertSame($expected['profile'] ?? 'public', $result['profile']);

    if (isset($expected['metadata'])) {
      $this->assertSame($expected['metadata'], $result['metadata']);
    }
    else {
      $this->assertArrayNotHasKey('metadata', $result);
    }

    $this->assertNotEmpty($result['file_size']);
  }

  /**
   * Data provider for upload multipart tests.
   *
   * @return array<string, array{string, array, array, string}>
   *   The upload scenario list.
   */
  public static function uploadProvider(): array {
    return [
      'direct upload' => [
        'exposePerformDirectUpload',
        [
          'filename'    => 'photo.png',
          'profile'     => 'public',
          'description' => 'A photo',
          'fields'      => ['keywords' => ['drupal']],
        ],
        ['metadata', 'description'],
        '{"fields":{"keywords":["drupal"]}}',
      ],
      'chunked upload' => [
        'exposePerformChunkedUpload',
        [
          'filename' => 'photo.png',
          'profile'  => 'public',
          'fields'   => ['description' => ['A caption']],
        ],
        ['metadata', 'file_id'],
        '{"fields":{"description":["A caption"]}}',
      ],
    ];
  }

  /**
   * @covers ::performDirectUpload
   * @covers ::performChunkedUpload
   * @dataProvider uploadProvider
   */
  #[DataProvider('uploadProvider')]
  public function testUploadSendsMetadataPart(string $method, array $metadata, array $multipart_expected, string $metadata_expected): void {
    $captured = [];

    $this->client->expects($this->once())
      ->method('post')
      ->willReturnCallback(function ($endpoint, $options) use (&$captured) {
        $captured = $options;
        return $this->createResponseMock(json_encode([
          '_links' => ['self' => 'https://api.widencollective.com/v2/assets/asset-1'],
        ]));
      });

    $prepared = $this->uploadService->exposePrepareMetadata($this->tempFile, $metadata);
    $arg      = $method === 'exposePerformDirectUpload' ? $this->tempFile : 'assembled-file-id';
    $result   = $this->uploadService->$method($arg, $prepared);

    $this->assertNotNull($result);

    $names = array_column($captured['multipart'], 'name');
    foreach ($multipart_expected as $expected) {
      $this->assertContains($expected, $names, "Expected multipart field '$expected' to be present.");
    }

    $metadata_index = array_search('metadata', $names, TRUE);
    $metadata_part  = $captured['multipart'][$metadata_index];
    $this->assertSame($metadata_expected, $metadata_part['contents']);
  }

  /**
   * @covers ::uploadToDam
   */
  public function testUploadToDamSendsMappedFields(): void {
    $captured = [];

    $this->client->expects($this->once())
      ->method('post')
      ->willReturnCallback(function ($endpoint, $options) use (&$captured) {
        $captured = $options;
        return $this->createResponseMock(json_encode([
          '_links' => ['self' => 'https://api.widencollective.com/v2/assets/asset-1'],
        ]));
      });

    $this->client->expects($this->once())
      ->method('getAsset')
      ->with('asset-1')
      ->willReturn(['id' => 'asset-1', 'metadata' => ['keywords' => ['drupal']]]);

    $result = $this->uploadService->uploadToDam($this->tempFile, [
      'filename' => 'photo.png',
      'fields'   => ['keywords' => ['drupal']],
    ]);

    $this->assertSame('asset-1', $result['id']);
    $names = array_column($captured['multipart'], 'name');
    $this->assertContains('metadata', $names);
  }

  /**
   * Data provider for compareVocabularyFieldValues tests.
   *
   * @return array<string, array{string, array, array, string}>
   *   The metadata mapping lists.
   */
  public static function compareVocabularyProvider(): array {
    return [
      'all present' => [
        'keywords',
        ['Drupal', 'PHP'],
        ['vocabulary' => ['Drupal', 'PHP', 'Testing']],
        '',
      ],
      'some missing' => [
        'keywords',
        ['Drupal', 'PHP', 'Testing', 'CI/CD'],
        ['vocabulary' => ['Drupal', 'PHP']],
        'Testing,CI/CD',
      ],
      'case insensitive' => [
        'keywords',
        ['Drupal', 'php', 'Testing'],
        ['vocabulary' => ['drupal', 'PHP']],
        'Testing',
      ],
    ];
  }

  /**
   * @covers ::compareVocabularyFieldValues
   * @dataProvider compareVocabularyProvider
   */
  #[DataProvider('compareVocabularyProvider')]
  public function testCompareVocabularyFieldValues(string $field, array $input, array $vocabulary, string $expected_missing): void {
    $this->stubDisplayKeyVocabulary($field, $vocabulary);

    $result = $this->uploadService->compareVocabularyFieldValues($field, $input);

    if ($expected_missing === '') {
      $this->assertEmpty($result, 'All desired values are present — should return empty array.');
    }
    else {
      $expected = explode(',', $expected_missing);
      $this->assertCount(count($expected), $result);
      foreach ($expected as $term) {
        $this->assertContains($term, $result);
      }
    }
  }

  /**
   * Data provider for updateVocabularyFieldValues tests.
   *
   * @return array<string, array{array, array, int, array}>
   *   The metadata mapping lists.
   */
  public static function updateVocabularyProvider(): array {
    return [
      'nothing to add' => [
        ['Drupal', 'PHP'],
        ['vocabulary' => ['Drupal', 'PHP', 'Testing']],
        0,
        ['added' => [], 'failed' => []],
      ],
      'adds successfully' => [
        ['Drupal', 'PHP', 'Testing'],
        ['vocabulary' => ['Drupal']],
        2,
        ['added' => ['PHP', 'Testing'], 'failed' => []],
      ],
      'handles failures' => [
        ['Drupal', 'PHP', 'Testing'],
        ['vocabulary' => ['Drupal']],
        2,
        ['added' => ['PHP'], 'failed' => ['Testing']],
      ],
    ];
  }

  /**
   * @covers ::updateVocabularyFieldValues
   * @dataProvider updateVocabularyProvider
   */
  #[DataProvider('updateVocabularyProvider')]
  public function testUpdateVocabularyFieldValues(array $input, array $vocabulary, int $expected_posts, array $expected_result): array {
    $this->stubDisplayKeyVocabulary('keywords', $vocabulary);

    if ($expected_posts > 0) {
      // Use a per-test counter (not static) to avoid cross-test pollution.
      $call_count = 0;
      $is_failure_scenario = $expected_result['failed'] !== [];

      $this->client->expects($this->exactly($expected_posts))
        ->method('post')
        ->willReturnCallback(function ($endpoint, $options) use (&$call_count, $is_failure_scenario) {
          $call_count++;

          // For the 'handles failures' scenario, throw on the second call
          // (Testing), which comes after PHP succeeds.
          if ($is_failure_scenario && $call_count === 2) {
            throw new \Exception('Permission denied');
          }

          $this->assertStringContainsString('/v2/metadata/keywords/vocabulary', $endpoint);
          $this->assertArrayHasKey('json', $options);
          $this->assertArrayHasKey('value', $options['json']);

          return $this->createResponseMock(json_encode(['success' => TRUE]));
        });
    }
    else {
      $this->client->expects($this->never())->method('post');
    }

    $result = $this->uploadService->updateVocabularyFieldValues('keywords', $input);

    $this->assertSame($expected_result['added'], $result['added']);
    $this->assertSame($expected_result['failed'], $result['failed']);

    return $result;
  }

  /**
   * Data provider for getDrupalFieldValues tests.
   *
   * @return array<string, array{string, array, array, int, array}>
   *   The list of field values.
   */
  public static function getDrupalFieldValuesProvider(): array {
    return [
      'string field' => [
        'string',
        ['Drupal', 'PHP'],
        ['Testing', 'Drupal'],
        3,
        ['Drupal', 'PHP', 'Testing'],
      ],
      'empty field' => [
        'string',
        [],
        [],
        0,
        [],
      ],
      'deduplicates' => [
        'string',
        ['Duplicate', 'Unique1'],
        ['Duplicate', 'Unique2'],
        3,
        ['Duplicate', 'Unique1', 'Unique2'],
      ],
      'text_long field' => [
        'text_long',
        [['value' => 'This is a long description text', 'format' => 'plain_text']],
        [['value' => 'Another description', 'format' => 'plain_text']],
        2,
        ['This is a long description text', 'Another description'],
      ],
      'taxonomy entity_reference' => [
        'entity_reference',
        // Media 1: references terms 1 & 2.
        [['target_id' => 1], ['target_id' => 2]],
        // Media 2: references terms 2 & 3 (term 2 is a duplicate,
        // deduped by getDrupalFieldValues).
        [['target_id' => 2], ['target_id' => 3]],
        3,
        ['Technology', 'Development', 'CMS'],
      ],
    ];
  }

  /**
   * @covers ::getDrupalFieldValues
   * @dataProvider getDrupalFieldValuesProvider
   */
  #[DataProvider('getDrupalFieldValuesProvider')]
  public function testGetDrupalFieldValues(string $field_type, array $media1_values, array $media2_values, int $expected_count, array $expected_values): void {
    $bundle_id = $field_type . '_test';
    $this->createMediaTypeWithSource($bundle_id, ucfirst($field_type) . ' Test');
    $this->createTestField($bundle_id, $field_type);

    // Create two media entities with different values.
    Media::create([
      'bundle'     => $bundle_id,
      'name'       => 'Test Media 1',
      'field_test' => $media1_values,
    ])->save();

    Media::create([
      'bundle'     => $bundle_id,
      'name'       => 'Test Media 2',
      'field_test' => $media2_values,
    ])->save();

    $result = $this->uploadService->getDrupalFieldValues($bundle_id, 'field_test', TRUE);

    $this->assertIsArray($result);
    $this->assertCount($expected_count, $result,
      "Expected $expected_count unique values from field_test on $bundle_id."
    );
    foreach ($expected_values as $value) {
      $this->assertContains($value, $result);
    }
  }

  /**
   * @covers ::getDrupalFieldValues
   */
  public function testGetDrupalFieldValuesWithNonExistentField(): void {
    $this->createMediaTypeWithSource('no_field', 'No Field');

    Media::create(['bundle' => 'no_field', 'name' => 'Test Media'])->save();

    $result = $this->uploadService->getDrupalFieldValues('no_field', 'field_nonexistent');
    $this->assertIsArray($result);
    $this->assertEmpty($result);
  }

}
