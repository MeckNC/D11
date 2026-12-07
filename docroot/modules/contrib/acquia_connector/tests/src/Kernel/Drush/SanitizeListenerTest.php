<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_connector\Kernel\Drush;

use Drupal\acquia_connector\Drush\Listeners\SanitizeListener;
use Drupal\Tests\acquia_connector\Kernel\AcquiaConnectorTestBase;
use Drush\Event\SanitizeConfirmsEvent;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Event\ConsoleTerminateEvent;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

/**
 * Tests the Drush sql:sanitize listener.
 *
 * @group acquia_connector
 */
#[Group('acquia_connector')]
#[RunTestsInSeparateProcesses]
final class SanitizeListenerTest extends AcquiaConnectorTestBase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    if (!class_exists(SanitizeConfirmsEvent::class)) {
      $this->markTestSkipped('Drush 13.7 or later is not installed.');
    }
  }

  /**
   * Tests the confirmation message and the sanitize operation.
   */
  public function testSanitize(): void {
    $state = $this->container->get('state');
    $state->setMultiple([
      'acquia_connector.identifier' => 'ABC',
      'acquia_connector.key' => 'DEF',
      'acquia_connector.application_uuid' => 'a47ac10b-58cc-4372-a567-0e02b2c3d470',
      'acquia_connector.subscription_data' => ['active' => TRUE],
    ]);
    $listener = SanitizeListener::create($this->container);
    $input = new ArrayInput([]);
    $output = new BufferedOutput();

    $event = new SanitizeConfirmsEvent($input);
    $listener->onSanitizeConfirm($event);
    self::assertSame(['Remove Acquia Connector Keys.'], $event->getMessages());

    // Other commands and failed runs are ignored.
    $listener->onConsoleTerminate(new ConsoleTerminateEvent(new Command('sql:dump'), $input, $output, 0));
    $listener->onConsoleTerminate(new ConsoleTerminateEvent(new Command('sql:sanitize'), $input, $output, 1));
    self::assertSame('ABC', $state->get('acquia_connector.identifier'));

    $listener->onConsoleTerminate(new ConsoleTerminateEvent(new Command('sql:sanitize'), $input, $output, 0));
    self::assertNull($state->get('acquia_connector.identifier'));
    self::assertNull($state->get('acquia_connector.key'));
    self::assertNull($state->get('acquia_connector.application_uuid'));
    self::assertNull($state->get('acquia_connector.subscription_data'));
    self::assertStringContainsString('Removed Acquia Connector Keys.', $output->fetch());
  }

}
