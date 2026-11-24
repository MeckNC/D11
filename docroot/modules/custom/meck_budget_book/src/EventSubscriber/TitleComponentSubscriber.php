<?php

namespace Drupal\meck_budget_book\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Hides a page title component in the layout of the H1 budget page (1.4.2).
 *
 * The meck theme's page title banner (the purple box with the page name) is
 * the Datum "Page title" component, datum_block:page-title. When it is part
 * of a node's Layout Builder layout, hook_block_access() does not see it
 * (that hook is for blocks in theme regions), so this runs after Layout
 * Builder builds each component: on the node's own page, when the node's
 * Budget book block prints the H1, a page title component renders nothing.
 * In the Layout Builder editor (preview) it still shows, so editors can see
 * and remove it.
 */
class TitleComponentSubscriber implements EventSubscriberInterface {

  /**
   * LayoutBuilderEvents::SECTION_COMPONENT_BUILD_RENDER_ARRAY, as a string so
   * this class loads when Layout Builder is not installed.
   */
  const EVENT = 'section_component.build.render_array';

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    // After Layout Builder's own subscriber (priority 100) built the block.
    return [self::EVENT => ['onBuild', 50]];
  }

  /**
   * Empties a page title component on the H1 budget page.
   *
   * @param \Drupal\layout_builder\Event\SectionComponentBuildRenderArrayEvent $event
   *   The event.
   */
  public function onBuild($event): void {
    if ($event->inPreview()) {
      return;
    }
    $plugin = $event->getPlugin();
    if (!$plugin || !_meck_budget_book_is_title_plugin((string) $plugin->getPluginId())) {
      return;
    }
    $event->getCacheableMetadata()->addCacheContexts(['route']);
    $contexts = $event->getContexts();
    $entity = isset($contexts['layout_builder.entity']) && $contexts['layout_builder.entity']->hasContextValue()
      ? $contexts['layout_builder.entity']->getContextValue() : NULL;
    if ($entity instanceof \Drupal\Core\Entity\FieldableEntityInterface && $entity->getEntityTypeId() === 'node' && _meck_budget_book_node_h1($entity)) {
      $event->getCacheableMetadata()->addCacheableDependency($entity);
      $event->setBuild([]);
    }
  }

}
