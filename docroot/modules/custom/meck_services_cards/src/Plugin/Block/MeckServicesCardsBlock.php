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
 *
 * Has every option of the old "Services listing" block (Group results by
 * None or Department, Display Service Image, Display Department Image,
 * department description, and the Facility, Age group, Program type and
 * Service type filters), plus a Department filter and department colors.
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
    'summary' => 'short',
    'display_images' => FALSE,
    'default_image' => '',
    'accent' => 'county_2027/county_blue',
    'show_facilities' => FALSE,
    'group_by' => 'none',
    'group_title_tag' => '2',
    'show_department_description' => FALSE,
    'show_department_image' => FALSE,
    'department_colors' => [],
    'service_types' => [],
    'program_types' => [],
    'age_groups' => [],
    'facilities' => [],
    'departments' => [],
    'link_title' => '',
    'link_url' => '',
  ];

  public const LAYOUTS = ['list', 'cards'];
  public const GROUP_BY = ['none', 'department'];
  public const SUMMARIES = ['short', 'full'];

  /**
   * Palette groups offered for card and department colors.
   *
   * County 2020 holds the current meck theme colors (Poppy red adjusted,
   * Gold) that www's department headings use.
   */
  public const ACCENT_GROUPS = ['county_2027', 'county_2020'];
  public const COLUMNS = [2, 3, 4];
  public const LIMITS = [3, 4, 6, 8, 9, 12, 0];

  /**
   * Rows offered for department colors.
   */
  public const COLOR_ROWS = 6;

  /**
   * Taxonomy filters: setting => [vocabulary, label].
   */
  public const VOCABULARIES = [
    'service_types' => ['service_type', 'Service type'],
    'program_types' => ['program_type', 'Program type'],
    'age_groups' => ['age_group', 'Age group'],
  ];

  protected ?string $instanceId = NULL;

  /**
   * Cache tags of the Department terms used by the last groups() call.
   *
   * @var string[]
   */
  protected array $groupTags = [];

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
        $key === 'departments' => static::names((array) $value),
        $key === 'department_colors' => static::departmentColors((array) $value),
        is_array($default) => array_values(array_unique(array_filter(array_map('strval', (array) $value), static fn(string $v): bool => (bool) preg_match('/^[0-9a-f-]{36}$/i', $v)))),
        default => trim((string) $value),
      };
    }
    foreach (['title_tag', 'card_title_tag', 'group_title_tag'] as $key) {
      if (!preg_match('/^[2-6]$/', $out[$key])) {
        $out[$key] = self::DEFAULTS[$key];
      }
    }
    foreach (['layout' => self::LAYOUTS, 'group_by' => self::GROUP_BY, 'summary' => self::SUMMARIES] as $key => $allowed) {
      if (!in_array($out[$key], $allowed, TRUE)) {
        $out[$key] = self::DEFAULTS[$key];
      }
    }
    if (!in_array($out['columns'], self::COLUMNS, TRUE)) {
      $out['columns'] = self::DEFAULTS['columns'];
    }
    if (!static::isRef($out['accent'])) {
      $out['accent'] = self::DEFAULTS['accent'];
    }
    if (!in_array($out['limit'], self::LIMITS, TRUE)) {
      $out['limit'] = self::DEFAULTS['limit'];
    }
    return $out;
  }

  /**
   * Whether a value looks like a Meck palette ref ("group/color").
   */
  public static function isRef(string $value): bool {
    return (bool) preg_match('#^[a-z0-9_]+/[a-z0-9_]+$#', $value);
  }

  /**
   * Department names: trimmed, plain, unique (any case), at most 255 long.
   *
   * @return string[]
   *   The names.
   */
  public static function names(array $values): array {
    $out = [];
    foreach ($values as $value) {
      $name = is_scalar($value) ? ServiceSource::plain((string) $value) : '';
      if ($name !== '' && mb_strlen($name) <= 255) {
        $out[mb_strtolower($name)] ??= $name;
      }
    }
    return array_values($out);
  }

  /**
   * Department colors: rows of department name and palette ref.
   *
   * A department listed twice keeps its first color; rows missing either
   * value are dropped.
   *
   * @return array<int, array{department: string, color: string}>
   *   The rows.
   */
  public static function departmentColors(array $rows): array {
    $out = [];
    foreach ($rows as $row) {
      $name = static::names([is_array($row) ? ($row['department'] ?? '') : ''])[0] ?? '';
      $color = is_array($row) ? trim((string) ($row['color'] ?? '')) : '';
      if ($name !== '' && static::isRef($color)) {
        $out[mb_strtolower($name)] ??= ['department' => $name, 'color' => $color];
      }
    }
    return array_values($out);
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
    $grouped = [':input[name="settings[group_by]"]' => ['value' => 'department']];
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
    $form['group_by'] = [
      '#type' => 'radios',
      '#title' => $this->t('Group results by'),
      '#options' => [
        'none' => $this->t('None: one list, A to Z'),
        'department' => $this->t('Department: a heading for each department (linked to the department), departments A to Z'),
      ],
      '#default_value' => $c['group_by'],
    ];
    $form['department'] = [
      '#type' => 'details',
      '#title' => $this->t('Department headings'),
      '#open' => TRUE,
      '#states' => ['visible' => $grouped],
    ];
    $form['department']['group_title_tag'] = [
      '#type' => 'select',
      '#title' => $this->t('Department heading level'),
      '#options' => static::headingOptions(),
      '#default_value' => $c['group_title_tag'],
      '#description' => $this->t('Use a level below the Heading above when there is one, and above the card titles.'),
    ];
    $form['department']['show_department_description'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Display department description'),
      '#default_value' => $c['show_department_description'],
      '#description' => $this->t("The Department term's description, beside its cards on wide screens."),
    ];
    $form['department']['show_department_image'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Display department image'),
      '#default_value' => $c['show_department_image'],
      '#description' => $this->t("The Department term's image, above its cards."),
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
      '#description' => $this->t('The old Services listing showed all.'),
    ];
    $form['summary'] = [
      '#type' => 'radios',
      '#title' => $this->t('Summary'),
      '#options' => [
        'short' => $this->t('Short: about @n characters', ['@n' => ServiceSource::SUMMARY_LENGTH]),
        'full' => $this->t('Whole summary, as the old Services listing showed'),
      ],
      '#default_value' => $c['summary'],
    ];
    $form['display_images'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Display service image'),
      '#default_value' => $c['display_images'],
      '#description' => $this->t("Shows each service's Image, including services from other county sites."),
    ];
    // Standing rule: images use the Meck DAM picker, colors the Meck picker.
    $bundles = StaffDirectoryData::imageMediaTypes();
    if ($bundles && MediaPicker::available()) {
      $form['default_image'] = [
        '#type' => 'meck_media_picker',
        '#title' => $this->t('Default image (optional)'),
        '#description' => $this->t('Shown on cards whose service has no image. It is decorative, so it needs no alt text here. @how', ['@how' => MediaPicker::chooseHelp($bundles, TRUE)]),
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
      '#description' => $this->t("Adds \"This service is available at:\" and a link to each facility in the service's Facility field, as the old Services listing did. Services with no facility show nothing extra."),
    ];
    $form['accent'] = [
      '#type' => 'meck_color_picker',
      '#title' => $this->t('Card color'),
      '#description' => $this->t('Card borders, card titles, the accent line on each card, department headings and the See More link.'),
      '#groups' => self::ACCENT_GROUPS,
      '#shades' => FALSE,
      '#required' => TRUE,
      '#default_value' => $c['accent'],
    ];
    $department_names = $this->source->departmentNames();
    // Keep saved names that are not in the listing right now.
    foreach ([...$c['departments'], ...array_column($c['department_colors'], 'department')] as $saved) {
      $department_names[$saved] ??= $saved;
    }
    uksort($department_names, 'strnatcasecmp');
    $form['department_colors'] = [
      '#type' => 'details',
      '#title' => $this->t('Department colors'),
      '#open' => (bool) $c['department_colors'],
      '#description' => $this->t("A department's own color for its heading bar and the accent line on its cards, as www shows (for example Initiatives in gold). Departments not listed use the Card color."),
      '#states' => ['visible' => $grouped],
      '#access' => (bool) $department_names,
    ];
    foreach (range(0, self::COLOR_ROWS - 1) as $i) {
      $row = $c['department_colors'][$i] ?? ['department' => '', 'color' => ''];
      $form['department_colors'][$i] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['container-inline']],
      ];
      $form['department_colors'][$i]['department'] = [
        '#type' => 'select',
        '#title' => $this->t('Department @n', ['@n' => $i + 1]),
        '#options' => $department_names,
        '#empty_option' => $this->t('- None -'),
        '#default_value' => $row['department'],
      ];
      $form['department_colors'][$i]['color'] = [
        '#type' => 'meck_color_picker',
        '#title' => $this->t('Color for department @n', ['@n' => $i + 1]),
        '#groups' => self::ACCENT_GROUPS,
        '#shades' => FALSE,
        '#empty_option' => $this->t('Card color'),
        '#default_value' => $row['color'],
      ];
    }
    $form['filters'] = [
      '#type' => 'details',
      '#title' => $this->t('Filters'),
      '#open' => (bool) array_filter([$c['service_types'], $c['program_types'], $c['age_groups'], $c['facilities'], $c['departments']]),
      '#description' => $this->t('Leave a filter empty for every term. Whether services come from this site only or from every county site is set under Configuration > Search > Meck > Listing settings (Services listing).'),
    ];
    $form['filters']['departments'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Department'),
      '#options' => $department_names,
      '#default_value' => $c['departments'],
      '#description' => $this->t('Departments with services in the listing, from every county site it includes.'),
      '#access' => (bool) $department_names,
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
      '#description' => $this->t('Shows the services at these facilities. Separate several with commas.'),
      '#target_type' => 'node',
      '#tags' => TRUE,
      '#selection_settings' => ['target_bundles' => ['facility', 'meck_facility']],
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
    foreach (['title', 'title_tag', 'card_title_tag', 'layout', 'columns', 'limit', 'summary', 'display_images', 'show_facilities', 'group_by'] as $key) {
      $values[$key] = $form_state->getValue($key);
    }
    foreach (['group_title_tag', 'show_department_description', 'show_department_image'] as $key) {
      $values[$key] = $form_state->getValue(['department', $key]);
    }
    foreach ([...array_keys(self::VOCABULARIES), 'departments'] as $key) {
      $values[$key] = array_keys(array_filter((array) $form_state->getValue(['filters', $key])));
    }
    $values['departments'] = array_map('strval', $values['departments']);
    $values['facilities'] = $this->terms->uuidsForNodeValues($form_state->getValue(['filters', 'facilities']));
    $values['department_colors'] = array_values((array) $form_state->getValue('department_colors'));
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
   * The CSS value of a palette ref, or '' for none.
   */
  protected function colorCss(string $ref): string {
    if ($ref === '' || !\Drupal::hasService('meck_colors.palette')) {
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

  /**
   * Template groups: department data, its color and whether to show its
   * description and image.
   */
  public function groups(array $cards, array $c): array {
    $colors = [];
    foreach ($c['department_colors'] as $row) {
      $colors[mb_strtolower($row['department'])] = $this->colorCss($row['color']);
    }
    $local = $this->source->localDepartments();
    $groups = ServiceSource::group($cards);
    foreach ($groups as &$group) {
      $key = mb_strtolower($group['name']);
      $term = $key !== '' ? ($local[$key] ?? NULL) : NULL;
      // Gaps in the index are filled from this site's Department term.
      foreach (['url', 'description', 'image'] as $field) {
        if ($group[$field] === '' && $term) {
          $group[$field] = $term[$field];
        }
      }
      // This block's department color, else the term's Department color.
      $group['accent'] = ($colors[$key] ?? '') ?: ($term ? $this->colorCss($term['color']) : '');
      $this->groupTags = array_merge($this->groupTags, $term['tags'] ?? []);
      $group['description'] = $c['show_department_description'] && $group['description'] !== '' ? Markup::create($group['description']) : '';
      if (!$c['show_department_image']) {
        $group['image'] = '';
      }
    }
    return $groups;
  }

  public function build(): array {
    $c = static::normalize($this->configuration);
    $preview = (bool) $this->inPreview;
    $cards = $this->source->cards(static::viewArguments($c), $c['limit'], $c['display_images'], $preview, $c['departments'], $c['summary'] === 'full');
    $tags = [
      'node_list',
      'taxonomy_term_list',
      'search_api_list:content',
      'config:views.view.services_listing',
      'config:meck_search.listing_settings',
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
    $groups = $c['group_by'] === 'department' ? $this->groups($cards, $c) : [];
    $cache['tags'] = array_values(array_unique([...$cache['tags'], ...$this->groupTags, 'taxonomy_term_list:department']));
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
      '#groups' => $groups,
      '#group_level' => (int) $c['group_title_tag'],
      '#accent' => $this->colorCss($c['accent']),
      '#link' => $link,
      '#icons' => ['arrow' => Markup::create(Icon::markup('chevron-right', 'solid'))],
      '#attached' => ['library' => ['meck_services_cards/cards']],
      '#cache' => $cache,
    ];
  }

}
