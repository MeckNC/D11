<?php

declare(strict_types=1);

namespace Drupal\navigation_plus;

use Drupal\block\Entity\Block;
use Drupal\Core\Routing\AdminContext;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Security\TrustedCallbackInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Extension\ExtensionPathResolver;
use Symfony\Component\HttpFoundation\RequestStack;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Entity\EntityDisplayRepositoryInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\navigation_plus\Event\EditableFieldAttributes;
use Drupal\layout_builder\OverridesSectionStorageInterface;
use Drupal\lb_plus\SectionStorage\NestedAwareSectionStorage;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Navigation + UI.
 */
final class NavigationPlusUi implements TrustedCallbackInterface {

  use StringTranslationTrait;

  /**
   * @var \Drupal\Core\Entity\EntityInterface|NULL
   *   The entity derived from the route.
   *   @see deriveEntityFromRoute.
   */
  private ?EntityInterface $entity = NULL;

  public function __construct(
    private readonly RequestStack $requestStack,
    private readonly ModeState $modeState,
    private readonly ModePluginManager $modeManager,
    private readonly ToolPluginManager $toolManager,
    private readonly SidebarPluginManager $sidebarManager,
    private readonly RouteMatchInterface $routeMatch,
    private readonly AdminContext $routerAdminContext,
    private readonly AccountProxyInterface $currentUser,
    private readonly ConfigFactoryInterface $configFactory,
    private readonly EventDispatcherInterface  $eventDispatcher,
    private readonly ExtensionPathResolver $extensionPathResolver,
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly EntityDisplayRepositoryInterface $entityDisplayRepository,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function trustedCallbacks() {
    return ['buildSidebarPanel'];
  }

  /**
   * Add toolbars.
   *
   * Add mode toolbars to the navigation module's left sidebar.
   *
   * @param array $variables
   *   The navigation sidebar render array.
   *
   * @throws \Drupal\Component\Plugin\Exception\PluginException
   */
  public function buildToolbars(&$variables) {
    $mode_state = $this->getMode();
    // Hide the standard navigation items if any modes are enabled.
    if ($mode_state !== 'none') {
      foreach ($variables['content']['content'] as &$navigation_item) {
        $navigation_item['#attributes']['class'][] = 'navigation-plus-hidden';
      }
    }
    $modes = $this->modeManager->getModePlugins();
    if (!empty($modes)) {
      $variables['#attached']['library'][] = 'navigation_plus/modes';
      $this->setThemeColors($variables);
    }
    foreach ($modes as $mode_id => $mode) {
      $mode->addAttachments($variables['#attached']);
      $variables['#cache']['contexts'][] = 'user.permissions';
      $variables['#cache']['contexts'][] = "cookies:navigationMode";

      // Add a button to toggle into the mode.
      $variables['content']['footer']["navigation_plus_{$mode_id}_mode"]['content']["navigation_plus_toggle_{$mode_id}_mode"] = $mode->buildModeButton();

      // Add a toolbar for this mode.
      $toolbar_classes = ['toolbar-block', 'navigation-plus-mode'];
      if ($mode_state !== $mode_id) {
        $toolbar_classes[] = 'navigation-plus-hidden';
      }
      $variables['content']['content']["navigation_plus_$mode_id"] = [
        '#type' => 'container',
        '#attributes' => [
          'id' => "navigation-plus-$mode_id",
          'class' => $toolbar_classes,
        ],
        // Match the navigation module markup.
        'admin_toolbar_item' => [
          '#type' => 'container',
          '#attributes' => [
            'class' => ['admin-toolbar__item'],
          ],
        ],
        'toolbar' => $mode->buildToolbar($variables),
        '#weight' => 99,
      ];
    }
  }

  /**
   * Wrap and attribute fields for editing.
   *
   * We add a wrapper around the field and let tools add the attributes needed
   * to make the tools work.
   *
   * @param $variables
   *   The variables from hook_preprocess_field.
   *
   * @return void
   */
  public function wrapAndAttributeFieldsForEditing(&$variables) {
    // Only attribute the page elements when in edit mode.
    $variables['#cache']['contexts'][] = 'cookies:navigationMode';
    $mode = $this->getMode();
    if ($mode !== 'edit') {
      return;
    }

    if (!empty($variables['items'])) {
      foreach ($variables['items'] as &$item) {
        $item['content'] = [
          'edit_mode_wrapper' => [
            '#type' => 'container',
            '#attributes' => [
              'class' => ['edit-plus-field-value'],
            ],
            'content' => $item['content'],
          ],
        ];
      }
    }

    $this->eventDispatcher->dispatch(new EditableFieldAttributes($variables), EditableFieldAttributes::class);
  }

  /**
   * Build page top.
   *
   * Let modes add top and side bars.
   *
   * @param array $page_top
   *   The page_top render array.
   *
   * @return void
   *
   * @throws \Drupal\Component\Plugin\Exception\PluginException
   */
  public function buildPageTop(array &$page_top) {
    if (isset($page_top['navigation']['#cache'])) {
      $page_top['navigation']['#cache']['contexts'][] = 'cookies:navigationMode';
    }
    $modes = $this->modeManager->getModePlugins();
    foreach ($modes as $mode_id => $mode) {
      $mode->buildBars($page_top, $mode);
    }
    $this->buildSidebars($page_top, array_keys($modes));
  }

  /**
   * Collect sidebar panels into the page-level sidebar wrappers.
   *
   * Loops every sidebar plugin and applies the two axes that govern a panel.
   * Presence: a panel exists in the DOM when its plugin applies() and -- if it
   * is mode-bound -- when its bound mode is available on this request. An
   * unavailable mode means the panel is omitted entirely rather than rendered
   * hidden on every page. Visibility: a present panel is shown or hidden per
   * isSidebarVisible(), then flipped client-side, so the wrappers are never
   * re-rendered on a mode or tool switch. An <aside> is emitted only for a side
   * that has at least one present panel. A no-mode (always-on) panel also gets
   * a standalone fixed-position toggle button, since -- unlike a mode-bound
   * panel, whose toggle lives in that mode's top bar -- it has no top bar to
   * host one (anonymous and non-edit routes render none).
   *
   * The "navigation-plus-{side}-sidebar" wrapper id is a stable cross-module
   * contract: modules whose panels are dynamic and per-request (e.g. edit_plus's
   * per-entity Change forms) cannot be statically-discovered #[Sidebar] plugins,
   * so they append their panels as siblings into this wrapper by id at runtime.
   * Such a consumer must run only where a collected panel keeps its side
   * non-empty, since the wrapper is omitted for an empty side.
   *
   * @param array $page_top
   *   The page_top render array.
   * @param string[] $available_modes
   *   The ids of the modes that apply to this request, used to presence-gate
   *   mode-bound panels.
   *
   * @throws \Drupal\Component\Plugin\Exception\PluginException
   */
  private function buildSidebars(array &$page_top, array $available_modes): void {
    // The shared sidebar library is attached to the page-level #attached below,
    // which is not yet present when no mode populated it (the anonymous,
    // all-pages chat case). Panel-specific assets travel with each build().
    $page_top['#attached'] ??= [];
    $sides = [];
    $fab_buttons = [];
    foreach ($this->sidebarManager->getSidebars() as $id => $sidebar) {
      $definition = $sidebar->getPluginDefinition();

      // A mode-bound panel is only present when its mode is available.
      $mode = $definition['mode'] ?? NULL;
      if ($mode !== NULL && !in_array($mode, $available_modes, TRUE)) {
        continue;
      }

      // The panel wrapping + visibility lives in buildSidebarPanel() so the
      // same markup serves both page-load and AJAX panel replacement.
      //
      // A panel may opt into a lazy builder (#[Sidebar(use_lazy_builder: TRUE)]):
      // it renders behind a #lazy_builder placeholder so that, under BigPipe, its
      // markup and attached assets stream in after the initial response rather
      // than rendering inline. Most panels render inline (the default) for
      // flicker-free SSR.
      if ($definition['use_lazy_builder'] ?? FALSE) {
        $sides[$definition['side']][$id] = [
          '#lazy_builder' => ['navigation_plus.ui:buildSidebarPanel', [$id]],
          '#create_placeholder' => TRUE,
        ];
      }
      else {
        $sides[$definition['side']][$id] = $this->buildSidebarPanel($id);
      }

      // A mode-bound panel's toggle is collected into that mode's top bar (see
      // Edit::buildTopBar). A no-mode (always-on) panel has no top bar to live
      // in -- anonymous and non-edit routes render none -- so its toggle is
      // emitted below as a standalone fixed-position button. Active state
      // mirrors the panel via isSidebarVisible(), exactly as the top bar does.
      if ($mode === NULL) {
        $button = $sidebar->buildToggleButton();
        if (!empty($button)) {
          $button['#cache']['contexts'][] = "cookies:{$definition['side']}_sidebar";
          if ($this->isSidebarVisible($id, $definition['side'], NULL, $definition['tool'] ?? NULL)) {
            $button['wrapper']['#attributes']['class'][] = 'active';
          }
          $fab_buttons[$id] = $button;
        }
      }
    }

    // Emit a wrapper only for sides that have at least one present panel.
    foreach ($sides as $side => $panels) {
      $page_top["navigation_plus_{$side}_sidebar"] = [
        '#type' => 'html_tag',
        '#tag' => 'aside',
        '#attributes' => [
          'id' => "navigation-plus-$side-sidebar",
          'class' => ['navigation-plus-sidebar-wrapper'],
        ],
        '#cache' => [
          'contexts' => [
            'user.permissions',
            'cookies:navigationMode',
            'cookies:activeTool',
          ],
        ],
        'panels' => $panels,
      ];
    }

    // Standalone floating toggles for the always-on panels.
    if (!empty($fab_buttons)) {
      $page_top['navigation_plus_sidebar_fabs'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['navigation-plus-sidebar-fabs']],
        '#cache' => ['contexts' => ['user.permissions']],
        'buttons' => $fab_buttons,
      ];
    }

    // Load the shared sidebar JS only when a panel is actually present.
    if (!empty($sides)) {
      $page_top['#attached']['library'][] = 'navigation_plus/sidebar';
    }
  }

