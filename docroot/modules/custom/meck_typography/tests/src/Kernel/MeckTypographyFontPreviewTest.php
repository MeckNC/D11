<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_typography\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_typography\Form\OverviewForm;
use PHPUnit\Framework\Attributes\Group;

/**
 * Each font card sample on the Typography page renders in its own font.
 *
 * 1.0.10: the sample used to be #markup, and the admin XSS filter removed its
 * style attribute, so every sample fell back to the admin theme font.
 *
 * @group meck_typography
 */
#[Group('meck_typography')]
class MeckTypographyFontPreviewTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'meck_component_base', 'meck_typography'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system', 'meck_typography']);
  }

  /**
   * The rendered font samples keep their font-family and stack.
   */
  public function testFontSamplesKeepTheirFamily(): void {
    $form = \Drupal::formBuilder()->getForm(OverviewForm::class);
    $html = (string) \Drupal::service('renderer')->renderInIsolation($form);
    $fonts = \Drupal::service('meck_typography.typography')->fonts(TRUE);
    $this->assertSame(['roboto', 'lato', 'merriweather', 'roboto_mono'], array_keys($fonts));
    $dom = new \DOMDocument();
    @$dom->loadHTML('<?xml encoding="utf-8"?>' . $html);
    $xpath = new \DOMXPath($dom);
    foreach ($fonts as $id => $font) {
      $nodes = $xpath->query('//*[@data-meck-font="' . $id . '"]//*[@data-meck-fox]');
      $this->assertSame(1, $nodes->length, "$id: one sample");
      $sample = $nodes->item(0);
      $this->assertStringContainsString('font-family: ' . $font->getStack() . ';', $sample->getAttribute('style'), "$id: sample style keeps the font-family");
      $this->assertSame($font->getStack(), $sample->getAttribute('data-meck-stack'), "$id: sample carries its stack for the style cards");
      $this->assertSame('true', $sample->parentNode->getAttribute('aria-hidden'), "$id: specimen stays aria-hidden");
    }
    $this->assertContains('meck_typography/fonts', \Drupal::service('library.dependency_resolver')->getLibrariesWithDependencies($form['#attached']['library']));
  }

}
