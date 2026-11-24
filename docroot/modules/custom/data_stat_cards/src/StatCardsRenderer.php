<?php

declare(strict_types=1);

namespace Drupal\data_stat_cards;

use Drupal\Component\Utility\Html;
use Drupal\meck_component_base\ComponentColors;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Builds the render array for a set of stat cards.
 *
 * Uses the SDC data_stat_cards:stat-cards.
 */
final class StatCardsRenderer {

  /**
   * Builds the cards.
   *
   * @param array<string, mixed> $section
   *   Stored (or raw) section configuration.
   * @param string $seed
   *   Stable seed for the HTML id (for example the block UUID).
   * @param array<string, mixed> $heading
   *   Heading settings (HeadingSettingsTrait). When it has no title, a
   *   heading saved in the section by 1.0.x is used.
   *
   * @return array<string, mixed>
   *   A render array; empty (with cache metadata) when there are no cards.
   */
  public static function build(array $section, string $seed, array $heading = []): array {
    $heading = HeadingSettings::normalizeHeading($heading);
    if ($heading['heading'] === '' && ($legacy = StatCardsData::legacyHeading($section))) {
      $heading = $legacy;
    }
    $section = StatCardsData::normalize($section);
    // core.extension: whether the meck theme (Font Awesome) is installed.
    $cache = ['tags' => ['config:data_stat_cards.settings', 'config:core.extension']];
    if (!$section['cards']) {
      return ['#cache' => $cache];
    }
    $id = Html::getUniqueId('dsc-' . substr(hash('sha256', $seed), 0, 10));
    $cards = [];
    $link_cache = new CacheableMetadata();
    $uses_fa = FALSE;
    foreach ($section['cards'] as $card) {
      $accent = StatCardStyles::accent($card['accent']);
      $link = $card['link'] !== '' ? static::cardLink($card['link'], $link_cache) : '';
      $url = $card['source_url'] !== '' ? StatCardsData::sourceUrl($card['source_url']) : NULL;
      $trend = static::trend($card);
      $icon = $card['icon'] !== '' && FontAwesome::isValidName($card['icon']) ? $card['icon'] : '';
      $uses_fa = $uses_fa || $icon !== '' || $trend['trend_icon'] !== '';
      $date = $card['as_of_date'] !== '' ? StatCardsData::formatDate($card['as_of_date']) : '';
      $cards[] = [
        'value' => $card['value'],
        'value_sr' => $card['value_sr'],
        'label' => $card['label'],
        'icon' => $icon,
        'icon_classes' => $icon !== '' ? FontAwesome::classes($icon, $card['icon_style'], ComponentColors::isRef($card['icon_color']) ? '' : $card['icon_color']) : '',
        'icon_color' => $card['icon_color'],
        'as_of_date' => $date !== '' ? $card['as_of_date'] : '',
        'as_of_date_text' => $date,
        'as_of' => $date !== '' ? '' : $card['as_of'],
        'source_text' => $card['source_text'],
        'source_url' => $url ?? '',
        'link' => $link,
        'accent' => $card['accent'],
        'accent_classes' => $accent['classes'],
        'accent_style' => $accent['style'],
        'icon_style' => StatCardStyles::iconStyle($card['icon_color']),
      ] + $trend;
    }
    $cache = CacheableMetadata::createFromRenderArray(['#cache' => $cache])->merge($link_cache);
    $cache_array = [];
    $cache->applyTo($cache_array);
    $cache = $cache_array['#cache'];
    $background = StatCardStyles::BACKGROUNDS[$section['background']] ?? ['classes' => 'meck-block-bg'];
    $count_up = $section['count_up'] && StatCardsData::countUpAllowed();
    $build = [
      '#type' => 'component',
      '#component' => 'data_stat_cards:stat-cards',
      '#props' => [
        'id' => $id,
        'heading_id' => '',
        'columns' => $section['columns'],
        'background' => $section['background'] === '' ? 'white' : (ComponentColors::isRef($section['background']) ? 'palette' : $section['background']),
        'background_classes' => $background['classes'],
        'count_up' => $count_up,
        'corners' => $section['corners'],
        'fa_library' => $uses_fa && FontAwesome::themeLibraryExists(),
        'cards' => $cards,
      ],
      '#cache' => $cache,
    ];
    // 1.4.0: only a non-default palette pick prints an inline variable.
    $style = StatCardStyles::backgroundStyle($section['background']);
    if ($style !== '') {
      $build['#attributes']['style'] = $style;
    }
    if ($uses_fa) {
      // Depends on meck/icon-fa when the theme has it (library_info_alter).
      $build['#attached']['library'][] = 'data_stat_cards/fontawesome';
    }
    // The heading labels the section (aria-labelledby).
    $title = HeadingSettings::buildHeading($heading, $id . '-heading', ['dsc__heading']);
    if ($title) {
      $build['#props']['heading_id'] = $id . '-heading';
      $build['#slots']['title'] = $title;
    }
    if ($section['intro']['value'] !== '') {
      $build['#slots']['intro'] = FormattedText::build((string) $section['intro']['value'], $section['intro']['format'] ?? NULL, 'the intro of the "Data stat cards" block');
    }
    return $build;
  }

