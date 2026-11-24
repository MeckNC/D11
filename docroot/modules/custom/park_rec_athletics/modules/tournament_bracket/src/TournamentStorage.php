<?php

declare(strict_types=1);

namespace Drupal\tournament_bracket;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\park_rec_athletics\AthleticsLists;

/**
 * Reads and writes tournaments, teams, games and the change log.
 *
 * Every write goes through this class so that advancement, cascades, the
 * change log, the tournament status and cache invalidation stay in step.
 */
class TournamentStorage {

  use StringTranslationTrait;

  public const T_TOURNAMENT = 'tournament_bracket_tournament';
  public const T_TEAM = 'tournament_bracket_team';
  public const T_GAME = 'tournament_bracket_game';
  public const T_LOG = 'tournament_bracket_log';

  /**
   * Outcomes that count as a played (or forfeited) result.
   */
  public const RESULT_OUTCOMES = ['score', 'forfeit'];

  /**
   * Static cache of loaded tournaments.
   *
   * @var array<int, array|null>
   */
  protected array $loaded = [];

  public function __construct(
    protected Connection $database,
    protected TimeInterface $time,
    protected AccountInterface $currentUser,
    protected CacheTagsInvalidatorInterface $cacheTagsInvalidator,
    protected ModuleHandlerInterface $moduleHandler,
    protected AthleticsLists $lists,
  ) {}

  /**
   * Cache tags for one tournament.
   *
   * @return string[]
   *   The tags.
   */
  public static function cacheTags(int $id): array {
    return ['tournament_bracket:' . $id];
  }

  /**
   * Loads a tournament with its teams and games.
   *
   * @return array|null
   *   Tournament row plus 'teams' (by id), 'games' (by id, bracket order),
   *   'index' [round][position] => game id, 'rounds'. Term IDs (sport_tid,
   *   age_group_tid, season_tid, facility_tid, and court_tid on games) are
   *   resolved to names in sport, age_group, season, facility and court,
   *   plus address (for maps), court_list (court names by term ID, retired
   *   courts in use included), score_label, sport_defaults and term_tags
   *   (cache tags of every term shown).
   */
  public function load(int $id, bool $reset = FALSE): ?array {
    if (!$reset && array_key_exists($id, $this->loaded)) {
      return $this->loaded[$id];
    }
    $t = $this->database->select(self::T_TOURNAMENT, 't')
      ->fields('t')
      ->condition('id', $id)
      ->execute()
      ->fetchAssoc();
    if (!$t) {
      return $this->loaded[$id] = NULL;
    }
    $t['id'] = (int) $t['id'];
    $t['team_count'] = (int) $t['team_count'];
    $t['changed'] = (int) $t['changed'];
    $t['created'] = (int) $t['created'];
    // 1.1.0 columns (0 before update 10001 has run).
    foreach (['league_id', 'archived', 'archived_by', 'archived_with_league'] as $k) {
      $t[$k] = (int) ($t[$k] ?? 0);
    }
    foreach (['sport', 'age_group', 'season', 'facility'] as $k) {
      $t[$k . '_tid'] = (int) $t[$k . '_tid'];
    }
    $t['teams'] = [];
    $teams = $this->database->select(self::T_TEAM, 'm')
      ->fields('m')
      ->condition('tournament_id', $id)
      ->orderBy('seed')
      ->execute();
    foreach ($teams as $row) {
      $t['teams'][(int) $row->id] = ['id' => (int) $row->id, 'seed' => (int) $row->seed, 'name' => (string) $row->name];
    }
    $t['games'] = [];
    $t['index'] = [];
    $games = $this->database->select(self::T_GAME, 'g')
      ->fields('g')
      ->condition('tournament_id', $id)
      ->orderBy('round')
      ->orderBy('position')
      ->execute();
    foreach ($games as $row) {
      $g = self::castGame((array) $row);
      $t['games'][$g['id']] = $g;
      $t['index'][$g['round']][$g['position']] = $g['id'];
    }
    $t['rounds'] = $t['team_count'] >= Bracket::MIN_TEAMS ? Bracket::rounds($t['team_count']) : 0;
    $this->resolveTerms($t);
    return $this->loaded[$id] = $t;
  }

  /**
   * Adds term names, the maps address and courts to a loaded tournament.
   */
  protected function resolveTerms(array &$t): void {
    $courtTids = array_values(array_unique(array_filter(array_column($t['games'], 'court_tid'))));
    $all = array_merge([$t['sport_tid'], $t['age_group_tid'], $t['season_tid'], $t['facility_tid']], $courtTids);
    $this->lists->loadTerms($all);
    foreach (['sport', 'age_group', 'season', 'facility'] as $k) {
      $t[$k] = $this->lists->label($t[$k . '_tid']);
    }
    $t['address'] = $this->lists->address($t['facility_tid']);
    $t['court_list'] = $this->lists->courts($t['facility_tid'], $courtTids);
    foreach ($t['games'] as &$g) {
      $g['court'] = $this->lists->label($g['court_tid']);
    }
    unset($g);
    $t['sport_defaults'] = $this->lists->sportDefaults($t['sport_tid']);
    $t['score_label'] = $t['sport_defaults']['score_label'];
    $tags = [];
    foreach (array_merge($all, array_keys($t['court_list'])) as $tid) {
      if ($tid) {
        $tags[] = 'taxonomy_term:' . $tid;
      }
    }
    $t['term_tags'] = array_values(array_unique($tags));
  }

