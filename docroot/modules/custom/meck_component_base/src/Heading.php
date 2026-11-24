<?php

declare(strict_types=1);

namespace Drupal\meck_component_base;

use Drupal\Component\Utility\Html;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * The one shared component heading: settings, form, render and CSS.
 *
 * Every Mecklenburg component stores its heading with the same six keys
 * (wherever the component keeps its settings):
 * - heading: the title text (plain text, optional).
 * - heading_level: '1' to '6', the real heading element (page outline).
 * - heading_display: '' (same as the level), '1' to '6' (look like that
 *   level) or 'hidden' (screen readers only).
 * - heading_highlight: '' or a meck highlight color class.
 * - heading_center: TRUE to center the heading.
 * - heading_none: TRUE for no heading at all.
 *
 * Behavior, the same in every component:
 * - "No heading" checked: no heading element is printed.
 * - Title empty and "No heading" not checked: the block Title (label) is
 *   used, when the caller passes one (see resolve()).
 * - The heading prints as
 *   <hN class="meckco-heading-D meckco-highlight COLOR
 *   meckco-heading-text-align--center">, each class only when set. The
 *   meck theme styles those classes; the meck_component_base/heading
 *   library is a zero-specificity fallback for other themes.
 *
 * Older component settings (nested title/level/display/highlight/
 * align_center, 'h2' style levels, show_heading, heading_hidden,
 * heading_text, heading_style) are read by normalize() too, so a block
 * saved by an older version still renders before its update hook runs.
 */
final class Heading {

  /**
   * The six setting keys, in form order.
   */
  public const KEYS = [
    'heading',
    'heading_level',
    'heading_display',
    'heading_highlight',
    'heading_center',
    'heading_none',
  ];

  /**
   * Display value for a heading only screen readers hear.
   */
  public const HIDDEN = 'hidden';

  /**
   * Highlight color classes and labels (meck colors.highlight, in order).
   */
  public const HIGHLIGHTS = [
    'primary-color-teal' => 'Teal',
    'primary-color-poppy-red' => 'Poppy red',
    'primary-color-poppy-red-adjusted' => 'Poppy red adjusted',
    'primary-color-purple' => 'Purple',
    'text-color-black' => 'Black',
    'text-color-adjusted-cool-gray' => 'Adjusted cool gray',
    'text-color-white' => 'White',
    'secondary-color-cool-gray' => 'Cool gray',
    'secondary-color-gold' => 'Gold',
    'secondary-color-blue' => 'Blue',
    'secondary-color-green' => 'Green',
    'secondary-color-logo-blue' => 'Logo blue',
  ];

  /**
   * Standard labels (also used by the spec-builder definitions).
   */
  public const LABELS = [
    'group' => 'Title and intro',
    'heading' => 'Title (optional)',
    'heading_level' => 'Heading level',
    'heading_display' => 'Display heading style',
    'heading_highlight' => 'Highlight',
    'heading_center' => 'Text align center',
    'heading_none' => 'No heading',
    'intro' => 'Intro (optional)',
  ];

  /**
   * Standard help text.
   */
  public const HELP = [
    'heading' => 'Leave empty to use the Admin label (the first field in this form) as the heading. To show no heading, check "No heading" below.',
    'heading_formatter' => 'Leave empty for no heading.',
    'heading_level' => 'Pick the level that fits the page outline, not the size you want: H2 for a main section under the page title (H1), or one level below the heading above this block. Headings inside this block use the next level down.',
    'heading_display' => 'Optional. Makes the heading look like another level without changing the page outline. "Hidden" keeps the heading for screen readers only.',
    'heading_highlight' => 'Optional decorative color bar next to the heading.',
    'heading_center' => 'Centers the heading.',
    'heading_none' => 'No heading is shown, not even the Admin label. Use it when the page title or the heading above this block already says it.',
  ];

  /**
   * Default settings.
   */
  public static function defaults(): array {
    return [
      'heading' => '',
      'heading_level' => '2',
      'heading_display' => '',
      'heading_highlight' => '',
      'heading_center' => FALSE,
      'heading_none' => FALSE,
    ];
  }

