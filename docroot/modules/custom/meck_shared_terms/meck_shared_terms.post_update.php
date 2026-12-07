<?php

/**
 * @file
 * Post update functions for Meck Shared Terms.
 */

declare(strict_types=1);

/**
 * Facility Category follows County: first sync on every other site (1.2.0).
 *
 * Local facility categories with County's names take County's IDs (same term
 * numbers, so tagged facilities keep them); any County doesn't have are kept
 * and listed. Asks past the page cache and Varnish, so it reads County's
 * new feed even when this site updates before County's cache is cleared.
 */
function meck_shared_terms_post_update_facility_category_follows_county(): string {
  /** @var \Drupal\meck_shared_terms\SharedTerms $sync */
  $sync = \Drupal::service('meck_shared_terms.sync');
  if ($sync->isSource()) {
    return (string) t('This is County: Facility Category is now one of the lists the other sites follow.');
  }
  $sync->refresh(TRUE);
  $status = $sync->status();
  if ($status['ok'] === FALSE) {
    return (string) t('County could not be read (@m). Cron or "drush meck-shared-terms:sync" will load Facility Category later; the terms here are unchanged.', ['@m' => $status['message']]);
  }
  return (string) t('Shared terms from County: @m', ['@m' => $status['message']]);
}