  /**
   * Casts a game row to typed values.
   */
  protected static function castGame(array $row): array {
    foreach (['id', 'tournament_id', 'round', 'position', 'number', 'winner', 'changed', 'court_tid'] as $k) {
      $row[$k] = (int) $row[$k];
    }
    foreach (['team1', 'team2', 'score1', 'score2'] as $k) {
      $row[$k] = $row[$k] === NULL || $row[$k] === '' ? NULL : (int) $row[$k];
    }
    foreach (['outcome', 'game_date', 'game_time'] as $k) {
      $row[$k] = (string) $row[$k];
    }
    return $row;
  }

  /**
   * Splits text into trimmed, non-empty lines.
   *
   * @return string[]
   *   Lines.
   */
  public static function splitLines(string $text): array {
    $lines = array_map('trim', preg_split('/\R/', $text) ?: []);
    return array_values(array_unique(array_filter($lines, 'strlen')));
  }

  /**
   * Whether any game has a played or forfeited result.
   */
  public function isLocked(int $id): bool {
    return (bool) $this->database->select(self::T_GAME, 'g')
      ->condition('tournament_id', $id)
      ->condition('outcome', self::RESULT_OUTCOMES, 'IN')
      ->countQuery()
      ->execute()
      ->fetchField();
  }

  /**
   * Creates or updates a tournament and its teams.
   *
   * @param array $values
   *   Keys: name, and term IDs sport_tid, age_group_tid, season_tid and
   *   facility_tid (0 for none).
   * @param string[] $teams
   *   Team names in seed order (index 0 is seed 1).
   * @param int|null $id
   *   Existing tournament ID, or NULL to create.
   *
   * @return int
   *   The tournament ID.
   */
  public function save(array $values, array $teams, ?int $id = NULL): int {
    $now = $this->time->getRequestTime();
    $teams = array_values(array_map(static fn($n) => trim((string) $n), $teams));
    $fields = [
      'name' => trim((string) ($values['name'] ?? '')),
      'sport_tid' => (int) ($values['sport_tid'] ?? 0),
      'age_group_tid' => (int) ($values['age_group_tid'] ?? 0),
      'season_tid' => (int) ($values['season_tid'] ?? 0),
      'facility_tid' => (int) ($values['facility_tid'] ?? 0),
      'changed' => $now,
    ];
    $tx = $this->database->startTransaction();
    if ($id === NULL) {
      $fields += [
        'created' => $now,
        'uid' => (int) $this->currentUser->id(),
        'status' => 'upcoming',
        'team_count' => count($teams),
      ];
      $id = (int) $this->database->insert(self::T_TOURNAMENT)->fields($fields)->execute();
      $this->replaceTeams($id, $teams, []);
      $this->log($id, NULL, 'setup', (string) $this->t('Created with @n teams. Seeds 1–@n set.', ['@n' => count($teams)]));
    }
    else {
      $old = $this->load($id, TRUE);
      $changes = [];
      if ($old['name'] !== $fields['name']) {
        $changes[] = ['label' => (string) $this->t('Name'), 'old' => $old['name'], 'new' => $fields['name']];
      }
      $labels = [
        'sport_tid' => $this->t('Sport'),
        'age_group_tid' => $this->t('Age group'),
        'season_tid' => $this->t('Season'),
        'facility_tid' => $this->t('Facility'),
      ];
      foreach ($labels as $key => $label) {
        if ((int) $old[$key] !== $fields[$key]) {
          // The log keeps names, so it still reads well if a term is renamed.
          $changes[] = [
            'label' => (string) $label,
            'old' => $this->lists->label((int) $old[$key]),
            'new' => $this->lists->label($fields[$key]),
          ];
        }
      }
      $this->database->update(self::T_TOURNAMENT)->fields($fields)->condition('id', $id)->execute();
      if ((int) $old['facility_tid'] !== $fields['facility_tid']) {
        // Courts belong to a facility: clear courts from the old one.
        $keepCourts = array_keys($this->lists->courts($fields['facility_tid']));
        $clear = $this->database->update(self::T_GAME)
          ->fields(['court_tid' => 0, 'changed' => $now])
          ->condition('tournament_id', $id)
          ->condition('court_tid', 0, '>');
        if ($keepCourts) {
          $clear->condition('court_tid', $keepCourts, 'NOT IN');
        }
        $cleared = $clear->execute();
        if ($cleared) {
          $changes[] = [
            'label' => (string) $this->t('Courts'),
            'old' => (string) $this->formatPlural($cleared, 'Set on 1 game', 'Set on @count games'),
            'new' => (string) $this->t('Cleared (new facility)'),
          ];
        }
      }
      if ($changes) {
        $this->log($id, NULL, 'setup', (string) $this->t('Tournament details changed.'), $changes);
      }
      $this->saveTeams($old, $teams);
    }
    unset($tx);
    $this->recomputeStatus($id);
    $this->invalidate($id);
    return $id;
  }

