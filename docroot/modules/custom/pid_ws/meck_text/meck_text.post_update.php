<?php

/**
 * @file
 * Post update functions for Meck Text.
 */

declare(strict_types=1);

use Drupal\meck_text\WidthUpdater;

/**
 * Sets saved Meck Text blocks to 100% of their column, except on news.
 */
function meck_text_post_update_full_width(array &$sandbox): string {
  return WidthUpdater::run($sandbox);
}
