<?php

declare(strict_types=1);

namespace Drupal\acquia_connector\Hook;

use Drupal\acquia_connector\Subscription;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;

/**
 * Toolbar hook implementations for the Acquia Connector module.
 */
final class AcquiaConnectorToolbarHooks {

  use StringTranslationTrait;

  /**
   * Constructs an AcquiaConnectorToolbarHooks object.
   *
   * @param \Drupal\Core\Session\AccountInterface $currentUser
   *   The current user.
   * @param \Drupal\acquia_connector\Subscription $subscription
   *   The Acquia subscription service.
   */
  public function __construct(
    private AccountInterface $currentUser,
    private Subscription $subscription,
  ) {}

  /**
   * Implements hook_toolbar().
   */
  #[Hook('toolbar')]
  public function toolbar(): array {
    if (!$this->currentUser->hasPermission('view acquia connector toolbar')) {
      return [];
    }

    $link = [
      '#type' => 'link',
      '#attributes' => [
        'class' => [
          'toolbar-icon',
        ],
      ],
    ];

    if ($this->subscription->isActive()) {
      $subscription_data = $this->subscription->getSubscription();
      if (isset($subscription_data['active']) && $subscription_data['active'] !== FALSE) {
        $link['#title'] = $this->t('Subscription active');
        $link['#attributes']['class'][] = 'acquia-active-subscription';
      }
      $link['#url'] = Url::fromUri('https://cloud.acquia.com/app/develop/applications/' . $this->subscription->getSettings()->getApplicationUuid());
    }

    if (empty($link['#url'])) {
      $link['#title'] = $this->t('Subscription not active');
      $link['#attributes']['class'][] = 'acquia-inactive-subscription';
      $link['#url'] = Url::fromRoute('acquia_connector.setup_oauth');
    }

    return [
      'acquia_connector' => [
        '#type' => 'toolbar_item',
        'tab' => $link,
        '#weight' => 200,
        '#cache' => [
          'tags' => ['acquia_connector_subscription'],
        ],
        '#attached' => [
          'library' => [
            'acquia_connector/acquia_connector.icons',
          ],
        ],
      ],
    ];
  }

}
