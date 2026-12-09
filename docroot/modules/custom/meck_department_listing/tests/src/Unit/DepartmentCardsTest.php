<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_department_listing\Unit;

use Drupal\meck_department_listing\DepartmentCards;
use Drupal\meck_department_listing\DepartmentIcon;
use Drupal\Tests\UnitTestCase;

/**
 * Department terms become Icon Card cards.
 *
 * @group meck_department_listing
 */
final class DepartmentCardsTest extends UnitTestCase {

  private function row(string $name, string $parent = '', array $extra = []): array {
    return $extra + ['uuid' => substr(md5($name), 0, 8) . '-0000-0000-0000-' . substr(md5($name), 0, 12), 'name' => $name, 'url' => 'https://x.mecknc.gov', 'parent' => $parent, 'icon' => 'solid:leaf', 'color' => '', 'weight' => 0, 'published' => TRUE];
  }

  public function testCards(): void {
    $rows = [
      $this->row('LUESA'),
      $this->row('Air Quality', 'LUESA'),
      $this->row('Office of Management and Budget', "County Manager's Office"),
      $this->row("County Assessor's Office", 'Office of Tax Administration'),
      $this->row('Hidden', '', ['published' => FALSE]),
      $this->row('No link', '', ['url' => '']),
    ];
    $s = DepartmentCards::settings([]);
    $cards = DepartmentCards::cards($rows, $s);
    $this->assertSame(['Air Quality', "County Assessor's Office", 'LUESA', 'Office of Management and Budget'], array_column($cards, 'title'));
    $this->assertSame('A division of LUESA', $cards[0]['description']);
    $this->assertSame('A division of the Office of Tax Administration', $cards[1]['description']);
    $this->assertSame("A division of the County Manager's Office", $cards[3]['description']);
    $this->assertSame('', $cards[2]['description']);
    $this->assertSame(['leaf', 'solid'], [$cards[0]['icon'], $cards[0]['icon_style']]);

    $s = DepartmentCards::settings(['show_divisions' => FALSE, 'exclude' => [$rows[0]['uuid']]]);
    $this->assertSame([], DepartmentCards::cards($rows, $s));
  }

  public function testCardLevel(): void {
    $this->assertSame(2, DepartmentCards::cardLevel(DepartmentCards::settings([])));
    $this->assertSame(3, DepartmentCards::cardLevel(DepartmentCards::settings(['heading' => 'Departments'])));
    $this->assertSame(4, DepartmentCards::cardLevel(DepartmentCards::settings(['heading' => 'X', 'card_level' => '4'])));
    $this->assertSame(2, DepartmentCards::cardLevel(DepartmentCards::settings(['card_level' => '9'])));
  }

  /**
   * Heading styles: allowed values kept, others empty (1.3.0).
   */
  public function testHeadingStyles(): void {
    $s = DepartmentCards::settings([]);
    $this->assertSame(['', ''], [$s['heading_display'], $s['card_display']]);
    $s = DepartmentCards::settings(['heading_display' => 'hidden', 'card_display' => '4']);
    $this->assertSame(['hidden', '4'], [$s['heading_display'], $s['card_display']]);
    $s = DepartmentCards::settings(['heading_display' => 'huge', 'card_display' => 'hidden']);
    $this->assertSame(['', ''], [$s['heading_display'], $s['card_display']]);
  }

  public function testIconValue(): void {
    $this->assertSame(['briefcase', 'regular'], DepartmentIcon::parse('regular:briefcase'));
    $this->assertSame(['briefcase', 'solid'], DepartmentIcon::parse('briefcase'));
    $this->assertSame(['', 'solid'], DepartmentIcon::parse(''));
  }

}
