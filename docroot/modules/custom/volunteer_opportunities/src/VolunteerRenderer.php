<?php

declare(strict_types=1);

namespace Drupal\volunteer_opportunities;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Builds the volunteer opportunities render array.
 */
final class VolunteerRenderer {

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
   * Accent settings.
   */
  public const ACCENTS = ['primary-color-purple', 'primary-color-teal', 'secondary-color-logo-blue', 'secondary-color-green', 'secondary-color-gold', 'primary-color-poppy-red-adjusted'];

  /**
   * Builds the block.
   */
  public static function build(array $section, string $seed, ?\DateTimeImmutable $today = NULL): array {
    $cacheability = new CacheableMetadata();
    $today ??= new \DateTimeImmutable('today');
    $ymd = $today->format('Y-m-d');
    $hide_past = !empty($section['hide_past']);
    $bg = static::BACKGROUNDS[$section['background']] ?? '#ffffff';
    $primary = ButtonStyles::build('primary', $section['button_color'], 'vol', '#ffffff');
    $secondary = ButtonStyles::build('secondary', $section['button_color'], 'vol', '#ffffff');
    $signup = $section['signup_text'] ?: (string) new TranslatableMarkup('Sign up');
    $waitlist = $section['waitlist_text'] ?: (string) new TranslatableMarkup('Join waitlist');
    $cards = [];
    $cats = [];
    $has_dates = FALSE;
    foreach ($section['items'] ?? [] as $d) {
      if (VolunteerData::isEmptyItem('items', $d)) {
        continue;
      }
      if ($d['last_day'] !== '') {
        $has_dates = TRUE;
        if ($hide_past && $d['last_day'] < $ymd) {
          continue;
        }
      }
      $total = $d['spots_total'] === '' ? NULL : max(0, (int) $d['spots_total']);
      $taken = $total === NULL ? 0 : min($total, max(0, (int) ($d['spots_taken'] ?: 0)));
      $full = $total !== NULL && $taken >= $total;
      if ($full && $section['when_full'] === 'hide') {
        continue;
      }
      $cat = trim($d['category']);
      $key = '';
      if ($cat !== '') {
        $key = trim(preg_replace('/[^a-z0-9]+/', '-', mb_strtolower($cat)) ?? '', '-') ?: 'c' . substr(hash('sha256', mb_strtolower($cat)), 0, 8);
        $cats[$key] ??= $cat;
      }
      $button = NULL;
      if (!$full) {
        $url = VolunteerData::safeUrl($d['signup_url']);
        if ($url !== NULL) {
          $button = ['text' => $signup, 'url' => $url, 'classes' => implode(' ', $primary['classes']), 'style' => $primary['style']];
        }
      }
      elseif ($section['when_full'] === 'waitlist') {
        $url = VolunteerData::safeUrl($d['waitlist_url']) ?? VolunteerData::safeUrl($d['signup_url']);
        if ($url !== NULL) {
          $button = ['text' => $waitlist, 'url' => $url, 'classes' => implode(' ', $secondary['classes']), 'style' => $secondary['style']];
        }
      }
      $left = $total === NULL ? NULL : $total - $taken;
      $cards[] = [
        'title' => $d['title'],
        'cat' => $key,
        'category' => $cat,
        'department' => $d['department'],
        'summary' => $d['summary'],
        'facts' => array_values(array_filter([
          ['label' => (string) new TranslatableMarkup('When'), 'value' => $d['when']],
          ['label' => (string) new TranslatableMarkup('Time'), 'value' => $d['commitment']],
          ['label' => (string) new TranslatableMarkup('Where'), 'value' => $d['where']],
        ], static fn (array $f): bool => trim((string) $f['value']) !== '')),
        'last_day' => $d['last_day'],
        'spots' => $total === NULL ? '' : ($full ? (string) new TranslatableMarkup('Full') : (string) new TranslatableMarkup('@left of @total spots left', ['@left' => $left, '@total' => $total])),
        'filled' => $total ? round($taken / $total * 100) : 0,
        'full' => $full,
        'button' => $button,
      ];
    }
    if ($has_dates && $hide_past) {
      $cacheability->setCacheMaxAge(max(60, $today->modify('+1 day')->getTimestamp() - \Drupal::time()->getRequestTime()));
    }
    $empty = trim($section['empty_text'] ?? '');
    if (!$cards && $empty === '') {
      $build = [];
      $cacheability->applyTo($build);
      return $build;
    }
    asort($cats, SORT_NATURAL | SORT_FLAG_CASE);
    $chips = [];
    foreach ($cats as $key => $label) {
      $chips[] = ['key' => $key, 'label' => $label];
    }
    $heading = static::headingProps($section);
    $accent = in_array($section['accent'], static::ACCENTS, TRUE) ? $section['accent'] : 'primary-color-purple';
    $build = [
      '#type' => 'component',
      '#component' => 'volunteer_opportunities:volunteer-opportunities',
      '#props' => [
        'id' => Html::getUniqueId('vol-' . substr(hash('sha256', $seed), 0, 8)),
        'title' => $section['heading'],
        'title_level' => $heading['level'],
        'heading_classes' => $heading['classes'],
        'sub_level' => $heading['sub_level'],
        'intro' => $section['intro'],
        'background_class' => static::backgroundClass($section['background']),
        'accent' => $accent,
        'columns' => in_array($section['columns'], ['1', '2', '3'], TRUE) ? $section['columns'] : '3',
        'chips' => !empty($section['show_filter']) && count($chips) > 1 ? $chips : [],
        'filter_label' => $section['filter_label'] ?: (string) new TranslatableMarkup('Filter by category'),
        'cards' => $cards,
        'today' => $ymd,
        'hide_past' => $hide_past,
        'empty' => $empty,
        'bg_hex' => $bg,
      ],
      '#attached' => static::headingAttached(),
    ];
    if (!ButtonStyles::themeHasMeckButtons()) {
      $build['#attached']['library'][] = 'volunteer_opportunities/button_fallback';
    }
    $cacheability->addCacheTags(['config:system.theme']);
    $cacheability->applyTo($build);
    return $build;
  }

}
