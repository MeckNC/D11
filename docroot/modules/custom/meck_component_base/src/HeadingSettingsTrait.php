<?php

declare(strict_types=1);

namespace Drupal\meck_component_base;

use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Shared heading and color helpers for Mecklenburg components.
 *
 * Replaces the HeadingSettingsTrait that was copied into each component
 * module. Every method works on the six shared heading keys (see
 * \Drupal\meck_component_base\Heading); older shapes are still read.
 * The method names are the ones the copies used, so component code keeps
 * calling static::headingProps(), static::headingForm(),
 * static::buildHeading() and so on.
 */
trait HeadingSettingsTrait {

  /**
   * Heading levels.
   *
   * @var string[]
   */
  public static array $headingLevels = ['1', '2', '3', '4', '5', '6'];

  /**
   * Highlight atom colors (colors.highlight enum).
   *
   * @var string[]
   */
  public static array $headingHighlights = [
    'primary-color-teal',
    'primary-color-poppy-red',
    'primary-color-poppy-red-adjusted',
    'primary-color-purple',
    'text-color-black',
    'text-color-adjusted-cool-gray',
    'text-color-white',
    'secondary-color-cool-gray',
    'secondary-color-gold',
    'secondary-color-blue',
    'secondary-color-green',
    'secondary-color-logo-blue',
  ];

  /**
   * Background colors (colors.bgColor enum, plus white).
   *
   * @var string[]
   */
  public static array $backgroundColors = [
    'color-faded-purple',
    'color-overlay-gray',
    'color-white',
  ];

  /**
   * Accent colors (colors.primaryColor enum).
   *
   * @var string[]
   */
  public static array $accentColors = [
    'primary-color-purple',
    'primary-color-teal',
    'primary-color-poppy-red',
    'primary-color-poppy-red-adjusted',
  ];

  /**
   * Heading render values (level, sub_level, sub2_level, classes, text).
   *
   * @see \Drupal\meck_component_base\Heading::props()
   */
  public static function headingProps(array $section): array {
    return Heading::props($section);
  }

  /**
   * The background class for a background setting.
   *
   * A theme name gives its bg-meckco-* class (styled by the component's
   * own stylesheet, with the theme's hex as fallback). 1.5.0: any other
   * palette ref gives "meck-block-bg"; its color is the --meck-block-bg
   * variable from backgroundStyle() on the component root.
   */
  public static function backgroundClass(string $value): string {
    // 1.4.2: a palette ref maps to the same theme name.
    if (!in_array($value, static::$backgroundColors, TRUE) && ComponentColors::isRef($value)) {
      $key = ComponentColors::key($value, 'background');
      if (ComponentColors::isRef($key)) {
        return 'meck-block-bg';
      }
      $value = $key;
    }
    return in_array($value, static::$backgroundColors, TRUE) ? 'bg-meckco-' . $value : '';
  }

  /**
   * The inline --meck-block-bg for a palette-ref background ('' otherwise).
   */
  public static function backgroundStyle(string $value): string {
    return static::backgroundClass($value) === 'meck-block-bg' ? ComponentColors::blockStyle(['bg' => $value]) : '';
  }

  /**
   * The inline style for a component root (1.5.0, theme-independent).
   *
   * Only non-default picks are printed (rule 3): a palette-ref heading
   * highlight, a palette-ref background and the component's own picks.
   *
   * @param array $section
   *   The saved settings (heading keys and 'background').
   * @param array<string, string> $picks
   *   Block role => saved value ('' for the default), see
   *   ComponentColors::blockStyle().
   */
  public static function rootStyle(array $section, array $picks = []): string {
    $parts = [
      Heading::props($section)['style'],
      static::backgroundStyle((string) ($section['background'] ?? '')),
      ComponentColors::blockStyle($picks),
    ];
    return implode('; ', array_filter($parts, static fn(string $p): bool => $p !== ''));
  }

  /**
   * A checked accent color (primary-color-*), or the default.
   */
  public static function accentColor(string $value, string $default = 'primary-color-purple'): string {
    if (!in_array($value, static::$accentColors, TRUE) && $value !== '') {
      // 1.4.2: a palette ref maps to the same theme name.
      if (ComponentColors::isRef($value)) {
        foreach (static::$accentColors as $name) {
          if (ComponentColors::ref($name) === $value) {
            $value = $name;
          }
        }
      }
    }
    return in_array($value, static::$accentColors, TRUE) ? $value : $default;
  }

  /**
   * Render array #attached for the shared heading styles.
   */
  public static function headingAttached(): array {
    return Heading::attached();
  }

  /**
   * Highlight values and labels.
   */
  public static function headingHighlights(): array {
    return Heading::HIGHLIGHTS;
  }

  /**
   * Default heading settings (the six shared keys).
   */
  public static function headingDefaults(): array {
    return Heading::defaults();
  }

  /**
   * Options for the "Heading level" select.
   */
  public static function headingLevelOptions(): array {
    return Heading::levelOptions();
  }

  /**
   * Options for the "Display heading style" select.
   */
  public static function headingDisplayOptions(): array {
    // phpcs:ignore Drupal.Semantics.FunctionT.NotLiteralString
    return array_map(static fn($label) => new TranslatableMarkup($label), Heading::displayOptions());
  }

