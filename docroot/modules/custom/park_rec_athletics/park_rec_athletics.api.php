<?php

/**
 * @file
 * Hooks provided by Park and Rec Athletics.
 */

/**
 * Reports how many records use shared athletics terms.
 *
 * Used to block deleting a term (or a facility whose courts are used) while
 * records still point at it. Editors unpublish ("retire") terms instead.
 *
 * @param string $vid
 *   Vocabulary ID: pr_sport, pr_age_group, pr_season or pr_facility.
 * @param int[] $tids
 *   Term IDs to check.
 *
 * @return array<int, int>
 *   Use count keyed by term ID. Omit unused terms.
 */
function hook_park_rec_athletics_term_usage(string $vid, array $tids): array {
  $field = ['pr_sport' => 'sport_tid', 'pr_age_group' => 'age_group_tid'][$vid] ?? NULL;
  if (!$field) {
    return [];
  }
  $query = \Drupal::database()->select('my_league', 'l')->condition("l.$field", $tids, 'IN');
  $query->addField('l', $field, 'tid');
  $query->addExpression('COUNT(*)', 'n');
  return $query->groupBy("l.$field")->execute()->fetchAllKeyed();
}


/**
 * Adds one day's games to Athletics > Schedules & results.
 *
 * Return only games the account may score, in leagues or tournaments that
 * are not archived.
 *
 * @param string $date
 *   Day as Y-m-d (site time zone).
 * @param \Drupal\Core\Session\AccountInterface $account
 *   The person viewing the page.
 *
 * @return array
 *   Items, each with: 'sort' (string, e.g. "18:00 League name 3"), 'kind'
 *   ('league' or 'tournament'), 'title', 'meta' (plain text), optional
 *   'link' (Url) and 'link_title', and 'form' (a render array: the module's
 *   own score form, built with a form ID unique to the game).
 */
function hook_park_rec_athletics_day_games(string $date, \Drupal\Core\Session\AccountInterface $account): array {
  return [];
}
