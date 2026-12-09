<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_page_alert\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The in-content alert renders USWDS markup for each kind.
 */
#[Group('meck_page_alert')]
#[RunTestsInSeparateProcesses]
class PageAlertTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'filter', 'block', 'meck_page_alert'];

  /**
   * Red warning with a heading; slim info without one; empty shows nothing.
   */
  public function testRender(): void {
    $this->installConfig(['filter']);
    $manager = $this->container->get('plugin.manager.block');
    $block = $manager->createInstance('meck_page_alert', [
      'type' => 'warning',
      'heading' => 'Attention Closure of Facility',
      'heading_level' => 'h3',
      'text' => ['value' => 'The lobby is closed.', 'format' => 'plain_text'],
    ]);
    $build = $block->build();
    $html = (string) $this->container->get('renderer')->renderInIsolation($build);
    $this->assertStringContainsString('usa-alert usa-alert--error', $html);
    $this->assertStringContainsString('<h3 class="usa-alert__heading">Attention Closure of Facility</h3>', $html);
    $this->assertStringContainsString('The lobby is closed.', $html);

    // A heading style adds its class; the level stays.
    $block = $manager->createInstance('meck_page_alert', [
      'type' => 'info',
      'heading' => 'Closed',
      'heading_level' => 'h2',
      'heading_display' => '5',
      'text' => ['value' => 'Closed today.', 'format' => 'plain_text'],
    ]);
    $build = $block->build();
    $html = (string) $this->container->get('renderer')->renderInIsolation($build);
    $this->assertStringContainsString('<h2 class="usa-alert__heading meckco-heading-5">Closed</h2>', $html);
    $block = $manager->createInstance('meck_page_alert', [
      'heading' => 'Closed',
      'heading_display' => 'hidden',
      'text' => ['value' => 'Closed today.', 'format' => 'plain_text'],
    ]);
    $build = $block->build();
    $html = (string) $this->container->get('renderer')->renderInIsolation($build);
    $this->assertStringContainsString('<h3 class="usa-alert__heading visually-hidden">Closed</h3>', $html);

    $block = $manager->createInstance('meck_page_alert', [
      'type' => 'warning_yellow',
      'heading' => '',
      'text' => ['value' => 'Heads up.', 'format' => 'plain_text'],
    ]);
    $build = $block->build();
    $html = (string) $this->container->get('renderer')->renderInIsolation($build);
    $this->assertStringContainsString('usa-alert--warning usa-alert--slim', $html);

    $block = $manager->createInstance('meck_page_alert', [
      'heading' => '',
      'text' => ['value' => '', 'format' => 'plain_text'],
    ]);
    $this->assertSame([], $block->build());
  }

}
