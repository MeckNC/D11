<?php

namespace Drupal\Tests\acquia_contenthub_publisher\Unit;

use Drupal\acquia_contenthub_publisher\PublisherTracker;
use Drupal\Core\Database\Connection;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Tests\UnitTestCase;
use Prophecy\PhpUnit\ProphecyTrait;

/**
 * Tests for PublisherTracker label truncation.
 *
 * @group acquia_contenthub_publisher
 *
 * @coversDefaultClass \Drupal\acquia_contenthub_publisher\PublisherTracker
 */
class PublisherTrackerTest extends UnitTestCase {

  use ProphecyTrait;

  /**
   * The PublisherTracker instance.
   *
   * @var \Drupal\acquia_contenthub_publisher\PublisherTracker
   */
  protected PublisherTracker $tracker;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $database = $this->prophesize(Connection::class);
    $this->tracker = new PublisherTracker($database->reveal());
  }

  /**
   * Tests truncateLabel with label shorter than 255 characters.
   *
   * @covers ::truncateLabel
   */
  public function testTruncateLabelShortLabel(): void {
    $label = 'My Short Label';
    $result = $this->invokeMethod($this->tracker, 'truncateLabel', [$label]);
    $this->assertEquals('My Short Label', $result);
  }

  /**
   * Tests truncateLabel with label exactly 255 characters.
   *
   * @covers ::truncateLabel
   */
  public function testTruncateLabelExactLimit(): void {
    $label = str_repeat('a', 255);
    $result = $this->invokeMethod($this->tracker, 'truncateLabel', [$label]);
    $this->assertEquals(255, mb_strlen($result));
    $this->assertEquals($label, $result);
    $this->assertStringNotContainsString('...', $result);
  }

  /**
   * Tests truncateLabel with label exceeding 255 characters.
   *
   * @covers ::truncateLabel
   */
  public function testTruncateLabelExceedsLimit(): void {
    $label = str_repeat('a', 300);
    $result = $this->invokeMethod($this->tracker, 'truncateLabel', [$label]);
    $this->assertEquals(255, mb_strlen($result));
    $this->assertEquals(str_repeat('a', 252) . '...', $result);
    $this->assertStringEndsWith('...', $result);
  }

  /**
   * Tests truncateLabel with Paragraphs revision suffix.
   *
   * @covers ::truncateLabel
   */
  public function testTruncateLabelParagraphsRevision(): void {
    // Simulate a Paragraphs label with revision suffix.
    $base_label = str_repeat('a', 250);
    $label = $base_label . ' (previous revision)';
    $this->assertGreaterThan(255, mb_strlen($label));

    $result = $this->invokeMethod($this->tracker, 'truncateLabel', [$label]);
    $this->assertEquals(255, mb_strlen($result));
    $this->assertStringEndsWith('...', $result);
    $this->assertEquals(mb_substr($label, 0, 252) . '...', $result);
  }

  /**
   * Tests truncateLabel with empty string.
   *
   * @covers ::truncateLabel
   */
  public function testTruncateLabelEmptyString(): void {
    $label = '';
    $result = $this->invokeMethod($this->tracker, 'truncateLabel', [$label]);
    $this->assertEquals('', $result);
  }

  /**
   * Tests truncateLabel with multibyte characters.
   *
   * @covers ::truncateLabel
   */
  public function testTruncateLabelMultibyteCharacters(): void {
    // Test with emoji and UTF-8 characters.
    $label = 'Test ' . str_repeat('é', 260);
    $this->assertGreaterThan(255, mb_strlen($label));

    $result = $this->invokeMethod($this->tracker, 'truncateLabel', [$label]);
    $this->assertEquals(255, mb_strlen($result));
    $this->assertTrue(mb_check_encoding($result, 'UTF-8'));
    $this->assertStringEndsWith('...', $result);
  }

  /**
   * Tests truncateLabel with integer input.
   *
   * @covers ::truncateLabel
   */
  public function testTruncateLabelIntegerInput(): void {
    $label = 12345;
    $result = $this->invokeMethod($this->tracker, 'truncateLabel', [$label]);
    $this->assertEquals('12345', $result);
    $this->assertIsString($result);
  }

  /**
   * Tests truncateLabel with TranslatableMarkup object.
   *
   * @covers ::truncateLabel
   */
  public function testTruncateLabelTranslatableMarkup(): void {
    $label = new TranslatableMarkup('A translatable label', [], [], $this->getStringTranslationStub());
    $result = $this->invokeMethod($this->tracker, 'truncateLabel', [$label]);
    $this->assertEquals('A translatable label', $result);
    $this->assertIsString($result);
  }

  /**
   * Helper method to invoke protected methods.
   *
   * @param object $object
   *   The object instance.
   * @param string $methodName
   *   The method name to invoke.
   * @param array $parameters
   *   The method parameters.
   *
   * @return mixed
   *   The method result.
   *
   * @throws \ReflectionException
   */
  protected function invokeMethod($object, $methodName, array $parameters = []) {
    $reflection = new \ReflectionClass(get_class($object));
    $method = $reflection->getMethod($methodName);
    $method->setAccessible(TRUE);
    return $method->invokeArgs($object, $parameters);
  }

}
