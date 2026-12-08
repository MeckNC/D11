<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_typography\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;

/**
 * 1.1.3: bulleted and numbered lists are the paragraph size.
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
   * A new site: both lists ship at the paragraph's size.
   */
  public function testSeedsMatchTheParagraph(): void {
    $paragraph = $this->config('meck_typography.style.paragraph');
    foreach (['ul', 'ol'] as $id) {
      $list = $this->config("meck_typography.style.$id");
      $this->assertSame($paragraph->get('size_desktop'), $list->get('size_desktop'), $id);
      $this->assertSame($paragraph->get('size_mobile'), $list->get('size_mobile'), $id);
      $this->assertSame($paragraph->get('line_height_desktop'), $list->get('line_height_desktop'), $id);
    }
    $css = \Drupal::service('meck_typography.typography')->css()['css'];
    $this->assertStringContainsString('--meck-size-ul-size: 1rem;', $css);
    $this->assertStringContainsString('--meck-size-ol-size: 1rem;', $css);
  }

  /**
   * Update 10012 moves 1.125rem lists on and keeps an editor's size.
   */
  public function testUpdate10012(): void {
    $factory = \Drupal::configFactory();
    $factory->getEditable('meck_typography.style.ul')->set('size_desktop', '1.125rem')->set('size_mobile', '1.125rem')->save();
    // An editor's own numbered list size on desktop; phones still shipped.
    $factory->getEditable('meck_typography.style.ol')->set('size_desktop', '1.25rem')->set('size_mobile', '1.125rem')->save();

    $message = meck_typography_update_10012();
    $this->assertStringContainsString('ul, ol', $message);
    $this->assertSame('1rem', $this->config('meck_typography.style.ul')->get('size_desktop'));
    $this->assertSame('1rem', $this->config('meck_typography.style.ul')->get('size_mobile'));
    $this->assertSame('1.25rem', $this->config('meck_typography.style.ol')->get('size_desktop'));
    $this->assertSame('1rem', $this->config('meck_typography.style.ol')->get('size_mobile'));

    $this->assertSame('List sizes already set.', meck_typography_update_10012());
  }

  /**
   * A site whose paragraph is 1.125rem keeps lists at 1.125rem.
   */
  public function testUpdate10012FollowsTheParagraph(): void {
    $factory = \Drupal::configFactory();
    $factory->getEditable('meck_typography.style.paragraph')->set('size_desktop', '1.125rem')->set('size_mobile', '1.0625rem')->save();
    $factory->getEditable('meck_typography.style.ul')->set('size_desktop', '1.125rem')->set('size_mobile', '1.125rem')->save();
    meck_typography_update_10012();
    $this->assertSame('1.125rem', $this->config('meck_typography.style.ul')->get('size_desktop'));
    $this->assertSame('1.0625rem', $this->config('meck_typography.style.ul')->get('size_mobile'));
  }

}
