<?php

declare(strict_types=1);

namespace Drupal\language_access_notice;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\HeadingSettingsTrait;

/**
 * Builds the language access notice component render array.
 */
final class LanguageNoticeRenderer {

  use HeadingSettingsTrait;

  /**
   * Color choices: background, text, link and card accent.
   */
  public const COLORS = [
    'purple' => ['bg' => '#211746', 'fg' => '#ffffff', 'link' => '#ffffff', 'accent' => '#211746'],
    'teal' => ['bg' => '#00768a', 'fg' => '#ffffff', 'link' => '#ffffff', 'accent' => '#00768a'],
    'logo-blue' => ['bg' => '#001e62', 'fg' => '#ffffff', 'link' => '#ffffff', 'accent' => '#001e62'],
    'light-gold' => ['bg' => '#ffffff', 'fg' => '#333333', 'link' => '#00768a', 'accent' => '#c1962e'],
    'faded-purple' => ['bg' => '#f5f5fa', 'fg' => '#211746', 'link' => '#211746', 'accent' => '#211746'],
  ];

  /**
   * Plain accent colors offered (theme names, 1.0.6), in list order.
   */
  public const ACCENTS = [
    'primary-color-purple',
    'primary-color-teal',
    'secondary-color-logo-blue',
  ];

  /**
   * The two edge styles (not plain colors): key => label.
   */
  public const STYLES = [
    'light-gold' => 'White with a gold edge',
    'faded-purple' => 'Faded purple with a purple edge',
  ];

  /**
   * Theme name => the CSS modifier (lan--c-*) and COLORS key.
   *
   * The modifiers keep their 1.0.5 names, so the markup is unchanged.
   */
  public const ACCENT_CLASSES = [
    'primary-color-purple' => 'purple',
    'primary-color-teal' => 'teal',
    'secondary-color-logo-blue' => 'logo-blue',
  ];

  /**
   * The COLORS key for a saved accent (theme name, ref, style or 1.0.5 name).
   */
  public static function accentKey(mixed $value): string {
    if (is_string($value) && isset(self::STYLES[$value])) {
      return $value;
    }
    $name = ComponentColors::key($value, 'accent', TRUE, self::ACCENTS);
    return self::ACCENT_CLASSES[$name] ?? 'purple';
  }

  /**
   * Placeholder shown for [phone] while no number is set.
   */
  public const PHONE_PLACEHOLDER = 'XXX-XXX-XXXX';

  /**
   * Builds the render array.
   *
   * @param array $section
   *   Normalized settings.
   * @param string $seed
   *   Seed for the HTML ID.
   */
  public static function build(array $section, string $seed): array {
    $cacheability = new CacheableMetadata();
    $phone = trim((string) $section['phone']);
    $tel = static::telHref($phone);
    $languages = [];
    foreach ($section['languages'] ?? [] as $item) {
      if (LanguageNoticeData::isEmptyItem('languages', $item)) {
        continue;
      }
      $code = LanguageNoticeSpec::langCode($item);
      $known = LanguageNoticeSpec::LANGUAGES[$item['code']] ?? ['', ''];
      $native = $item['native'] !== '' ? $item['native'] : $known[0];
      if ($native === '' || $item['text'] === '' && $section['layout'] === 'full') {
        continue;
      }
      $url = $item['link_url'] !== '' ? LanguageNoticeData::safeUrl($item['link_url']) : NULL;
      $languages[] = [
        'lang' => $code,
        'dir' => $code !== '' ? LanguageNoticeSpec::dir($code) : 'ltr',
        'native' => $native,
        'english' => $item['english'] !== '' ? $item['english'] : $known[1],
        'parts' => $parts = static::parts($item['text']),
        // 1.0.2: a card whose text has no [phone] still gets the tel: link,
        // so the interpreter number is in every language card.
        'has_phone' => in_array(TRUE, array_column($parts, 'phone'), TRUE),
        'url' => $url,
        'link_text' => $item['link_text'],
      ];
    }
    if (!$languages) {
      $build = [];
      $cacheability->applyTo($build);
      return $build;
    }
    $hash = substr(hash('sha256', $seed), 0, 8);
    $id = Html::getUniqueId('lan-' . $hash);
    $heading = static::headingProps($section);
    $color = static::accentKey($section['color']);

    $buttons = [];
    foreach (['button1' => 'primary', 'button2' => 'secondary'] as $b => $style) {
      $url = LanguageNoticeData::safeUrl($section[$b . '_url']);
      if ($url !== NULL && $section[$b . '_text'] !== '') {
        $built = ButtonStyles::build($style, $section[$b . '_color'], 'lan', '#ffffff');
        $buttons[] = ['text' => $section[$b . '_text'], 'url' => $url, 'classes' => implode(' ', $built['classes']), 'style' => $built['style']];
      }
    }

    $build = [
      '#type' => 'component',
      '#component' => 'language_access_notice:language-notice',
      '#attached' => static::headingAttached(),
      '#props' => [
        'id' => $id,
        'title' => $section['heading'],
        'title_level' => $heading['level'],
        'heading_classes' => $heading['classes'],
        'sub_level' => $heading['sub_level'],
        'intro' => $section['intro'],
        'phone' => $phone,
        'tel' => $tel,
        'phone_label' => $section['phone_label'],
        'placeholder' => static::PHONE_PLACEHOLDER,
        'sample' => (bool) $section['sample'],
        'layout' => $section['layout'] === 'banner' ? 'banner' : 'full',
        'color' => $color,
        // Theme-independent root picks (palette heading highlight): inline
        // --meck-block-* only, '' for defaults.
        'block_style' => static::rootStyle($section),
        'languages' => $languages,
        'buttons' => $buttons,
        'labels' => [
          'grid' => (string) t('Notice in other languages'),
          'langs' => (string) t('Languages'),
          'sample' => (string) t('Sample text:'),
          'sample_body' => (string) t('these translations have not yet been reviewed by a qualified translator.'),
        ],
      ],
    ];
    if (!ButtonStyles::themeHasMeckButtons() && $buttons) {
      $build['#attached']['library'][] = 'language_access_notice/button_fallback';
    }
    $cacheability->addCacheContexts(['theme']);
    $cacheability->applyTo($build);
    return $build;
  }

  /**
   * Splits a notice on [phone] tokens.
   *
   * @return list<array{text: string, phone: bool}>
   *   Text parts; phone is TRUE where the number goes.
   */
  public static function parts(string $text): array {
    $out = [];
    foreach (preg_split('/(\[phone\])/i', trim($text), -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [] as $part) {
      $is_phone = strcasecmp($part, '[phone]') === 0;
      $out[] = ['text' => $is_phone ? '' : $part, 'phone' => $is_phone];
    }
    return $out;
  }

  /**
   * A tel: link for a phone number (US numbers get +1), or ''.
   */
  public static function telHref(string $phone): string {
    if ($phone === '') {
      return '';
    }
    $plus = str_starts_with(trim($phone), '+');
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    if (strlen($digits) < 3) {
      return '';
    }
    if (!$plus && strlen($digits) === 10) {
      return 'tel:+1' . $digits;
    }
    return 'tel:' . ($plus ? '+' : '') . $digits;
  }

}
