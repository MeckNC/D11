<?php

declare(strict_types=1);

namespace Drupal\meck_services_cards\Plugin\Block;

use Drupal\Component\Utility\Html;
use Drupal\Component\Utility\NestedArray;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Form\SubformStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Render\Markup;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\meck_component_base\Element\MediaPicker;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\LinkField;
use Drupal\meck_component_base\ImageSizes;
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
  admin_label: new TranslatableMarkup('Meck Services Listing'),
  category: new TranslatableMarkup('Meck Listings'),
)]
class MeckServicesCardsBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * Saved settings and their defaults.
   */
  public const DEFAULTS = [
    'title' => '',
    'title_tag' => '2',
    // 1.5.0: heading styles: '' (same as the level), '1' to '6' (looks like
    // that level) or 'hidden' (screen readers only; the title only).
    'title_tag_style' => '',
    'card_title_tag' => '3',
    'card_title_tag_style' => '',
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
    'group_title_tag_style' => '',
    'show_department_description' => FALSE,
    'show_department_image' => FALSE,
    'department_colors' => [],
    'service_types' => [],
    'program_types' => [],
    'age_groups' => [],
    'facilities' => [],
    // 1.6.0: facilities as Where offered keys (Meck Service Locations: the
    // facility page address, or "online"), picked from checkboxes.
    'locations' => [],
    'departments' => [],
    'link_title' => '',
    'link_url' => '',
    // 1.2.0: "filters" (services from the index by the filters below) or
    // "list" (hand-picked rows, in order: a service's page address shows that
    // service live; any other link is a manual card).
    'source' => 'filters',
    'rows' => [],
  ];

  /**
   * Most hand-picked rows.
   */
  public const MAX_ROWS = 24;

  public const LAYOUTS = ['list', 'cards'];
  public const GROUP_BY = ['none', 'department'];
  public const SUMMARIES = ['short', 'full'];

  /**
   * Palette groups offered for card and department colors.
   *
   * NULL: every visible Meck Colors group, Park and Rec included (1.6.1,
   * Mike, Dec. 13, 2026). Was County 2027 and County 2020 only.
   */
  public const ACCENT_GROUPS = NULL;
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
   * Where offered keys: "online", or a facility page address in https,
   * lower case, without query or trailing slash (as Meck Service Locations
   * stores them).
   *
   * @return string[]
   *   Unique keys.
   */
  public static function locationKeys(array $values): array {
    return ServiceSource::locationKeys($values);
  }

  /**
   * Where offered choices: Online, then every county facility A to Z (Meck
   * Service Locations' shared list), with any saved key no longer listed.
   *
   * @return array<string, string>
   *   Key => label.
   */
  protected function locationOptions(array $saved): array {
    $options = [];
    if (\Drupal::hasService('meck_service_locations.facilities')) {
      $options[ServiceSource::ONLINE] = (string) $this->t('Online');
      foreach (\Drupal::service('meck_service_locations.facilities')->all() as $key => $facility) {
        $options[$key] = $facility['title'];
      }
    }
    foreach ($saved as $key) {
      $options[$key] ??= (string) $this->t('@key (no longer in the facility list)', ['@key' => $key]);
    }
    return $options;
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
        $key === 'locations' => static::locationKeys((array) $value),
        $key === 'department_colors' => static::departmentColors((array) $value),
        $key === 'rows' => static::rows((array) $value),
        is_array($default) => array_values(array_unique(array_filter(array_map('strval', (array) $value), static fn(string $v): bool => (bool) preg_match('/^[0-9a-f-]{36}$/i', $v)))),
        default => trim((string) $value),
      };
    }
    foreach (['title_tag', 'card_title_tag', 'group_title_tag'] as $key) {
      if (!preg_match('/^[2-6]$/', $out[$key])) {
        $out[$key] = self::DEFAULTS[$key];
      }
    }
    foreach (['title_tag_style', 'card_title_tag_style', 'group_title_tag_style'] as $key) {
      $allowed = $key === 'title_tag_style' ? Heading::displayOptions() : static::styleOptions();
      if (!isset($allowed[$out[$key]])) {
        $out[$key] = '';
      }
    }
    foreach (['layout' => self::LAYOUTS, 'group_by' => self::GROUP_BY, 'summary' => self::SUMMARIES] as $key => $allowed) {
      if (!in_array($out[$key], $allowed, TRUE)) {
        $out[$key] = self::DEFAULTS[$key];
      }
    }
    if (!in_array($out['source'], ['filters', 'list'], TRUE)) {
      $out['source'] = 'filters';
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
   * Hand-picked rows: url, title, summary, media_uuid (empty rows dropped).
   *
   * @return array<int, array{url: string, title: string, summary: string, media_uuid: string}>
   *   The rows, in order.
   */
  public static function rows(array $rows): array {
    $out = [];
    foreach ($rows as $row) {
      if (!is_array($row)) {
        continue;
      }
      $line = static fn($v, int $max): string => mb_substr(trim((string) preg_replace('/\s+/u', ' ', is_scalar($v) ? (string) $v : '')), 0, $max);
      $uuid = is_scalar($row['media_uuid'] ?? NULL) ? trim((string) $row['media_uuid']) : '';
      $clean = [
        'url' => $line($row['url'] ?? '', 2048),
        'title' => $line($row['title'] ?? '', 255),
        'summary' => $line($row['summary'] ?? '', 600),
        'media_uuid' => preg_match('/^[0-9a-f-]{36}$/i', $uuid) ? $uuid : '',
      ];
      if ($clean['url'] !== '' || $clean['title'] !== '') {
        $out[] = $clean;
      }
    }
    return array_slice($out, 0, self::MAX_ROWS);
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

  /**
   * Card and group title style options: Heading::displayOptions(), no hidden.
   */
  protected static function styleOptions(): array {
    $options = Heading::displayOptions();
    unset($options[Heading::HIDDEN]);
    return $options;
  }

  /**
   * The heading class for a style: '', meckco-heading-N or visually-hidden.
   */
  public static function styleClass(string $style): string {
    return match (TRUE) {
      $style === Heading::HIDDEN => 'visually-hidden',
      (bool) preg_match('/^[1-6]$/', $style) => 'meckco-heading-' . $style,
      default => '',
    };
  }

  /**
   * A heading style select (shown directly after its level select).
   */
  protected function styleElement(TranslatableMarkup $title, array $options, string $value): array {
    return [
      '#type' => 'select',
      '#title' => $title,
      '#options' => $options,
      '#default_value' => $value,
      '#description' => $this->t('How big the heading looks. It does not change the heading level.'),
    ];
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
    $form['title_tag_style'] = $this->styleElement($this->t('Heading style'), Heading::displayOptions(), $c['title_tag_style']);
    $form['source'] = [
      '#type' => 'radios',
      '#title' => $this->t('Services shown'),
      '#options' => [
        'filters' => $this->t('By filters: every service that matches the Filters below'),
        'list' => $this->t('Hand-picked: the rows below, in order'),
      ],
      '#default_value' => $c['source'],
    ];
    $this->rowsForm($form, $form_state, $c);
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
    $form['department']['group_title_tag_style'] = $this->styleElement($this->t('Group title style'), static::styleOptions(), $c['group_title_tag_style']);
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
      '#groups' => static::ACCENT_GROUPS,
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
        '#groups' => static::ACCENT_GROUPS,
        '#shades' => FALSE,
        '#empty_option' => $this->t('Card color'),
        '#default_value' => $row['color'],
      ];
    }
    $form['filters'] = [
      '#type' => 'details',
      '#states' => ['visible' => [':input[name="settings[source]"]' => ['value' => 'filters']]],
      '#title' => $this->t('Filters'),
      '#open' => (bool) array_filter([$c['service_types'], $c['program_types'], $c['age_groups'], $c['facilities'], $c['locations'], $c['departments']]),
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
    // 1.6.0 (Mike, Dec. 12, 2026): Facility is checkboxes like the other
    // filters, from the shared facility list services pick in "Where
    // offered". The older Facility field (a page reference) is empty on the
    // sites, so its box shows only on a block that already uses it.
    $location_options = $this->locationOptions($c['locations']);
    $form['filters']['locations'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Facility'),
      '#options' => $location_options,
      '#default_value' => $c['locations'],
      '#description' => $this->t('Shows only the services offered at these places (each service\'s "Where offered" on its Edit form). Leave empty for every service.'),
      '#access' => (bool) $location_options,
      '#attributes' => ['class' => ['msc-facility-choices']],
    ];
    $facilities = $this->terms->nodesByUuid($c['facilities']);
    $form['filters']['facilities'] = [
      '#type' => 'entity_autocomplete',
      '#access' => (bool) $c['facilities'],
      '#title' => $this->t('Facility (older field)'),
      '#description' => $this->t('Services whose older Facility field points to these pages. Clear it and use the Facility checkboxes above.'),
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
    $form['card_title_tag_style'] = $this->styleElement($this->t('Card title style'), static::styleOptions(), $c['card_title_tag_style']);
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

  /**
   * The hand-picked rows: add and remove them (Ajax), up to MAX_ROWS.
   */
  protected function rowsForm(array &$form, FormStateInterface $form_state, array $c): void {
    $state = $form_state instanceof SubformStateInterface ? $form_state->getCompleteFormState() : $form_state;
    $rows = $state->get('msc_rows') ?? range(0, max(1, count($c['rows'])) - 1);
    $state->set('msc_rows', $rows);
    $wrapper = Html::cleanCssIdentifier('msc-rows-' . implode('-', $form['#parents'] ?? ['settings']));
    $ajax = ['callback' => [static::class, 'rowsAjax'], 'wrapper' => $wrapper, 'effect' => 'none'];
    $form['rows'] = [
      '#type' => 'container',
      '#tree' => TRUE,
      '#prefix' => '<div id="' . $wrapper . '">',
      '#suffix' => '</div>',
      '#states' => ['visible' => [':input[name="settings[source]"]' => ['value' => 'list']]],
    ];
    $form['rows']['help'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#value' => $this->t("Each row is a card. Use a service's page address and the card shows that service live (its title, summary, image and locations); a title, summary or image entered here replaces the service's own. Any other link makes a card from the title, summary and image you enter."),
    ];
    $bundles = StaffDirectoryData::imageMediaTypes();
    $picker = $bundles && MediaPicker::available();
    foreach (array_values($rows) as $position => $i) {
      $row = $c['rows'][$i] ?? ['url' => '', 'title' => '', 'summary' => '', 'media_uuid' => ''];
      $n = $position + 1;
      $form['rows'][$i] = [
        '#type' => 'details',
        '#title' => $row['title'] !== '' ? $this->t('Card @n: @t', ['@n' => $n, '@t' => $row['title']]) : ($row['url'] !== '' ? $this->t('Card @n: @u', ['@n' => $n, '@u' => $row['url']]) : $this->t('Card @n', ['@n' => $n])),
        '#open' => !isset($c['rows'][$i]),
      ];
      $form['rows'][$i]['url'] = LinkField::element([
        '#title' => $this->t('Service page or link'),
        '#description' => $this->t("A service's page address shows that service live. @help", ['@help' => LinkField::HELP]),
      ], $row['url']);
      $form['rows'][$i]['title'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Title (required for a link that is not a service; for a service, replaces its own)'),
        '#default_value' => $row['title'],
        '#maxlength' => 255,
      ];
      $form['rows'][$i]['summary'] = [
        '#type' => 'textarea',
        '#title' => $this->t('Summary (optional; for a service, replaces its own)'),
        '#default_value' => $row['summary'],
        '#rows' => 2,
        '#maxlength' => 600,
      ];
      $form['rows'][$i]['image'] = $picker ? [
        '#type' => 'meck_media_picker',
        '#title' => $this->t('Image (optional; for a service, replaces its own)'),
        '#description' => MediaPicker::chooseHelp($bundles, TRUE),
        '#allowed_bundles' => $bundles,
        '#dam_default' => TRUE,
        '#default_value' => $row['media_uuid'] !== '' ? StaffDirectoryData::mediaIdFromUuid($row['media_uuid']) : NULL,
      ] : ['#type' => 'value', '#value' => ['keep' => $row['media_uuid']]];
      $form['rows'][$i]['remove'] = [
        '#type' => 'submit',
        '#value' => $this->t('Remove card @n', ['@n' => $n]),
        '#name' => 'msc_remove_' . $wrapper . '_' . $i,
        '#msc_row' => $i,
        '#submit' => [[static::class, 'removeRowSubmit']],
        '#ajax' => $ajax,
        '#limit_validation_errors' => [],
        '#attributes' => ['class' => ['button--small', 'button--danger']],
        '#access' => count($rows) > 1,
      ];
    }
    $form['rows']['add'] = [
      '#type' => 'submit',
      '#value' => $this->t('Add card'),
      '#name' => 'msc_add_' . $wrapper,
      '#submit' => [[static::class, 'addRowSubmit']],
      '#ajax' => $ajax,
      '#limit_validation_errors' => [],
      '#attributes' => ['class' => ['button--small']],
      '#access' => count($rows) < self::MAX_ROWS,
    ];
  }

  /**
   * "Add card": one more empty row.
   */
  public static function addRowSubmit(array &$form, FormStateInterface $form_state): void {
    $rows = (array) ($form_state->get('msc_rows') ?? [0]);
    if (count($rows) < self::MAX_ROWS) {
      $rows[] = $rows ? max($rows) + 1 : 0;
    }
    $form_state->set('msc_rows', array_values($rows));
    $form_state->setRebuild();
  }

  /**
   * "Remove card N": takes that row off (at least one row stays).
   */
  public static function removeRowSubmit(array &$form, FormStateInterface $form_state): void {
    $row = $form_state->getTriggeringElement()['#msc_row'] ?? NULL;
    $rows = (array) ($form_state->get('msc_rows') ?? [0]);
    if ($row !== NULL && count($rows) > 1) {
      $rows = array_values(array_diff($rows, [$row]));
    }
    $form_state->set('msc_rows', $rows);
    $form_state->setRebuild();
  }

  /**
   * Ajax: the rebuilt rows.
   */
  public static function rowsAjax(array &$form, FormStateInterface $form_state): array {
    $parents = $form_state->getTriggeringElement()['#array_parents'];
    $cut = end($parents) === 'add' ? -1 : -2;
    return NestedArray::getValue($form, array_slice($parents, 0, $cut)) ?? [];
  }

  /**
   * The submitted rows (form row index => row values).
   */
  protected static function submittedRows(FormStateInterface $form_state): array {
    $out = [];
    foreach ((array) $form_state->getValue('rows') as $i => $row) {
      if (is_array($row) && array_key_exists('url', $row)) {
        $row['media_uuid'] = static::mediaUuid($row['image'] ?? '');
        $out[$i] = $row;
      }
    }
    return $out;
  }

  public function blockValidate($form, FormStateInterface $form_state): void {
    if ($form_state->getValue('source') === 'list') {
      $services = $this->source->byUrl();
      $count = 0;
      foreach (static::submittedRows($form_state) as $i => $row) {
        $clean = static::rows([$row])[0] ?? NULL;
        if (!$clean) {
          continue;
        }
        $count++;
        if ($clean['url'] !== '' && LinkField::safe($clean['url']) === NULL) {
          $form_state->setErrorByName("rows][$i][url", $this->t('Card @n: enter a page, a /path or a full https:// address.', ['@n' => $count]));
        }
        elseif (!isset($services[ServiceSource::normUrl($clean['url'])]) && $clean['title'] === '') {
          $form_state->setErrorByName("rows][$i][title", $this->t("Card @n: this link is not a service's page, so enter a title.", ['@n' => $count]));
        }
      }
      if ($count === 0) {
        $form_state->setErrorByName('rows', $this->t('Add at least one card.'));
      }
    }
    $url = trim((string) $form_state->getValue(['link', 'link_url']));
    if ($url !== '' && LinkField::safe($url) === NULL) {
      $form_state->setErrorByName('link][link_url', $this->t('Enter a page, a /path or a full https:// address.'));
    }
  }

  public function blockSubmit($form, FormStateInterface $form_state): void {
    $values = [];
    foreach (['title', 'title_tag', 'title_tag_style', 'card_title_tag', 'card_title_tag_style', 'layout', 'columns', 'limit', 'summary', 'display_images', 'show_facilities', 'group_by'] as $key) {
      $values[$key] = $form_state->getValue($key);
    }
    foreach (['group_title_tag', 'group_title_tag_style', 'show_department_description', 'show_department_image'] as $key) {
      $values[$key] = $form_state->getValue(['department', $key]);
    }
    foreach ([...array_keys(self::VOCABULARIES), 'departments'] as $key) {
      $values[$key] = array_keys(array_filter((array) $form_state->getValue(['filters', $key])));
    }
    $values['departments'] = array_map('strval', $values['departments']);
    $values['facilities'] = $this->terms->uuidsForNodeValues($form_state->getValue(['filters', 'facilities']));
    $values['locations'] = array_keys(array_filter((array) $form_state->getValue(['filters', 'locations'])));
    $values['department_colors'] = array_values((array) $form_state->getValue('department_colors'));
    $values['default_image'] = static::mediaUuid($form_state->getValue('default_image'));
    $values['accent'] = $form_state->getValue('accent');
    $values['link_url'] = $form_state->getValue(['link', 'link_url']);
    $values['link_title'] = $form_state->getValue(['link', 'link_title']);
    $values['source'] = $form_state->getValue('source');
    $values['rows'] = array_values(static::submittedRows($form_state));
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
   * Cards for the hand-picked rows, in order: a service's page address gives
   * that service live from the index; any other link a manual card.
   */
  protected function listCards(array $c, CacheableMetadata $meta): array {
    $services = $this->source->byUrl($c['display_images'], $c['summary'] === 'full');
    $cards = [];
    foreach ($c['rows'] as $row) {
      $live = $row['url'] !== '' ? ($services[ServiceSource::normUrl($row['url'])] ?? NULL) : NULL;
      if ($live) {
        // A title, summary or image entered on the row replaces the
        // service's own; the link and locations stay live.
        if ($row['title'] !== '') {
          $live['title'] = $row['title'];
        }
        if ($row['summary'] !== '') {
          $live['summary'] = ServiceSource::card(['title' => 'x', 'url' => 'x', 'summary' => $row['summary']], FALSE, $c['summary'] === 'full')['summary'];
        }
        if ($c['display_images'] && $row['media_uuid'] !== '' && ($img = $this->rowImage($row['media_uuid'], $meta))) {
          $live['image'] = $img;
        }
        $cards[] = $live;
        continue;
      }
      $safe = $row['url'] !== '' ? LinkField::safe($row['url']) : NULL;
      if ($row['title'] === '' || $safe === NULL) {
        continue;
      }
      $image = $c['display_images'] && $row['media_uuid'] !== '' ? $this->rowImage($row['media_uuid'], $meta) : NULL;
      $href = $safe;
      if (str_starts_with($safe, '/')) {
        try {
          $href = Url::fromUserInput($safe)->toString();
        }
        catch (\Throwable) {
          $href = $safe;
        }
      }
      $card = ServiceSource::card(['title' => $row['title'], 'url' => $href, 'summary' => $row['summary']], $c['display_images'], $c['summary'] === 'full');
      if ($card) {
        $card['image'] = $image;
        $cards[] = $card;
      }
    }
    return $cards;
  }

  /**
   * A row's image (DAM media), or NULL.
   */
  protected function rowImage(string $uuid, CacheableMetadata $meta): ?array {
    $data = StaffDirectoryMedia::image($uuid, $meta, 'wide');
    if (!$data || empty($data['src'])) {
      return NULL;
    }
    return ['src' => (string) $data['src'], 'alt' => (string) ($data['alt'] ?? ''), 'width' => $data['width'] ?? NULL, 'height' => $data['height'] ?? NULL, 'srcset' => static::imageSrcset($data), 'position' => (string) ($data['position'] ?? '')];
  }

  /**
   * The srcset of a chosen image (1.7.3): more sizes for an Acquia DAM one.
   */
  protected static function imageSrcset(array $image): string {
    return ImageSizes::widen((string) $image['src'], ImageSizes::CARD, (int) ($image['width'] ?? 0)) ?: (string) ($image['srcset'] ?? '');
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
      $group['image_srcset'] = ImageSizes::widen((string) $group['image'], ImageSizes::WIDE);
    }
    return $groups;
  }

  public function build(): array {
    $c = static::normalize($this->configuration);
    $preview = (bool) $this->inPreview;
    $meta = new CacheableMetadata();
    $cards = $c['source'] === 'list'
      ? $this->listCards($c, $meta)
      : $this->source->cards(static::viewArguments($c), $c['limit'], $c['display_images'], $preview, $c['departments'], $c['summary'] === 'full', $c['locations']);
    $tags = [
      'node_list',
      'taxonomy_term_list',
      'search_api_list:content',
      'config:views.view.services_listing',
      'config:meck_search.listing_settings',
    ];
    $fallback = NULL;
    if ($c['display_images'] && $c['default_image'] !== '') {
      $image = StaffDirectoryMedia::image($c['default_image'], $meta, 'wide');
      if ($image && !empty($image['src'])) {
        $fallback = [
          'src' => (string) $image['src'],
          'alt' => '',
          'width' => $image['width'] ?? NULL,
          'height' => $image['height'] ?? NULL,
          'srcset' => static::imageSrcset($image),
          'position' => (string) ($image['position'] ?? ''),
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
      // 1.7.3: an image from the shared search is only an address.
      if ($card['image'] && empty($card['image']['srcset'])) {
        $card['image']['srcset'] = ImageSizes::widen((string) $card['image']['src']);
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
      '#title_class' => static::styleClass($c['title_tag_style']),
      '#card_level' => (int) $c['card_title_tag'],
      '#card_class' => static::styleClass($c['card_title_tag_style']),
      '#layout' => $c['layout'],
      '#columns' => $c['columns'],
      '#cards' => $cards,
      '#groups' => $groups,
      '#group_level' => (int) $c['group_title_tag'],
      '#group_class' => static::styleClass($c['group_title_tag_style']),
      '#accent' => $this->colorCss($c['accent']),
      '#link' => $link,
      '#icons' => ['arrow' => Markup::create(Icon::markup('chevron-right', 'solid'))],
      '#attached' => ['library' => ['meck_services_cards/cards', 'meck_component_base/heading']],
      '#cache' => $cache,
    ];
  }

}
