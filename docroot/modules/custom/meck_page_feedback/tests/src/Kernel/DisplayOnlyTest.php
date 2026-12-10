<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_page_feedback\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\user\Traits\UserCreationTrait;

/**
 * A display-only Page feedback block (1.4.0).
 *
 * @group meck_page_feedback
 */
class DisplayOnlyTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    \Drupal::service('module_installer')->install(['meck_page_feedback']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * Shown to a signed-in editor, buttons off, no script hook.
   */
  public function testDisplayOnly(): void {
    $this->setUpCurrentUser([], [], TRUE);
    $manager = $this->container->get('plugin.manager.block');
    $live = $manager->createInstance('meck_page_feedback', []);
    $this->assertFalse($live->access($this->container->get('current_user')));

    $sample = $manager->createInstance('meck_page_feedback', ['display_only' => TRUE]);
    $this->assertTrue($sample->access($this->container->get('current_user')));
    $build = $sample->build();
    $html = (string) $this->container->get('renderer')->renderInIsolation($build);
    $this->assertStringContainsString('mpf--preview', $html);
    $this->assertStringContainsString('disabled aria-disabled="true"', $html);
    $this->assertStringNotContainsString('data-mpf ', $html);
    $this->assertStringNotContainsString(' hidden>', substr($html, 0, strpos($html, '>') + 1));
  }

}
