<?php

declare(strict_types=1);

namespace Drupal\park_rec_athletics\Form;

use Drupal\Component\Utility\Html;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\TypedConfigManagerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\park_rec_athletics\AthleticsLists;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Park and Rec Athletics Settings: shared vocabularies and game lengths.
 */
class SettingsForm extends ConfigFormBase {

  public function __construct(
    ConfigFactoryInterface $config_factory,
    TypedConfigManagerInterface $typed_config,
    protected EntityTypeManagerInterface $entityTypeManager,
    protected AthleticsLists $lists,
  ) {
    parent::__construct($config_factory, $typed_config);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('config.factory'),
      $container->get('config.typed'),
      $container->get('entity_type.manager'),
      $container->get('park_rec_athletics.lists'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'park_rec_athletics_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['park_rec_athletics.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['#attached']['library'][] = 'park_rec_athletics/settings';
    $form['intro'] = [
      '#markup' => '<p class="pra-help">' . $this->t('These lists are shared by Park and Recreation leagues and tournaments. Each is a taxonomy vocabulary. To retire an item, edit it and uncheck <em>Published</em>: it is hidden from new choices but still shows on records that already use it. Items in use cannot be deleted.') . '</p>',
    ];

    $about = [
      AthleticsLists::SPORT => $this->t('Sports, each with a standings style, whether ties are allowed, a default tiebreak and a score label (Points, Goals, Runs…).'),
      AthleticsLists::AGE_GROUP => $this->t('Age groups and divisions. Give each one its sports to list it under them; one with no sport works for every sport. Scorekeeper access is set by sport and age group.'),
      AthleticsLists::SEASON => $this->t('Seasons, with optional start and end dates.'),
      AthleticsLists::FACILITY => $this->t('Facilities with a street address for Google Maps and a region. Add each court or field as a child of its facility.'),
      AthleticsLists::REGION => $this->t('Parts of the county. Each facility belongs to one region; leagues show the region of their facility.'),
    ];
    $vocabularies = $this->entityTypeManager->getStorage('taxonomy_vocabulary')->loadMultiple(AthleticsLists::VOCABULARIES);
    $termStorage = $this->entityTypeManager->getStorage('taxonomy_term');
    $rows = [];
    $missing = [];
    foreach (AthleticsLists::VOCABULARIES as $vid) {
      if (!isset($vocabularies[$vid])) {
        $missing[] = $vid;
        continue;
      }
      $vocab = $vocabularies[$vid];
      $count = static fn(int $status): int => (int) $termStorage->getQuery()
        ->accessCheck(FALSE)
        ->condition('vid', $vid)
        ->condition('status', $status)
        ->count()
        ->execute();
      $active = $count(1);
      $retired = $count(0);
      $manage = Url::fromRoute('entity.taxonomy_vocabulary.overview_form', ['taxonomy_vocabulary' => $vid]);
      $add = Url::fromRoute('entity.taxonomy_term.add_form', ['taxonomy_vocabulary' => $vid]);
      $name = (string) $vocab->label();
      $rows[] = [
        ['data' => ['#markup' => '<strong>' . Html::escape($name) . '</strong>']],
        $about[$vid],
        $active,
        $retired,
        [
          'data' => [
            '#theme' => 'item_list',
            '#attributes' => ['class' => ['pra-actions']],
            '#items' => [
              [
                '#type' => 'link',
                '#title' => $this->t('Manage <span class="visually-hidden">@name</span>', ['@name' => $name]),
                '#url' => $manage,
                '#access' => $manage->access(),
              ],
              [
                '#type' => 'link',
                '#title' => $vid === AthleticsLists::FACILITY
                  ? $this->t('Add facility or court')
                  : $this->t('Add <span class="visually-hidden">to @name</span>', ['@name' => $name]),
                '#url' => $add,
                '#access' => $add->access(),
              ],
            ],
          ],
        ],
      ];
    }
    if ($missing) {
      $this->messenger()->addWarning($this->t('Missing vocabularies: @list. Reinstall Park and Rec Athletics, or import its optional configuration.', ['@list' => implode(', ', $missing)]));
    }
    $caption = $this->t('Shared athletics lists');
    $form['lists'] = [
      '#type' => 'table',
      '#caption' => $caption,
      '#header' => [
        $this->t('List'),
        $this->t('What it holds'),
        $this->t('Active'),
        $this->t('Retired'),
        $this->t('Actions'),
      ],
      '#rows' => $rows,
      '#prefix' => '<div class="pra-table-scroll" role="region" tabindex="0" aria-label="' . Html::escape((string) $this->t('@caption (scrolls sideways)', ['@caption' => $caption])) . '">',
      '#suffix' => '</div>',
    ];

    $form['age_groups_by_sport'] = $this->ageGroupsSection();
    $form['regions'] = $this->regionsSection();

    $config = $this->config('park_rec_athletics.settings');
    $current = (int) $config->get('current_season');
    $form['current_season'] = [
      '#type' => 'select',
      '#title' => $this->t('Current season'),
      '#options' => $this->lists->options(AthleticsLists::SEASON, $current ? [$current] : []),
      '#empty_option' => $this->t('- None -'),
      '#empty_value' => 0,
      '#default_value' => $current,
      '#description' => $this->t('Pre-selected when someone creates a tournament.'),
    ];

    $form['sports'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Sports: game length'),
      '#description' => $this->t('How long one game holds its court, in minutes. The league schedule uses it to find games that overlap on the same court or facility. Each league can change it on its Details tab.'),
      '#tree' => FALSE,
    ];
    $form['sports']['default_game_length'] = [
      '#type' => 'number',
      '#title' => $this->t('Default game length (minutes)'),
      '#min' => AthleticsLists::MIN_GAME_LENGTH,
      '#max' => AthleticsLists::MAX_GAME_LENGTH,
      '#step' => 1,
      '#required' => TRUE,
      '#default_value' => $this->lists->defaultGameLength(),
      '#description' => $this->t('Used for any sport below that is left blank. 60 if not set.'),
      '#size' => 6,
    ];
    $lengths = $this->lists->sportGameLengths();
    $sports = $this->lists->options(AthleticsLists::SPORT, array_keys($lengths));
    $sportCaption = $this->t('Game length by sport');
    $form['sports']['sport_game_lengths'] = [
      '#type' => 'table',
      '#caption' => $sportCaption,
      '#header' => [$this->t('Sport'), $this->t('Game length (minutes)')],
      '#empty' => $this->t('No sports yet. Add them in Taxonomy first.'),
      '#tree' => TRUE,
      '#attributes' => ['class' => ['pra-game-lengths']],
    ];
    foreach ($sports as $tid => $label) {
      $form['sports']['sport_game_lengths'][$tid]['name'] = [
        '#markup' => Html::escape($label),
      ];
      $form['sports']['sport_game_lengths'][$tid]['minutes'] = [
        '#type' => 'number',
        '#title' => $this->t('Game length in minutes for @sport', ['@sport' => $label]),
        '#title_display' => 'invisible',
        '#min' => AthleticsLists::MIN_GAME_LENGTH,
        '#max' => AthleticsLists::MAX_GAME_LENGTH,
        '#step' => 1,
        '#size' => 6,
        '#default_value' => $lengths[$tid] ?? '',
        '#attributes' => ['placeholder' => (string) $this->t('Default')],
        '#description' => $this->t('Blank uses the default.'),
        '#description_display' => 'invisible',
      ];
    }
    return parent::buildForm($form, $form_state);
  }

  /**
   * Read-only overview: age groups listed under their sports.
   */
  protected function ageGroupsSection(): array {
    $section = [
      '#type' => 'details',
      '#title' => $this->t('Age groups by sport'),
      '#open' => TRUE,
    ];
    $field = $this->entityTypeManager->getStorage('field_config')->load('taxonomy_term.pr_age_group.' . AthleticsLists::SPORT_FIELD);
    if (!$field) {
      $section['missing'] = ['#markup' => '<p>' . $this->t('The age group Sports field is missing. Run database updates (drush updb).') . '</p>'];
      return $section;
    }
    $section['help'] = [
      '#markup' => '<p class="pra-help">' . $this->t('The league form shows only the age groups for the sport you pick. To move an age group, <a href=":list">edit it</a> and check its sports.', [
        ':list' => Url::fromRoute('entity.taxonomy_vocabulary.overview_form', ['taxonomy_vocabulary' => AthleticsLists::AGE_GROUP])->toString(),
      ]) . '</p>',
    ];
    $groups = $this->lists->ageGroupsBySport();
    $rows = [];
    foreach ($this->lists->options(AthleticsLists::SPORT) as $sport => $name) {
      $rows[] = [$name, implode(', ', $groups[$sport] ?? []) ?: $this->t('None of its own')];
    }
    $rows[] = [$this->t('Every sport (no sport set)'), implode(', ', $groups[0]) ?: $this->t('None')];
    $section['table'] = [
      '#type' => 'table',
      '#caption' => $this->t('Age groups by sport'),
      '#header' => [$this->t('Sport'), $this->t('Age groups')],
      '#rows' => $rows,
    ];
    return $section;
  }

  /**
   * Regions: pick each facility's region. Leagues inherit it.
   */
  protected function regionsSection(): array {
    $section = [
      '#type' => 'fieldset',
      '#title' => $this->t('Regions'),
      '#tree' => TRUE,
    ];
    $fields = $this->entityTypeManager->getStorage('field_config')->load('taxonomy_term.pr_facility.' . AthleticsLists::REGION_FIELD);
    if (!$fields) {
      $section['missing'] = ['#markup' => '<p>' . $this->t('The Region field is missing. Run database updates (drush updb).') . '</p>'];
      return $section;
    }
    $regions = $this->lists->options(AthleticsLists::REGION);
    $add = Url::fromRoute('entity.taxonomy_term.add_form', ['taxonomy_vocabulary' => AthleticsLists::REGION]);
    $section['help'] = [
      '#markup' => '<p class="pra-help">' . $this->t('Set the region on each facility. A league’s region comes from the facility of its courts, so you never set it on the league. <a href=":add">Add a region</a>.', [':add' => $add->toString()]) . '</p>',
    ];
    $facilities = $this->lists->options(AthleticsLists::FACILITY);
    $caption = $this->t('Facility regions');
    $section['facilities'] = [
      '#type' => 'table',
      '#caption' => $caption,
      '#header' => [$this->t('Facility'), $this->t('Region')],
      '#empty' => $this->t('No facilities yet.'),
    ];
    foreach ($facilities as $tid => $label) {
      $current = $this->lists->regionOf((int) $tid);
      $section['facilities'][$tid]['name'] = ['#plain_text' => $label];
      $section['facilities'][$tid]['region'] = [
        '#type' => 'select',
        '#title' => $this->t('Region for @facility', ['@facility' => $label]),
        '#title_display' => 'invisible',
        '#options' => $regions + ($current && !isset($regions[$current]) ? [$current => $this->lists->label($current)] : []),
        '#empty_option' => $this->t('- None -'),
        '#empty_value' => 0,
        '#default_value' => $current,
      ];
    }
    return $section;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);
    $default = (int) $form_state->getValue('default_game_length');
    if (!AthleticsLists::validGameLength($default)) {
      $form_state->setErrorByName('default_game_length', $this->t('Enter a default game length from @min to @max minutes.', [
        '@min' => AthleticsLists::MIN_GAME_LENGTH,
        '@max' => AthleticsLists::MAX_GAME_LENGTH,
      ]));
    }
    foreach ((array) $form_state->getValue('sport_game_lengths') as $tid => $row) {
      $value = trim((string) ($row['minutes'] ?? ''));
      if ($value !== '' && !AthleticsLists::validGameLength((int) $value)) {
        $form_state->setErrorByName('sport_game_lengths][' . $tid . '][minutes', $this->t('Enter a game length for @sport from @min to @max minutes, or leave it blank.', [
          '@sport' => $this->lists->label((int) $tid),
          '@min' => AthleticsLists::MIN_GAME_LENGTH,
          '@max' => AthleticsLists::MAX_GAME_LENGTH,
        ]));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    // Keep lengths of sports not shown (deleted terms are dropped).
    $rows = [];
    foreach ((array) $form_state->getValue('sport_game_lengths') as $tid => $row) {
      $value = trim((string) ($row['minutes'] ?? ''));
      if ($value !== '' && AthleticsLists::validGameLength((int) $value)) {
        $rows[] = ['sport' => (int) $tid, 'minutes' => (int) $value];
      }
    }
    $this->config('park_rec_athletics.settings')
      ->set('current_season', (int) $form_state->getValue('current_season'))
      ->set('default_game_length', (int) $form_state->getValue('default_game_length'))
      ->set('sport_game_lengths', $rows)
      ->save();
    $termStorage = $this->entityTypeManager->getStorage('taxonomy_term');
    foreach ((array) $form_state->getValue(['regions', 'facilities']) as $tid => $row) {
      $term = $termStorage->load((int) $tid);
      if (!$term || !$term->hasField(AthleticsLists::REGION_FIELD)) {
        continue;
      }
      $new = (int) ($row['region'] ?? 0);
      if ((int) ($term->get(AthleticsLists::REGION_FIELD)->target_id ?? 0) !== $new) {
        $term->set(AthleticsLists::REGION_FIELD, $new ?: NULL)->save();
      }
    }
    parent::submitForm($form, $form_state);
  }

}
