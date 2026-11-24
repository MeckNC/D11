<?php

namespace Drupal\meck_dam\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * Hooks for responsive image integration with Acquia DAM assets.
 */
final class ResponsiveImageHooks {

  /**
   * Constructs a ResponsiveImageHooks object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager.
   */
  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * Implements hook_preprocess_responsive_image().
   */
  #[Hook('preprocess_responsive_image')]
  public function preprocessResponsiveImage(array &$variables): void {
    // Acquia DAM's StreamWrapper and EmbedCodeUrlBuilder generate the
    // proper Widen CDN URLs with crop parameters (?crop=yes&w=...&h=...&a=...)
    // for each breakpoint in responsive images once the acquia_dam patch is applied.
  }

}
