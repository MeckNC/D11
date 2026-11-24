<?php

declare(strict_types=1);

namespace Drupal\tournament_bracket\Form;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\tournament_bracket\TournamentAccess;
use Drupal\tournament_bracket\TournamentStorage;
use Drupal\user\UserInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\tournament_bracket\ApDate;

/**
 * Per-user scorekeeper limits: all tournaments, or sports AND age groups.
 */
class ScorekeeperAccessForm extends FormBase {

  public function __construct(
    protected TournamentAccess $access,
    protected Connection $database,
    protected TimeInterface $time,
    protected EntityTypeManagerInterface $entityTypeManager,
    protected DateFormatterInterface $dateFormatter,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('tournament_bracket.access'),
      $container->get('database'),
      $container->get('datetime.time'),
      $container->get('entity_type.manager'),
      $container->get('date.formatter'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'tournament_bracket_scorekeeper_access_form';
  }

  /**
   * Title callback.
   */
  public function title(UserInterface $user): string {
    return (string) $this->t('Scorekeeper access: @name', ['@name' => $user->getDisplayName()]);
  }

  /**
   * Tournament counts by "sport term ID|age-group term ID" (not finished).
   */
  protected function counts(): array {
    $query = $this->database->select(TournamentStorage::T_TOURNAMENT, 't');
    $query->addField('t', 'sport_tid');
    $query->addField('t', 'age_group_tid');
    $query->addExpression('COUNT(*)', 'n');
    $query->condition('t.status', 'finished', '<>');
    $query->groupBy('t.sport_tid')->groupBy('t.age_group_tid');
    $out = [];
    foreach ($query->execute() as $row) {
      $out[$row->sport_tid . '|' . $row->age_group_tid] = (int) $row->n;
    }
    return $out;
  }

  /**
   * Counts tournaments that limits allow.
   */
  protected function allowedCount(array $counts, bool $all, array $sports, array $ages): int {
    $n = 0;
    foreach ($counts as $key => $count) {
      [$sport, $age] = explode('|', $key, 2);
      if ($all || (in_array((int) $sport, $sports, TRUE) && in_array((int) $age, $ages, TRUE))) {
        $n += $count;
      }
    }
    return $n;
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?UserInterface $user = NULL): array {
    $form_state->set('uid', (int) $user->id());
    $limits = $this->access->limits((int) $user->id());
    // Published terms, plus retired ones this person already has.
    $sportOptions = $this->access->sports($limits['sports']);
    $ageOptions = $this->access->ageGroups($limits['age_groups']);
    $form_state->set('labels', $sportOptions + $ageOptions);
    $counts = $this->counts();
    $name = $user->getDisplayName();

    $form['#attached']['library'][] = 'tournament_bracket/admin';
    $form['#attached']['library'][] = 'tournament_bracket/access';
    $form['#attributes']['class'][] = 'tb-access';
    $form['#attributes']['data-tb-counts'] = json_encode($counts, JSON_UNESCAPED_UNICODE);

    if (!$user->hasPermission('manage tournament scores') && !$user->hasPermission('administer tournaments')) {
      $form['role_note'] = [
        '#type' => 'html_tag',
        '#tag' => 'div',
        '#attributes' => ['class' => ['messages', 'messages--warning']],
        '#value' => $this->t('@name does not have the <em>Parks & Rec scorekeeper</em> role (or another role with “Manage tournament scores”), so these limits do nothing yet. <a href=":url">Edit roles</a>.', [
          '@name' => $name,
          ':url' => Url::fromRoute('entity.user.edit_form', ['user' => $user->id()])->toString(),
        ]),
      ];
    }
    elseif ($user->hasPermission('administer tournaments')) {
      $form['admin_note'] = [
        '#type' => 'html_tag',
        '#tag' => 'div',
        '#attributes' => ['class' => ['messages', 'messages--status']],
        '#value' => $this->t('@name is a tournament admin and can score every tournament. These limits only matter if that changes.', ['@name' => $name]),
      ];
    }

    $form['scope'] = [
      '#type' => 'radios',
      '#title' => $this->t('@name can keep score for', ['@name' => $name]),
      '#options' => [
        'all' => $this->t('All tournaments'),
        'some' => $this->t('Only these sports and age groups'),
      ],
      '#default_value' => $limits['all'] ? 'all' : 'some',
      '#attributes' => ['data-tb-scope' => ''],
    ];
    $states = ['visible' => [':input[name="scope"]' => ['value' => 'some']]];
    $form['limits'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['tb-limits']],
      '#states' => $states,
      'sports' => [
        '#type' => 'checkboxes',
        '#title' => $this->t('Sports'),
        '#options' => $sportOptions,
        '#default_value' => $limits['sports'],
        '#parents' => ['sports'],
      ],
      'age_groups' => [
        '#type' => 'checkboxes',
        '#title' => $this->t('Age groups'),
        '#options' => $ageOptions,
        '#default_value' => $limits['age_groups'],
        '#parents' => ['age_groups'],
      ],
      'rule' => [
        '#markup' => '<p class="tb-help">' . $this->t('A tournament is allowed when its sport is checked <strong>and</strong> its age group is checked. Nothing checked means no tournaments.') . '</p>',
      ],
    ];
    $n = $this->allowedCount($counts, $limits['all'], $limits['sports'], $limits['age_groups']);
    $form['summary'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#attributes' => [
        'class' => ['tb-summary'],
        'role' => 'status',
        'aria-live' => 'polite',
        'data-tb-summary' => '',
        'data-tb-name' => $name,
      ],
      '#value' => $this->formatPlural($n, '@name can score 1 open tournament right now.', '@name can score @count open tournaments right now.', ['@name' => $name]),
    ];
    if ($limits['changed']) {
      $by = $limits['changed_by'] ? $this->entityTypeManager->getStorage('user')->load($limits['changed_by']) : NULL;
      $form['changed'] = [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#attributes' => ['class' => ['tb-help']],
        'text' => [
          '#plain_text' => (string) $this->t('Last changed @date by @who.', [
            '@date' => ApDate::dateTime((int) $limits['changed'], TRUE, date_default_timezone_get()),
            '@who' => $by ? $by->getDisplayName() : $this->t('someone'),
          ]),
        ],
      ];
    }
    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Save access'),
      '#button_type' => 'primary',
    ];
    $form['actions']['scorekeepers'] = [
      '#type' => 'link',
      '#title' => $this->t('All scorekeepers'),
      '#url' => Url::fromRoute('tournament_bracket.scorekeepers'),
      '#attributes' => ['class' => ['button']],
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $all = $form_state->getValue('scope') === 'all';
    $sports = $all ? [] : array_map('intval', array_values(array_filter((array) $form_state->getValue('sports'))));
    $ages = $all ? [] : array_map('intval', array_values(array_filter((array) $form_state->getValue('age_groups'))));
    $labels = (array) $form_state->get('labels');
    $names = static fn(array $ids) => implode(', ', array_map(static fn($id) => $labels[$id] ?? (string) $id, $ids));
    $uid = (int) $form_state->get('uid');
    $this->access->setLimits($uid, $all, $sports, $ages, (int) $this->currentUser()->id(), $this->time->getRequestTime());
    $this->messenger()->addStatus($all
      ? $this->t('Saved. This person can keep score for all tournaments.')
      : ($sports && $ages
        ? $this->t('Saved. This person can keep score for @sports in @ages.', [
          '@sports' => $names($sports),
          '@ages' => $names($ages),
        ])
        : $this->t('Saved. This person cannot keep score for any tournament.')));
  }

}
