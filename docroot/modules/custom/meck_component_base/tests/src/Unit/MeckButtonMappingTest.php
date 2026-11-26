<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_component_base\Unit;

use Drupal\meck_component_base\ButtonStyles;
use Drupal\Tests\UnitTestCase;

/**
 * Saved button style and color to Meck Button classes (1.6.0).
 *
 * @group meck_component_base
 */
class MeckButtonMappingTest extends UnitTestCase {

  /**
   * Styles: Primary is Solid, the others White; never usa-button.
   */
  public function testStyles(): void {
    $this->assertSame(['meck-button', 'meck-button--solid', 'meck-button--orange'], ButtonStyles::meck('primary', '')['classes']);
    $this->assertSame(['meck-button', 'meck-button--white', 'meck-button--orange'], ButtonStyles::meck('secondary', '')['classes']);
    $this->assertSame(['meck-button', 'meck-button--white', 'meck-button--orange'], ButtonStyles::meck('secondary_dark_bg', '')['classes']);
    $this->assertSame('meck-button--solid', ButtonStyles::meck('not-a-style', '')['classes'][1]);
    $this->assertSame('', ButtonStyles::meck('primary', '')['style']);
    $this->assertStringNotContainsString('usa-button', implode(' ', ButtonStyles::meck('secondary', 'primary-color-teal')['classes']));
  }

  /**
   * County color names and palette refs become the nearest tone.
   */
  public function testTones(): void {
    foreach ([
      '' => 'orange',
      'primary-color-purple' => 'purple',
      'primary-color-teal' => 'teal',
      'primary-color-poppy-red-adjusted' => 'red',
      'secondary-color-logo-blue' => 'navy',
      'secondary-color-blue' => 'blue',
      'secondary-color-gold' => 'gold',
      'secondary-color-green' => 'green',
      'text-color-adjusted-cool-gray' => 'grey',
      'county_2027/teal' => 'teal',
      'county_2027/light_turquoise' => 'teal',
      'county_2027/navy' => 'navy',
      'county_2027/light_orange' => 'orange',
      'park_and_rec/county_blue_600' => 'blue',
      'county_2020/lime_green' => 'green',
      'county_2027/something_else' => 'orange',
    ] as $color => $tone) {
      $this->assertSame($tone, ButtonStyles::tone($color), $color);
    }
  }

  /**
   * Without a Drupal container (or meck_buttons) build() keeps USWDS.
   */
  public function testFallbackWithoutMeckButtons(): void {
    $this->assertFalse(ButtonStyles::useMeckButtons());
    $this->assertSame('usa-button', ButtonStyles::build('primary', '', 'x')['classes'][0]);
  }

}
