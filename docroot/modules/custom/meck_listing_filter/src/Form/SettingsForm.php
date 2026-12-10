<?php

declare(strict_types=1);

namespace Drupal\meck_listing_filter\Form;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\TypedConfigManagerInterface;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_listing_filter\PopularItems;
use Drupal\meck_listing_filter\RefreshWindow;
use Drupal\meck_listing_filter\Searcher;
use Drupal\meck_listing_filter\Snapshot;
use Drupal\meck_listing_filter\SourceManager;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Appearance > Meck Listing Filter: refresh schedule, synonyms, Refresh now.
 */
class SettingsForm extends ConfigFormBase {

  public function __construct(
    ConfigFactoryInterface $config_factory,
    TypedConfigManagerInterface $typed_config,
    protected SourceManager $sources,
    protected Snapshot $snapshot,
    protected DateFormatterInterface $dateFormatter,
    protected TimeInterface $time,
    protected PopularItems $popular,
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
      $container->get('meck_listing_filter.sources'),
      $container->get('meck_listing_filter.snapshot'),
      $container->get('date.formatter'),
      $container->get('datetime.time'),
      $container->get('meck_listing_filter.popular'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'meck_listing_filter_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['meck_listing_filter.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('meck_listing_filter.settings');
    $refresh = (array) $config->get('refresh');
    $window = RefreshWindow::fromSettings($refresh);

    $form['intro'] = [
      '#markup' => '<p>' . $this->t('The service, historic property and park search pages work on a saved copy of the search index. Only refreshing that copy queries SearchStax; visitors searching, ticking filters, sorting or changing pages never do.') . '</p>',
    ];

    $form['status'] = [
      '#type' => 'table',
      '#caption' => $this->t('Saved copies'),
      '#header' => [$this->t('Listing'), $this->t('Items'), $this->t('Last refreshed'), $this->t('Last attempt'), ''],
      '#empty' => $this->t('No listings on this site: turn on Meck Services Listing or Meck Historic Property Cards.'),
    ];
    foreach ($this->snapshot->status() as $id => $status) {
      $source = $this->sources->get($id);
      $form['status'][$id]['label'] = ['#plain_text' => $source ? $source->label() : $id];
      $form['status'][$id]['count'] = ['#plain_text' => (string) $status['count']];
      $form['status'][$id]['built'] = [
        '#plain_text' => $status['built'] ? $this->dateFormatter->format($status['built'], 'short') : (string) $this->t('Never'),
      ];
      $form['status'][$id]['message'] = [
        '#plain_text' => $status['ok'] ? (string) $this->t('OK') : ($status['message'] !== '' ? (string) $this->t('Failed: @m (the last good copy is kept)', ['@m' => $status['message']]) : ''),
      ];
      $form['status'][$id]['refresh'] = [
        '#type' => 'submit',
        '#value' => $this->t('Refresh @label now', ['@label' => $source ? $source->label() : $id]),
        '#name' => 'refresh_' . $id,
        '#source' => $id,
        '#submit' => ['::refreshNow'],
        '#limit_validation_errors' => [],
      ];
    }

    $form['refresh'] = [
      '#type' => 'details',
      '#title' => $this->t('Refresh schedule'),
      '#open' => TRUE,
      '#tree' => TRUE,
      '#description' => $this->t('Now: @schedule Changes published outside these hours appear at the next refresh.', ['@schedule' => $window->describe()]),
    ];
    $form['refresh']['interval'] = [
      '#type' => 'select',
      '#title' => $this->t('Refresh every'),
      '#options' => [
        30 => $this->t('30 minutes'),
        60 => $this->t('hour'),
        120 => $this->t('2 hours'),
        240 => $this->t('4 hours'),
        1440 => $this->t('day'),
      ],
      '#default_value' => $window->interval,
      '#description' => $this->t('Cron must run at least this often for the schedule to hold.'),
    ];
    $hours = [];
    for ($h = 0; $h <= 24; $h++) {
      $hours[$h] = $h === 0 || $h === 24 ? $this->t('midnight') : ($h === 12 ? $this->t('noon') : ($h % 12) . ($h < 12 ? 'am' : 'pm'));
    }
    $form['refresh']['start_hour'] = [
      '#type' => 'select',
      '#title' => $this->t('From'),
      '#options' => array_slice($hours, 0, 24, TRUE),
      '#default_value' => $window->start,
    ];
    $form['refresh']['end_hour'] = [
      '#type' => 'select',
      '#title' => $this->t('Until'),
      '#options' => array_slice($hours, 1, 24, TRUE),
      '#default_value' => $window->end,
    ];
    $form['refresh']['weekdays_only'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Monday to Friday only'),
      '#default_value' => $window->weekdays,
    ];
    $form['refresh']['timezone'] = [
      '#type' => 'value',
      '#value' => $window->timezone,
    ];

    $form['popular'] = [
      '#type' => 'details',
      '#title' => $this->t('Popular lists'),
      '#open' => FALSE,
      '#tree' => TRUE,
      '#description' => $this->t('The Popular list in the Explorer box (for example Popular Parks): most viewed in Google Analytics, using the property and key saved for the Hero search, re-ranked once a day. Pinned items come first; hidden ones never show.'),
    ];
    // 1.6.0 (Mike, Dec. 9, 2026): how page views are matched.
    $form['popular']['match'] = [
      '#type' => 'radios',
      '#title' => $this->t('Match page views by'),
      '#options' => [
        PopularItems::MATCH_TYPE => $this->t('Content type reported to Google Analytics (the site sends it)'),
        PopularItems::MATCH_ADDRESS => $this->t('Page address on the live site (a Stage site counts as its live site)'),
      ],
      '#default_value' => $this->popular->matchMode(),
      '#description' => $this->t('Either way, Services count only service pages, Parks only park pages and Historic Properties only historic property pages; no other content type is ranked. Use the live address while the live sites do not report the content type.'),
    ];
    foreach ($this->sources->all() as $id => $source) {
      $settings = $this->popular->settings($id);
      $status = $this->popular->status($id);
      $form['popular'][$id] = [
        '#type' => 'fieldset',
        '#title' => $source->label(),
        '#description' => $status['checked']
          ? $this->t('Last ranked @when: @result.', [
            '@when' => $this->dateFormatter->format($status['checked'], 'short'),
            '@result' => $status['ok'] ? $status['message'] : $this->t('failed (@m); the last ranking is kept', ['@m' => $status['message']]),
          ])
          : $this->t('Not ranked yet.'),
      ];
      $form['popular'][$id]['count'] = [
        '#type' => 'number',
        '#title' => $this->t('How many'),
        '#min' => 1,
        '#max' => 24,
        '#default_value' => $settings['count'],
      ];
      $form['popular'][$id]['days'] = [
        '#type' => 'select',
        '#title' => $this->t('Page views from the last'),
        '#options' => [
          7 => $this->t('7 days'),
          30 => $this->t('30 days'),
          90 => $this->t('90 days'),
          365 => $this->t('year'),
        ],
        '#default_value' => $settings['days'],
      ];
      $form['popular'][$id]['pins'] = [
        '#type' => 'textarea',
        '#title' => $this->t('Always show'),
        '#rows' => 3,
        '#default_value' => implode("\n", $settings['pins']),
        '#description' => $this->t('One page address or path per line (for example /parks/freedom-park), in order.'),
      ];
      $form['popular'][$id]['hides'] = [
        '#type' => 'textarea',
        '#title' => $this->t('Never show'),
        '#rows' => 2,
        '#default_value' => implode("\n", $settings['hides']),
        '#description' => $this->t('For example a closed park.'),
      ];
      $form['popular'][$id]['rank'] = [
        '#type' => 'submit',
        '#value' => $this->t('Re-rank @label now', ['@label' => $source->label()]),
        '#name' => 'rank_' . $id,
        '#source' => $id,
        '#submit' => ['::rankNow'],
        '#limit_validation_errors' => [],
      ];
    }

    $form['synonyms'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Synonyms'),
      '#default_value' => (string) $config->get('synonyms'),
      '#rows' => 8,
      '#description' => $this->t('One group per line. <code>trash, solid waste, garbage</code> (the SearchStax format; <code>trash: solid waste, garbage</code> also works): every word or phrase on the line finds the others, so someone typing "trash" finds Solid Waste. <code>bill => invoice, statement</code>: one way only. The same lines can be uploaded to SearchStax (Site Search > Synonyms, TXT file) so both searches match alike.'),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $refresh = (array) $form_state->getValue('refresh');
    if ((int) ($refresh['end_hour'] ?? 0) <= (int) ($refresh['start_hour'] ?? 0)) {
      $form_state->setErrorByName('refresh][end_hour', $this->t('"Until" must be later than "From".'));
    }
    parent::validateForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $refresh = (array) $form_state->getValue('refresh');
    $window = RefreshWindow::fromSettings($refresh);
    // Tidy the synonyms: one normalized line per group.
    $lines = [];
    foreach (preg_split('/\R/u', (string) $form_state->getValue('synonyms')) ?: [] as $line) {
      if (Searcher::parseSynonyms($line)) {
        $lines[] = trim($line);
      }
    }
    $this->config('meck_listing_filter.settings')
      ->set('refresh', [
        'interval' => $window->interval,
        'start_hour' => $window->start,
        'end_hour' => $window->end,
        'weekdays_only' => $window->weekdays,
        'timezone' => $window->timezone,
      ])
      ->set('synonyms', implode("\n", $lines))
      ->set('popular', $this->popularValues((array) $form_state->getValue('popular')))
      ->set('popular_match', $form_state->getValue(['popular', 'match']) === PopularItems::MATCH_ADDRESS ? PopularItems::MATCH_ADDRESS : PopularItems::MATCH_TYPE)
      ->save();
    parent::submitForm($form, $form_state);
  }

  /**
   * Clean popular settings from the form.
   */
  protected function popularValues(array $values): array {
    $lines = static fn(string $text): array => array_values(array_filter(array_map(
      static fn(string $line): string => trim($line),
      preg_split('/\R/u', $text) ?: [],
    ), static fn(string $line): bool => (bool) preg_match('#^(https?://|/)\S*$#i', $line)));
    $out = [];
    foreach ($values as $id => $row) {
      if (!is_array($row) || !$this->sources->get((string) $id)) {
        continue;
      }
      $out[$id] = [
        'count' => min(24, max(1, (int) ($row['count'] ?? 9))),
        'days' => min(365, max(7, (int) ($row['days'] ?? 30))),
        'pins' => array_slice($lines((string) ($row['pins'] ?? '')), 0, 24),
        'hides' => array_slice($lines((string) ($row['hides'] ?? '')), 0, 200),
      ];
    }
    return $out;
  }

  /**
   * Submit handler for "Re-rank … now": reads Google Analytics now.
   */
  public function rankNow(array &$form, FormStateInterface $form_state): void {
    $id = (string) ($form_state->getTriggeringElement()['#source'] ?? '');
    if ($this->popular->refresh($id)) {
      $this->messenger()->addStatus($this->t('Re-ranked from Google Analytics.'));
    }
    else {
      $this->messenger()->addError($this->t('Could not re-rank: @m', ['@m' => $this->popular->status($id)['message']]));
    }
  }

  /**
   * Submit handler for "Refresh … now": rebuilds one listing's copy.
   */
  public function refreshNow(array &$form, FormStateInterface $form_state): void {
    $id = (string) ($form_state->getTriggeringElement()['#source'] ?? '');
    if ($this->snapshot->refresh($id)) {
      $this->messenger()->addStatus($this->t('Refreshed.'));
    }
    else {
      $this->messenger()->addError($this->t('Could not refresh it; the last good copy is kept. See the log for the reason.'));
    }
  }

}
