<?php

namespace Drupal\Tests\telephone\Functional;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\Tests\BrowserTestBase;
use Drupal\user\UserInterface;
use libphonenumber\PhoneNumberFormat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the creation of telephone fields.
 */
#[Group('telephone')]
#[RunTestsInSeparateProcesses]
class FieldFormatterTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * Modules to enable.
   *
   * @var array
   */
  protected static $modules = [
    'field',
    'node',
    'telephone',
  ];

  /**
   * A user with permission to create articles.
   */
  protected UserInterface $webUser;

  /**
   * {@inheritdoc}
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  protected function setUp(): void {
    parent::setUp();

    $this->drupalCreateContentType(['type' => 'page']);
    $this->webUser = $this->drupalCreateUser(['create page content', 'edit own page content']);
    $this->drupalLogin($this->webUser);
  }

  /**
   * Test function for testTelephoneField().
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   * @throws \Drupal\Core\Entity\EntityMalformedException
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  #[DataProvider('telephoneDataProvider')]
  public function testTelephoneFieldFallback($format, $link, $default_country, $expected, $value): void {
    $this->generateTelephoneField([
      'format' => $format,
      'link' => $link,
      'default_country' => $default_country,
    ]);
    $node = $this->drupalCreateNode(['field_telephone' => [$value]]);
    $this->drupalGet($node->toUrl());
    $this->assertSession()->responseContains($expected);
  }

  /**
   * Helper method for telephone field generation.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  protected function generateTelephoneField($settings = []): void {
    // Add the telephone field to the article content type.
    FieldStorageConfig::create([
      'field_name' => 'field_telephone',
      'entity_type' => 'node',
      'type' => 'telephone',
    ])->save();
    FieldConfig::create([
      'field_name' => 'field_telephone',
      'label' => 'Telephone Number',
      'entity_type' => 'node',
      'bundle' => 'page',
    ])->save();

    \Drupal::entityTypeManager()
      ->getStorage('entity_view_display')
      ->load('node.page.default')
      ->setComponent('field_telephone', [
        'type' => 'telephone_libphonenumber',
        'weight' => 1,
        'settings' => [
          'format' => $settings['format'],
          'link' => $settings['link'],
          'default_country' => $settings['default_country'],
        ],
      ])
      ->save();
  }

  /**
   * Different test scenarios for Telephone formatter.
   */
  public static function telephoneDataProvider(): array {
    return [
      [
        'format' => PhoneNumberFormat::INTERNATIONAL->value,
        'link' => FALSE,
        'default_country' => NULL,
        'expected' => '98765432',
        'value' => '98765432',
      ],
      [
        'format' => PhoneNumberFormat::INTERNATIONAL->value,
        'link' => TRUE,
        'default_country' => 'SI',
        'expected' => '<a href="tel:+386-1-425-68-58">+386 1 425 68 58</a>',
        'value' => '014256858',
      ],
      [
        'format' => PhoneNumberFormat::E164->value,
        'link' => TRUE,
        'default_country' => 'SI',
        'expected' => '<a href="tel:+386-51-333-333">+38651333333</a>',
        'value' => '051333333',
      ],
      [
        'format' => PhoneNumberFormat::NATIONAL->value,
        'link' => FALSE,
        'default_country' => 'SI',
        'expected' => '(03) 425 68 58',
        'value' => '034256858',
      ],
      [
        'format' => PhoneNumberFormat::RFC3966->value,
        'link' => FALSE,
        'default_country' => 'SI',
        'expected' => 'tel:+386-70-123-456',
        'value' => '070 123 456',
      ],
    ];
  }

}
