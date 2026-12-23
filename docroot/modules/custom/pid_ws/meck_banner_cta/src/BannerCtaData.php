<?php

declare(strict_types=1);

namespace Drupal\meck_banner_cta;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_buttons\ButtonStyles;
use Drupal\meck_colors\ColorMath;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\LinkField;

/**
 * Banner CTA settings: defaults, cleaning, checks and colors.
 */
final class BannerCtaData {

  /**
   * Field length limits.
   */
  public const MAX_LENGTH = [
    'heading' => 80,
    'subheading' => 140,
    'button_text' => 40,
  ];

  /**
   * The text color fields; empty means automatic.
   */
  public const TEXT_COLORS = ['heading_color', 'subheading_color'];

  /**
   * The light blue background of the first Figma version.
   *
   * Figma's #EBF0F8 is not a palette color; this shade is the closest.
   */
  public const DEFAULT_BG = 'county_2027/periwinkle:light-6';

  /**
   * Automatic text colors on light backgrounds, when they are readable.
   */
  public const AUTO = [
    'heading_color' => 'county_2027/bright_blue',
    'subheading_color' => 'county_2027/county_dark_blue:dark-3',
  ];

  /**
   * Palette white and black, the other automatic text colors.
   */
  public const WHITE = 'county_2027/white';
  public const BLACK = 'county_2027/black';

  /**
   * Lowest text contrast (WCAG 1.4.3, at any heading size).
   */
  public const MIN_CONTRAST = 4.5;

  /**
   * Block defaults.
   */
  public static function defaults(): array {
    return [
      'heading' => '',
      'heading_level' => '2',
      'heading_display' => '3',
      'subheading' => '',
      'button_text' => '',
      'link' => '',
      'button_style' => 'solid',
      'button_tone' => 'navy',
      'bg_color' => self::DEFAULT_BG,
      'heading_color' => '',
      'subheading_color' => '',
    ];
  }

  /**
   * Heading style options: same as the level, or look like H1 to H6.
   */
  public static function displayOptions(): array {
    $options = Heading::displayOptions();
    unset($options[Heading::HIDDEN]);
    return $options;
  }

  /**
   * Saved or submitted settings with unknown values set to their default.
   */
  public static function normalize(array $data): array {
    $d = static::defaults();
    $out = [];
    foreach ($d as $key => $default) {
      $value = $data[$key] ?? $default;
      $out[$key] = is_scalar($value) ? trim((string) $value) : $default;
    }
    foreach (array_keys(self::MAX_LENGTH) as $key) {
      $out[$key] = trim((string) preg_replace('/\s+/u', ' ', $out[$key]));
    }
    $allowed = [
      'heading_level' => array_map('strval', array_keys(Heading::levelOptions())),
      'heading_display' => array_map('strval', array_keys(static::displayOptions())),
      'button_style' => ['solid', 'white'],
      'button_tone' => array_keys(ButtonStyles::TONES),
    ];
    foreach ($allowed as $key => $values) {
      if (!in_array($out[$key], $values, TRUE)) {
        $out[$key] = $d[$key];
      }
    }
    if (static::hex($out['bg_color']) === NULL) {
      $out['bg_color'] = $d['bg_color'];
    }
    foreach (self::TEXT_COLORS as $key) {
      if (static::hex($out[$key]) === NULL) {
        $out[$key] = '';
      }
    }
    return $out;
  }

  /**
   * The hex of a palette ref, or NULL.
   */
  public static function hex(string $ref): ?string {
    return $ref === '' ? NULL : \Drupal::service('meck_colors.palette')->hex($ref);
  }

  /**
   * The CSS variable of a palette ref.
   */
  public static function css(string $ref): string {
    return (string) \Drupal::service('meck_colors.palette')->cssVar($ref);
  }

  /**
   * TRUE when text in one palette color is readable on another.
   */
  public static function readable(string $text, string $bg): bool {
    $text = static::hex($text);
    $bg = static::hex($bg);
    return $text !== NULL && $bg !== NULL && ColorMath::contrast($text, $bg) >= self::MIN_CONTRAST;
  }

  /**
   * The text color to print: the pick when readable, else automatic.
   *
   * Automatic is County blue on light backgrounds, otherwise white or black,
   * whichever has more contrast (always 4.5:1 or better).
   */
  public static function textColor(array $data, string $field): string {
    $bg = $data['bg_color'];
    if ($data[$field] !== '' && static::readable($data[$field], $bg)) {
      return $data[$field];
    }
    // Both blues or neither, so the two lines always go together.
    if (static::readable(self::AUTO['heading_color'], $bg)) {
      return self::AUTO[$field];
    }
    return ColorMath::bestText((string) static::hex($bg))['name'] === 'white' ? self::WHITE : self::BLACK;
  }

  /**
   * Problems that block saving: field => message.
   *
   * @return array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>
   *   Empty when the banner can be saved.
   */
  public static function errors(array $data): array {
    $errors = [];
    if ($data['heading'] === '') {
      $errors['heading'] = new TranslatableMarkup('Enter the heading.');
    }
    if ($data['button_text'] === '') {
      $errors['button_text'] = new TranslatableMarkup('Enter the button text.');
    }
    if ($data['link'] === '') {
      $errors['link'] = new TranslatableMarkup('Choose a page or enter a link for the button.');
    }
    elseif (LinkField::safe($data['link']) === NULL) {
      $errors['link'] = new TranslatableMarkup('Use a page on this site, a path that starts with /, or an https:// address.');
    }
    $names = [
      'heading_color' => new TranslatableMarkup('Heading color'),
      'subheading_color' => new TranslatableMarkup('Subheading color'),
    ];
    foreach ($names as $field => $name) {
      if ($data[$field] !== '' && !static::readable($data[$field], $data['bg_color'])) {
        $errors[$field] = new TranslatableMarkup('@name: this color is hard to read on the background (@ratio, it needs at least 4.5:1). Pick another color, or Automatic.', [
          '@name' => $name,
          '@ratio' => ColorMath::formatRatio(floor(ColorMath::contrast((string) static::hex($data[$field]), (string) static::hex($data['bg_color'])) * 10) / 10),
        ]);
      }
    }
    return $errors;
  }

}
