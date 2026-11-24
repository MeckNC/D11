<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_component_base\Unit;

use Drupal\Tests\UnitTestCase;

/**
 * Guard: a block background pick goes through ComponentColors::blockStyle().
 *
 * ComponentColors::blockStyle() adds the darker --meck-block-muted on the 7
 * mid-tone tints. A component that prints `--meck-block-bg: ` itself skips
 * that, and its muted text falls below 4.5:1 on those tints (found in
 * faq_list and job_listings by the Print button fix's axe run).
 *
 * @group meck_component_base
 */
class BackgroundStyleUsesBlockStyleTest extends UnitTestCase {

  /**
   * Module => reason the literal is allowed.
   */
  public const ALLOWED = [
    // Stat card meta text sits on the white cards, not on the block
    // background; axe on all 7 tints: 0 (Print button fix run).
    'data_stat_cards' => 'StatCardStyles::backgroundStyle(): muted text is on white cards',
    'meck_colors' => 'separate job',
    'meck_typography' => 'separate job',
  ];

  /**
   * No component PHP prints --meck-block-bg without blockStyle().
   */
  public function testBackgroundGoesThroughBlockStyle(): void {
    $custom = dirname(dirname(__DIR__, 3));
    $hits = [];
    foreach (scandir($custom) ?: [] as $module) {
      if ($module[0] === '.' || $module === 'meck_component_base' || isset(self::ALLOWED[$module]) || !is_dir("$custom/$module/src")) {
        continue;
      }
      $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator("$custom/$module/src", \FilesystemIterator::SKIP_DOTS));
      foreach ($it as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
          foreach (file($file->getPathname()) ?: [] as $i => $line) {
            if (preg_match("/['\"]--meck-block-bg:\\s?['\"]\\s*\\./", $line)) {
              $hits[] = $module . substr($file->getPathname(), strlen("$custom/$module")) . ':' . ($i + 1);
            }
          }
        }
      }
    }
    $this->assertSame([], $hits, "Use ComponentColors::blockStyle(['bg' => \$value]):\n" . implode("\n", $hits));
  }

}
