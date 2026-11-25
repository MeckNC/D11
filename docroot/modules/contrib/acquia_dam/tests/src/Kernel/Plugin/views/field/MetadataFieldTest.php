<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel\Plugin\views\field;

use Drupal\acquia_dam\Plugin\views\field\MetadataField;
use Drupal\Tests\acquia_dam\Kernel\AcquiaDamKernelTestBase;
use Drupal\views\ResultRow;
use Drupal\views\Views;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the DAM metadata field plugin.
 *
 * @group acquia_dam
 * @group acquia_dam_kernel
 *
 * @coversDefaultClass \Drupal\acquia_dam\Plugin\views\field\MetadataField
 */
#[Group('acquia_dam')]
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
class MetadataFieldTest extends AcquiaDamKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'views',
    'views_remote_data',
  ];

  /**
   * The view to test.
   *
   * @var \Drupal\views\ViewExecutable
   */
  protected $view;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installConfig(['views']);
    $this->view = Views::getView('acquia_dam_asset_library');
  }

  /**
   * Tests rendering a text metadata field.
   *
   * @covers ::render
   * @covers ::formatTextValue
   */
  public function testRenderTextField(): void {
    $field = $this->getMockBuilder(MetadataField::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['sanitizeValue'])
      ->getMock();

    $field->method('sanitizeValue')->willReturnArgument(0);
    $field->options = ['display_key' => 'description'];

    $row = new ResultRow();
    $row->asset = [
      'metadata' => [
        'description' => 'Test description',
      ],
    ];

    $reflection = new \ReflectionClass($field);
    $method = $reflection->getMethod('formatTextValue');
    $method->setAccessible(TRUE);

    $result = $method->invoke($field, 'Test description');
    $this->assertEquals('Test description', $result);
  }

  /**
   * Tests rendering an array metadata field.
   *
   * @covers ::render
   * @covers ::formatArrayValue
   */
  public function testRenderArrayField(): void {
    $field = $this->getMockBuilder(MetadataField::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['sanitizeValue'])
      ->getMock();

    $field->method('sanitizeValue')->willReturnArgument(0);
    $field->options = [
      'display_key' => 'keywords',
      'separator' => ', ',
      'multi_type' => 'separator',
      'delta_limit' => 0,
    ];

    $reflection = new \ReflectionClass($field);
    $method = $reflection->getMethod('formatArrayValue');
    $method->setAccessible(TRUE);

    $result = $method->invoke($field, ['Drupal', 'CMS', 'Open Source']);
    $this->assertEquals('Drupal, CMS, Open Source', $result);
  }

  /**
   * Tests rendering array field with limit.
   *
   * @covers ::formatArrayValue
   */
  public function testRenderArrayFieldWithLimit(): void {
    $field = $this->getMockBuilder(MetadataField::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['sanitizeValue'])
      ->getMock();

    $field->method('sanitizeValue')->willReturnArgument(0);
    $field->options = [
      'separator' => ', ',
      'multi_type' => 'separator',
      'delta_limit' => 2,
      'show_more_text' => '...',
    ];

    $reflection = new \ReflectionClass($field);
    $method = $reflection->getMethod('formatArrayValue');
    $method->setAccessible(TRUE);

    $result = $method->invoke($field, ['Drupal', 'CMS', 'Open Source']);
    $this->assertEquals('Drupal, CMS...', $result);
  }

  /**
   * Tests handling of missing metadata field.
   *
   * @covers ::render
   */
  public function testRenderMissingField(): void {
    $field = $this->getMockBuilder(MetadataField::class)
      ->disableOriginalConstructor()
      ->getMock();

    $field->options = ['display_key' => 'nonexistent'];

    $row = new ResultRow();
    $row->asset = [
      'metadata' => [
        'description' => 'Test',
      ],
    ];

    $reflection = new \ReflectionClass($field);
    $method = $reflection->getMethod('render');
    $method->setAccessible(TRUE);

    $result = $method->invoke($field, $row);
    $this->assertEquals('', $result);
  }

  /**
   * Tests array field with different wrappers.
   *
   * @covers ::formatArrayValue
   *
   * @dataProvider arrayWrapperProvider
   */
  #[DataProvider('arrayWrapperProvider')]
  public function testRenderArrayFieldWithWrapper(string $wrapper, string $expected): void {
    $field = $this->getMockBuilder(MetadataField::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['sanitizeValue'])
      ->getMock();

    $field->method('sanitizeValue')->willReturnArgument(0);
    $field->options = [
      'multi_type' => $wrapper,
      'delta_limit' => 0,
    ];

    $reflection = new \ReflectionClass($field);
    $method = $reflection->getMethod('formatArrayValue');
    $method->setAccessible(TRUE);

    $result = $method->invoke($field, ['Drupal', 'CMS']);
    $this->assertEquals($expected, $result);
  }

  /**
   * Data provider for array wrapper tests.
   *
   * @return array
   *   Test cases with wrapper type and expected output.
   */
  public static function arrayWrapperProvider(): array {
    return [
      'ul wrapper' => ['ul', '<ul><li>Drupal</li><li>CMS</li></ul>'],
      'inline wrapper' => ['inline', '<span>Drupal</span>, <span>CMS</span>'],
      'separator wrapper' => ['separator', 'Drupal, CMS'],
    ];
  }

  /**
   * Tests text field formatting returns sanitized value.
   *
   * Text trimming is handled by parent's renderText() method, not formatTextValue().
   *
   * @covers ::formatTextValue
   */
  public function testFormatTextValueReturnsSanitizedValue(): void {
    $field = $this->getMockBuilder(MetadataField::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['sanitizeValue'])
      ->getMock();

    $field->method('sanitizeValue')->willReturnArgument(0);

    $reflection = new \ReflectionClass($field);
    $method = $reflection->getMethod('formatTextValue');
    $method->setAccessible(TRUE);

    $input = 'This is a test value';
    $result = $method->invoke($field, $input);
    // formatTextValue just sanitizes - trimming is done by parent's renderText()
    $this->assertEquals($input, $result);
  }

  /**
   * Tests date field detection.
   *
   * @covers ::isDateField
   *
   * @dataProvider dateFieldProvider
   */
  #[DataProvider('dateFieldProvider')]
  public function testIsDateField(string $field_key, bool $expected): void {
    $field = $this->getMockBuilder(MetadataField::class)
      ->disableOriginalConstructor()
      ->getMock();

    $reflection = new \ReflectionClass($field);
    $method = $reflection->getMethod('isDateField');
    $method->setAccessible(TRUE);

    $this->assertEquals($expected, $method->invoke($field, $field_key));
  }

  /**
   * Data provider for date field detection tests.
   *
   * @return array
   *   Test cases with field key and expected result.
   */
  public static function dateFieldProvider(): array {
    return [
      'created_date is date' => ['created_date', TRUE],
      'modified_date is date' => ['modified_date', TRUE],
      'release_date is date' => ['release_date', TRUE],
      'upload_date is date' => ['upload_date', TRUE],
      'description is not date' => ['description', FALSE],
      'keywords is not date' => ['keywords', FALSE],
    ];
  }

  /**
   * Tests rendering empty array.
   *
   * @covers ::formatArrayValue
   */
  public function testRenderEmptyArray(): void {
    $field = $this->getMockBuilder(MetadataField::class)
      ->disableOriginalConstructor()
      ->getMock();

    $field->options = [
      'separator' => ', ',
      'multi_type' => 'separator',
      'delta_limit' => 0,
    ];

    $reflection = new \ReflectionClass($field);
    $method = $reflection->getMethod('formatArrayValue');
    $method->setAccessible(TRUE);

    $result = $method->invoke($field, []);
    $this->assertEquals('', $result);
  }

  /**
   * Tests rendering field when asset metadata is missing.
   *
   * @covers ::render
   */
  public function testRenderWhenMetadataMissing(): void {
    $field = $this->getMockBuilder(MetadataField::class)
      ->disableOriginalConstructor()
      ->getMock();

    $field->options = ['display_key' => 'description'];

    $row = new ResultRow();
    $row->asset = [];

    $reflection = new \ReflectionClass($field);
    $method = $reflection->getMethod('render');
    $method->setAccessible(TRUE);

    $result = $method->invoke($field, $row);
    $this->assertEquals('', $result);
  }

  /**
   * Tests array field with custom separator.
   *
   * @covers ::formatArrayValue
   */
  public function testRenderArrayFieldWithCustomSeparator(): void {
    $field = $this->getMockBuilder(MetadataField::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['sanitizeValue'])
      ->getMock();

    $field->method('sanitizeValue')->willReturnArgument(0);
    $field->options = [
      'separator' => ' | ',
      'multi_type' => 'separator',
      'delta_limit' => 0,
    ];

    $reflection = new \ReflectionClass($field);
    $method = $reflection->getMethod('formatArrayValue');
    $method->setAccessible(TRUE);

    $result = $method->invoke($field, ['Drupal', 'CMS', 'Open Source']);
    $this->assertEquals('Drupal | CMS | Open Source', $result);
  }

  /**
   * Tests isEmpty() method.
   *
   * @covers ::isEmpty
   *
   * @dataProvider isEmptyProvider
   */
  #[DataProvider('isEmptyProvider')]
  public function testIsEmpty(array $asset_data, bool $expected): void {
    $field = $this->getMockBuilder(MetadataField::class)
      ->disableOriginalConstructor()
      ->onlyMethods([])
      ->getMock();

    $field->options = ['display_key' => 'description'];

    $reflection = new \ReflectionClass($field);
    $method = $reflection->getMethod('isEmpty');
    $method->setAccessible(TRUE);

    $row = new ResultRow();
    $row->asset = $asset_data;

    $this->assertEquals($expected, $method->invoke($field, $row));
  }

  /**
   * Data provider for isEmpty tests.
   *
   * @return array
   *   Test cases with asset data and expected empty result.
   */
  public static function isEmptyProvider(): array {
    return [
      'has value' => [
        [
          'metadata' => [
            'fields' => [
              'description' => ['Test'],
            ],
          ],
        ],
        FALSE,
      ],
      'missing field' => [
        [
          'metadata' => [
            'fields' => [],
          ],
        ],
        TRUE,
      ],
      'empty array value' => [
        [
          'metadata' => [
            'fields' => [
              'description' => [],
            ],
          ],
        ],
        TRUE,
      ],
      'empty string value' => [
        [
          'metadata' => [
            'fields' => [
              'description' => '',
            ],
          ],
        ],
        TRUE,
      ],
      'no metadata' => [
        [],
        TRUE,
      ],
    ];
  }

}
