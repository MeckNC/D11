<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_colors\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_colors\Entity\MeckColor;
use Drupal\meck_colors\Exchange\ColorsExchange;
use PHPUnit\Framework\Attributes\Group;

/**
 * JSON export and import: round trip, invalid files, preview, no deletes.
 *
 * @group meck_colors
 */
#[Group('meck_colors')]
class MeckColorsExchangeTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'meck_component_base', 'meck_colors'];

  /**
   * The exchange service.
   *
   * @var \Drupal\meck_colors\Exchange\ColorsExchange
   */
  protected ColorsExchange $exchange;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system', 'meck_colors']);
    $this->exchange = $this->container->get('meck_colors.exchange');
  }

  /**
   * The export without the date (which changes every second).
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
    $this->assertSame('meck_colors.export', $data['schema']);
    $this->assertSame(1, $data['schema_version']);
    $this->assertSame('meck_colors', $data['module']);
    // The export names the module's own version, whatever it is now.
    $this->assertSame(\Drupal::service('extension.list.module')->getExtensionInfo('meck_colors')['version'], $data['module_version']);
    $this->assertMatchesRegularExpression('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d[+-]\d\d:\d\d$/', $data['exported']);
    $this->assertCount(3, $data['groups']);
    $this->assertCount(46, $data['colors']);
    $this->assertSame(['default_group' => 'county_2027', 'semantic_overrides' => []], $data['settings']);
    // Empty maps are JSON objects, not lists.
    $this->assertStringContainsString('"semantic_overrides": {}', $json);
    $teal = array_values(array_filter($data['colors'], static fn($c) => $c['id'] === 'county_2027__teal'))[0];
    $this->assertSame('#337687', $teal['hex']);
    $this->assertCount(6, $teal['shades']['dark']);
    $this->assertCount(6, $teal['shades']['light']);
    $group = $data['groups'][0];
    $this->assertSame('county_2027', $group['id']);
    $this->assertSame('teal', $group['semantic']['primary']);
    $this->assertSame([], $this->exchange->validate($data));
  }

  /**
   * Export, change the site, import: the data is identical again.
   */
  public function testRoundTrip(): void {
    $original = $this->snapshot();
    $file = $this->decoded();

    // Change the site after the export.
    $teal = MeckColor::load('county_2027__teal');
    $teal->set('hex', '#2F6F80')->save();
    MeckColor::load('county_2027__navy')->set('hidden', TRUE)->save();
    $this->config('meck_colors.settings')->set('default_group', 'park_and_rec')->set('semantic_overrides', ['primary' => 'amber'])->save();
    MeckColor::create([
      'id' => 'county_2027__harbor',
      'label' => 'Harbor',
      'group' => 'county_2027',
      'color_key' => 'harbor',
      'hex' => '#245F6E',
    ])->save();
    $changed = $this->snapshot();

    // Preview: nothing is written.
    $diff = $this->exchange->diff($file);
    $this->assertSame($changed, $this->snapshot());
    $status = array_column($diff['sections']['colors'], 'status', 'id');
    $this->assertSame(ColorsExchange::CHANGE, $status['county_2027__teal']);
    $this->assertSame(ColorsExchange::CHANGE, $status['county_2027__navy']);
    $this->assertSame(ColorsExchange::SAME, $status['county_2027__gold']);
    $this->assertSame(ColorsExchange::KEEP, $status['county_2027__harbor']);
    $this->assertSame(['default_group', 'semantic_overrides'], $diff['settings']['fields']);
    $fields = array_column($diff['sections']['colors'], 'fields', 'id');
    $this->assertContains('hex', $fields['county_2027__teal']);
    $this->assertSame(['add' => 0, 'change' => 3, 'same' => 47, 'keep' => 1, 'remove' => 0], $diff['counts']);

    // Apply without removal: everything back, the extra color kept.
    $this->exchange->apply($file);
    $after = $this->snapshot();
    $this->assertNotNull(MeckColor::load('county_2027__harbor'));
    $after['colors'] = array_values(array_filter($after['colors'], static fn($c) => $c['id'] !== 'county_2027__harbor'));
    $this->assertSame($original, $after);
    $this->assertSame('#337687', $this->container->get('meck_colors.palette')->hex('county_2027/teal'));

    // Apply with removal (opt in): identical to the export.
    $diff = $this->exchange->diff($file, TRUE);
    $this->assertSame(['add' => 0, 'change' => 0, 'same' => 49, 'keep' => 0, 'remove' => 1], $diff['counts']);
    $this->exchange->apply($file, TRUE);
    $this->assertNull(MeckColor::load('county_2027__harbor'));
    $this->assertSame($original, $this->snapshot());

    // The same file again changes nothing.
    $this->assertFalse($this->exchange->hasChanges($this->exchange->diff($file)));
  }

  /**
   * Import onto a site that lacks a group and colors: they are added.
   */
  public function testAddsMissingItems(): void {
    $file = $this->decoded();
    $original = $this->snapshot();
    foreach (MeckColor::loadMultiple() as $color) {
      if ($color->get('group') === 'park_and_rec') {
        $color->delete();
      }
    }
    \Drupal::entityTypeManager()->getStorage('meck_color_group')->load('park_and_rec')->delete();
    $diff = $this->exchange->diff($file);
    $this->assertSame(14, $diff['counts']['add']);
    $this->exchange->apply($file);
    $this->assertSame($original, $this->snapshot());
  }

  /**
   * Bad files are refused with clear messages and change nothing.
   */
  public function testInvalidFiles(): void {
    $before = $this->snapshot();
    [, $errors] = $this->exchange->parse('{"schema": "meck_colors.export",');
    $this->assertStringContainsString('not valid JSON', $errors[0]);
    [, $errors] = $this->exchange->parse('[1, 2]');
    $this->assertStringContainsString('one JSON object', $errors[0]);
    [, $errors] = $this->exchange->parse('');
    $this->assertStringContainsString('empty', $errors[0]);

    $good = $this->decoded();
    $cases = [
      'wrong schema' => [[[['schema'], 'meck_typography.export']], 'not a MeckNC Colors export'],
      'newer schema' => [[[['schema_version'], 2]], 'newer version'],
      'missing list' => [[[['colors'], self::DROP]], 'The "colors" list is missing'],
      'unknown key' => [[[['extra'], 1]], 'Unknown top-level key "extra"'],
      'bad hex' => [[[['colors', 0, 'hex'], '#12345G']], '"hex" must be a 6-digit hex color'],
      'bad shade' => [[[['colors', 0, 'shades', 'dark', 2], 'blue']], 'shade dark-3 must be a hex color'],
      'short shades' => [[[['colors', 0, 'shades', 'light'], ['#FFFFFF']]], 'must list 6 colors or none'],
      'bad machine name' => [[[['colors', 0, 'id'], 'County 2027 Navy']], '"id" must be a machine name'],
      'id does not match' => [[[['colors', 0, 'color_key'], 'other']], 'the id must be "group__color_key"'],
      'duplicate id' => [[[['colors', 46], $good['colors'][0]]], 'listed twice'],
      'unknown group' => [
        [[['colors', 0, 'id'], 'nowhere__navy'], [['colors', 0, 'group'], 'nowhere']],
        'group "nowhere" is not in the file or on this site',
      ],
      'wrong type' => [[[['groups', 0, 'shades'], 'yes']], 'must be true or false'],
      'unknown field' => [[[['groups', 0, 'colour'], 'x']], 'unknown field "colour"'],
      'bad semantic ref' => [[[['groups', 0, 'semantic', 'primary'], 'no_such_color']], 'semantic "primary"'],
      'bad default group' => [[[['settings', 'default_group'], 'nowhere']], '"default_group" "nowhere"'],
      'missing label' => [[[['groups', 1, 'label'], self::DROP]], '"label" is required'],
    ];
    foreach ($cases as $name => [$changes, $expected]) {
      $data = $this->changed($good, $changes);
      $errors = $this->exchange->validate($data);
      $this->assertNotEmpty($errors, $name);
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
  }

  /**
   * Type errors show the bad value in plain quotes, not &quot; (1.0.4).
   */
  public function testTypeErrorsAreNotDoubleEscaped(): void {
    foreach ([['groups', 0, 'shades'], ['colors', 0, 'hidden']] as $path) {
      $errors = $this->exchange->validate($this->changed($this->decoded(), [[$path, 'yes']]));
      $text = implode(' ', $errors);
      $this->assertStringContainsString('must be true or false, not "yes".', $text, implode('/', $path));
      $this->assertStringNotContainsString('&quot;', $text, implode('/', $path));
      $this->assertStringNotContainsString('&amp;', $text, implode('/', $path));
    }
    // A field name with markup characters is plain text too (escaped once
    // by whoever prints it).
    $errors = $this->exchange->validate($this->changed($this->decoded(), [[['groups', 0, 'a<b>&c'], 'x']]));
    $this->assertStringContainsString('unknown field "a<b>&c"', implode(' ', $errors));
  }

}
