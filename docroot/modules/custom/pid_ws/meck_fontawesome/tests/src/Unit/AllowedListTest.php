<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_fontawesome\Unit;

use Drupal\meck_fontawesome\AllowedList;
use Drupal\meck_fontawesome\Form\AllowedIconsForm;
use Drupal\meck_fontawesome\Icon;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Feed checks and name cleaning (no Drupal needed).
 *
 * @group meck_fontawesome
 */
#[Group('meck_fontawesome')]
final class AllowedListTest extends UnitTestCase {

  /**
   * A good feed is cleaned (unique, sorted); anything off rejects it all.
   */
  public function testValidateFeed(): void {
    $good = [
      'format' => AllowedList::FORMAT,
      'updated' => 5,
      'styles' => ['solid', 'regular', 'solid'],
      'icons' => ['phone', 'briefcase', 'phone'],
    ];
    $this->assertSame(['styles' => ['solid', 'regular'], 'icons' => ['briefcase', 'phone'], 'updated' => 5], AllowedList::validateFeed($good));
    $this->assertSame([], AllowedList::validateFeed(['format' => AllowedList::FORMAT, 'styles' => [], 'icons' => []])['icons']);
    foreach ([
      NULL,
      'text',
      ['format' => 'other/1'] + $good,
      ['styles' => 'solid'] + $good,
      ['icons' => ['phone', '<script>']] + $good,
      ['icons' => ['two words']] + $good,
      ['icons' => ['a' => 'phone']] + $good,
      ['styles' => ['so lid']] + $good,
      ['icons' => array_fill(0, AllowedList::MAX_ICONS + 1, 'x')] + $good,
      ['icons' => [['nested']]] + $good,
      ['format' => AllowedList::FORMAT, 'styles' => ['solid']],
    ] as $i => $bad) {
      $this->assertNull(AllowedList::validateFeed($bad), "bad feed $i rejected");
    }
  }

  /**
   * Host matching for "is this site www".
   */
  public function testHostOf(): void {
    $this->assertSame('www.mecknc.gov', AllowedList::hostOf('https://WWW.MeckNC.gov/'));
    $this->assertSame('127.0.0.1:9550', AllowedList::hostOf('http://127.0.0.1:9550'));
    $this->assertSame('', AllowedList::hostOf('not a url'));
  }

  /**
   * Names typed or pasted in 1.0.0 forms.
   */
  public function testNames(): void {
    $this->assertSame('briefcase', Icon::cleanName('fa-briefcase'));
    $this->assertSame('house', Icon::cleanName('<i class="fa-sharp fa-solid fa-house"></i>'));
    $this->assertSame('tree', Icon::cleanName('fas fa-tree fa-fw'));
    $this->assertSame('file-lines', Icon::cleanName(' fa-regular fa-file-lines '));
    $this->assertTrue(Icon::isValidName('check-to-slot'));
    $this->assertFalse(Icon::isValidName('<img>'));
    $this->assertFalse(Icon::isValidName(str_repeat('a', 61)));
    $this->assertTrue(Icon::isValidStyle('sharp-duotone-solid'));
    $this->assertFalse(Icon::isValidStyle('solid;'));
    // 1.0.2: the www admin box cleans each line as a whole.
    $this->assertSame(['android'], AllowedIconsForm::parseNames('fa-brands fa-android'));
    $this->assertSame(['android'], AllowedIconsForm::parseNames('fab fa-android'));
    $this->assertSame(['android'], AllowedIconsForm::parseNames('<i class="fa-brands fa-android"></i>'));
    $this->assertSame(['android', 'house', 'bell'], AllowedIconsForm::parseNames("android\nfa-solid fa-house, fa-regular fa-bell\nbrands\n"));
  }

}
