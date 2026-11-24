<?php

declare(strict_types=1);

namespace Drupal\tournament_bracket;

use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\meck_component_base\ComponentColors;

/**
 * Builds the public bracket render array.
 *
 * Everything user-entered (names, courts, facility) is passed to Twig as
 * plain strings and printed with autoescape. Only the fixed icon strings
 * from Icons are markup.
 */
class BracketRenderer {

  use StringTranslationTrait;

  /**
   * Accent colors (bars, outlines and icons only, never behind text).
   */
  public const ACCENTS = [
    'poppy' => 'Poppy red',
    'teal' => 'Teal',
    'gold' => 'Gold',
    'purple' => 'Purple',
    'logo-blue' => 'Logo blue',
  ];

  /**
   * Accent theme names offered (MeckNC Colors palette, 1.2.3), in order.
   */
  public const ACCENT_NAMES = [
    'primary-color-poppy-red',
    'primary-color-teal',
    'secondary-color-gold',
    'primary-color-purple',
    'secondary-color-logo-blue',
  ];

  /**
   * Theme name => the ACCENTS key and tb--accent-* modifier (unchanged).
   */
  public const ACCENT_KEYS = [
    'primary-color-poppy-red' => 'poppy',
    'primary-color-teal' => 'teal',
    'secondary-color-gold' => 'gold',
    'primary-color-purple' => 'purple',
    'secondary-color-logo-blue' => 'logo-blue',
  ];

  /**
   * The ACCENTS key for a saved accent (theme name, ref or 1.2.2 name).
   */
  public static function accentKey(mixed $value): string {
    if (is_string($value) && isset(self::ACCENTS[$value])) {
      return $value;
    }
    // Closed (meck_component_base 1.5.0 opens accents to every palette
    // group): brackets keep their own accents, Poppy #EF3E3D by default.
    $name = ComponentColors::key($value, 'accent', TRUE, self::ACCENT_NAMES, FALSE);
    return self::ACCENT_KEYS[$name] ?? 'poppy';
  }

  /**
   * Default "what to show" switches.
   */
  public const SHOW_DEFAULTS = [
    'next_up' => TRUE,
    'champion' => TRUE,
    'scores' => TRUE,
    'seeds' => TRUE,
    'schedule' => TRUE,
    'maps' => TRUE,
    'updated' => TRUE,
    'legend' => TRUE,
  ];

  public function __construct(
    protected DateFormatterInterface $dateFormatter,
    protected TournamentStorage $storage,
  ) {}

  /**
   * Formats Y-m-d in AP Style as "Saturday, Nov. 7, 2026".
   */
  public static function formatDate(string $date, string $format = 'D, M j'): string {
    // AP Style. $format only says whether to show the weekday (D/l) and year
    // (Y); the county always shows the year on public pages.
    return $date !== '' && ApDate::toDate($date) ? ApDate::date($date, (bool) preg_match('/[Dl]/', $format), TRUE) : '';
  }

  /**
   * Google Maps search link for a tournament, or NULL.
   */
  public static function mapsUrl(array $t): ?string {
    $query = trim($t['address'] !== '' ? $t['facility'] . ', ' . $t['address'] : $t['facility'], ', ');
    if ($query === '') {
      return NULL;
    }
    return Url::fromUri('https://www.google.com/maps/search/', ['query' => ['api' => 1, 'query' => $query]])->toString();
  }

  /**
   * Status of a game: key and label.
   *
   * @return array{0: string, 1: string}
   *   Key (final, ff, bye, nextup, sched, tbd) and label.
   */
  public function gameStatus(array $g, ?array $nextUp): array {
    return match (TRUE) {
      $g['outcome'] === 'score' => ['final', (string) $this->t('Final')],
      $g['outcome'] === 'forfeit' => ['ff', (string) $this->t('Final – forfeit')],
      $g['outcome'] === 'bye' => ['bye', (string) $this->t('Bye')],
      $nextUp && $nextUp['id'] === $g['id'] => ['nextup', (string) $this->t('Next up')],
      $g['game_date'] !== '' => ['sched', (string) $this->t('Scheduled')],
      default => ['tbd', (string) $this->t('Not scheduled')],
    };
  }

  /**
   * Label for a game, e.g. "Game 5 · Semifinal 1".
   */
  public function gameLabel(array $t, array $g, bool $withStage = TRUE): string {
    $label = (string) $this->t('Game @n', ['@n' => $g['number']]);
    if ($withStage) {
      $label .= ' · ' . Bracket::stageName($g['round'], $g['position'], $t['rounds']);
    }
    return $label;
  }

  /**
   * Placeholder for an empty slot, like "Winner of Game 5".
   */
  public function slotPlaceholder(array $t, array $g, int $slot): string {
    $feeders = $this->storage->feeders($t, $g);
    if (isset($feeders[$slot])) {
      return (string) $this->t('Winner of Game @n', ['@n' => $feeders[$slot]['number']]);
    }
    return (string) $this->t('To be decided');
  }

