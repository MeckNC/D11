<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\meck_layouts\SpacingFeed;

/**
 * Refreshes spacing during Drupal cron.
 */
final class SpacingHooks {

  public function __construct(private readonly SpacingFeed $feed) {}

  #[Hook('cron')]
  public function cron(): void {
    $this->feed->refreshIfStale();
  }

}
