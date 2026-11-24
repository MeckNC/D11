<?php

namespace Drupal\lb_plus\SectionStorage;

use Drupal\Core\Plugin\Context\Context;
use Drupal\Core\Plugin\Context\ContextDefinition;
use Drupal\Core\Plugin\Context\EntityContext;
use Drupal\layout_builder\Entity\LayoutBuilderEntityViewDisplay;
use Drupal\layout_builder\Section;
use Drupal\lb_plus\TreeIndexInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Block\BlockPluginInterface;
use Drupal\layout_builder\SectionComponent;
use Symfony\Component\Routing\RouteCollection;
use Drupal\block_content\BlockContentInterface;
use Drupal\layout_builder\SectionListInterface;
use Drupal\lb_plus\NestedSectionStorageInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\layout_builder\SectionStorageInterface;
use Drupal\layout_builder\DefaultsSectionStorageInterface;
use Drupal\layout_builder\OverridesSectionStorageInterface;
use Drupal\layout_builder\Plugin\Block\InlineBlock;
use Drupal\Component\Plugin\Context\ContextInterface;
use Drupal\Core\Cache\RefinableCacheableDependencyInterface;
use Drupal\layout_builder\Context\LayoutBuilderContextTrait;
use Drupal\Core\DependencyInjection\DependencySerializationTrait;
use Drupal\layout_builder\Plugin\SectionStorage\OverridesSectionStorage;

/**
 * Decorator providing nested-aware capabilities to any section storage.
 *
 * This decorator wraps a root section storage and provides O(1) access to
 * blocks and sections anywhere in the layout tree via TreeIndex.
 *
 * IMPORTANT: getSections()/getSection() always return ROOT sections for
 * compatibility with core Layout Builder code.
 *
 * IMPORTANT: Bubbling changes to the root section storage happens automatically
 * in LayoutTempstoreStrategy.
 */
class NestedAwareSectionStorage implements NestedSectionStorageInterface {

  use LayoutBuilderContextTrait;
  use DependencySerializationTrait;

  /**
   * The root section storage.
   */
  protected SectionStorageInterface $rootStorage;

  /**
   * Cached TreeIndex for O(1) lookups.
   */
  protected ?TreeIndexInterface $treeIndex = NULL;

  /**
   * Cache of traversal results: path_key => ['sectionList' => ..., 'entity' => ...].
   *
   * This cache serves two purposes:
   * 1. Same-instance guarantee: repeated access returns the same entity object
   * 2. Bubbling: bubbleChangesToRoot() iterates this to serialize all accessed entities.
   */
  protected array $traversalCache = [];

  /**
   * The layout block UUID this storage is scoped to.
   *
   * When scoped, getSections()/getSection()/count() and mutation methods
   * operate on the nested layout instead of root.
   */
  protected ?string $layoutBlockScope = NULL;

  /**
   * Whether the storage has been modified and needs persisting.
   */
  protected bool $dirty = FALSE;

  /**
   * Constructs a NestedAwareSectionStorage.
   *
   * @param \Drupal\layout_builder\SectionStorageInterface $root_storage
   *   The root section storage to wrap.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface|null $entityTypeManager
   *   The entity type manager. If NULL, will be lazy-loaded from container.
   */
  public function __construct(
    SectionStorageInterface $root_storage,
    protected ?EntityTypeManagerInterface $entityTypeManager = NULL,
  ) {
    // Unwrap if already wrapped to avoid double-wrapping.
    if ($root_storage instanceof NestedSectionStorageInterface) {
      $this->rootStorage = $root_storage->getRootStorage();
    }
    else {
      $this->rootStorage = $root_storage;
    }
  }

  /**
   * Wraps a section storage with nested-aware capabilities.
   *
   * @param \Drupal\layout_builder\SectionStorageInterface $storage
   *   The storage to wrap.
   *
   * @return \Drupal\lb_plus\NestedSectionStorageInterface
   *   The wrapped storage.
   */
  public static function wrap(SectionStorageInterface $storage): NestedSectionStorageInterface {
    if ($storage instanceof NestedSectionStorageInterface) {
      return $storage;
    }
    if ($storage instanceof OverridesSectionStorageInterface) {
      return new NestedAwareOverridesSectionStorage($storage);
    }
    if ($storage instanceof DefaultsSectionStorageInterface) {
      return new NestedAwareDefaultsSectionStorage($storage);
    }
    return new static($storage);
  }