  /**
   * Build a single sidebar panel, fully wrapped and ready for replacement.
   *
   * Renders one sidebar plugin in the same panel container the page-top
   * collector uses (id, classes, data-sidebar-type, and the isSidebarVisible()
   * open/closed flip), so the result is a drop-in for an AJAX ReplaceCommand on
   * "#{id}". Unlike the collector this ignores applies()/presence-gating -- the
   * caller has explicitly asked for this panel. Visibility still reflects the
   * current cookie state; the caller reveals it (e.g. via an InvokeCommand).
   *
   * @param string $id
   *   The sidebar plugin id; also its verbatim DOM id and the value its side's
   *   "{side}_sidebar" cookie holds while this panel is the open one.
   *
   * @return array
   *   The wrapped panel render array.
   *
   * @throws \Drupal\Component\Plugin\Exception\PluginException
   *   If no sidebar plugin with the given id exists.
   */
  public function buildSidebarPanel(string $id): array {
    $sidebar = $this->sidebarManager->createInstance($id);
    $definition = $sidebar->getPluginDefinition();
    $side = $definition['side'];
    $mode = $definition['mode'] ?? NULL;
    $tool = $definition['tool'] ?? NULL;

    // The plugin id is the verbatim DOM id; the side carries the offset.
    $panel = [
      '#type' => 'container',
      '#attributes' => [
        'id' => $id,
        'class' => ['navigation-plus-sidebar', "$side-sidebar"],
        'data-sidebar-type' => $definition['sidebar_type'],
      ],
    ] + $sidebar->build();

    // Always-on panels (no mode binding) persist across Edit-Mode toggles -- the
    // exit sweep (closeEphemeral) leaves them in place. Mark them so the client
    // can distinguish them from mode-bound panels.
    if ($mode === NULL) {
      $panel['#attributes']['data-sidebar-persistent'] = '';
    }

    if ($this->isSidebarVisible($id, $side, $mode, $tool)) {
      $panel['#attributes']["data-offset-$side"] = '';
    }
    else {
      $panel['#attributes']['class'][] = 'navigation-plus-hidden';
    }

    // Cache per user (panels may carry user-specific content, e.g. the chat
    // history) and vary by exactly the inputs isSidebarVisible() reads, so a
    // panel's open/closed state is never served stale or bled across users.
    $panel['#cache']['contexts'][] = 'user';
    $panel['#cache']['contexts'][] = "cookies:{$side}_sidebar";
    if ($mode !== NULL) {
      $panel['#cache']['contexts'][] = 'cookies:navigationMode';
    }
    if ($tool !== NULL) {
      $panel['#cache']['contexts'][] = 'cookies:activeTool';
    }

    return $panel;
  }

