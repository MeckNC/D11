<?php

declare(strict_types=1);

namespace Drupal\meck_canvas\Hook;

use Drupal\canvas\PropShape\CandidateStorablePropShape;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Adapts Drupal Canvas to the County sites.
 */
final class CanvasHooks {

  /**
   * The text formats offered for formatted text, the default first.
   *
   * Full HTML first, as in the Meck Text block.
   */
  public const FORMATS = ['full_html', 'filtered_html', 'simple', 'meck_safe_embed'];

  public function __construct(private readonly EntityTypeManagerInterface $entityTypeManager) {}

  /**
   * Implements hook_canvas_storable_prop_shape_alter().
   *
   * Canvas's own text format allows only bold, links and lists, so headings,
   * tables, quotes and videos would be removed. Formatted text uses the
   * site's formats instead. Who may use each one is still up to its
   * permission.
   */
  #[Hook('canvas_storable_prop_shape_alter')]
  public function textFormats(CandidateStorablePropShape $storable_prop_shape): void {
    $schema = $storable_prop_shape->shape->schema;
    if (($schema['contentMediaType'] ?? '') !== 'text/html' || ($schema['x-formatting-context'] ?? 'block') !== 'block') {
      return;
    }
    $formats = array_keys($this->entityTypeManager->getStorage('filter_format')->loadMultiple(self::FORMATS));
    $formats = array_values(array_intersect(self::FORMATS, $formats));
    if ($formats !== []) {
      $storable_prop_shape->fieldInstanceSettings['allowed_formats'] = [...$formats, 'canvas_html_block'];
    }
  }

}
