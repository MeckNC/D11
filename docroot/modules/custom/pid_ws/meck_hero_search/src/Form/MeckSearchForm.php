<?php

declare(strict_types=1);

namespace Drupal\meck_hero_search\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\meck_hero_search\Ga4\Ga4Refresh;
use Drupal\meck_hero_search\Ga4\Ga4Settings;
use Drupal\meck_hero_search\HeroPills;
use Drupal\meck_hero_search\HeroSearchData;
use Drupal\meck_hero_search\SitePills;
use Drupal\meck_hero_search\Suggestion\SuggestionStore;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Appearance > Meck Search (1.5.0).
 *
 * Site-wide Popular searches capsules for the header search panel and for
 * Hero search blocks set to use them, plus "Search terms from" (which site
 * addresses the Google Analytics search terms come from).
 */
final class MeckSearchForm extends ConfigFormBase {

  protected Ga4Settings $ga4Settings;

  protected Ga4Refresh $ga4Refresh;

  protected SitePills $sitePills;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $form = parent::create($container);
    $form->ga4Settings = $container->get('meck_hero_search.ga4_settings');
    $form->ga4Refresh = $container->get('meck_hero_search.ga4_refresh');
    $form->sitePills = $container->get('meck_hero_search.site_pills');
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'meck_hero_search_meck_search';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return [SitePills::CONFIG];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $s = $this->sitePills->settings();
    $top = $this->sitePills->top();
    $form['#attached']['library'][] = 'meck_hero_search/meck_search_admin';
    $form['intro'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#value' => $this->t('One set of Popular searches capsules for this site: the header search panel shows them, and so does every Hero search block with "Use site-wide Meck Search capsules" on. Google Analytics only suggests capsules below. Nothing goes live or is replaced until you save it here.'),
    ];

    $form['capsules'] = [
      '#type' => 'details',
      '#title' => $this->t('Capsules'),
      '#open' => TRUE,
    ];
    $form['capsules']['heading'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Heading'),
      '#default_value' => $s['heading'],
      '#maxlength' => 60,
      '#description' => $this->t('Shown above the capsules. Default: "Popular searches".'),
    ];
    $dropped = 0;
    foreach ($s['pills'] as $pill) {
      $dropped += SitePills::status($pill, $top)['state'] === 'dropped' ? 1 : 0;
    }
    if ($dropped) {
      $form['capsules']['dropped_note'] = [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#attributes' => ['class' => ['messages', 'messages--warning'], 'role' => 'status'],
        '#value' => $this->formatPlural($dropped,
          'One live capsule is no longer a top search (flagged "No longer a top search" below). Keep it if it still helps visitors, or remove it and add a current suggestion.',
          '@count live capsules are no longer top searches (flagged "No longer a top search" below). Keep them if they still help visitors, or remove them and add current suggestions.'),
      ];
    }
    $form['capsules']['pills'] = [
      '#type' => 'table',
      '#caption' => $this->t('Live capsules, in the order shown. Up to @max. Leave a row empty to skip it.', ['@max' => HeroSearchData::MAX_PILLS]),
      '#header' => [
        $this->t('Text'),
        $this->t('Search term or link'),
        $this->t('Top-search status'),
        $this->t('Remove'),
      ],
    ];
    $rows = array_pad($s['pills'], HeroSearchData::MAX_PILLS, NULL);
    foreach ($rows as $i => $pill) {
      $n = $i + 1;
      $status = $pill ? SitePills::status($pill, $top) : ['state' => 'new', 'rank' => 0, 'count' => 0];
      $row = &$form['capsules']['pills'][$i];
      $row['#attributes']['class'][] = 'meck-search-row--' . $status['state'];
      $row['label'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Capsule @n text', ['@n' => $n]),
        '#title_display' => 'invisible',
        '#default_value' => $pill['label'] ?? '',
        '#maxlength' => 40,
        '#size' => 20,
      ];
      $row['target'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Capsule @n search term or link', ['@n' => $n]),
        '#title_display' => 'invisible',
        '#default_value' => $pill ? ($pill['type'] === 'link' ? $pill['link'] : $pill['term']) : '',
        '#maxlength' => 2048,
        '#size' => 30,
        '#description' => $i === 0 ? $this->t('A search term, or a link starting with https:// or /.') : NULL,
      ];
      $row['status'] = $this->statusCell($status);
      $row['remove'] = [
        '#type' => 'checkbox',
        '#title' => $this->t('Remove capsule @n', ['@n' => $n]),
        '#title_display' => 'invisible',
        '#access' => (bool) $pill,
      ];
      unset($row);
    }
    $form['capsules']['header'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show these capsules in the header search'),
      '#default_value' => $s['header'],
    ];