  /**
   * Decide whether a present sidebar panel is currently shown.
   *
   * Visibility is the AND of three conditions: the panel's mode binding matches
   * the active mode (or it is mode-independent), its tool binding matches the
   * active tool (or it is not tool-bound), and its side's open-panel cookie
   * names this panel. The active tool is read straight from the activeTool
   * cookie to keep the heavy tool plugins off this render path.
   *
   * @param string $id
   *   The sidebar plugin id; also the value its side's "{side}_sidebar" cookie
   *   holds while this panel is the open one.
   * @param string $side
   *   The side the panel sits on ('left' or 'right'); selects the
   *   "{side}_sidebar" cookie to read.
   * @param string|null $mode
   *   The mode the panel is bound to, or NULL when mode-independent.
   * @param string|null $tool
   *   The tool the panel is bound to, or NULL when not tool-bound.
   *
   * @return bool
   *   TRUE when the panel should be shown.
   */
  public function isSidebarVisible(string $id, string $side, ?string $mode, ?string $tool): bool {
    if ($mode !== NULL && $this->getMode() !== $mode) {
      return FALSE;
    }
    if ($tool !== NULL && $this->getActiveTool() !== $tool) {
      return FALSE;
    }
    return $this->requestStack->getCurrentRequest()->cookies->get("{$side}_sidebar") === $id;
  }

