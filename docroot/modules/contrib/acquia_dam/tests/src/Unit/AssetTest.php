<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Unit;

use Drupal\acquia_dam\Entity\MediaSourceField;
use Drupal\acquia_dam\Plugin\media\Source\Asset;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Field\FieldTypePluginManagerInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Checks asset filename resolving against edge case situations.
 *
 * @group acquia_dam_unit
 */
#[Group('acquia_dam_unit')]
class AssetTest extends UnitTestCase {

  /**
   * A source plugin instance of DAM assets.
   *
   * @var \Drupal\acquia_dam\Plugin\media\Source\Asset
   */
  protected Asset $sourcePlugin;

  /**
   * A source plugin instance with preserve_filename_case enabled.
   *
   * @var \Drupal\acquia_dam\Plugin\media\Source\Asset
   */
  protected Asset $sourcePluginWithPreserveCase;

  /**
   * {@inheritdoc}
   */
  public function setUp(): void {
    parent::setUp();

    $configuration = [
      'source_field' => MediaSourceField::SOURCE_FIELD_NAME,
      'download_assets' => 1,
      'uri_scheme' => 'public',
    ];
    $plugin_definition = [
      'id' => 'image',
      'label' => new TranslatableMarkup('Acquia DAM: Image'),
      'default_thumbnail_filename' => 'generic.png',
      'asset_search_key' => 'ft',
      'asset_search_value' => 'image',
      'description' => new TranslatableMarkup('Reference a media asset from the Acquia DAM.'),
      'allowed_field_types' => ['acquia_dam_asset'],
      'forms' => [],
      'thumbnail_uri_metadata_attribute' => 'thumbnail_uri',
      'thumbnail_width_metadata_attribute' => 'thumbnail_width',
      'thumbnail_height_metadata_attribute' => 'thumbnail_height',
      'default_name_metadata_attribute' => 'default_name',
      'deriver' => 'Drupal\acquia_dam\Plugin\media\Source\AssetDeriver',
      'class' => 'Drupal\acquia_dam\Plugin\media\Source\Asset',
      'provider' => 'acquia_dam',
    ];
    $entity_type_manager = $this->createMock(EntityTypeManagerInterface::class);
    $entity_field_manager = $this->createMock(EntityFieldManagerInterface::class);
    $field_type_manager = $this->createMock(FieldTypePluginManagerInterface::class);

    // Mock the config factory and system.file config for uri_scheme support.
    $system_file_config = $this->createMock('\Drupal\Core\Config\ImmutableConfig');
    $system_file_config->method('get')
      ->with('default_scheme')
      ->willReturn('public');

    $config_factory = $this->createMock(ConfigFactoryInterface::class);
    $config_factory->method('get')
      ->with('system.file')
      ->willReturn($system_file_config);

    $this->sourcePlugin = new Asset(
      $configuration,
      'acquia_dam_asset:image',
      $plugin_definition,
      $entity_type_manager,
      $entity_field_manager,
      $field_type_manager,
      $config_factory,
    );

    // Create another instance with preserve_filename_case enabled.
    $configuration_with_preserve = $configuration + ['preserve_filename_case' => TRUE];
    $this->sourcePluginWithPreserveCase = new Asset(
      $configuration_with_preserve,
      'acquia_dam_asset:image',
      $plugin_definition,
      $entity_type_manager,
      $entity_field_manager,
      $field_type_manager,
      $config_factory,
    );
  }

  /**
   * Checks asset filename resolving against both regular and edge cases.
   *
   * @covers \Drupal\acquia_dam\Plugin\media\Source\Asset::getValidFilename
   *
   * @dataProvider inputProvider
   */
  #[DataProvider('inputProvider')]
  public function testGetValidFilename(array $asset_data, string $expected): void {
    $this->assertEquals($expected, $this->sourcePlugin->getValidFilename($asset_data));
  }