  /**
   * Re-seeds a tournament from league standings (admin-only hook point).
   *
   * There is no UI for this yet. A future league module calls it, for
   * example from its own "Seed tournament from standings" form:
   *
   * @code
   * \Drupal::service('tournament_bracket.storage')->seedFromStandings($id, [
   *   ['name' => 'Hashira', 'record' => '9-1'],
   *   ['name' => 'Greenlight', 'record' => '8-2'],
   * ], 'Fall 2026 Men\'s B league');
   * @endcode
   *
   * Rules:
   * - Only people with "administer tournaments" may call it.
   * - It is blocked once any game in the tournament has a score or forfeit.
   * - Dates, times and courts already set on games are kept.
   * - Modules can change the order with
   *   hook_tournament_bracket_seed_order_alter().
   * - The change is logged as "Seeded from standings", seed by seed.
   *
   * @param int $id
   *   Tournament ID.
   * @param array $standings
   *   Teams best first. Each item is a team name, or an array with 'name'
   *   and optional 'record' (plain text, for the log only).
   * @param string $source
   *   Plain-text name of the standings source, for the log.
   *
   * @throws \Drupal\tournament_bracket\SeedingException
   *   When access is denied, the tournament is missing or locked, or the
   *   standings are not 2 to 32 unique, non-empty names.
   */
  public function seedFromStandings(int $id, array $standings, string $source = ''): void {
    if (!$this->currentUser->hasPermission('administer tournaments')) {
      throw new SeedingException('Only tournament admins can seed from standings.', SeedingException::ACCESS);
    }
    $old = $this->load($id, TRUE);
    if (!$old) {
      throw new SeedingException('Tournament not found.', SeedingException::NOT_FOUND);
    }
    $rows = [];
    foreach (array_values($standings) as $item) {
      $rows[] = is_array($item)
        ? ['name' => trim((string) ($item['name'] ?? '')), 'record' => trim((string) ($item['record'] ?? ''))]
        : ['name' => trim((string) $item), 'record' => ''];
    }
    $context = ['tournament' => $old, 'source' => $source];
    $this->moduleHandler->alter('tournament_bracket_seed_order', $rows, $context);
    $rows = array_values($rows);
    $names = array_map(static fn($r) => (string) $r['name'], $rows);
    if (in_array('', $names, TRUE) || count(array_unique($names)) !== count($names)
      || count($names) < Bracket::MIN_TEAMS || count($names) > Bracket::MAX_TEAMS) {
      throw new SeedingException('Standings must list 2 to 32 unique, non-empty team names.', SeedingException::INVALID);
    }
    $tx = $this->database->startTransaction();
    // Checked inside the transaction so a score saved meanwhile still wins.
    if ($this->isLocked($id)) {
      $tx->rollBack();
      throw new SeedingException('Seeds are locked because a score has been entered.', SeedingException::LOCKED);
    }
    $schedule = [];
    foreach ($old['games'] as $g) {
      $schedule[$g['round']][$g['position']] = [
        'game_date' => $g['game_date'],
        'game_time' => $g['game_time'],
        'court_tid' => $g['court_tid'],
      ];
    }
    $oldNames = array_values(array_map(static fn($m) => $m['name'], $old['teams']));
    $this->replaceTeams($id, $names, $schedule);
    $this->database->update(self::T_TOURNAMENT)
      ->fields(['team_count' => count($names), 'changed' => $this->time->getRequestTime()])
      ->condition('id', $id)
      ->execute();
    $changes = [];
    foreach ($rows as $i => $r) {
      $changes[] = [
        'label' => (string) $this->t('Seed @s', ['@s' => $i + 1]),
        'old' => $oldNames[$i] ?? '',
        'new' => $r['record'] !== '' ? $r['name'] . ' (' . $r['record'] . ')' : $r['name'],
      ];
    }
    for ($i = count($rows); $i < count($oldNames); $i++) {
      $changes[] = ['label' => (string) $this->t('Seed @s', ['@s' => $i + 1]), 'old' => $oldNames[$i], 'new' => ''];
    }
    $summary = $source !== ''
      ? $this->t('Seeded @n teams from standings: @source. Bracket rebuilt.', [
        '@n' => count($names),
        '@source' => $source,
      ])
      : $this->t('Seeded @n teams from standings. Bracket rebuilt.', ['@n' => count($names)]);
    $this->log($id, NULL, 'seeding', (string) $summary, $changes);
    unset($tx);
    $this->recomputeStatus($id);
    $this->invalidate($id);
  }

