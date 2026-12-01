<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_colors\Kernel;

use Drupal\Core\Config\FileStorage;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_colors\Entity\MeckColor;
use Drupal\meck_colors\Entity\MeckColorGroup;
use PHPUnit\Framework\Attributes\Group;

/**
 * A fresh install (as after an IDE reset) restores every value.
 *
 * Every group, color, shade, semantic role and setting comes from
 * config/install, so "drush en meck_colors -y" then "drush cr" needs
 * nothing re-entered.
 *
 * @group meck_colors
 */
#[Group('meck_colors')]
class MeckColorsFreshInstallTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * Installs the module the way drush en does.
   */
  public function testFreshInstallRestoresEverything(): void {
    $this->installConfig(['system']);
    $this->container->get('module_installer')->install(['meck_colors']);
    $this->container = \Drupal::getContainer();

    // Groups, colors and shades.
    $expected = [
      // Group => [colors, shades, shade source counts].
      'county_2027' => [19, 228],
      'park_and_rec' => [13, 156],
      'county_2020' => [14, 0],
    ];
    $groups = MeckColorGroup::loadMultiple();
    $this->assertSame(['county_2020', 'county_2027', 'park_and_rec'], array_keys($groups));
    $this->assertCount(46, MeckColor::loadMultiple());
    foreach ($expected as $gid => [$count, $shades]) {
      $colors = array_filter(MeckColor::loadMultiple(), fn($c) => $c->getGroupId() === $gid);
      $this->assertCount($count, $colors, $gid);
      $n = 0;
      foreach ($colors as $color) {
        $s = $color->getShades();
        $n += count($s['dark'] ?? []) + count($s['light'] ?? []);
        $this->assertFalse($color->isHidden(), $color->id());
      }
      $this->assertSame($shades, $n, "$gid shades");
      $this->assertNotEmpty($groups[$gid]->get('semantic'), "$gid semantic roles");
    }
    $this->assertSame(['*'], $groups['county_2027']->get('sites'));
    $this->assertTrue((bool) $groups['county_2027']->get('shades'));
    $this->assertFalse((bool) $groups['county_2020']->get('shades'));

    // Settings: site default group and no site overrides.
    $settings = $this->config('meck_colors.settings');
    $this->assertSame('county_2027', $settings->get('default_group'));
    $this->assertSame([], $settings->get('semantic_overrides'));
    $palette = $this->container->get('meck_colors.palette');
    $this->assertSame('county_2027', $palette->defaultGroupId());
    $this->assertSame([], $palette->siteOverrides());

    // Key values.
    $this->assertSame('#337687', $palette->hex('county_2027/teal'));
    $this->assertSame('#709FAB', $palette->hex('county_2027/teal:light-3'));
    $this->assertSame('#211746', $palette->hex('county_2020/purple'));
    $this->assertSame('#D93838', $palette->hex('county_2020/poppy_red_adjusted'));
    $this->assertSame('#333333', $palette->hex('county_2020/black'));
    $this->assertSame('#F5F5FA', $palette->hex('county_2020/faded_purple'));

    // Every config/install file is in active config, value for value.
    $source = new FileStorage($this->container->get('extension.list.module')->getPath('meck_colors') . '/config/install');
    $names = $source->listAll();
    // 46 colors, 3 groups, 6 gradient presets and the settings.
    $this->assertCount(56, $names);
    $this->assertCount(6, preg_grep('/^meck_colors\.gradient\./', $names));
    foreach ($names as $name) {
      $active = $this->config($name)->getRawData();
      unset($active['uuid'], $active['_core']);
      $file = $source->read($name);
      unset($file['uuid'], $file['_core']);
      ksort($active);
      ksort($file);
      $this->assertEquals($file, $active, $name);
    }

    // The token stylesheet is written.
    $uri = $palette->cssUri();
    $this->assertNotNull($uri);
    $css = file_get_contents($uri);
    $this->assertStringContainsString('--meck-county-2027-teal', $css);
    $this->assertStringContainsString('--meck-color-button-bg', $css);
  }

}
