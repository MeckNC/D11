<?php

declare(strict_types=1);

namespace Drupal\Tests\tournament_bracket\Kernel;

use Drupal\block\Entity\Block;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_colors\Entity\MeckColor;
use Drupal\meck_component_base\ComponentColors;
use Drupal\tournament_bracket\BracketRenderer;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tournament Bracket: MeckNC Colors defaults, picker and saved-value update.
 *
 * Installs the module fresh (as after an IDE reset) and checks every
 * component color default, the palette it depends on, the read-time
 * mapping and the post update.
 *
 * @group tournament_bracket
 */
#[Group('tournament_bracket')]
class TournamentBracketColorsTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'block'];

  /**
   * Installs the module the way drush en does.
   */
  protected function installModule(): void {
    $this->installConfig(['system']);
    $this->installEntitySchema('user');
    $this->container->get('theme_installer')->install(['stark']);
    $this->config('system.theme')->set('default', 'stark')->save();
    $this->container->get('module_installer')->install(['tournament_bracket']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * A fresh install brings the palette and every color default.
   */
  public function testFreshInstallDefaults(): void {
    $this->installModule();
    $this->assertTrue($this->container->get('module_handler')->moduleExists('meck_colors'));
    $this->assertTrue(ComponentColors::available());
    $this->assertCount(46, MeckColor::loadMultiple());
    $this->assertCount(14, $this->container->get('meck_colors.palette')->colors('county_2020'));
    $config = $this->container->get('plugin.manager.block')->createInstance('tournament_bracket')->getConfiguration();
    foreach (['accent' => 'primary-color-poppy-red', 'heading_highlight' => ''] as $key => $value) {
      $this->assertSame($value, $config[$key], $key);
    }
  }

  /**
   * Old and new saved values give the same markup key.
   */
  public function testReadTimeMapping(): void {
    $this->installModule();
    foreach ([
      ['poppy', 'poppy'],
      ['primary-color-poppy-red', 'poppy'],
      ['county_2020/poppy_red', 'poppy'],
      ['gold', 'gold'],
      ['secondary-color-gold', 'gold'],
      ['logo-blue', 'logo-blue'],
      ['bogus', 'poppy'],
    ] as [$value, $key]) {
      $this->assertSame($key, BracketRenderer::accentKey($value), (string) $value);
    }
  }

  /**
   * The post update rewrites saved own names and leaves the rest.
   */
  public function testPostUpdate(): void {
    $this->installModule();
    $rows = [
      ['heading_highlight' => 'primary-color-teal', 'accent' => 'poppy'],
      ['heading_highlight' => 'primary-color-teal', 'accent' => 'teal'],
      ['heading_highlight' => 'primary-color-teal', 'accent' => 'gold'],
      ['heading_highlight' => 'primary-color-teal', 'accent' => 'purple'],
      ['heading_highlight' => 'primary-color-teal', 'accent' => 'logo-blue'],
    ];
    $expected = [
      ['heading_highlight' => 'primary-color-teal', 'accent' => 'primary-color-poppy-red'],
      ['heading_highlight' => 'primary-color-teal', 'accent' => 'primary-color-teal'],
      ['heading_highlight' => 'primary-color-teal', 'accent' => 'secondary-color-gold'],
      ['heading_highlight' => 'primary-color-teal', 'accent' => 'primary-color-purple'],
      ['heading_highlight' => 'primary-color-teal', 'accent' => 'secondary-color-logo-blue'],
    ];
    foreach ($rows as $i => $values) {
      $settings = ['label' => 'Test ' . $i, 'label_display' => '0', 'provider' => 'tournament_bracket'];
      $settings += $values;
      Block::create([
        'id' => 'mci_' . $i,
        'theme' => 'stark',
        'region' => 'content',
        'plugin' => 'tournament_bracket',
        'settings' => $settings,
      ])->save();
    }
    $this->container->get('module_handler')->loadInclude('tournament_bracket', 'php', 'tournament_bracket.post_update');
    $sandbox = [];
    do {
      $message = tournament_bracket_post_update_palette_colors($sandbox);
    } while (isset($sandbox['#finished']) && $sandbox['#finished'] < 1);
    $this->assertStringContainsString('block layout block', (string) $message);
    foreach ($expected as $i => $values) {
      $settings = Block::load('mci_' . $i)->get('settings');
      foreach ($values as $key => $value) {
        $this->assertSame($value, $settings[$key], "block $i $key");
      }
    }
    // Running it again changes nothing.
    $sandbox = [];
    tournament_bracket_post_update_palette_colors($sandbox);
    foreach ($expected as $i => $values) {
      $settings = Block::load('mci_' . $i)->get('settings');
      foreach ($values as $key => $value) {
        $this->assertSame($value, $settings[$key], "block $i $key again");
      }
    }
  }

}
