<?php

declare(strict_types=1);

namespace Drupal\acquia_dam_webhooks\Drush\Commands;

use Drupal\acquia_dam_webhooks\Webhook\WebhookManager;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drush\Attributes as CLI;
use Drush\Commands\DrushCommands;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Drush commands for managing Acquia DAM webhook configurations.
 */
final class WebhookDrushCommands extends DrushCommands {

  /**
   * Constructs a new WebhookDrushCommands object.
   *
   * @param \Drupal\acquia_dam_webhooks\Webhook\WebhookManager $webhookManager
   *   The webhook manager service.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory service.
   */
  public function __construct(
    private readonly WebhookManager $webhookManager,
    private readonly ConfigFactoryInterface $configFactory,
  ) {
    parent::__construct();
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new static(
      $container->get('acquia_dam_webhooks.webhook_manager'),
      $container->get('config.factory'),
    );
  }

  /**
   * Registers webhook configurations with Acquia DAM.
   *
   * Uses a find-or-claim strategy that reuses existing webhook configurations
   * before creating new ones, avoiding the 10-configuration cap on the shared
   * DAM account.
   *
   * @param array $options
   *   An associative array of options whose values come from cli, aliases,
   *   config, etc.
   *
   * @command acquia-dam:webhook-register
   * @aliases ad:wr
   *
   * @option force
   *   Re-register even if a webhook ID is already stored.
   * @option type
   *   Comma-separated list of event types to register. Defaults to all
   *   configured types. Available: asset_deleted,
   *   asset_expiration_date_updated, asset_metadata_value_updated,
   *   asset_release_date_updated, asset_version_added, asset_created.
   * @option essential
   *   Register only the essential event types: asset_deleted,
   *   asset_metadata_value_updated, asset_version_added.
   * @option all_events
   *   Register all event types.
   *
   * @usage acquia-dam:webhook-register
   *   Register all configured webhook event types.
   * @usage acquia-dam:webhook-register --essential
   *   Register only the 3 essential event types.
   * @usage acquia-dam:webhook-register --all_events
   *   Register all event types.
   * @usage acquia-dam:webhook-register --type=asset_deleted,asset_version_added
   *   Register specific event types only.
   * @usage acquia-dam:webhook-register --force
   *   Force re-registration, replacing existing registrations.
   */
  #[CLI\Command(name: 'acquia-dam:webhook-register', aliases: ['ad:wr'])]
  #[CLI\Option(name: 'force', description: 'Re-register even if a webhook ID is already stored.')]
  #[CLI\Option(name: 'type', description: 'Comma-separated list of event types to register. Defaults to all configured types. Available: asset_deleted, asset_expiration_date_updated, asset_metadata_value_updated, asset_release_date_updated, asset_version_added, asset_created.')]
  #[CLI\Option(name: 'essential', description: 'Register only the essential event types: asset_deleted, asset_metadata_value_updated, asset_version_added.')]
  #[CLI\Option(name: 'all_events', description: 'Register all event types.')]
  #[CLI\Usage(name: 'acquia-dam:webhook-register', description: 'Register all configured webhook event types.')]
  #[CLI\Usage(name: 'acquia-dam:webhook-register --essential', description: 'Register only the 3 essential event types.')]
  #[CLI\Usage(name: 'acquia-dam:webhook-register --all_events', description: 'Register all event types.')]
  #[CLI\Usage(name: 'acquia-dam:webhook-register --type=asset_deleted,asset_version_added', description: 'Register specific event types only.')]
  #[CLI\Usage(name: 'acquia-dam:webhook-register --force', description: 'Force re-registration, replacing existing registrations.')]
  #[CLI\Help(description: 'Registers webhook configurations with Acquia DAM using a find-or-claim strategy (reuses existing webhooks before creating new ones to avoid the 10-configuration cap).')]
  public function register(
    array $options = [
      'force' => FALSE,
      'type' => NULL,
      'essential' => FALSE,
      'all_events' => FALSE,
    ],
  ): void {

    // Resolve which event types to register.
    if ($options['essential']) {
      $types = $this->webhookManager->getEssentialEventTypes();
      $this->output()->writeln('Registering essential event types only: ' . implode(', ', $types));
    }
    elseif ($options['all_events']) {
      $types = $this->webhookManager->getEventTypes();
      $this->output()->writeln('Registering all event types: ' . implode(', ', $types));
    }
    elseif (!empty($options['type'])) {
      $types   = array_map('trim', explode(',', $options['type']));
      $valid   = $this->webhookManager->getEventTypes();
      $invalid = array_diff($types, $valid);
      if (!empty($invalid)) {
        $this->output()->writeln('<error>Unknown event type(s): ' . implode(', ', $invalid) . '. Valid types: ' . implode(', ', $valid) . '</error>');
        return;
      }
      $this->output()->writeln('Registering selected event types: ' . implode(', ', $types));
    }
    else {
      // Use config default.
      $types = NULL;
    }

    // Temporarily override config if a specific type list was requested.
    if ($types !== NULL) {
      $this->configFactory
        ->getEditable('acquia_dam_webhooks.settings')
        ->set('webhook_event_types', $types)
        ->save();
    }

    $registered = $this->webhookManager->register((bool) $options['force']);

    // Restore full event type list if we overrode it.
    if ($types !== NULL) {
      $this->configFactory
        ->getEditable('acquia_dam_webhooks.settings')
        ->set('webhook_event_types', $this->webhookManager->getEventTypes())
        ->save();
    }

    if (empty($registered)) {
      $this->output()->writeln('<comment>No webhooks registered. All requested types may already exist (use --force) or the API call failed. Check the Drupal log.</comment>');
      return;
    }

    $this->output()->writeln('Event type: Webhook configuration ID');
    foreach ($registered as $type => $id) {
      $this->output()->writeln("$type: $id");
    }
    $this->output()->writeln(sprintf('<info>Registered %d webhook(s).</info>', count($registered)));
  }