  /**
   * Heading level options: '1' => 'H1' ... '6' => 'H6'.
   *
   * @param int $min
   *   Lowest allowed level (kept for components that must start lower).
   */
  public static function levelOptions(int $min = 1): array {
    $options = [];
    foreach (range(max(1, min(6, $min)), 6) as $n) {
      $options[(string) $n] = 'H' . $n;
    }
    return $options;
  }

  /**
   * Display heading style options.
   */
  public static function displayOptions(): array {
    return ['' => '- Same as the heading level -'] + static::levelOptions() + [self::HIDDEN => 'Hidden (screen readers only)'];
  }

  /**
   * Highlight options, with "None" first.
   */
  public static function highlightOptions(): array {
    return ['' => 'None'] + self::HIGHLIGHTS;
  }

  /**
   * Reads a heading level: '1'..'6', 1..6 or 'h1'..'h6'; NULL otherwise.
   */
  public static function levelValue(mixed $value): ?string {
    if (!is_scalar($value)) {
      return NULL;
    }
    $value = strtolower(trim((string) $value));
    if (str_starts_with($value, 'h')) {
      $value = substr($value, 1);
    }
    return preg_match('/^[1-6]$/', $value) ? $value : NULL;
  }

  /**
   * Cleans heading settings, reading older shapes too.
   *
   * @param mixed $values
   *   Stored or submitted settings (any array holding the keys).
   * @param array $defaults
   *   Defaults for missing keys (for example a different default level).
   *
   * @return array
   *   Exactly the six KEYS.
   */
  public static function normalize(mixed $values, array $defaults = []): array {
    $values = is_array($values) ? $values : [];
    $defaults += static::defaults();
    // Older nested shape: heading => [title, level, display, highlight,
    // align_center].
    if (isset($values['heading']) && is_array($values['heading'])) {
      $old = $values['heading'];
      $values['heading'] = $old['title'] ?? ($old['text'] ?? (is_string($old['heading'] ?? NULL) ? $old['heading'] : ''));
      foreach (['heading_level', 'heading_display', 'heading_highlight', 'heading_center', 'heading_none'] as $key) {
        if (!array_key_exists($key, $values) && array_key_exists($key, $old)) {
          $values[$key] = $old[$key];
        }
      }
      $map = [
        'level' => 'heading_level',
        'display' => 'heading_display',
        'highlight' => 'heading_highlight',
        'align_center' => 'heading_center',
      ];
      foreach ($map as $from => $to) {
        if (!array_key_exists($to, $values) && array_key_exists($from, $old)) {
          $values[$to] = $old[$from];
        }
      }
    }
    if (!array_key_exists('heading', $values) && array_key_exists('heading_text', $values)) {
      $values['heading'] = $values['heading_text'];
    }
    if (!array_key_exists('heading_none', $values)) {
      if (array_key_exists('show_heading', $values)) {
        $values['heading_none'] = empty($values['show_heading']);
      }
    }
    if (!empty($values['heading_hidden']) && empty($values['heading_display'])) {
      $values['heading_display'] = self::HIDDEN;
    }
    $values += $defaults;
    $text = is_scalar($values['heading']) ? (string) $values['heading'] : '';
    $level = static::levelValue($values['heading_level']) ?? static::levelValue($defaults['heading_level']) ?? '2';
    $display = (string) $values['heading_display'];
    if ($display !== self::HIDDEN) {
      $display = static::levelValue($display) ?? '';
    }
    $highlight = is_scalar($values['heading_highlight']) ? (string) $values['heading_highlight'] : '';
    return [
      'heading' => mb_substr(trim(preg_replace('/\s+/u', ' ', $text) ?? ''), 0, 255),
      'heading_level' => $level,
      'heading_display' => $display,
      // 1.4.2: a palette ref from the picker is saved as the theme name.
      // 1.5.0: other palette refs (every visible group) are kept as refs.
      'heading_highlight' => isset(self::HIGHLIGHTS[$highlight]) ? $highlight : (ComponentColors::isRef($highlight) ? ComponentColors::key($highlight, 'highlight') : ''),
      'heading_center' => !empty($values['heading_center']),
      'heading_none' => !empty($values['heading_none']),
    ];
  }

