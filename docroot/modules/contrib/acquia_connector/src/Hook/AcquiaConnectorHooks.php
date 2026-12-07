<?php

declare(strict_types=1);

namespace Drupal\acquia_connector\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Link;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;

/**
 * General hook implementations for the Acquia Connector module.
 */
final class AcquiaConnectorHooks {

  use StringTranslationTrait;

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help($route_name): ?string {
    switch ($route_name) {
      case 'help.page.acquia_connector':
        $output = '<h2>' . $this->t('Acquia Connector') . '</h2>';
        $output .= '<p>' . $this->t('The Acquia Connector module allows you to connect your site to Acquia.') . '<p>';
        $output .= '<p>' . Link::fromTextAndUrl($this->t('Read more about the installation and use of the Acquia Connector module on the Acquia Library'), Url::fromUri('https://docs.acquia.com/cloud-platform/onboarding/install/', []))->toString() . '</p>';

        $output .= '<dt>' . $this->t('Receive updates from Acquia Subscription') . '</dt>';
        $output .= '<dd>' . $this->t('Receive dynamic updates on the Network Settings page from Acquia.com about your subscription and new features.') . '</dd>';

        $output .= '</dl>';

        return $output;
    }
    return NULL;
  }

  /**
   * Implements hook_theme().
   */
  #[Hook('theme')]
  public function theme(): array {
    return [
      'acquia_connector_banner' => [
        'render element' => 'form',
        'template' => 'acquia_connector_banner',
      ],
    ];
  }

}
