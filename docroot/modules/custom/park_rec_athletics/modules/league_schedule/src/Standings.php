<?php

declare(strict_types=1);

namespace Drupal\league_schedule;

/**
 * Computes league standings from scored games.
 *
 * Styles:
 * - games_back: Rank, Team, W, L, (T), GB. Ranked by win %. A tie counts as
 *   half a win and half a loss: Win % = (W + 0.5T) / GP, and GB compares
 *   W + 0.5T and L + 0.5T with the leader.
 * - points: Rank, Team, W, L, T, Pts with W = 3, T = 1, L = 0. No GB.
 *
 * After the main measure, ties in the standings are broken by the league's
 * tiebreak rule, then by team name (A to Z) so the order is stable.
 */
class Standings {

  /**
   * Tiebreak rules: machine name => criteria after the main measure.
   */
  public const TIEBREAKS = [
    'win_pd_pa' => ['pd', 'pa'],
    'win_h2h_pd_pa' => ['h2h', 'pd', 'pa'],
    'win_h2h_pa' => ['h2h', 'pa'],
    'pts_h2h_gd' => ['h2h', 'pd'],
  ];

  /**
   * Standings style labels.
   *
   * @return array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>
   *   Labels.
   */
  public static function styles(): array {
    return [
      'games_back' => t('Games back (W, L, GB)'),
      'points' => t('Points (W, L, T, Pts; win 3, tie 1, loss 0)'),
    ];
  }

  /**
   * Tiebreak dropdown labels.
   *
   * @return array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>
   *   Labels.
   */
  public static function tiebreakOptions(): array {
    return [
      'win_pd_pa' => t('Win %, then point differential, then fewest points allowed'),
      'win_h2h_pd_pa' => t('Win %, then head-to-head, then point differential, then fewest points allowed'),
      'win_h2h_pa' => t('Win %, then head-to-head, then points allowed'),
      'pts_h2h_gd' => t('Points (W3/T1/L0), then head-to-head, then goal differential'),
    ];
  }

  /**
   * Maps a sport term's default tiebreak (park_rec_athletics) to a rule.
   */
  public static function ruleFromSport(string $style, string $sportTiebreak): string {
    if ($style === 'points') {
      return 'pts_h2h_gd';
    }
    return match ($sportTiebreak) {
      'head_to_head' => 'win_h2h_pd_pa',
      'points_allowed' => 'win_h2h_pa',
      default => 'win_pd_pa',
    };
  }

  /**
   * Computes standings rows, best first.
   *
   * @param array $league
   *   A loaded league (teams, games, standings_style, ties_allowed,
   *   tiebreak).
   *
   * @return array<int, array>
   *   Rows with rank, team_id, name, gp, w, l, t, pts, pf, pa, pd, pct, gb
   *   (float) and record (plain text, for example "9-1" or "6-2-2").
   */
  public function compute(array $league): array {
    $rows = [];
    foreach ($league['teams'] as $id => $team) {
      $rows[$id] = [
        'team_id' => $id,
        'name' => $team['name'],
        'gp' => 0,
        'w' => 0,
        'l' => 0,
        't' => 0,
        'pts' => 0,
        'pf' => 0,
        'pa' => 0,
        'pd' => 0,
        'pct' => 0.0,
        'gb' => 0.0,
        'rank' => 0,
        'record' => '',
      ];
    }
    $played = [];
    foreach ($league['games'] as $g) {
      if (!LeagueStorage::isScored($g) || !isset($rows[$g['home_team']], $rows[$g['away_team']])) {
        continue;
      }
      $played[] = $g;
      foreach ([
        [$g['home_team'], $g['home_score'], $g['away_score']],
        [$g['away_team'], $g['away_score'], $g['home_score']],
      ] as [$team, $for, $against]) {
        $rows[$team]['gp']++;
        $rows[$team]['pf'] += $for;
        $rows[$team]['pa'] += $against;
        if ($for > $against) {
          $rows[$team]['w']++;
        }
        elseif ($for < $against) {
          $rows[$team]['l']++;
        }
        else {
          $rows[$team]['t']++;
        }
      }
    }
    foreach ($rows as &$r) {
      $r['pd'] = $r['pf'] - $r['pa'];
      $r['pts'] = 3 * $r['w'] + $r['t'];
      $r['pct'] = $r['gp'] ? ($r['w'] + 0.5 * $r['t']) / $r['gp'] : 0.0;
      $r['record'] = $r['w'] . '-' . $r['l'] . ($r['t'] || $league['ties_allowed'] ? '-' . $r['t'] : '');
    }
    unset($r);

    $primary = $league['standings_style'] === 'points' ? 'pts' : 'pct';
    $criteria = array_merge([$primary], self::TIEBREAKS[$league['tiebreak']] ?? self::TIEBREAKS['win_pd_pa']);
    $ordered = $this->rankGroup(array_values($rows), $criteria, $played);

    $leader = $ordered[0] ?? NULL;
    foreach ($ordered as $i => &$r) {
      $r['rank'] = $i + 1;
      if ($leader) {
        $leaderW = $leader['w'] + 0.5 * $leader['t'];
        $leaderL = $leader['l'] + 0.5 * $leader['t'];
        $w = $r['w'] + 0.5 * $r['t'];
        $l = $r['l'] + 0.5 * $r['t'];
        $r['gb'] = (($leaderW - $w) + ($l - $leaderL)) / 2;
      }
    }
    unset($r);
    return $ordered;
  }

