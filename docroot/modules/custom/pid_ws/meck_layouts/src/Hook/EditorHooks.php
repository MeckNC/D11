<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\Hook;

use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Extension\ThemeHandlerInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Hook\Order\Order;
use Drupal\Core\Layout\LayoutPluginManagerInterface;
use Drupal\Core\Menu\LocalTaskManagerInterface;
use Drupal\Core\Render\BubbleableMetadata;
use Drupal\Core\Render\RendererInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\layout_builder\Form\DefaultsEntityForm;
use Drupal\layout_builder\Form\OverridesEntityForm;
use Drupal\layout_builder\SectionStorageInterface;
use Drupal\meck_layouts\EligibleComponents;
use Drupal\meck_layouts\LbPlus\CanvasLinks;
use Drupal\meck_layouts\LayoutClose;
use Drupal\node\NodeInterface;

/**
 * Editor controls and component placement choices.
 */
final class EditorHooks {

  public function __construct(
    private readonly LayoutPluginManagerInterface $layouts,
    private readonly ModuleHandlerInterface $modules,
    private readonly ModuleExtensionList $moduleList,
    private readonly RouteMatchInterface $routeMatch,
    private readonly LocalTaskManagerInterface $localTasks,
    private readonly RendererInterface $renderer,
    private readonly ThemeHandlerInterface $themes,
  ) {}

  #[Hook('element_info_alter')]
  public function elementInfoAlter(array &$types): void {
    foreach (['layout_builder', 'layout_builder_plus'] as $type) {
      if (isset($types[$type])) {
        $types[$type]['#pre_render'][] = [CanvasLinks::class, 'preRender'];
      }
    }
  }

  /**
   * Leaves Card container out of "Add section" (2.0.31).
   *
   * Card components set their own columns and go in any section, so new
   * pages do not need it. Sections that already use it keep working.
   */
  #[Hook('plugin_filter_layout__layout_builder_alter')]
  public function filterLayouts(array &$definitions, array $extra): void {
    unset($definitions['meck_card_container']);
    // 2.0.34: only Meck layouts in "Add section". Core's basic layouts (One
    // column, Two column, ... from Layout Discovery and Layout Builder) have
    // no Meck padding or color settings. Sections that already use one keep
    // working; Layout Builder's own blank layout is not offered anyway.
    foreach ($definitions as $id => $definition) {
      if (in_array($definition->getProvider(), ['layout_discovery', 'layout_builder'], TRUE)) {
        unset($definitions[$id]);
      }
    }
  }

  #[Hook('plugin_filter_block__layout_builder_alter')]
  public function filterBlocks(array &$definitions, array $extra): void {
    $storage = $extra['section_storage'] ?? NULL;
    if (!$storage instanceof SectionStorageInterface || !isset($extra['delta'], $extra['region'])) {
      return;
    }
    try {
      $id = $storage->getSection($extra['delta'])->getLayoutId();
    }
    catch (\OutOfBoundsException) {
      return;
    }
    $card_ids = [];
    $this->modules->alter('meck_layouts_card_component_ids', $card_ids, $definitions, $extra);
    EligibleComponents::filter(
      $definitions,
      $id,
      $extra['region'],
      $this->layouts->getDefinition($id, FALSE),
      $card_ids,
      $this->moduleList->getAllInstalledInfo(),
    );
  }

  /**
   * Keeps Discard changes a real button, after Gin Layout Builder's alter.
   *
   * gin_lb hides it with #access FALSE ("Hide Discard changes" setting).
   * Turning it back on only in #after_build rendered a button the Form API
   * never registered, so pressing it submitted the form's default button:
   * Save layout. Access must be set before the form is built.
   */
  #[Hook('form_alter', order: Order::Last)]
  public function discardButtonAccess(array &$form, FormStateInterface $form_state, string $form_id): void {
    if (str_contains($form_id, 'layout_builder_form') && isset($form['actions']['discard_changes'])) {
      $form['actions']['discard_changes']['#access'] = TRUE;
    }
  }

