<?php

/**
 * @file
 * Hooks provided by the Tournament Bracket module.
 */

/**
 * @addtogroup hooks
 * @{
 */

/**
 * Alters the seed order before a tournament is seeded from standings.
 *
 * Called by \Drupal\tournament_bracket\TournamentStorage::seedFromStandings(),
 * the admin-only hook point for a future league module. There is no UI.
 * Seeding is refused once any score or forfeit is entered, and every seeding
 * is written to the tournament's change log.
 *
 * @param array $rows
 *   Teams best first; each has 'name' and 'record' (plain text). Reorder,
 *   rename or remove rows. 2 to 32 unique names must remain.
 * @param array $context
 *   Keys: 'tournament' (the loaded tournament array) and 'source' (text).
 */
function hook_tournament_bracket_seed_order_alter(array &$rows, array $context): void {
  // Example: leave out a team that withdrew before the tournament.
  $rows = array_values(array_filter($rows, static fn($row) => $row['name'] !== 'Withdrawn Team'));
}

/**
 * @} End of "addtogroup hooks".
 */
