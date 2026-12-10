<?php

declare(strict_types=1);

namespace Drupal\meck_page_feedback;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ImmutableConfig;
use Drupal\Core\Entity\EntityDisplayRepositoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Path\PathMatcherInterface;
use Drupal\Core\Theme\ThemeManagerInterface;
use Drupal\node\NodeInterface;
use Drupal\path_alias\AliasManagerInterface;

/**
 * Decides where the feedback widget shows.
 *
 * Automatic placement adds the widget after the node's full view (after the
 * Layout Builder sections) for the chosen content types, except on excluded
 * paths. It is skipped when the Page feedback block is also placed on that
 * page by hand (Layout Builder or Block layout), so it never shows twice.
 */
class FeedbackPlacement {

  /**
   * The block plugin ID.
   */
  public const PLUGIN_ID = 'meck_page_feedback';

  public function __construct(
    protected ConfigFactoryInterface $configFactory,
    protected PathMatcherInterface $pathMatcher,
    protected AliasManagerInterface $aliasManager,
    protected EntityTypeManagerInterface $entityTypeManager,
    protected ThemeManagerInterface $themeManager,
    protected EntityDisplayRepositoryInterface $displayRepository,
  ) {}

  /**
   * The module settings.
   */
  public function settings(): ImmutableConfig {
    return $this->configFactory->get('meck_page_feedback.settings');
  }

  /**
   * Whether automatic placement is on for this node's type.
   */
  public function typeEnabled(NodeInterface $node): bool {
    $settings = $this->settings();
    return (bool) $settings->get('auto_enabled') && in_array($node->bundle(), (array) $settings->get('node_types'), TRUE);
  }

  /**
   * The node's path (alias when there is one).
   */
  public function nodePath(NodeInterface $node): string {
    $system = '/node/' . $node->id();
    return $this->aliasManager->getAliasByPath($system, $node->language()->getId());
  }

  /**
   * Whether a path matches "Paths to leave out".
   */
  public function pathExcluded(string $path): bool {
    $patterns = trim((string) $this->settings()->get('exclude_paths'));
    if ($patterns === '' || $path === '') {
      return FALSE;
    }
    return $this->pathMatcher->matchPath(mb_strtolower($path), mb_strtolower($patterns));
  }

  /**
   * Whether a path (alias or /node/N) matches "Paths to exclude".
   */
  public function excluded(NodeInterface $node): bool {
    foreach (array_unique([$this->nodePath($node), '/node/' . $node->id()]) as $path) {
      if ($this->pathExcluded($path)) {
        return TRUE;
      }
    }
    return FALSE;
  }

  /**
   * Whether automatic placement applies to this node.
   */
  public function autoApplies(NodeInterface $node): bool {
    return $this->typeEnabled($node) && !$this->excluded($node);
  }

  /**
   * Whether the node's layout (override or default) holds the block.
   */
  public function inLayout(NodeInterface $node): bool {
    $sections = [];
    if ($node->hasField('layout_builder__layout') && !$node->get('layout_builder__layout')->isEmpty()) {
      $sections = $node->get('layout_builder__layout')->getSections();
    }
    else {
      $display = $this->displayRepository->getViewDisplay('node', $node->bundle(), 'full');
      if ($display->isNew() || !$display->status()) {
        $display = $this->displayRepository->getViewDisplay('node', $node->bundle(), 'default');
      }
      if (method_exists($display, 'isLayoutBuilderEnabled') && $display->isLayoutBuilderEnabled()) {
        /** @var \Drupal\layout_builder\Entity\LayoutBuilderEntityViewDisplay $display */
        $sections = $display->getSections();
      }
    }
    foreach ($sections as $section) {
      foreach ($section->getComponents() as $component) {
        // 1.4.0: a display-only sample does not count as the page's widget.
        if ($component->getPluginId() === static::PLUGIN_ID && empty($component->get('configuration')['display_only'])) {
          return TRUE;
        }
      }
    }
    return FALSE;
  }

  /**
   * Enabled Page feedback blocks in the active theme's Block layout.
   *
   * @return \Drupal\block\BlockInterface[]
   *   Blocks.
   */
  public function placedBlocks(?string $theme = NULL): array {
    if (!$this->entityTypeManager->hasDefinition('block')) {
      return [];
    }
    $theme = $theme ?? $this->themeManager->getActiveTheme()->getName();
    $ids = $this->entityTypeManager->getStorage('block')->getQuery()
      ->accessCheck(FALSE)
      ->condition('plugin', static::PLUGIN_ID)
      ->condition('theme', $theme)
      ->condition('status', TRUE)
      ->execute();
    return $ids ? $this->entityTypeManager->getStorage('block')->loadMultiple($ids) : [];
  }

  /**
   * Whether a Block layout block shows the widget on the current page.
   */
  public function placedBlockVisible(CacheableMetadata $cacheability): bool {
    $cacheability->addCacheTags(['config:block_list']);
    foreach ($this->placedBlocks() as $block) {
      $access = $block->access('view', NULL, TRUE);
      $cacheability->addCacheableDependency($access)->addCacheableDependency($block);
      if ($access->isAllowed()) {
        return TRUE;
      }
    }
    return FALSE;
  }

  /**
   * How the widget gets onto a node, for the tab and drush.
   *
   * @return string
   *   'auto', 'layout', 'block', or '' when it is not on the page. 'block'
   *   means a Block layout block exists; its visibility rules may still hide
   *   it on some pages.
   */
  public function widgetSource(NodeInterface $node): string {
    if ($this->inLayout($node)) {
      return 'layout';
    }
    if ($this->autoApplies($node)) {
      return 'auto';
    }
    if ($this->placedBlocks((string) $this->configFactory->get('system.theme')->get('default'))) {
      return 'block';
    }
    return '';
  }

}
