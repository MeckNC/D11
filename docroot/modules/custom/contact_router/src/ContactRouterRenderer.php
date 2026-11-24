<?php

declare(strict_types=1);

namespace Drupal\contact_router;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\HeadingSettingsTrait;

/**
 * Builds the contact router render array.
 */
final class ContactRouterRenderer {

  use HeadingSettingsTrait;

  /**
   * Background setting => hex, for button contrast.
   */
  public const BACKGROUNDS = [
    '' => '#ffffff',
    'color-white' => '#ffffff',
    'color-faded-purple' => '#f5f5fa',
    'color-overlay-gray' => '#f5f5f6',
  ];

  /**
   * Builds the block.
   */
  public static function build(array $section, string $seed): array {
    $cacheability = new CacheableMetadata();
    $cacheability->addCacheTags(['config:system.theme']);
    $topics = array_values(array_filter($section['topics'] ?? [], static fn (array $d): bool => !ContactRouterData::isEmptyItem('topics', $d) && trim((string) $d['label']) !== '' && trim((string) $d['department']) !== ''));
    if (!$topics) {
      $build = [];
      $cacheability->applyTo($build);
      return $build;
    }
    $heading = static::headingProps($section);
    $id = Html::getUniqueId('crt-' . substr(hash('sha256', $seed), 0, 8));
    $bg = '#ffffff';
    $primary = ButtonStyles::build('primary', $section['button_color'], 'crt', $bg);
    $secondary = ButtonStyles::build('secondary', $section['button_color'], 'crt', $bg);
    $out = [];
    foreach ($topics as $i => $t) {
      $phone = trim((string) $t['phone']);
      $email = trim((string) $t['email']);
      $form_url = ContactRouterData::safeUrl((string) $t['form_url']);
      $page_url = ContactRouterData::safeUrl((string) $t['page_url']);
      $out[] = [
        'id' => $id . '-o' . ($i + 1),
        'label' => trim((string) $t['label']),
        'hint' => trim((string) $t['hint']),
        'department' => trim((string) $t['department']),
        'office' => trim((string) $t['office']),
        'phone' => $phone !== '' ? PhoneNumber::link($phone) : NULL,
        'email' => $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '',
        'hours' => trim((string) $t['hours']),
        'form' => $form_url !== NULL && trim((string) $t['form_text']) !== '' ? ['url' => $form_url, 'text' => trim((string) $t['form_text']), 'external' => static::external($form_url)] : NULL,
        'page' => $page_url !== NULL && trim((string) $t['page_text']) !== '' ? ['url' => $page_url, 'text' => trim((string) $t['page_text']), 'external' => static::external($page_url)] : NULL,
        'note' => trim((string) $t['note']),
      ];
    }
    $access = NULL;
    if (!empty($section['access_show'])) {
      $interpreter = static::accessLine((string) ($section['interpreter_text'] ?? ''), (string) ($section['interpreter_phone'] ?? ''));
      $tty = static::accessLine((string) ($section['relay_text'] ?? ''), (string) ($section['tty_number'] ?? ''), TRUE);
      if ($interpreter || $tty) {
        $access = ['interpreter' => $interpreter, 'tty' => $tty];
      }
    }
    $build = [
      '#type' => 'component',
      '#component' => 'contact_router:contact-router',
      '#props' => [
        // 1.0.7: '' for the default bar color (same HTML as before).
        // CardBar color plus the theme-independent root picks (palette
        // background, heading highlight); '' for defaults.
        'bar_style' => implode('; ', array_filter([
          CardBar::style($section[CardBar::KEY] ?? ''),
          static::rootStyle($section),
        ])),
        'id' => $id,
        'title' => $section['heading'],
        'title_level' => $heading['level'],
        'sub_level' => $heading['sub_level'],
        'heading_classes' => $heading['classes'],
        'intro' => $section['intro'],
        'background_class' => static::backgroundClass($section['background']),
        'legend' => $section['legend'] ?: 'What do you need help with?',
        'empty_heading' => $section['empty_heading'],
        'empty_prompt' => $section['empty_prompt'],
        'topics' => $out,
        'access' => $access,
        'primary_classes' => implode(' ', $primary['classes']),
        'primary_style' => $primary['style'],
        'secondary_classes' => implode(' ', $secondary['classes']),
        'secondary_style' => $secondary['style'],
      ],
      '#attached' => static::headingAttached(),
    ];
    if (!ButtonStyles::themeHasMeckButtons()) {
      $build['#attached']['library'][] = 'contact_router/button_fallback';
    }
    $cacheability->applyTo($build);
    return $build;
  }

  /**
   * A tel: link for a US phone number ("704-555-0123 x 45" and "311" work too).
   */
  public static function tel(string $phone): string {
    return PhoneNumber::tel($phone);
  }

  /**
   * Splits a sentence on [phone] tokens.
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
   * One interpreter or relay sentence with its tel: link, or NULL.
   *
   * A line with no number is omitted (same as before 1.0.4). If the
   * sentence has no [phone], the number is added at the end. For 711,
   * the "TTY relay" hint is left off when the sentence already says
   * "relay" or "TTY".
   */
  public static function accessLine(string $text, string $phone, bool $relay = FALSE): ?array {
    $text = trim($text);
    $phone = trim($phone);
    if ($phone === '' || !PhoneNumber::isValid($phone)) {
      return NULL;
    }
    $link = PhoneNumber::link($phone);
    if ($relay && $link['hint'] !== '' && $phone === '711' && preg_match('/\b(relay|tty)\b/i', $text)) {
      $link['hint'] = '';
    }
    elseif ($relay && $link['hint'] === '' && $text === '') {
      $link['hint'] = (string) new TranslatableMarkup('TTY relay');
    }
    $parts = static::parts($text);
    $has = in_array(TRUE, array_column($parts, 'phone'), TRUE);
    if ($text === '') {
      $parts = [['text' => '', 'phone' => TRUE]];
    }
    elseif (!$has) {
      $parts[] = ['text' => ' ', 'phone' => FALSE];
      $parts[] = ['text' => '', 'phone' => TRUE];
    }
    return $link + ['parts' => $parts];
  }

  /**
   * Whether a link goes to another site.
   */
  public static function external(string $url): bool {
    if (!preg_match('#^https?://([^/:]+)#i', $url, $m)) {
      return FALSE;
    }
    $host = strtolower($m[1]);
    $here = strtolower((string) (\Drupal::request()->getHost()));
    return $host !== $here && !str_ends_with($host, '.mecknc.gov') && $host !== 'mecknc.gov';
  }

}
