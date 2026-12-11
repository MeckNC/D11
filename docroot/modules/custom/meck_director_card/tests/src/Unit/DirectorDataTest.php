<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_director_card\Unit;

use Drupal\meck_director_card\DirectorData;
use Drupal\Tests\UnitTestCase;

/**
 * @coversDefaultClass \Drupal\meck_director_card\DirectorData
 * @group meck_director_card
 */
final class DirectorDataTest extends UnitTestCase {

  public function testDefaults(): void {
    $d = DirectorData::normalize([]);
    $this->assertSame('county_2020/purple', $d['color']);
    $this->assertSame('building', $d['icon']);
    $this->assertSame('View Workplan', $d['workplan_text']);
    $this->assertSame('2', $d['heading_level']);
  }

  public function testNormalize(): void {
    $d = DirectorData::normalize([
      'name' => "  Mark   P.  Hahn ",
      'icon' => ['icon' => 'fa-City', 'style' => 'solid'],
      'color' => 'county_2027/navy',
      'photo' => 'not-a-uuid',
      'photo_alt' => 'bogus',
      'heading_level' => '1',
      'heading_display' => '9',
      'workplan_text' => '',
    ]);
    $this->assertSame('Mark P. Hahn', $d['name']);
    $this->assertSame(['city', 'solid'], [$d['icon'], $d['icon_style']]);
    $this->assertSame('county_2027/navy', $d['color']);
    $this->assertSame('', $d['photo']);
    $this->assertSame('media', $d['photo_alt']);
    $this->assertSame('2', $d['heading_level']);
    $this->assertSame('', $d['heading_display']);
    $this->assertSame('View Workplan', $d['workplan_text']);
    $this->assertSame('county_2020/purple', DirectorData::normalize(['color' => '#ff0000'])['color']);
  }

  public function testContrast(): void {
    $this->assertGreaterThan(16, DirectorData::whiteContrast('#211746'));
    $this->assertLessThan(4.5, DirectorData::whiteContrast('#b0d239'));
    $this->assertSame(0.0, DirectorData::whiteContrast('nope'));
    $this->assertEqualsWithDelta(21.0, DirectorData::whiteContrast('#000'), 0.01);
  }

  public function testErrors(): void {
    $this->assertArrayHasKey('name', DirectorData::errors(DirectorData::normalize([])));
    $errors = DirectorData::errors(DirectorData::normalize(['name' => 'A', 'email' => 'x@', 'phone' => '123']));
    $this->assertSame(['email', 'phone'], array_keys($errors));
    $this->assertSame([], DirectorData::errors(DirectorData::normalize(['name' => 'A', 'email' => 'Mark.Hahn@MeckNC.gov', 'phone' => '980-314-2000'])));
  }

}
