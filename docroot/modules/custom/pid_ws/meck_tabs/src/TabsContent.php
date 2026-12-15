<?php

declare(strict_types=1);

namespace Drupal\meck_tabs;

use Drupal\Component\Plugin\Exception\ContextException;
use Drupal\Component\Plugin\ConfigurableInterface;
use Drupal\Component\Plugin\Exception\PluginException;
use Drupal\Core\Block\BlockManagerInterface;
use Drupal\Core\Block\BlockPluginInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Plugin\ContextAwarePluginInterface;
use Drupal\Core\Plugin\Context\ContextHandlerInterface;
use Drupal\Core\Plugin\Context\ContextRepositoryInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Psr\Log\LoggerInterface;

/**
 * The existing components a tab may show, and rendering them.
 *
 * "Existing components only": a tab holds references, never new content.
 * - views:<view>:<display>   a Views listing block display (News, Events,
 *   Facilities, Services listings...);
 * - block_content:<uuid>     a reusable block from the Custom block library
 *   (text, card, button and other Meck component blocks);
 * - block:<block id>         a block configured in Block layout (any Meck
 *   component block; it may be placed in a theme region or kept disabled
 *   just for tabs).
 * Meck Tabbed blocks are never offered (no tabs inside tabs). Each item is
 * rendered through its own block plugin, with its own access check and
 * cache metadata.
 */
class TabsContent {

  /**
   * 1.3.5: configuration key for the heading level an item starts at.
   */
  public const HEADING_BASE = 'meck_heading_base';

