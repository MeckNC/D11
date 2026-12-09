<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_accordion\Unit;

use Drupal\meck_accordion\AccordionData;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Saved settings: defaults, cleaning, anchors and form checks.
 *
 * @group meck_accordion
 */
#[Group('meck_accordion')]
class AccordionDataTest extends UnitTestCase {

  /**
   * A panel as the form submits it.
   */
  protected function panel(string $title, string $body = '<p>Text</p>', bool $open = FALSE, string $anchor = ''): array {
    return [
      'title' => $title,
      'body' => ['value' => $body, 'format' => 'full_html'],
      'open' => $open,
      'anchor' => $anchor,
    ];
  }

  /**
   * Defaults: Divider list, H3 panel headings, Expand all off, no panels.
   */
  public function testDefaults(): void {
    $this->assertSame([
      'style' => 'divider',
      'heading_level' => '3',
      'heading_display' => '',
      'expand_all' => FALSE,
      'header_color' => '',
      'panel_color' => '',
      'panels' => [],
    ], AccordionData::defaults());
    $this->assertSame(['divider', 'cards', 'steps'], AccordionData::STYLES);
    $empty = AccordionData::emptyPanel();
    $this->assertFalse($empty['open'], 'Panels start closed by default.');
    $this->assertSame('', $empty['anchor']);
    $this->assertTrue(AccordionData::isEmpty($empty));
  }

  /**
   * Unknown style, level and keys fall back; types are fixed.
   */
  public function testNormalizeCleansValues(): void {
    $d = AccordionData::normalize([
      'style' => 'tabs',
      'heading_level' => '9',
      'expand_all' => '1',
      'evil' => 'x',
      'panels' => [
        [
          'title' => '  <b>Fees</b> ',
          'body' => ['value' => '<p>$5</p>', 'format' => 'full_html'],
          'open' => '1',
          'anchor' => '',
          'junk' => 1,
        ],
        'not a panel',
        $this->panel('', ''),
      ],
    ]);
    $this->assertSame('divider', $d['style']);
    $this->assertSame('3', $d['heading_level']);
    $this->assertTrue($d['expand_all']);
    $this->assertArrayNotHasKey('evil', $d);
    $this->assertCount(1, $d['panels'], 'Empty and broken panels are dropped.');
    $this->assertSame($this->panel('Fees', '<p>$5</p>', TRUE, 'fees') + [
      'icon' => '',
      'icon_style' => 'solid',
    ], $d['panels'][0]);
    foreach (['divider', 'cards', 'steps'] as $style) {
      $this->assertSame($style, AccordionData::normalize(['style' => $style])['style']);
    }
    $this->assertSame('2', AccordionData::normalize(['heading_level' => 2])['heading_level']);
    $this->assertSame('', $d['heading_display']);
    $this->assertSame('5', AccordionData::normalize(['heading_display' => 5])['heading_display']);
    $this->assertSame('', AccordionData::normalize(['heading_display' => 'hidden'])['heading_display'], 'Panel titles cannot be hidden.');
    $this->assertSame('', AccordionData::normalize(['heading_display' => '7'])['heading_display']);
  }

  /**
   * A bad format ID is dropped (FormattedText falls back at render time).
   */
  public function testFormatIsCleaned(): void {
    $p = AccordionData::normalizePanel([
      'title' => 'A',
      'body' => ['value' => '<p>x</p>', 'format' => 'Full HTML; drop'],
    ]);
    $this->assertNull($p['body']['format']);
  }

  /**
   * At most MAX_PANELS panels are kept.
   */
  public function testMaxPanels(): void {
    $panels = [];
    for ($i = 1; $i <= AccordionData::MAX_PANELS + 3; $i++) {
      $panels[] = $this->panel("Panel $i");
    }
    $this->assertCount(AccordionData::MAX_PANELS, AccordionData::normalize(['panels' => $panels])['panels']);
  }

  /**
   * Anchors are lowercase words joined by hyphens, never start with a digit.
   */
  public function testSlug(): void {
    $this->assertSame('how-to-apply-and-what-it-costs', AccordionData::slug('How to apply, and what it costs?'));
    $this->assertSame('cafe-fees', AccordionData::slug('Café fees'));
    $this->assertSame('panel-2027-fees', AccordionData::slug('2027 fees'));
    $this->assertSame('panel', AccordionData::slug('!!!'));
    $this->assertSame('fees_2027', AccordionData::slug('Fees_2027'));
    $this->assertLessThanOrEqual(AccordionData::MAX_LENGTH['anchor'], strlen(AccordionData::slug(str_repeat('word ', 40))));
    $this->assertStringEndsNotWith('-', AccordionData::slug(str_repeat('ab ', 40)));
  }

  /**
   * Empty anchors come from the title; duplicates get -2, -3 (page-unique).
   */
  public function testAnchorsAreUniqueAndStable(): void {
    $d = AccordionData::normalize([
      'panels' => [
        $this->panel('Fees'),
        $this->panel('Fees'),
        $this->panel('Other', '<p>x</p>', FALSE, 'My Custom ID'),
        $this->panel('Fees'),
      ],
    ]);
    $this->assertSame(['fees', 'fees-2', 'my-custom-id', 'fees-3'], array_column($d['panels'], 'anchor'));
    // Anchors used by other accordions on the page are avoided.
    $panels = AccordionData::assignAnchors([
      $this->panel('Fees'),
      $this->panel('Hours', '<p>x</p>', FALSE, 'hours'),
    ], ['fees', 'fees-2']);
    $this->assertSame(['fees-3', 'hours'], array_column($panels, 'anchor'));
    // A saved anchor does not change when the title changes.
    $saved = AccordionData::normalize(['panels' => [$this->panel('Renamed title', '<p>x</p>', FALSE, 'fees')]]);
    $this->assertSame('fees', $saved['panels'][0]['anchor']);
  }

  /**
   * Form checks: a title needs text and text needs a title; IDs are unique.
   */
  public function testPanelErrors(): void {
    $errors = AccordionData::panelErrors([
      $this->panel('Fees', ''),
      $this->panel('', '<p>Orphan text</p>'),
      $this->panel('One', '<p>x</p>', FALSE, 'same'),
      $this->panel('Two', '<p>x</p>', FALSE, 'Same'),
      $this->panel('Three', '<p>x</p>', FALSE, 'taken-elsewhere'),
      $this->panel('Four', '<img src="/a.png" alt="Map">'),
    ], ['taken-elsewhere']);
    $this->assertSame(['body'], array_keys($errors[0]));
    $this->assertSame(['title'], array_keys($errors[1]));
    $this->assertArrayNotHasKey(2, $errors);
    $this->assertSame(['anchor'], array_keys($errors[3]));
    $this->assertSame(['anchor'], array_keys($errors[4]));
    $this->assertArrayNotHasKey(5, $errors, 'An image alone is panel content.');
  }

}
