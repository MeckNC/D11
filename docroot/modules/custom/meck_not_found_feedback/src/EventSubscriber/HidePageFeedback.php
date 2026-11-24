<?php

declare(strict_types=1);

namespace Drupal\meck_not_found_feedback\EventSubscriber;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\meck_not_found_feedback\NotFoundPage;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Hides a Page feedback block placed in Layout Builder on 404 pages.
 *
 * Runs after Layout Builder builds the component (priority 100). The event
 * name is a string so this works when Layout Builder is not installed.
 */
final class HidePageFeedback implements EventSubscriberInterface {

  public function __construct(protected NotFoundPage $notFoundPage) {}

  /**
   * Empties the Page feedback component on 404 pages.
   *
   * @param \Drupal\layout_builder\Event\SectionComponentBuildRenderArrayEvent $event
   *   The event.
   */
  public function onBuildRender(object $event): void {
    if (!method_exists($event, 'getPlugin') || $event->inPreview()) {
      return;
    }
    $plugin = $event->getPlugin();
    if (!$plugin || $plugin->getPluginId() !== NotFoundPage::PAGE_FEEDBACK_PLUGIN) {
      return;
    }
    $cache = new CacheableMetadata();
    $hide = $this->notFoundPage->hidePageFeedback($cache);
    $event->addCacheableDependency($cache);
    if ($hide) {
      $event->setBuild([]);
    }
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return ['section_component.build.render_array' => ['onBuildRender', 50]];
  }

}
