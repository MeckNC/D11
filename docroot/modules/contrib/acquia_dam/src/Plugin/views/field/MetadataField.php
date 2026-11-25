<?php

declare(strict_types=1);

namespace Drupal\acquia_dam\Plugin\views\field;

use Drupal\acquia_dam\Client\AcquiaDamClient;
use Drupal\acquia_dam\Client\AcquiaDamClientFactory;
use Drupal\acquia_dam\Plugin\views\MetadataFilterPluginTrait;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\Core\Datetime\TimeZoneFormHelper;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\views\Attribute\ViewsField;
use Drupal\views\Plugin\views\field\FieldPluginBase;
use Drupal\views\ResultRow;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * A handler to display DAM metadata fields.
 *
 * @ingroup views_field_handlers
 *
 * @ViewsField("dam_metadata_field")
 */
#[ViewsField('dam_metadata_field')]
class MetadataField extends FieldPluginBase {

  use MetadataFilterPluginTrait;

  /**
   * DAM client factory.
   *
   * @var \Drupal\acquia_dam\Client\AcquiaDamClientFactory
   */
  protected $clientFactory;

  /**
   * The cache backend.
   *
   * @var \Drupal\Core\Cache\CacheBackendInterface
   */
  protected $cacheBackend;

  /**
   * The date formatter service.
   *
   * @var \Drupal\Core\Datetime\DateFormatterInterface
   */
  protected $dateFormatter;

  /**
   * The date format storage.
   *
   * @var \Drupal\Core\Entity\EntityStorageInterface
   */
  protected $dateFormatStorage;

  /**
   * Constructs a MetadataField object.
   *
   * @param array $configuration
   *   A configuration array containing information about the plugin instance.
   * @param string $plugin_id
   *   The plugin_id for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param \Drupal\acquia_dam\Client\AcquiaDamClientFactory $client_factory
   *   The Acquia DAM client factory.
   * @param \Drupal\Core\Cache\CacheBackendInterface $cache_backend
   *   The cache backend.
   * @param \Drupal\Core\Datetime\DateFormatterInterface $date_formatter
   *   The date formatter service.
   * @param \Drupal\Core\Entity\EntityStorageInterface $date_format_storage
   *   The date format storage.
   */
  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    AcquiaDamClientFactory $client_factory,
    CacheBackendInterface $cache_backend,
    DateFormatterInterface $date_formatter,
    EntityStorageInterface $date_format_storage
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->clientFactory = $client_factory;
    $this->cacheBackend = $cache_backend;
    $this->dateFormatter = $date_formatter;
    $this->dateFormatStorage = $date_format_storage;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(
    ContainerInterface $container,
    array $configuration,
    $plugin_id,
    $plugin_definition
  ) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('acquia_dam.client.factory'),
      $container->get('cache.default'),
      $container->get('date.formatter'),
      $container->get('entity_type.manager')->getStorage('date_format')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getClient(): AcquiaDamClient {
    return $this->clientFactory->getSiteClient();
  }

  /**
   * {@inheritdoc}
   */
  protected function getCacheBackend(): CacheBackendInterface {
    return $this->cacheBackend;
  }

  /**
   * {@inheritdoc}
   */
  protected function defineOptions() {
    $options = parent::defineOptions();

    $this->defineDisplayKeyOption($options);

    // Multiple field settings - align with core's EntityField naming.
    $options['separator'] = ['default' => ', '];
    $options['multi_type'] = ['default' => 'separator'];
    $options['delta_limit'] = ['default' => 0];
    $options['delta_offset'] = ['default' => 0];
    $options['show_more_text'] = ['default' => '...'];

    // Date formatting options - align with core's Date field plugin.
    $options['date_format'] = ['default' => 'medium'];
    $options['custom_date_format'] = ['default' => ''];
    $options['timezone'] = ['default' => ''];

    // Hide empty by default.
    $options['hide_empty'] = ['default' => TRUE];

    // Set element wrapper class for better styling.
    $options['element_wrapper_class'] = ['default' => 'dam-metadata-field'];

    // Show label inline by default for grid layout.
    $options['label'] = ['default' => ''];
    $options['element_label_colon'] = ['default' => FALSE];

    return $options;
  }