  /**
   * Array of various inputs might received through the Widen API.
   */
  public static function inputProvider(): \Generator {
    $external_id = 'n4y5s4l0ae';

    yield 'Least problematic' => [
      [
        'embeds' => [
          'templated' => [
            'url' => "https://embed.widencdn.net/img/laser/$external_id/{size}px@{scale}x/oneword.jpeg?q={quality}&x.template=y",
          ],
        ],
        'external_id' => $external_id,
        'file_properties' => [
          'format' => 'JPG',
        ],
        'filename' => 'Oneword.jpeg',
        'id' => '4e8913b6-296b-45a1-9332-c7a88a06540f',
      ],
      'oneword.jpeg',
    ];

    yield 'White space char in file name' => [
      [
        'embeds' => [
          'templated' => [
            'url' => "https://embed.widencdn.net/img/laser/$external_id/{size}px@{scale}x/two-words.tiff?q={quality}&x.template=y",
          ],
        ],
        'external_id' => $external_id,
        'file_properties' => [
          'format' => 'TIFF',
        ],
        'filename' => 'Two Words.tiff',
        'id' => 'f6bb93ee-ccc6-43f1-b455-51759142e8ce',
      ],
      'two-words.tiff',
    ];

    yield 'White space char in file extension' => [
      [
        'embeds' => [
          'templated' => [
            'url' => "https://embed.widencdn.net/img/laser/$external_id/{size}px@{scale}x/with-three-words.bmp?q={quality}&x.template=y",
          ],
        ],
        'external_id' => $external_id,
        'file_properties' => [
          'format' => 'BMP',
        ],
        'filename' => 'With Three Words.b p',
        'id' => 'c4d9d5dc-52ac-4655-a115-c97417f92e9e',
      ],
      'with-three-words.bmp',
    ];

    yield 'Invalid asset label & invalid URL' => [
      [
        'embeds' => [
          'templated' => [
            'url' => "https://embed.widencdn.net/img/laser/$external_id/{size}px@{scale}x/.?q={quality}&x.template=y",
          ],
        ],
        'external_id' => $external_id,
        'file_properties' => [
          'format' => 'JPG',
        ],
        'filename' => 'e',
        'id' => '9a2c438c-ed2d-4773-9b69-c117803fbc53',
      ],
      "$external_id.jpg",
    ];

    yield 'Only asset UUID & invalid URL' => [
      [
        'embeds' => [
          'templated' => [
            'url' => "https://embed.widencdn.net/img/laser/$external_id/{size}px@{scale}x/.?q={quality}&x.template=y",
          ],
        ],
        'id' => '9a2c438c-ed2d-4773-9b69-c117803fbc53',
      ],
       // 'NULL' in real.
      '',
    ];
  }

  /**
   * Checks asset filename resolving against an exceptionally edge case input.
   *
   * @covers \Drupal\acquia_dam\Plugin\media\Source\Asset::getValidFilename
   */
  public function testGetInValidFilename(): void {
    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('Insufficient amount of asset data was received to deduce a valid filename.');
    $this->sourcePlugin->getValidFilename(['filename' => 'e']);
  }

  /**
   * Tests filename case preservation when preserve_filename_case is enabled.
   *
   * @covers \Drupal\acquia_dam\Plugin\media\Source\Asset::getValidFilename
   * @dataProvider preserveCaseInputProvider
   */
  #[DataProvider('preserveCaseInputProvider')]
  public function testGetValidFilenameWithPreserveCase(array $asset_data, string $expected_lowercase, string $expected_original): void {
    // Test with preserve_filename_case = FALSE (default, lowercase).
    $result_lowercase = $this->sourcePlugin->getValidFilename($asset_data);
    $this->assertEquals($expected_lowercase, $result_lowercase, 'Filename should be lowercase when preserve_filename_case is FALSE');

    // Test with preserve_filename_case = TRUE (preserve original case).
    $result_original = $this->sourcePluginWithPreserveCase->getValidFilename($asset_data);
    $this->assertEquals($expected_original, $result_original, 'Filename should preserve original case when preserve_filename_case is TRUE');
  }