  /**
   * Date, time and court text, like "Saturday, Nov. 7, 2026 · 10 a.m. · Court A".
   */
  public function whenText(array $g, bool $year = FALSE): string {
    $parts = array_filter([
      self::formatDate($g['game_date'], $year ? 'D, M j, Y' : 'D, M j'),
      $g['game_time'] !== '' ? TournamentStorage::formatTime($g['game_time']) : '',
      $g['court'],
    ], 'strlen');
    return implode(' · ', $parts);
  }

  /**
   * Builds the bracket.
   *
   * @param array $t
   *   Loaded tournament.
   * @param array $options
   *   heading (render array or NULL), show (switches), accent, mobile
   *   (tabs|list), id (HTML id prefix), title_id, level (inner heading
   *   level, 2-6).
   */
  public function build(array $t, array $options = []): array {
    $show = ($options['show'] ?? []) + self::SHOW_DEFAULTS;
    $accent = self::accentKey($options['accent'] ?? '');
    $prefix = preg_replace('/[^a-z0-9-]/', '', (string) ($options['id'] ?? 'tb-' . $t['id']));
    $nextUp = $this->storage->nextUp($t);
    $maps = $show['maps'] ? self::mapsUrl($t) : NULL;

    // Current round: the round of the next game, else the last played.
    $current = $nextUp['round'] ?? 0;
    if (!$current) {
      foreach ($t['games'] as $g) {
        if (in_array($g['outcome'], TournamentStorage::RESULT_OUTCOMES, TRUE)) {
          $current = max($current, $g['round']);
        }
      }
      $current = $current ?: 1;
    }

    $rounds = [];
    for ($r = 1; $r <= $t['rounds']; $r++) {
      $games = [];
      $done = TRUE;
      foreach ($t['index'][$r] ?? [] as $gid) {
        $g = $t['games'][$gid];
        $done = $done && $g['outcome'] !== '';
        $games[] = $this->buildGame($t, $g, $nextUp, $show, $maps, $prefix);
      }
      $state = $done ? (string) $this->t('complete') : ($r === $current ? (string) $this->t('current round') : '');
      $rounds[] = [
        'id' => $prefix . '-r' . $r,
        'name' => (string) Bracket::roundName($r, $t['rounds']),
        'sr' => $state !== ''
          ? (string) $this->t('(round @r of @n, @state)', ['@r' => $r, '@n' => $t['rounds'], '@state' => $state])
          : (string) $this->t('(round @r of @n)', ['@r' => $r, '@n' => $t['rounds']]),
        'current' => $r === $current,
        'pairs' => count($games) > 1 ? array_chunk($games, 2) : [$games],
        'paired' => count($games) > 1,
      ];
    }

    $final = $t['rounds'] ? $t['games'][$t['index'][$t['rounds']][0]] : NULL;
    $champion = NULL;
    if ($show['champion'] && $final) {
      $team = $final['winner'] ? $t['teams'][$final['team' . $final['winner']]] ?? NULL : NULL;
      $champion = [
        'name' => $team['name'] ?? '',
        'seed' => $team['seed'] ?? NULL,
        'note' => $team ? '' : trim((string) $this->t('Final:') . ' ' . $this->whenText($final)),
      ];
      if (!$team && $this->whenText($final) === '') {
        $champion['note'] = '';
      }
    }

    $next = NULL;
    if ($show['next_up'] && $nextUp) {
      $next = $this->buildNextUp($t, $nextUp, $maps);
    }

    $build = [
      '#theme' => 'tournament_bracket',
      '#heading' => $options['heading'] ?? NULL,
      '#title_id' => $options['title_id'] ?? '',
      '#level' => max(2, min(6, (int) ($options['level'] ?? 3))),
      '#tournament' => [
        'id' => $t['id'],
        'name' => $t['name'],
        'sport' => $t['sport'],
        'age_group' => $t['age_group'],
        'season' => $t['season'],
        'team_count' => $t['team_count'],
        'facility' => $t['facility'],
        'status' => $t['status'],
      ],
      '#prefix_id' => $prefix,
      '#updated' => $show['updated'] && $t['changed'] ? ApDate::dateTime($t['changed'], TRUE, date_default_timezone_get()) : '',
      '#updated_iso' => $t['changed'] ? $this->dateFormatter->format($t['changed'], 'custom', 'c') : '',
      '#next_up' => $next,
      '#rounds' => $rounds,
      '#champion' => $champion,
      '#show' => $show,
      '#accent' => $accent,
      '#mobile' => ($options['mobile'] ?? 'tabs') === 'list' ? 'list' : 'tabs',
      '#icons' => Icons::all(),
      '#attached' => ['library' => array_merge(['tournament_bracket/bracket'], Icons::libraries())],
      '#cache' => [
        'tags' => array_merge(TournamentStorage::cacheTags($t['id']), $t['term_tags'] ?? []),
      ],
    ];
    return $build;
  }

