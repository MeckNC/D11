<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_style_checker\Unit;

use Drupal\meck_component_base\ApDate;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * The Check style AP transform (js/ap-style.js), run with Node.
 *
 * Cases: tests/fixtures/ap-style-cases.json (also run by
 * "node --test tests/js/ap-style.test.js"). Skipped when Node is not
 * installed.
 *
 * @group meck_style_checker
 */
#[Group('meck_style_checker')]
class ApStyleTransformTest extends TestCase {

  /**
   * Output of tests/js/run-cases.js.
   */
  protected static ?array $out = NULL;

  /**
   * Runs the JS once.
   */
  protected function js(): array {
    if (static::$out === NULL) {
      $node = trim((string) shell_exec('command -v node 2>/dev/null'));
      if ($node === '') {
        $this->markTestSkipped('Node.js is not installed.');
      }
      $json = shell_exec(escapeshellarg($node) . ' ' . escapeshellarg(dirname(__DIR__, 2) . '/js/run-cases.js'));
      static::$out = json_decode((string) $json, TRUE) ?? [];
    }
    $this->assertNotEmpty(static::$out, 'run-cases.js printed JSON');
    return static::$out;
  }

  /**
   * The fixture cases.
   */
  public static function cases(): array {
    $fixture = json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/fixtures/ap-style-cases.json'), TRUE);
    $cases = [];
    foreach ($fixture['cases'] as $i => [$name, $input, $expected]) {
      $cases[$name] = [$i, $input, $expected];
    }
    return $cases;
  }

  /**
   * Each case gives the expected AP style text.
   *
   * @dataProvider cases
   */
  #[\PHPUnit\Framework\Attributes\DataProvider('cases')]
  public function testCase(int $i, string $input, string $expected): void {
    $this->assertSame($expected, $this->js()['results'][$i], $input);
  }

  /**
   * The JS fallback names and times are ApDate's (meck_component_base).
   */
  public function testSameAsApDate(): void {
    if (!class_exists(ApDate::class)) {
      $this->markTestSkipped('meck_component_base is not available.');
    }
    $js = $this->js();
    $this->assertSame(ApDate::MONTHS_WITH_DAY, array_combine(array_map('intval', array_keys($js['defaults']['monthsWithDay'])), $js['defaults']['monthsWithDay']));
    $this->assertSame(ApDate::MONTHS, array_combine(array_map('intval', array_keys($js['defaults']['months'])), $js['defaults']['months']));
    $this->assertSame(ApDate::DAYS, array_combine(array_map('intval', array_keys($js['defaults']['days'])), $js['defaults']['days']));
    foreach ($js['minutes'] as $m => $text) {
      $this->assertSame(ApDate::minutes($m), $text, "minute $m");
    }
  }

}
