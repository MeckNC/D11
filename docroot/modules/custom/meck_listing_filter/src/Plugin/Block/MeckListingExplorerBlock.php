<?php

declare(strict_types=1);

namespace Drupal\meck_listing_filter\Plugin\Block;

use Drupal\Component\Utility\Html;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\meck_listing_filter\IconMarkup;
use Drupal\meck_listing_filter\PopularItems;
use Drupal\meck_listing_filter\Query;
use Drupal\meck_listing_filter\Searcher;
use Drupal\meck_listing_filter\Snapshot;
use Drupal\meck_listing_filter\SourceManager;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Meck Listing Explorer: the compact "Park Explorer" box (Figma).
 *
 * Keyword (with suggestions), one dropdown per chosen filter (Region as a
 * single choice; Amenities as a type-to-search list of boxes) and Apply,
 * which opens the full filter page with those filters ticked. Below it, the
 * Popular list (Google Analytics page views, editors' pins). Nothing here
 * queries SearchStax.
 */
#[Block(
  id: 'meck_listing_explorer',
  admin_label: new TranslatableMarkup('Meck Listing Explorer'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
class MeckListingExplorerBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * Saved settings and their defaults.
   */
  public const DEFAULTS = [
    'source' => '',
    'heading' => '',
    'target' => '',
    'groups' => [],
    'button' => 'Apply',
    'popular' => TRUE,
    'popular_heading' => '',
    'tone' => 'navy',
  ];

  /**
   * How a filter shows: not at all, one choice, or several.
   */
  public const DISPLAYS = [
    'none' => 'Not shown',
    'select' => 'Dropdown (one choice)',
    'multi' => 'Type-to-search list (several choices)',
  ];

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected SourceManager $sources,
    protected Snapshot $snapshot,
    protected PopularItems $popular,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('meck_listing_filter.sources'),
      $container->get('meck_listing_filter.snapshot'),
      $container->get('meck_listing_filter.popular'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return self::DEFAULTS;
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $config = $this->getConfiguration() + self::DEFAULTS;
    $options = $this->sources->options();
    if (!$options) {
      $form['none'] = ['#markup' => '<p>' . $this->t('Nothing can be listed on this site yet.') . '</p>'];
      return $form;
    }
    $form['source'] = [
      '#type' => 'select',
      '#title' => $this->t('What to explore'),
      '#options' => $options,
      '#default_value' => isset($options[$config['source']]) ? $config['source'] : array_key_first($options),
      '#required' => TRUE,
    ];
    $form['heading'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Heading'),
      '#default_value' => $config['heading'],
      '#placeholder' => $this->t('Park Explorer'),
      '#maxlength' => 80,
    ];
    $form['target'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Filter page'),
      '#default_value' => $config['target'],
      '#placeholder' => '/park-search',
      '#required' => TRUE,
      '#description' => $this->t('The page with the Meck Listing Filter block for the same list. Apply opens it with the chosen filters.'),
    ];
    $form['groups'] = ['#type' => 'details', '#title' => $this->t('Filters shown'), '#open' => TRUE, '#tree' => TRUE];
    foreach ($this->sources->all() as $source) {
      $first = TRUE;
      foreach ($source->facets() as $key => $facet) {
        $form['groups'][$key] = [
          '#type' => 'select',
          '#title' => $facet['label'] . ' (' . $source->label() . ')',
          '#options' => self::DISPLAYS,
          '#default_value' => $config['groups'][$key] ?? ($first ? 'select' : 'multi'),
        ];
        $first = FALSE;
      }
    }
    $form['button'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Button label'),
      '#default_value' => $config['button'],
      '#maxlength' => 30,
    ];
    $form['popular'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show the Popular list'),
      '#default_value' => (bool) $config['popular'],
      '#description' => $this->t('Most viewed in Google Analytics over the last 30 days, plus pinned items (Appearance > Meck Listing Filter).'),
    ];
    $form['popular_heading'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Popular heading'),
      '#default_value' => $config['popular_heading'],
      '#placeholder' => $this->t('Popular Parks'),
      '#maxlength' => 80,
    ];
    $form['tone'] = [
      '#type' => 'select',
      '#title' => $this->t('Button tone'),
      '#options' => MeckListingFilterBlock::TONES,
      '#default_value' => isset(MeckListingFilterBlock::TONES[$config['tone']]) ? $config['tone'] : 'navy',
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state): void {
    $target = trim((string) $form_state->getValue('target'));
    if ($target !== '' && !preg_match('#^/[^\s?#]*$#', $target)) {
      $form_state->setErrorByName('target', $this->t('The filter page is a path on this site, for example /park-search.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $values = $form_state->getValues();
    $this->configuration['source'] = (string) ($values['source'] ?? '');
    $this->configuration['heading'] = trim((string) ($values['heading'] ?? ''));
    $this->configuration['target'] = trim((string) ($values['target'] ?? ''));
    $this->configuration['groups'] = array_filter(
      array_map('strval', (array) ($values['groups'] ?? [])),
      static fn(string $v): bool => isset(self::DISPLAYS[$v]),
    );
    $this->configuration['button'] = trim((string) ($values['button'] ?? '')) ?: 'Apply';
    $this->configuration['popular'] = (bool) ($values['popular'] ?? FALSE);
    $this->configuration['popular_heading'] = trim((string) ($values['popular_heading'] ?? ''));
    $tone = (string) ($values['tone'] ?? 'navy');
    $this->configuration['tone'] = isset(MeckListingFilterBlock::TONES[$tone]) ? $tone : 'navy';
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $config = $this->getConfiguration() + self::DEFAULTS;
    $source = $this->sources->get((string) $config['source']);
    if (!$source || !preg_match('#^/#', (string) $config['target'])) {
      return [];
    }
    try {
      $action = Url::fromUserInput((string) $config['target'])->toString();
    }
    catch (\Throwable) {
      return [];
    }
    $facets = $source->facets();
    // Every option once, with how many items have it, as on the filter page.
    $result = Searcher::run($this->snapshot->get($source->id())['items'], $facets, new Query(), 1);
    $groups = [];
    $first = TRUE;
    foreach ($facets as $key => $facet) {
      $display = (string) ($config['groups'][$key] ?? ($first ? 'select' : 'multi'));
      $first = FALSE;
      $options = $result['facets'][$key]['options'] ?? [];
      if ($display === 'none' || !$options) {
        continue;
      }
      $icons = (array) ($facet['option_icons'] ?? []);
      foreach ($options as &$option) {
        $option['icon'] = !empty($facet['icons']) && isset($icons[$option['key']]) ? IconMarkup::render((string) $icons[$option['key']]) : NULL;
      }
      unset($option);
      $groups[] = [
        'key' => $key,
        'label' => (string) $facet['label'],
        'display' => $display,
        'options' => $options,
      ];
    }
    $popular = [];
    if ($config['popular']) {
      foreach ($this->popular->items($source->id()) as $item) {
        $popular[] = ['title' => $item['title'], 'url' => $item['url']];
      }
    }
    $nouns = array_values($source->nouns()) + ['item', 'items'];
    return [
      '#theme' => 'meck_listing_explorer',
      '#id' => Html::getUniqueId('meck-listing-explorer-' . $source->id()),
      '#heading' => (string) ($config['heading'] ?: $this->t('@Things Explorer', ['@Things' => ucfirst($nouns[0])])),
      '#action' => $action,
      '#groups' => $groups,
      '#button' => (string) $config['button'],
      '#tone' => (string) $config['tone'],
      '#suggest_url' => Url::fromRoute('meck_listing_filter.suggestions', ['source' => $source->id()])->toString(),
      '#popular_heading' => (string) ($config['popular_heading'] ?: $this->t('Popular @things', ['@things' => ucwords($nouns[1])])),
      '#popular' => $popular,
      '#nouns' => $nouns,
      '#attached' => ['library' => ['meck_listing_filter/search', ...IconMarkup::libraries()]],
      '#cache' => [
        'tags' => [Snapshot::cacheTag($source->id()), 'config:meck_listing_filter.settings'],
      ],
    ];
  }

}