  /**
   * Deregister all DAM webhooks and clear stored State and configuration.
   *
   * Removes every registered webhook configuration from Acquia DAM, clears
   * all stored IDs and secrets from Drupal State, and resets the enabled
   * webhook_event_types configuration so cron / sync will not re-register.
   *
   * @command acquia-dam:webhook-deregister
   * @aliases ad:wd
   *
   * @usage acquia-dam:webhook-deregister
   *   Deregister all DAM webhooks and clear stored State and configuration.
   */
  #[CLI\Command(name: 'acquia-dam:webhook-deregister', aliases: ['ad:wd'])]
  #[CLI\Usage(name: 'acquia-dam:webhook-deregister', description: 'Deregister all DAM webhooks and clear stored State and configuration.')]
  #[CLI\Help(description: 'Removes every registered webhook configuration from Acquia DAM and clears all stored IDs and secrets from Drupal State.')]
  public function deregister(): void {
    $stored_ids = $this->webhookManager->getStoredWebhookIds();

    // Clear the enabled event types from configuration even when nothing is
    // registered, otherwise cron / sync could silently re-register them.
    $this->configFactory
      ->getEditable('acquia_dam_webhooks.settings')
      ->set('webhook_event_types', [])
      ->save();

    if (empty($stored_ids)) {
      $this->output()->writeln('No registered webhooks found. Nothing to deregister.');
      return;
    }

    $this->webhookManager->deregisterAll();
    $this->output()->writeln('<info>All webhooks deregistered and cleared from State and configuration.</info>');
  }

