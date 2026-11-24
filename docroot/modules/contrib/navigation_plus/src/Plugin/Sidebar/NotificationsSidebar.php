<?php

declare(strict_types=1);

namespace Drupal\navigation_plus\Plugin\Sidebar;

use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\navigation_plus\Attribute\Sidebar;
use Drupal\navigation_plus\ButtonBuilderTrait;
use Drupal\navigation_plus\SidebarPluginBase;

/**
 * The notification history panel.
 *
 * A right-rail panel bound to Edit Mode that displays the notification history
 * managed client-side by notifications-sidebar.js.
 */
#[Sidebar(
  id: 'notifications',
  label: new TranslatableMarkup('Notifications'),
  side: 'right',
  weight: 10,
  sidebar_type: 'notifications',
  mode: 'edit',
)]
final class NotificationsSidebar extends SidebarPluginBase {

  use StringTranslationTrait;
  use ButtonBuilderTrait;

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    return [
      'contents' => [
        '#type' => 'container',
        '#attributes' => ['class' => ['notifications-content']],
        'header_wrapper' => [
          '#type' => 'container',
          '#attributes' => ['class' => ['header-wrapper']],
          'header' => [
            '#type' => 'html_tag',
            '#tag' => 'h3',
            '#value' => $this->t('History'),
          ],
          'clear_button' => [
            '#type' => 'html_tag',
            '#tag' => 'button',
            '#value' => $this->t('Clear All'),
            '#attributes' => [
              'id' => 'clear-notifications',
              'class' => ['button'],
            ],
          ],
        ],
        'list' => [
          '#type' => 'html_tag',
          '#tag' => 'div',
          '#value' => '',
          '#attributes' => [
            'class' => ['notifications-list'],
          ],
        ],
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildToggleButton(): array {
    return $this->buildTopBarButton(
      'navigation-plus-notifications',
      $this->t('Notifications'),
      $this->t('View notification history'),
      'navigation_plus',
      'bell',
      ['data-right-sidebar-button-for' => '#notifications'],
    );
  }

}
