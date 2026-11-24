<?php

declare(strict_types=1);

namespace Drupal\meck_hero_search\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Element\Tableselect;
use Drupal\Core\Url;
use Drupal\meck_hero_search\Ga4\Ga4Client;
use Drupal\meck_hero_search\Ga4\Ga4Credentials;
use Drupal\meck_hero_search\Ga4\Ga4Exception;
use Drupal\meck_hero_search\Ga4\Ga4Range;
use Drupal\meck_hero_search\Ga4\Ga4Refresh;
use Drupal\meck_hero_search\Ga4\Ga4Settings;
use Drupal\meck_hero_search\Suggestion\Source\SearchStaxPopularSource;
use Drupal\meck_hero_search\Suggestion\SuggestionSources;
use Drupal\meck_hero_search\Suggestion\SuggestionStore;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Hero search settings: GA4 connection, time range, import, suggestions.
 *
 * Nothing on this page changes a live pill. Suggestions only show up in
 * the Hero search block form, where an editor approves each one. Since
 * 1.3.0 the GA4 key is entered on Configuration > Meck Components > Keys and
 * settings (meck_keys); this page shows only "Key saved" and the last 4
 * characters of client_email, with a link there.
 */
final class SuggestionsForm extends FormBase {

  public function __construct(
    protected SuggestionStore $store,
    protected SuggestionSources $sources,
    protected Ga4Credentials $credentials,
    protected Ga4Settings $ga4Settings,
    protected Ga4Client $ga4Client,
    protected Ga4Refresh $ga4Refresh,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('meck_hero_search.suggestion_store'),
      $container->get('meck_hero_search.suggestion_sources'),
      $container->get('meck_hero_search.ga4_credentials'),
      $container->get('meck_hero_search.ga4_settings'),
      $container->get('meck_hero_search.ga4_client'),
      $container->get('meck_hero_search.ga4_refresh'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'meck_hero_search_suggestions';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['#attached']['library'][] = 'meck_hero_search/builder';
    $form['intro'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#value' => $this->t('Suggestions are <strong>never shown on a page by themselves</strong>. Each one appears in the Hero search block form under "Suggested pills", and only goes live when an editor approves it there. Nothing here changes a live pill.'),
    ];
    $summary = $this->credentials->summary();
    $form['ga4'] = [
      '#type' => 'details',
      '#title' => $this->t('Google Analytics connection'),
      '#open' => TRUE,
    ];
    $form['ga4']['key_status'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#attributes' => ['class' => ['mhs-key-status'], 'id' => 'mhs-key-status'],
      '#value' => $summary['saved']
        ? $this->t('<strong>Key saved.</strong> Service account e-mail ends in “@last4”.', ['@last4' => $summary['last4']])
        : $this->t('<strong>No key saved.</strong> Suggestions come only from "Import top searches" until a key is saved.'),
    ];
    // Before update 10001 turns meck_keys on, the page still opens.
    try {
      $keys_href = Url::fromRoute('meck_keys.settings')->toString();
    }
    catch (\Throwable) {
      $keys_href = '/admin/config/meck-components/keys';
    }
    $form['ga4']['key_where'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#attributes' => ['class' => ['mhs-key-where']],
      '#value' => $this->t('The service-account key is entered on <a href=":url">Configuration &gt; Meck Components &gt; Keys and settings</a> (write-only, never shown again, never exported). Add or replace it there.', [
        ':url' => $keys_href,
      ]),
      '#access' => $summary['where'] !== 'key',
    ];
    if ($summary['where'] === 'key') {
      $form['ga4']['key_status']['#value'] = $this->t('<strong>Key saved</strong> in the Key module (key "@id"). Service account e-mail ends in “@last4”.', [
        '@id' => Ga4Credentials::KEY_ID,
        '@last4' => $summary['last4'],
      ]);
    }
    $form['ga4']['ga4_property'] = [
      '#type' => 'textfield',
      '#title' => $this->t('GA4 Property ID'),
      '#default_value' => $this->ga4Settings->propertyId(),
      '#size' => 14,
      '#maxlength' => 12,
      '#required' => TRUE,
      '#description' => $this->t('The GA4 property number (Admin > Property details). mecknc.gov: @id.', ['@id' => Ga4Settings::DEFAULT_PROPERTY]),
      '#attributes' => ['inputmode' => 'numeric', 'autocomplete' => 'off'],
    ];
    $form['ga4']['actions'] = ['#type' => 'actions'];
    $form['ga4']['actions']['save_connection'] = [
      '#type' => 'submit',
      '#value' => $this->t('Save connection'),
      '#submit' => ['::saveConnection'],
      '#validate' => ['::validateConnection'],
      '#limit_validation_errors' => [['ga4_property']],
      '#button_type' => 'primary',
    ];
    $form['ga4']['actions']['test_connection'] = [
      '#type' => 'submit',
      '#value' => $this->t('Test connection'),
      '#submit' => ['::testConnection'],
      '#validate' => ['::validateConnection'],
      '#limit_validation_errors' => [['ga4_property']],
    ];

    $days = $this->ga4Settings->rangeDays();
    $form['range'] = [
      '#type' => 'details',
      '#title' => $this->t('Time range for suggestions'),
      '#open' => TRUE,
    ];
    $form['range']['range_choice'] = [
      '#type' => 'radios',
      '#title' => $this->t('Rank search terms from the last'),
      '#options' => [
        '7' => $this->t('7 days'),
        '30' => $this->t('30 days (default)'),
        '90' => $this->t('90 days'),
        '365' => $this->t('365 days'),
        'custom' => $this->t('Custom number of days'),
      ],
      '#default_value' => Ga4Range::choice($days),
      '#description' => $this->t('Re-ranks the suggestion list from Google Analytics for that range. The nightly refresh uses the saved default. Suggestions only: live pills never change.'),
    ];
    $form['range']['range_custom'] = [
      '#type' => 'number',
      '#title' => $this->t('Custom number of days (1 to 730)'),
      '#min' => Ga4Range::MIN,
      '#max' => Ga4Range::MAX,
      '#step' => 1,
      '#size' => 5,
      '#default_value' => Ga4Range::choice($days) === 'custom' ? $days : NULL,
      '#states' => ['visible' => [':input[name="range_choice"]' => ['value' => 'custom']]],
    ];
    $form['range']['range_now'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#value' => $this->t('Saved default for the nightly refresh: last @d days.', ['@d' => $days]),
    ];
    $last = $this->ga4Settings->last();
    if (!empty($last['ok']) && !empty($last['from'])) {
      $form['range']['range_list'] = [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#attributes' => ['id' => 'mhs-range-used'],
        '#value' => $this->t('Counts in the list below: last @d days, @from to @to (@how, @when).', [
          '@d' => $last['days'],
          '@from' => Ga4Range::label($last['from']),
          '@to' => Ga4Range::label($last['to']),
          '@how' => ($last['how'] ?? '') === 'cron' ? $this->t('nightly refresh') : $this->t('re-ranked by an editor'),
          '@when' => Ga4Range::when((int) ($last['time'] ?? 0), (string) ($last['zone'] ?? '')),
        ]),
      ];
    }
    $form['range']['actions'] = ['#type' => 'actions'];
    $form['range']['actions']['rerank'] = [
      '#type' => 'submit',
      '#value' => $this->t('Re-rank suggestions for this range'),
      '#submit' => ['::rerankSubmit'],
      '#validate' => ['::validateRange'],
      '#limit_validation_errors' => [['range_choice'], ['range_custom']],
    ];
    $form['range']['actions']['save_range'] = [
      '#type' => 'submit',
      '#value' => $this->t('Save as the nightly default'),
      '#submit' => ['::saveRange'],
      '#validate' => ['::validateRange'],
      '#limit_validation_errors' => [['range_choice'], ['range_custom']],
    ];

    $rows = [];
    foreach ($this->sources->all() as $source) {
      $rows[] = [
        $source->label(),
        $source->isAvailable() ? $this->t('Connected') : $this->t('Not connected'),
        $source->status(),
      ];
    }
    $form['sources'] = [
      '#type' => 'details',
      '#title' => $this->t('Suggestion sources'),
      '#open' => TRUE,
      'table' => [
        '#type' => 'table',
        '#caption' => $this->t('Where suggested pills come from'),
        '#header' => [$this->t('Source'), $this->t('Status'), $this->t('Details')],
        '#rows' => $rows,
      ],
      'fetch' => [
        '#type' => 'submit',
        '#value' => $this->t('Get suggestions from connected sources'),
        '#submit' => ['::fetchSubmit'],
        '#limit_validation_errors' => [],
        '#access' => $this->sources->anyAvailable(),
      ],
    ];
    $form['sources']['#open'] = FALSE;
    $form['import'] = [
      '#type' => 'details',
      '#title' => $this->t('Import top searches'),
      '#open' => !$this->sources->anyAvailable(),
      'help' => [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => $this->t('Paste the top search terms, one per line, or paste a CSV export: the Google Analytics "Search terms" report or the SearchStax "Popular searches" report. The first column is the term; a number after it is used as the count. Imported terms become suggestions only.'),
      ],
      'terms' => [
        '#type' => 'textarea',
        '#title' => $this->t('Top search terms or CSV'),
        '#rows' => 8,
      ],
      'submit' => [
        '#type' => 'submit',
        '#value' => $this->t('Add as suggestions'),
        '#submit' => ['::importSubmit'],
      ],
    ];
    $options = [];
    foreach ($this->store->all() as $key => $row) {
      $options[$key] = [
        'term' => $row['term'],
        'count' => (string) ($row['count'] ?: (!empty($row['range_days']) ? '0' : '—')),
        'range' => !empty($row['range_days']) ? (string) $this->t('last @d days', ['@d' => $row['range_days']]) : '—',
        'source' => $row['source'],
        'status' => $row['status'] === 'pending' ? $this->t('Waiting for approval in a block') : $this->t('Dismissed'),
      ];
    }
    $form['list'] = [
      '#type' => 'tableselect',
      '#caption' => $this->t('Suggested pills'),
      '#header' => [
        'term' => $this->t('Search term'),
        'count' => $this->t('Searches'),
        'range' => $this->t('Range'),
        'source' => $this->t('Source'),
        'status' => $this->t('Status'),
      ],
      '#options' => $options,
      '#empty' => $this->t('No suggestions yet.'),
      '#process' => [[Tableselect::class, 'processTableselect'], '::labelRows'],
    ];
    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['dismiss'] = [
      '#type' => 'submit',
      '#value' => $this->t('Dismiss selected'),
      '#submit' => ['::dismissSubmit'],
    ];
    $form['actions']['restore'] = [
      '#type' => 'submit',
      '#value' => $this->t('Restore selected'),
      '#submit' => ['::restoreSubmit'],
    ];
    return $form;
  }

  /**
   * Gives every row checkbox an accessible name ("Select <term>").
   */
  public function labelRows(array $element): array {
    foreach (array_keys($element['#options']) as $key) {
      if (isset($element[$key])) {
        $element[$key]['#title'] = $this->t('Select @term', ['@term' => $element['#options'][$key]['term']]);
        $element[$key]['#title_display'] = 'invisible';
      }
    }
    return $element;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {}

  /**
   * Imports pasted terms as suggestions.
   */
  public function importSubmit(array &$form, FormStateInterface $form_state): void {
    $terms = SuggestionStore::merge(SuggestionStore::parse((string) $form_state->getValue('terms')));
    $added = $this->store->add($terms, 'import');
    $this->messenger()->addStatus($this->t('@n new suggestions added. Approve them in a Hero search block to show them.', ['@n' => $added]));
  }

  /**
   * Reads connected sources (GA4 for the saved default range).
   */
  public function fetchSubmit(array &$form, FormStateInterface $form_state): void {
    $this->refreshSearchStax();
    $ga4 = $this->sources->all()['ga4'] ?? NULL;
    if ($ga4 !== NULL && !$ga4->isAvailable()) {
      return;
    }
    $result = $this->ga4Refresh->run($this->ga4Settings->rangeDays(), 'editor');
    $this->showRefresh($result);
  }

  /**
   * Asks for a new SearchStax list (1.4.0; Search suggest allows one call
   * an hour). Its terms stay in their own list; GA4 rows are not touched.
   */
  protected function refreshSearchStax(): void {
    $source = $this->sources->all()['searchstax'] ?? NULL;
    if ($source instanceof SearchStaxPopularSource && $source->isAvailable()) {
      $source->refresh();
      $this->messenger()->addStatus($source->listAvailable()
        ? $this->t('SearchStax popular searches: @n terms. Pick them in a Hero search block.', ['@n' => count($source->terms())])
        : $this->t('SearchStax popular searches are unavailable right now.'));
    }
  }

  /**
   * Checks the property ID (and, for a test, that a key is saved).
   */
  public function validateConnection(array &$form, FormStateInterface $form_state): void {
    if (!$this->credentials->has() && ($form_state->getTriggeringElement()['#submit'][0] ?? '') === '::testConnection') {
      $form_state->setErrorByName('ga4_property', $this->t('No key is saved. Enter it on Configuration > Meck Components > Keys and settings first.'));
    }
    if (!Ga4Settings::validProperty((string) $form_state->getValue('ga4_property'))) {
      $form_state->setErrorByName('ga4_property', $this->t('GA4 Property ID: use the property number, 6 to 12 digits (for example @id).', ['@id' => Ga4Settings::DEFAULT_PROPERTY]));
    }
  }

  /**
   * Saves the property ID (the key is saved on Keys and settings).
   */
  public function saveConnection(array &$form, FormStateInterface $form_state): void {
    $this->ga4Settings->setPropertyId((string) $form_state->getValue('ga4_property'));
    $this->messenger()->addStatus($this->t('Property ID @p saved.', ['@p' => $this->ga4Settings->propertyId()]));
  }

  /**
   * Runs a one-row report with the saved key.
   */
  public function testConnection(array &$form, FormStateInterface $form_state): void {
    $property = trim((string) $form_state->getValue('ga4_property'));
    try {
      $key = $this->credentials->get();
      if ($key === NULL) {
        throw new Ga4Exception('No key is saved.');
      }
      $result = $this->ga4Client->topTerms($key, $property, Ga4Range::DEFAULT, 1);
      $top = $result['terms'][0]['term'] ?? NULL;
      $this->messenger()->addStatus($top === NULL
        ? $this->t('Connected. Google Analytics property @p answered, but had no site searches in the last 30 days.', ['@p' => $property])
        : $this->t('Connected. Google Analytics property @p answered: @n search terms in the last 30 days; the top one is “@top”.', [
          '@p' => $property,
          '@n' => number_format($result['rows']),
          '@top' => $top,
        ]));
    }
    catch (Ga4Exception $e) {
      $this->messenger()->addError($this->t('Connection failed. @m', ['@m' => $e->getMessage()]));
    }
  }

  /**
   * The range picker: preset or custom 1-730.
   */
  public function validateRange(array &$form, FormStateInterface $form_state): void {
    $choice = (string) $form_state->getValue('range_choice');
    if (Ga4Range::fromChoice($choice, $form_state->getValue('range_custom')) === NULL) {
      $form_state->setErrorByName($choice === 'custom' ? 'range_custom' : 'range_choice', $this->t('Time range: enter a whole number of days from @min to @max.', [
        '@min' => Ga4Range::MIN,
        '@max' => Ga4Range::MAX,
      ]));
    }
  }

  /**
   * Re-ranks the GA4 suggestions for the chosen range (default unchanged).
   */
  public function rerankSubmit(array &$form, FormStateInterface $form_state): void {
    $days = (int) Ga4Range::fromChoice((string) $form_state->getValue('range_choice'), $form_state->getValue('range_custom'));
    $this->showRefresh($this->ga4Refresh->run($days, 'editor'));
    $this->refreshSearchStax();
    $form_state->setRebuild();
  }

  /**
   * Saves the nightly default range.
   */
  public function saveRange(array &$form, FormStateInterface $form_state): void {
    $days = (int) Ga4Range::fromChoice((string) $form_state->getValue('range_choice'), $form_state->getValue('range_custom'));
    $this->ga4Settings->setRangeDays($days);
    $this->messenger()->addStatus($this->t('The nightly refresh will rank the last @d days.', ['@d' => $days]));
  }

  /**
   * Plain-words result of a refresh.
   */
  protected function showRefresh(array $result): void {
    if ($result['ok']) {
      $this->messenger()->addStatus($this->t('Suggestions re-ranked for the last @d days (@from to @to), counts straight from Google Analytics: @t terms, @n new. Live pills did not change; approve pills in a Hero search block.', [
        '@d' => $result['days'],
        '@from' => Ga4Range::label($result['from']),
        '@to' => Ga4Range::label($result['to']),
        '@t' => $result['terms'],
        '@n' => $result['added'],
      ]));
      return;
    }
    $this->messenger()->addError($this->t('Suggestions not refreshed. @m', ['@m' => $result['message']]));
  }

  /**
   * Dismisses the selected suggestions.
   */
  public function dismissSubmit(array &$form, FormStateInterface $form_state): void {
    $this->store->dismiss(array_keys(array_filter((array) $form_state->getValue('list'))));
  }

  /**
   * Restores the selected suggestions.
   */
  public function restoreSubmit(array &$form, FormStateInterface $form_state): void {
    $this->store->restore(array_keys(array_filter((array) $form_state->getValue('list'))));
  }

}