  /**
   * Updates teams for an existing tournament.
   */
  protected function saveTeams(array $old, array $teams): void {
    $id = $old['id'];
    $oldNames = array_values(array_map(static fn($m) => $m['name'], $old['teams']));
    if ($oldNames === $teams) {
      return;
    }
    if ($this->isLocked($id)) {
      // Renames only: seeds and team count are locked once a score exists.
      $changes = [];
      foreach (array_values($old['teams']) as $i => $team) {
        if (isset($teams[$i]) && $teams[$i] !== $team['name'] && $teams[$i] !== '') {
          $this->database->update(self::T_TEAM)->fields(['name' => $teams[$i]])->condition('id', $team['id'])->execute();
          $changes[] = [
            'label' => (string) $this->t('Seed @s name', ['@s' => $team['seed']]),
            'old' => $team['name'],
            'new' => $teams[$i],
          ];
        }
      }
      if ($changes) {
        $this->log($id, NULL, 'teams', (string) $this->t('Team names changed.'), $changes);
      }
      return;
    }
    $schedule = [];
    foreach ($old['games'] as $g) {
      $schedule[$g['round']][$g['position']] = [
        'game_date' => $g['game_date'],
        'game_time' => $g['game_time'],
        'court_tid' => $g['court_tid'],
      ];
    }
    $this->replaceTeams($id, $teams, $schedule);
    $this->database->update(self::T_TOURNAMENT)->fields(['team_count' => count($teams)])->condition('id', $id)->execute();
    $changes = [];
    $max = max(count($oldNames), count($teams));
    for ($i = 0; $i < $max; $i++) {
      $o = $oldNames[$i] ?? '';
      $n = $teams[$i] ?? '';
      if ($o !== $n) {
        $changes[] = ['label' => (string) $this->t('Seed @s', ['@s' => $i + 1]), 'old' => $o, 'new' => $n];
      }
    }
    $this->log($id, NULL, 'teams', (string) $this->t('Teams and seeds changed (@n teams). Bracket rebuilt.', ['@n' => count($teams)]), $changes);
  }

  /**
   * Replaces all teams and rebuilds the games, keeping the schedule.
   *
   * @param int $id
   *   Tournament ID.
   * @param string[] $teams
   *   Names in seed order.
   * @param array $schedule
   *   Keyed [round][position] => game_date, game_time, court_tid.
   */
  protected function replaceTeams(int $id, array $teams, array $schedule): void {
    $this->database->delete(self::T_TEAM)->condition('tournament_id', $id)->execute();
    $this->database->delete(self::T_GAME)->condition('tournament_id', $id)->execute();
    $count = count($teams);
    if ($count < Bracket::MIN_TEAMS) {
      return;
    }
    $bySeed = [];
    foreach ($teams as $i => $name) {
      $bySeed[$i + 1] = (int) $this->database->insert(self::T_TEAM)
        ->fields(['tournament_id' => $id, 'seed' => $i + 1, 'name' => $name])
        ->execute();
    }
    $rounds = Bracket::rounds($count);
    $now = $this->time->getRequestTime();
    $number = 1;
    $advance = [];
    for ($r = 1; $r <= $rounds; $r++) {
      $games = Bracket::gamesInRound($r, $rounds);
      $pairs = $r === 1 ? Bracket::firstRoundPairs($count) : [];
      for ($p = 0; $p < $games; $p++) {
        $row = [
          'tournament_id' => $id,
          'round' => $r,
          'position' => $p,
          'number' => $number++,
          'team1' => NULL,
          'team2' => NULL,
          'winner' => 0,
          'outcome' => '',
          'changed' => $now,
        ] + ($schedule[$r][$p] ?? []);
        if ($r === 1) {
          [$a, $b] = $pairs[$p];
          $row['team1'] = $bySeed[$a];
          $row['team2'] = $b ? $bySeed[$b] : NULL;
          if ($b === NULL) {
            $row['outcome'] = 'bye';
            $row['winner'] = 1;
            $next = Bracket::next($r, $p, $rounds);
            if ($next) {
              $advance[$next[0]][$next[1]]['team' . $next[2]] = $bySeed[$a];
            }
          }
        }
        else {
          $row = array_merge($row, $advance[$r][$p] ?? []);
        }
        $this->database->insert(self::T_GAME)->fields($row)->execute();
      }
    }
  }

  /**
   * Works out what a result would change, without saving.
   *
   * @param array $t
   *   Loaded tournament.
   * @param int $gameId
   *   The game.
   * @param int $winner
   *   New winner slot (1, 2) or 0 for no result.
   *
   * @return array
   *   'games' (the changed copy of all games) and 'effects': a list of
   *   later games whose team changed, each with game, slot, old_team,
   *   new_team and 'cleared' (old result or NULL).
   */
  public function plan(array $t, int $gameId, int $winner): array {
    $games = $t['games'];
    $effects = [];
    $team = $winner ? $games[$gameId]['team' . $winner] : NULL;
    $this->propagate($t, $games, $gameId, $team, $effects);
    return ['games' => $games, 'effects' => $effects];
  }

