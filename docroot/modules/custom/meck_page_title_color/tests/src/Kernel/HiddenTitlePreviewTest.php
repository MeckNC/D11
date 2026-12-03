<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_page_title_color\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_page_title_color\TitleBand;

/**
 * A hidden page title: visually hidden for visitors, striped for editors.
 *
 * @group meck_page_title_color
 */
final class HiddenTitlePreviewTest extends KernelTestBase {

  protected static $modules = ['system'];

  private const PAGE = '<main><header class="meck-node-title"><h1 class="meck-page-title">About us</h1><p class="meck-node-title__summary">Intro</p></header><p>Body</p></main>';

  public function testVisitorAndEditor(): void {
    $visitor = (string) TitleBand::apply(self::PAGE, ['#meck_title_band' => ['title' => 'About us', 'hidden' => TRUE, 'editor' => FALSE, 'color' => NULL]]);
    $this->assertStringContainsString('visually-hidden', $visitor);
    $this->assertStringNotContainsString('meck-lb-hide-preview', $visitor);
    $this->assertStringNotContainsString('meck-node-title__summary', $visitor);

    $editor = (string) TitleBand::apply(self::PAGE, ['#meck_title_band' => ['title' => 'About us', 'hidden' => TRUE, 'editor' => TRUE, 'color' => NULL]]);
    $this->assertMatchesRegularExpression('/<header class="meck-node-title meck-lb-hide-preview meck-title-hidden-preview"><span class="meck-lb-hide-preview__badge">Hidden/', $editor);
    $this->assertStringNotContainsString('visually-hidden"', str_replace('<span class="visually-hidden">', '', $editor));
    $this->assertStringContainsString('meck-node-title__summary', $editor);
    $this->assertStringNotContainsString('aria-hidden', $editor);

    // A bare heading is wrapped; with a hero the preview is hidden from AT.
    $hero = '<main><div class="meck-hero"><h1>Welcome</h1></div><h1 class="meck-page-title">About us</h1></main>';
    $out = (string) TitleBand::apply($hero, ['#meck_title_band' => ['title' => 'About us', 'hidden' => TRUE, 'editor' => TRUE, 'color' => NULL]]);
    $this->assertMatchesRegularExpression('/<div class="meck-lb-hide-preview meck-title-hidden-preview" aria-hidden="true"><span class="meck-lb-hide-preview__badge">/', $out);
  }

}
