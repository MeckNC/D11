<?php

declare(strict_types=1);

namespace Drupal\meck_services_hero;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\layout_builder\Event\SectionComponentBuildRenderArrayEvent;
use Drupal\layout_builder\LayoutBuilderEvents;
use Drupal\layout_builder\SectionStorage\SectionStorageManagerInterface;
use Drupal\node\NodeInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Coordinates the hero and the Meck Layout Builder page title.
 */
final class LayoutHeading implements EventSubscriberInterface {

  public function __construct(
    private readonly RouteMatchInterface $route,
    private readonly ModuleHandlerInterface $modules,
    private readonly SectionStorageManagerInterface $storageManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      LayoutBuilderEvents::SECTION_COMPONENT_BUILD_RENDER_ARRAY => ['applyHeading', 0],
    ];
  }

  /**
   * Promotes only the first eligible hero when the page title is hidden.
   */
  public function applyHeading(SectionComponentBuildRenderArrayEvent $event): void {
    $component = $event->getComponent();
    $plugin = $component->getPluginId();
    $build = $event->getBuild();
    if ($event->inPreview() || !$build || !in_array($plugin, ['meck_services_hero', 'meck_layouts_page_title'], TRUE)) {
      return;
    }

    $contexts = $event->getContexts();
    $node = isset($contexts['layout_builder.entity']) ? $contexts['layout_builder.entity']->getContextValue() : NULL;
    $page = $this->route->getRouteName() === 'entity.node.canonical' ? $this->route->getParameter('node') : NULL;
    $cache = (new CacheableMetadata())->addCacheContexts(['route'])->addCacheTags(['config:core.extension']);
    $event->addCacheableDependency($cache);
    if (!$node instanceof NodeInterface || !$page instanceof NodeInterface || $node->id() !== $page->id()) {
      return;
    }
    $event->addCacheableDependency($node);
    if (!$this->modules->moduleExists('meck_page_title_color') || !self::titleHidden($node)) {
      return;
    }

    $storage = $this->storageManager->findByContext($contexts, $cache);
    $event->addCacheableDependency($cache);
    $first = NULL;
    if ($storage) {
      foreach ($storage->getSections() as $section) {
        foreach ($section->getComponents() as $candidate) {
          $settings = $candidate->get('configuration');
          if ($candidate->getPluginId() === 'meck_services_hero'
            && ($settings['heading_tag'] ?? '') === 'h1'
            && trim($settings['headline'] ?? '') !== '') {
            $first = $candidate->getUuid();
            break 2;
          }
        }
      }
    }

    if ($plugin === 'meck_services_hero' && $component->getUuid() === $first) {
      $build['content']['#heading_tag'] = 'h1';
    }
    elseif ($plugin === 'meck_layouts_page_title' && isset($build['content']['title'])) {
      if ($first !== NULL) {
        $event->setBuild([]);
        return;
      }
      $build['content']['title']['#attributes']['class'][] = 'visually-hidden';
    }
    $event->setBuild($build);
  }

  /**
   * Reads the Page Title Color hide flag.
   */
  private static function titleHidden(NodeInterface $node): bool {
    if ($node->hasField('field_page_title_color')) {
      $item = $node->get('field_page_title_color')->first();
      if ($item && $item->getDataDefinition()->getPropertyDefinition('hide_title')) {
        return (bool) $item->get('hide_title')->getValue();
      }
    }
    // Sandbox fixtures use the Page Title Color 1.1.0 checkbox fallback.
    return $node->hasField('field_hide_page_title')
      && (bool) $node->get('field_hide_page_title')->value;
  }

}