  /**
   * Applies the shared empty-title fallback and "No heading".
   *
   * @param array $values
   *   Settings (normalized or not).
   * @param string $label
   *   The block Title (label); '' when there is none.
   * @param bool $label_shown
   *   TRUE when the core title is printed separately (no fallback then).
   *
   * @return array
   *   Normalized settings plus 'text' (the heading to print, '' for none)
   *   and 'from_label' (TRUE when the block Title is used).
   */
  public static function resolve(array $values, string $label = '', bool $label_shown = FALSE): array {
    $values = static::normalize($values);
    $text = $values['heading'];
    $from_label = FALSE;
    if ($values['heading_none']) {
      $text = '';
    }
    elseif ($text === '' && !$label_shown && trim($label) !== '') {
      $text = trim($label);
      $from_label = TRUE;
    }
    return $values + ['text' => $text, 'from_label' => $from_label];
  }

  /**
   * Render values for templates.
   *
   * @param array $values
   *   Settings (normalized or resolved).
   *
   * @return array
   *   - level: 'h1' to 'h6'.
   *   - sub_level: tag for headings inside the block: one below the
   *     heading, or the heading's level when none is printed; at most 'h6'.
   *   - sub2_level: one below sub_level, at most 'h6'.
   *   - classes: the heading classes as a string (may be empty).
   *   - class_list: the same as a list.
   *   - text: the heading text to print ('' for none).
   *   - style: inline style for the component root ('' unless the
   *     highlight is a palette ref; 1.5.0).
   */
  public static function props(array $values): array {
    $text = array_key_exists('text', $values) ? (string) $values['text'] : NULL;
    $values = static::normalize($values);
    if ($text === NULL) {
      $text = $values['heading_none'] ? '' : $values['heading'];
    }
    $n = (int) $values['heading_level'];
    $sub = $text !== '' ? min(6, $n + 1) : $n;
    $classes = [];
    if ($values['heading_display'] === self::HIDDEN) {
      $classes[] = 'visually-hidden';
    }
    elseif ($values['heading_display'] !== '') {
      $classes[] = 'meckco-heading-' . $values['heading_display'];
    }
    $style = '';
    if ($values['heading_highlight'] !== '' && $values['heading_display'] !== self::HIDDEN && ComponentColors::isRef($values['heading_highlight'])) {
      // 1.5.0: a palette ref (not a theme class). The bar reads
      // --meck-block-highlight, printed on the component root.
      $classes[] = 'meckco-highlight';
      $classes[] = 'meckco-highlight--block';
      $style = ComponentColors::blockStyle(['highlight' => $values['heading_highlight']]);
    }
    elseif ($values['heading_highlight'] !== '' && $values['heading_display'] !== self::HIDDEN) {
      $classes[] = 'meckco-highlight';
      $classes[] = $values['heading_highlight'];
      // The theme styles the black bar as text-color-cool-black only, so a
      // saved "text-color-black" got no theme color (1.4.2 fix). Both
      // classes paint the same #333333.
      if ($values['heading_highlight'] === 'text-color-black') {
        $classes[] = 'text-color-cool-black';
      }
    }
    if ($values['heading_center']) {
      $classes[] = 'meckco-heading-text-align--center';
    }
    return [
      'level' => 'h' . $n,
      'sub_level' => 'h' . $sub,
      'sub2_level' => 'h' . min(6, $sub + 1),
      'classes' => implode(' ', $classes),
      'class_list' => $classes,
      'text' => $text,
      // 1.5.0: '' or "--meck-block-highlight: var(...)" for the component
      // root (a palette-ref highlight only).
      'style' => $style,
    ];
  }

