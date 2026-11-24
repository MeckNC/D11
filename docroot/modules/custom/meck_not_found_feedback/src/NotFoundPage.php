<?php

declare(strict_types=1);

namespace Drupal\meck_not_found_feedback;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\meck_not_found_feedback\EventSubscriber\NotFoundFlag;
use Drupal\node\NodeInterface;
use Drupal\path_alias\AliasManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Knows the site's 404 page and whether this response is a "page not found".
 *
 * Used by the block (preview when its page is viewed directly) and to hide
 * the "Was this page helpful?" widget (meck_page_feedback) on 404 pages.
 */
final class NotFoundPage {

  /**
   * The Page feedback block plugin ID (meck_page_feedback).
   */
  public const PAGE_FEEDBACK_PLUGIN = 'meck_page_feedback';

  /**
   * The page feedback render key added by its automatic placement.
   */
  public const PAGE_FEEDBACK_KEY = 'meck_page_feedback';

  public function __construct(
    protected ConfigFactoryInterface $configFactory,
    protected AliasManagerInterface $aliasManager,
    protected RequestStack $requestStack,
    protected RouteMatchInterface $routeMatch,
  ) {}

  /**
   * The node ID set as the site's 404 page (Basic site settings), or NULL.
   */
  public function nodeId(): ?int {
    $path = trim((string) $this->configFactory->get('system.site')->get('page.404'));
    if ($path === '') {
      return NULL;
    }
    $path = '/' . ltrim($path, '/');
    $system = $this->aliasManager->getPathByAlias($path);
    return preg_match('#^/node/(\d+)$#', $system, $m) ? (int) $m[1] : NULL;
  }

  /**
   * Whether the main request ended in a "page not found".
   */
  public function isNotFound(): bool {
    $main = $this->requestStack->getMainRequest();
    if ($main && $main->attributes->get(NotFoundFlag::ATTRIBUTE)) {
      return TRUE;
    }
    return $this->routeMatch->getRouteName() === 'system.404';
  }

  /**
   * Whether the route edits a node-specific Layout Builder override.
   */
  public function isNodeLayoutOverride(): bool {
    return str_starts_with((string) $this->routeMatch->getRouteName(), 'layout_builder.overrides.node.');
  }

  /**
   * The node being viewed or whose layout is being edited, or NULL.
   */
  public function currentNode(): ?NodeInterface {
    $route = (string) $this->routeMatch->getRouteName();
    if (!in_array($route, ['entity.node.canonical', 'entity.node.latest_version', 'entity.node.revision'], TRUE) && !$this->isNodeLayoutOverride()) {
      return NULL;
    }
    $node = $this->routeMatch->getParameter('node');
    return $node instanceof NodeInterface ? $node : NULL;
  }

  /**
   * Whether a node is the site's 404 page.
   */
  public function isNotFoundNode(?NodeInterface $node): bool {
    $id = $this->nodeId();
    return $node !== NULL && $id !== NULL && (int) $node->id() === $id;
  }

  /**
   * Whether a node's own layout (Layout Builder override) holds a block.
   */
  public static function layoutHolds(NodeInterface $node, string $plugin_id): bool {
    if (!$node->hasField('layout_builder__layout') || $node->get('layout_builder__layout')->isEmpty()) {
      return FALSE;
    }
    foreach ($node->get('layout_builder__layout') as $item) {
      $section = $item->section ?? NULL;
      if (!$section) {
        continue;
      }
      foreach ($section->getComponents() as $component) {
        if ($component->getPluginId() === $plugin_id) {
          return TRUE;
        }
      }
    }
    return FALSE;
  }

  /**
   * Whether "Was this page helpful?" should be hidden on this response.
   *
   * Hidden on every 404 response and on the node set as the site's 404 page
   * (also when that node is viewed directly).
   *
   * @param \Drupal\Core\Cache\CacheableMetadata|null $cache
   *   Receives the cache metadata of the decision.
   */
  public function hidePageFeedback(?CacheableMetadata $cache = NULL): bool {
    $cache?->addCacheTags(['config:system.site'])->addCacheContexts(['route']);
    return $this->isNotFound() || $this->isNotFoundNode($this->currentNode());
  }

}