  /**
   * Moves a winner (or nobody) forward, clearing results it invalidates.
   */
  protected function propagate(array $t, array &$games, int $gameId, ?int $team, array &$effects): void {
    $g = $games[$gameId];
    $next = Bracket::next($g['round'], $g['position'], $t['rounds']);
    if (!$next || !isset($t['index'][$next[0]][$next[1]])) {
      return;
    }
    $nid = $t['index'][$next[0]][$next[1]];
    $key = 'team' . $next[2];
    if ($games[$nid][$key] === $team) {
      return;
    }
    $effect = [
      'game' => $nid,
      'slot' => $next[2],
      'old_team' => $games[$nid][$key],
      'new_team' => $team,
      'cleared' => NULL,
    ];
    $games[$nid][$key] = $team;
    if (in_array($games[$nid]['outcome'], self::RESULT_OUTCOMES, TRUE)) {
      $effect['cleared'] = array_intersect_key($games[$nid], array_flip([
        'score1',
        'score2',
        'winner',
        'outcome',
        'team1',
        'team2',
      ]));
      $effect['cleared'][$key] = $effect['old_team'];
      $games[$nid]['score1'] = NULL;
      $games[$nid]['score2'] = NULL;
      $games[$nid]['winner'] = 0;
      $games[$nid]['outcome'] = '';
      $effects[] = $effect;
      $this->propagate($t, $games, $nid, NULL, $effects);
      return;
    }
    $effects[] = $effect;
  }

  /**
   * Saves a game result and/or schedule, advancing and logging.
   *
   * @param int $tournamentId
   *   Tournament ID.
   * @param int $gameId
   *   Game ID.
   * @param array|null $result
   *   NULL to leave the result alone; otherwise outcome ('score', 'forfeit'
   *   or '' to clear), score1, score2 and winner (1 or 2).
   * @param array|null $schedule
   *   NULL to leave alone; otherwise game_date, game_time and court_tid.
   *
   * @return array
   *   Report: result_changed, schedule_changed, winner_changed, type,
   *   effects, and the reloaded tournament as 't'.
   */
  public function saveGame(int $tournamentId, int $gameId, ?array $result, ?array $schedule): array {
    $tx = $this->database->startTransaction();
    $t = $this->load($tournamentId, TRUE);
    $g = $t['games'][$gameId];
    $now = $this->time->getRequestTime();
    $report = [
      'result_changed' => FALSE,
      'schedule_changed' => FALSE,
      'winner_changed' => FALSE,
      'type' => '',
      'effects' => [],
    ];

    if ($schedule !== NULL) {
      $changes = [];
      $labels = ['game_date' => $this->t('Date'), 'game_time' => $this->t('Time')];
      foreach ($labels as $k => $label) {
        $new = trim((string) ($schedule[$k] ?? ''));
        if ($new !== $g[$k]) {
          $changes[] = [
            'label' => (string) $label,
            'old' => $this->formatScheduleValue($k, $g[$k]),
            'new' => $this->formatScheduleValue($k, $new),
          ];
          $g[$k] = $new;
        }
      }
      $court = (int) ($schedule['court_tid'] ?? 0);
      if ($court !== $g['court_tid']) {
        $changes[] = [
          'label' => (string) $this->t('Court'),
          'old' => $this->formatScheduleValue('court', $g['court']),
          'new' => $this->formatScheduleValue('court', $this->lists->label($court)),
        ];
        $g['court_tid'] = $court;
        $g['court'] = $this->lists->label($court);
      }
      if ($changes) {
        $this->database->update(self::T_GAME)
          ->fields([
            'game_date' => $g['game_date'],
            'game_time' => $g['game_time'],
            'court_tid' => $g['court_tid'],
            'changed' => $now,
          ])
          ->condition('id', $gameId)
          ->execute();
        $this->log($tournamentId, $g, 'schedule', (string) $this->t('Date, time or court changed.'), $changes);
        $report['schedule_changed'] = TRUE;
      }
    }

    if ($result !== NULL && $g['outcome'] !== 'bye') {
      $outcome = (string) $result['outcome'];
      $new = [
        'outcome' => $outcome,
        'winner' => $outcome === '' ? 0 : (int) $result['winner'],
        'score1' => $outcome === 'score' ? (int) $result['score1'] : NULL,
        'score2' => $outcome === 'score' ? (int) $result['score2'] : NULL,
      ];
      $had = in_array($g['outcome'], self::RESULT_OUTCOMES, TRUE);
      $same = $new['outcome'] === $g['outcome'] && $new['winner'] === $g['winner'] && $new['score1'] === $g['score1'] && $new['score2'] === $g['score2'];
      if (!$same && !(!$had && $outcome === '')) {
        $before = $this->describeResult($t, $g);
        $oldWinner = $had ? $g['winner'] : 0;
        $g = array_merge($g, $new);
        $after = $this->describeResult($t, $g);
        $this->database->update(self::T_GAME)
          ->fields($new + ['changed' => $now])
          ->condition('id', $gameId)
          ->execute();
        $t['games'][$gameId] = $g;
        $report['result_changed'] = TRUE;
        $report['type'] = $outcome === '' ? 'cleared' : ($had ? 'correction' : 'score');
        $changes = [['label' => (string) $this->t('Result'), 'old' => $before, 'new' => $after]];
        $plan = $this->plan($t, $gameId, $new['winner']);
        $report['effects'] = $plan['effects'];
        $report['winner_changed'] = (bool) $plan['effects'] || $oldWinner !== $new['winner'];
        $summary = match ($report['type']) {
          'score' => $this->t('Result entered: @r', ['@r' => $after]),
          'cleared' => $this->t('Result cleared.'),
          default => $this->t('Result corrected: @r', ['@r' => $after]),
        };
        $this->log($tournamentId, $g, $report['type'], (string) $summary, $changes);
        foreach ($plan['effects'] as $effect) {
          $ng = $plan['games'][$effect['game']];
          $this->database->update(self::T_GAME)
            ->fields([
              'team1' => $ng['team1'],
              'team2' => $ng['team2'],
              'score1' => $ng['score1'],
              'score2' => $ng['score2'],
              'winner' => $ng['winner'],
              'outcome' => $ng['outcome'],
              'changed' => $now,
            ])
            ->condition('id', $effect['game'])
            ->execute();
          $c = [[
            'label' => (string) $this->t('Team'),
            'old' => $this->teamName($t, $effect['old_team'], $this->t('To be decided')),
            'new' => $this->teamName($t, $effect['new_team'], $this->t('To be decided')),
          ]];
          if ($effect['cleared']) {
            $old = array_merge($t['games'][$effect['game']], $effect['cleared']);
            $c[] = [
              'label' => (string) $this->t('Result'),
              'old' => $this->describeResult($t, $old),
              'new' => (string) $this->t('Cleared'),
            ];
          }
          $this->log($tournamentId, $ng, 'cascade', (string) ($effect['cleared']
            ? $this->t('Cleared because Game @n changed. Needs to be played or entered again.', ['@n' => $g['number']])
            : $this->t('Team updated because Game @n changed.', ['@n' => $g['number']])), $c);
        }
      }
    }

    if ($report['result_changed'] || $report['schedule_changed']) {
      $this->database->update(self::T_TOURNAMENT)->fields(['changed' => $now])->condition('id', $tournamentId)->execute();
      $this->recomputeStatus($tournamentId);
      $this->invalidate($tournamentId);
    }
    unset($tx);
    $report['t'] = $this->load($tournamentId, TRUE);
    return $report;
  }