  /**
   * Preprocess top bar.
   */
  public function preprocessTopBar(&$variables) {
    $variables['#cache']['contexts'][] = 'cookies:navigationMode';
    // Hide the navigation top bar when in a mode.
    if ($this->getMode() !== 'none') {
      $variables['attributes']['class'][] = 'navigation-plus-hidden';
    }
  }


  /**
   * Get mode.
   *
   * Delegates to the lightweight ModeState service so the request-derived mode
   * lookup has a single source of truth that cycle-sensitive consumers can
   * depend on without pulling in this heavy UI service.
   *
   * @param string $cookie_name
   *   The name of the cookie.
   *
   * @return string
   *   Whether edit mode is enabled (Whether the toolbar is open or closed).
   */
  public function getMode(string $cookie_name = 'navigationMode'): string {
    return $this->modeState->getMode($cookie_name);
  }

  /**
   * Get active tool.
   *
   * @return string
   *   The active tool.
   */
  public function getActiveTool(): string {
    return $this->requestStack->getCurrentRequest()->cookies->get('activeTool') ?? 'pointer';
  }

  /**
   * Get tool plugins.
   *
   * @return \Drupal\navigation_plus\ToolInterface[]
   *   An array of tool plugins that apply to the routed entity.
   *
   * @throws \Drupal\Component\Plugin\Exception\PluginException
   */
  public function getToolPlugins(): array {
    $tool_definitions = $this->toolManager->getDefinitions();
    $tools = [];
    if (!empty($tool_definitions)) {
      $entity = $this->deriveEntityFromRoute();
      foreach ($tool_definitions as $tool_definition) {
        $tool = $this->toolManager->createInstance($tool_definition['id']);
        if ($entity && $tool->applies($entity)) {
          $tools[$tool_definition['id']] = $tool;
        }
      }
    }
    return $tools;
  }

