<?php

declare(strict_types=1);

namespace Drupal\tournament_bracket\Controller;

use Drupal\Component\Utility\Html;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Url;
use Drupal\tournament_bracket\TournamentStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Drupal\tournament_bracket\ApDate;

/**
 * The per-tournament change log and its CSV export.
 */
class ChangeLogController extends ControllerBase {

  /**
   * Log rows per page.
   */
  public const PER_PAGE = 50;

  public function __construct(
    protected TournamentStorage $storage,
    protected DateFormatterInterface $dateFormatter,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('tournament_bracket.storage'),
      $container->get('date.formatter'),
    );
  }

  /**
   * Log entry types and their labels.
   *
   * @return array<string, string>
   *   Type => label.
   */
  public static function types(): array {
    return [
      'score' => (string) t('Score entered'),
      'correction' => (string) t('Correction'),
      'cleared' => (string) t('Result cleared'),
      'cascade' => (string) t('Later game updated'),
      'schedule' => (string) t('Date, time or court'),
      'setup' => (string) t('Tournament setup'),
      'teams' => (string) t('Teams and seeds'),
      'seeding' => (string) t('Seeded from standings'),
      'archive' => (string) t('Archive and restore'),
    ];
  }

  /**
   * Title callback.
   */
  public function title($tournament): string {
    $t = $this->storage->load((int) $tournament);
    return $t ? (string) $this->t('Change log: @name', ['@name' => $t['name']]) : '';
  }

  /**
   * Loads or 404s.
   */
  protected function tournament($id): array {
    $t = $this->storage->load((int) $id);
    if (!$t) {
      throw new NotFoundHttpException();
    }
    return $t;
  }

  /**
   * Reads filters from the query string.
   */
  protected function filters(Request $request): array {
    $type = (string) $request->query->get('type', '');
    return [
      'game' => (int) $request->query->get('game', 0),
      'uid' => (int) $request->query->get('uid', 0),
      'type' => isset(self::types()[$type]) ? $type : '',
    ];
  }

  /**
   * User display names.
   */
  protected function names(array $uids): array {
    $names = [];
    foreach ($this->entityTypeManager()->getStorage('user')->loadMultiple($uids) as $uid => $user) {
      $names[(int) $uid] = $user->getDisplayName();
    }
    return $names;
  }

  /**
   * The log page.
   */
  public function view(Request $request, $tournament): array {
    $t = $this->tournament($tournament);
    $filters = $this->filters($request);
    $rows = $this->storage->logRows($t['id'], $filters, self::PER_PAGE);
    $names = $this->names(array_unique(array_merge(array_column($rows, 'uid'), $this->storage->logUsers($t['id']))));
    $types = self::types();
    $tableRows = [];
    foreach ($rows as $row) {
      $changes = [];
      foreach ($row['changes'] as $c) {
        $changes[] = [
          '#type' => 'html_tag',
          '#tag' => 'li',
          'label' => ['#markup' => Html::escape((string) ($c['label'] ?? '')) . ': '],
          'old' => [
            '#type' => 'html_tag',
            '#tag' => 'del',
            '#value' => '<span class="visually-hidden">' . $this->t('was') . ' </span>' . Html::escape((string) ($c['old'] ?? '')),
          ],
          'arrow' => ['#markup' => ' <span aria-hidden="true">→</span> '],
          'new' => [
            '#type' => 'html_tag',
            '#tag' => 'ins',
            '#value' => '<span class="visually-hidden">' . $this->t('now') . ' </span>' . Html::escape((string) ($c['new'] ?? '')),
          ],
        ];
      }
      $tableRows[] = [
        'data' => [
          ApDate::dateTime((int) $row['created'], TRUE, date_default_timezone_get()),
          $row['uid'] ? ($names[(int) $row['uid']] ?? $this->t('Deleted user')) : $this->t('System'),
          $row['game_number'] ? $this->t('Game @n', ['@n' => $row['game_number']]) : $this->t('Tournament'),
          [
            'data' => [
              'type' => [
                '#type' => 'html_tag',
                '#tag' => 'span',
                '#attributes' => ['class' => ['tb-logtype', 'tb-logtype--' . Html::getClass($row['type'])]],
                '#value' => Html::escape($types[$row['type']] ?? $row['type']),
              ],
              'summary' => [
                '#type' => 'html_tag',
                '#tag' => 'p',
                '#value' => Html::escape((string) $row['summary']),
              ],
              'changes' => $changes ? [
                '#type' => 'html_tag',
                '#tag' => 'ul',
                '#attributes' => ['class' => ['tb-changes']],
              ] + $changes : [],
            ],
          ],
        ],
        'class' => ['tb-log--' . Html::getClass($row['type'])],
      ];
    }

    $games = [];
    foreach ($t['games'] as $g) {
      $games[$g['number']] = (string) $this->t('Game @n', ['@n' => $g['number']]);
    }
    ksort($games);
    $build = [
      '#attached' => ['library' => ['tournament_bracket/admin']],
      '#cache' => [
        'tags' => TournamentStorage::cacheTags($t['id']),
        'contexts' => ['url.query_args', 'user.permissions'],
      ],
    ];
    $build['intro'] = [
      '#markup' => '<p>' . $this->t('Every score, correction, schedule change and setup change, newest first. Entries cannot be edited or deleted.') . '</p>',
    ];
    $any = $this->t('- Any -');
    $select = static fn(string $name, $title, array $options, $value): array => [
      '#type' => 'select',
      '#title' => $title,
      '#options' => ['' => $any] + $options,
      '#value' => (string) $value,
      '#name' => $name,
      '#id' => 'tb-log-' . $name,
    ];
    $build['filters'] = [
      '#type' => 'html_tag',
      '#tag' => 'form',
      '#attributes' => ['method' => 'get', 'class' => ['tb-filters'], 'aria-label' => $this->t('Filter the change log')],
      'game' => $select('game', $this->t('Game'), $games, $filters['game'] ?: ''),
      'uid' => $select('uid', $this->t('Changed by'), $names, $filters['uid'] ?: ''),
      'type' => $select('type', $this->t('Type'), $types, $filters['type']),
      'actions' => [
        '#type' => 'container',
        '#attributes' => ['class' => ['tb-filters__actions']],
        'submit' => [
          '#type' => 'html_tag',
          '#tag' => 'button',
          '#attributes' => ['type' => 'submit', 'class' => ['button', 'button--primary']],
          '#value' => $this->t('Filter'),
        ],
        'reset' => [
          '#type' => 'link',
          '#title' => $this->t('Reset'),
          '#url' => Url::fromRoute('tournament_bracket.log', ['tournament' => $t['id']]),
          '#attributes' => ['class' => ['button']],
        ],
      ],
    ];
    if ($this->currentUser()->hasPermission('administer tournaments')) {
      $build['csv'] = [
        '#type' => 'link',
        '#title' => $this->t('Download CSV<span class="visually-hidden"> of this change log</span>'),
        '#url' => Url::fromRoute('tournament_bracket.log_csv', ['tournament' => $t['id']], ['query' => array_filter($filters)]),
        '#attributes' => ['class' => ['button', 'button--small', 'tb-csv']],
      ];
    }
    $build['table'] = [
      '#type' => 'table',
      '#caption' => $this->t('Change log for @name', ['@name' => $t['name']]),
      '#header' => [$this->t('When'), $this->t('Who'), $this->t('Game'), $this->t('What changed')],
      '#rows' => $tableRows,
      '#empty' => $this->t('No changes match.'),
      '#attributes' => ['class' => ['tb-admin-table', 'tb-log', 'tb-rsp']],
      '#prefix' => TournamentAdminController::scrollPrefix($this->t('Change log for @name', ['@name' => $t['name']])),
      '#suffix' => '</div>',
    ];
    $build['pager'] = ['#type' => 'pager'];
    return $build;
  }

  /**
   * Makes a value safe for spreadsheets (no formula injection).
   */
  public static function csvCell(string $value): string {
    if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], TRUE)) {
      $value = "'" . $value;
    }
    return $value;
  }

  /**
   * CSV export (admins only).
   */
  public function csv(Request $request, $tournament): Response {
    $t = $this->tournament($tournament);
    $rows = $this->storage->logRows($t['id'], $this->filters($request));
    $names = $this->names(array_unique(array_column($rows, 'uid')));
    $types = self::types();
    $fh = fopen('php://temp', 'w+');
    fwrite($fh, "\xEF\xBB\xBF");
    fputcsv($fh, ['When', 'Who', 'Game', 'Type', 'Summary', 'Field', 'Old value', 'New value'], ',', '"', '\\');
    foreach ($rows as $row) {
      $base = [
        $this->dateFormatter->format((int) $row['created'], 'custom', 'Y-m-d H:i:s T'),
        $row['uid'] ? ($names[(int) $row['uid']] ?? 'Deleted user') : 'System',
        $row['game_number'] ? 'Game ' . $row['game_number'] : 'Tournament',
        $types[$row['type']] ?? $row['type'],
        (string) $row['summary'],
      ];
      $changes = $row['changes'] ?: [['label' => '', 'old' => '', 'new' => '']];
      foreach ($changes as $c) {
        $line = array_merge($base, [
          (string) ($c['label'] ?? ''),
          (string) ($c['old'] ?? ''),
          (string) ($c['new'] ?? ''),
        ]);
        fputcsv($fh, array_map([self::class, 'csvCell'], $line), ',', '"', '\\');
      }
    }
    rewind($fh);
    $csv = stream_get_contents($fh);
    fclose($fh);
    $file = preg_replace('/[^a-z0-9]+/', '-', strtolower($t['name'])) ?: 'tournament';
    $response = new Response($csv);
    $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
    $response->headers->set('Content-Disposition', 'attachment; filename="' . trim($file, '-') . '-change-log.csv"');
    $response->headers->set('Cache-Control', 'private, no-store');
    $response->headers->set('X-Content-Type-Options', 'nosniff');
    return $response;
  }

}
