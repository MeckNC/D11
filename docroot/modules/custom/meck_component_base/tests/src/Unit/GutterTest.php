<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_component_base\Unit;

use Drupal\meck_component_base\Gutter;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Guards for the block gutter (1.5.4, node 533 mobile margins).
 *
 * @group meck_component_base
 */
#[Group('meck_component_base')]
class GutterTest extends UnitTestCase {

  /**
   * Modules whose blocks go in theme regions (header, footer), which have
   * their own container, never in a Layout Builder section. Module => why.
   */
  public const THEME_REGION_MODULES = [
    'meck_regions' => 'County header, footer and utility navigation blocks.',
    'meck_footer_blocks' => 'Footer region blocks (office location).',
  ];

  /**
   * The folder that holds the component modules.
   */
  protected function custom(): string {
    return dirname(__DIR__, 4);
  }

  /**
   * Which blocks get the gutter.
   */
  public function testApplies(): void {
    $base = ['filter', 'meck_component_base', 'meck_colors'];
    $this->assertTrue(Gutter::applies('step_by_step_guide', 'step_by_step_guide', $base));
    $this->assertTrue(Gutter::applies('league_schedule_block', 'league_schedule', $base));
    // Blocks that print the theme container or their own gutter.
    foreach (Gutter::SELF_CONTAINED as $plugin_id) {
      $this->assertFalse(Gutter::applies($plugin_id, 'x', $base), $plugin_id);
    }
    // Asked to run to the screen edge.
    $this->assertFalse(Gutter::applies('step_by_step_guide', 'step_by_step_guide', $base, TRUE));
    // Core, contrib and theme blocks are left alone.
    $this->assertFalse(Gutter::applies('system_branding_block', 'system', []));
    $this->assertFalse(Gutter::applies('inline_block', 'layout_builder', ['block_content']));
    $this->assertFalse(Gutter::applies('x', '', $base));
  }

  /**
   * The gutter applies below 64em only, so desktop widths do not change.
   */
  public function testGutterIsMobileOnly(): void {
    $css = file_get_contents(dirname(__DIR__, 3) . '/css/gutter.css');
    $rules = preg_replace('#/\*.*?\*/#s', '', $css);
    $this->assertSame(1, preg_match_all('/@media\b/', $rules));
    $this->assertMatchesRegularExpression('/^\s*@media \(max-width: 63\.99em\) \{.*\}\s*$/s', $rules, 'Every gutter rule sits in the one max-width: 63.99em block.');
    $this->assertStringContainsString('margin-inline: var(--meck-gutter-inline, 1rem)', $rules);
    $this->assertStringContainsString('.grid-container', $rules, 'No second gutter inside the theme container.');
  }

  /**
   * The blocks skipped as self-contained really print their own gutter.
   */
  public function testSelfContainedBlocksHaveTheirOwnGutter(): void {
    $custom = $this->custom();
    $checks = [
      'property_map' => [
        'property_map/templates/property-map.html.twig',
        'grid-container',
      ],
      'meck_ordinance_listing' => [
        'meck_ordinance_listing/components/ordinance-listing/ordinance-listing.twig',
        'grid-container',
      ],
      'meck_budget_book_department' => [
        'meck_budget_book/src/Plugin/Block/DepartmentBudgetBlock.php',
        'mbb-container mbb-dept-wrap grid-container',
      ],
      'meck_not_found_feedback' => [
        'meck_not_found_feedback/components/not-found/not-found.css',
        'max-width: min(53.75rem, calc(100% - 2rem))',
      ],
      'meck_gradient_hero' => [
        'meck_gradient_hero/css/meck-gradient-hero.css',
        'margin-inline: calc(50% - 50vw)',
      ],
    ];
    $this->assertSame(array_keys($checks), Gutter::SELF_CONTAINED);
    foreach ($checks as $plugin_id => [$file, $needle]) {
      if (!is_file("$custom/$file")) {
        // The module is not in this code base.
        continue;
      }
      $this->assertStringContainsString($needle, file_get_contents("$custom/$file"), $plugin_id);
    }
  }

  /**
   * Every component block plugin comes from a module that gets the gutter.
   *
   * A component block whose module does not depend on meck_component_base
   * would run to the screen edge again in a full-width section.
   */
  public function testEveryComponentBlockModuleDependsOnBase(): void {
    $custom = $this->custom();
    $missing = [];
    $count = 0;
    $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($custom, \FilesystemIterator::SKIP_DOTS | \FilesystemIterator::FOLLOW_SYMLINKS));
    foreach ($it as $file) {
      $path = $file->getPathname();
      if (!$file->isFile() || !str_contains($path, '/src/Plugin/Block/') || $file->getExtension() !== 'php' || str_contains($path, '/tests/')) {
        continue;
      }
      $module_dir = substr($path, 0, strpos($path, '/src/Plugin/Block/'));
      $module = basename($module_dir);
      // Only Mecklenburg component modules (package "Mecklenburg Components"
      // or a meck_component_base dependency); harness modules are skipped.
      $info = @file_get_contents("$module_dir/$module.info.yml") ?: '';
      if (!preg_match('/(Mecklenburg|meck_component_base)/', $info) || str_contains($module, 'harness') || isset(static::THEME_REGION_MODULES[$module])) {
        continue;
      }
      $code = file_get_contents($path);
      if (!preg_match('/(@Block\(|#\[Block\()/', $code) || preg_match('/\babstract\s+class\b/', $code)) {
        continue;
      }
      $count++;
      if (!preg_match('/^\s*-\s*[\'"]?meck_component_base:meck_component_base\b/m', $info)) {
        $missing[] = $module . substr($path, strlen($module_dir));
      }
    }
    $this->assertGreaterThan(0, $count);
    $this->assertSame([], $missing, "These component blocks would get no gutter:\n" . implode("\n", $missing));
  }

}