  /**
   * Block plugins that are page furniture, not content.
   */
  public const SKIP_PLUGINS = [
    'system_main_block',
    'page_title_block',
    'system_messages_block',
    'local_tasks_block',
    'local_actions_block',
    'help_block',
    'system_breadcrumb_block',
    'system_branding_block',
  ];

  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
    protected EntityFieldManagerInterface $entityFieldManager,
    protected BlockManagerInterface $blockManager,
    protected AccountInterface $currentUser,
    protected ContextRepositoryInterface $contextRepository,
    protected ContextHandlerInterface $contextHandler,
    protected LoggerInterface $logger,
    protected ?ModuleHandlerInterface $moduleHandler = NULL,
    protected ?AllowedComponents $allowed = NULL,
  ) {}

  /**
   * The allowed list (1.3.0), or NULL.
   */
  public function allowedList(): ?AllowedComponents {
    return $this->allowed;
  }

  /**
   * TRUE when the string has the shape of a content reference.
   */
  public static function isRef(string $ref): bool {
    return (bool) preg_match('/^(views:[a-z0-9_]+:[a-z0-9_]+|block_content:[0-9a-f-]{36}|block:[a-z0-9_.]+)$/', $ref);
  }

  /**
   * TRUE for a Meck Tabbed plugin id (never nested).
   */
  public static function isTabsPlugin(string $plugin_id): bool {
    return $plugin_id === 'meck_tabs' || str_starts_with($plugin_id, 'meck_tabs:');
  }

  /**
   * Grouped select options: group label => [ref => label].
   *
   * 1.3.0: only items whose component type is allowed (Meck Tabs settings).
   * $all = TRUE gives every item the picker could offer, allowed or not
   * (names of saved items, the settings page).
   */
  public function options(bool $all = FALSE): array {
    $groups = [];
    foreach ($this->catalog() as $group => $items) {
      foreach ($items as $ref => [$label, $type]) {
        if ($all || $this->allowed === NULL || $this->allowed->isAllowed($type)) {
          $groups[$group][$ref] = $label;
        }
      }
    }
    return $groups;
  }

  /**
   * The group labels, in picker order, by type prefix.
   */
  public static function groupLabels(): array {
    return [
      'views' => (string) new TranslatableMarkup('Listings (Views)'),
      'block_content' => (string) new TranslatableMarkup('Custom block library'),
      'block' => (string) new TranslatableMarkup('Blocks from Block layout'),
    ];
  }

  /**
   * Every item the picker could offer: group => [ref => [label, type key]].
   *
   * Meck Tabbed itself and page furniture are never offered.
   */
  protected function catalog(): array {
    $groups = [];
    $names = static::groupLabels();
    $views = $names['views'];
    $library = $names['block_content'];
    $layout = $names['block'];

    if ($this->entityTypeManager->hasDefinition('view')) {
      foreach ($this->entityTypeManager->getStorage('view')->loadMultiple() as $view) {
        if (!$view->status()) {
          continue;
        }
        foreach ($view->get('display') as $display_id => $display) {
          if (($display['display_plugin'] ?? '') === 'block' && $this->blockManager->hasDefinition('views_block:' . $view->id() . '-' . $display_id)) {
            $title = (string) ($display['display_title'] ?? $display_id);
            $label = in_array($title, [$view->label(), 'Block', $display_id], TRUE) ? $view->label() : $view->label() . ': ' . $title;
            $groups[$views]['views:' . $view->id() . ':' . $display_id] = [$label, 'views:' . $view->id()];
          }
        }
      }
    }
    if ($this->entityTypeManager->hasDefinition('block_content')) {
      $storage = $this->entityTypeManager->getStorage('block_content');
      $query = $storage->getQuery()->accessCheck(TRUE)->sort('info');
      // Only library blocks: Layout Builder inline blocks are not reusable.
      if (isset($this->entityFieldManager->getBaseFieldDefinitions('block_content')['reusable'])) {
        $query->condition('reusable', TRUE);
      }
      foreach ($storage->loadMultiple($query->execute()) as $block_content) {
        $groups[$library]['block_content:' . $block_content->uuid()] = [
          $block_content->label() . ' (' . $block_content->bundle() . ')',
          'block_content:' . $block_content->bundle(),
        ];
      }
    }
    if ($this->entityTypeManager->hasDefinition('block')) {
      // 1.3.7: only blocks of the site's own theme. Copies of the same
      // block in other installed themes (Classy, USWDS…) are left out.
      $default_theme = (string) \Drupal::config('system.theme')->get('default');
      foreach ($this->entityTypeManager->getStorage('block')->loadMultiple() as $block) {
        $plugin_id = $block->getPluginId();
        if (($default_theme !== '' && $block->getTheme() !== $default_theme) || static::isTabsPlugin($plugin_id) || in_array($plugin_id, self::SKIP_PLUGINS, TRUE) || !$this->blockManager->hasDefinition($plugin_id)) {
          continue;
        }
        $suffix = $block->status() ? $block->getTheme() : $block->getTheme() . ', ' . (string) new TranslatableMarkup('disabled');
        $groups[$layout]['block:' . $block->id()] = [
          $block->label() . ' (' . $suffix . ')',
          'block:' . static::baseId($plugin_id),
        ];
      }
    }
    foreach ($groups as &$group) {
      uasort($group, static fn(array $a, array $b): int => strnatcasecmp($a[0], $b[0]));
    }
    return $groups;
  }

  /**
   * The component types the picker can offer (1.3.0, Meck Tabs settings).
   *
   * @return array
   *   Group type prefix (views, block_content, block) => [type key => label],
   *   A to Z by label. One per listing (view), one per Custom block library
   *   block type and one per Block layout block kind (the block plugin
   *   without its derivative part: every menu block is "Menu").
   */
  public function types(): array {
    $types = [];
    $prefix = array_flip(static::groupLabels());
    $bundles = [];
    if ($this->entityTypeManager->hasDefinition('block_content_type')) {
      foreach ($this->entityTypeManager->getStorage('block_content_type')->loadMultiple() as $id => $type) {
        $bundles[$id] = (string) $type->label();
      }
    }
    $views = [];
    if ($this->entityTypeManager->hasDefinition('view')) {
      foreach ($this->entityTypeManager->getStorage('view')->loadMultiple() as $id => $view) {
        $views[$id] = (string) $view->label();
      }
    }
    foreach ($this->catalog() as $group => $items) {
      $g = $prefix[$group];
      foreach ($items as [, $key]) {
        if (isset($types[$g][$key])) {
          continue;
        }
        $id = substr($key, strlen($g) + 1);
        $types[$g][$key] = match ($g) {
          'views' => $views[$id] ?? $id,
          'block_content' => $bundles[$id] ?? $id,
          default => $this->kindLabel($id),
        };
      }
    }
    foreach ($types as &$list) {
      natcasesort($list);
    }
    unset($list);
    return array_filter(array_replace(array_fill_keys(array_keys(static::groupLabels()), []), $types));
  }

  /**
   * The component type key of a reference, or NULL when it is not offered.
   */
  public function typeOf(string $ref): ?string {
    foreach ($this->catalog() as $items) {
      if (isset($items[$ref])) {
        return $items[$ref][1];
      }
    }
    return NULL;
  }

  /**
   * A block plugin id without its derivative ("system_menu_block:main").
   */
  public static function baseId(string $plugin_id): string {
    return explode(':', $plugin_id, 2)[0];
  }

  /**
   * The readable name of a Block layout block kind ("Menu", "Meck CTA").
   *
   * A plugin without derivatives: its admin label. A derived plugin: the
   * base plugin's own admin label (its Block attribute or annotation),
   * else its category, else the plugin id.
   */
  protected function kindLabel(string $base): string {
    if ($this->blockManager->hasDefinition($base)) {
      $definition = $this->blockManager->getDefinition($base);
      return (string) ($definition['admin_label'] ?? $base);
    }
    foreach ($this->blockManager->getDefinitions() as $id => $definition) {
      if (static::baseId($id) !== $base) {
        continue;
      }
      $class = $definition['class'] ?? '';
      if (is_string($class) && class_exists($class)) {
        $reflection = new \ReflectionClass($class);
        foreach ($reflection->getAttributes('Drupal\\Core\\Block\\Attribute\\Block') as $attribute) {
          $label = $attribute->getArguments()['admin_label'] ?? NULL;
          if ($label !== NULL && (string) $label !== '') {
            return (string) $label;
          }
        }
        if (preg_match('/admin_label\s*=\s*@Translation\("([^"]+)"\)/', (string) $reflection->getDocComment(), $m)) {
          // The plugin's own (already translatable) label text.
          // phpcs:ignore Drupal.Semantics.FunctionT.NotLiteralString
          return (string) new TranslatableMarkup($m[1]);
        }
      }
      if (!empty($definition['category'])) {
        return (string) $definition['category'];
      }
      break;
    }
    return $base;
  }

  /**
   * Flat list of offered refs ($all: allowed or not, 1.3.0).
   */
  public function refs(bool $all = FALSE): array {
    $refs = [];
    foreach ($this->options($all) as $group) {
      $refs += $group;
    }
    return $refs;
  }

  /**
   * The block plugin behind a reference, or NULL.
   */
  public function plugin(string $ref): ?BlockPluginInterface {
    if (!static::isRef($ref)) {
      return NULL;
    }
    [$type, $id] = explode(':', $ref, 2);
    try {
      if ($type === 'views') {
        [$view, $display] = explode(':', $id, 2);
        $plugin_id = 'views_block:' . $view . '-' . $display;
        return $this->blockManager->hasDefinition($plugin_id) ? $this->blockManager->createInstance($plugin_id, ['label_display' => '0']) : NULL;
      }
      if ($type === 'block_content') {
        $plugin_id = 'block_content:' . $id;
        return $this->blockManager->hasDefinition($plugin_id) ? $this->blockManager->createInstance($plugin_id, ['label_display' => '0']) : NULL;
      }
      $block = $this->entityTypeManager->getStorage('block')->load($id);
      if (!$block || static::isTabsPlugin($block->getPluginId()) || in_array($block->getPluginId(), self::SKIP_PLUGINS, TRUE)) {
        return NULL;
      }
      return $block->getPlugin();
    }
    catch (PluginException $e) {
      return NULL;
    }
  }

  /**
   * Renders one reference; cacheability always lands in $cache.
   *
   * @return array
   *   A render array, or [] when missing, empty or not allowed.
   */
  public function build(string $ref, CacheableMetadata $cache, int $heading_base = 0): array {
    $plugin = $this->plugin($ref);
    if (!$plugin || static::isTabsPlugin($plugin->getPluginId())) {
      // A new block or view with this ref may appear later.
      $cache->addCacheTags(['config:block_list', 'config:views.view_list', 'block_content_list']);
      return [];
    }
    if (str_starts_with($ref, 'block:')) {
      $cache->addCacheTags(['config:block.block.' . substr($ref, 6)]);
    }
    return $this->render($plugin, $ref, $cache, $heading_base);
  }

  /**
   * Renders a tab's own News or Events listing (1.5.0, TabsListing).
   *
   * @param array $listing
   *   The tab's listing data.
   * @param string $instance
   *   A stable id for this tab (HTML ids of the listing's search and pager).
   *
   * @return array
   *   A render array, or [] for none.
   */
  public function buildListing(array $listing, string $instance, CacheableMetadata $cache, int $heading_base = 0): array {
    $conf = TabsListing::configuration($listing);
    if ($conf === NULL) {
      return [];
    }
    [$plugin_id, $configuration] = $conf;
    if (!$this->blockManager->hasDefinition($plugin_id)) {
      return [];
    }
    try {
      $plugin = $this->blockManager->createInstance($plugin_id, $configuration);
    }
    catch (PluginException $e) {
      return [];
    }
    if (method_exists($plugin, 'setInstanceId')) {
      $plugin->setInstanceId($instance);
    }
    return $this->render($plugin, $plugin_id, $cache, $heading_base);
  }

  /**
   * Whether a listing type's block is installed (1.5.0).
   */
  public function hasListing(string $type): bool {
    return isset(TabsListing::PLUGINS[$type]) && $this->blockManager->hasDefinition(TabsListing::PLUGINS[$type]);
  }

  /**
   * Category options for a listing type: UUID => name (1.5.0).
   *
   * News: this site's News Categories and County News's (the listing's own
   * list); Events: the Event Categories.
   */
  public function listingCategories(string $type): array {
    try {
      if ($type === 'news' && \Drupal::hasService('meck_news_listing.term_options')) {
        $options = \Drupal::service('meck_news_listing.term_options')->options('news_category');
        if (\Drupal::hasService('meck_news_listing.remote_categories')) {
          $remote = array_diff_key((array) \Drupal::service('meck_news_listing.remote_categories')->map(), $options);
          natcasesort($remote);
          $options += $remote;
        }
        return array_map('strval', $options);
      }
      if ($type === 'events' && \Drupal::hasService('meck_events_listing.term_options')) {
        return array_map('strval', \Drupal::service('meck_events_listing.term_options')->options('events_category'));
      }
    }
    catch (\Throwable $e) {
      $this->logger->warning('Meck Tabbed: @type categories could not be loaded: @m', ['@type' => $type, '@m' => $e->getMessage()]);
    }
    return [];
  }

  /**
   * The saved facilities as nodes for the autocomplete (1.6.0).
   *
   * @return \Drupal\node\NodeInterface[]|null
   *   The nodes (in order), or NULL when this site has no Facility type.
   */
  public function listingFacilities(array $uuids): ?array {
    if (!$this->entityTypeManager->hasDefinition('node_type') || !$this->entityTypeManager->getStorage('node_type')->load('facility')) {
      return NULL;
    }
    if (!$uuids) {
      return [];
    }
    $nodes = $this->entityTypeManager->getStorage('node')->loadByProperties(['uuid' => $uuids]);
    $by_uuid = [];
    foreach ($nodes as $node) {
      $by_uuid[$node->uuid()] = $node;
    }
    return array_values(array_filter(array_map(static fn(string $uuid) => $by_uuid[$uuid] ?? NULL, $uuids)));
  }

  /**
   * Facility node UUIDs from an autocomplete value (1.6.0).
   */
  public static function facilityUuids(mixed $values): array {
    $ids = [];
    foreach ((array) $values as $value) {
      $id = is_array($value) ? ($value['target_id'] ?? NULL) : $value;
      if (is_numeric($id)) {
        $ids[] = (int) $id;
      }
    }
    if (!$ids) {
      return [];
    }
    $out = [];
    $nodes = \Drupal::entityTypeManager()->getStorage('node')->loadMultiple($ids);
    foreach ($ids as $id) {
      if (isset($nodes[$id]) && $nodes[$id]->bundle() === 'facility') {
        $out[] = (string) $nodes[$id]->uuid();
      }
    }
    return TabsListing::uuids($out);
  }

  /**
   * Age group or program type options for Events (1.6.0): UUID => name, or
   * NULL when the vocabulary is missing (as the Events listing hides it).
   */
  public function listingTerms(string $key): ?array {
    $vid = ['age_groups' => 'age_group', 'program_types' => 'program_type'][$key] ?? NULL;
    if ($vid === NULL || !\Drupal::hasService('meck_events_listing.term_options')) {
      return NULL;
    }
    try {
      $terms = \Drupal::service('meck_events_listing.term_options');
      return $terms->hasVocabulary($vid) ? array_map('strval', $terms->options($vid)) : NULL;
    }
    catch (\Throwable $e) {
      $this->logger->warning('Meck Tabbed: @vid terms could not be loaded: @m', ['@vid' => $vid, '@m' => $e->getMessage()]);
      return NULL;
    }
  }

  /**
   * Department options: UUID => name (1.5.0), as the listings offer them.
   */
  public function listingDepartments(): array {
    return class_exists('\Drupal\meck_search\SiteScope') ? \Drupal\meck_search\SiteScope::departmentOptions() : [];
  }

  /**
   * The department a listing uses when none is ticked (1.7.0), or ''.
   *
   * On a department site an empty Departments filter means the site's own
   * department (SiteScope::departmentsFor()), also when categories are
   * ticked, so the form can say what will really be listed.
   */
  public function listingSiteDepartment(): string {
    if (!class_exists('\Drupal\meck_search\SiteScope')) {
      return '';
    }
    try {
      $view = new class() {

        /**
         * The view id the department rule looks at.
         */
        public function id(): string {
          return 'news_listing';
        }

      };
      $uuids = \Drupal\meck_search\SiteScope::departmentsFor($view);
      if (!$uuids) {
        return '';
      }
      $names = \Drupal\meck_search\SiteScope::departmentNames($uuids);
      return $names ? implode(', ', $names) : (string) new TranslatableMarkup("this site's department");
    }
    catch (\Throwable $e) {
      $this->logger->warning('Meck Tabbed: the site department could not be read: @m', ['@m' => $e->getMessage()]);
      return '';
    }
  }

  /**
   * Renders a block plugin into a tab (access, contexts, cache).
   */
  protected function render(BlockPluginInterface $plugin, string $ref, CacheableMetadata $cache, int $heading_base): array {
    // 1.3.5: the heading level the item's own headings start at (one below
    // the tabs heading), as configuration key meck_heading_base. Blocks that
    // know the key (Meck News and Events listings) number their headings
    // from it, so the page outline has no skips; others ignore it. A copy of
    // the plugin, so a Block layout block keeps its own settings elsewhere.
    if ($heading_base >= 2 && $heading_base <= 6 && $plugin instanceof ConfigurableInterface) {
      $plugin = clone $plugin;
      $plugin->setConfiguration([self::HEADING_BASE => $heading_base] + $plugin->getConfiguration());
    }
    try {
      if ($plugin instanceof ContextAwarePluginInterface) {
        $contexts = $this->contextRepository->getRuntimeContexts(array_values($plugin->getContextMapping()));
        $this->contextHandler->applyContextMapping($plugin, $contexts);
      }
      $access = $plugin->access($this->currentUser, TRUE);
      $cache->addCacheableDependency($access);
      if (!$access->isAllowed()) {
        return [];
      }
      $build = $plugin->build();
    }
    catch (ContextException | PluginException $e) {
      $this->logger->warning('Meck Tabbed: @ref could not be shown: @m', ['@ref' => $ref, '@m' => $e->getMessage()]);
      return [];
    }
    $cache->addCacheableDependency($plugin);
    $item_cache = CacheableMetadata::createFromRenderArray($build)->merge(CacheableMetadata::createFromObject($plugin));
    $item_cache->applyTo($build);
    return $build;
  }

  /**
   * Where an editor edits a referenced component, or NULL (1.2.0).
   *
   * - block_content:<uuid>: the block's own edit form, in a modal dialog
   *   (route meck_tabs.edit_item), when the user may update it;
   * - block:<id>: the Block layout block's own configure form, in a modal
   *   dialog, when the user may update it;
   * - views:<view>:<display>: the Views UI display page (opens in a new
   *   tab; Views UI runs its own dialogs), when views_ui is enabled and
   *   the user may administer views.
   *
   * @return array{url: \Drupal\Core\Url, dialog: bool}|null
   *   The link, or NULL when there is nothing the user may edit.
   */
  public function editTarget(string $ref): ?array {
    if (!static::isRef($ref)) {
      return NULL;
    }
    [$type, $id] = explode(':', $ref, 2);
    if ($type === 'views') {
      [$view, $display] = explode(':', $id, 2);
      if (!$this->moduleHandler || !$this->moduleHandler->moduleExists('views_ui') || !$this->currentUser->hasPermission('administer views')) {
        return NULL;
      }
      return [
        'url' => Url::fromRoute('entity.view.edit_display_form', ['view' => $view, 'display_id' => $display]),
        'dialog' => FALSE,
      ];
    }
    $entity = $this->editEntity($type, $id);
    if ($entity === NULL || !$entity->access('update', $this->currentUser)) {
      return NULL;
    }
    return ['url' => Url::fromRoute('meck_tabs.edit_item', ['kind' => $type, 'id' => $id]), 'dialog' => TRUE];
  }

  /**
   * The block_content (by UUID) or block config entity, or NULL.
   */
  public function editEntity(string $kind, string $id): ?EntityInterface {
    if ($kind === 'block_content' && $this->entityTypeManager->hasDefinition('block_content')) {
      $found = $this->entityTypeManager->getStorage('block_content')->loadByProperties(['uuid' => $id]);
      return $found ? reset($found) : NULL;
    }
    if ($kind === 'block' && $this->entityTypeManager->hasDefinition('block')) {
      $block = $this->entityTypeManager->getStorage('block')->load($id);
      if ($block && !static::isTabsPlugin($block->getPluginId())) {
        return $block;
      }
    }
    return NULL;
  }

}