  /**
   * Formats a schedule value for the log.
   */
  public function formatScheduleValue(string $key, string $value): string {
    if ($value === '') {
      return (string) $this->t('Not set');
    }
    if ($key === 'game_time') {
      return self::formatTime($value);
    }
    if ($key === 'game_date') {
      return ApDate::date($value, TRUE);
    }
    return $value;
  }

  /**
   * Formats H:i in AP Style, e.g. "9 a.m.".
   */
  public static function formatTime(string $value): string {
    // AP Style: "9 a.m.", "6:30 p.m.", "noon".
    return preg_match('/^(\d{1,2}):(\d{2})$/', $value, $m) && (int) $m[1] < 24 && (int) $m[2] < 60
      ? ApDate::minutes((int) $m[1] * 60 + (int) $m[2])
      : $value;
  }

  /**
   * Team name or a fallback.
   */
  public function teamName(array $t, ?int $team, $fallback = ''): string {
    return $team !== NULL && isset($t['teams'][$team]) ? $t['teams'][$team]['name'] : (string) $fallback;
  }

  /**
   * Describes a result in plain words.
   */
  public function describeResult(array $t, array $g): string {
    $a = $this->teamName($t, $g['team1'], $this->t('To be decided'));
    $b = $this->teamName($t, $g['team2'], $this->t('To be decided'));
    switch ($g['outcome']) {
      case 'score':
        return (string) $this->t('@a @sa, @b @sb (@w wins)', [
          '@a' => $a,
          '@sa' => $g['score1'],
          '@b' => $b,
          '@sb' => $g['score2'],
          '@w' => $g['winner'] === 1 ? $a : $b,
        ]);

      case 'forfeit':
        return (string) $this->t('Forfeit: @l forfeited, @w wins', [
          '@l' => $g['winner'] === 1 ? $b : $a,
          '@w' => $g['winner'] === 1 ? $a : $b,
        ]);

      case 'bye':
        return (string) $this->t('Bye: @w moves on', ['@w' => $a]);

      default:
        return (string) $this->t('No result');
    }
  }