  /**
   * {@inheritdoc}
   */
  public function buildOptionsForm(&$form, FormStateInterface $form_state) {
    parent::buildOptionsForm($form, $form_state);

    // Metadata field selection - fetch all known field types from DAM.
    // Include all possible field types to ensure nothing is missed.
    $all_field_types = [
      'text',
      'text_short',
      'text_long',
      'text_multi_line',
      'selection_list',
      'selection_list_multi',
      'checkboxes',
      'palette',
      'datetime',
      'numeric',
    ];

    $this->buildDisplayKeyOption(
      $form,
      implode(',', $all_field_types),
      $this->options['display_key'] ?? ''
    );

    // Add descriptive help text.
    $form['display_key']['#description'] = $this->t('Select the DAM metadata field to display. The field will automatically format based on its type (text, array, or date).');

    // Get list of datetime fields for conditional visibility.
    $all_fields = $this->getMetadataFields(implode(',', $all_field_types));
    $datetime_field_keys = [];
    foreach ($all_fields as $field) {
      if (isset($field['field_type']) && $field['field_type'] === 'datetime') {
        $datetime_field_keys[] = $field['display_key'];
      }
    }

    // Multiple field settings - align with core's EntityField.
    $form['multiple_field_settings'] = [
      '#type' => 'details',
      '#title' => $this->t('Multiple field settings'),
      '#description' => $this->t('Options for fields that return multiple values (keywords, categories, etc.)'),
      '#open' => FALSE,
    ];

    $form['multi_type'] = [
      '#type' => 'select',
      '#title' => $this->t('Display type'),
      '#description' => $this->t('How to wrap multiple values.'),
      '#options' => [
        'separator' => $this->t('Simple separator'),
        'ul' => $this->t('Unordered HTML list'),
        'ol' => $this->t('Ordered HTML list'),
        'inline' => $this->t('Inline spans'),
      ],
      '#default_value' => $this->options['multi_type'],
      '#fieldset' => 'multiple_field_settings',
    ];

    $form['separator'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Separator'),
      '#description' => $this->t('Character(s) to place between multiple values. Use &lt;br&gt; for line breaks.'),
      '#default_value' => $this->options['separator'],
      '#size' => 10,
      '#fieldset' => 'multiple_field_settings',
      '#states' => [
        'visible' => [
          ':input[name="options[multi_type]"]' => ['value' => 'separator'],
        ],
      ],
    ];

    $form['delta_offset'] = [
      '#type' => 'number',
      '#title' => $this->t('Starting value'),
      '#description' => $this->t('Skip items from the start of the list (e.g., "1" will start from the second value).'),
      '#default_value' => $this->options['delta_offset'],
      '#min' => 0,
      '#fieldset' => 'multiple_field_settings',
    ];

    $form['delta_limit'] = [
      '#type' => 'number',
      '#title' => $this->t('Maximum number of values'),
      '#description' => $this->t('Maximum number of values to display. 0 = show all.'),
      '#default_value' => $this->options['delta_limit'],
      '#min' => 0,
      '#fieldset' => 'multiple_field_settings',
    ];

    $form['show_more_text'] = [
      '#type' => 'textfield',
      '#title' => $this->t('"More" text'),
      '#description' => $this->t('Text to append when limited.'),
      '#default_value' => $this->options['show_more_text'],
      '#size' => 10,
      '#fieldset' => 'multiple_field_settings',
    ];

    // Date field settings - same as core's Date field plugin.
    // Only visible when a datetime field is selected.
    $form['date_field_settings'] = [
      '#type' => 'details',
      '#title' => $this->t('Date field settings'),
      '#description' => $this->t('These options apply to date/datetime metadata fields.'),
      '#open' => FALSE,
    ];

    // Set up #states to show only when a datetime field is selected.
    if (!empty($datetime_field_keys)) {
      foreach ($datetime_field_keys as $date_key) {
        $form['date_field_settings']['#states']['visible'][] = [
          ':input[name="options[display_key]"]' => ['value' => $date_key],
        ];
      }
    }
    else {
      // If no datetime fields available, hide the section.
      $form['date_field_settings']['#access'] = FALSE;
    }

    $date_formats = [];
    foreach ($this->dateFormatStorage->loadMultiple() as $machine_name => $value) {
      $date_formats[$machine_name] = $this->t('@name format: @date', [
        '@name' => $value->label(),
        '@date' => $this->dateFormatter->format(time(), $machine_name),
      ]);
    }

    $form['date_format'] = [
      '#type' => 'select',
      '#title' => $this->t('Date format'),
      '#options' => $date_formats + [
        'custom' => $this->t('Custom'),
        'raw time ago' => $this->t('Time ago'),
        'time ago' => $this->t('Time ago (with "ago" appended)'),
        'raw time hence' => $this->t('Time hence'),
        'time hence' => $this->t('Time hence (with "hence" appended)'),
        'raw time span' => $this->t('Time span (future dates have "-" prepended)'),
        'inverse time span' => $this->t('Time span (past dates have "-" prepended)'),
        'time span' => $this->t('Time span (with "ago/hence" appended)'),
      ],
      '#default_value' => $this->options['date_format'],
      '#fieldset' => 'date_field_settings',
    ];

    $form['custom_date_format'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Custom date format'),
      '#description' => $this->t('If "Custom", see <a href="https://www.php.net/manual/datetime.format.php#refsect1-datetime.format-parameters" target="_blank">the PHP docs</a> for date formats. Otherwise, enter the number of different time units to display, which defaults to 2.'),
      '#default_value' => $this->options['custom_date_format'],
      '#fieldset' => 'date_field_settings',
    ];

    // Setup #states for custom_date_format visibility.
    foreach ([
      'custom',
      'raw time ago',
      'time ago',
      'raw time hence',
      'time hence',
      'raw time span',
      'time span',
      'inverse time span',
    ] as $custom_date_possible) {
      $form['custom_date_format']['#states']['visible'][] = [
        ':input[name="options[date_format]"]' => ['value' => $custom_date_possible],
      ];
    }

    $form['timezone'] = [
      '#type' => 'select',
      '#title' => $this->t('Time zone'),
      '#description' => $this->t('Time zone will be used for date output.'),
      '#options' => ['' => $this->t('- Default site/user time zone -')] + TimeZoneFormHelper::getOptionsListByRegion(),
      '#default_value' => $this->options['timezone'],
      '#fieldset' => 'date_field_settings',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function isEmpty(ResultRow $values) {
    $display_key = $this->options['display_key'] ?? '';

    if (empty($display_key)) {
      return TRUE;
    }

    $metadata = $values->asset['metadata']['fields'] ?? [];
    $value = $metadata[$display_key] ?? NULL;

    // Field is empty if value is NULL, empty string, or empty array.
    return $value === NULL || $value === '' || (is_array($value) && empty($value));
  }

  /**
   * {@inheritdoc}
   */
  public function render(ResultRow $values) {
    $display_key = $this->options['display_key'] ?? '';

    if (empty($display_key)) {
      return ['#markup' => ''];
    }

    // Get metadata from the row - metadata is nested under 'fields'.
    $metadata = $values->asset['metadata']['fields'] ?? [];
    $value = $metadata[$display_key] ?? NULL;

    // Handle missing or empty values.
    if ($value === NULL || $value === '' || (is_array($value) && empty($value))) {
      return ['#markup' => ''];
    }

    // If value is an array with a single item, unwrap it for non-keyword fields.
    // Most DAM fields return arrays even for single values like description.
    if (is_array($value) && count($value) === 1 && !$this->isMultiValueField($display_key)) {
      $value = reset($value);
    }

    // Format based on value type.
    if (is_array($value)) {
      // Array fields: use custom formatter, return directly as markup.
      $output = $this->formatArrayValue($value);
      return ['#markup' => $output];
    }
    elseif ($this->isDateField($display_key)) {
      // Date fields: parse and format using core's date.formatter.
      $output = $this->formatDateValue($value);
      return ['#markup' => $output];
    }
    else {
      // Text fields: sanitize and return as #plain_text so parent's
      // advancedRender() applies alter transformations automatically.
      $output = $this->formatTextValue((string) $value);
      return ['#plain_text' => $output];
    }
  }

  /**
   * Formats an array value with configured options.
   *
   * @param array $values
   *   The array of values.
   *
   * @return string
   *   The formatted output.
   */
  protected function formatArrayValue(array $values): string {
    if (empty($values)) {
      return '';
    }

    // Apply offset.
    $offset = (int) ($this->options['delta_offset'] ?? 0);
    if ($offset > 0) {
      $values = array_slice($values, $offset);
    }

    // Apply limit.
    $limit = (int) ($this->options['delta_limit'] ?? 0);
    $has_more = FALSE;
    if ($limit > 0 && count($values) > $limit) {
      $values = array_slice($values, 0, $limit);
      $has_more = TRUE;
    }

    // Sanitize values and cast to string for concatenation.
    $values = array_map(fn($v) => (string) $this->sanitizeValue($v), $values);

    // Apply multi_type wrapper.
    $multi_type = $this->options['multi_type'] ?? 'separator';
    switch ($multi_type) {
      case 'ul':
        $output = '<ul><li>' . implode('</li><li>', $values) . '</li></ul>';
        break;

      case 'ol':
        $output = '<ol><li>' . implode('</li><li>', $values) . '</li></ol>';
        break;

      case 'inline':
        $output = '<span>' . implode('</span>, <span>', $values) . '</span>';
        break;

      case 'separator':
      default:
        $separator = $this->options['separator'] ?? ', ';
        // Decode HTML entities for separator (e.g., &lt;br&gt; -> <br>).
        $separator = html_entity_decode($separator, ENT_QUOTES | ENT_HTML5);
        $output = implode($separator, $values);
        break;
    }

    // Append "more" text if limited.
    if ($has_more) {
      $more_text = $this->options['show_more_text'] ?? '...';
      $output .= (string) $this->sanitizeValue($more_text);
    }

    return $output;
  }

  /**
   * Formats a text value.
   *
   * Returns the sanitized value. Core's "Rewrite results" alter options
   * (trim, max_length, word_boundary, ellipsis) are automatically applied
   * by the parent's renderText() method in the Views rendering pipeline.
   *
   * @param string $value
   *   The text value.
   *
   * @return string
   *   The sanitized output.
   */
  protected function formatTextValue(string $value): string {
    // Just sanitize and return. The parent's renderText() method will
    // automatically apply any configured alter options (trimming, etc.).
    return (string) $this->sanitizeValue($value);
  }

  /**
   * Formats a date value using configured date format options.
   *
   * Uses exact same logic as core's Date field plugin for consistency.
   *
   * @param string $value
   *   The date value (ISO format expected).
   *
   * @return string
   *   The formatted output.
   */
  protected function formatDateValue(string $value): string {
    try {
      // Parse ISO date string to timestamp.
      $date = new DrupalDateTime($value);
      if ($date->hasErrors()) {
        return (string) $this->sanitizeValue($value);
      }

      $timestamp = $date->getTimestamp();
      $format = $this->options['date_format'];
      $custom_format = $this->options['custom_date_format'];
      $timezone = !empty($this->options['timezone']) ? $this->options['timezone'] : NULL;

      // Use core's Date field plugin logic exactly.
      $time_diff = time() - $timestamp;

      switch ($format) {
        case 'raw time ago':
          return $this->dateFormatter->formatTimeDiffSince($timestamp, ['granularity' => is_numeric($custom_format) ? $custom_format : 2]);

        case 'time ago':
          return $this->t('%time ago', ['%time' => $this->dateFormatter->formatTimeDiffSince($timestamp, ['granularity' => is_numeric($custom_format) ? $custom_format : 2])]);

        case 'raw time hence':
          return $this->dateFormatter->formatTimeDiffUntil($timestamp, ['granularity' => is_numeric($custom_format) ? $custom_format : 2]);

        case 'time hence':
          return $this->t('%time hence', ['%time' => $this->dateFormatter->formatTimeDiffUntil($timestamp, ['granularity' => is_numeric($custom_format) ? $custom_format : 2])]);

        case 'raw time span':
          return ($time_diff < 0 ? '-' : '') . $this->dateFormatter->formatTimeDiffSince($timestamp, [
            'strict' => FALSE,
            'granularity' => is_numeric($custom_format) ? $custom_format : 2,
          ]);

        case 'inverse time span':
          return ($time_diff > 0 ? '-' : '') . $this->dateFormatter->formatTimeDiffSince($timestamp, [
            'strict' => FALSE,
            'granularity' => is_numeric($custom_format) ? $custom_format : 2,
          ]);

        case 'time span':
          $time = $this->dateFormatter->formatTimeDiffSince($timestamp, [
            'strict' => FALSE,
            'granularity' => is_numeric($custom_format) ? $custom_format : 2,
          ]);
          return ($time_diff < 0) ? $this->t('%time hence', ['%time' => $time]) : $this->t('%time ago', ['%time' => $time]);

        case 'custom':
          if ($custom_format == 'r') {
            return $this->dateFormatter->format($timestamp, $format, $custom_format, $timezone, 'en');
          }
          return $this->dateFormatter->format($timestamp, $format, $custom_format, $timezone);

        default:
          return $this->dateFormatter->format($timestamp, $format, '', $timezone);
      }
    }
    catch (\Exception $e) {
      // If date parsing fails, return sanitized original value.
      return (string) $this->sanitizeValue($value);
    }
  }

  /**
   * Determines if a field is a date field based on its display_key.
   *
   * @param string $display_key
   *   The metadata field display key.
   *
   * @return bool
   *   TRUE if it's a date field.
   */
  protected function isDateField(string $display_key): bool {
    // Common date field patterns in DAM.
    $date_patterns = [
      'date',
      'created',
      'modified',
      'uploaded',
      'release',
      'expiration',
      'captured',
    ];

    $lower_key = strtolower($display_key);
    foreach ($date_patterns as $pattern) {
      if (strpos($lower_key, $pattern) !== FALSE) {
        return TRUE;
      }
    }

    return FALSE;
  }

  /**
   * Determines if a field is expected to have multiple values.
   *
   * @param string $display_key
   *   The metadata field display key.
   *
   * @return bool
   *   TRUE if it's a multi-value field.
   */
  protected function isMultiValueField(string $display_key): bool {
    // Common multi-value field patterns in DAM.
    // These field names typically return arrays even when they have values.
    $multi_value_patterns = [
      'keyword',
      'tag',
      'categor',
      'asset_type',
      'assettype',
      'palette',      // Color palettes are arrays.
      'checkboxes',   // Checkbox fields can have multiple selections.
    ];

    $lower_key = strtolower($display_key);
    foreach ($multi_value_patterns as $pattern) {
      if (strpos($lower_key, $pattern) !== FALSE) {
        return TRUE;
      }
    }

    return FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public function clickSortable() {
    // Metadata fields from remote data are not sortable.
    return FALSE;
  }

  /**
   * Gets the raw value from the result row.
   *
   * @param \Drupal\views\ResultRow $values
   *   The result row.
   *
   * @return mixed|null
   *   The raw metadata value or NULL if not found.
   */
  public function getValue(ResultRow $values, $field = NULL) {
    $display_key = $this->options['display_key'] ?? '';
    if (empty($display_key)) {
      return NULL;
    }

    $metadata = $values->asset['metadata']['fields'] ?? [];
    return $metadata[$display_key] ?? NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function adminLabel($short = FALSE) {
    $display_key = $this->options['display_key'] ?? '';
    if (empty($display_key)) {
      return parent::adminLabel($short);
    }
    return $this->t('Metadata: @field', ['@field' => $display_key]);
  }

}
