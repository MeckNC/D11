<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_ordinance_listing\Kernel;

use Drupal\meck_ordinance_listing\CardBar;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_component_base\ComponentColors;
use PHPUnit\Framework\Attributes\Group;

/**
 * Card top bar color picker (1.0.9, MeckNC Colors Addendum 17).
 *
 * The default (today's bar color) is never saved and prints nothing, so
 * blocks saved before 1.0.9 render the same. Other colors print the bar
 * variable with a same-hex fallback; under 3:1 on white is refused.
 *
 * @group meck_ordinance_listing
 */
#[Group('meck_ordinance_listing')]
class MeckOrdinanceListingCardBarTest extends KernelTestBase {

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
    \Drupal::service('module_installer')->install(['meck_colors', 'meck_component_base']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * Opens on today's color; the default is not saved.
   */
  public function testDefaultIsNotSaved(): void {
    $this->assertSame(CardBar::DEFAULT, CardBar::value(NULL));
    $this->assertSame(CardBar::DEFAULT, CardBar::value('unknown'));
    $this->assertNull(CardBar::toSave(''));
    $this->assertNull(CardBar::toSave(CardBar::DEFAULT));
    $this->assertNull(CardBar::toSave(ComponentColors::ref(CardBar::DEFAULT)));
    $this->assertSame('secondary-color-logo-blue', CardBar::toSave('secondary-color-logo-blue'));
    $element = CardBar::element('');
    $this->assertSame(CardBar::DEFAULT, ComponentColors::key($element['#default_value'] ?? '', 'accent', TRUE));
  }

  /**
   * The default prints nothing; another color a same-hex fallback.
   */
  public function testStyle(): void {
    $this->assertSame('', CardBar::style(NULL));
    $this->assertSame('', CardBar::style(CardBar::DEFAULT));
    $style = CardBar::style('secondary-color-logo-blue');
    $this->assertSame(CardBar::CSS_VAR . ': var(--meck-county-2020-logo-blue, #001e62)', $style);
  }

  /**
   * Under 3:1 against white is refused; the default never is.
   */
  public function testContrast(): void {
    $this->assertNull(CardBar::error(''));
    $this->assertNull(CardBar::error(CardBar::DEFAULT));
    $this->assertNull(CardBar::error('primary-color-purple'));
    foreach (['secondary-color-green', 'secondary-color-gold', 'secondary-color-blue', 'secondary-color-cool-gray'] as $low) {
      $error = (string) CardBar::error($low);
      $this->assertStringContainsString('#ffffff', $error, $low);
      $this->assertStringContainsString('3:1', $error, $low);
    }
  }

}
