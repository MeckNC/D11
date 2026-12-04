<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_typography\Unit;

use Drupal\meck_typography\EditorBarStyles;
use Drupal\Tests\UnitTestCase;

/**
 * The bar classes are allowed on <h2> in an HTML filter's list.
 *
 * @group meck_typography
 */
final class EditorBarStylesTest extends UnitTestCase {

  public function testAllowClasses(): void {
    $names = ['meck-bar-a', 'meck-bar-none'];
    $this->assertSame('<p> <h2 id class="text-align-left meck-bar-a meck-bar-none"> <h3 class="x">', EditorBarStyles::allowClasses('<p> <h2 id class="text-align-left meck-bar-old"> <h3 class="x">', $names));
    $this->assertSame('<p> <h2 id class="meck-bar-a meck-bar-none">', EditorBarStyles::allowClasses('<p> <h2 id>', $names));
    $this->assertSame('<p> <h2 class>', EditorBarStyles::allowClasses('<p> <h2 class>', $names));
    $this->assertSame('<p> <h2 class="meck-bar-a meck-bar-none">', EditorBarStyles::allowClasses('<p>', $names));
  }

}