  #[Hook('form_layout_builder_form_alter')]
  public function layoutBuilderFormAlter(array &$form): void {
    $callback = [LayoutClose::class, 'afterBuild'];
    if (isset($form['actions']['discard_changes']) && !in_array($callback, $form['#after_build'] ?? [], TRUE)) {
      $form['#after_build'][] = $callback;
    }
  }

  #[Hook('form_alter')]
  public function formAlter(array &$form, FormStateInterface $form_state): void {
    // Core uses entity-type-specific base IDs such as node_layout_builder_form.
    $object = $form_state->getFormObject();
    if ($object instanceof OverridesEntityForm
      && $this->routeMatch->getRouteName() === 'layout_builder.overrides.node.view'
      && ($node = $object->getEntity()) instanceof NodeInterface) {
      // The Gin Layout Builder form template sends only layout_builder* keys
      // (including layout_builder_message*) to the canvas; anything else lands
      // in the settings drawer. Sit after core's message (-900) and before the
      // layout field (-10), outside the wrapper Layout Builder Ajax replaces.
      // This is editor-only markup and never enters the saved layout.
      $form['layout_builder_message_meck_preview'] = [
        '#type' => 'container',
        '#weight' => -100,
        '#attributes' => ['class' => ['meck-lb-node-preview']],
        '#attached' => ['library' => ['meck_layouts/editor']],
        // Not "title": ContentEntityForm copies any top-level form value
        // named like an entity field onto the entity, which emptied the
        // node title on save.
        'meck_node_title_preview' => $this->buildNodeTitle($node),
      ];
      unset($form['#sorted']);
    }
    if ($object instanceof OverridesEntityForm || $object instanceof DefaultsEntityForm) {
      $this->layoutBuilderFormAlter($form);
    }
  }

  /**
   * Prints the node's page tasks bar on the Layout Builder page.
   *
   * meck_uswds's tasks bar route gate excludes layout_builder.* (and Gin
   * may be the active theme), so its menu-local-tasks template never prints
   * the bar here. This prints the same markup and library at the page level
   * so View, Edit, Delete, Layout, and More sit at the bottom like in view
   * mode. The title/intro preview stays in the canvas form element.
   */
  #[Hook('page_bottom')]
  public function pageBottom(array &$page_bottom): void {
    $build = [];
    if ($this->routeMatch->getRouteName() === 'layout_builder.overrides.node.view'
      && $this->routeMatch->getParameter('node') instanceof NodeInterface
      // The bar's CSS and fitting script ship with the Meck theme.
      && $this->themes->themeExists('meck_uswds')) {
      $build = $this->buildNodeTasks();
    }
    CacheableMetadata::createFromRenderArray($build)
      ->addCacheContexts(['route'])
      ->applyTo($build);
    $page_bottom['meck_layouts_page_tasks'] = $build;
  }

