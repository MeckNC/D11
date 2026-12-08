<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_typography\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;

/**
 * 1.1.4: lists stay at 1.125rem; update 10013 undoes update 10012.
 *
 * @group meck_typography
 */
#[Group('meck_typography')]
class MeckTypographyListSizeTest extends KernelTestBase {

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
    \Drupal::moduleHandler()->loadInclude('meck_typography', 'install');
  }

  /**
   * A new site ships lists at 1.125rem; update 10012 changes nothing.
   */
  public function testSeeds(): void {
    meck_typography_update_10012();
    foreach (['ul', 'ol'] as $id) {
      $this->assertSame('1.125rem', $this->config("meck_typography.style.$id")->get('size_desktop'), $id);
      $this->assertSame('1.125rem', $this->config("meck_typography.style.$id")->get('size_mobile'), $id);
    }
  }

  /**
   * Update 10013 moves 1rem lists back and keeps any other size.
   */
  public function testUpdate10013(): void {
    $factory = \Drupal::configFactory();
    $factory->getEditable('meck_typography.style.ul')->set('size_desktop', '1rem')->set('size_mobile', '1rem')->save();
    $factory->getEditable('meck_typography.style.ol')->set('size_desktop', '1.25rem')->set('size_mobile', '1rem')->save();

    $this->assertStringContainsString('ul, ol', meck_typography_update_10013());
    $this->assertSame('1.125rem', $this->config('meck_typography.style.ul')->get('size_desktop'));
    $this->assertSame('1.125rem', $this->config('meck_typography.style.ul')->get('size_mobile'));
    $this->assertSame('1.25rem', $this->config('meck_typography.style.ol')->get('size_desktop'));
    $this->assertSame('1.125rem', $this->config('meck_typography.style.ol')->get('size_mobile'));
    $this->assertSame('List sizes already 1.125rem.', meck_typography_update_10013());
  }

}