  /**
   * Trend props of one card.
   *
   * New cards (1.3.0) get a chip with the direction in words ("Up 4%",
   * "Down 5 days", "No change"), the comparison and, when up or down is
   * marked good or bad, visually hidden ", an improvement" / ", a decline".
   * Cards saved with 1.2.0 keep their Trend text, shown as written.
   *
   * @param array<string, string> $card
   *   A normalized card.
   *
   * @return array<string, string>
   *   trend, trend_icon, trend_label, trend_compare, trend_mood, trend_sr,
   *   trend_text (1.2.0 text, legacy cards only).
   */
  protected static function trend(array $card): array {
    $out = [
      'trend' => 'none',
      'trend_icon' => '',
      'trend_label' => '',
      'trend_compare' => '',
      'trend_mood' => 'neutral',
      'trend_sr' => '',
      'trend_text' => '',
    ];
    $direction = $card['trend'];
    if (StatCardsData::isLegacyTrend($card)) {
      // As in 1.2.0: shown as written, with an arrow when a direction is set.
      $out['trend'] = $direction;
      $out['trend_icon'] = FontAwesome::TREND_ICONS[$direction] ?? '';
      $out['trend_text'] = $card['trend_text'];
      return $out;
    }
    if ($direction === 'none') {
      return $out;
    }
    $amount = $card['trend_amount'];
    $label = match ($direction) {
      'up' => $amount !== '' ? new TranslatableMarkup('Up @amount', ['@amount' => $amount]) : new TranslatableMarkup('Up'),
      'down' => $amount !== '' ? new TranslatableMarkup('Down @amount', ['@amount' => $amount]) : new TranslatableMarkup('Down'),
      default => new TranslatableMarkup('No change'),
    };
    $mood = StatCardsData::trendMood($card);
    $out['trend'] = $direction;
    $out['trend_icon'] = FontAwesome::TREND_ICONS[$direction];
    $out['trend_label'] = (string) $label;
    $out['trend_compare'] = $card['trend_compare'];
    $out['trend_mood'] = $mood;
    $out['trend_sr'] = match ($mood) {
      'good' => (string) new TranslatableMarkup(', an improvement'),
      'bad' => (string) new TranslatableMarkup(', a decline'),
      default => '',
    };
    return $out;
  }

  /**
   * Builds the href of a card link, or '' when it is not allowed.
   *
   * A link to a page the visitor cannot see (unpublished, deleted, or no
   * access) is dropped, so the card shows without a link, like the core
   * link formatter's access check. Cache metadata of the access result and
   * of the generated URL is collected in $cache.
   */
  protected static function cardLink(string $uri, CacheableMetadata $cache): string {
    $url = StatCardsData::linkUrl($uri);
    if ($url === NULL) {
      return '';
    }
    try {
      $access = $url->access(NULL, TRUE);
      $cache->addCacheableDependency($access);
      if (!$access->isAllowed()) {
        return '';
      }
      $generated = $url->toString(TRUE);
      $cache->addCacheableDependency($generated);
      return $generated->getGeneratedUrl();
    }
    catch (\Throwable) {
      return '';
    }
  }

}
