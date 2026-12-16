<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_regions\Kernel;

use Drupal\block\Entity\Block;
use Drupal\Core\Template\Attribute;
use Drupal\Core\Url;
use Drupal\KernelTests\KernelTestBase;
use Drupal\system\Entity\Menu;

/**
 * The department menu is placed in the meck_uswds header once.
 *
 * @group meck_regions
 */
final class DeptNavBlockKernelTest extends KernelTestBase {

  protected static $modules = ['system', 'user', 'text', 'filter', 'taxonomy', 'block', 'meck_colors', 'meck_regions', 'components', 'config_split', 'meck_component_base', 'meck_typography', 'meck_buttons', 'meck_fontawesome'];

  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['meck_regions']);
    Menu::create(['id' => 'site-navigation', 'label' => 'Site navigation'])->save();
    \Drupal::moduleHandler()->loadInclude('meck_regions', 'install');
  }

  public function testPlacedOnceWithTheTheme(): void {
    // No theme: nothing placed.
    $this->assertFalse(meck_regions_place_dept_nav_block());
    $this->container->get('theme_installer')->install(['meck_uswds']);
    // Installing the theme places it (hook_themes_installed).
    $block = Block::load('meck_uswds_site_navigation');
    $this->assertNotNull($block);
    $this->assertSame('header_dept_nav', $block->getRegion());
    $this->assertSame('system_menu_block:site-navigation', $block->getPluginId());
    $this->assertTrue((bool) $block->get('settings')['expand_all_items']);
    // Running the update again changes nothing.
    $this->assertStringContainsString('already', meck_regions_update_10007());
    $this->assertCount(1, \Drupal::entityTypeManager()->getStorage('block')->loadByProperties(['plugin' => 'system_menu_block:site-navigation']));
  }

  /**
   * Every menu level prints, and a parent's own page is in its list.
   */
  public function testEveryLevelPrints(): void {
    $this->container->get('theme_installer')->install(['meck_uswds']);
    $this->container->get('theme.manager')->setActiveTheme($this->container->get('theme.initialization')->initTheme('meck_uswds'));
    $item = static fn(string $title, string $url, array $below = []): array => [
      'title' => $title,
      'url' => Url::fromUri($url),
      'below' => $below,
      'attributes' => new Attribute(),
      'in_active_trail' => FALSE,
      'is_expanded' => $below !== [],
      'is_collapsed' => FALSE,
      'original_link' => NULL,
    ];
    $build = [
      '#theme' => 'menu__site_navigation',
      '#menu_name' => 'site-navigation',
      '#items' => [
        $item('Contact', 'base:contact'),
        $item('Things to Do', 'base:activities', [
          $item('Athletics', 'base:athletics', [
            $item('Adult Leagues', 'base:adult-leagues', [
              $item('Softball', 'base:softball'),
            ]),
            $item('Youth Leagues', 'base:youth-leagues'),
          ]),
          $item('Group Only', 'route:<nolink>', [
            $item('Inside Group', 'base:inside-group'),
          ]),
          $item('Volunteer', 'base:volunteer'),
        ]),
      ],
    ];
    $html = (string) $this->container->get('renderer')->renderInIsolation($build);
    // Second, third and fourth level links.
    foreach (['athletics', 'adult-leagues', 'softball', 'youth-leagues', 'inside-group', 'volunteer'] as $path) {
      $this->assertMatchesRegularExpression('~<a href="[^"]*/' . $path . '"~', $html);
    }
    // Each link with pages under it is a button that opens its own list, with
    // its own page first. A menu item without a page has no link.
    $this->assertMatchesRegularExpression('~<button[^>]+data-meck-dept-parent>\s*<span>Things to Do</span>~', $html);
    $this->assertMatchesRegularExpression('~<ul class="meck-dept-mega__sub"[^>]*data-meck-level="2"[^>]*>\s*<li>\s*<a href="[^"]*/activities"[^>]*>Things to Do</a>~', $html);
    $this->assertMatchesRegularExpression('~<ul class="meck-dept-mega__sub"[^>]*data-meck-level="3"[^>]*>\s*<li>\s*<a href="[^"]*/athletics"[^>]*>Athletics</a>~', $html);
    $this->assertMatchesRegularExpression('~<ul class="meck-dept-mega__sub"[^>]*data-meck-level="4"[^>]*>\s*<li>\s*<a href="[^"]*/adult-leagues"[^>]*>Adult Leagues</a>~', $html);
    $this->assertMatchesRegularExpression('~<button[^>]+data-meck-dept-parent>\s*<span>Group Only</span>~', $html);
    // Every button controls one list, and no ID is used twice.
    preg_match_all('~<button[^>]+aria-controls="([^"]+)"[^>]*data-meck-dept-parent>~', $html, $buttons);
    $this->assertCount(4, $buttons[1]);
    $this->assertSame($buttons[1], array_unique($buttons[1]));
    foreach ($buttons[1] as $id) {
      $this->assertSame(1, substr_count($html, 'id="' . $id . '"'));
    }
    // Four levels are columns, so nothing is indented.
    $this->assertStringNotContainsString('meck-dept-mega__deep', $html);
  }

}
