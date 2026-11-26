<?php

declare(strict_types=1);

namespace Drupal\meck_services_cards\Plugin\Block;

use Drupal\Component\Utility\Html;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Render\Markup;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\meck_component_base\Element\MediaPicker;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\LinkField;
use Drupal\meck_fontawesome\Icon;
use Drupal\meck_news_listing\TermOptions;
use Drupal\meck_services_cards\ServiceSource;
use Drupal\staff_directory\StaffDirectoryData;
use Drupal\staff_directory\StaffDirectoryMedia;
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
    'default_image' => '',
    'accent' => 'county_2027/county_blue',
    'service_types' => [],
    'program_types' => [],
    'age_groups' => [],
    'facilities' => [],
    'departments' => [],
    'group_by' => 'none',
    'group_title_tag' => '2',
    'show_facilities' => FALSE,
    'link_title' => '',
    'link_url' => '',
  ];

  public const LAYOUTS = ['list', 'cards'];
  public const GROUP_BY = ['none', 'department'];

  /**
   * Palette group offered for the card accent (border, titles, link).
   */
  public const ACCENT_GROUPS = ['county_2027'];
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
        $key === 'default_image' => preg_match('/^[0-9a-f-]{36}$/i', trim((string) $value)) ? trim((string) $value) : '',
        is_array($default) => array_values(array_unique(array_filter(array_map('strval', (array) $value), static fn(string $v): bool => (bool) preg_match('/^[0-9a-f-]{36}$/i', $v)))),
        default => trim((string) $value),
      };
    }
    foreach (['title_tag', 'card_title_tag', 'group_title_tag'] as $key) {
      if (!preg_match('/^[2-6]$/', $out[$key])) {
        $out[$key] = self::DEFAULTS[$key];
      }
    }
    if (!in_array($out['layout'], self::LAYOUTS, TRUE)) {
      $out['layout'] = self::DEFAULTS['layout'];
    }
    if (!in_array($out['group_by'], self::GROUP_BY, TRUE)) {
      $out['group_by'] = self::DEFAULTS['group_by'];
    }
    if (!in_array($out['columns'], self::COLUMNS, TRUE)) {
      $out['columns'] = self::DEFAULTS['columns'];
    }
    if (!preg_match('#^[a-z0-9_]+/[a-z0-9_]+$#', $out['accent'])) {
      $out['accent'] = self::DEFAULTS['accent'];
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
    $form['group_by'] = [
      '#type' => 'radios',
      '#title' => $this->t('Group services'),
      '#options' => [
        'none' => $this->t('No grouping: one list, A to Z'),
        'department' => $this->t('By department: a heading for each department, departments A to Z'),
      ],
      '#default_value' => $c['group_by'],
    ];
    $form['group_title_tag'] = [
      '#type' => 'select',
      '#title' => $this->t('Department heading level'),
      '#options' => static::headingOptions(),
      '#default_value' => $c['group_title_tag'],
      '#description' => $this->t('Use a level below the Heading above when there is one, and above the card titles.'),
      '#states' => ['visible' => [':input[name="settings[group_by]"]' => ['value' => 'department']]],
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
    // Standing rule: images use the Meck DAM picker, colors the Meck picker.
    $bundles = StaffDirectoryData::imageMediaTypes();
    if ($bundles && MediaPicker::available()) {
      $form['default_image'] = [
        '#type' => 'meck_media_picker',
        '#title' => $this->t('Default image (optional)'),
        '#description' => $this->t('Shown on cards whose service has no image, including every service from another county site. It is decorative, so it needs no alt text here. @how', ['@how' => MediaPicker::chooseHelp($bundles, TRUE)]),
        '#allowed_bundles' => $bundles,
        '#dam_default' => TRUE,
        '#default_value' => $c['default_image'] !== '' ? StaffDirectoryData::mediaIdFromUuid($c['default_image']) : NULL,
        '#states' => ['visible' => [':input[name="settings[display_images]"]' => ['checked' => TRUE]]],
      ];
    }
    else {
      $form['default_image'] = ['#type' => 'value', '#value' => ['keep' => $c['default_image']]];
    }
    $form['show_facilities'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show where each service is available'),
      '#default_value' => $c['show_facilities'],
      '#description' => $this->t("Adds \"This service is available at:\" and a link to each facility in the service's Facility field. Services with no facility show nothing extra."),
    ];
    $form['accent'] = [
      '#type' => 'meck_color_picker',
      '#title' => $this->t('Card color'),
      '#description' => $this->t('Card borders, card titles, department headings and the See More link. To give one department its own color, add a second block filtered to that department.'),
      '#groups' => self::ACCENT_GROUPS,
      '#shades' => FALSE,
      '#required' => TRUE,
      '#default_value' => $c['accent'],
    ];
    $form['filters'] = [
      '#type' => 'details',
      '#title' => $this->t('Filters'),
      '#open' => (bool) array_filter([$c['service_types'], $c['program_types'], $c['age_groups'], $c['facilities'], $c['departments']]),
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
    $departments = $this->terms->options('department');
    $form['filters']['departments'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Department'),
      '#options' => $departments,
      '#default_value' => array_values(array_intersect($c['departments'], array_keys($departments))),
      '#description' => $this->t('Services from other county sites are matched by department name.'),
      '#access' => (bool) $departments,
    ];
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
    foreach (['title', 'title_tag', 'card_title_tag', 'layout', 'columns', 'limit', 'display_images', 'group_by', 'group_title_tag', 'show_facilities'] as $key) {
      $values[$key] = $form_state->getValue($key);
    }
    foreach ([...array_keys(self::VOCABULARIES), 'departments'] as $key) {
      $values[$key] = array_keys(array_filter((array) $form_state->getValue(['filters', $key])));
    }
    $values['facilities'] = $this->terms->uuidsForNodeValues($form_state->getValue(['filters', 'facilities']));
    $values['default_image'] = static::mediaUuid($form_state->getValue('default_image'));
    $values['accent'] = $form_state->getValue('accent');
    $values['link_url'] = $form_state->getValue(['link', 'link_url']);
    $values['link_title'] = $form_state->getValue(['link', 'link_title']);
    foreach (static::normalize($values) as $key => $value) {
      $this->configuration[$key] = $value;
    }
    $this->configuration['label_display'] = '0';
  }

  /**
   * The media UUID from a picker value ("media:ID") or a kept UUID.
   */
  protected static function mediaUuid(mixed $value): string {
    if (is_array($value) && isset($value['keep'])) {
      return (string) $value['keep'];
    }
    $target = is_array($value) ? (string) ($value['target_id'] ?? '') : (string) $value;
    if (preg_match('/^media:(\d+)$/', $target, $m)) {
      $media = \Drupal::entityTypeManager()->getStorage('media')->load((int) $m[1]);
      return $media ? (string) $media->uuid() : '';
    }
    return '';
  }

  /**
   * Department names for saved Department term UUIDs (missing terms dropped).
   *
   * @return string[]
   *   The names.
   */
  protected function departmentNames(array $uuids): array {
    if (!$uuids) {
      return [];
    }
    try {
      $terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties(['uuid' => $uuids, 'vid' => 'department']);
    }
    catch (\Throwable) {
      return [];
    }
    return array_values(array_map(static fn($t): string => (string) $t->label(), $terms));
  }

  /**
   * The CSS value of the accent palette ref, or '' for the default.
   */
  protected function accentCss(string $ref): string {
    if (!\Drupal::hasService('meck_colors.palette')) {
      return '';
    }
    $css = (string) (\Drupal::service('meck_colors.palette')->cssVar($ref) ?? '');
    return preg_match('/^var\(--[a-z0-9-]+\)$/', $css) ? $css : '';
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
    $departments = $this->departmentNames($c['departments']);
    // Every saved department was deleted: show nothing rather than everything.
    if ($c['departments'] && !$departments) {
      $cards = [];
    }
    else {
      $cards = $this->source->cards(static::viewArguments($c), $c['limit'], $c['display_images'], $preview, $departments);
    }
    $tags = [
      'node_list',
      'taxonomy_term_list',
      'search_api_list:content',
      'config:views.view.services_listing',
      'config:meck_search.listing_settings',
      'taxonomy_term_list:department',
    ];
    $fallback = NULL;
    $meta = new CacheableMetadata();
    if ($c['display_images'] && $c['default_image'] !== '') {
      $image = StaffDirectoryMedia::image($c['default_image'], $meta, 'wide');
      if ($image && !empty($image['src'])) {
        $fallback = [
          'src' => (string) $image['src'],
          'alt' => '',
          'width' => $image['width'] ?? NULL,
          'height' => $image['height'] ?? NULL,
        ];
      }
    }
    foreach ($cards as &$card) {
      $tags = array_merge($tags, $card['cache_tags'] ?? []);
      unset($card['cache_tags']);
      if (!$c['show_facilities']) {
        $card['facilities'] = [];
      }
      if (!$c['display_images']) {
        $card['image'] = NULL;
      }
      elseif (!$card['image'] && $fallback) {
        $card['image'] = $fallback;
      }
    }
    unset($card);
    $tags = array_merge($tags, $meta->getCacheTags());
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
      '#groups' => $c['group_by'] === 'department' ? ServiceSource::group($cards) : [],
      '#group_level' => (int) $c['group_title_tag'],
      '#accent' => $this->accentCss($c['accent']),
      '#link' => $link,
      '#icons' => ['arrow' => Markup::create(Icon::markup('chevron-right', 'solid'))],
      '#attached' => ['library' => ['meck_services_cards/cards']],
      '#cache' => $cache,
    ];
  }

}
