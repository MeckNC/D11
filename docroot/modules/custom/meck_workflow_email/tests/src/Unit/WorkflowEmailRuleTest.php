<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_workflow_email\Unit;

use Drupal\meck_workflow_email\WorkflowEmailRule;
use Drupal\Tests\UnitTestCase;

/**
 * @coversDefaultClass \Drupal\meck_workflow_email\WorkflowEmailRule
 * @group meck_workflow_email
 */
class WorkflowEmailRuleTest extends UnitTestCase {

  /**
   * @covers ::send
   */
  public function testSend(): void {
    // The page's last editor, someone else, still hears about it.
    $this->assertTrue(WorkflowEmailRule::send('editor@example.com', 'web@example.com', 'Editor@Example.com '));
    // Other webmasters and fixed recipients do not.
    $this->assertFalse(WorkflowEmailRule::send('other@example.com', 'web@example.com', 'editor@example.com'));
    // The webmaster is not emailed about their own change, even as last editor.
    $this->assertFalse(WorkflowEmailRule::send('web@example.com', 'WEB@example.com', 'web@example.com'));
    // No last editor: nothing goes out.
    $this->assertFalse(WorkflowEmailRule::send('other@example.com', 'web@example.com', NULL));
    $this->assertFalse(WorkflowEmailRule::send('', 'web@example.com', ''));
  }

}