  /**
   * Data provider for preserve case testing.
   */
  public static function preserveCaseInputProvider(): \Generator {
    $external_id = 'n4y5s4l0ae';

    yield 'Mixed case filename with uppercase extension' => [
      [
        'embeds' => [
          'templated' => [
            'url' => "https://embed.widencdn.net/img/laser/$external_id/{size}px@{scale}x/MyDocument.PDF?q={quality}&x.template=y",
          ],
        ],
        'external_id' => $external_id,
        'file_properties' => [
          'format' => 'PDF',
        ],
        'filename' => 'MyDocument.PDF',
        'id' => '4e8913b6-296b-45a1-9332-c7a88a06540f',
      ],
      'mydocument.pdf',
      'MyDocument.PDF',
    ];

    yield 'All uppercase filename' => [
      [
        'embeds' => [
          'templated' => [
            'url' => "https://embed.widencdn.net/img/laser/$external_id/{size}px@{scale}x/README.TXT?q={quality}&x.template=y",
          ],
        ],
        'external_id' => $external_id,
        'file_properties' => [
          'format' => 'TXT',
        ],
        'filename' => 'README.TXT',
        'id' => 'abc123-def456-ghi789',
      ],
      'readme.txt',
      'README.TXT',
    ];

    yield 'Camel case filename' => [
      [
        'embeds' => [
          'templated' => [
            'url' => "https://embed.widencdn.net/img/laser/$external_id/{size}px@{scale}x/SupportWorkbook.pdf?q={quality}&x.template=y",
          ],
        ],
        'external_id' => $external_id,
        'file_properties' => [
          'format' => 'PDF',
        ],
        'filename' => 'SupportWorkbook.pdf',
        'id' => 'camel-case-test-123',
      ],
      'supportworkbook.pdf',
      'SupportWorkbook.pdf',
    ];

    yield 'Mixed case with hyphens' => [
      [
        'embeds' => [
          'templated' => [
            'url' => "https://embed.widencdn.net/img/laser/$external_id/{size}px@{scale}x/Support-Workbook--Session-1.PDF?q={quality}&x.template=y",
          ],
        ],
        'external_id' => $external_id,
        'file_properties' => [
          'format' => 'PDF',
        ],
        'filename' => 'Support-Workbook--Session-1.PDF',
        'id' => 'hyphen-test-456',
      ],
      'support-workbook--session-1.pdf',
      'Support-Workbook--Session-1.PDF',
    ];

    yield 'Mixed case with spaces (converted to hyphens)' => [
      [
        'embeds' => [
          'templated' => [
            'url' => "https://embed.widencdn.net/img/laser/$external_id/{size}px@{scale}x/My-Document.PDF?q={quality}&x.template=y",
          ],
        ],
        'external_id' => $external_id,
        'file_properties' => [
          'format' => 'PDF',
        ],
        'filename' => 'My Document.PDF',
        'id' => 'space-test-789',
      ],
      'my-document.pdf',
      'My-Document.PDF',
    ];

    yield 'Lowercase filename (no change needed)' => [
      [
        'embeds' => [
          'templated' => [
            'url' => "https://embed.widencdn.net/img/laser/$external_id/{size}px@{scale}x/document.pdf?q={quality}&x.template=y",
          ],
        ],
        'external_id' => $external_id,
        'file_properties' => [
          'format' => 'pdf',
        ],
        'filename' => 'document.pdf',
        'id' => 'lowercase-test-012',
      ],
      'document.pdf',
      'document.pdf',
    ];

    yield 'Mixed case with underscores' => [
      [
        'embeds' => [
          'templated' => [
            'url' => "https://embed.widencdn.net/img/laser/$external_id/{size}px@{scale}x/File_Name_2024.JPG?q={quality}&x.template=y",
          ],
        ],
        'external_id' => $external_id,
        'file_properties' => [
          'format' => 'JPG',
        ],
        'filename' => 'File_Name_2024.JPG',
        'id' => 'underscore-test-345',
      ],
      'file_name_2024.jpg',
      'File_Name_2024.JPG',
    ];

    yield 'Pascal case with numbers' => [
      [
        'embeds' => [
          'templated' => [
            'url' => "https://embed.widencdn.net/img/laser/$external_id/{size}px@{scale}x/Image2024Q4.PNG?q={quality}&x.template=y",
          ],
        ],
        'external_id' => $external_id,
        'file_properties' => [
          'format' => 'PNG',
        ],
        'filename' => 'Image2024Q4.PNG',
        'id' => 'pascal-number-test-678',
      ],
      'image2024q4.png',
      'Image2024Q4.PNG',
    ];
  }

  /**
   * Tests the getPreserveFilenameCase method.
   *
   * @covers \Drupal\acquia_dam\Plugin\media\Source\Asset::getPreserveFilenameCase
   */
  public function testGetPreserveFilenameCase(): void {
    // Test default configuration (FALSE).
    $this->assertFalse(
      $this->sourcePlugin->getPreserveFilenameCase(),
      'Default preserve_filename_case should be FALSE'
    );

    // Test with preserve_filename_case enabled (TRUE).
    $this->assertTrue(
      $this->sourcePluginWithPreserveCase->getPreserveFilenameCase(),
      'preserve_filename_case should be TRUE when explicitly set'
    );
  }

  /**
   * Tests that regex pattern changes based on preserve_filename_case setting.
   *
   * @covers \Drupal\acquia_dam\Plugin\media\Source\Asset::getValidFilename
   */
  public function testRegexPatternVariesByPreserveSetting(): void {
    // Test that uppercase letters are accepted when
    // preserve_filename_case is TRUE.
    $asset_data_uppercase = [
      'filename' => 'UPPERCASE.PDF',
      'external_id' => 'test123',
      'file_properties' => ['format' => 'PDF'],
    ];

    // With preserve_filename_case = TRUE, uppercase should be preserved.
    $result_preserve = $this->sourcePluginWithPreserveCase->getValidFilename($asset_data_uppercase);
    $this->assertEquals('UPPERCASE.PDF', $result_preserve);

    // With preserve_filename_case = FALSE, should be lowercase.
    $result_lowercase = $this->sourcePlugin->getValidFilename($asset_data_uppercase);
    $this->assertEquals('uppercase.pdf', $result_lowercase);
  }

}
