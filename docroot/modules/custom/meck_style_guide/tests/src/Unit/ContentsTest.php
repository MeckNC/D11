<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_style_guide\Unit;

use Drupal\meck_style_guide\Contents;
use Drupal\meck_style_guide\PageMove;
use Drupal\Tests\UnitTestCase;

/**
 * Link text, anchors, groups and the old box's groups.
 *
 * @group meck_style_guide
 */
class ContentsTest extends UnitTestCase {

  /**
   * The link text is the heading up to its dash or colon.
   */
  public function testLabel(): void {
    $this->assertSame('1. Overview', Contents::label('1. Overview – page-level components'));
    $this->assertSame('2. Colors', Contents::label('2. Colors'));
    $this->assertSame('4. Buttons & Alerts', Contents::label('4. Buttons & Alerts'));
    $this->assertSame('5. Heroes', Contents::label('5. Heroes: big ones'));
    $this->assertSame('Page-level', Contents::label('Page-level'));
  }

  /**
   * Part numbers come from the heading text; sub-parts don't count.
   */
  public function testNumber(): void {
    $this->assertSame(2, Contents::number('2. Colors'));
    $this->assertSame(10, Contents::number('10. Not Shown on This Page'));
    $this->assertNull(Contents::number('7 Interactive'));
    $this->assertNull(Contents::number('2.1 Primary Colors'));
    $this->assertNull(Contents::number('Serving Mecklenburg County Residents'));
    $this->assertNull(Contents::number('2026 budget'));
  }

  /**
   * Anchors made for headings without one.
   */
  public function testSlug(): void {
    $this->assertSame('sg-overview', Contents::slug('1. Overview'));
    $this->assertSame('sg-buttons-alerts', Contents::slug('4. Buttons & Alerts'));
    $this->assertSame('sg-part', Contents::slug('12.'));
  }

  /**
   * "Group | number" lines; anything else is ignored.
   */
  public function testParseGroups(): void {
    $text = "Interactive & Contacts | 7\nDesign Foundations | 2\n\nnot a group\nHeroes, Layouts & Cards|5\nBad | 0\nDuplicate | 2";
    $this->assertSame([2 => 'Design Foundations', 5 => 'Heroes, Layouts & Cards', 7 => 'Interactive & Contacts'], Contents::parseGroups($text));
    $this->assertSame([], Contents::parseGroups(''));
  }

  /**
   * Parts before the first group stand alone; empty groups are left out.
   */
  public function testTree(): void {
    $parts = [];
    foreach (range(1, 6) as $n) {
      $parts[] = ['number' => $n, 'label' => $n . '. Part', 'anchor' => 'p' . $n];
    }
    $tree = Contents::tree($parts, [2 => 'A', 4 => 'B', 9 => 'Empty']);
    $this->assertCount(3, $tree);
    $this->assertSame('p1', $tree[0]['link']['anchor']);
    $this->assertSame('A', $tree[1]['group']);
    $this->assertSame('sg-nav-2', $tree[1]['id']);
    $this->assertSame(['p2', 'p3'], array_column($tree[1]['links'], 'anchor'));
    $this->assertSame(['p4', 'p5', 'p6'], array_column($tree[2]['links'], 'anchor'));
    $this->assertCount(6, Contents::tree($parts, []));
  }

  /**
   * The old embed-code box's groups become Contents groups lines.
   */
  public function testGroupsFromEmbed(): void {
    $code = '<style>.sg__side{}</style><div class="sg-nav-root"><nav class="sg__side"><ul>'
      . '<li><a class="sg__tlink is-on" href="#sg-top">1. Overview</a></li>'
      . '<li><button class="sg__tog" aria-controls="sg-nav-foundations"> Design Foundations </button><ul id="sg-nav-foundations" hidden><li><a href="#colors">2. Colors</a></li><li><a href="#typography">3. Typography</a></li></ul></li>'
      . '<li><button class="sg__tog" aria-controls="sg-nav-layout">Heroes, Layouts &amp; Cards</button><ul id="sg-nav-layout" hidden><li><a href="#heroes">5. Heroes &amp; Layouts</a></li></ul></li>'
      . '</ul></nav></div><script>/* box */</script>';
    $this->assertSame("Design Foundations | 2\nHeroes, Layouts & Cards | 5", PageMove::groupsFromEmbed($code));
    $this->assertSame('', PageMove::groupsFromEmbed(''));
  }

}