  /**
   * Options for the "Highlight" select.
   */
  public static function headingHighlightOptions(): array {
    // phpcs:ignore Drupal.Semantics.FunctionT.NotLiteralString
    return array_map(static fn($label) => new TranslatableMarkup($label), Heading::highlightOptions());
  }

  /**
   * Cleans heading settings; returns the six shared keys.
   */
  public static function normalizeHeading(mixed $values, array $defaults = []): array {
    return Heading::normalize($values, $defaults);
  }

  /**
   * Reads a heading level: '1'..'6', 1..6 or 'h1'..'h6'; NULL otherwise.
   */
  public static function headingLevelValue(mixed $value): ?string {
    return Heading::levelValue($value);
  }

  /**
   * Level of headings inside the component: one below the heading, max 6.
   */
  public static function innerHeadingLevel(array $heading): int {
    return min(6, (int) Heading::normalize($heading)['heading_level'] + 1);
  }

  /**
   * The shared "Title and intro" form group (six heading fields).
   *
   * @param array $heading
   *   Current settings.
   * @param array $options
   *   See Heading::formElements(); 'title_description' is read as
   *   'title_help' for older callers. 'open' is ignored: the group is
   *   always first and open. 'flatten' => TRUE (for formatter settings
   *   forms) saves the six keys next to the group instead of inside it.
   */
  public static function headingForm(array $heading, array $options = []): array {
    if (isset($options['title_description']) && !isset($options['title_help'])) {
      $options['title_help'] = (string) $options['title_description'];
    }
    $flatten = !empty($options['flatten']);
    unset($options['title_description'], $options['inner'], $options['open'], $options['flatten']);
    $element = Heading::formElements($heading, ['group' => TRUE] + $options);
    if ($flatten) {
      $element['#element_validate'][] = [Heading::class, 'flattenGroupValues'];
    }
    return $element;
  }

  /**
   * One summary line for formatter settings summaries.
   */
  public static function headingSummary(array $heading): TranslatableMarkup {
    return Heading::summary($heading);
  }

  /**
   * Builds the heading element, or [] when there is no heading.
   *
   * @param array $heading
   *   Heading settings (normalized or resolved).
   * @param string $id
   *   HTML id for the heading; may be empty.
   * @param string[] $classes
   *   Extra classes.
   * @param string|null $text
   *   Heading text to use instead of the settings.
   */
  public static function buildHeading(array $heading, string $id = '', array $classes = [], ?string $text = NULL): array {
    $options = ['id' => $id, 'classes' => $classes];
    if ($text !== NULL) {
      $options['text'] = $text;
    }
    return Heading::build($heading, $options);
  }

  /**
   * Puts the heading above a rendered component, in a plain div wrapper.
   *
   * @param array $build
   *   The component render array.
   * @param array $heading
   *   Heading settings.
   * @param string $id
   *   HTML id for the heading.
   * @param string|null $text
   *   Heading text to use instead of the settings.
   * @param string|null $prefix
   *   Class prefix: the wrapper gets PREFIX-titled and the heading
   *   PREFIX-title. Defaults to the component module name with dashes
   *   (for example data-stat-cards), the classes the copies printed.
   */
  public static function wrapWithHeading(array $build, array $heading, string $id = '', ?string $text = NULL, ?string $prefix = NULL): array {
    $prefix ??= static::headingClassPrefix();
    $title = static::buildHeading($heading, $id, [$prefix . '-title'], $text);
    if (!$title || !static::hasContent($build)) {
      return $build;
    }
    return [
      '#type' => 'container',
      '#attributes' => ['class' => [$prefix . '-titled']],
      'title' => $title,
      'content' => $build,
    ];
  }

  /**
   * Puts the heading before the first field item of a formatter.
   */
  public static function prependHeadingToItems(array $elements, array $heading, string $id = '', ?string $prefix = NULL): array {
    $keys = array_keys($elements);
    $first = reset($keys);
    if ($first === FALSE) {
      return $elements;
    }
    $elements[$first] = static::wrapWithHeading($elements[$first], $heading, $id, NULL, $prefix);
    return $elements;
  }

  /**
   * The class prefix for wrapped headings: the module name with dashes.
   */
  protected static function headingClassPrefix(): string {
    $parts = explode('\\', static::class);
    return isset($parts[1]) && $parts[0] === 'Drupal' ? str_replace('_', '-', $parts[1]) : 'meck-component';
  }

  /**
   * Whether a render array has something to print.
   */
  protected static function hasContent(array $build): bool {
    $printable = ['#type', '#theme', '#markup', '#plain_text', '#component'];
    foreach (array_keys($build) as $key) {
      if (!str_starts_with((string) $key, '#') || in_array($key, $printable, TRUE)) {
        return TRUE;
      }
    }
    return FALSE;
  }

  /**
   * Whether the active theme is (or is based on) the meck theme.
   */
  protected static function themeHasMeckStyles(): bool {
    if (!\Drupal::hasContainer()) {
      return FALSE;
    }
    $theme = \Drupal::theme()->getActiveTheme();
    $names = array_merge([$theme->getName()], array_keys($theme->getBaseThemeExtensions()));
    return in_array('meck', $names, TRUE);
  }

}
