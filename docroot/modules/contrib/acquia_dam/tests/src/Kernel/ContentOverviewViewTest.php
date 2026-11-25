<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\views\Entity\View;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the DAM content overview view configuration.
 *
 * @group acquia_dam_kernel
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
final class ContentOverviewViewTest extends AcquiaDamKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig([
      'media',
      'media_library',
      'acquia_dam',
    ]);
    // installConfig() installs acquia_dam.settings.yml which has domain: '',
    // overwriting the domain set by grantDamDomain() in parent::setUp().
    // Re-apply the test domain so V1 API calls resolve correctly.
    $this->grantDamDomain();
  }

  /**
   * Tests the view title is correct on fresh install.
   */
  public function testDamContentOverviewTitle(): void {
    $view = View::load('dam_content_overview');
    $this->assertNotNull($view);
    $display = $view->get('display');
    $this->assertEquals('DAM media', $display['default']['display_options']['title']);
  }

  /**
   * Tests acquia_dam_update_9025() renames "DAM Media" to "DAM media".
   */
  public function testDamContentOverviewTitleUpdate(): void {
    $view = View::load('dam_content_overview');
    $this->assertNotNull($view);

    // Simulate pre-update state.
    $display = $view->get('display');
    $display['default']['display_options']['title'] = 'DAM Media';
    $view->set('display', $display);
    $view->save();

    // Verify old title.
    $view = View::load('dam_content_overview');
    $display = $view->get('display');
    $this->assertEquals('DAM Media', $display['default']['display_options']['title']);

    // Run the update hook.
    \acquia_dam_update_9025();

    // Verify title was renamed.
    $view = View::load('dam_content_overview');
    $display = $view->get('display');
    $this->assertEquals('DAM media', $display['default']['display_options']['title']);
  }

}