  /**
   * Keeps the stored status (upcoming, in_progress, finished) current.
   */
  public function recomputeStatus(int $id): string {
    $t = $this->load($id, TRUE);
    $status = 'upcoming';
    if ($t && $t['rounds']) {
      $final = $t['games'][$t['index'][$t['rounds']][0]] ?? NULL;
      if ($final && $final['winner']) {
        $status = 'finished';
      }
      else {
        foreach ($t['games'] as $g) {
          if (in_array($g['outcome'], self::RESULT_OUTCOMES, TRUE)) {
            $status = 'in_progress';
            break;
          }
        }
      }
    }
    if ($t && $t['status'] !== $status) {
      $this->database->update(self::T_TOURNAMENT)->fields(['status' => $status])->condition('id', $id)->execute();
      $this->loaded[$id]['status'] = $status;
    }
    return $status;
  }

  /**
   * The next game to be played: both teams known, no result, earliest.
   */
  public function nextUp(array $t): ?array {
    $best = NULL;
    foreach ($t['games'] as $g) {
      if ($g['outcome'] !== '' || $g['team1'] === NULL || $g['team2'] === NULL) {
        continue;
      }
      $key = ($g['game_date'] ?: '9999-99-99') . ' ' . ($g['game_time'] ?: '99:99') . sprintf(' %05d', $g['number']);
      if ($best === NULL || $key < $best[0]) {
        $best = [$key, $g];
      }
    }
    return $best[1] ?? NULL;
  }

  /**
   * The game a game's winner moves into.
   */
  public function nextGame(array $t, array $g): ?array {
    $next = Bracket::next($g['round'], $g['position'], $t['rounds']);
    if (!$next || !isset($t['index'][$next[0]][$next[1]])) {
      return NULL;
    }
    return $t['games'][$t['index'][$next[0]][$next[1]]];
  }

  /**
   * The games that feed a game: [slot => game].
   *
   * @return array<int, array>
   *   Feeding games keyed by slot.
   */
  public function feeders(array $t, array $g): array {
    if ($g['round'] <= 1) {
      return [];
    }
    $out = [];
    foreach ([1, 2] as $slot) {
      $p = $g['position'] * 2 + $slot - 1;
      if (isset($t['index'][$g['round'] - 1][$p])) {
        $out[$slot] = $t['games'][$t['index'][$g['round'] - 1][$p]];
      }
    }
    return $out;
  }

  /**
   * Deletes a tournament and everything in it.
   */
  public function delete(int $id): void {
    $tx = $this->database->startTransaction();
    foreach ([self::T_GAME, self::T_TEAM, self::T_LOG] as $table) {
      $this->database->delete($table)->condition('tournament_id', $id)->execute();
    }
    $this->database->delete(self::T_TOURNAMENT)->condition('id', $id)->execute();
    unset($tx);
    unset($this->loaded[$id]);
    $this->invalidate($id);
  }

  /**
   * Writes a change log row.
   *
   * @param int $tournamentId
   *   Tournament ID.
   * @param array|null $game
   *   The game, or NULL for tournament-level changes.
   * @param string $type
   *   One of: setup, teams, seeding, score, correction, cleared, cascade or
   *   schedule.
   * @param string $summary
   *   Plain-text summary.
   * @param array $changes
   *   List of [label, old, new] (plain text).
   */
  public function log(int $tournamentId, ?array $game, string $type, string $summary, array $changes = []): void {
    $this->database->insert(self::T_LOG)->fields([
      'tournament_id' => $tournamentId,
      'game_id' => $game['id'] ?? NULL,
      'game_number' => $game['number'] ?? NULL,
      'uid' => (int) $this->currentUser->id(),
      'created' => $this->time->getCurrentTime(),
      'type' => $type,
      'summary' => $summary,
      'changes' => json_encode(array_values($changes), JSON_UNESCAPED_UNICODE),
    ])->execute();
  }

  /**
   * Change log rows, newest first.
   *
   * @return array[]
   *   Rows with decoded 'changes'.
   */
  public function logRows(int $tournamentId, array $filters = [], ?int $limit = NULL): array {
    $q = $this->database->select(self::T_LOG, 'l')
      ->fields('l')
      ->condition('tournament_id', $tournamentId)
      ->orderBy('created', 'DESC')
      ->orderBy('id', 'DESC');
    if (!empty($filters['game'])) {
      $q->condition('game_number', (int) $filters['game']);
    }
    if (!empty($filters['uid'])) {
      $q->condition('uid', (int) $filters['uid']);
    }
    if (!empty($filters['type'])) {
      $q->condition('type', (array) $filters['type'], 'IN');
    }
    if ($limit) {
      $q = $q->extend('Drupal\Core\Database\Query\PagerSelectExtender')->limit($limit);
    }
    $rows = [];
    foreach ($q->execute() as $row) {
      $row = (array) $row;
      $row['changes'] = json_decode((string) $row['changes'], TRUE) ?: [];
      $rows[] = $row;
    }
    return $rows;
  }

