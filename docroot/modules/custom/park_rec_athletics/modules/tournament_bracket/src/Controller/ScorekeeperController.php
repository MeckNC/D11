<?php

declare(strict_types=1);

namespace Drupal\tournament_bracket\Controller;

use Drupal\Component\Utility\Html;
use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Drupal\Core\Database\Query\PagerSelectExtender;
use Drupal\Core\DependencyInjection\ClassResolverInterface;
use Drupal\Core\Url;
use Drupal\tournament_bracket\BracketRenderer;
use Drupal\tournament_bracket\Icons;
use Drupal\tournament_bracket\TournamentAccess;
use Drupal\tournament_bracket\TournamentStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Scorekeeper pages: My tournaments and Today's games.
 */
class ScorekeeperController extends ControllerBase {

  public function __construct(
    protected TournamentStorage $storage,
    protected TournamentAccess $access,
    protected BracketRenderer $renderer,
    protected Connection $database,
    protected TimeInterface $time,
    protected ClassResolverInterface $classResolver,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('tournament_bracket.storage'),
      $container->get('tournament_bracket.access'),
      $container->get('tournament_bracket.renderer'),
      $container->get('database'),
      $container->get('datetime.time'),
      $container->get('class_resolver'),
    );
  }

  /**
   * The admin list builder, reused for game cards.
   */
  protected function cards(): TournamentAdminController {
    return $this->classResolver->getInstanceFromDefinition(TournamentAdminController::class);
  }

  /**
   * The "You can keep score for" line.
   */
  protected function scope(): array {
    $account = $this->currentUser();
    if ($this->access->isAdmin($account)) {
      $text = $this->t('You can keep score for <strong>all tournaments</strong> (tournament admin).');
    }
    else {
      $l = $this->access->limits((int) $account->id());
      if ($l['all']) {
        $text = $this->t('You can keep score for <strong>all tournaments</strong>.');
      }
      elseif (!$l['sports'] || !$l['age_groups']) {
        $text = $this->t('You cannot keep score for any tournament yet. Ask a tournament admin to set your sports and age groups.');
      }
      else {
        $text = $this->t('You can keep score for: <strong>@sports</strong> in <strong>@ages</strong>. Ask a tournament admin if you need more.', [
          '@sports' => $this->access->names($l['sports']),
          '@ages' => $this->access->names($l['age_groups']),
        ]);
      }
    }
    return [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#attributes' => ['class' => ['tb-scope']],
      '#value' => $text,
    ];
  }

  /**
   * Today's date (site time zone) as Y-m-d.
   */
  protected function todayDate(): string {
    $tz = new \DateTimeZone(date_default_timezone_get());
    return (new \DateTimeImmutable('@' . $this->time->getRequestTime()))->setTimezone($tz)->format('Y-m-d');
  }

  /**
   * Games on one day in tournaments the person may score.
   */
  protected function dayGames(string $date, string $back): array {
    $query = $this->database->select(TournamentStorage::T_GAME, 'g');
    $query->join(TournamentStorage::T_TOURNAMENT, 't', 't.id = g.tournament_id');
    $query->fields('g', ['id', 'tournament_id'])
      ->condition('g.game_date', $date)
      ->condition('g.outcome', 'bye', '<>')
      ->condition('t.archived', 0)
      ->orderBy('g.game_time')
      ->orderBy('t.name')
      ->orderBy('g.number')
      ->range(0, 200);
    $this->access->filterQuery($query, $this->currentUser());
    $items = [];
    foreach ($query->execute() as $row) {
      $t = $this->storage->load((int) $row->tournament_id);
      if (!$t || !$this->access->canScore($this->currentUser(), $t)) {
        continue;
      }
      $items[] = $this->cards()->gameCard($t, $t['games'][(int) $row->id], $this->storage->nextUp($t), TRUE, TRUE, $back);
    }
    return $items;
  }

  /**
   * My tournaments: today's games plus the tournaments the person can score.
   */
  public function mine(Request $request): array {
    $today = $this->todayDate();
    $build = [
      '#attached' => ['library' => array_merge(['tournament_bracket/admin'], Icons::libraries())],
      '#cache' => ['max-age' => 0],
      'scope' => $this->scope(),
    ];
    $games = $this->dayGames($today, 'mine');
    $build['today'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['tb-section'], 'aria-labelledby' => 'tb-today-h'],
      'h' => [
        '#type' => 'html_tag',
        '#tag' => 'h2',
        '#attributes' => ['id' => 'tb-today-h'],
        '#value' => $this->t('Today’s games <span class="tb-sub tb-sub--inline">@date</span>', ['@date' => BracketRenderer::formatDate($today)]),
      ],
      'list' => $games ? [
        '#theme' => 'item_list',
        '#list_type' => 'ol',
        '#items' => $games,
        '#attributes' => ['class' => ['tb-gcards']],
      ] : ['#markup' => '<p>' . $this->t('No games today in your tournaments.') . '</p>'],
    ];

    $query = $this->database->select(TournamentStorage::T_TOURNAMENT, 't')
      ->extend(PagerSelectExtender::class);
    $query->fields('t', ['id']);
    $q = trim((string) $request->query->get('q', ''));
    if ($q !== '') {
      $query->condition('t.name', '%' . $this->database->escapeLike($q) . '%', 'LIKE');
    }
    $this->access->filterQuery($query, $this->currentUser());
    // Archived tournaments are not scored here (restore them first).
    $query->condition('t.archived', 0);
    $query->orderBy('t.status', 'DESC')->orderBy('t.changed', 'DESC')->limit(25);
    $ids = $query->execute()->fetchCol();
    $cards = [];
    foreach ($ids as $id) {
      $t = $this->storage->load((int) $id);
      $next = $this->storage->nextUp($t);
      $nextText = $next
        ? $this->t('Next: @when · Game @n', [
          '@when' => $this->renderer->whenText(['court' => ''] + $next) ?: $this->t('time to be announced'),
          '@n' => $next['number'],
        ])
        : ($t['status'] === 'finished' ? $this->t('Finished') : $this->t('No game ready'));
      $cards[] = [
        '#wrapper_attributes' => ['class' => ['tb-tcard']],
        'h' => [
          '#type' => 'html_tag',
          '#tag' => 'h3',
          'link' => [
            '#type' => 'link',
            '#title' => $t['name'],
            '#url' => Url::fromRoute('tournament_bracket.games', ['tournament' => $t['id']]),
          ],
        ],
        'meta' => [
          '#type' => 'html_tag',
          '#tag' => 'p',
          '#value' => Html::escape(implode(' · ', array_filter([$t['sport'], $t['age_group'], $t['season']]))),
        ],
        'state' => [
          '#type' => 'html_tag',
          '#tag' => 'p',
          'tag' => TournamentAdminController::statusTag($t['status']),
          'text' => ['#plain_text' => ' ' . $nextText],
        ],
        'links' => [
          '#type' => 'html_tag',
          '#tag' => 'p',
          'games' => [
            '#type' => 'link',
            '#title' => $this->t('Games and scores<span class="visually-hidden">: @name</span>', ['@name' => $t['name']]),
            '#url' => Url::fromRoute('tournament_bracket.games', ['tournament' => $t['id']]),
          ],
          'sep' => ['#markup' => ' · '],
          'log' => [
            '#type' => 'link',
            '#title' => $this->t('Change log<span class="visually-hidden">: @name</span>', ['@name' => $t['name']]),
            '#url' => Url::fromRoute('tournament_bracket.log', ['tournament' => $t['id']]),
            '#access' => $this->access->canViewLog($this->currentUser(), $t),
          ],
        ],
      ];
    }
    $build['mine'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['tb-section']],
      'h' => [
        '#type' => 'html_tag',
        '#tag' => 'h2',
        '#value' => $this->t('My tournaments'),
      ],
      'list' => $cards ? [
        '#theme' => 'item_list',
        '#items' => $cards,
        '#attributes' => ['class' => ['tb-tlist']],
      ] : ['#markup' => '<p>' . $this->t('No tournaments to show.') . '</p>'],
      'pager' => ['#type' => 'pager'],
    ];
    return $build;
  }

  /**
   * Old "Today's games" page: now Athletics > Schedules & results.
   */
  public function todayRedirect(Request $request): \Drupal\Core\Routing\TrustedRedirectResponse {
    $date = (string) $request->query->get('date', '');
    $query = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? ['date' => $date] : [];
    return new \Drupal\Core\Routing\TrustedRedirectResponse(Url::fromRoute('park_rec_athletics.schedules_results', [], ['query' => $query])->setAbsolute()->toString(), 301);
  }

  /**
   * Today's games (or another day with ?date=YYYY-MM-DD).
   */
  public function today(Request $request): array {
    $date = (string) $request->query->get('date', '');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !\DateTime::createFromFormat('!Y-m-d', $date)) {
      $date = $this->todayDate();
    }
    $games = $this->dayGames($date, 'today');
    $d = new \DateTimeImmutable($date);
    return [
      '#attached' => ['library' => array_merge(['tournament_bracket/admin'], Icons::libraries())],
      '#cache' => ['max-age' => 0],
      'scope' => $this->scope(),
      'day' => [
        '#type' => 'html_tag',
        '#tag' => 'form',
        '#attributes' => ['method' => 'get', 'class' => ['tb-day'], 'aria-label' => $this->t('Choose a day')],
        'date' => [
          '#type' => 'date',
          '#title' => $this->t('Day'),
          '#value' => $date,
          '#name' => 'date',
          '#id' => 'tb-day',
        ],
        'go' => [
          '#type' => 'html_tag',
          '#tag' => 'button',
          '#attributes' => ['type' => 'submit', 'class' => ['button']],
          '#value' => $this->t('Show games'),
        ],
        'nav' => [
          '#type' => 'html_tag',
          '#tag' => 'span',
          '#attributes' => ['class' => ['tb-day__nav']],
          'prev' => [
            '#type' => 'link',
            '#title' => $this->t('Previous day'),
            '#url' => Url::fromRoute('tournament_bracket.today', [], ['query' => ['date' => $d->modify('-1 day')->format('Y-m-d')]]),
          ],
          'sep' => ['#markup' => ' · '],
          'next' => [
            '#type' => 'link',
            '#title' => $this->t('Next day'),
            '#url' => Url::fromRoute('tournament_bracket.today', [], ['query' => ['date' => $d->modify('+1 day')->format('Y-m-d')]]),
          ],
        ],
      ],
      'h' => [
        '#type' => 'html_tag',
        '#tag' => 'h2',
        '#value' => Html::escape(BracketRenderer::formatDate($date, 'l, M j, Y')),
      ],
      'list' => $games ? [
        '#theme' => 'item_list',
        '#list_type' => 'ol',
        '#items' => $games,
        '#attributes' => ['class' => ['tb-gcards']],
      ] : ['#markup' => '<p>' . $this->t('No games on this day in your tournaments.') . '</p>'],
    ];
  }

}