  /**
   * Reconcile stored webhook IDs with Acquia DAM.
   *
   * Fetches the webhook list from DAM and re-registers any missing event types.
   *
   * @command acquia-dam:webhook-sync
   * @aliases ad:ws
   *
   * @usage acquia-dam:webhook-sync
   *   Reconcile stored webhook IDs with Acquia DAM.
   */
  #[CLI\Command(name: 'acquia-dam:webhook-sync', aliases: ['ad:ws'])]
  #[CLI\Usage(name: 'acquia-dam:webhook-sync', description: 'Reconcile stored webhook IDs with Acquia DAM.')]
  #[CLI\Help(description: 'Fetches the webhook list from DAM and re-registers any missing event types.')]
  public function sync(): void {
    $summary = $this->webhookManager->syncFromDam();

    foreach ($summary['ok'] ?? [] as $type) {
      $this->output()->writeln("- OK: $type");
    }
    foreach ($summary['repaired'] ?? [] as $type) {
      $this->output()->writeln("- Re-registered: $type");
    }
    foreach ($summary['failed'] ?? [] as $type) {
      $this->output()->writeln("- FAILED: $type");
    }

    if (empty($summary['failed'])) {
      $this->output()->writeln('<info>Sync complete.</info>');
    }
    else {
      $this->output()->writeln('<error>Some webhooks could not be re-registered. Check the Drupal log.</error>');
    }
  }

  /**
   * Ping each registered webhook to verify the delivery URL is reachable.
   *
   * Sends a ping to every registered webhook configuration. A successful ping
   * confirms the URL is publicly reachable.
   *
   * @command acquia-dam:webhook-ping
   * @aliases ad:wp
   *
   * @usage acquia-dam:webhook-ping
   *   Ping each registered webhook to verify the delivery URL is reachable.
   */
  #[CLI\Command(name: 'acquia-dam:webhook-ping', aliases: ['ad:wp'])]
  #[CLI\Usage(name: 'acquia-dam:webhook-ping', description: 'Ping each registered webhook to verify the delivery URL is reachable.')]
  #[CLI\Help(description: 'Sends a ping to every registered webhook configuration. A successful ping confirms the URL is publicly reachable.')]
  public function ping(): void {
    if (empty($this->webhookManager->getStoredWebhookIds())) {
      $this->output()->writeln('<comment>No registered webhooks. Run acquia-dam:webhook-register first.</comment>');
      return;
    }
    $results = $this->webhookManager->pingAll();
    $all_ok  = TRUE;
    $rows    = [];
    foreach ($results as $type => $ok) {
      $rows[] = [$type, $ok ? '✓ OK' : '✗ FAILED'];
      $all_ok = $all_ok && $ok;
    }
    foreach ($rows as $row) {
      $this->output()->writeln(implode(': ', $row));
    }
    if ($all_ok) {
      $this->output()->writeln('<info>All webhooks responded to ping.</info>');
    }
    else {
      $this->output()->writeln('<error>One or more webhooks failed to ping. Check the log and verify the delivery URL is public.</error>');
    }
  }

  /**
   * Display the current webhook registration status (no API calls).
   *
   * Shows the delivery URL and stored webhook configuration ID for each event
   * type.
   *
   * @command acquia-dam:webhook-status
   * @aliases ad:wst
   *
   * @usage acquia-dam:webhook-status
   *   Display the current webhook registration status.
   */
  #[CLI\Command(name: 'acquia-dam:webhook-status', aliases: ['ad:wst'])]
  #[CLI\Usage(name: 'acquia-dam:webhook-status', description: 'Display the current webhook registration status (no API calls).')]
  #[CLI\Help(description: 'Shows the delivery URL and stored webhook configuration ID for each event type.')]
  public function status(): void {
    $stored = $this->webhookManager->getStoredWebhookIds();
    $this->output()->writeln('Event type: Webhook configuration ID: Status');
    foreach ($this->webhookManager->getEventTypes() as $type) {
      $id = $stored[$type] ?? NULL;
      $this->output()->writeln($type . ': ' . ($id ?? 'Not registered') . ': ' . ($id ? 'Registered' : '-'));
    }

    if (empty($stored)) {
      $this->output()->writeln('No webhooks registered. Run: drush acquia-dam:webhook-register');
    }
  }

}