  /**
   * People who appear in a tournament's log.
   *
   * @return int[]
   *   User IDs.
   */
  public function logUsers(int $tournamentId): array {
    return array_map('intval', $this->database->select(self::T_LOG, 'l')
      ->fields('l', ['uid'])
      ->condition('tournament_id', $tournamentId)
      ->distinct()
      ->execute()
      ->fetchCol());
  }

  /**
   * Invalidates the caches for a tournament and for lists.
   */
  public function invalidate(int $id): void {
    unset($this->loaded[$id]);
    $this->cacheTagsInvalidator->invalidateTags(array_merge(self::cacheTags($id), ['tournament_bracket_list']));
  }

  /**
   * TRUE when the 1.1.0 league and archive columns exist.
   */
  public function hasArchive(): bool {
    return $this->database->schema()->fieldExists(self::T_TOURNAMENT, 'archived');
  }

  /**
   * Links a tournament to the league it was seeded from.
   */
  public function setLeague(int $id, int $leagueId): void {
    if (!$this->hasArchive()) {
      return;
    }
    $t = $this->load($id, TRUE);
    if (!$t || $t['league_id'] === $leagueId) {
      return;
    }
    $this->database->update(self::T_TOURNAMENT)->fields(['league_id' => $leagueId])->condition('id', $id)->execute();
    $this->invalidate($id);
  }

  /**
   * Archives a league's tournaments with it.
   *
   * @return int
   *   Number of tournaments archived.
   */
  public function archiveWithLeague(int $leagueId, string $leagueName = ''): int {
    if (!$this->hasArchive() || !$leagueId) {
      return 0;
    }
    $ids = $this->database->select(self::T_TOURNAMENT, 't')->fields('t', ['id'])
      ->condition('league_id', $leagueId)->condition('archived', 0)->execute()->fetchCol();
    $now = $this->time->getRequestTime();
    foreach ($ids as $id) {
      $this->database->update(self::T_TOURNAMENT)
        ->fields(['archived' => $now, 'archived_by' => (int) $this->currentUser->id(), 'archived_with_league' => 1])
        ->condition('id', $id)->execute();
      $this->log((int) $id, NULL, 'archive', (string) $this->t('Archived with its league@name. Hidden from the public.', ['@name' => $leagueName !== '' ? ': ' . $leagueName : '']));
      $this->invalidate((int) $id);
    }
    return count($ids);
  }

  /**
   * Restores the tournaments that were archived with a league.
   *
   * Their status (upcoming, in progress, finished) was never changed, so they
   * come back exactly as they were.
   *
   * @return int
   *   Number of tournaments restored.
   */
  public function restoreWithLeague(int $leagueId, string $leagueName = ''): int {
    if (!$this->hasArchive() || !$leagueId) {
      return 0;
    }
    $ids = $this->database->select(self::T_TOURNAMENT, 't')->fields('t', ['id'])
      ->condition('league_id', $leagueId)->condition('archived_with_league', 1)->execute()->fetchCol();
    foreach ($ids as $id) {
      $this->database->update(self::T_TOURNAMENT)
        ->fields(['archived' => 0, 'archived_by' => 0, 'archived_with_league' => 0])
        ->condition('id', $id)->execute();
      $this->log((int) $id, NULL, 'archive', (string) $this->t('Restored with its league@name. Public again.', ['@name' => $leagueName !== '' ? ': ' . $leagueName : '']));
      $this->invalidate((int) $id);
    }
    return count($ids);
  }

  /**
   * Archives a stand-alone tournament. League tournaments archive with their
   * league only.
   */
  public function archive(int $id): bool {
    $t = $this->load($id, TRUE);
    if (!$t || !$this->hasArchive() || $t['league_id'] || $t['archived']) {
      return FALSE;
    }
    $this->database->update(self::T_TOURNAMENT)
      ->fields(['archived' => $this->time->getRequestTime(), 'archived_by' => (int) $this->currentUser->id(), 'archived_with_league' => 0])
      ->condition('id', $id)->execute();
    $this->log($id, NULL, 'archive', (string) $this->t('Archived. Hidden from the public.'));
    $this->invalidate($id);
    return TRUE;
  }

  /**
   * Restores a stand-alone tournament.
   */
  public function restore(int $id): bool {
    $t = $this->load($id, TRUE);
    if (!$t || !$t['archived'] || $t['archived_with_league']) {
      return FALSE;
    }
    $this->database->update(self::T_TOURNAMENT)
      ->fields(['archived' => 0, 'archived_by' => 0])
      ->condition('id', $id)->execute();
    $this->log($id, NULL, 'archive', (string) $this->t('Restored. Public again.'));
    $this->invalidate($id);
    return TRUE;
  }

}
