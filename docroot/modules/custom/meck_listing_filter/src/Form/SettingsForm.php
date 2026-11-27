<?php

declare(strict_types=1);

namespace Drupal\meck_listing_search\Form;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\TypedConfigManagerInterface;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_listing_search\RefreshWindow;
use Drupal\meck_listing_search\Searcher;
use Drupal\meck_listing_search\Snapshot;
use Drupal\meck_listing_search\SourceManager;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Appearance > Meck Listing Search: refresh schedule, synonyms, Refresh now.
 */
class SettingsForm extends ConfigFormBase {

  public function __construct(
    ConfigFactoryInterface $config_factory,
    TypedConfigManagerInterface $typed_config,
    protected SourceManager $sources,
    protected Snapshot $snapshot,
    protected DateFormatterInterface $dateFormatter,
    protected TimeInterface $time,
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
      $container->get('meck_listing_search.sources'),
      $container->get('meck_listing_search.snapshot'),
      $container->get('date.formatter'),
      $container->get('datetime.time'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'meck_listing_search_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['meck_listing_search.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('meck_listing_search.settings');
    $refresh = (array) $config->get('refresh');
    $window = RefreshWindow::fromSettings($refresh);

    $form['intro'] = [
      '#markup' => '<p>' . $this->t('The service, historic property and park search pages work on a saved copy of the search index. Only refreshing that copy queries SearchStax; visitors searching, ticking filters, sorting or changing pages never do.') . '</p>',
    ];

    $form['status'] = [
      '#type' => 'table',
      '#caption' => $this->t('Saved copies'),
      '#header' => [$this->t('Listing'), $this->t('Items'), $this->t('Last refreshed'), $this->t('Last attempt'), ''],
      '#empty' => $this->t('No listings on this site: turn on Meck Services Cards or Meck Historic Property Cards.'),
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

    $form['synonyms'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Synonyms'),
      '#default_value' => (string) $config->get('synonyms'),
      '#rows' => 8,
      '#description' => $this->t('One group per line, for example <code>trash: solid waste, garbage, recycling</code>. Every word or phrase on a line also finds the others, so someone typing "trash" finds Solid Waste.'),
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
      if (count(Searcher::parseSynonyms($line)) >= 2) {
        $lines[] = trim($line);
      }
    }
    $this->config('meck_listing_search.settings')
      ->set('refresh', [
        'interval' => $window->interval,
        'start_hour' => $window->start,
        'end_hour' => $window->end,
        'weekdays_only' => $window->weekdays,
        'timezone' => $window->timezone,
      ])
      ->set('synonyms', implode("\n", $lines))
      ->save();
    parent::submitForm($form, $form_state);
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
