<?php

declare(strict_types=1);

namespace Drupal\acquia_connector\Drush\Listeners;

use Drupal\acquia_connector\Command\RefreshSubscriptionCommand;
use Drupal\Core\State\StateInterface;
use Drush\Event\SanitizeConfirmsEvent;
use Symfony\Component\Console\Event\ConsoleTerminateEvent;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Removes the Acquia Connector keys when the database is sanitized.
 *
 * Drush 13.7 and later run sanitize plugins as event listeners. Earlier
 * versions use the hooks in
 * \Drupal\acquia_connector\Commands\SqlSanitizeCommands instead.
 */
#[AsEventListener(method: 'onSanitizeConfirm', priority: 0)]
#[AsEventListener(method: 'onConsoleTerminate', priority: 0)]
final class SanitizeListener {

  /**
   * Constructs a SanitizeListener object.
   *
   * @param \Drupal\Core\State\StateInterface $state
   *   The state service.
   */
  public function __construct(
    private readonly StateInterface $state,
  ) {}

  /**
   * Creates the listener from the Drupal container.
   *
   * @param \Symfony\Component\DependencyInjection\ContainerInterface $container
   *   The Drupal service container.
   *
   * @return static
   *   The listener.
   */
  public static function create(ContainerInterface $container): static {
    return new static($container->get('state'));
  }

  /**
   * Describes the sanitize operation before the user confirms it.
   *
   * @param \Drush\Event\SanitizeConfirmsEvent $event
   *   The confirmation event.
   */
  public function onSanitizeConfirm(SanitizeConfirmsEvent $event): void {
    $event->addMessage('Remove Acquia Connector Keys.');
  }

  /**
   * Removes the Acquia Connector keys after sql:sanitize ran.
   *
   * @param \Symfony\Component\Console\Event\ConsoleTerminateEvent $event
   *   The console terminate event.
   */
  public function onConsoleTerminate(ConsoleTerminateEvent $event): void {
    if ($event->getCommand()?->getName() !== 'sql:sanitize' || $event->getExitCode() !== 0) {
      return;
    }
    // Also removes any legacy state key data.
    $this->state->deleteMultiple(RefreshSubscriptionCommand::STATE_KEYS);
    (new SymfonyStyle($event->getInput(), $event->getOutput()))->success('Removed Acquia Connector Keys.');
  }

}
