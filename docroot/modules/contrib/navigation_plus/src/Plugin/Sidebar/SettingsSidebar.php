<?php

declare(strict_types=1);

namespace Drupal\navigation_plus\Plugin\Sidebar;

use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\navigation_plus\Attribute\Sidebar;
use Drupal\navigation_plus\ButtonBuilderTrait;
use Drupal\navigation_plus\Event\SettingsSidebarEvent;
use Drupal\navigation_plus\NavigationPlusUi;
use Drupal\navigation_plus\SidebarPluginBase;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * The Edit Mode settings panel.
 *
 * Aggregates each tool's buildSettings() plus the settings contributed via
 * SettingsSidebarEvent into a single right-rail panel, bound to Edit Mode.
 */
#[Sidebar(
  id: 'edit_mode_settings',
  label: new TranslatableMarkup('Edit mode settings'),
  side: 'right',
  weight: 0,
  mode: 'edit',
)]
final class SettingsSidebar extends SidebarPluginBase implements ContainerFactoryPluginInterface {

  use StringTranslationTrait;
  use ButtonBuilderTrait;

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected NavigationPlusUi $ui,
    protected EventDispatcherInterface $eventDispatcher,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('navigation_plus.ui'),
      $container->get('event_dispatcher'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $contents = [
      'header' => [
        '#type' => 'html_tag',
        '#tag' => 'h3',
        '#value' => $this->t('Edit mode settings'),
      ],
    ];

    // Aggregate per-tool settings.
    foreach ($this->ui->getToolPlugins() as $id => $tool) {
      $settings = $tool->buildSettings();
      if (!empty($settings)) {
        $contents[$id] = $settings;
      }
    }

    // Aggregate settings contributed by non-tool modules via the event.
    $event = $this->eventDispatcher->dispatch(new SettingsSidebarEvent(), SettingsSidebarEvent::class);
    $non_tool_settings = $event->getSettings();
    if (!empty($non_tool_settings)) {
      $contents = array_merge($contents, $non_tool_settings);
    }

    return $contents;
  }

  /**
   * {@inheritdoc}
   */
  public function buildToggleButton(): array {
    return $this->buildTopBarButton(
      'navigation-plus-settings',
      $this->t('Settings'),
      $this->t('Configure Edit Mode'),
      'navigation_plus',
      'gear',
      ['data-right-sidebar-button-for' => '#edit_mode_settings'],
    );
  }

}
