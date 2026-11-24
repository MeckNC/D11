<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_component_base\Unit;

use Drupal\Tests\UnitTestCase;

/**
 * Guard: no bare theme-red outline button on a block background.
 *
 * In modules whose block has a Background setting, a Twig template or a
 * script that writes `usa-button--outline` straight into the markup gets
 * the theme red #d93838, which falls below 4.5:1 on the tints. Such buttons
 * must take their classes from ButtonStyles::build() (a `*_classes`
 * variable), or sit on their own white surface (listed below).
 *
 * @group meck_component_base
 */
class NoBareOutlineButtonTest extends UnitTestCase {

  /**
   * Modules with a block Background setting (palette or theme class).
   */
  public const MODULES = [
    'budget_at_a_glance',
    'contact_router',
    'data_stat_cards',
    'document_list',
    'due_date_reminder',
    'faq_list',
    'fee_schedule',
    'image_long_description',
    'interactive_timeline',
    'job_listings',
    'language_access_notice',
    'location_map_card',
    'office_hours_card',
    'plain_language',
    'preparedness_checklist',
    'project_status_tracker',
    'road_closures',
    'staff_directory',
    'step_by_step_guide',
  ];

  /**
   * Outline buttons on their own white surface (class on the same line).
   *
   * - job-card__btn: inside the white job card.
   * - rdc__toggle, sdir__clear, itl__btn: background #fff, purple text.
   * - prep-print-back: in the white print copy only.
   */
  public const WHITE_SURFACE = [
    'job-card__btn',
    'rdc__toggle',
    'sdir__clear',
    'itl__btn',
    'prep-print-back',
  ];

  /**
   * Template and script folders that print block markup.
   */
  public const DIRS = ['components', 'templates', 'js'];

  /**
   * Each outline button in block markup is built or on a white surface.
   */
  public function testNoBareOutlineButton(): void {
    $custom = dirname(dirname(__DIR__, 3));
    $hits = [];
    $seen = 0;
    foreach (self::MODULES as $module) {
      foreach (self::DIRS as $sub) {
        $dir = "$custom/$module/$sub";
        if (!is_dir($dir)) {
          continue;
        }
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
          if (!$file->isFile() || !in_array(strtolower($file->getExtension()), ['twig', 'js'], TRUE)) {
            continue;
          }
          foreach (file($file->getPathname()) ?: [] as $i => $line) {
            if (!str_contains($line, 'usa-button--outline')) {
              continue;
            }
            $seen++;
            if (preg_match('/\{\{\s*[a-z_]*_classes\s*\|\s*default\(/', $line)) {
              continue;
            }
            foreach (self::WHITE_SURFACE as $class) {
              if (str_contains($line, $class)) {
                continue 2;
              }
            }
            $hits[] = $module . substr($file->getPathname(), strlen("$custom/$module")) . ':' . ($i + 1);
          }
        }
      }
    }
    $this->assertGreaterThan(0, $seen, 'The scan found the component templates.');
    $this->assertSame([], $hits, "Bare usa-button--outline on a block background:\n" . implode("\n", $hits));
  }

}
