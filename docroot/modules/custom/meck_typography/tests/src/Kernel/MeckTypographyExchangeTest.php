<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_typography\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_typography\Entity\MeckFont;
use Drupal\meck_typography\Entity\MeckTypeStyle;
use Drupal\meck_typography\Exchange\TypographyExchange;
use PHPUnit\Framework\Attributes\Group;

/**
 * JSON export and import: round trip, invalid files, preview, no deletes.
 *
 * @group meck_typography
 */
#[Group('meck_typography')]
class MeckTypographyExchangeTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'meck_component_base', 'meck_typography'];

  /**
   * The exchange service.
   *
   * @var \Drupal\meck_typography\Exchange\TypographyExchange
   */
  protected TypographyExchange $exchange;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system', 'meck_typography']);
    $this->exchange = $this->container->get('meck_typography.exchange');
  }

  /**
   * The export without the date.
   */
  protected function snapshot(): array {
    $data = $this->exchange->export();
    unset($data['exported']);
    return $data;
  }

  /**
   * Decodes the JSON text the module writes.
   */
  protected function decoded(): array {
    [$data, $errors] = $this->exchange->parse($this->exchange->encode($this->exchange->export()));
    $this->assertSame([], $errors);
    return $data;
  }

  /**
   * Marks a key to remove in changed().
   */
  const DROP = "\0drop";

  /**
   * A copy of $data with values set (or dropped) at key paths.
   *
   * @param array $data
   *   The decoded file.
   * @param array $changes
   *   List of [key path, value]; value self::DROP removes the key.
   */
  protected function changed(array $data, array $changes): array {
    foreach ($changes as [$path, $value]) {
      $data = $this->setAt($data, $path, $value);
    }
    return $data;
  }

  /**
   * Sets or drops one value at a key path.
   */
  protected function setAt(array $data, array $path, mixed $value): array {
    $key = array_shift($path);
    if ($path) {
      $data[$key] = $this->setAt($data[$key] ?? [], $path, $value);
    }
    elseif ($value === self::DROP) {
      unset($data[$key]);
    }
    else {
      $data[$key] = $value;
    }
    return $data;
  }

  /**
   * Layout of the file.
   */
  public function testExportShape(): void {
    $json = $this->exchange->encode($this->exchange->export());
    $data = json_decode($json, TRUE);
    $this->assertSame('meck_typography.export', $data['schema']);
    $this->assertSame(1, $data['schema_version']);
    // The export names the module's own version, whatever it is now.
    $this->assertSame(\Drupal::service('extension.list.module')->getExtensionInfo('meck_typography')['version'], $data['module_version']);
    $this->assertCount(4, $data['fonts']);
    $this->assertCount(33, $data['styles']);
    $this->assertSame(['attach_tokens' => TRUE, 'load_fonts' => TRUE, 'semantic_overrides' => []], $data['settings']);
    $this->assertStringContainsString('"semantic_overrides": {}', $json);
    $h1 = array_values(array_filter($data['styles'], static fn($s) => $s['id'] === 'h1'))[0];
    $this->assertSame('roboto', $h1['font']);
    $this->assertSame(700, $h1['font_weight']);
    $this->assertSame('3rem', $h1['size_desktop']);
    $this->assertSame([400, 600, 700], $data['fonts'][0]['font_weights']);
    $this->assertSame([], $this->exchange->validate($data));
  }

  /**
   * Export, change the site, import: the data is identical again.
   */
  public function testRoundTrip(): void {
    $original = $this->snapshot();
    $file = $this->decoded();

    MeckTypeStyle::load('h2')->set('size_desktop', '2.25rem')->save();
    MeckFont::load('lato')->set('font_weights', [300, 400])->save();
    $this->config('meck_typography.settings')->set('semantic_overrides', ['--meck-type-body-size' => '1.125rem'])->save();
    MeckTypeStyle::create(['id' => 'kicker', 'label' => 'Kicker', 'element' => 'custom', 'font' => 'roboto'])->save();
    $changed = $this->snapshot();

    $diff = $this->exchange->diff($file);
    $this->assertSame($changed, $this->snapshot());
    $styles = array_column($diff['sections']['styles'], 'status', 'id');
    $this->assertSame(TypographyExchange::CHANGE, $styles['h2']);
    $this->assertSame(TypographyExchange::SAME, $styles['h1']);
    $this->assertSame(TypographyExchange::KEEP, $styles['kicker']);
    $fonts = array_column($diff['sections']['fonts'], 'fields', 'id');
    $this->assertSame(['font_weights'], $fonts['lato']);
    $this->assertSame(['semantic_overrides'], $diff['settings']['fields']);
    $this->assertSame(['add' => 0, 'change' => 3, 'same' => 35, 'keep' => 1, 'remove' => 0], $diff['counts']);

    $this->exchange->apply($file);
    $this->assertNotNull(MeckTypeStyle::load('kicker'));
    $after = $this->snapshot();
    $after['styles'] = array_values(array_filter($after['styles'], static fn($s) => $s['id'] !== 'kicker'));
    $this->assertSame($original, $after);

    $this->exchange->apply($file, TRUE);
    $this->assertNull(MeckTypeStyle::load('kicker'));
    $this->assertSame($original, $this->snapshot());
    $this->assertFalse($this->exchange->hasChanges($this->exchange->diff($file)));
  }

  /**
   * A schema_version 1 file without load_fonts keeps the site's value.
   */
  public function testLoadFontsSetting(): void {
    $file = $this->decoded();
    $this->assertTrue($file['settings']['load_fonts']);
    $old = $this->changed($file, [[['settings', 'load_fonts'], self::DROP]]);
    $this->config('meck_typography.settings')->set('load_fonts', FALSE)->save();
    $this->assertSame([], $this->exchange->validate($old));
    $this->assertSame(TypographyExchange::SAME, $this->exchange->diff($old)['settings']['status']);
    $this->exchange->apply($old);
    $this->assertFalse($this->config('meck_typography.settings')->get('load_fonts'));
    $diff = $this->exchange->diff($file);
    $this->assertSame(['load_fonts'], $diff['settings']['fields']);
    $this->exchange->apply($file);
    $this->assertTrue($this->config('meck_typography.settings')->get('load_fonts'));
  }

  /**
   * Bad files are refused with clear messages and change nothing.
   */
  public function testInvalidFiles(): void {
    $before = $this->snapshot();
    [, $errors] = $this->exchange->parse('not json');
    $this->assertStringContainsString('not valid JSON', $errors[0]);
    $good = $this->decoded();
    $cases = [
      'colors file' => [[[['schema'], 'meck_colors.export']], 'not a MeckNC Typography export'],
      'newer schema' => [[[['schema_version'], 9]], 'newer version'],
      'missing font' => [[[['styles', 0, 'font'], 'comic_sans']], 'font "comic_sans" is not in the file'],
      'px size' => [[[['styles', 0, 'size_desktop'], '24px']], 'must be a rem value'],
      'bad color' => [[[['styles', 0, 'color'], 'purple']], '"color" must be empty or a hex color'],
      'css injection' => [[[['fonts', 0, 'stack'], 'Roboto; } body { display: none']], 'not allowed in CSS values'],
      'bad machine name' => [[[['styles', 0, 'id'], 'H1-Style']], '"id" must be a machine name'],
      'string weight' => [[[['styles', 0, 'font_weight'], '700']], 'must be a whole number'],
      'bad override name' => [
        [[['settings', 'semantic_overrides'], ['body-size' => '1rem']]],
        'must be a custom property name',
      ],
      'unknown field' => [[[['fonts', 0, 'size'], 'x']], 'unknown field "size"'],
      'unsafe google family' => [[[['fonts', 0, 'google_family'], 'Roboto&family=X']], 'Google Fonts family name'],
      'load_fonts not bool' => [[[['settings', 'load_fonts'], 'yes']], 'must be true or false'],
    ];
    foreach ($cases as $name => [$changes, $expected]) {
      $data = $this->changed($good, $changes);
      $errors = $this->exchange->validate($data);
      $this->assertStringContainsString($expected, implode(' | ', $errors), $name);
      try {
        $this->exchange->apply($data, TRUE);
        $this->fail("$name: apply() accepted an invalid file.");
      }
      catch (\InvalidArgumentException) {
        // Expected.
      }
      $this->assertSame($before, $this->snapshot(), "$name changed the site.");
    }
    // With remove on, a style may not keep pointing at a font that would go.
    $data = $good;
    $data['fonts'] = array_values(array_filter($data['fonts'], static fn($f) => $f['id'] !== 'roboto'));
    $this->assertSame([], $this->exchange->validate($data));
    $this->assertStringContainsString('font "roboto" is not in the file', implode(' ', $this->exchange->validate($data, TRUE)));
  }

  /**
   * Type errors show the bad value in plain quotes, not &quot; (1.0.4).
   */
  public function testTypeErrorsAreNotDoubleEscaped(): void {
    foreach ([['settings', 'load_fonts'], ['styles', 0, 'hidden']] as $path) {
      $errors = $this->exchange->validate($this->changed($this->decoded(), [[$path, 'yes']]));
      $text = implode(' ', $errors);
      $this->assertStringContainsString('must be true or false, not "yes".', $text, implode('/', $path));
      $this->assertStringNotContainsString('&quot;', $text, implode('/', $path));
      $this->assertStringNotContainsString('&amp;', $text, implode('/', $path));
    }
    // A field name with markup characters is plain text too (escaped once
    // by whoever prints it).
    $errors = $this->exchange->validate($this->changed($this->decoded(), [[['fonts', 0, 'a<b>&c'], 'x']]));
    $this->assertStringContainsString('unknown field "a<b>&c"', implode(' ', $errors));
  }

}