  /**
   * Builds one game for the template.
   */
  protected function buildGame(array $t, array $g, ?array $nextUp, array $show, ?string $maps, string $prefix): array {
    [$statusKey, $statusLabel] = $this->gameStatus($g, $nextUp);
    $teams = [];
    foreach ([1, 2] as $slot) {
      $tid = $g['team' . $slot];
      $team = $tid !== NULL ? ($t['teams'][$tid] ?? NULL) : NULL;
      $state = '';
      if ($g['winner']) {
        $state = $g['winner'] === $slot ? 'win' : 'lose';
      }
      if (!$team) {
        $state = $g['outcome'] === 'bye' ? 'bye' : 'tbd';
      }
      $score = '';
      $scoreSr = '';
      if ($team && $show['scores']) {
        if ($g['outcome'] === 'score') {
          $score = (string) $g['score' . $slot];
          $scoreSr = (string) $this->t('score');
        }
        elseif ($g['outcome'] === 'forfeit') {
          $score = $g['winner'] === $slot ? 'W' : 'F';
          $scoreSr = $g['winner'] === $slot ? (string) $this->t('won by forfeit,') : (string) $this->t('forfeited,');
        }
      }
      $teams[] = [
        'name' => $team['name'] ?? ($g['outcome'] === 'bye' ? (string) $this->t('Bye') : $this->slotPlaceholder($t, $g, $slot)),
        'seed' => $team['seed'] ?? NULL,
        'state' => $state,
        'score' => $score,
        'score_sr' => $scoreSr,
        'no_score' => $team && $g['outcome'] === '',
      ];
    }
    $foot = '';
    if ($g['outcome'] === 'forfeit') {
      $loser = $t['teams'][$g['team' . ($g['winner'] === 1 ? 2 : 1)]]['name'] ?? '';
      $foot = (string) $this->t('@team forfeited', ['@team' => $loser]);
    }
    elseif ($g['outcome'] === 'bye') {
      $foot = (string) $this->t('Moves on with a bye');
    }
    return [
      'id' => $prefix . '-g' . $g['id'],
      'number' => $g['number'],
      'label' => $this->gameLabel($t, $g, $t['rounds'] - $g['round'] < 2),
      'stage_hidden' => $t['rounds'] - $g['round'] >= 2,
      'stage' => (string) Bracket::stageName($g['round'], $g['position'], $t['rounds']),
      'status' => $statusKey,
      'status_label' => $statusLabel,
      'next' => $statusKey === 'nextup',
      'teams' => $teams,
      'note' => $foot,
      'when' => $show['schedule'] && $g['outcome'] !== 'bye' ? $this->whenText($g) : '',
      'maps' => $show['schedule'] && $g['outcome'] !== 'bye' ? $maps : NULL,
      'facility' => $t['facility'],
    ];
  }

  /**
   * Builds the Next up card.
   */
  protected function buildNextUp(array $t, array $g, ?string $maps): array {
    $a = $t['teams'][$g['team1']];
    $b = $t['teams'][$g['team2']];
    $note = '';
    $next = $this->storage->nextGame($t, $g);
    if ($next) {
      $slot = $g['position'] % 2 === 0 ? 2 : 1;
      $other = $next['team' . $slot] !== NULL
        ? $this->storage->teamName($t, $next['team' . $slot])
        : $this->slotPlaceholder($t, $next, $slot);
      $other = $next['team' . $slot] !== NULL ? $other : lcfirst($other);
      $stage = (string) Bracket::stageName($next['round'], $next['position'], $t['rounds']);
      $when = $this->whenText(['court' => ''] + $next);
      $note = $when !== ''
        ? (string) $this->t('Winner plays @other in the @stage, @when.', [
          '@other' => $other,
          '@stage' => $stage,
          '@when' => $when,
        ])
        : (string) $this->t('Winner plays @other in the @stage.', ['@other' => $other, '@stage' => $stage]);
    }
    else {
      $note = (string) $this->t('Winner is the champion.');
    }
    return [
      'kicker' => (string) $this->t('Next up · @stage · Game @n', [
        '@stage' => Bracket::stageName($g['round'], $g['position'], $t['rounds']),
        '@n' => $g['number'],
      ]),
      'team1' => ['name' => $a['name'], 'seed' => $a['seed']],
      'team2' => ['name' => $b['name'], 'seed' => $b['seed']],
      'date' => self::formatDate($g['game_date'], 'l, M j, Y'),
      'time' => $g['game_time'] !== '' ? TournamentStorage::formatTime($g['game_time']) : '',
      'court' => $g['court'],
      'facility' => $t['facility'],
      'maps' => $maps,
      'note' => $note,
      'game_id' => 'g' . $g['id'],
    ];
  }

}
