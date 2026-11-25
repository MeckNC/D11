<?php

declare(strict_types=1);

namespace Drupal\meck_services_cards\Plugin\Block;

use Drupal\Component\Utility\Html;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Render\Markup;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\LinkField;
use Drupal\meck_fontawesome\Icon;
use Drupal\meck_news_listing\TermOptions;
use Drupal\meck_services_cards\ServiceSource;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Meck Services Cards: wide list cards or regular cards (Figma Services).
 */
#[Block(
  id: 'meck_services_cards',
  admin_label: new TranslatableMarkup('Meck Services Cards'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
class MeckServicesCardsBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * Saved settings and their defaults.
   */
  public const DEFAULTS = [
    'title' => '',
    'title_tag' => '2',
    'card_title_tag' => '3',
    'layout' => 'list',
    'columns' => 3,
    'limit' => 6,
    'display_images' => FALSE,
    'service_types' => [],
    'program_types' => [],
    'age_groups' => [],
    'facilities' => [],
    'link_title' => '',
    'link_url' => '',
  ];

  public const LAYOUTS = ['list', 'cards'];
  public const COLUMNS = [2, 3, 4];
  public const LIMITS = [3, 4, 6, 8, 9, 12, 0];

  /**
   * Taxonomy filters: setting => [vocabulary, label].
   */
  public const VOCABULARIES = [
    'service_types' => ['service_type', 'Service type'],
    'program_types' => ['program_type', 'Program type'],
    'age_groups' => ['age_group', 'Age group'],
  ];

  protected ?string $instanceId = NULL;

  public function __construct(array $configuration, $plugin_id, $plugin_definition, protected ServiceSource $source, protected TermOptions $terms) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('meck_services_cards.source'),
      $container->get('meck_news_listing.term_options'),
    );
  }

  public function defaultConfiguration(): array {
    return ['label_display' => '0'] + self::DEFAULTS + parent::defaultConfiguration();
  }

  /**
   * Saved settings with defaults and types applied.
   */
  public static function normalize(array $c): array {
    $out = [];
    foreach (self::DEFAULTS as $key => $default) {
      $value = $c[$key] ?? $default;
      $out[$key] = match (TRUE) {
        is_bool($default) => (bool) $value,
        is_int($default) => (int) $value,
        is_array($default) => array_values(array_unique(array_filter(array_map('strval', (array) $value), static fn(string $v): bool => (bool) preg_match('/^[0-9a-f-]{36}$/i', $v)))),
        default => trim((string) $value),
      };
    }
    foreach (['title_tag', 'card_title_tag'] as $key) {
      if (!preg_match('/^[2-6]$/', $out[$key])) {
        $out[$key] = self::DEFAULTS[$key];
      }
    }
    if (!in_array($out['layout'], self::LAYOUTS, TRUE)) {
      $out['layout'] = self::DEFAULTS['layout'];
    }
    if (!in_array($out['columns'], self::COLUMNS, TRUE)) {
      $out['columns'] = self::DEFAULTS['columns'];
    }
    if (!in_array($out['limit'], self::LIMITS, TRUE)) {
      $out['limit'] = self::DEFAULTS['limit'];
    }
    return $out;
  }

  /**
   * View arguments: Age group, Program type, Facility, Service type.
   */
  public static function viewArguments(array $c): array {
    $arg = static fn(array $uuids): string => $uuids ? implode('+', $uuids) : 'all';
    return [
      $arg($c['age_groups']),
      $arg($c['program_types']),
      $arg($c['facilities']),
      $arg($c['service_types']),
    ];
  }

  protected static function headingOptions(): array {
    $out = [];
    foreach (range(2, 6) as $n) {
      $out[(string) $n] = 'H' . $n;
    }
    return $out;
  }

  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildConfigurationForm($form, $form_state);
    Heading::adminLabelField($form);
    return $form;
  }

  public function blockForm($form, FormStateInterface $form_state): array {
    $c = static::normalize($this->configuration);
    $form['title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Heading'),
      '#default_value' => $c['title'],
      '#maxlength' => 255,
      '#description' => $this->t('Optional, for example "Services". Leave blank for no heading.'),
    ];
    $form['title_tag'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading level'),
      '#options' => static::headingOptions(),
      '#default_value' => $c['title_tag'],
    ];
    $form['layout'] = [
      '#type' => 'radios',
      '#title' => $this->t('Card type'),
      '#options' => [
        'list' => $this->t('Wide (list): one service per row, title and summary'),
        'cards' => $this->t('Regular cards: a grid of cards'),
      ],
      '#default_value' => $c['layout'],
    ];
    $form['columns'] = [
      '#type' => 'select',
      '#title' => $this->t('Cards per row'),
      '#options' => array_combine(self::COLUMNS, self::COLUMNS),
      '#default_value' => $c['columns'],
      '#description' => $this->t('On wide screens. Narrower screens use fewer, and phones show one.'),
      '#states' => ['visible' => [':input[name="settings[layout]"]' => ['value' => 'cards']]],
    ];
    $limits = [];
    foreach (self::LIMITS as $n) {
      $limits[$n] = $n === 0 ? $this->t('All') : (string) $n;
    }
    $form['limit'] = [
      '#type' => 'select',
      '#title' => $this->t('Number of services'),
      '#options' => $limits,
      '#default_value' => $c['limit'],
    ];
    $form['display_images'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show images'),
      '#default_value' => $c['display_images'],
      '#description' => $this->t("Shows each service's Image. Services without one, and services from another county site, show no image area."),
    ];
    $form['filters'] = [
      '#type' => 'details',
      '#title' => $this->t('Filters'),
      '#open' => (bool) array_filter([$c['service_types'], $c['program_types'], $c['age_groups'], $c['facilities']]),
      '#description' => $this->t('Leave a filter empty for every term. Whether services come from this site only or from every county site is set under Configuration > Search > Meck > Listing settings (Services listing).'),
    ];
    foreach (self::VOCABULARIES as $key => [$vid, $label]) {
      $options = $this->terms->options($vid);
      $form['filters'][$key] = [
        '#type' => 'checkboxes',
        '#title' => $this->t($label),
        '#options' => $options,
        '#default_value' => array_values(array_intersect($c[$key], array_keys($options))),
        '#access' => (bool) $options,
      ];
    }
    $facilities = $this->terms->nodesByUuid($c['facilities']);
    $form['filters']['facilities'] = [
      '#type' => 'entity_autocomplete',
      '#title' => $this->t('Facility'),
      '#description' => $this->t('Separate several with commas.'),
      '#target_type' => 'node',
      '#tags' => TRUE,
      '#selection_settings' => ['target_bundles' => ['facility']],
      '#default_value' => $facilities ?: NULL,
      '#maxlength' => 4096,
    ];
    $form['card_title_tag'] = [
      '#type' => 'select',
      '#title' => $this->t('Card title level'),
      '#options' => static::headingOptions(),
      '#default_value' => $c['card_title_tag'],
    ];
    $form['link'] = [
      '#type' => 'details',
      '#title' => $this->t('"See More" link'),
      '#open' => $c['link_url'] !== '',
    ];
    $form['link']['link_url'] = LinkField::element(['#title' => $this->t('Link')], $c['link_url']);
    $form['link']['link_title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Link text'),
      '#default_value' => $c['link_title'],
      '#maxlength' => 255,
      '#description' => $this->t('Leave blank for "See More". With no link, nothing shows.'),
    ];
    return $form;
  }

  public function blockValidate($form, FormStateInterface $form_state): void {
    $url = trim((string) $form_state->getValue(['link', 'link_url']));
    if ($url !== '' && LinkField::safe($url) === NULL) {
      $form_state->setErrorByName('link][link_url', $this->t('Enter a page, a /path or a full https:// address.'));
    }
  }

  public function blockSubmit($form, FormStateInterface $form_state): void {
    $values = [];
    foreach (['title', 'title_tag', 'card_title_tag', 'layout', 'columns', 'limit', 'display_images'] as $key) {
      $values[$key] = $form_state->getValue($key);
    }
    foreach (array_keys(self::VOCABULARIES) as $key) {
      $values[$key] = array_keys(array_filter((array) $form_state->getValue(['filters', $key])));
    }
    $values['facilities'] = $this->terms->uuidsForNodeValues($form_state->getValue(['filters', 'facilities']));
    $values['link_url'] = $form_state->getValue(['link', 'link_url']);
    $values['link_title'] = $form_state->getValue(['link', 'link_title']);
    foreach (static::normalize($values) as $key => $value) {
      $this->configuration[$key] = $value;
    }
    $this->configuration['label_display'] = '0';
  }

  public function setInstanceId(string $instance_id): void {
    $this->instanceId = $instance_id;
  }

  public function htmlId(): string {
    $seed = $this->instanceId ?? serialize(static::normalize($this->configuration));
    $id = 'meck-sc-' . substr(hash('sha256', $seed), 0, 10);
    return $this->instanceId ? $id : Html::getUniqueId($id);
  }

  public function build(): array {
    $c = static::normalize($this->configuration);
    $preview = (bool) $this->inPreview;
    $cards = $this->source->cards(static::viewArguments($c), $c['limit'], $c['display_images'], $preview);
    $tags = [
      'node_list',
      'taxonomy_term_list',
      'search_api_list:content',
      'config:views.view.services_listing',
      'config:meck_search.listing_settings',
    ];
    foreach ($cards as &$card) {
      $tags = array_merge($tags, $card['cache_tags'] ?? []);
      unset($card['cache_tags']);
      if (!$c['display_images']) {
        $card['image'] = NULL;
      }
    }
    unset($card);
    $cache = [
      'contexts' => ['languages:language_interface'],
      'tags' => array_values(array_unique($tags)),
    ];
    if (!$cards) {
      if ($preview) {
        return [
          '#markup' => '<div>' . $this->t('Meck Services Cards placeholder. No services match these settings yet. This message will not show on the published page.') . '</div>',
          '#cache' => $cache,
        ];
      }
      return ['#cache' => $cache];
    }
    $link = NULL;
    if ($c['link_url'] !== '' && ($safe = LinkField::safe($c['link_url']))) {
      $href = $safe;
      if (str_starts_with($safe, '/')) {
        try {
          $href = Url::fromUserInput($safe)->toString();
        }
        catch (\Throwable) {
          $href = $safe;
        }
      }
      $extra = LinkField::attributes($safe);
      $link = [
        'url' => $href,
        'text' => $c['link_title'] !== '' ? $c['link_title'] : (string) $this->t('See More'),
        'target' => $extra['attributes']['target'] ?? NULL,
        'rel' => $extra['attributes']['rel'] ?? NULL,
        'suffix' => $extra['suffix'],
      ];
    }
    return [
      '#theme' => 'meck_services_cards',
      '#id' => $this->htmlId(),
      '#title' => $c['title'],
      '#title_level' => (int) $c['title_tag'],
      '#card_level' => (int) $c['card_title_tag'],
      '#layout' => $c['layout'],
      '#columns' => $c['columns'],
      '#cards' => $cards,
      '#link' => $link,
      '#icons' => ['arrow' => Markup::create(Icon::markup('chevron-right', 'solid'))],
      '#attached' => ['library' => ['meck_services_cards/cards']],
      '#cache' => $cache,
    ];
  }

}