  /**
   * Builds the meck_uswds page tasks bar from the node's primary tasks.
   *
   * Matches templates/navigation/menu-local-tasks.html.twig in meck_uswds:
   * nav.meck-page-tasks[data-meck-page-tasks] > ul.meck-page-tasks__list.
   */
  private function buildNodeTasks(): array {
    $tasks = $this->localTasks->getLocalTasks((string) $this->routeMatch->getRouteName(), 0);
    $list = [];
    foreach ($tasks['tabs'] as $id => $task) {
      $access = $task['#access'] ?? TRUE;
      if (!($access instanceof AccessResultInterface ? $access->isAllowed() : $access)) {
        continue;
      }
      $options = $task['#link']['localized_options'] ?? [];
      // USWDS and Gin button classes do not belong in the compact bar.
      if (isset($options['attributes']['class'])) {
        $options['attributes']['class'] = array_values(array_diff((array) $options['attributes']['class'], ['usa-button', 'usa-button--active', 'tabs__link', 'js-tabs-link', 'is-active']));
      }
      if (!empty($task['#active'])) {
        $options['attributes']['aria-current'] = 'page';
      }
      $list[$id] = [
        '#type' => 'link',
        // Keep the title renderable (Page feedback returns Markup with its
        // badge), so the bar's .mpf-tab and .mpf-tbadge styles apply.
        '#title' => $task['#link']['title'],
        '#url' => $task['#link']['url'],
        '#options' => $options,
        '#weight' => $task['#weight'] ?? 0,
        '#prefix' => '<li>',
        '#suffix' => '</li>',
      ];
    }
    $build = [];
    if ($list) {
      $build = [
        '#type' => 'html_tag',
        '#tag' => 'nav',
        '#attributes' => [
          'class' => ['meck-page-tasks'],
          'aria-label' => new TranslatableMarkup('Page tasks'),
          'data-meck-page-tasks' => TRUE,
        ],
        '#value' => '',
        '#attached' => ['library' => ['meck_uswds/page-tasks', 'meck_layouts/editor']],
        'list' => [
          '#type' => 'html_tag',
          '#tag' => 'ul',
          '#attributes' => ['class' => ['meck-page-tasks__list']],
          '#value' => '',
        ] + $list,
      ];
    }
    $tasks['cacheability']->applyTo($build);
    return $build;
  }

  /**
   * Builds the node title and intro from the saved node fields.
   */
  private function buildNodeTitle(NodeInterface $node): array {
    $cacheability = CacheableMetadata::createFromObject($node);
    $props = ['show_header' => TRUE, 'title' => (string) $node->label()];
    $slots = [];
    if ($node->hasField('field_page_title_color')) {
      $field = $node->get('field_page_title_color');
      $access = $field->access('view', NULL, TRUE);
      $cacheability->addCacheableDependency($access);
      if ($access->isAllowed()) {
        $props['color_ref'] = (string) $field->value;
      }
    }
    if ($node->hasField('field_summary')) {
      $field = $node->get('field_summary');
      $access = $field->access('view', NULL, TRUE);
      $cacheability->addCacheableDependency($access);
      if ($access->isAllowed() && !$field->isEmpty()) {
        $slots['summary_content'] = $this->buildSummary($field, $node);
      }
    }
    $build = [
      '#type' => 'component',
      '#component' => 'meck_layouts:meck_page_title',
      '#props' => $props,
      '#slots' => $slots,
    ];
    $cacheability->applyTo($build);
    return $build;
  }

  /**
   * Filters the summary through its text format, like a text formatter.
   *
   * The result is wrapped in p.meck-node-title__summary, or in a div with the
   * same class when the format already emits block markup such as <p>.
   */
  private function buildSummary(FieldItemListInterface $field, NodeInterface $node): array {
    $item = $field->first();
    $format = $item->format ?? NULL;
    if (!$format) {
      $default = $field->getFieldDefinition()->getDefaultValue($node);
      $format = $default[0]['format'] ?? NULL;
    }
    if (!$format && function_exists('filter_default_format')) {
      $format = filter_default_format();
    }
    $processed = [
      '#type' => 'processed_text',
      '#text' => (string) $item->value,
      '#format' => $format ?: NULL,
      '#langcode' => $node->language()->getId(),
    ];
    $markup = $this->renderer->renderInIsolation($processed);
    $metadata = BubbleableMetadata::createFromRenderArray($processed);
    if (trim(strip_tags((string) $markup, '<img><svg><iframe><video><audio><picture>')) === '') {
      $build = [];
      $metadata->applyTo($build);
      return $build;
    }
    $block = preg_match('/<(?:p|div|ul|ol|dl|h[1-6]|header|footer|section|article|aside|nav|blockquote|pre|table|figure|hr|address|details|fieldset|form|main)\b/i', (string) $markup);
    $build = [
      '#type' => 'html_tag',
      '#tag' => $block ? 'div' : 'p',
      '#attributes' => ['class' => ['meck-node-title__summary']],
      // Already filtered by the text format, so it is not escaped again.
      '#value' => $markup,
    ];
    $metadata->applyTo($build);
    return $build;
  }

}