  /**
   * Is valid view mode.
   *
   * @return bool
   *   Whether the view_mode is a valid view mode.
   */
  public function isValidViewMode(EntityInterface $entity, string $view_mode): bool {
    $valid_view_modes = $this->entityDisplayRepository->getViewModes($entity->getEntityTypeId());
    $valid_view_modes['default'] = TRUE;
    return !empty($valid_view_modes[$view_mode]);
  }

  /**
   * Derive entity from route.
   *
   * @return \Drupal\Core\Entity\EntityInterface|null
   *   Returns the entity for this route or NULL if there isn't one or there is
   *   more than one.
   */
  public function deriveEntityFromRoute() {
    if (empty($this->entity)) {
      $parameters = $this->routeMatch->getParameters()->all();
      $top_level_entity = NULL;
      foreach ($parameters as $parameter) {
        $entity = NULL;
        if ($parameter instanceof EntityInterface) {
          $entity = $parameter;
        }
        if ($parameter instanceof OverridesSectionStorageInterface) {
          $entity = $parameter->getContextValue('entity');
        }
        if ($parameter instanceof NestedAwareSectionStorage && $parameter->getRootStorage() instanceof OverridesSectionStorageInterface) {
          $entity = $parameter->getContextValue('entity');
        }
        if (!empty($entity) && is_null($top_level_entity)) {
          $top_level_entity = $entity;
        } elseif (!empty($entity) && !is_null($top_level_entity)) {
          if (
            $top_level_entity instanceof EntityInterface &&
            $entity instanceof EntityInterface &&
            $entity->bundle() === $top_level_entity->bundle() &&
            $entity->id() === $top_level_entity->id()
          ) {
            // These are the same entity. That's okay
            continue;
          }
          // If there is more than one entity it's not obvious which one is the parent,
          // so we should probably not try to edit.
          return NULL;
        }
      }
      if (!empty($top_level_entity)) {
        $this->entity = $top_level_entity;
      }
    }

    // If the entity is a Block Config Entity, load its Block Content Entity.
    if ($this->entity instanceof Block) {
      $plugin_id = $this->entity->getPluginId();
      if (str_contains($plugin_id, ':')) {
        [$entity_type, $uuid] = explode(':', $plugin_id);
        if ($this->entityTypeManager->hasDefinition($entity_type)) {
          $entities = $this->entityTypeManager->getStorage($entity_type)->loadByProperties(['uuid' => $uuid]);
          if (!empty($entities)) {
            $this->entity = reset($entities);
          }
        }
      }
    }

    return $this->entity;
  }

  public function clearDerivedEntity() {
    $this->entity = NULL;
  }

  /**
   * Add theme colors.
   *
   * @param array $element
   *   The layout builder element.
   */
  private function setThemeColors(array &$element) {
    // Add theme specific colors.
    $colors = $this->configFactory->get('navigation_plus.settings')->get('colors');
    $rules = '';
    if (!empty($colors)) {
      foreach($colors as $color => $hex) {
        $rules .= "--navigation-plus-$color-color: {$hex};\n";
      }
    }
    else {
      $rules = "--navigation-plus-main-color: #4b9ae4;\n";
    }
    if (!empty($rules)){
      $element['content']['content']['navigation_plus_ui'] = [
        '#type' => 'html_tag',
        '#tag' => 'style',
        '#value' => ":root {\n$rules}\n",
      ];
    }
  }

}