    // Suggestions: current top searches that are not capsules yet.
    $live = [];
    foreach ($s['pills'] as $pill) {
      if ($pill['type'] === 'term') {
        $live[SuggestionStore::key($pill['term'])] = TRUE;
      }
    }
    $options = [];
    foreach ($top as $key => $row) {
      if (!isset($live[$key])) {
        $options[$key] = [
          'term' => $row['term'],
          'rank' => '#' . $row['rank'],
          'count' => (string) $this->formatPlural($row['count'], '1 search', '@count searches'),
        ];
      }
    }
    $form['suggestions'] = [
      '#type' => 'details',
      '#title' => $this->t('Suggestions from Google Analytics (@n)', ['@n' => count($options)]),
      '#open' => $options !== [] && count($s['pills']) < HeroSearchData::MAX_PILLS,
    ];
    $form['suggestions']['add'] = [
      '#type' => 'tableselect',
      '#header' => [
        'term' => $this->t('Search term'),
        'rank' => $this->t('Rank'),
        'count' => $this->t('Searches, last @days days', ['@days' => $this->ga4Settings->rangeDays()]),
      ],
      '#options' => $options,
      '#empty' => $top === []
        ? $this->t('No Google Analytics search data on this site yet. Use Fetch now once Google Analytics is connected, or wait for the nightly refresh.')
        : $this->t('Every current top search is already a capsule.'),
      '#js_select' => FALSE,
    ];
    // 1.7.1: fetch the top searches now instead of waiting for the night.
    // Nothing else on the page is saved; ticked capsules still need Save.
    $connected = $this->ga4Refresh->isConnected();
    $form['suggestions']['fetch'] = [
      '#type' => 'actions',
      'fetch_now' => [
        '#type' => 'submit',
        '#value' => $this->t('Fetch now'),
        '#name' => 'fetch_now',
        '#submit' => ['::fetchNow'],
        '#limit_validation_errors' => [],
        '#disabled' => !$connected,
        '#button_type' => 'secondary',
      ],
    ];
    if (!$connected) {
      $form['suggestions']['fetch']['note'] = [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#attributes' => ['class' => ['description']],
        '#value' => $this->t('Fetch now works once Google Analytics is connected: save the Google Analytics key on <a href=":keys">Keys and settings</a> and the property ID on <a href=":ga">Hero search suggestions</a>.', [
          ':keys' => Url::fromRoute('meck_keys.settings')->toString(),
          ':ga' => Url::fromRoute('meck_hero_search.suggestions')->toString(),
        ]),
      ];
    }
    // Open the section when there is nothing to pick yet, so Fetch now shows.
    if ($top === []) {
      $form['suggestions']['#open'] = TRUE;
    }
    $form['suggestions']['add_note'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#value' => $this->t('Tick the terms to add as capsules, then save. They are added at the end, as searches for the term. To hide a term from these suggestions for good, dismiss it on the <a href=":url">Hero search suggestions</a> page.', [':url' => Url::fromRoute('meck_hero_search.suggestions')->toString()]),
    ];

