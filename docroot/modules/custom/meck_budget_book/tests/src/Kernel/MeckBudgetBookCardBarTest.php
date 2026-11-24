<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_budget_book\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_budget_book\Builder;
use Drupal\meck_component_base\ButtonStyles;
use Drupal\meck_component_base\ComponentColors;
use PHPUnit\Framework\Attributes\Group;

/**
 * Stat card top bar color (1.7.4, MeckNC Colors Addendum 17).
 *
 * Empty (every site before 1.7.4): the cards rotate their bar colors
 * exactly as before. A chosen color is used on every card. 1.7.5
 * (Addendum 19): the rotation's gold and green are replaced by County 2027
 * Light orange and Green, which pass 3:1 on the white card.
 *
 * @group meck_budget_book
 */
#[Group('meck_budget_book')]
class MeckBudgetBookCardBarTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    \Drupal::service('module_installer')->install(['meck_budget_book']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * No setting: the same rotation as before; a setting: one color.
   */
  public function testRotationUnlessChosen(): void {
    $this->assertNull(\Drupal::config('meck_budget_book.settings')->get(Builder::CARD_BAR_KEY));
    for ($i = 0; $i < 12; $i++) {
      $this->assertSame($this->accents()[$i % count($this->accents())], Builder::cardBar($i));
    }
    \Drupal::configFactory()->getEditable('meck_budget_book.settings')->set(Builder::CARD_BAR_KEY, 'county_2020/logo_blue')->save();
    for ($i = 0; $i < 6; $i++) {
      $this->assertSame('secondary-color-logo-blue', Builder::cardBar($i));
    }
    \Drupal::configFactory()->getEditable('meck_budget_book.settings')->set(Builder::CARD_BAR_KEY, 'not-a-color')->save();
    $this->assertSame($this->accents()[0], Builder::cardBar(0));
  }

  /**
   * Every name the picker can save has a stat card class.
   */
  public function testEveryChoiceHasCssClass(): void {
    $css = file_get_contents(\Drupal::service('extension.list.module')->getPath('meck_budget_book') . '/components/stat-cards/stat-cards.css');
    foreach (Builder::CARD_BAR_NAMES as $name) {
      $this->assertArrayHasKey($name, ComponentColors::COLORS, $name);
      $this->assertStringContainsString($name, $css, $name);
    }
    foreach (Builder::EXTRA_BARS as $name => $bar) {
      $token = '--meck-' . str_replace(['_', '/'], '-', $bar['ref']);
      $rule = '.mbbsc__item--' . $name . ' { --mbbsc-accent: var(' . $token . ', ' . $bar['hex'] . '); }';
      $this->assertStringContainsString($rule, $css, $name);
      $this->assertSame(strtolower((string) ComponentColors::palette()->hex($bar['ref'])), $bar['hex'], 'Same-hex fallback.');
    }
    foreach ($this->accents() as $name) {
      $this->assertTrue(in_array($name, Builder::CARD_BAR_NAMES, TRUE) || isset(Builder::EXTRA_BARS[$name]), $name);
    }
  }

  /**
   * The rotation (a private constant of the Builder).
   */
  private function accents(): array {
    return (new \ReflectionClassConstant(Builder::class, 'ACCENTS'))->getValue();
  }

  /**
   * Every rotation color passes 3:1 on white (1.7.5), all distinct.
   */
  public function testRotationPassesContrast(): void {
    $hexes = [];
    foreach ($this->accents() as $name) {
      $hex = (string) Builder::barHex($name);
      $this->assertGreaterThanOrEqual(3.0, ButtonStyles::ratio($hex, '#ffffff'), $name);
      $hexes[] = $hex;
    }
    $this->assertSame(['#00768a', '#211746', '#ef3e3d', '#001e62', '#df663d', '#357320'], $hexes);
    $this->assertSame($hexes, array_values(array_unique($hexes)));
    foreach (Builder::REPLACED as $old => $new) {
      $this->assertLessThan(3.0, ButtonStyles::ratio((string) ComponentColors::hex($old), '#ffffff'), $old);
      $this->assertContains($new, $this->accents());
    }
  }

  /**
   * Gold or green read as their replacements; the post-update saves them.
   */
  public function testGoldAndGreenMove(): void {
    $this->assertSame('county-2027-light-orange', Builder::barKey('secondary-color-gold'));
    $this->assertSame('county-2027-light-orange', Builder::barKey('county_2020/gold'));
    $this->assertSame('county-2027-green', Builder::barKey('green'));
    $this->assertSame('county-2027-green', Builder::barKey('county_2027/green'));
    $this->assertSame('primary-color-teal', Builder::barKey('teal'));
    $this->assertSame('', Builder::barKey('not-a-color'));
    \Drupal::moduleHandler()->loadInclude('meck_budget_book', 'php', 'meck_budget_book.post_update');
    $settings = \Drupal::configFactory()->getEditable('meck_budget_book.settings');
    foreach ([
      'secondary-color-gold' => 'county-2027-light-orange',
      'gold' => 'county-2027-light-orange',
      'county_2020/green' => 'county-2027-green',
      'primary-color-teal' => 'primary-color-teal',
      'not-a-color' => 'not-a-color',
    ] as $old => $new) {
      $settings->set(Builder::CARD_BAR_KEY, $old)->save();
      meck_budget_book_post_update_stat_card_bar_colors();
      $this->assertSame($new, \Drupal::config('meck_budget_book.settings')->get(Builder::CARD_BAR_KEY), $old);
      meck_budget_book_post_update_stat_card_bar_colors();
      $this->assertSame($new, \Drupal::config('meck_budget_book.settings')->get(Builder::CARD_BAR_KEY), $old . ' (twice)');
    }
    $settings->set(Builder::CARD_BAR_KEY, 'county-2027-green')->save();
    $this->assertSame('county-2027-green', Builder::cardBar(3));
    $settings->set(Builder::CARD_BAR_KEY, '')->save();
    $this->assertStringContainsString('rotating colors', meck_budget_book_post_update_stat_card_bar_colors());
    $this->assertSame('', \Drupal::config('meck_budget_book.settings')->get(Builder::CARD_BAR_KEY));
  }

}