  /**
   * Orders a group of teams by the criteria, recursing into ties.
   */
  protected function rankGroup(array $group, array $criteria, array $played): array {
    if (count($group) < 2) {
      return $group;
    }
    if (!$criteria) {
      usort($group, static fn($a, $b) => strnatcasecmp($a['name'], $b['name']));
      return $group;
    }
    $criterion = array_shift($criteria);
    $values = [];
    $ids = array_column($group, 'team_id');
    foreach ($group as $i => $r) {
      $values[$i] = match ($criterion) {
        'pct' => round($r['pct'], 6),
        'pts' => (float) $r['pts'],
        'pd' => (float) $r['pd'],
        // Fewer points allowed is better.
        'pa' => (float) -$r['pa'],
        'h2h' => $this->headToHead($r['team_id'], $ids, $played),
        default => 0.0,
      };
    }
    $buckets = [];
    foreach ($group as $i => $r) {
      $buckets[(string) $values[$i]][] = $r;
    }
    uksort($buckets, static fn($a, $b) => (float) $b <=> (float) $a);
    $out = [];
    foreach ($buckets as $bucket) {
      foreach ($this->rankGroup($bucket, $criteria, $played) as $r) {
        $out[] = $r;
      }
    }
    return $out;
  }

  /**
   * Win % (tie = half) in games among the tied teams; 0.5 if none played.
   */
  protected function headToHead(int $team, array $group, array $played): float {
    $gp = 0;
    $w = 0.0;
    foreach ($played as $g) {
      if (!in_array($g['home_team'], $group, TRUE) || !in_array($g['away_team'], $group, TRUE)) {
        continue;
      }
      if ($g['home_team'] === $team || $g['away_team'] === $team) {
        $gp++;
        $for = $g['home_team'] === $team ? $g['home_score'] : $g['away_score'];
        $against = $g['home_team'] === $team ? $g['away_score'] : $g['home_score'];
        $w += $for > $against ? 1 : ($for === $against ? 0.5 : 0);
      }
    }
    return $gp ? round($w / $gp, 6) : 0.5;
  }

  /**
   * Formats games back: "—" for the leader, else "1", "1.5".
   */
  public static function formatGb(float $gb): string {
    if (abs($gb) < 0.0001) {
      return '—';
    }
    return rtrim(rtrim(number_format($gb, 1, '.', ''), '0'), '.');
  }

  /**
   * Plain-language public note about ranking and tiebreaks.
   */
  public static function note(array $league, string $scoreLabel): string {
    $plural = mb_strtolower(trim($scoreLabel)) ?: 'points';
    $unit = rtrim($plural, 's') ?: 'point';
    $words = [
      'h2h' => t('head-to-head record'),
      'pd' => t('@unit differential', ['@unit' => $unit]),
      'pa' => t('fewest @plural allowed', ['@plural' => $plural]),
    ];
    $criteria = self::TIEBREAKS[$league['tiebreak']] ?? self::TIEBREAKS['win_pd_pa'];
    $list = implode(', then ', array_map(static fn($c) => (string) $words[$c], $criteria));
    if ($league['standings_style'] === 'points') {
      $main = (string) t('Teams are ranked by points: win 3, tie 1, loss 0.');
    }
    elseif ($league['ties_allowed']) {
      $main = (string) t('Teams are ranked by win percentage. A tie counts as half a win and half a loss.');
    }
    else {
      $main = (string) t('Teams are ranked by win percentage.');
    }
    return $main . ' ' . t('Ties in the standings are broken by @list.', ['@list' => $list]);
  }

}
