<?php

declare(strict_types=1);

namespace Drupal\acquia_connector\Hook;

use Drupal\acquia_connector\Subscription;
use Drupal\Core\Extension\Requirement\RequirementSeverity;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;

/**
 * Requirements hook implementations for the Acquia Connector module.
 *
 * Drupal 11.2 and later invoke these methods as hooks. The procedural
 * hook_requirements() and hook_requirements_alter() implementations call them
 * on earlier versions.
 */
final class AcquiaConnectorRequirementsHooks {

  use StringTranslationTrait;

  /**
   * Constructs an AcquiaConnectorRequirementsHooks object.
   *
   * @param \Drupal\acquia_connector\Subscription $subscription
   *   The Acquia subscription service.
   */
  public function __construct(
    private Subscription $subscription,
  ) {}

  /**
   * Implements hook_runtime_requirements().
   */
  #[Hook('runtime_requirements')]
  public function runtime(): array {
    $requirements = [];
    $has_credentials = $this->subscription->hasCredentials();

    // Inform users on subscription status. Either we know they are active,
    // or we know they have credentials but not active (not set up yet) or
    // we have credentials but an inactive subscription (either bad
    // credentials or expired subscription).
    if ($this->subscription->isActive()) {
      $requirements['acquia_subscription_status'] = [
        'title' => $this->t('Acquia Subscription status'),
        'severity' => $this->severity('ok'),
        'value' => $this->t('Active'),
        'description' => $this->t('You can <a href=":refresh-status">manually refresh the subscription status</a>.', [
          ':refresh-status' => Url::fromRoute('acquia_connector.refresh_status', [], ['absolute' => TRUE])
            ->toString(),
        ]),
      ];
    }
    elseif (!$has_credentials) {
      $requirements['acquia_subscription_status'] = [
        'title' => $this->t('Acquia Subscription status'),
        'severity' => $this->severity('warning'),
        'value' => $this->t('Unknown'),
        'description' => $this->t('You did not complete your signup to Acquia. You can provide the subscription identifier and the subscription key at the <a href=":settings">Acquia settings</a> page or try to <a href=":refresh-status">manually refresh the subscription status</a>.', [
          ':settings' => Url::fromRoute('acquia_connector.settings')
            ->toString(),
          ':refresh-status' => Url::fromRoute('acquia_connector.refresh_status')
            ->toString(),
        ]),
      ];
    }
    else {
      // Should get cached data if it exists.
      $subscription_data = $this->subscription->getSubscription();
      $href = isset($subscription_data['uuid']) ? 'https://cloud.acquia.com/app/develop/applications/' . $subscription_data['uuid'] : 'https://cloud.acquia.com';
      $requirements['acquia_subscription_status'] = [
        'title' => $this->t('Acquia Subscription status'),
        'severity' => $this->severity('warning'),
        'value' => $this->t('Inactive'),
        'description' => $this->t('Your subscription is expired or you are using an invalid identifier and key pair. You can check the subscription identifier and the subscription key at the <a href=":settings">Acquia settings</a> page or try to <a href=":refresh-status">manually refresh the subscription status</a>. Check <a href=":acquia-network">your subscription on the Acquia Subscription</a> for further status information.', [
          ':settings' => Url::fromRoute('acquia_connector.settings')
            ->toString(),
          ':refresh-status' => Url::fromRoute('acquia_connector.refresh_status')
            ->toString(),
          ':acquia-network' => $href,
        ]),
      ];
    }

    return $requirements;
  }

  /**
   * Implements hook_runtime_requirements_alter().
   */
  #[Hook('runtime_requirements_alter')]
  public function runtimeAlter(array &$requirements): void {
    $php_severity = $requirements['php']['severity'] ?? NULL;
    // Customers always use a supported version of PHP on the Acquia Platform.
    if ($php_severity === $this->severity('error')) {
      $requirements['php']['severity'] = $this->severity('warning');
      $requirements['php']['description'] = $this->t('<p>@requirement</p><p>As part of your subscription, Acquia supports older versions of PHP in an effort to provide additional
     time for our customers to make the transition to a supported version. Read our <a href="https://docs.acquia.com/cloud-platform/manage/php/">PHP Documentation</a> for more information.</p>',
        [
          '@requirement' => $requirements['php']['description'] ?? '',
        ]);
    }
  }

  /**
   * Gets a requirement severity in the form the running core expects.
   *
   * The RequirementSeverity enum was added in Drupal 11.2 and is the only
   * accepted form in Drupal 12. Earlier versions use the REQUIREMENT_*
   * constants, which have the same integer values as the enum cases. The
   * integers are used here because those constants are only defined once
   * core/includes/install.inc is loaded.
   *
   * @param string $level
   *   One of 'ok', 'warning' or 'error'.
   *
   * @return \Drupal\Core\Extension\Requirement\RequirementSeverity|int
   *   The severity.
   */
  private function severity(string $level) {
    $value = match ($level) {
      'ok' => 0,
      'warning' => 1,
      'error' => 2,
    };
    return enum_exists(RequirementSeverity::class) ? RequirementSeverity::from($value) : $value;
  }

}
