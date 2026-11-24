<?php

declare(strict_types=1);

namespace Drupal\tournament_bracket;

use Drupal\Core\Database\Query\SelectInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\park_rec_athletics\AthleticsLists;
use Drupal\park_rec_athletics\ScorekeeperAccess;

/**
 * Tournament access on top of the shared Parks & Rec scorekeeper limits.
 *
 * The limits (table parks_rec_scorekeeper_access, sport and age-group term
 * IDs) and the shared role belong to Park and Rec Athletics
 * (service park_rec_athletics.scorekeeper_access), so one person has one set
 * of limits for tournaments and, later, leagues.
 *
 * Rule: people with "administer tournaments" can do everything. Everyone
 * else needs "manage tournament scores" (or "view tournament change log"
 * for the log) plus an access row: either "all" or the tournament's sport is
 * checked AND its age group is checked. No row, or no boxes checked, means
 * no tournaments.
 */
class TournamentAccess {

  public const TABLE = ScorekeeperAccess::TABLE;
  public const ROLE = ScorekeeperAccess::ROLE;

  public function __construct(
    protected ScorekeeperAccess $shared,
    protected AthleticsLists $lists,
  ) {}

  /**
   * Published sports, plus any term IDs in $keep, as options.
   *
   * @return array<int, string>
   *   Names keyed by term ID.
   */
  public function sports(array $keep = []): array {
    return $this->lists->options(AthleticsLists::SPORT, $keep);
  }

  /**
   * Published age groups, plus any term IDs in $keep, as options.
   *
   * @return array<int, string>
   *   Names keyed by term ID.
   */
  public function ageGroups(array $keep = []): array {
    return $this->lists->options(AthleticsLists::AGE_GROUP, $keep);
  }

  /**
   * Term names for a list of term IDs, comma separated.
   */
  public function names(array $tids): string {
    $this->lists->loadTerms($tids);
    return implode(', ', array_filter(array_map(fn($tid) => $this->lists->label((int) $tid), $tids)));
  }

  /**
   * Whether a user's limits allow a sport and age group (by term ID).
   */
  public function allowsScope(int $uid, int $sportTid, int $ageGroupTid): bool {
    return $this->shared->allowsScope($uid, $sportTid, $ageGroupTid);
  }

  /**
   * Limits for a user; see ScorekeeperAccess::limits().
   */
  public function limits(int $uid): array {
    return $this->shared->limits($uid);
  }

  /**
   * Saves limits for a user (term IDs).
   */
  public function setLimits(int $uid, bool $all, array $sports, array $ageGroups, int $changedBy, int $time): void {
    $this->shared->setLimits($uid, $all, $sports, $ageGroups, $changedBy, $time);
  }

  /**
   * Removes a user's limits.
   */
  public function deleteLimits(int $uid): void {
    $this->shared->deleteLimits($uid);
  }

  /**
   * All access rows, by user ID.
   */
  public function allLimits(): array {
    return $this->shared->allLimits();
  }

  /**
   * Whether a user can see every tournament.
   */
  public function isAdmin(AccountInterface $account): bool {
    return $account->hasPermission('administer tournaments');
  }

  /**
   * Whether limits allow a tournament.
   */
  public function limitsAllow(array $limits, array $tournament): bool {
    return ScorekeeperAccess::limitsAllow($limits, (int) ($tournament['sport_tid'] ?? 0), (int) ($tournament['age_group_tid'] ?? 0));
  }

  /**
   * Whether the account may enter and correct scores in a tournament.
   */
  public function canScore(AccountInterface $account, array $tournament): bool {
    if ($this->isAdmin($account)) {
      return TRUE;
    }
    return $account->hasPermission('manage tournament scores')
      && $this->limitsAllow($this->limits((int) $account->id()), $tournament);
  }

  /**
   * Whether the account may change a game's date, time and court.
   */
  public function canSchedule(AccountInterface $account, array $tournament): bool {
    if ($this->isAdmin($account)) {
      return TRUE;
    }
    return $account->hasPermission('edit tournament game schedule') && $this->canScore($account, $tournament);
  }

  /**
   * Whether the account may read a tournament's change log.
   */
  public function canViewLog(AccountInterface $account, array $tournament): bool {
    if ($this->isAdmin($account)) {
      return TRUE;
    }
    return $account->hasPermission('view tournament change log')
      && $this->limitsAllow($this->limits((int) $account->id()), $tournament);
  }

  /**
   * Limits a tournament query (alias "t") to what the account may score.
   */
  public function filterQuery(SelectInterface $query, AccountInterface $account, string $alias = 't'): SelectInterface {
    if ($this->isAdmin($account)) {
      return $query;
    }
    $limits = $this->limits((int) $account->id());
    if (!$account->hasPermission('manage tournament scores')) {
      $query->alwaysFalse();
      return $query;
    }
    if ($limits['all']) {
      return $query;
    }
    if (!$limits['sports'] || !$limits['age_groups']) {
      $query->alwaysFalse();
      return $query;
    }
    $query->condition($alias . '.sport_tid', $limits['sports'], 'IN');
    $query->condition($alias . '.age_group_tid', $limits['age_groups'], 'IN');
    return $query;
  }

}