  /**
   * {@inheritdoc}
   */
  public function getRootStorage(): SectionStorageInterface {
    return $this->rootStorage;
  }

  /**
   * Checks if a block plugin is a layout block (static version).
   *
   * Use this when you don't have a storage instance.
   *
   * @param \Drupal\Core\Block\BlockPluginInterface $plugin
   *   The block plugin.
   *
   * @return bool
   *   TRUE if the block has nested sections.
   */
  public static function pluginIsLayoutBlock(BlockPluginInterface $plugin): bool {
    $blockContent = static::extractBlockContent($plugin);
    return $blockContent && $blockContent->hasField(OverridesSectionStorage::FIELD_NAME);
  }

  /**
   * Extracts block_content entity from an InlineBlock plugin (static version).
   *
   * Use this when you don't have a storage instance.
   *
   * @param \Drupal\Core\Block\BlockPluginInterface $plugin
   *   The block plugin.
   *
   * @return \Drupal\block_content\BlockContentInterface|null
   *   The block_content entity, or NULL if not applicable.
   */
  public static function extractBlockContent(BlockPluginInterface $plugin): ?BlockContentInterface {
    if (!$plugin instanceof InlineBlock) {
      return NULL;
    }

    $configuration = $plugin->getConfiguration();

    if (!empty($configuration['block_serialized'])) {
      return unserialize($configuration['block_serialized'], ['allowed_classes' => TRUE]);
    }

    if (!empty($configuration['block_revision_id'])) {
      return \Drupal::entityTypeManager()
        ->getStorage('block_content')
        ->loadRevision($configuration['block_revision_id']);
    }

    return NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function forLayoutBlock(?string $layoutBlockUuid): static {
    // Return same instance if scope unchanged.
    if ($layoutBlockUuid === $this->layoutBlockScope) {
      return $this;
    }

    // Create scoped clone.
    $scoped = clone $this;
    $scoped->layoutBlockScope = $layoutBlockUuid;
    return $scoped;
  }

  /**
   * {@inheritdoc}
   */
  public function getLayoutBlockScope(): ?string {
    return $this->layoutBlockScope;
  }

  /**
   * Gets the section list for current scope level.
   *
   * @return \Drupal\layout_builder\SectionListInterface
   *   The section list for the current scope.
   */
  protected function getScopedSectionList(): SectionListInterface {
    if ($this->layoutBlockScope) {
      $list = $this->getSectionsFor($this->layoutBlockScope);
      if ($list) {
        return $list;
      }
      // Fallback to root if scope UUID not found.
    }
    return $this->rootStorage;
  }

  /**
   * Resolves a UUID to its containing section list and local coordinates.
   *
   * Centralizes the path-lookup, type-detection, and path-popping logic
   * shared by getComponent(), getSectionByUuid(), and getSectionFor().
   *
   * @param string $uuid
   *   The block or section UUID.
   *
   * @return array|null
   *   Array with keys:
   *   - 'sectionList': The SectionListInterface containing this item.
   *   - 'delta': The section delta (int).
   *   - 'blockUuid': The block UUID (string) for blocks, NULL for sections.
   *   Returns NULL if the UUID is not found.
   */
  protected function resolveUuid(string $uuid): ?array {
    $path = $this->getPath($uuid);
    if ($path === NULL) {
      return NULL;
    }

    if ($this->getTreeIndex()->isBlock($uuid)) {
      // Path: [..., delta, blockUuid].
      $block_uuid = array_pop($path);
      $delta = array_pop($path);
    }
    else {
      // Path: [..., delta].
      $block_uuid = NULL;
      $delta = array_pop($path);
    }

    $section_list = $this->getSectionListAtPath($path);
    if (!$section_list) {
      return NULL;
    }

    return [
      'sectionList' => $section_list,
      'delta' => (int) $delta,
      'blockUuid' => $block_uuid,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function isLayoutBlockPlugin(BlockPluginInterface $plugin): bool {
    return static::pluginIsLayoutBlock($plugin);
  }

  /**
   * {@inheritdoc}
   */
  public function getBlockContentFromPlugin(BlockPluginInterface $plugin): ?BlockContentInterface {
    return static::extractBlockContent($plugin);
  }

  /**
   * Gets the section list from a block_content entity.
   *
   * @param \Drupal\block_content\BlockContentInterface $block_content
   *   The block_content entity.
   *
   * @return \Drupal\layout_builder\SectionListInterface|null
   *   The section list, or NULL if the entity doesn't have a layout field.
   */
  protected function extractSectionList(BlockContentInterface $block_content): ?SectionListInterface {
    if (!$block_content->hasField(OverridesSectionStorage::FIELD_NAME)) {
      return NULL;
    }

    return $block_content->get(OverridesSectionStorage::FIELD_NAME);
  }

  /**
   * {@inheritdoc}
   */
  public function getComponent(string $uuid): ?SectionComponent {
    $resolved = $this->resolveUuid($uuid);
    if (!$resolved || $resolved['blockUuid'] === NULL) {
      return NULL;
    }
    return $resolved['sectionList']->getSection($resolved['delta'])->getComponent($resolved['blockUuid']);
  }

  /**
   * {@inheritdoc}
   */
  public function getSectionByUuid(string $uuid): ?Section {
    $resolved = $this->resolveUuid($uuid);
    if (!$resolved || $resolved['blockUuid'] !== NULL) {
      return NULL;
    }
    return $resolved['sectionList']->getSection($resolved['delta']);
  }

  /**
   * {@inheritdoc}
   */
  public function getSectionFor(string $uuid): ?Section {
    $resolved = $this->resolveUuid($uuid);
    if (!$resolved) {
      return NULL;
    }
    return $resolved['sectionList']->getSection($resolved['delta']);
  }

  /**
   * {@inheritdoc}
   */
  public function getSectionsFor(string $uuid): ?SectionListInterface {
    $path = $this->getPath($uuid);
    if ($path === NULL) {
      return NULL;
    }

    $index = $this->getTreeIndex();

    if ($index->isBlock($uuid)) {
      // For a layout block, return the sections INSIDE the block.
      // Use the full path to traverse into the block and get its nested sections.
      return $this->getSectionListAtPath($path);
    }
    else {
      // Section path: [..., sectionDelta] - remove last one to get containing list.
      $parent_path = array_slice($path, 0, -1);
      return $this->getSectionListAtPath($parent_path);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function getBlockContentEntity(string $block_uuid): ?BlockContentInterface {
    $path = $this->getPath($block_uuid);
    if ($path === NULL || !$this->getTreeIndex()->isBlock($block_uuid)) {
      return NULL;
    }

    // Indexing caches every layout block entity it encounters, so if this
    // block is a layout block, its entity is already in the traversal cache.
    $cache_key = implode('&', $path);
    return $this->traversalCache[$cache_key]['entity'] ?? NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function getEntityFor(string $uuid): ?BlockContentInterface {
    $context = $this->getNestedContext($uuid);
    if ($context === NULL) {
      return NULL;
    }
    return $this->getBlockContentEntity($context['layoutBlockUuid']);
  }

  /**
   * {@inheritdoc}
   */
  public function getTreeIndex(): TreeIndexInterface {
    if ($this->treeIndex === NULL) {
      $this->treeIndex = $this->buildTreeIndex();
    }
    return $this->treeIndex;
  }

  /**
   * {@inheritdoc}
   */
  public function getPath(string $uuid): ?array {
    return $this->getTreeIndex()->getPath($uuid);
  }

  /**
   * {@inheritdoc}
   */
  public function isLayoutBlock(string $uuid): bool {
    $component = $this->getComponent($uuid);
    if (!$component) {
      return FALSE;
    }
    return $this->isLayoutBlockPlugin($component->getPlugin());
  }

  /**
   * {@inheritdoc}
   */
  public function getNestedContext(string $uuid): ?array {
    $path = $this->getPath($uuid);
    if ($path === NULL) {
      return NULL;
    }

    $length = count($path);
    $index = $this->getTreeIndex();
    $is_block = $index->isBlock($uuid);

    if ($is_block) {
      // Block paths: [delta, blockUuid] (root) or
      // [..., layoutBlockUuid, delta, blockUuid] (nested).
      // Need length > 2 to be nested.
      if ($length <= 2) {
        return NULL;
      }
      return [
        'layoutBlockUuid' => $path[$length - 3],
        'localDelta' => $path[$length - 2],
      ];
    }

    // Section paths: [delta] (root) or
    // [..., layoutBlockUuid, delta] (nested).
    // Need length > 1 to be nested.
    if ($length <= 1) {
      return NULL;
    }
    return [
      'layoutBlockUuid' => $path[$length - 2],
      'localDelta' => $path[$length - 1],
    ];
  }

  /**
   * Gets the section list at a given path.
   *
   * Returns root storage for an empty path.
   *
   * @param array $path
   *   The path array [delta, uuid, delta, uuid, ...]. Empty for root.
   *
   * @return \Drupal\layout_builder\SectionListInterface|null
   *   The section list at the path, or NULL if not found.
   */
  protected function getSectionListAtPath(array $path): ?SectionListInterface {
    if (empty($path)) {
      return $this->rootStorage;
    }

    $cache_key = implode('&', $path);
    if (!isset($this->traversalCache[$cache_key])) {
      $this->traversalCache[$cache_key] = $this->traverseToPath($path);
    }

    return $this->traversalCache[$cache_key]['sectionList'] ?? NULL;
  }

  /**
   * Traverses to a path, caching each level along the way.
   *
   * @param array $path
   *   The path array [delta, uuid, delta, uuid, ...] to traverse.
   *
   * @return array
   *   An associative array with 'sectionList' and 'entity' keys.
   */
  protected function traverseToPath(array $path): array {
    $current_list = $this->rootStorage;
    $current_path = [];
    $result = ['sectionList' => NULL, 'entity' => NULL];

    $path_copy = $path;
    while (!empty($path_copy)) {
      $delta = array_shift($path_copy);
      $uuid = array_shift($path_copy);
      $current_path[] = $delta;
      $current_path[] = $uuid;

      $cache_key = implode('&', $current_path);

      // Use existing cache entry if available (e.g., populated during
      // indexing with corrected section UUIDs).
      if (isset($this->traversalCache[$cache_key])) {
        $result = $this->traversalCache[$cache_key];
        $current_list = $result['sectionList'];
        continue;
      }

      $section = $current_list->getSection((int) $delta);
      $component = $section->getComponent($uuid);
      $block_content = $this->getBlockContentFromPlugin($component->getPlugin());

      if (!$block_content) {
        return $result;
      }

      $section_list = $this->extractSectionList($block_content);

      // Cache this level.
      $this->traversalCache[$cache_key] = [
        'sectionList' => $section_list,
        'entity' => $block_content,
      ];

      $current_list = $section_list;
      $result = $this->traversalCache[$cache_key];
    }

    return $result;
  }

  /**
   * Builds the tree index by recursively traversing all sections and blocks.
   *
   * @return \Drupal\lb_plus\TreeIndexInterface
   *   The built tree index.
   */
  protected function buildTreeIndex(): TreeIndexInterface {
    $index = new TreeIndex();
    $this->indexSectionsRecursive($this->rootStorage->getSections(), [], $index);

    return $index;
  }

  /**
   * Recursively indexes sections and blocks.
   *
   * Note: This method proactively generates UUIDs for sections that don't
   * have them yet. Previously, UUIDs were generated lazily during render
   * in LayoutBuilderPlus::buildAdministrativeSection(). By generating them
   * here, we ensure the TreeIndex always has complete section coverage.
   *
   * This method also detects and resolves duplicate section UUIDs. Collisions
   * can occur when multiple layout blocks have sections with the same UUID,
   * for example from block duplication or from block_content entities loaded
   * from the database with shared defaults. When a collision is detected, a
   * new deterministic UUID is generated for the section. The deterministic
   * approach deconflicts edge cases like multiple requests.
   *
   * Layout block entities are cached in traversalCache during indexing to
   * ensure the same entity instances (with corrected UUIDs) are used by
   * traverseToPath() and bubbleChangesToRoot().
   *
   * @param array $sections
   *   The sections to index.
   * @param array $current_path
   *   The current path in the tree.
   * @param \Drupal\lb_plus\TreeIndexInterface $index
   *   The tree index to populate.
   */
  protected function indexSectionsRecursive(array $sections, array $current_path, TreeIndexInterface $index): void {
    foreach ($sections as $delta => $section) {

      $section_uuid = $section->getThirdPartySetting('lb_plus', 'uuid');
      $section_path = array_merge($current_path, [$delta]);
      if (empty($section_uuid)) {
        $section_uuid = \Drupal::service('uuid')->generate();
        $section->setThirdPartySetting('lb_plus', 'uuid', $section_uuid);
        $this->dirty = TRUE;
      }
      elseif ($index->has($section_uuid)) {
        // Uh oh. This is unexpected. Uuids are supposed to be unique yet here
        // we are. Let's fix the duplicate uuids as we find them.

        // Generate a deterministic UUID from the original UUID and its path
        // so that the same collision at the same path always produces the
        // same replacement. This is critical because tree indexing happens
        // independently on each request before tempstore is populated.
        $section_uuid = $this->generateDeterministicUuid($section_uuid, $section_path);
        $section->setThirdPartySetting('lb_plus', 'uuid', $section_uuid);
      }

      $index->add($section_uuid, $section_path, TreeIndexInterface::TYPE_SECTION, [
        'layout_id' => $section->getLayoutId(),
      ]);

      // Index all blocks in this section.
      foreach ($section->getComponents() as $component) {
        $block_uuid = $component->getUuid();
        $block_path = array_merge($current_path, [$delta, $block_uuid]);

        $index->add($block_uuid, $block_path, TreeIndexInterface::TYPE_BLOCK, [
          'region' => $component->getRegion(),
          'weight' => $component->getWeight(),
          'plugin_id' => $component->getPluginId(),
        ]);

        // Recurse into layout blocks.
        $plugin = $component->getPlugin();
        if ($this->isLayoutBlockPlugin($plugin)) {
          $block_content = $this->getBlockContentFromPlugin($plugin);
          if ($block_content) {
            $nested_list = $this->extractSectionList($block_content);
            if ($nested_list) {
              // Cache the entity so traverseToPath() reuses the same instance
              // with any corrected section UUIDs. Only cache if not already
              // present — an existing cache entry means the entity was
              // previously accessed and may contain modifications.
              $cache_key = implode('&', $block_path);
              if (!isset($this->traversalCache[$cache_key])) {
                $this->traversalCache[$cache_key] = [
                  'sectionList' => $nested_list,
                  'entity' => $block_content,
                ];
              }
              else {
                // Use the cached entity's section list for indexing so that
                // any previously corrected UUIDs are preserved.
                $nested_list = $this->traversalCache[$cache_key]['sectionList'];
              }
              $this->indexSectionsRecursive($nested_list->getSections(), $block_path, $index);
            }
          }
        }
      }
    }
  }

  /**
   * Generates a deterministic UUID from a source UUID and path.
   *
   * Uses SHA-1 hashing to produce the same output for the same input across
   * requests, formatted as a UUID v5 string. This ensures that section UUID
   * collision resolution is consistent between the initial page render and
   * subsequent AJAX requests.
   *
   * @param string $source_uuid
   *   The original (colliding) UUID.
   * @param array $path
   *   The path in the tree where the collision occurred.
   *
   * @return string
   *   A deterministic UUID derived from the source UUID and path.
   */
  protected function generateDeterministicUuid(string $source_uuid, array $path): string {
    $name = implode('/', $path);
    $hash = sha1($source_uuid . ':' . $name);

    // Format as UUID: xxxxxxxx-xxxx-5xxx-yxxx-xxxxxxxxxxxx.
    return sprintf(
      '%s-%s-5%s-%s%s-%s',
      substr($hash, 0, 8),
      substr($hash, 8, 4),
      substr($hash, 13, 3),
      // Variant bits: 10xx (8, 9, a, or b).
      dechex(0x8 | (hexdec(substr($hash, 16, 1)) & 0x3)),
      substr($hash, 17, 3),
      substr($hash, 20, 12)
    );
  }

  /**
   * {@inheritdoc}
   */
  public function bubbleChangesToRoot(): void {
    // Get all cached paths and sort by depth (deepest first).
    $paths = array_keys($this->traversalCache);
    usort($paths, fn($a, $b) => substr_count($b, '&') - substr_count($a, '&'));

    foreach ($paths as $path_key) {
      $entry = $this->traversalCache[$path_key];
      if (!isset($entry['entity']) || !$entry['entity']) {
        continue;
      }

      $path = explode('&', $path_key);
      $uuid = array_pop($path);
      // Remove the delta from path - we'll search by UUID instead.
      // This handles cases where sections were moved/reordered, changing deltas.
      array_pop($path);

      // Get parent's section list.
      $parent_list = empty($path) ? $this->rootStorage : $this->getSectionListAtPath($path);
      if (!$parent_list) {
        continue;
      }

      // Find the component by UUID in any section of the parent list.
      // This is more resilient than using cached deltas which can become
      // stale after structural changes (moving/removing sections).
      $component = $this->findComponentInSectionList($parent_list, $uuid);
      if (!$component) {
        continue;
      }

      // Serialize entity back into parent's component configuration.
      $config = $component->getPlugin()->getConfiguration();
      $config['block_serialized'] = serialize($entry['entity']);
      $component->setConfiguration($config);
    }
  }

  /**
   * Finds a component by UUID in any section of a section list.
   *
   * @param \Drupal\layout_builder\SectionListInterface $section_list
   *   The section list to search.
   * @param string $uuid
   *   The component UUID to find.
   *
   * @return \Drupal\layout_builder\SectionComponent|null
   *   The component, or NULL if not found.
   */
  protected function findComponentInSectionList(SectionListInterface $section_list, string $uuid): ?SectionComponent {
    foreach ($section_list->getSections() as $section) {
      try {
        return $section->getComponent($uuid);
      }
      catch (\InvalidArgumentException $e) {
        // Component not in this section, continue searching.
      }
    }
    return NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function invalidateCache(): void {
    // Only invalidate the TreeIndex, NOT the traversalCache.
    // The TreeIndex is stale after structural changes (adding/removing sections),
    // but traversalCache contains entities that still need to be bubbled.
    // If we cleared traversalCache here, bubbleChangesToRoot() would have
    // nothing to serialize.
    $this->treeIndex = NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function isDirty(): bool {
    return $this->dirty;
  }

  /**
   * {@inheritdoc}
   */
  public function markDirty(): void {
    $this->dirty = TRUE;
  }

  /**
   * {@inheritdoc}
   */
  public function getAllSections(): array {
    $all_sections = [];

    // Use the TreeIndex to efficiently get all sections.
    $index = $this->getTreeIndex();
    foreach ($index->getAllOfType(TreeIndexInterface::TYPE_SECTION) as $uuid => $data) {
      $section = $this->getSectionByUuid($uuid);
      if ($section) {
        $all_sections[] = $section;
      }
    }

    return $all_sections;
  }

  /**
   * {@inheritdoc}
   */
  public function mapContextToParentEntity(string $original_context_id): ?string {
    // Map the context of the field block which has been moved to a Layout Block
    // back to its original entity.
    $contexts = $this->getPopulatedContexts($this->rootStorage);
    if (!isset($contexts[$original_context_id])) {
      return $original_context_id;
    }

    $original_entity = $contexts[$original_context_id]->getContextValue();
    foreach ($contexts as $id => $context) {
      // Find the context in the context stack.
      if ($id !== $original_context_id && $original_entity === $context->getContextValue()) {
        return $id;
      }
    }
    return $original_context_id;
  }

  /**
   * {@inheritdoc}
   */
  public function mapContextBackToLbEntity(string $original_context_id): string {
    $contexts = $this->getPopulatedContexts($this->rootStorage);
    if (!empty($contexts['layout_builder.entity']) && isset($contexts[$original_context_id])) {
      $original_entity = $contexts[$original_context_id]->getContextValue();
      $lb_entity = $contexts['layout_builder.entity']->getContextValue();
      // Map the context of the field block which has possibly been moved from a
      // Layout Block back to its original entity.
      if ($original_entity->getEntityTypeId() === $lb_entity->getEntityTypeId() && $original_entity->id() === $lb_entity->id()) {
        return 'layout_builder.entity';
      }
    }
    return $original_context_id;
  }

  /**
   * {@inheritdoc}
   */
  public function getSections() {
    return $this->getScopedSectionList()->getSections();
  }

  /**
   * {@inheritdoc}
   */
  public function getSection($delta) {
    return $this->getScopedSectionList()->getSection($delta);
  }

  /**
   * {@inheritdoc}
   */
  public function count(): int {
    return $this->getScopedSectionList()->count();
  }

  /**
   * {@inheritdoc}
   */
  public function appendSection(Section $section) {
    $this->getScopedSectionList()->appendSection($section);
    $this->invalidateCache();
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function insertSection($delta, Section $section) {
    $this->getScopedSectionList()->insertSection($delta, $section);
    $this->invalidateCache();
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function removeSection($delta) {
    $this->getScopedSectionList()->removeSection($delta);
    $this->invalidateCache();
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function removeAllSections($set_blank = FALSE) {
    $this->getScopedSectionList()->removeAllSections($set_blank);
    $this->invalidateCache();
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getStorageId() {
    return $this->rootStorage->getStorageId();
  }

  /**
   * {@inheritdoc}
   */
  public function getStorageType() {
    return $this->rootStorage->getStorageType();
  }

  /**
   * {@inheritdoc}
   */
  public function save() {
    // NOTE: Bubbling is NOT automatic. Caller must call bubbleChangesToRoot()
    // before calling save() if nested changes were made.
    return $this->rootStorage->save();
  }

  /**
   * {@inheritdoc}
   */
  public function buildRoutes(RouteCollection $collection) {
    return $this->rootStorage->buildRoutes($collection);
  }

  /**
   * {@inheritdoc}
   */
  public function getRedirectUrl() {
    return $this->rootStorage->getRedirectUrl();
  }

  /**
   * {@inheritdoc}
   */
  public function getLayoutBuilderUrl($rel = 'view') {
    return $this->rootStorage->getLayoutBuilderUrl($rel);
  }

  /**
   * {@inheritdoc}
   */
  public function deriveContextsFromRoute($value, $definition, $name, array $defaults) {
    return $this->rootStorage->deriveContextsFromRoute($value, $definition, $name, $defaults);
  }

  /**
   * {@inheritdoc}
   */
  public function getContextsDuringPreview() {
    return $this->rootStorage->getContextsDuringPreview();
  }

  /**
   * {@inheritdoc}
   */
  public function label() {
    return $this->rootStorage->label();
  }

  /**
   * {@inheritdoc}
   */
  public function isApplicable(RefinableCacheableDependencyInterface $cacheability) {
    return $this->rootStorage->isApplicable($cacheability);
  }

  /**
   * {@inheritdoc}
   */
  public function access($operation, ?AccountInterface $account = NULL, $return_as_object = FALSE) {
    return $this->rootStorage->access($operation, $account, $return_as_object);
  }

  /**
   * {@inheritdoc}
   */
  public function getPluginId() {
    return $this->rootStorage->getPluginId();
  }

  /**
   * {@inheritdoc}
   */
  public function getPluginDefinition() {
    return $this->rootStorage->getPluginDefinition();
  }

  /**
   * {@inheritdoc}
   */
  public function getContextMapping() {
    return $this->rootStorage->getContextMapping();
  }

  /**
   * {@inheritdoc}
   */
  public function setContextMapping(array $context_mapping) {
    $this->rootStorage->setContextMapping($context_mapping);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getContextDefinitions() {
    return $this->rootStorage->getContextDefinitions();
  }

  /**
   * {@inheritdoc}
   */
  public function getContextDefinition($name) {
    return $this->rootStorage->getContextDefinition($name);
  }

  /**
   * {@inheritdoc}
   */
  public function getContexts() {
    return $this->rootStorage->getContexts();
  }

  /**
   * {@inheritdoc}
   */
  public function getContext($name) {
    return $this->rootStorage->getContext($name);
  }

  /**
   * {@inheritdoc}
   */
  public function setContext($name, ContextInterface $context) {
    $this->rootStorage->setContext($name, $context);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getContextValues() {
    return $this->rootStorage->getContextValues();
  }

  /**
   * {@inheritdoc}
   */
  public function getContextValue($name) {
    return $this->rootStorage->getContextValue($name);
  }

  /**
   * {@inheritdoc}
   */
  public function setContextValue($name, $value) {
    $this->rootStorage->setContextValue($name, $value);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function validateContexts() {
    return $this->rootStorage->validateContexts();
  }

  /**
   * {@inheritdoc}
   */
  public function getConfiguration() {
    return $this->rootStorage->getConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function setConfiguration(array $configuration) {
    $this->rootStorage->setConfiguration($configuration);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return $this->rootStorage->defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function calculateDependencies() {
    return $this->rootStorage->calculateDependencies();
  }

  /**
   * {@inheritdoc}
   */
  public function getCurrentSectionStorage(?string $layoutBlockUuid = NULL): SectionStorageInterface {
    if (!$layoutBlockUuid) {
      return $this;
    }

    $blockContent = $this->getBlockContentEntity($layoutBlockUuid);
    if (!$blockContent) {
      return $this;
    }

    // Load a section storage for the block_content entity.
    // This goes through the decorated manager, so it will be wrapped.
    return static::getSectionStorageForEntity($blockContent);
  }

  /**
   * Gets a section storage for a fieldable entity.
   *
   * This is a utility method for getting a canonical section storage from
   * an entity, primarily used when you need to then fetch from tempstore.
   *
   * @param \Drupal\Core\Entity\FieldableEntityInterface $entity
   *   The fieldable entity.
   *
   * @return \Drupal\layout_builder\SectionStorageInterface|null
   *   The section storage, or NULL if the entity doesn't support Layout Builder.
   */
  public static function getSectionStorageForEntity($entity): ?SectionStorageInterface {
    if (!$entity->hasField(OverridesSectionStorage::FIELD_NAME)) {
      return NULL;
    }

    $view_mode = LayoutBuilderEntityViewDisplay::collectRenderDisplay($entity, 'full')->getMode();
    $contexts['view_mode'] = new Context(new ContextDefinition('string'), $view_mode);
    $contexts['entity'] = EntityContext::fromEntity($entity);
    return \Drupal::service('plugin.manager.layout_builder.section_storage')->load('overrides', $contexts);
  }

  /**
   * Gets the entity type manager.
   *
   * @return \Drupal\Core\Entity\EntityTypeManagerInterface
   *   The entity type manager.
   */
  protected function entityTypeManager(): EntityTypeManagerInterface {
    if ($this->entityTypeManager === NULL) {
      $this->entityTypeManager = \Drupal::entityTypeManager();
    }
    return $this->entityTypeManager;
  }

  /**
   * Forwards any unhandled method calls to the root storage.
   *
   * This handles methods specific to section storage implementations like
   * OverridesSectionStorage::isOverridable() that aren't part of the interface.
   *
   * @param string $name
   *   The method name.
   * @param array $arguments
   *   The method arguments.
   *
   * @return mixed
   *   The result of the method call.
   */
  public function __call(string $name, array $arguments) {
    return $this->rootStorage->$name(...$arguments);
  }

}
