<?php

declare(strict_types=1);

namespace Drupal\navigation_plus\Attribute;

use Drupal\Component\Plugin\Attribute\AttributeBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * The Sidebar attribute.
 *
 * Sidebar plugins are the single mechanism for contributing panels to the
 * navigation_plus sidebar wrappers. The wrappers render on every page;
 * whether a panel exists in the DOM is decided by the plugin's applies(),
 * while whether an existing panel is visible is decided by its binding ($mode,
 * $tool) plus its side's open-panel cookie. Panels are present-but-hidden and revealed
 * client-side -- the wrappers are never re-rendered on a mode or tool switch.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final class Sidebar extends AttributeBase {

  /**
   * Constructs a new Sidebar instance.
   *
   * @param string $id
   *   The plugin ID. It is the panel's single identity: used verbatim as the
   *   panel wrapper DOM id and as the value stored in its side's open-panel
   *   cookie ("{side}_sidebar") while this panel is the one open on that side.
   *   Use snake_case; the side is carried by $side, never baked into the id.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup|null $label
   *   The human-readable name of the sidebar.
   * @param string $side
   *   Which sidebar wrapper to render into: 'left' or 'right'.
   * @param int $weight
   *   The order the panel appears within its wrapper.
   * @param string $sidebar_type
   *   The data-sidebar-type value that selects the JS behavior (the JS sidebar
   *   plugin type). Defaults to 'default' (DefaultSidebar).
   * @param string|null $mode
   *   Bind visibility to a navigation_plus mode (for example 'edit'). The panel
   *   is hidden whenever that mode is not the active mode. NULL means the panel
   *   is mode-independent and always-on (for example the AI chat).
   * @param string|null $tool
   *   Bind visibility to a navigation_plus tool. The panel is hidden whenever
   *   that tool is not the active tool. NULL means the panel is not tool-bound.
   * @param bool $use_lazy_builder
   *   Render this panel behind a #lazy_builder placeholder so that, under
   *   BigPipe, its markup and attached assets stream in after the initial
   *   response instead of rendering inline. Opt in only when the panel needs
   *   it: a panel whose content is a deferred-upgrade custom element (e.g. the
   *   <deep-chat> AI panel) breaks when its callbacks are wired inline before
   *   the upgrade. Most panels render inline (the default) for flicker-free SSR.
   */
  public function __construct(
    public readonly string $id,
    public readonly ?TranslatableMarkup $label,
    public readonly string $side,
    public readonly int $weight,
    public readonly string $sidebar_type = 'default',
    public readonly ?string $mode = NULL,
    public readonly ?string $tool = NULL,
    public readonly bool $use_lazy_builder = FALSE,
  ) {}

}
