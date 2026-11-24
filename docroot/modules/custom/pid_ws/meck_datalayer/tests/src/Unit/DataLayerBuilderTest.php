<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_datalayer\Unit;

use Drupal\meck_datalayer\DataLayerBuilder;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Keys, labels, host and script escaping.
 *
 * @group meck_datalayer
 */
#[Group('meck_datalayer')]
class DataLayerBuilderTest extends UnitTestCase {

  /**
   * Vocabulary keys: tags_<machine name>; anything else is dropped.
   */
  public function testVocabularyKey(): void {
    $this->assertSame('tags_department', DataLayerBuilder::vocabularyKey('department'));
    $this->assertSame('tags_service_tag', DataLayerBuilder::vocabularyKey('Service_Tag'));
    $this->assertNull(DataLayerBuilder::vocabularyKey('bad key'));
    $this->assertNull(DataLayerBuilder::vocabularyKey('a"b'));
    $this->assertNull(DataLayerBuilder::vocabularyKey(''));
  }

  /**
   * Labels: one line, kept as typed, capped at 100 characters.
   */
  public function testCleanLabel(): void {
    $this->assertSame('Vital Records', DataLayerBuilder::cleanLabel("  Vital\n\tRecords "));
    $this->assertSame('Health & Human <Services>', DataLayerBuilder::cleanLabel('Health & Human <Services>'));
    $long = DataLayerBuilder::cleanLabel(str_repeat('word ', 40));
    $this->assertLessThanOrEqual(DataLayerBuilder::MAX_LABEL, mb_strlen($long));
    $this->assertSame('', DataLayerBuilder::cleanLabel(" \x01 "));
  }

  /**
   * Host: lower case host name only.
   */
  public function testCleanHost(): void {
    $this->assertSame('health.mecknc.gov', DataLayerBuilder::cleanHost('Health.MeckNC.gov'));
    $this->assertSame('', DataLayerBuilder::cleanHost('evil"host'));
    $this->assertSame('', DataLayerBuilder::cleanHost('a b'));
  }

  /**
   * The script cannot break out of its tag and round-trips the values.
   */
  public function testScriptEscaping(): void {
    $data = [
      'contentType' => 'service',
      'nodeId' => '231',
      'siteHost' => 'health.mecknc.gov',
      'tags_tags' => ['</script><script>alert(1)</script>', 'A & B', "it's \"quoted\"", "line\u{2028}sep"],
    ];
    $js = DataLayerBuilder::script($data);
    $prefix = 'window.dataLayer=window.dataLayer||[];window.dataLayer.push(';
    $this->assertStringStartsWith($prefix, $js);
    $this->assertStringEndsWith(');', $js);
    $json = substr($js, strlen($prefix), -2);
    // No raw character that could end the script tag, an attribute or a
    // string: < > & ' " (inside values) and U+2028 are all \u-escaped.
    foreach (['<', '>', '&', "'", "\u{2028}", '\\"'] as $bad) {
      $this->assertStringNotContainsString($bad, $json);
    }
    $this->assertSame($data, json_decode($json, TRUE));
    $el = DataLayerBuilder::scriptElement($data);
    $this->assertSame('script', $el['#tag']);
    $this->assertSame(DataLayerBuilder::WEIGHT, $el['#weight']);
    $this->assertLessThan(0, $el['#weight']);
  }

}