  /**
   * Builds the heading element, or [] when there is no heading.
   *
   * @param array $values
   *   Settings (normalized or resolved).
   * @param array $options
   *   - id: HTML id (for aria-labelledby).
   *   - classes: extra classes.
   *   - text: heading text to use instead of the settings.
   */
  public static function build(array $values, array $options = []): array {
    if (isset($options['text'])) {
      $values['text'] = (string) $options['text'];
    }
    $props = static::props($values);
    if (trim($props['text']) === '') {
      return [];
    }
    $classes = array_merge(array_map([Html::class, 'getClass'], $options['classes'] ?? []), $props['class_list']);
    $attributes = [];
    if ($classes) {
      $attributes['class'] = array_values(array_unique($classes));
    }
    if (!empty($options['id'])) {
      $attributes['id'] = Html::cleanCssIdentifier((string) $options['id']);
    }
    if ($props['style'] !== '') {
      // A palette-ref highlight colors its own bar (1.5.0).
      $attributes['style'] = $props['style'];
    }
    return [
      '#type' => 'html_tag',
      '#tag' => $props['level'],
      '#value' => Html::escape(trim($props['text'])),
      '#attributes' => $attributes,
      '#attached' => static::attached(),
    ];
  }

  /**
   * Relabels core's block Title as "Admin label (editors only)".
   *
   * Call it from a component block's buildConfigurationForm() after
   * parent::buildConfigurationForm(). Core's "Display title" checkbox is
   * hidden: the component prints its own heading, so a core title would
   * print the text twice. Its saved value is kept, so blocks saved with it
   * checked are handled by the component's blockSubmit() as before. Only
   * labels and visibility change: no form values, config or stored data.
   *
   * @param array $form
   *   The block configuration form.
   */
  public static function adminLabelField(array &$form): void {
    if (isset($form['label'])) {
      $form['label']['#title'] = new TranslatableMarkup('Admin label (editors only)');
      $form['label']['#description'] = new TranslatableMarkup('Names this block in Layout Builder. Visitors see it only when the Title in "Title and intro" is empty and "No heading" is not checked.');
    }
    if (isset($form['label_display'])) {
      $form['label_display']['#access'] = FALSE;
    }
  }

  /**
   * The shared heading CSS library, as #attached.
   */
  public static function attached(): array {
    return ['library' => ['meck_component_base/heading']];
  }

  /**
   * The six form elements, with the shared labels and help.
   *
   * @param array $values
   *   Current settings.
   * @param array $options
   *   - title_help: one component-specific sentence added to the Title
   *     help (for example 'Use the project name.').
   *   - maxlength: Title maxlength (default 255).
   *   - min_level: lowest allowed level (default 1).
   *   - group: TRUE to wrap the elements in the open "Title and intro"
   *     details element (#tree), FALSE to return them flat.
   *   - weight: weight of the details element.
   *   - label_fallback: FALSE for field formatters (no Admin label).
   *   - color_picker: show the MeckNC Colors picker for Highlight when
   *     meck_colors is enabled (1.4.2; default TRUE since 1.5.0, so every
   *     component's heading uses it; FALSE keeps the select). Without
   *     meck_colors the select shows. Both save the same values.
   */
  public static function formElements(array $values, array $options = []): array {
    $values = static::normalize($values);
    $options += [
      'title_help' => '',
      'maxlength' => 255,
      'min_level' => 1,
      'group' => FALSE,
      'weight' => -50,
      'label_fallback' => TRUE,
      'color_picker' => TRUE,
    ];
    $t = static fn(string $text): TranslatableMarkup => new TranslatableMarkup($text);
    $translate = static function (array $options) use ($t): array {
      return array_map(static fn($label) => $t((string) $label), $options);
    };
    // Field formatters have no Admin label to fall back to.
    $title_help = $t($options['label_fallback'] ? self::HELP['heading'] : self::HELP['heading_formatter']);
    if ($options['title_help'] !== '') {
      // phpcs:ignore Drupal.Semantics.FunctionT.NotLiteralString
      $title_help = new TranslatableMarkup('@extra @help', ['@extra' => $options['title_help'], '@help' => $title_help]);
    }
    $elements = [
      'heading' => [
        '#type' => 'textfield',
        '#title' => $t(self::LABELS['heading']),
        '#default_value' => $values['heading'],
        '#maxlength' => (int) $options['maxlength'],
        '#description' => $title_help,
        '#weight' => -10,
      ],
      'heading_level' => [
        '#type' => 'select',
        '#title' => $t(self::LABELS['heading_level']),
        '#options' => static::levelOptions((int) $options['min_level']),
        '#default_value' => $values['heading_level'],
        '#description' => $t(self::HELP['heading_level']),
        '#weight' => -9,
      ],
      'heading_display' => [
        '#type' => 'select',
        '#title' => $t(self::LABELS['heading_display']),
        '#options' => $translate(static::displayOptions()),
        '#default_value' => $values['heading_display'],
        '#description' => $t(self::HELP['heading_display']),
        '#weight' => -8,
      ],
      'heading_highlight' => [
        '#type' => 'select',
        '#title' => $t(self::LABELS['heading_highlight']),
        '#options' => $translate(static::highlightOptions()),
        '#default_value' => $values['heading_highlight'],
        '#description' => $t(self::HELP['heading_highlight']),
        '#weight' => -7,
      ],
      'heading_center' => [
        '#type' => 'checkbox',
        '#title' => $t(self::LABELS['heading_center']),
        '#default_value' => $values['heading_center'],
        '#weight' => -6,
      ],
      'heading_none' => [
        '#type' => 'checkbox',
        '#title' => $t(self::LABELS['heading_none']),
        '#default_value' => $values['heading_none'],
        '#description' => $t(self::HELP['heading_none']),
        '#weight' => -5,
      ],
    ];
    if ($options['color_picker']) {
      $picker = ComponentColors::element('highlight', $values['heading_highlight'], [
        '#title' => $t(self::LABELS['heading_highlight']),
        '#description' => $t(self::HELP['heading_highlight']),
        '#weight' => -7,
      ]);
      if ($picker) {
        $elements['heading_highlight'] = $picker;
      }
    }
    if (!$options['group']) {
      return $elements;
    }
    return [
      '#type' => 'details',
      '#title' => $t(self::LABELS['group']),
      '#open' => TRUE,
      '#tree' => TRUE,
      '#weight' => $options['weight'],
      '#attributes' => ['class' => ['meck-heading-settings']],
    ] + $elements;
  }

