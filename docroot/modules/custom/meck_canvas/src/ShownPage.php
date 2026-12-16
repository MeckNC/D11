<?php

declare(strict_types=1);

namespace Drupal\meck_canvas;

use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\node\NodeInterface;

/**
 * The page a component is shown on, or previewed with in Canvas.
 */
final class ShownPage {

  /**
   * Cache contexts for output that depends on the page.
   */
  public const CONTEXTS = ['route', 'languages:language_content'];

  /**
   * The page, or NULL away from a page.
   */
  public static function get(RouteMatchInterface $route_match): ?NodeInterface {
    foreach (['node', 'preview_entity', 'entity'] as $name) {
      $node = $route_match->getParameter($name);
      if ($node instanceof NodeInterface) {
        return $node;
      }
    }
    return NULL;
  }

}
