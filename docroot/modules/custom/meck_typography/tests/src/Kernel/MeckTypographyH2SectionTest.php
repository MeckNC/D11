<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_typography\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_typography\PaletteColor;

/**
 * H2 as the County section heading, bar classes and the live sample (1.1.0).
 *
 * @group meck_typography
 */
final class MeckTypographyH2SectionTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'meck_component_base', 'meck_colors', 'meck_typography'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system', 'meck_colors', 'meck_typography']);
    $this->installEntitySchema('user');
  }

  public function testUpdateAndBars(): void {
    $storage = $this->container->get('entity_type.manager')->getStorage('meck_type_style');
    // A fresh install already has the County H2 and no Component heading.
    $h2 = $storage->load('h2');
    $this->assertSame('2.5rem', $h2->get('size_desktop'));
    $this->assertSame('#00768A', $h2->get('color'));
    $this->assertNull($storage->load('component_heading'));

    // An older site: shipped H2 values and a Component heading style.
    $h2->set('size_desktop', '2.49rem')->set('color', '#213F7D')->save();
    $storage->create(['id' => 'component_heading', 'label' => 'Component heading', 'element' => 'component_heading', 'font' => 'roboto', 'size_desktop' => '2.5rem', 'size_mobile' => '2rem', 'color' => '#00768A'])->save();
    \Drupal::moduleHandler()->loadInclude('meck_typography', 'install');
    meck_typography_update_10009();
    $h2 = $storage->load('h2');
    $this->assertSame('2.5rem', $h2->get('size_desktop'));
    $this->assertSame('2rem', $h2->get('size_mobile'));
    $this->assertSame('#00768A', $h2->get('color'));
    $this->assertNull($storage->load('component_heading'));

    // A changed H2 is kept.
    $h2->set('size_desktop', '3rem')->set('color', '#000000')->save();
    meck_typography_update_10009();
    $this->assertSame('3rem', $storage->load('h2')->get('size_desktop'));

    // Bar classes and their CSS.
    $bars = PaletteColor::barClasses();
    $this->assertArrayHasKey('meck-bar-county-2020-teal', $bars);
    $this->assertSame('county_2020/teal', $bars['meck-bar-county-2020-teal']['ref']);
    $css = $this->container->get('meck_typography.typography')->css()['css'];
    $this->assertStringContainsString('.meck-bar-county-2020-teal { --meck-heading-bar: var(--meck-county-2020-teal', $css);
    $this->assertStringContainsString('h2.meck-bar-none::after', $css);
  }

}