  /**
   * Element validate: saves the group's six values next to the group.
   *
   * Formatter settings are saved from the form values as they are, so the
   * "Title and intro" group would otherwise be stored as one nested value.
   */
  public static function flattenGroupValues(array &$element, FormStateInterface $form_state): void {
    $parents = $element['#parents'];
    $values = static::fromForm((array) $form_state->getValue($parents));
    $base = array_slice($parents, 0, -1);
    foreach ($values as $key => $value) {
      $form_state->setValue(array_merge($base, [$key]), $value);
    }
    $form_state->unsetValue($parents);
  }

  /**
   * The six fields in the spec-builder format used by the spec family.
   *
   * @param string $group
   *   The spec group the fields belong to (usually 'intro').
   * @param array $options
   *   - title_help, maxlength, min_level: as in formElements().
   */
  public static function specFields(string $group = 'intro', array $options = []): array {
    $options += ['title_help' => '', 'maxlength' => 150, 'min_level' => 1];
    $help = trim($options['title_help'] . ' ' . self::HELP['heading']);
    return [
      'heading' => [
        'type' => 'text',
        'title' => self::LABELS['heading'],
        'description' => $help,
        'maxlength' => (int) $options['maxlength'],
        'group' => $group,
      ],
      'heading_level' => [
        'type' => 'select',
        'title' => self::LABELS['heading_level'],
        'options' => static::levelOptions((int) $options['min_level']),
        'default' => '2',
        'description' => self::HELP['heading_level'],
        'group' => $group,
      ],
      'heading_display' => [
        'type' => 'select',
        'title' => self::LABELS['heading_display'],
        'options' => static::displayOptions(),
        'default' => '',
        'description' => self::HELP['heading_display'],
        'group' => $group,
      ],
      'heading_highlight' => [
        'type' => 'select',
        // 1.4.2 spec builders show the palette picker for this field.
        'color_role' => 'highlight',
        'title' => self::LABELS['heading_highlight'],
        'options' => static::highlightOptions(),
        'default' => '',
        'description' => self::HELP['heading_highlight'],
        'group' => $group,
      ],
      'heading_center' => [
        'type' => 'checkbox',
        'title' => self::LABELS['heading_center'],
        'default' => FALSE,
        'group' => $group,
      ],
      'heading_none' => [
        'type' => 'checkbox',
        'title' => self::LABELS['heading_none'],
        'description' => self::HELP['heading_none'],
        'default' => FALSE,
        'group' => $group,
      ],
    ];
  }

