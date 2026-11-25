<?php

declare(strict_types=1);

namespace Drupal\acquia_dam_webhooks\Hook;

use Drupal\acquia_dam_webhooks\Webhook\WebhookManager;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\Core\State\StateInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;

/**
 * Hook implementations for the Acquia DAM Webhooks module.
 */
class AcquiaDamWebhooksHooks {

  use StringTranslationTrait;

  /**
   * Constructs an AcquiaDamWebhooksHooks object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory.
   * @param \Drupal\Core\State\StateInterface $state
   *   The state service.
   * @param \Drupal\Core\Logger\LoggerChannelInterface $logger
   *   The logger channel.
   * @param \Drupal\acquia_dam_webhooks\Webhook\WebhookManager $webhookManager
   *   The webhook manager service.
   */
  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
    private readonly StateInterface $state,
    private readonly LoggerChannelInterface $logger,
    private readonly WebhookManager $webhookManager,
  ) {}

  /**
   * Implements hook_cron().
   *
   * Periodically verifies webhook health and re-registers any orphaned
   * configurations. Frequency is configurable via the webhook_sync_frequency
   * setting.
   */
  #[Hook('cron')]
  public function cron(): void {
    $config = $this->configFactory->get('acquia_dam_webhooks.settings');
    if (!$config->get('webhook_enabled')) {
      return;
    }

    $last_sync    = (int) $this->state->get('acquia_dam_webhooks.webhook_last_sync', 0);
    $request_time = \Drupal::time()->getRequestTime();
    $frequency    = (int) $config->get('webhook_sync_frequency') ?: 86400;

    if (($request_time - $last_sync) > $frequency) {
      try {
        $this->webhookManager->syncFromDam();
        $this->state->set('acquia_dam_webhooks.webhook_last_sync', $request_time);
      }
      catch (\Exception $e) {
        $this->logger->error(
          'Webhook health check failed during cron: @msg',
          ['@msg' => $e->getMessage()]
        );
      }
    }
  }

  /**
   * Implements hook_form_FORM_ID_alter() for acquia_dam_config.
   *
   * Injects credential-rotation logic into the parent module's configuration
   * form so that when the API token is changed, existing webhook registrations
   * are deregistered with the old token and re-registered with the new one.
   */
  #[Hook('form_acquia_dam_config_alter')]
  public function formAcquiaDamConfigAlter(array &$form, FormStateInterface $form_state, string $form_id): void {
    array_unshift($form['#submit'], [static::class, 'configFormPreSubmit']);
    $form['#submit'][] = [static::class, 'configFormPostSubmit'];
  }

  /**
   * Pre-submit handler: deregisters webhooks before the new token is written.
   *
   * At this point the old token is still in State, so the DELETE API calls to
   * Acquia DAM will still authenticate successfully.
   *
   * Note: This is a static method because form submit callbacks must be
   * serializable. It uses the container directly for services that cannot
   * be passed via constructor injection.
   */
  public static function configFormPreSubmit(array &$form, FormStateInterface $form_state): void {
    $state     = \Drupal::state();
    $old_token = $state->get('acquia_dam_token', '');
    $new_token = (string) $form_state->getValue('access_token');

    if (!$new_token || $new_token === $old_token) {
      return;
    }

    $config           = \Drupal::config('acquia_dam_webhooks.settings');
    $webhooks_enabled = (bool) $config->get('webhook_enabled');

    if (!$webhooks_enabled) {
      return;
    }

    /** @var \Drupal\acquia_dam_webhooks\Webhook\WebhookManager $manager */
    $manager = \Drupal::service('acquia_dam_webhooks.webhook_manager');

    if (empty($manager->getStoredWebhookIds())) {
      return;
    }

    $form_state->set('acquia_dam_webhooks_token_rotated', TRUE);

    try {
      $manager->deregisterAll();
    }
    catch (\Exception $e) {
      \Drupal::logger('acquia_dam_webhooks')->warning(
        'Could not deregister webhooks before token rotation: @msg',
        ['@msg' => $e->getMessage()]
      );
    }
  }

  /**
   * Post-submit handler: re-registers webhooks after the new token is saved.
   *
   * Note: This is a static method because form submit callbacks must be
   * serializable. It uses the container directly for services that cannot
   * be passed via constructor injection.
   */
  public static function configFormPostSubmit(array &$form, FormStateInterface $form_state): void {
    if (!$form_state->get('acquia_dam_webhooks_token_rotated')) {
      return;
    }

    /** @var \Drupal\acquia_dam_webhooks\Webhook\WebhookManager $manager */
    $manager = \Drupal::service('acquia_dam_webhooks.webhook_manager');

    try {
      $manager->register();
    }
    catch (\Exception $e) {
      \Drupal::logger('acquia_dam_webhooks')->warning(
        'Could not re-register webhooks after token rotation: @msg',
        ['@msg' => $e->getMessage()]
      );
      \Drupal::messenger()->addWarning(t(
        'API token saved but webhook re-registration failed. Visit <a href=":url">Webhook settings</a> to re-register manually.',
        [':url' => Url::fromRoute('acquia_dam_webhooks.configuration')->toString()],
      ));
    }
  }

}
