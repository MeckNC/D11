<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_tabs\Unit;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\meck_tabs\TabsContent;
use Drupal\meck_tabs\TabsData;
use Drupal\meck_tabs\TabsIcons;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Data rules: 2-6 tabs, link names, default tab, ?tab=, refs, icons.
 *
 * @group meck_tabs
 */
#[Group('meck_tabs')]
class TabsDataTest extends UnitTestCase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    \Drupal::unsetContainer();
    $container = new ContainerBuilder();
    $container->set('string_translation', $this->getStringTranslationStub());
    \Drupal::setContainer($container);
  }

  /**
   * A tab.
   */
  protected function tab(string $label, array $extra = []): array {
    return $extra + ['label' => $label, 'items' => ['views:news:block_1']];
  }

  /**
   * Defaults: H2, Swipe, teal heading, teal accent (1.2.0).
   */
  public function testDefaults(): void {
    $d = TabsData::defaults();
    $this->assertSame('2', $d['heading_level']);
    $this->assertSame('swipe', $d['phone_mode']);
    $this->assertSame('county_2020/teal', $d['selected_color']);
    $this->assertSame('county_2020/teal', $d['underline_color']);
    $this->assertSame('county_2020/teal', $d['accent_color']);
    $this->assertSame('', $d['accent_color_legacy']);
    // 1.2.0: tabs have an optional color, '' by default.
    $this->assertSame('', TabsData::emptyTab()['color']);
    $n = TabsData::normalize(['tabs' => [
      ['label' => 'A', 'items' => ['views:news:block_1']],
      ['label' => 'B', 'color' => 'county_2027/green', 'items' => ['views:news:block_1']],
      ['label' => 'C', 'color' => 'not a ref', 'items' => ['views:news:block_1']],
    ]]);
    $this->assertSame(['', 'county_2027/green', ''], array_column($n['tabs'], 'color'));
  }

  /**
   * Link names: made from labels, kept unique, typed ones kept when valid.
   */
  public function testSlugs(): void {
    $this->assertSame('get-help', TabsData::slugify('Get Help'));
    $this->assertSame('parks-and-recreation', TabsData::slugify('Parks & Recreation'));
    $this->assertSame('tab', TabsData::slugify('***'));
    $d = TabsData::normalize(['tabs' => [
      $this->tab('News'),
      $this->tab('News'),
      $this->tab('Events', ['slug' => 'whats-on']),
      $this->tab('Bad', ['slug' => 'Bad Slug!']),
    ],
    ]);
    $this->assertSame(['news', 'news-2', 'whats-on', 'bad'], array_column($d['tabs'], 'slug'));
  }

  /**
   * At most 6 tabs and 4 items; empty labels dropped; unknown icons dropped.
   */
  public function testLimits(): void {
    $tabs = [];
    for ($i = 1; $i <= 8; $i++) {
      $tabs[] = $this->tab('Tab ' . $i, ['icon' => $i === 1 ? 'news' : 'nope']);
    }
    array_splice($tabs, 1, 0, [['label' => '', 'items' => ['views:x:y']]]);
    $tabs[0]['items'] = [
      'views:a:b',
      'views:a:b',
      'views:c:d',
      'block:x',
      'block_content:00000000-0000-0000-0000-000000000000',
      'views:e:f',
      'not a ref',
    ];
    $d = TabsData::normalize(['tabs' => $tabs]);
    $this->assertCount(TabsData::MAX_TABS, $d['tabs']);
    $this->assertSame('Tab 1', $d['tabs'][0]['label']);
    $this->assertSame('Tab 2', $d['tabs'][1]['label']);
    $this->assertSame(['views:a:b', 'views:c:d', 'block:x', 'block_content:00000000-0000-0000-0000-000000000000'], $d['tabs'][0]['items']);
    // A 1.0.0 built-in id maps to its Font Awesome icon (1.1.0).
    $this->assertSame('newspaper', $d['tabs'][0]['icon']);
    $this->assertSame('news', $d['tabs'][0]['icon_legacy']);
    $this->assertSame('', $d['tabs'][1]['icon']);
  }

  /**
   * Default tab falls back to the first; ?tab= opens a named tab only.
   */
  public function testDefaultAndDeepLink(): void {
    $d = TabsData::normalize(['tabs' => [$this->tab('News'), $this->tab('Events')], 'default_tab' => 'events']);
    $this->assertSame('events', $d['default_tab']);
    $this->assertSame('events', TabsData::openSlug($d, NULL));
    $this->assertSame('news', TabsData::openSlug($d, 'news'));
    $this->assertSame('news', TabsData::openSlug($d, ' NEWS '));
    $this->assertSame('events', TabsData::openSlug($d, 'missing'));
    $this->assertSame('events', TabsData::openSlug($d, ''));
    $d = TabsData::normalize(['tabs' => [$this->tab('News'), $this->tab('Events')], 'default_tab' => 'gone']);
    $this->assertSame('news', $d['default_tab']);
  }

  /**
   * Enums and heading level are validated.
   */
  public function testEnums(): void {
    $d = TabsData::normalize(['heading_level' => '7', 'phone_mode' => 'grid', 'selected_color' => 'nope']);
    $this->assertSame('2', $d['heading_level']);
    $this->assertSame('swipe', $d['phone_mode']);
    $this->assertSame('county_2020/teal', $d['selected_color']);
    $d = TabsData::normalize(['heading_level' => '4', 'phone_mode' => 'stack']);
    $this->assertSame('4', $d['heading_level']);
    $this->assertSame('', $d['heading_display']);
    $this->assertSame('hidden', TabsData::normalize(['heading_display' => 'hidden'])['heading_display']);
    $this->assertSame('3', TabsData::normalize(['heading_display' => 3])['heading_display']);
    $this->assertSame('', TabsData::normalize(['heading_display' => 'h9'])['heading_display']);
    $this->assertSame('stack', $d['phone_mode']);
    $this->assertSame([], array_diff_key($d, TabsData::defaults()));
  }

  /**
   * Content references: only the three kinds of existing components.
   */
  public function testRefs(): void {
    $this->assertTrue(TabsContent::isRef('views:news:block_1'));
    $this->assertTrue(TabsContent::isRef('block_content:3f2504e0-4f89-11d3-9a0c-0305e82c3301'));
    $this->assertTrue(TabsContent::isRef('block:meck_project_status'));
    $this->assertFalse(TabsContent::isRef('node:12'));
    $this->assertFalse(TabsContent::isRef('views:news'));
    $this->assertFalse(TabsContent::isRef('block_content:12'));
    $this->assertFalse(TabsContent::isRef('<script>'));
    $this->assertTrue(TabsContent::isTabsPlugin('meck_tabs'));
    $this->assertFalse(TabsContent::isTabsPlugin('meck_tabs_other'));
  }

  /**
   * Version 1.1.0: 1.0.0 built-in icon ids map to Font Awesome; id kept.
   */
  public function testIcons(): void {
    $this->assertCount(16, TabsIcons::LEGACY);
    $old = ['label' => 'News', 'icon' => 'news', 'items' => ['block:x']];
    $new = TabsIcons::upgradeTab($old);
    $this->assertSame(['newspaper', 'solid', 'news'], [$new['icon'], $new['icon_style'], $new['icon_legacy']]);
    $this->assertSame('', TabsIcons::upgradeTab(['icon' => ''])['icon']);
    $this->assertSame('', TabsIcons::upgradeTab(['icon' => 'unknown-old'])['icon']);
    $this->assertSame('unknown-old', TabsIcons::upgradeTab(['icon' => 'unknown-old'])['icon_legacy']);
    // 1.1.0 values are left alone.
    $cur = ['icon' => 'phone', 'icon_style' => 'regular'];
    $this->assertSame($cur, TabsIcons::upgradeTab($cur));
    // normalize() reads both forms.
    $pay = [
      'label' => 'Pay',
      'icon' => 'credit-card',
      'icon_style' => 'regular',
      'items' => ['block:x'],
    ];
    $d = TabsData::normalize(['tabs' => [$old, $pay]]);
    $this->assertSame(['newspaper', 'credit-card'], array_column($d['tabs'], 'icon'));
    $this->assertSame(['solid', 'regular'], array_column($d['tabs'], 'icon_style'));
    $this->assertSame(['news', ''], array_column($d['tabs'], 'icon_legacy'));
    $this->assertFalse(TabsIcons::isValidName('<img src=x>'));
  }

}
