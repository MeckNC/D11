<?php

declare(strict_types=1);

namespace Drupal\Tests\responsive_table_builder\Kernel;

use Drupal\Core\Extension\Extension;
use Drupal\Core\Theme\ActiveTheme;
use Drupal\KernelTests\KernelTestBase;
use Drupal\responsive_table_builder\TableRenderer;
use PHPUnit\Framework\Attributes\Group;

/**
 * Header text and links on a theme-colored header row (1.6.3).
 *
 * Node 533: the meck theme paints the first header row teal with white text,
 * but plain-text cells (plain_text format, autop) print a <p> that the theme
 * colors #333 (2.38:1). Header content now inherits the cell color, and on
 * the meck theme the first-row links and focus outline follow it too.
 *
 * @group responsive_table_builder
 */
#[Group('responsive_table_builder')]
class ResponsiveTableHeaderContrastTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'filter'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['filter']);
    \Drupal::service('module_installer')->install(['responsive_table_builder']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * A node 533 table: three plain-text column headers, no header style.
   */
  protected function table533(): array {
    $cell = fn(string $text): array => ['text' => $text, 'format' => 'plain_text'];
    return [
      'caption' => 'Hours',
      'header_row' => TRUE,
      'header_col' => TRUE,
      'rows' => [
        [$cell('Service'), $cell('Weekdays'), $cell('Saturday')],
        [$cell('Example licensing'), $cell('8 a.m. to 5 p.m.'), $cell('Closed')],
      ],
    ];
  }

  /**
   * Sets the active theme by name, optionally as a sub-theme of $base.
   */
  protected function setActiveTheme(string $name, ?string $base = NULL): void {
    // Only the names matter here; Stark's files stand in for the extensions.
    $stark = fn(): Extension => new Extension($this->root, 'theme', 'core/themes/stark/stark.info.yml');
    $values = [
      'name' => $name,
      'extension' => $stark(),
      'engine' => 'twig',
      'owner' => 'core/themes/engines/twig/twig.engine',
    ];
    if ($base !== NULL) {
      $values['base_theme_extensions'] = [$base => $stark()];
    }
    \Drupal::service('theme.manager')->setActiveTheme(new ActiveTheme($values));
  }

  /**
   * The header cell prints the <p> (as on IDE node 533); the CSS covers it.
   */
  public function testPlainTextHeaderParagraphInheritsCellColor(): void {
    $build = TableRenderer::build($this->table533(), 'test');
    $html = (string) \Drupal::service('renderer')->renderInIsolation($build);
    $this->assertMatchesRegularExpression('#<th id="rtb-[0-9a-f]+-h0-0"[^>]*class="rtb__cell rtb__cell--colheader"><p>Service</p>#', $html);

    $path = \Drupal::service('extension.list.module')->getPath('responsive_table_builder');
    $css = file_get_contents($path . '/components/responsive-table/responsive-table.css');
    $this->assertMatchesRegularExpression('#\.rtb th\.rtb__cell:not\(\.rtb__cell--hs\) \* \{\s*color: inherit;\s*\}#', $css);
    // The default-header link color still applies after the inherit rule
    // (higher specificity), so other themes see no change.
    $this->assertStringContainsString('.rtb th.rtb__cell:not(.rtb__cell--hs) :is(a, a:link, a:visited) {', $css);
  }

  /**
   * The meck_head library: links follow the cell color; palette blue focus.
   */
  public function testMeckHeadCss(): void {
    $path = \Drupal::service('extension.list.module')->getPath('responsive_table_builder');
    $libraries = \Drupal::service('library.discovery')->getLibrariesByExtension('responsive_table_builder');
    $this->assertArrayHasKey('meck_head', $libraries);
    $css = file_get_contents($path . '/css/meck-head.css');
    $rules = preg_replace('#/\*.*?\*/#s', '', $css);
    // Palette colors only: the teal-row rules add no color value of their
    // own; the one hex is the 1.6.4 gray-header focus outline, palette
    // County 2027 Bright Blue.
    preg_match_all('/#[0-9a-f]{3,8}\b|rgb|hsl/i', $rules, $m);
    $this->assertSame(['#2058ca'], $m[0]);
    $this->assertStringContainsString('outline: 0.25rem solid #2058ca;', $rules);
    $this->assertStringContainsString('color: inherit;', $rules);
    $this->assertStringContainsString('outline: 3px solid currentColor;', $rules);
    $this->assertStringContainsString('.rtb .rtb__head > .rtb__row:first-child > th.rtb__cell:not(.rtb__cell--hs)', $rules);
  }

  /**
   * The meck_head library is attached on meck and its sub-themes only.
   */
  public function testMeckHeadAttachedOnMeckOnly(): void {
    $this->setActiveTheme('stark');
    $this->assertFalse(TableRenderer::meckThemeActive());
    $build = TableRenderer::build($this->table533(), 'test');
    $this->assertSame(['responsive_table_builder/align'], $build['#attached']['library']);
    $this->assertContains('theme', $build['#cache']['contexts']);

    $this->setActiveTheme('meck');
    $build = TableRenderer::build($this->table533(), 'test');
    $this->assertSame(['responsive_table_builder/align', 'responsive_table_builder/meck_head'], $build['#attached']['library']);

    $this->setActiveTheme('meck_child', 'meck');
    $this->assertTrue(TableRenderer::meckThemeActive());

    $this->setActiveTheme('olivero_child', 'olivero');
    $this->assertFalse(TableRenderer::meckThemeActive());
  }

}
