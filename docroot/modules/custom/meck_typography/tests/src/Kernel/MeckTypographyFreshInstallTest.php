<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_typography\Kernel;

use Drupal\Core\Config\FileStorage;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_typography\Entity\MeckFont;
use Drupal\meck_typography\Entity\MeckTypeStyle;
use PHPUnit\Framework\Attributes\Group;

/**
 * A fresh install (as after an IDE reset) preloads every value.
 *
 * Installs the module with the module installer (real hook_install, no
 * config:import, nothing entered on the admin pages) and compares every
 * value in config/install with the active config.
 *
 * @group meck_typography
 */
#[Group('meck_typography')]
class MeckTypographyFreshInstallTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system']);
    $this->container->get('module_installer')->install(['meck_typography']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * Every font, style and setting is in place with its seeded value.
   */
  public function testFreshInstallPreloadsEverything(): void {
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('meck_component_base'));
    $this->assertCount(4, MeckFont::loadMultiple());
    $this->assertCount(34, MeckTypeStyle::loadMultiple());
    $this->assertSame(['lato', 'merriweather', 'roboto', 'roboto_mono'], array_keys(MeckFont::loadMultiple()));

    $path = \Drupal::service('extension.list.module')->getPath('meck_typography') . '/config/install';
    $seed = new FileStorage($path);
    $names = $seed->listAll();
    $this->assertCount(39, $names, '4 fonts + 34 styles + settings');
    $active = \Drupal::configFactory();
    foreach ($names as $name) {
      $expected = $seed->read($name);
      $actual = $active->get($name)->getRawData();
      unset($actual['uuid'], $actual['_core']);
      ksort($expected);
      ksort($actual);
      $this->assertEquals($expected, $actual, $name . ' matches config/install');
    }

    // Settings: tokens attached, no site overrides.
    $settings = $active->get('meck_typography.settings');
    $this->assertTrue((bool) $settings->get('attach_tokens'));
    $this->assertSame([], (array) $settings->get('semantic_overrides'));

    // Key values (1.0.11 Round 1 seeds).
    $h1 = MeckTypeStyle::load('h1');
    $this->assertSame('roboto', $h1->getFontId());
    $this->assertSame('3rem', $h1->getSizeDesktop());
    $this->assertSame('1.208', $h1->getLineHeightDesktop());
    // 1.1.5: H6 is 1rem in the one heading scale.
    $this->assertSame('1rem', MeckTypeStyle::load('h6')->getSizeDesktop());
    $this->assertSame('1.125rem', MeckTypeStyle::load('paragraph')->getSizeDesktop());
    $this->assertSame(600, MeckTypeStyle::load('paragraph_semibold')->getFontWeight());

    // hook_install() wrote the tokens stylesheet.
    $uri = \Drupal::service('meck_typography.typography')->cssUri();
    $this->assertNotNull($uri);
    $this->assertFileExists($uri);
    $this->assertStringContainsString('--meck-type-h1-size', (string) file_get_contents($uri));
  }

}
