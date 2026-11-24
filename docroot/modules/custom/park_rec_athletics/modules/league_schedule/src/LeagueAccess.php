<?php

declare(strict_types=1);

namespace Drupal\league_schedule;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\park_rec_athletics\ScorekeeperAccess;

/**
 * Who may see, score, reschedule and seed which league.
 *
 * Admins ("Administer leagues") can do everything. Scorekeepers (the shared
 * Parks & Rec scorekeeper role) only reach leagues whose sport and age
 * group match their limits, set once for leagues and tournaments.
 */
class LeagueAccess {

  public function __construct(
    protected AccountInterface $currentUser,
    protected ScorekeeperAccess $scorekeeperAccess,
    protected ModuleHandlerInterface $moduleHandler,
  ) {}

  /**
   * Whether the account administers leagues.
   */
  public function isAdmin(?AccountInterface $account = NULL): bool {
    return ($account ?? $this->currentUser)->hasPermission('administer leagues');
  }

  /**
   * Whether the account's sport/age-group limits include the league.
   */
  public function inScope(array $league, ?AccountInterface $account = NULL): bool {
    $account ??= $this->currentUser;
    return $this->isAdmin($account)
      || $this->scorekeeperAccess->allowsScope((int) $account->id(), $league['sport_tid'], $league['age_group_tid']);
  }

  /**
   * Can open the league's admin schedule page.
   */
  public function canView(array $league, ?AccountInterface $account = NULL): bool {
    $account ??= $this->currentUser;
    return $this->isAdmin($account) || ($account->hasPermission('manage league scores') && $this->inScope($league, $account));
  }

  /**
   * Can enter or correct scores in the league.
   */
  public function canScore(array $league, ?AccountInterface $account = NULL): bool {
    return $this->canView($league, $account);
  }

  /**
   * Can change game date, time and court.
   */
  public function canEditSchedule(array $league, ?AccountInterface $account = NULL): bool {
    $account ??= $this->currentUser;
    return $this->isAdmin($account)
      || ($account->hasPermission('edit league game schedule') && $this->canScore($league, $account));
  }

  /**
   * Can read the change log.
   */
  public function canViewLog(array $league, ?AccountInterface $account = NULL): bool {
    $account ??= $this->currentUser;
    return $this->isAdmin($account) || ($account->hasPermission('view league change log') && $this->inScope($league, $account));
  }

  /**
   * Whether seeding a tournament is available at all (module enabled).
   */
  public function seedingAvailable(): bool {
    return $this->moduleHandler->moduleExists('tournament_bracket');
  }

  /**
   * Can seed a tournament from standings: admins of both, module enabled.
   */
  public function canSeed(?AccountInterface $account = NULL): bool {
    $account ??= $this->currentUser;
    return $this->seedingAvailable() && $this->isAdmin($account) && $account->hasPermission('administer tournaments');
  }

  /**
   * Route access callbacks (service notation in routing.yml).
   */
  public function accessView(RouteMatchInterface $route_match, AccountInterface $account): AccessResultInterface {
    $league = $this->routeLeague($route_match);
    return $league ? $this->result($this->canView($league, $account), $league) : AccessResult::forbidden();
  }

  /**
   * Score route access.
   */
  public function accessScore(RouteMatchInterface $route_match, AccountInterface $account): AccessResultInterface {
    $league = $this->routeLeague($route_match);
    return $league ? $this->result($this->canScore($league, $account), $league) : AccessResult::forbidden();
  }

  /**
   * Game edit route access.
   */
  public function accessEditSchedule(RouteMatchInterface $route_match, AccountInterface $account): AccessResultInterface {
    $league = $this->routeLeague($route_match);
    return $league ? $this->result($this->canEditSchedule($league, $account), $league) : AccessResult::forbidden();
  }

  /**
   * Change log route access.
   */
  public function accessLog(RouteMatchInterface $route_match, AccountInterface $account): AccessResultInterface {
    $league = $this->routeLeague($route_match);
    return $league ? $this->result($this->canViewLog($league, $account), $league) : AccessResult::forbidden();
  }

  /**
   * Seed route access.
   */
  public function accessSeed(AccountInterface $account): AccessResultInterface {
    return AccessResult::allowedIf($this->canSeed($account))->cachePerPermissions()->setCacheMaxAge(0);
  }

  /**
   * League list and "today's games": admins and scorekeepers.
   */
  public function accessList(AccountInterface $account): AccessResultInterface {
    // 1.1.0: My Leagues is for league admins. Scorekeepers use
    // Athletics > Schedules & results, so the menu shows them only that.
    return AccessResult::allowedIfHasPermission($account, 'administer leagues');
  }

  /**
   * Public league page: published or completed leagues, never archived ones.
   *
   * Archived leagues are hidden from the public (anonymous visitors get
   * Access denied); editors who can open the admin schedule still see them.
   */
  public function accessPublic(RouteMatchInterface $route_match, AccountInterface $account): AccessResultInterface {
    $league_schedule_league = $this->routeLeague($route_match);
    if (!$league_schedule_league) {
      return AccessResult::forbidden();
    }
    $public = empty($league_schedule_league['archived'])
      && in_array($league_schedule_league['status'], ['published', 'completed'], TRUE);
    return AccessResult::allowedIf(($public && $account->hasPermission('access content')) || $this->canView($league_schedule_league, $account))
      ->cachePerPermissions()->cachePerUser()
      ->addCacheTags(LeagueStorage::cacheTags($league_schedule_league['id']));
  }

  /**
   * The league loaded for the current route, if any.
   */
  protected function routeLeague(RouteMatchInterface $route_match): ?array {
    $league = $route_match->getParameter('league_schedule_league');
    return is_array($league) ? $league : NULL;
  }

  /**
   * Builds an uncacheable-per-user access result.
   */
  protected function result(bool $allowed, array $league): AccessResultInterface {
    return AccessResult::allowedIf($allowed)->cachePerUser()->addCacheTags(LeagueStorage::cacheTags($league['id']));
  }

}
