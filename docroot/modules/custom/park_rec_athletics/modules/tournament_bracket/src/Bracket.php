<?php

declare(strict_types=1);

namespace Drupal\tournament_bracket;

use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Pure helpers for single-elimination brackets (no database access).
 */
final class Bracket {

  /**
   * Smallest and largest number of teams.
   */
  public const MIN_TEAMS = 2;
  public const MAX_TEAMS = 32;

  /**
   * Bracket size: the next power of two at or above the team count.
   */
  public static function size(int $teams): int {
    $size = 2;
    while ($size < $teams) {
      $size *= 2;
    }
    return $size;
  }

  /**
   * Number of rounds for a team count.
   */
  public static function rounds(int $teams): int {
    return (int) log(self::size($teams), 2);
  }

  /**
   * Standard seed order, e.g. 8 teams: 1, 8, 4, 5, 2, 7, 3, 6.
   *
   * Pairs (0,1), (2,3)... are the round 1 games. Seeds above the team count
   * are byes, so the top seeds get the byes.
   *
   * @return int[]
   *   Seeds in bracket order.
   */
  public static function seedOrder(int $size): array {
    $order = [1, 2];
    while (count($order) < $size) {
      $n = count($order) * 2;
      $next = [];
      foreach ($order as $seed) {
        $next[] = $seed;
        $next[] = $n + 1 - $seed;
      }
      $order = $next;
    }
    return $order;
  }

  /**
   * Round 1 pairings as [seedA, seedB|null] (null is a bye).
   *
   * @return array<int, array{0: int, 1: int|null}>
   *   Pairs by position.
   */
  public static function firstRoundPairs(int $teams): array {
    $order = self::seedOrder(self::size($teams));
    $pairs = [];
    for ($i = 0; $i < count($order); $i += 2) {
      $a = $order[$i];
      $b = $order[$i + 1];
      if ($a > $teams) {
        [$a, $b] = [$b, $a];
      }
      $pairs[] = [$a, $b <= $teams ? $b : NULL];
    }
    return $pairs;
  }

  /**
   * Games in a round (1-based round).
   */
  public static function gamesInRound(int $round, int $rounds): int {
    return 2 ** ($rounds - $round);
  }

  /**
   * Round name, e.g. "Quarterfinals".
   */
  public static function roundName(int $round, int $rounds): TranslatableMarkup {
    $games = self::gamesInRound($round, $rounds);
    return match ($games) {
      1 => new TranslatableMarkup('Final'),
      2 => new TranslatableMarkup('Semifinals'),
      4 => new TranslatableMarkup('Quarterfinals'),
      default => new TranslatableMarkup('Round of @n', ['@n' => $games * 2]),
    };
  }

  /**
   * Short stage name for one game, e.g. "Semifinal 1" or "Round of 16".
   */
  public static function stageName(int $round, int $position, int $rounds): TranslatableMarkup {
    $games = self::gamesInRound($round, $rounds);
    return match ($games) {
      1 => new TranslatableMarkup('Final'),
      2 => new TranslatableMarkup('Semifinal @n', ['@n' => $position + 1]),
      4 => new TranslatableMarkup('Quarterfinal @n', ['@n' => $position + 1]),
      default => new TranslatableMarkup('Round of @n', ['@n' => $games * 2]),
    };
  }

  /**
   * Where the winner of a game goes: [round, position, slot] or NULL.
   *
   * @return array{0: int, 1: int, 2: int}|null
   *   Next round, position and slot (1 or 2); NULL after the final.
   */
  public static function next(int $round, int $position, int $rounds): ?array {
    if ($round >= $rounds) {
      return NULL;
    }
    return [$round + 1, intdiv($position, 2), $position % 2 === 0 ? 1 : 2];
  }

}