    $site_host = $this->ga4Settings->siteHost();
    $form['scope'] = [
      '#type' => 'details',
      '#title' => $this->t('Search terms from'),
      '#open' => TRUE,
    ];
    $form['scope']['scope'] = [
      '#type' => 'radios',
      '#title' => $this->t('Suggest Google Analytics site searches from'),
      '#options' => [
        'all' => $this->t('All county sites'),
        'site' => $site_host !== ''
          ? $this->t("This site's address only (@host)", ['@host' => $site_host])
          : $this->t("This site's address only"),
        'list' => $this->t('These addresses'),
      ],
      '#default_value' => $this->ga4Settings->scope(),
      '#description' => $this->scopeNote(),
    ];
    // 1.7.1: the address Google Analytics knows this site by, when it is
    // opened on another one (the Cloud IDE, Stage, before the domain moves).
    $current = $this->ga4Settings->currentHost();
    $form['scope']['public_host'] = [
      '#type' => 'textfield',
      '#title' => $this->t("This site's public address"),
      '#default_value' => $this->ga4Settings->publicHost(),
      '#placeholder' => 'www.mecknc.gov',
      '#size' => 40,
      '#maxlength' => 253,
      '#description' => $current !== ''
        ? $this->t('The host name visitors use, as Google Analytics records it, for example www.mecknc.gov or parks.mecknc.gov. Leave empty to use the address this page is open on (@current).', ['@current' => $current])
        : $this->t('The host name visitors use, as Google Analytics records it, for example www.mecknc.gov or parks.mecknc.gov. Leave empty to use the address this page is open on.'),
      '#states' => ['visible' => [':input[name="scope"]' => ['value' => 'site']]],
    ];
    $form['scope']['hosts'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Addresses'),
      '#default_value' => implode("\n", $this->ga4Settings->hostList()),
      '#rows' => 4,
      '#description' => $this->t('One per line, for example parks.mecknc.gov. Up to @max.', ['@max' => Ga4Settings::MAX_HOSTS]),
      '#states' => ['visible' => [':input[name="scope"]' => ['value' => 'list']]],
    ];
    $form['scope']['refresh'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Refresh the suggestions now'),
      '#default_value' => FALSE,
      '#description' => $this->t('Otherwise they update with the nightly refresh.'),
      '#access' => $this->ga4Refresh->isConnected(),
    ];
    return parent::buildForm($form, $form_state);
  }

  /**
   * The status cell for one capsule row.
   */
  protected function statusCell(array $status): array {
    [$label, $note] = match ($status['state']) {
      'top' => [
        $this->t('Top search #@rank', ['@rank' => $status['rank']]),
        $this->formatPlural($status['count'], '1 search', '@count searches'),
      ],
      'dropped' => [
        $this->t('No longer a top search'),
        $this->t('Not in the top @n searches for the last @days days.', ['@n' => SitePills::TOP, '@days' => $this->ga4Settings->rangeDays()]),
      ],
      'link' => [$this->t('Link'), $this->t('Links are not searches, so they are not ranked.')],
      'nodata' => [$this->t('No search data yet'), ''],
      default => ['', ''],
    };
    if ((string) $label === '') {
      return ['#markup' => ''];
    }
    return [
      '#type' => 'container',
      'label' => [
        '#type' => 'html_tag',
        '#tag' => 'span',
        '#value' => $label,
        '#attributes' => ['class' => ['meck-search-status', 'meck-search-status--' . $status['state']]],
      ],
      'note' => [
        '#type' => 'html_tag',
        '#tag' => 'span',
        '#value' => $note,
        '#attributes' => ['class' => ['meck-search-status-note']],
        '#access' => (string) $note !== '',
      ],
    ];
  }

  /**
   * Live capsules from the table plus ticked suggestions.
   */
  protected function submittedPills(FormStateInterface $form_state): array {
    $pills = [];
    foreach ((array) $form_state->getValue('pills') as $row) {
      if (!is_array($row) || !empty($row['remove'])) {
        continue;
      }
      $label = trim((string) ($row['label'] ?? ''));
      $target = trim((string) ($row['target'] ?? ''));
      if ($label === '' && $target === '') {
        continue;
      }
      $target = $target !== '' ? $target : $label;
      $is_link = (bool) preg_match('~^(https://|/)~i', $target);
      $pills[] = [
        'label' => $label,
        'type' => $is_link ? 'link' : 'term',
        'term' => $is_link ? '' : $target,
        'link' => $is_link ? $target : '',
      ];
    }
    $top = $this->sitePills->top();
    foreach (array_filter((array) $form_state->getValue('add')) as $key) {
      if (isset($top[$key])) {
        $pills[] = HeroPills::termPill($top[$key]['term']);
      }
    }
    return $pills;
  }

  /**
   * The default note under "Search terms from".
   */
  protected function scopeNote(): string {
    $default = $this->ga4Settings->defaultScope() === 'all' ? $this->t('All county sites') : $this->t("This site's address only");
    return $this->ga4Settings->scopeSaved()
      ? (string) $this->t('Applies to the suggestions and top-search flags on this page and to the Hero search suggestions list on this site. SearchStax popular searches come from this site\'s SearchStax app and are not filtered by address.')
      : (string) $this->t('Not saved yet, so this site uses its default: @default. Applies to the suggestions and top-search flags on this page and to the Hero search suggestions list on this site.', ['@default' => $default]);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);
    $pills = $this->submittedPills($form_state);
    if (count($pills) > HeroSearchData::MAX_PILLS) {
      $form_state->setErrorByName('add', $this->t('Capsules: at most @max. Remove a capsule or add fewer suggestions.', ['@max' => HeroSearchData::MAX_PILLS]));
    }
    foreach ((array) $form_state->getValue('pills') as $i => $row) {
      if (!is_array($row) || !empty($row['remove'])) {
        continue;
      }
      $label = trim((string) ($row['label'] ?? ''));
      $target = trim((string) ($row['target'] ?? ''));
      if ($label === '' && $target !== '') {
        $form_state->setErrorByName("pills][$i][label", $this->t('Capsule @n: add the text visitors see.', ['@n' => $i + 1]));
      }
    }
    foreach (HeroSearchData::cleanPills($pills) as $pill) {
      foreach (HeroSearchData::pillErrors($pill) as $message) {
        $form_state->setErrorByName('pills', $message);
      }
    }
    $public = trim((string) $form_state->getValue('public_host'));
    if ($public !== '' && Ga4Settings::cleanHosts($public) === []) {
      $form_state->setErrorByName('public_host', $this->t("This site's public address: use a host name only, for example www.mecknc.gov."));
    }
    $typed = trim((string) $form_state->getValue('hosts'));
    $hosts = Ga4Settings::cleanHosts($typed);
    if ($form_state->getValue('scope') === 'list' && $hosts === []) {
      $form_state->setErrorByName('hosts', $this->t('These addresses: add at least one address, for example parks.mecknc.gov.'));
    }
    $lines = array_filter(array_map('trim', preg_split('/[\s,]+/', $typed)));
    if (count($lines) > count($hosts) && count($lines) <= Ga4Settings::MAX_HOSTS) {
      $form_state->setErrorByName('hosts', $this->t('These addresses: use host names only, for example parks.mecknc.gov.'));
    }
  }

  /**
   * Fetch now: re-ranks the Google Analytics top searches straight away.
   *
   * Uses the saved "Search terms from" addresses and the nightly range. The
   * capsules and other fields on the page are not saved.
   */
  public function fetchNow(array &$form, FormStateInterface $form_state): void {
    if (!$this->ga4Refresh->isConnected()) {
      $this->messenger()->addError($this->t('Google Analytics is not connected on this site, so nothing was fetched.'));
      return;
    }
    $days = $this->ga4Settings->rangeDays();
    $result = $this->ga4Refresh->run($days, 'manual');
    if ($result['ok']) {
      $this->messenger()->addStatus($this->t('Fetched: @n top searches for the last @days days. Tick the ones to add as capsules, then save.', ['@n' => $result['terms'], '@days' => $days]));
    }
    else {
      $this->messenger()->addError($this->t('Nothing was fetched: @m', ['@m' => $result['message']]));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $data = SitePills::normalize([
      'heading' => $form_state->getValue('heading'),
      'pills' => $this->submittedPills($form_state),
      'header' => (bool) $form_state->getValue('header'),
    ]);
    $this->config(SitePills::CONFIG)->setData($data)->save();

    $before = [$this->ga4Settings->scope(), $this->ga4Settings->hostList(), $this->ga4Settings->publicHost()];
    $this->ga4Settings->setScope((string) $form_state->getValue('scope'), Ga4Settings::cleanHosts((string) $form_state->getValue('hosts')));
    $this->ga4Settings->setPublicHost((string) $form_state->getValue('public_host'));
    $changed = $before !== [$this->ga4Settings->scope(), $this->ga4Settings->hostList(), $this->ga4Settings->publicHost()];

    if ($form_state->getValue('refresh')) {
      $days = $this->ga4Settings->rangeDays();
      $result = $this->ga4Refresh->run($days, 'manual');
      if ($result['ok']) {
        $this->messenger()->addStatus($this->t('Suggestions refreshed: @n terms for the last @days days.', ['@n' => $result['terms'], '@days' => $days]));
      }
      else {
        $this->messenger()->addError($this->t('The suggestions were not refreshed: @m', ['@m' => $result['message']]));
      }
    }
    elseif ($changed) {
      $this->messenger()->addStatus($this->t('"Search terms from" changed. Suggestions and top-search flags use the new addresses after the nightly refresh, or tick "Refresh the suggestions now" and save again.'));
    }
    parent::submitForm($form, $form_state);
  }

}