  /**
   * Validates a form's heading values (shared wording).
   *
   * Nothing is required; this only checks the select values, so it never
   * blocks a save. Returns normalized values to store.
   */
  public static function fromForm(array $submitted): array {
    return static::normalize(array_intersect_key($submitted, array_flip(self::KEYS)));
  }

  /**
   * One line for formatter and admin summaries.
   */
  public static function summary(array $values): TranslatableMarkup {
    $values = static::normalize($values);
    if ($values['heading_none']) {
      return new TranslatableMarkup('No heading');
    }
    if ($values['heading'] === '') {
      return new TranslatableMarkup('Heading: block Title (H@level)', ['@level' => $values['heading_level']]);
    }
    return new TranslatableMarkup('Heading: @title (H@level)', [
      '@title' => $values['heading'],
      '@level' => $values['heading_level'],
    ]);
  }

  /**
   * Moves heading settings from older keys to the six shared keys.
   *
   * For update hooks. Reads any older shape (see normalize()), writes the
   * six keys into $settings and removes the old keys listed in $remove.
   *
   * @param array $settings
   *   The array that holds the heading settings.
   * @param array $old
   *   The old heading values, in any shape normalize() reads; NULL to read
   *   them from $settings itself.
   * @param string[] $remove
   *   Old keys to remove from $settings.
   *
   * @return array
   *   The changed settings.
   */
  public static function migrate(array $settings, ?array $old = NULL, array $remove = []): array {
    $new = static::upgrade($old ?? $settings);
    foreach ($remove as $key) {
      unset($settings[$key]);
    }
    return array_merge($settings, $new);
  }

  /**
   * Normalizes older settings so they render the same under the new rules.
   *
   * Before 1.2.0, "No heading" only stopped the block Title fallback: a
   * filled-in title still printed. Now "No heading" always means no
   * heading, so a saved title plus "No heading" becomes "No heading" off.
   * Only settings that had the old heading_none key are changed; older
   * show_heading / heading_hidden settings already hid a filled-in title.
   */
  public static function upgrade(array $old): array {
    $new = static::normalize($old);
    if (array_key_exists('heading_none', $old) && $new['heading_none'] && $new['heading'] !== '') {
      $new['heading_none'] = FALSE;
    }
    return $new;
  }

  /**
   * Moves the older nested heading settings onto the six shared keys.
   *
   * For update hooks of components that stored
   * heading => [title, level, display, highlight, align_center] (plus an
   * optional top-level heading_none). Those components always printed the
   * meckco-heading-N class, even with "Same as heading level", so an empty
   * display style is saved as the heading level: the page keeps the same
   * markup.
   *
   * @param array $settings
   *   Block configuration or formatter settings.
   *
   * @return array
   *   The settings with the six shared keys and no nested heading.
   */
  public static function migrateNested(array $settings): array {
    if (!isset($settings['heading']) || !is_array($settings['heading'])) {
      return array_merge($settings, static::upgrade($settings));
    }
    $nested = $settings['heading'];
    if (array_key_exists('heading', $nested) || array_key_exists('heading_level', $nested)) {
      // Already the shared keys, but nested (an older update hook ran
      // after this module was updated).
      $old = array_intersect_key($nested, array_flip(self::KEYS));
      $old['heading'] = is_scalar($old['heading'] ?? '') ? (string) ($old['heading'] ?? '') : '';
    }
    else {
      $old = [
        'heading' => $nested['title'] ?? '',
        'heading_level' => $nested['level'] ?? '2',
        'heading_display' => $nested['display'] ?? '',
        'heading_highlight' => $nested['highlight'] ?? '',
        'heading_center' => !empty($nested['align_center']),
      ];
    }
    if (array_key_exists('heading_none', $settings)) {
      $old['heading_none'] = !empty($settings['heading_none']);
    }
    $new = static::upgrade($old);
    if ($new['heading_display'] === '') {
      $new['heading_display'] = $new['heading_level'];
    }
    unset($settings['heading']);
    return array_merge($settings, $new);
  }

}
