<?php

declare(strict_types=1);

namespace Drupal\meck_hero_search\Plugin\Block;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Component\Utility\NestedArray;
use Drupal\Core\Flood\FloodInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Element;
use Drupal\Core\Form\SubformStateInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Render\ElementInfoManagerInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\meck_component_base\AltText;
use Drupal\meck_component_base\Element\MediaPicker;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\HowtoVideo;
use Drupal\meck_component_base\LinkField;
use Drupal\meck_hero_search\Ga4\Ga4Range;
use Drupal\meck_hero_search\Ga4\Ga4Refresh;
use Drupal\meck_hero_search\Ga4\Ga4Settings;
use Drupal\meck_hero_search\HeroColors;
use Drupal\meck_hero_search\HeroPills;
use Drupal\meck_hero_search\HeroSearchData;
use Drupal\meck_hero_search\HeroSearchMedia;
use Drupal\meck_hero_search\HeroSearchRenderer;
use Drupal\meck_hero_search\Suggestion\Source\SearchStaxPopularSource;
use Drupal\meck_hero_search\Suggestion\SuggestionSources;
use Drupal\meck_hero_search\Suggestion\SuggestionStore;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Hero search: one Layout Builder component for the home page hero.
 *
 * By default ("Pick pills by hand", "My order") the pills are only what an
 * editor saved in this form, in the saved order; the "Suggested pills" list
 * comes from the site-wide suggestion store and a suggestion becomes a pill
 * only when the editor ticks "Approve" and saves.
 *
 * Since 1.2.0 the editor may opt in to "Most popular first" (the saved
 * pills re-sorted nightly by searches) or "Top N automatic" (the N most
 * searched terms, no approval; dismissed terms never). See HeroPills.
 *
 * Since 1.4.0 "Suggested pills" has two labeled lists, each term with its
 * own source's view count: "Google Analytics (GA4) top searches" (always
 * shown, as before) and "SearchStax popular searches" (only when Search
 * suggest's popular-search list is available; otherwise one plain note).
 * A term in both lists is one pill: ticked in either = approved.
 */
#[Block(
  id: 'meck_hero_search',
  admin_label: new TranslatableMarkup('Hero search'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
class HeroSearchBlock extends BlockBase implements ContainerFactoryPluginInterface {

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected SuggestionStore $suggestionStore,
    protected SuggestionSources $suggestionSources,
    protected ElementInfoManagerInterface $elementInfo,
    MessengerInterface $messenger,
    protected Ga4Settings $ga4Settings,
    protected Ga4Refresh $ga4Refresh,
    protected FloodInterface $flood,
    protected AccountInterface $currentUser,
    protected TimeInterface $time,
    protected ?SearchStaxPopularSource $searchStax = NULL,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->setMessenger($messenger);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('meck_hero_search.suggestion_store'),
      $container->get('meck_hero_search.suggestion_sources'),
      $container->get('element_info'),
      $container->get('messenger'),
      $container->get('meck_hero_search.ga4_settings'),
      $container->get('meck_hero_search.ga4_refresh'),
      $container->get('flood'),
      $container->get('current_user'),
      $container->get('datetime.time'),
      $container->get('meck_hero_search.source.searchstax'),
    );
  }

  /**
   * Re-ranks from the block form allowed per editor per hour.
   */
  public const RERANK_LIMIT = 10;

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'label_display' => '0',
      'data' => HeroSearchData::defaults(),
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildConfigurationForm($form, $form_state);
    Heading::adminLabelField($form);
    return $form;
  }

  /**
   * The normalized saved settings.
   */
  protected function data(): array {
    return HeroSearchData::normalize((array) ($this->configuration['data'] ?? []));
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $d = $this->data();
    $form['#attached']['library'][] = 'meck_hero_search/builder';
    $form['#attributes']['class'][] = 'mhs-builder';
    HowtoVideo::addToForm($form, 'meck_hero_search', $this->t('Hero search'));

    $levels = Heading::levelOptions();
    $form['text'] = [
      '#type' => 'details',
      '#title' => $this->t('Heading and intro'),
      '#open' => TRUE,
      '#attributes' => ['class' => ['mhs-builder__section']],
    ];
    $form['text']['heading'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Heading'),
      '#default_value' => $d['heading'],
      '#required' => TRUE,
      '#maxlength' => 120,
    ];
    $form['text']['heading_level'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading level'),
      '#options' => $levels,
      '#default_value' => $d['heading_level'],
      '#description' => $this->t('H1 when this hero is the top of the page (the home page). Use H2 when the page already has an H1.'),
    ];
    $form['text']['heading_display'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading style'),
      '#options' => HeroSearchData::displayOptions('heading_display'),
      '#default_value' => $d['heading_display'],
      '#description' => $this->t('How big the heading looks. It does not change the heading level.'),
    ];
    $form['text']['intro'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Intro line (optional)'),
      '#default_value' => $d['intro'],
      '#rows' => 2,
      '#maxlength' => 300,
    ];

    $form['search'] = [
      '#type' => 'details',
      '#title' => $this->t('Search box'),
      '#open' => TRUE,
      '#attributes' => ['class' => ['mhs-builder__section']],
    ];
    $form['search']['search_label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Search box label'),
      '#default_value' => $d['search_label'],
      '#required' => TRUE,
      '#maxlength' => 80,
      '#description' => $this->t('Shown above the box and read by screen readers. Default: "Search mecknc.gov".'),
    ];
    $form['search']['search_placeholder'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Placeholder (example text inside the box)'),
      '#default_value' => $d['search_placeholder'],
      '#maxlength' => 100,
      '#description' => $this->t('A hint only; it disappears when people type. Leave empty for none.'),
    ];
    $form['search']['search_button'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Button text'),
      '#default_value' => $d['search_button'],
      '#required' => TRUE,
      '#maxlength' => 30,
    ];
    $form['search']['search_path'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Search results page'),
      '#default_value' => $d['search_path'],
      '#required' => TRUE,
      '#maxlength' => 255,
      '#description' => $this->t('Where the search goes. Default: /search (the site search results page). A site path starting with /, or a full https:// address.'),
    ];
    $form['search']['search_param'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Search parameter name'),
      '#default_value' => $d['search_param'],
      '#required' => TRUE,
      '#maxlength' => 64,
      '#description' => $this->t('The name the results page reads the words from. Default: keyword (/search?keyword=pay%20taxes).'),
    ];

    $this->pillsForm($form, $form_state, $d);

    // 1.5.0: with site-wide capsules on, the block's own pill settings hide.

    foreach (Element::children($form['popular']) as $child) {

      if ($child !== 'pills_site') {

        $form['popular'][$child]['#states']['invisible'][':input[name="settings[popular][pills_site]"]'] = ['checked' => TRUE];

      }

    }
    $this->designForm($form, $form_state, $d);
    $this->colorsForm($form, $d);
    $this->cardForm($form, $form_state, $d);
    return $form;
  }

  /**
   * Popular searches: heading, the live pills, and suggestions to approve.
   */
  protected function pillsForm(array &$form, FormStateInterface $form_state, array $d): void {
    $form['popular'] = [
      '#type' => 'details',
      '#title' => $this->t('Popular searches'),
      '#open' => TRUE,
      '#attributes' => ['class' => ['mhs-builder__section', 'mhs-popular']],
    ];
    $form['popular']['pills_site'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Use site-wide Meck Search capsules'),
      '#default_value' => $d['pills_site'],
      '#description' => $this->t('Show the capsules and heading set on <a href=":url">Appearance > Meck Search</a>, the same ones as the header search. Turn off to pick this block\'s own pills.', [':url' => Url::fromRoute('meck_hero_search.site_pills')->toString()]),
      '#weight' => -100,
    ];
    $form['popular']['pills_heading'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Popular searches heading'),
      '#default_value' => $d['pills_heading'],
      '#maxlength' => 60,
      '#description' => $this->t('Default: "Popular searches". Leave empty to hide it (screen readers still hear "Popular searches").'),
    ];
    $form['popular']['pills_heading_level'] = [
      '#type' => 'select',
      '#title' => $this->t('Popular searches heading level'),
      '#options' => Heading::levelOptions(),
      '#default_value' => $d['pills_heading_level'],
      '#description' => $this->t('Default H2. It should be one level below the main heading or lower.'),
    ];
    $form['popular']['pills_heading_display'] = [
      '#type' => 'select',
      '#title' => $this->t('Popular searches heading style'),
      '#options' => HeroSearchData::displayOptions('pills_heading_display'),
      '#default_value' => $d['pills_heading_display'],
      '#description' => $this->t('How big the heading looks. It does not change the heading level.'),
    ];
    $this->orderForm($form, $form_state, $d);
    $form['popular']['pills'] = [
      '#type' => 'table',
      '#caption' => $d['pills_source'] === 'auto'
        ? $this->t('Hand-picked pills (up to @n). Not shown while "Top N automatic" is on; kept for when you switch back.', ['@n' => HeroSearchData::MAX_PILLS])
        : $this->t('Pills shown on the page (up to @n). Only these are live. Drag or use the weights to reorder ("My order"); clear a row or tick Remove to take a pill off.', ['@n' => HeroSearchData::MAX_PILLS]),
      '#header' => [
        $this->t('Pill text'),
        $this->t('Goes to'),
        $this->t('Search term'),
        $this->t('Or link'),
        $this->t('Remove'),
        $this->t('Order'),
      ],
      '#tabledrag' => [[
        'action' => 'order',
        'relationship' => 'sibling',
        'group' => 'mhs-pill-weight',
      ],
      ],
      '#attributes' => ['class' => ['mhs-pills']],
    ];
    $rows = array_pad($d['pills'], HeroSearchData::MAX_PILLS, [
      'label' => '',
      'type' => 'term',
      'term' => '',
      'link' => '',
    ]);
    // 1.4.1: the narrow Layout Builder tray shows each row as a stacked card
    // (css/builder.css), so each control shows its own label instead of
    // relying on the column headers. Names and values are unchanged.
    foreach ($rows as $i => $pill) {
      $n = $i + 1;
      $row = &$form['popular']['pills'][$i];
      $row['#attributes']['class'][] = 'draggable';
      $row['#weight'] = $i;
      $row['label'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Pill @n text', ['@n' => $n]),
        '#title_display' => 'before',
        '#default_value' => $pill['label'],
        '#size' => 16,
        '#maxlength' => 80,
      ];
      $row['type'] = [
        '#type' => 'select',
        '#title' => $this->t('Pill @n goes to', ['@n' => $n]),
        '#title_display' => 'before',
        '#options' => ['term' => $this->t('Search results'), 'link' => $this->t('A page or link')],
        '#default_value' => $pill['type'],
      ];
      $row['term'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Pill @n search term', ['@n' => $n]),
        '#title_display' => 'before',
        '#default_value' => $pill['term'],
        '#size' => 16,
        '#maxlength' => 100,
      ];
      $row['link'] = LinkField::element([
        '#title' => $this->t('Pill @n link', ['@n' => $n]),
        '#title_display' => 'before',
        '#size' => 18,
        '#description' => '',
      ], $pill['link']);
      $row['remove'] = [
        '#type' => 'checkbox',
        '#title' => $this->t('Remove pill @n', ['@n' => $n]),
        '#title_display' => 'after',
      ];
      $row['weight'] = [
        '#type' => 'weight',
        '#title' => $this->t('Order of pill @n', ['@n' => $n]),
        '#title_display' => 'before',
        '#default_value' => $i,
        '#delta' => HeroSearchData::MAX_PILLS,
        '#attributes' => ['class' => ['mhs-pill-weight']],
      ];
      unset($row);
    }

    // Suggested pills: never shown on the page until approved here.
    $taken = [];
    foreach ($d['pills'] as $pill) {
      $taken[SuggestionStore::key($pill['term'] !== '' ? $pill['term'] : $pill['label'])] = TRUE;
    }
    $days = $this->formDays($form_state, $d);
    $lists = $this->suggestionLists($taken, $days);
    $waiting = count($lists['ga4'] + $lists['searchstax']);
    $form['popular']['suggested'] = [
      '#prefix' => '<div id="mhs-suggested-wrap">',
      '#suffix' => '</div>',
      '#type' => 'details',
      '#title' => $this->t('Suggested pills (@n waiting for approval)', ['@n' => $waiting]),
      '#open' => $waiting > 0,
      '#attributes' => ['class' => ['mhs-suggested']],
      'note' => [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => $this->t('Suggestions come from top site searches. They are <strong>not on the page</strong>. Tick Approve to add one as a pill (a search for that term) when you save; you can edit, reorder or remove it afterwards. Tick Dismiss to stop suggesting it. A term in both lists is one pill.'),
      ],
    ];
    $groups = [
      'ga4' => $this->t('Google Analytics (GA4) top searches'),
      'searchstax' => $this->t('SearchStax popular searches'),
    ];
    foreach ($groups as $group => $legend) {
      $form['popular']['suggested'][$group] = [
        '#type' => 'fieldset',
        '#title' => $legend,
        '#attributes' => ['class' => ['mhs-suggested-list', 'mhs-suggested-list--' . $group]],
      ];
      $options = $lists[$group];
      if ($group === 'searchstax' && !$this->searchStaxListAvailable()) {
        $form['popular']['suggested'][$group]['unavailable'] = [
          '#type' => 'html_tag',
          '#tag' => 'p',
          '#value' => $this->t('SearchStax popular searches are unavailable right now.'),
        ];
        continue;
      }
      if ($options === []) {
        $form['popular']['suggested'][$group]['empty'] = [
          '#type' => 'html_tag',
          '#tag' => 'p',
          '#value' => $group === 'searchstax' || $this->suggestionSources->anyAvailable()
            ? $this->t('No suggestions are waiting.')
            : $this->t('No suggestions are waiting. No search-data source is connected yet; a site manager can import top searches on the Hero search suggestions page.'),
        ];
        continue;
      }
      $form['popular']['suggested'][$group]['approve'] = [
        '#type' => 'checkboxes',
        '#title' => $this->t('Approve (adds the pill)'),
        '#options' => $options,
      ];
      $form['popular']['suggested'][$group]['dismiss'] = [
        '#type' => 'checkboxes',
        '#title' => $this->t('Dismiss (stop suggesting it)'),
        '#options' => $options,
      ];
    }
  }

  /**
   * TRUE when the SearchStax list can be shown (Search suggest, fetch ok).
   */
  protected function searchStaxListAvailable(): bool {
    return $this->searchStax !== NULL && $this->searchStax->listAvailable();
  }

  /**
   * The SearchStax terms by suggestion key (empty when unavailable).
   *
   * @return array<string, array{term: string, count: int}>
   *   Rows keyed by SuggestionStore::key().
   */
  protected function searchStaxRows(): array {
    $out = [];
    foreach ($this->searchStaxListAvailable() ? $this->searchStax->terms() : [] as $row) {
      $term = trim((string) ($row['term'] ?? ''));
      if ($term !== '' && mb_strlen($term) <= 100) {
        $out[SuggestionStore::key($term)] ??= ['term' => $term, 'count' => max(0, (int) ($row['count'] ?? 0))];
      }
    }
    // 1.7.2: most viewed first (then A to Z), as the form promises; the
    // source's own order is not.
    uasort($out, static fn(array $a, array $b): int => [$b['count'], mb_strtolower($a['term'])] <=> [$a['count'], mb_strtolower($b['term'])]);
    return $out;
  }

  /**
   * The two lists of the block form: key => checkbox label.
   *
   * GA4: pending suggestion-store rows (GA4 and imports, as in 1.3.2), most
   * searched first for $days. SearchStax: Search suggest's own list, most
   * viewed first, without terms dismissed here. Terms that are already
   * pills are left out of both.
   *
   * @return array{ga4: array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>, searchstax: array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>}
   *   Options per list.
   */
  protected function suggestionLists(array $taken, int $days): array {
    $pending = array_filter($this->suggestionStore->pending(), static fn(array $r): bool => ($r['source'] ?? '') !== 'searchstax');
    uasort($pending, static fn(array $a, array $b): int => SuggestionStore::countFor($b, $days) <=> SuggestionStore::countFor($a, $days));
    $lists = ['ga4' => [], 'searchstax' => []];
    foreach ($pending as $key => $row) {
      if (!isset($taken[$key])) {
        $lists['ga4'][$key] = $this->countLabel((string) $row['term'], SuggestionStore::countFor($row, $days));
      }
    }
    $all = $this->suggestionStore->all();
    foreach ($this->searchStaxRows() as $key => $row) {
      if (!isset($taken[$key]) && ($all[$key]['status'] ?? '') !== 'dismissed') {
        $lists['searchstax'][$key] = $this->countLabel($row['term'], $row['count']);
      }
    }
    return $lists;
  }

  /**
   * "permits (1,234)", read as "permits (1,234 views)" by screen readers.
   */
  protected function countLabel(string $term, int $count): TranslatableMarkup {
    return $this->t('@term (@count<span class="visually-hidden"> views</span>)', [
      '@term' => $term,
      '@count' => static::number($count),
    ]);
  }

  /**
   * A whole number with the site locale's thousands separator.
   */
  public static function number(int $n): string {
    if (class_exists(\NumberFormatter::class)) {
      $langcode = \Drupal::languageManager()->getDefaultLanguage()->getId();
      $formatter = new \NumberFormatter($langcode, \NumberFormatter::DECIMAL);
      $formatter->setAttribute(\NumberFormatter::FRACTION_DIGITS, 0);
      $out = $formatter->format($n);
      if (is_string($out) && $out !== '') {
        return $out;
      }
    }
    return number_format($n);
  }

  /**
   * The range the form shows counts for: just re-ranked, typed or saved.
   */
  protected function formDays(FormStateInterface $form_state, array $d): int {
    $ranked = $form_state->get('mhs_rerank');
    if (is_array($ranked) && Ga4Range::valid($ranked['days'] ?? NULL)) {
      return (int) $ranked['days'];
    }
    return HeroPills::days($d, $this->ga4Settings->rangeDays());
  }

  /**
   * Which pills, their order, the time range and Re-rank (1.2.0).
   */
  protected function orderForm(array &$form, FormStateInterface $form_state, array $d): void {
    $default = $this->ga4Settings->rangeDays();
    $form['popular']['pills_source'] = [
      '#type' => 'radios',
      '#title' => $this->t('Which pills to show'),
      '#options' => [
        'manual' => $this->t('Pick pills by hand (default): only the pills in the table below'),
        'auto' => $this->t('Top N automatic: the most searched terms, refreshed nightly, no approval needed'),
      ],
      '#default_value' => $d['pills_source'],
      '#attributes' => ['data-mhs-source' => ''],
      '#description' => $this->t('Top N automatic never shows a dismissed suggestion, a term with no searches in the time range, or a term that looks like personal data (an e-mail address or a long number).'),
    ];
    $form['popular']['auto_count'] = [
      '#type' => 'select',
      '#title' => $this->t('Number of automatic pills (N)'),
      '#options' => array_combine(range(HeroSearchData::AUTO_MIN, HeroSearchData::AUTO_MAX), range(HeroSearchData::AUTO_MIN, HeroSearchData::AUTO_MAX)),
      '#default_value' => (int) $d['auto_count'],
      '#description' => $this->t('@min to @max. Default @n.', [
        '@min' => HeroSearchData::AUTO_MIN,
        '@max' => HeroSearchData::AUTO_MAX,
        '@n' => HeroSearchData::AUTO_DEFAULT,
      ]),
      '#states' => ['visible' => [':input[data-mhs-source]' => ['value' => 'auto']]],
    ];
    $form['popular']['pills_sort'] = [
      '#type' => 'radios',
      '#title' => $this->t('Sort pills'),
      '#options' => [
        'manual' => $this->t('My order (default): the order you set in the table below'),
        'popular' => $this->t('Most popular first: re-sorted every night by searches in the time range'),
      ],
      '#default_value' => $d['pills_sort'],
      '#description' => $this->t('Most popular first only changes the order on the page. Your saved order is kept; pills with no search data stay in your order after the others.'),
      '#states' => ['visible' => [':input[data-mhs-source]' => ['value' => 'manual']]],
    ];

    $days = $d['range_days'] !== '' ? (int) $d['range_days'] : 0;
    $form['popular']['range'] = [
      '#type' => 'details',
      '#title' => $this->t('Time range for search counts'),
      '#open' => $d['pills_source'] === 'auto' || $d['pills_sort'] === 'popular' || $days > 0,
      '#attributes' => ['class' => ['mhs-range']],
    ];
    $r = &$form['popular']['range'];
    $r['range_choice'] = [
      '#type' => 'radios',
      '#title' => $this->t('Count searches from the last'),
      '#options' => [
        'default' => $this->t('Site default (@d days)', ['@d' => $default]),
        '7' => $this->t('7 days'),
        '30' => $this->t('30 days'),
        '90' => $this->t('90 days'),
        '365' => $this->t('365 days'),
        'custom' => $this->t('Custom number of days'),
      ],
      '#default_value' => $days > 0 ? Ga4Range::choice($days) : 'default',
      '#attributes' => ['data-mhs-range' => ''],
      '#description' => $this->t('Used by "Most popular first", "Top N automatic" and the search counts in Suggested pills. Saved with the block and refreshed nightly.'),
    ];
    $r['range_custom'] = [
      '#type' => 'number',
      '#title' => $this->t('Custom number of days (@min to @max)', ['@min' => Ga4Range::MIN, '@max' => Ga4Range::MAX]),
      '#min' => Ga4Range::MIN,
      '#max' => Ga4Range::MAX,
      '#step' => 1,
      '#size' => 5,
      '#default_value' => $days > 0 && Ga4Range::choice($days) === 'custom' ? $days : NULL,
      '#states' => ['visible' => [':input[data-mhs-range]' => ['value' => 'custom']]],
    ];
    $connected = $this->ga4Refresh->isConnected();
    $admin = Url::fromRoute('meck_hero_search.suggestions');
    $args = ['@page' => 'Hero search suggestions'];
    if ($admin->access($this->currentUser)) {
      $args = ['@page' => 'Hero search suggestions', ':url' => $admin->toString()];
      $status = $connected
        ? $this->t('Google Analytics: connected. The key is managed only on the <a href=":url">@page</a> page.', $args)
        : $this->t('Google Analytics: not connected. Connect it on the <a href=":url">@page</a> page.', $args);
    }
    else {
      $status = $connected
        ? $this->t('Google Analytics: connected (managed by a site manager on the @page page).', $args)
        : $this->t('Google Analytics: not connected. A site manager connects it on the @page page.', $args);
    }
    $r['status'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#attributes' => ['class' => ['mhs-ga4-status']],
      '#value' => $status,
    ];
    $r['rerank'] = [
      '#type' => 'submit',
      '#value' => $this->t('Re-rank suggestions for this range'),
      '#name' => 'mhs_rerank',
      '#submit' => [[$this, 'rerankSubmit']],
      '#limit_validation_errors' => [],
      '#ajax' => [
        'callback' => [$this, 'rerankAjax'],
        'progress' => ['type' => 'throbber', 'message' => $this->t('Asking Google Analytics...')],
      ],
      '#attributes' => ['class' => ['mhs-rerank']],
    ];
    $result = $form_state->get('mhs_rerank');
    $r['result'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#attributes' => [
        'id' => 'mhs-rerank-result',
        'class' => ['mhs-rerank-result'],
        'role' => 'status',
      ],
      '#value' => is_array($result) ? $result['text'] : '',
    ];
    if ($d['pills_source'] === 'auto' && !is_array($result)) {
      $top = array_column($this->suggestionStore->top(HeroPills::days($d, $default), (int) $d['auto_count']), 'term');
      $r['result']['#value'] = $top !== []
        ? $this->t('Showing now (Top @n): @list.', ['@n' => $d['auto_count'], '@list' => implode(', ', $top)])
        : $this->t('No search counts for this range yet, so no automatic pills show. Re-rank, or wait for the nightly refresh.');
    }
  }

  /**
   * Re-rank button: a live Google Analytics query for the chosen range.
   *
   * Changes suggestion counts only (never the saved pills or the key).
   */
  public function rerankSubmit(array &$form, FormStateInterface $form_state): void {
    $form_state->setRebuild();
    $parents = $form_state->getTriggeringElement()['#parents'] ?? [];
    array_pop($parents);
    $input = (array) NestedArray::getValue($form_state->getUserInput(), $parents);
    $choice = (string) ($input['range_choice'] ?? 'default');
    $days = in_array($choice, ['', 'default'], TRUE) ? $this->ga4Settings->rangeDays() : Ga4Range::fromChoice($choice, $input['range_custom'] ?? NULL);
    if ($days === NULL) {
      $form_state->set('mhs_rerank', ['days' => NULL, 'text' => $this->t('Time range: enter a whole number of days from @min to @max.', [
        '@min' => Ga4Range::MIN,
        '@max' => Ga4Range::MAX,
      ])]);
      return;
    }
    $id = 'meck_hero_search.block_rerank';
    $who = 'user:' . $this->currentUser->id();
    if (!$this->flood->isAllowed($id, self::RERANK_LIMIT, 3600, $who)) {
      $form_state->set('mhs_rerank', [
        'days' => NULL,
        'text' => $this->t('Re-rank limit reached (@n an hour). Try again later; the nightly refresh still runs.', ['@n' => self::RERANK_LIMIT]),
      ]);
      return;
    }
    $this->flood->register($id, 3600, $who);
    $result = $this->ga4Refresh->run($days, 'block');
    if ($result['ok']) {
      $text = $this->t('Re-ranked: last @d days (@from to @to), @t terms from Google Analytics. Suggested pills below show the new counts; save the block to keep this range.', [
        '@d' => $result['days'],
        '@from' => Ga4Range::label($result['from']),
        '@to' => Ga4Range::label($result['to']),
        '@t' => $result['terms'],
      ]);
    }
    else {
      $text = $this->t('Not re-ranked. @m', ['@m' => $result['message']]);
    }
    $form_state->set('mhs_rerank', ['days' => $result['ok'] ? $days : NULL, 'text' => $text]);
  }

  /**
   * AJAX: the new result line and the re-counted Suggested pills.
   */
  public function rerankAjax(array &$form, FormStateInterface $form_state): AjaxResponse {
    $parents = $form_state->getTriggeringElement()['#array_parents'] ?? [];
    $range = NestedArray::getValue($form, array_slice($parents, 0, -1));
    $popular = NestedArray::getValue($form, array_slice($parents, 0, -2));
    $response = new AjaxResponse();
    $response->addCommand(new ReplaceCommand('#mhs-rerank-result', $range['result'] ?? []));
    $response->addCommand(new ReplaceCommand('#mhs-suggested-wrap', $popular['suggested'] ?? []));
    return $response;
  }

  /**
   * Background, pill and button colors (palette pickers).
   */
  protected function colorsForm(array &$form, array $d): void {
    $form['colors'] = [
      '#type' => 'details',
      '#title' => $this->t('Colors'),
      '#open' => FALSE,
      '#attributes' => ['class' => ['mhs-builder__section']],
      'help' => [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => $this->t('MeckNC Colors only. Text is white or black, whichever is readable. A combination under the WCAG AA contrast minimum (4.5:1 for text; 3:1 for the pills against the background and the button against the search bar) cannot be saved.'),
      ],
    ];
    $classic = ['visible' => [':input[name="settings[design][design]"]' => ['value' => 'classic']]];
    $photo = ['visible' => [':input[name="settings[design][design]"]' => ['value' => 'photo']]];
    $form['colors']['bg_color'] = $this->picker($this->t('Background'), $d['bg_color'], TRUE, $this->t('Warm neutral #EFEEED (default: brand guide 10% Dark Grey backdrop)'));
    $form['colors']['bg_color']['#states'] = $classic;
    $form['colors']['pill_color'] = $this->picker($this->t('Popular searches capsules'), $d['pill_color'], FALSE);
    $form['colors']['pill_color']['#description'] = $this->t('The capsule fill. Its text is white or black, whichever is readable.');
    $form['colors']['button_color'] = $this->picker($this->t('Search button'), $d['button_color'], FALSE);

    // 1.6.1: the bar under the heading, as on the other homepage sections.
    $form['colors']['accent_color'] = $this->picker($this->t('Accent bar under the heading'), $d['accent_color'], FALSE, NULL, HeroColors::designRefs(FALSE));
    $form['colors']['accent_color']['#description'] = $this->t('Photo design only. Decorative.');
    $form['colors']['accent_color']['#states'] = $photo;

    // 1.6.0 photo design gradients.
    $form['colors']['tint'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Photo tint (gradient over the photo)'),
      '#states' => $photo,
    ];
    $form['colors']['tint']['tint_start'] = $this->picker($this->t('Tint color'), $d['tint_start'], FALSE, NULL, HeroColors::designRefs(TRUE));
    $form['colors']['tint']['tint_start']['#description'] = $this->t('Under the heading, search and capsules. Only colors dark enough for white text over any photo are offered.');
    $form['colors']['tint']['tint_end'] = $this->picker($this->t('Tint fade color'), $d['tint_end'], FALSE, NULL, HeroColors::designRefs(FALSE));
    $form['colors']['tint']['tint_end']['#description'] = $this->t('The tint fades to this color toward the right edge on wide screens (behind the card) and at the bottom on phones. No text sits on it.');
    $form['colors']['wave'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Wave (curved edge)'),
      '#states' => $photo,
    ];
    $form['colors']['wave']['wave_start'] = $this->picker($this->t('Wave color'), $d['wave_start'], FALSE, NULL, HeroColors::designRefs(FALSE));
    $form['colors']['wave']['wave_start']['#description'] = $this->t('The band\'s color on the left.');
    $form['colors']['wave']['wave_end'] = $this->picker($this->t('Wave fade color'), $d['wave_end'], FALSE, NULL, HeroColors::designRefs(FALSE));
    $form['colors']['wave']['wave_end']['#description'] = $this->t('The band fades to this color on the right.');
    $form['colors']['wave']['wave_base'] = $this->picker($this->t('Color under the wave'), $d['wave_base'], FALSE, NULL, HeroColors::designRefs(FALSE));
    $form['colors']['wave']['wave_base']['#description'] = $this->t('Match the section below the hero (white on most pages). On phones the feature card sits on this color.');
  }

  /**
   * 1.6.0: design, background photo, its focus and the wave.
   */
  protected function designForm(array &$form, FormStateInterface $form_state, array $d): void {
    $form['design'] = [
      '#type' => 'details',
      '#title' => $this->t('Design and background photo'),
      '#open' => TRUE,
      '#attributes' => ['class' => ['mhs-builder__section']],
    ];
    $form['design']['design'] = [
      '#type' => 'radios',
      '#title' => $this->t('Design'),
      '#options' => [
        'photo' => $this->t('Photo: full-width photo with a color tint and a curved edge, white text'),
        'classic' => $this->t('Classic: flat background color, dark text'),
      ],
      '#default_value' => $d['design'],
    ];
    $photo = ['visible' => [':input[name="settings[design][design]"]' => ['value' => 'photo']]];

    // The picker's current value while editing (as the card image does).
    $complete = $form_state instanceof SubformStateInterface ? $form_state->getCompleteFormState() : $form_state;
    $input = $complete->getUserInput();
    $path = ['design', 'bg_media', 'target_id'];
    $raw = NestedArray::getValue($input, array_merge(['settings'], $path)) ?? NestedArray::getValue($input, $path);
    if (is_string($raw)) {
      $media_id = preg_match('/(\d+)$/', $raw, $m) ? $m[1] : '';
    }
    else {
      $saved = $d['bg_media'] !== '' ? HeroSearchMedia::loadByUuid($d['bg_media']) : NULL;
      $media_id = $saved ? (string) $saved->id() : '';
    }
    $bundles = HeroSearchMedia::imageBundles();
    if (MediaPicker::available()) {
      $form['design']['bg_media'] = [
        '#type' => 'meck_media_picker',
        '#title' => $this->t('Background photo (optional)'),
        '#allowed_bundles' => $bundles,
        '#media_kind' => 'image',
        '#dam_default' => TRUE,
        '#default_value' => $media_id !== '' ? (int) $media_id : NULL,
        '#description' => $this->t('@how Decorative: screen readers skip it. Use a wide photo at least 1920 pixels across; the tint keeps the text readable. Without a photo the hero is the tint color.', ['@how' => MediaPicker::chooseHelp($bundles, TRUE)]),
        '#states' => $photo,
      ];
    }
    else {
      // The picker is missing: keep the saved photo rather than drop it.
      $form['design']['bg_media'] = ['#type' => 'value', '#value' => $d['bg_media']];
    }
    $form['design']['bg_focus'] = [
      '#type' => 'select',
      '#title' => $this->t('Keep in view when the photo is cropped'),
      '#options' => [
        'center' => $this->t('Center'),
        'left' => $this->t('Left side'),
        'right' => $this->t('Right side'),
        'top' => $this->t('Top'),
        'bottom' => $this->t('Bottom'),
      ],
      '#default_value' => $d['bg_focus'],
      '#description' => $this->t('Phones show a narrow slice of the photo.'),
      '#states' => $photo,
    ];
    $form['design']['wave'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Curved edge (wave) at the bottom'),
      '#default_value' => $d['wave'],
      '#states' => $photo,
    ];
  }

  /**
   * The background photo's UUID from the submitted picker value ('' if none).
   */
  protected function submittedBgMedia(FormStateInterface $form_state): string {
    $value = $form_state->getValue(['design', 'bg_media']);
    if (is_array($value)) {
      $value = $value['target_id'] ?? '';
    }
    $value = trim((string) $value);
    if (preg_match(HeroSearchData::UUID_PATTERN, $value)) {
      // The fallback value element: the saved UUID.
      return $value;
    }
    if (!preg_match('/(\d+)$/', $value, $m)) {
      return '';
    }
    $media = HeroSearchMedia::loadMedia($m[1]);
    return $media ? (string) $media->uuid() : '';
  }

  /**
   * A palette picker (or a select when meck_colors' picker is missing).
   */
  protected function picker(TranslatableMarkup $title, string $value, bool $background, ?TranslatableMarkup $empty = NULL, ?array $refs = NULL): array {
    $refs ??= HeroColors::refs($background);
    if ($this->elementInfo->getInfo('meck_color_picker')) {
      return [
        '#type' => 'meck_color_picker',
        '#title' => $title,
        '#default_value' => $value,
        '#refs' => $refs,
        '#shades' => FALSE,
        '#empty_option' => $empty ?? FALSE,
        '#attributes' => ['class' => ['meck-component-color']],
      ];
    }
    $options = $empty ? ['' => $empty] : [];
    foreach ($refs as $ref) {
      $options[$ref] = HeroColors::label($ref) . ' (' . strtoupper((string) HeroColors::hex($ref)) . ')';
    }
    return ['#type' => 'select', '#title' => $title, '#options' => $options, '#default_value' => $value];
  }

  /**
   * The optional right-hand feature card.
   */
  protected function cardForm(array &$form, FormStateInterface $form_state, array $d): void {
    $form['card'] = [
      '#type' => 'details',
      '#title' => $this->t('Feature card (right side)'),
      '#open' => $d['card_enabled'],
      '#attributes' => ['class' => ['mhs-builder__section', 'mhs-card']],
    ];
    $form['card']['card_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show a feature card'),
      '#default_value' => $d['card_enabled'],
      '#description' => $this->t('A card beside the search on wide screens, under it on phones. Use it for one timely item, like a deadline.'),
      '#attributes' => ['data-mhs-card-toggle' => 'on'],
      '#wrapper_attributes' => ['class' => ['mhs-card-toggle']],
    ];
    $visible = ['visible' => [':input[data-mhs-card-toggle="on"]' => ['checked' => TRUE]]];
    $form['card']['fields'] = ['#type' => 'container', '#states' => $visible];
    $f = &$form['card']['fields'];

    // Media: the shared picker; current value from the form while editing.
    // Block forms get a SubformState whose values are not ready while the
    // form is built, so read the raw input from the complete form state.
    $complete = $form_state instanceof SubformStateInterface ? $form_state->getCompleteFormState() : $form_state;
    $input = $complete->getUserInput();
    $path = ['card', 'fields', 'card_media', 'target_id'];
    $raw = NestedArray::getValue($input, array_merge(['settings'], $path)) ?? NestedArray::getValue($input, $path);
    $media_id = is_string($raw) ? (preg_match('/(\d+)$/', $raw, $m) ? $m[1] : '') : $d['card_media'];
    $media = $media_id !== '' ? HeroSearchMedia::loadMedia($media_id) : NULL;
    $f['card_media'] = [
      '#type' => MediaPicker::available() ? 'meck_media_picker' : 'textfield',
      '#title' => $this->t('Image'),
      '#allowed_bundles' => HeroSearchMedia::imageBundles(),
      '#media_kind' => 'image',
      // 1.3.2: the DAM image picker (meck_component_base 1.5.7): opens on the
      // Acquia DAM tab; DAM only on a site that has Acquia DAM.
      '#dam_default' => TRUE,
      '#default_value' => $media_id !== '' ? (int) $media_id : NULL,
      '#description' => $this->t('@how It is shown 16:9.', ['@how' => MediaPicker::chooseHelp(HeroSearchMedia::imageBundles(), TRUE)]),
    ];
    if (!MediaPicker::available()) {
      $f['card_media']['#default_value'] = $media_id;
      $f['card_media']['#title'] = $this->t('Image (media ID)');
    }
    $media_alt = $media ? AltText::mediaAlt($media) : '';
    $f += AltText::elements('card_alt_mode', 'card_alt_text', $d['card_alt_mode'], $d['card_alt_text'], $media_alt, [
      'modes' => [AltText::MEDIA, AltText::CUSTOM],
      'picked' => $media !== NULL,
      'id' => 'mhs-card-alt',
      'help' => $this->t('Required for the image: what a screen reader says for it.'),
    ]);
    $f['card_tag'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Tag (optional)'),
      '#default_value' => $d['card_tag'],
      '#maxlength' => 60,
      '#description' => $this->t('A short label above the heading, for example "Deadline: Friday, Nov. 20".'),
    ];
    $f['card_tag_color'] = $this->picker($this->t('Tag color'), $d['card_tag_color'], FALSE);
    $f['card_heading'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Card heading'),
      '#default_value' => $d['card_heading'],
      '#maxlength' => 120,
      '#states' => ['required' => [':input[data-mhs-card-toggle="on"]' => ['checked' => TRUE]]],
    ];
    $f['card_heading_level'] = [
      '#type' => 'select',
      '#title' => $this->t('Card heading level'),
      '#options' => Heading::levelOptions(),
      '#default_value' => $d['card_heading_level'],
      '#description' => $this->t('Default H2.'),
    ];
    $f['card_heading_display'] = [
      '#type' => 'select',
      '#title' => $this->t('Card heading style'),
      '#options' => HeroSearchData::displayOptions('card_heading_display'),
      '#default_value' => $d['card_heading_display'],
      '#description' => $this->t('How big the heading looks. It does not change the heading level.'),
    ];
    $f['card_body'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Card text'),
      '#default_value' => $d['card_body'],
      '#rows' => 3,
      '#maxlength' => 400,
    ];
    $f['card_button_text'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Button text'),
      '#default_value' => $d['card_button_text'],
      '#maxlength' => 80,
      '#description' => $this->t('For example "Apply now". Leave empty for no button.'),
    ];
    $f['card_button_link'] = LinkField::element([
      '#title' => $this->t('Button link'),
    ], $d['card_button_link']);
    $f['card_button_color'] = $this->picker($this->t('Card button color'), $d['card_button_color'], FALSE);
    unset($f);
  }

  /**
   * Flattens the grouped form values into block data (no suggestions yet).
   */
  protected function submitted(FormStateInterface $form_state): array {
    $v = $form_state->getValues();
    $card = (array) ($v['card']['fields'] ?? []);
    $pills = [];
    foreach ((array) ($v['popular']['pills'] ?? []) as $row) {
      if (!is_array($row) || !empty($row['remove'])) {
        continue;
      }
      $pills[] = $row;
    }
    $media = $card['card_media'] ?? '';
    $media = is_array($media) ? (string) ($media['target_id'] ?? '') : (string) $media;
    return HeroSearchData::normalize([
      'heading' => $v['text']['heading'] ?? '',
      'heading_level' => $v['text']['heading_level'] ?? '1',
      'heading_display' => $v['text']['heading_display'] ?? '',
      'intro' => $v['text']['intro'] ?? '',
      'search_label' => $v['search']['search_label'] ?? '',
      'search_placeholder' => $v['search']['search_placeholder'] ?? '',
      'search_button' => $v['search']['search_button'] ?? '',
      'search_path' => $v['search']['search_path'] ?? '',
      'search_param' => $v['search']['search_param'] ?? '',
      'pills_heading' => $v['popular']['pills_heading'] ?? '',
      'pills_heading_level' => $v['popular']['pills_heading_level'] ?? '2',
      'pills_heading_display' => $v['popular']['pills_heading_display'] ?? '',
      'pills' => $pills,
      'pills_sort' => $v['popular']['pills_sort'] ?? 'manual',
      'pills_source' => $v['popular']['pills_source'] ?? 'manual',
      'auto_count' => $v['popular']['auto_count'] ?? (string) HeroSearchData::AUTO_DEFAULT,
      'range_days' => $this->submittedDays((array) ($v['popular']['range'] ?? [])),
      'pills_site' => !empty($v['popular']['pills_site']),
      'design' => $v['design']['design'] ?? 'photo',
      'bg_media' => $this->submittedBgMedia($form_state),
      'bg_focus' => $v['design']['bg_focus'] ?? 'center',
      'wave' => !empty($v['design']['wave']),
      'tint_start' => $v['colors']['tint']['tint_start'] ?? '',
      'tint_end' => $v['colors']['tint']['tint_end'] ?? '',
      'wave_start' => $v['colors']['wave']['wave_start'] ?? '',
      'wave_end' => $v['colors']['wave']['wave_end'] ?? '',
      'wave_base' => $v['colors']['wave']['wave_base'] ?? '',
      'accent_color' => $v['colors']['accent_color'] ?? '',
      'bg_color' => $v['colors']['bg_color'] ?? '',
      'pill_color' => $v['colors']['pill_color'] ?? '',
      'button_color' => $v['colors']['button_color'] ?? '',
      'card_enabled' => !empty($v['card']['card_enabled']),
      'card_media' => $media,
      'card_alt_mode' => $card['card_alt_mode'] ?? 'media',
      'card_alt_text' => $card['card_alt_text'] ?? '',
      'card_tag' => $card['card_tag'] ?? '',
      'card_tag_color' => $card['card_tag_color'] ?? '',
      'card_heading' => $card['card_heading'] ?? '',
      'card_heading_level' => $card['card_heading_level'] ?? '2',
      'card_heading_display' => $card['card_heading_display'] ?? '',
      'card_body' => $card['card_body'] ?? '',
      'card_button_text' => $card['card_button_text'] ?? '',
      'card_button_link' => $card['card_button_link'] ?? '',
      'card_button_color' => $card['card_button_color'] ?? '',
    ]);
  }

  /**
   * The submitted block range: '' (site default) or 1-730, or 'bad'.
   */
  protected function submittedDays(array $range): string {
    $choice = (string) ($range['range_choice'] ?? 'default');
    if (in_array($choice, ['', 'default'], TRUE)) {
      return '';
    }
    $days = Ga4Range::fromChoice($choice, $range['range_custom'] ?? NULL);
    return $days === NULL ? 'bad' : (string) $days;
  }

  /**
   * Keys ticked in a list's Approve or Dismiss boxes.
   *
   * @return string[]
   *   Suggestion keys, both lists merged (a term in both is one key).
   */
  protected function ticked(FormStateInterface $form_state, string $what): array {
    $keys = [];
    foreach (['ga4', 'searchstax'] as $group) {
      foreach (array_filter((array) $form_state->getValue(['popular', 'suggested', $group, $what])) as $key => $value) {
        $keys[(string) $key] = TRUE;
      }
    }
    return array_keys($keys);
  }

  /**
   * Approved suggestions as term pills (only what the editor ticked).
   *
   * A term ticked in either list is one pill; the GA4 row's spelling is
   * used when GA4 has the term (1.4.0).
   */
  protected function approved(FormStateInterface $form_state): array {
    $keys = $this->ticked($form_state, 'approve');
    if ($keys === []) {
      return [];
    }
    $pending = $this->suggestionStore->pending();
    $searchstax = $this->searchStaxRows();
    $out = [];
    foreach ($keys as $key) {
      if (isset($pending[$key]) && ($pending[$key]['source'] ?? '') !== 'searchstax') {
        $out[] = HeroPills::termPill($pending[$key]['term']);
      }
      elseif (isset($searchstax[$key])) {
        $out[] = HeroPills::termPill($searchstax[$key]['term']);
      }
    }
    return $out;
  }

  /**
   * The first Approve element of the form (for the pill limit error).
   */
  protected function approveElement(array $form): array {
    foreach (['ga4', 'searchstax'] as $group) {
      if (isset($form['popular']['suggested'][$group]['approve'])) {
        return $form['popular']['suggested'][$group]['approve'];
      }
    }
    return $form['popular']['suggested'];
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state) {
    $data = $this->submitted($form_state);
    $typed_path = trim((string) $form_state->getValue(['search', 'search_path']));
    if (!HeroSearchData::searchPathOk($data['search_path']) || $typed_path !== $data['search_path']) {
      $form_state->setError($form['search']['search_path'], $this->t('Search results page: use a site path starting with / (for example /search) or a full https:// address, without ? or #.'));
    }
    if (!preg_match(HeroSearchData::PARAM_PATTERN, (string) $form_state->getValue(['search', 'search_param']))) {
      $form_state->setError($form['search']['search_param'], $this->t('Search parameter name: letters, numbers, - and _ only, starting with a letter (for example keyword).'));
    }
    foreach ((array) $form_state->getValue(['popular', 'pills']) as $i => $row) {
      if (!is_array($row) || !empty($row['remove'])) {
        continue;
      }
      $clean = HeroSearchData::cleanPills([$row]);
      if ($clean === []) {
        continue;
      }
      foreach (HeroSearchData::pillErrors($clean[0]) as $field => $message) {
        $form_state->setError($form['popular']['pills'][$i][$field], $message);
      }
    }
    $range = (array) $form_state->getValue(['popular', 'range']);
    if ($this->submittedDays($range) === 'bad') {
      $field = ($range['range_choice'] ?? '') === 'custom' ? 'range_custom' : 'range_choice';
      $form_state->setError($form['popular']['range'][$field], $this->t('Time range for search counts: enter a whole number of days from @min to @max.', [
        '@min' => Ga4Range::MIN,
        '@max' => Ga4Range::MAX,
      ]));
    }
    $approved = $this->approved($form_state);
    if (count($data['pills']) + count($approved) > HeroSearchData::MAX_PILLS) {
      $form_state->setError($this->approveElement($form), $this->t('Popular searches: at most @max pills. Remove a pill or approve fewer suggestions.', ['@max' => HeroSearchData::MAX_PILLS]));
    }
    $colors = HeroColors::errors($data);
    $targets = [
      'bg_color' => $form['colors']['bg_color'],
      'pill_color' => $form['colors']['pill_color'],
      'button_color' => $form['colors']['button_color'],
      'card_tag_color' => $form['card']['fields']['card_tag_color'],
      'card_button_color' => $form['card']['fields']['card_button_color'],
      'tint_start' => $form['colors']['tint']['tint_start'],
      'tint_end' => $form['colors']['tint']['tint_end'],
      'wave_start' => $form['colors']['wave']['wave_start'],
      'wave_end' => $form['colors']['wave']['wave_end'],
      'wave_base' => $form['colors']['wave']['wave_base'],
      'accent_color' => $form['colors']['accent_color'],
    ];
    foreach ($colors as $field => $message) {
      $form_state->setError($targets[$field], $message);
    }
    if ($data['card_enabled']) {
      $f = $form['card']['fields'];
      if ($data['card_heading'] === '') {
        $form_state->setError($f['card_heading'], $this->t('Feature card: add the card heading, or untick "Show a feature card".'));
      }
      $media = $data['card_media'] !== '' ? HeroSearchMedia::loadMedia($data['card_media']) : NULL;
      if ($media) {
        $error = AltText::error($data['card_alt_mode'], $data['card_alt_text'], AltText::mediaAlt($media), TRUE);
        if ($error) {
          $form_state->setError($f['card_alt_mode'], $error);
        }
      }
      $missing = LinkField::pairMissing($data['card_button_text'], $data['card_button_link']);
      if ($missing === 'text') {
        $form_state->setError($f['card_button_text'], $this->t('Feature card: @m', ['@m' => LinkField::PAIR_ERROR]));
      }
      elseif ($missing === 'link') {
        $form_state->setError($f['card_button_link'], $this->t('Feature card: @m', ['@m' => LinkField::PAIR_ERROR]));
      }
      elseif ($data['card_button_link'] !== '' && LinkField::safe($data['card_button_link']) === NULL) {
        $form_state->setError($f['card_button_link'], $this->t('Feature card button link: pick a page or paste a full web address starting with https://.'));
      }
    }
    if (!$form_state->getErrors()) {
      $data['pills'] = array_merge($data['pills'], $approved);
      foreach (HeroSearchData::headingWarnings($data) as $warning) {
        $this->messenger()->addWarning($warning);
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    $data = $this->submitted($form_state);
    // Only suggestions the editor ticked "Approve" for become pills.
    $data['pills'] = array_slice(array_merge($data['pills'], $this->approved($form_state)), 0, HeroSearchData::MAX_PILLS);
    $dismiss = $this->ticked($form_state, 'dismiss');
    if ($dismiss !== []) {
      // A SearchStax-only term gets a dismissed row with no count (source
      // "searchstax"), so it stays out of both lists and can be restored on
      // the Hero search suggestions page. GA4 rows and counts are untouched.
      $all = $this->suggestionStore->all();
      $searchstax = $this->searchStaxRows();
      $new = [];
      foreach ($dismiss as $key) {
        if (!isset($all[$key]) && isset($searchstax[$key])) {
          $new[] = ['term' => $searchstax[$key]['term'], 'count' => 0];
        }
      }
      if ($new !== []) {
        $this->suggestionStore->add($new, 'searchstax');
      }
      $this->suggestionStore->dismiss($dismiss);
    }
    if ($data['range_days'] !== '') {
      // So the nightly refresh keeps this block's range fresh.
      $this->ga4Settings->registerBlockRange((int) $data['range_days'], $this->time->getRequestTime());
    }
    $this->configuration['label_display'] = '0';
    $this->configuration['data'] = $data;
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $data = $this->data();
    $seed = 'block:' . ($this->configuration['label'] ?? '') . ':' . hash('sha256', serialize($data));
    if ($data['pills_site'] && \Drupal::hasService('meck_hero_search.site_pills')) {
      // 1.5.0: the site-wide Meck Search capsules and heading.
      $site = \Drupal::service('meck_hero_search.site_pills');
      $data['pills'] = $site->pills();
      $data['pills_heading'] = $site->settings()['heading'];
      $build = HeroSearchRenderer::build($data, $seed);
      $build['#cache']['tags'] = array_merge($build['#cache']['tags'] ?? [], $site->cacheTags());
      return $build;
    }
    if (!HeroPills::readsStore($data)) {
      // My order + hand-picked pills: the suggestion store is not read.
      return HeroSearchRenderer::build($data, $seed);
    }
    $data['pills'] = HeroPills::shown($data, $this->suggestionStore, HeroPills::days($data, $this->ga4Settings->rangeDays()));
    $build = HeroSearchRenderer::build($data, $seed);
    $build['#cache']['tags'][] = SuggestionStore::CACHE_TAG;
    // 1.4.0: Search suggest invalidates this tag when its popular list changes.
    $build['#cache']['tags'][] = 'meck_search_suggest:popular';
    return $build;
  }

}
