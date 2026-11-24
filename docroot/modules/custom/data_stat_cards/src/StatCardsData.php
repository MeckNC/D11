<?php

declare(strict_types=1);

namespace Drupal\data_stat_cards;

use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;

/**
 * Defaults, cleaning and validation of the stat cards configuration.
 *
 * Everything is plain text except the intro, which is stored as
 * ['value' => ..., 'format' => ...] and rendered through the text format.
 */
final class StatCardsData {

  /**
   * Allowed column settings.
   */
  public const COLUMNS = ['auto', '2', '3', '4'];

  /**
   * Allowed trend directions.
   */
  public const TRENDS = ['none', 'up', 'down', 'flat'];

  /**
   * Answers to "Is up good or bad?" (1.3.0): up_good, up_bad or neither.
   */
  public const MOODS = ['up_good', 'up_bad', 'neither'];

  /**
   * Corner styles (1.3.0).
   */
  public const CORNERS = ['rounded', 'square'];

  /**
   * Hard upper limit on cards, whatever the settings say.
   */
  public const HARD_MAX = 24;

  /**
   * Maximum lengths of the text fields.
   */
  public const MAX_LENGTH = [
    'value' => 32,
    'value_sr' => 128,
    'label' => 128,
    'icon' => 64,
    'trend_amount' => 32,
    'trend_compare' => 96,
    'trend_text' => 128,
    'as_of_date' => 10,
    'as_of' => 64,
    'source_text' => 128,
    'source_url' => 2048,
    'link' => 2048,
  ];

  /**
   * Form groups inside a card (flattened by normalizeCard()).
   */
  public const GROUPS = ['main', 'icon_group', 'trend_group', 'meta'];

  /**
   * Entity type that the card link autocomplete suggests.
   */
  public const LINK_TARGET_TYPE = 'node';

  /**
   * Default block configuration.
   *
   * @return array<string, mixed>
   *   The section.
   */
  public static function defaults(): array {
    return [
      // No format by default: the editor's first allowed format is used.
      'intro' => ['value' => '', 'format' => NULL],
      'columns' => 'auto',
      'background' => '',
      // On for new blocks since 1.3.0. Blocks saved earlier keep their saved
      // value (update 10102 writes it out where it was missing).
      'count_up' => TRUE,
      'corners' => 'rounded',
      // No default card here: block configuration is merged with
      // NestedArray::mergeDeep(), which would append saved cards to a default
      // one. The builder adds an empty card when there are none.
      'cards' => [],
    ];
  }

  /**
   * An empty card.
   *
   * @return array<string, string>
   *   The card.
   */
  public static function emptyCard(?string $accent = NULL): array {
    return [
      'value' => '',
      'value_sr' => '',
      'label' => '',
      'icon' => '',
      'icon_style' => 'solid',
      'icon_color' => StatCardStyles::DEFAULT_ICON_COLOR,
      'trend' => 'none',
      'trend_amount' => '',
      'trend_compare' => '',
      'trend_mood' => 'neither',
      'trend_text' => '',
      'as_of_date' => '',
      'as_of' => '',
      'source_text' => '',
      'source_url' => '',
      'link' => '',
      'accent' => StatCardStyles::accentKey($accent ?? self::defaultAccent()),
    ];
  }

  /**
   * The accent for new cards, from the settings.
   */
  public static function defaultAccent(): string {
    $accent = \Drupal::hasContainer() ? (string) \Drupal::config('data_stat_cards.settings')->get('default_accent') : '';
    return StatCardStyles::accentKey($accent);
  }

  /**
   * Maximum number of cards per block, from the settings.
   */
  public static function maxCards(): int {
    $max = \Drupal::hasContainer() ? (int) \Drupal::config('data_stat_cards.settings')->get('max_cards') : 0;
    return max(1, min(self::HARD_MAX, $max ?: 12));
  }

  /**
   * Whether editors may turn on the count-up animation.
   */
  public static function countUpAllowed(): bool {
    return \Drupal::hasContainer() && (bool) \Drupal::config('data_stat_cards.settings')->get('allow_count_up');
  }

  /**
   * Cleans a submitted or stored section.
   *
   * @param array<string, mixed> $raw
   *   Raw values.
   * @param bool $keep_empty
   *   Keep empty cards (while the editor is still building).
   *
   * @return array<string, mixed>
   *   The cleaned section.
   */
  public static function normalize(array $raw, bool $keep_empty = FALSE): array {
    $d = self::defaults();
    $intro = $raw['intro'] ?? [];
    if (is_string($intro)) {
      $intro = ['value' => $intro, 'format' => NULL];
    }
    $out = [
      'intro' => [
        'value' => trim((string) ($intro['value'] ?? '')),
        // The format saved with the text, whatever it is called on this site.
        'format' => FormattedText::clean($intro['format'] ?? NULL),
      ],
      'columns' => in_array((string) ($raw['columns'] ?? ''), self::COLUMNS, TRUE) ? (string) $raw['columns'] : $d['columns'],
      'background' => StatCardStyles::backgroundKey((string) ($raw['background'] ?? '')),
      // A missing value means the default (on). Blocks saved before 1.3.0
      // always stored it; update 10102 also writes it out.
      'count_up' => array_key_exists('count_up', $raw) ? !empty($raw['count_up']) : $d['count_up'],
      'corners' => in_array((string) ($raw['corners'] ?? ''), self::CORNERS, TRUE) ? (string) $raw['corners'] : $d['corners'],
      'cards' => [],
    ];
    $cards = is_array($raw['cards'] ?? NULL) ? $raw['cards'] : [];
    // Form values carry the card list under 'items'.
    if (isset($cards['items']) && is_array($cards['items'])) {
      $cards = $cards['items'];
    }
    foreach (array_values($cards) as $card) {
      if (!is_array($card)) {
        continue;
      }
      $card = self::normalizeCard($card);
      if ($keep_empty || !self::isEmptyCard($card)) {
        $out['cards'][] = $card;
      }
    }
    $out['cards'] = array_slice($out['cards'], 0, self::HARD_MAX);
    if ($keep_empty && !$out['cards']) {
      $out['cards'][] = self::emptyCard();
    }
    return $out;
  }

  /**
   * Reads the section heading saved by 1.0.x (stat_cards.heading/level).
   *
   * @param array<string, mixed> $section
   *   The stored section.
   *
   * @return array<string, mixed>|null
   *   Block heading settings, or NULL when the section had no heading.
   */
  public static function legacyHeading(array $section): ?array {
    $title = self::text($section['heading'] ?? '', 255);
    if ($title === '') {
      return NULL;
    }
    // 1.0.x printed the meckco-heading-N class too (see
    // Heading::migrateNested()), so the display style is the level.
    $level = HeadingSettings::headingLevelValue($section['heading_level'] ?? 'h2') ?? '2';
    return HeadingSettings::normalizeHeading([
      'heading' => $title,
      'heading_level' => $level,
      'heading_display' => $level,
    ]);
  }

  /**
   * Cleans one card.
   *
   * @param array<string, mixed> $card
   *   Raw card values (nested form groups are flattened).
   *
   * @return array<string, string>
   *   The card.
   */
  public static function normalizeCard(array $card): array {
    // The form groups some fields; flatten them.
    foreach (self::GROUPS as $group) {
      if (isset($card[$group]) && is_array($card[$group])) {
        $card += $card[$group];
        unset($card[$group]);
      }
    }
    $out = [];
    foreach (self::MAX_LENGTH as $key => $max) {
      $out[$key] = self::text($card[$key] ?? '', $max);
    }
    // Typed input ("Page title (12)", "/path") or a stored URI
    // ("entity:node/12", "internal:/path"). Input that is not a valid link is
    // kept as typed so validateCard() can report it; it is never rendered.
    $out['link'] = $out['link'] === '' ? '' : (self::linkUri($out['link']) ?? $out['link']);
    $out['trend'] = in_array($card['trend'] ?? '', self::TRENDS, TRUE) ? $card['trend'] : 'none';
    $out['accent'] = StatCardStyles::accentKey((string) ($card['accent'] ?? ''));
    $out['icon'] = FontAwesome::cleanName($out['icon']);
    $mood = (string) ($card['trend_mood'] ?? '');
    // Change and Compared with (1.3.0) replace the 1.2.0 Trend text.
    if ($out['trend_amount'] !== '' || $out['trend_compare'] !== '') {
      $out['trend_text'] = '';
    }
    return [
      'value' => $out['value'],
      'value_sr' => $out['value_sr'],
      'label' => $out['label'],
      'icon' => $out['icon'],
      'icon_style' => StatCardStyles::iconStyleKey((string) ($card['icon_style'] ?? '')),
      'icon_color' => StatCardStyles::iconColorKey((string) ($card['icon_color'] ?? '')),
      'trend' => $out['trend'],
      'trend_amount' => $out['trend_amount'],
      'trend_compare' => $out['trend_compare'],
      'trend_mood' => in_array($mood, self::MOODS, TRUE) ? $mood : 'neither',
      'trend_text' => $out['trend_text'],
      'as_of_date' => $out['as_of_date'],
      'as_of' => $out['as_of'],
      'source_text' => $out['source_text'],
      'source_url' => $out['source_url'],
      'link' => $out['link'],
      'accent' => $out['accent'],
    ];
  }

  /**
   * Whether a card has no text at all.
   *
   * @param array<string, string> $card
   *   A normalized card.
   */
  public static function isEmptyCard(array $card): bool {
    $keys = [
      'value', 'value_sr', 'label', 'icon', 'trend_amount', 'trend_compare',
      'trend_text', 'as_of_date', 'as_of', 'source_text', 'source_url', 'link',
    ];
    foreach ($keys as $key) {
      if (($card[$key] ?? '') !== '') {
        return FALSE;
      }
    }
    return TRUE;
  }

  /**
   * Validates one normalized card.
   *
   * @param array<string, string> $card
   *   The card.
   *
   * @return array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>
   *   Errors keyed by field name.
   */
  public static function validateCard(array $card): array {
    $errors = [];
    if ($card['value'] === '') {
      $errors['value'] = new TranslatableMarkup('Enter the value, for example $2.4B or 1,250.');
    }
    if ($card['label'] === '') {
      $errors['label'] = new TranslatableMarkup('Enter a label that says what the value measures, for example "Total county budget".');
    }
    if ($card['icon'] !== '' && !FontAwesome::isValidName($card['icon'])) {
      $errors['icon'] = new TranslatableMarkup('Enter a Font Awesome icon name in lower case with hyphens and without the "fa-" prefix, for example users or sack-dollar.');
    }
    if ($card['trend'] === 'none' && ($card['trend_amount'] !== '' || $card['trend_compare'] !== '')) {
      $errors['trend'] = new TranslatableMarkup('Choose a direction (Up, Down or No change) for the change, or clear Change and Compared with.');
    }
    if ($card['trend'] === 'flat' && $card['trend_amount'] !== '') {
      $errors['trend_amount'] = new TranslatableMarkup('Leave Change empty when the direction is No change, or choose Up or Down.');
    }
    if ($card['as_of_date'] !== '' && self::dateParts($card['as_of_date']) === NULL) {
      $errors['as_of_date'] = new TranslatableMarkup('Enter the As of date as a real date, for example 2026-07-01.');
    }
    if ($card['as_of_date'] !== '' && $card['as_of'] !== '') {
      $errors['as_of'] = new TranslatableMarkup('Use either an As of date or a period, not both. Clear one of them.');
    }
    if ($card['source_url'] !== '' && self::sourceUrl($card['source_url']) === NULL) {
      $errors['source_url'] = new TranslatableMarkup('Enter a link that starts with https://, http:// or / (a page on this site).');
    }
    if ($card['link'] !== '' && self::linkUrl($card['link']) === NULL) {
      $errors['link'] = new TranslatableMarkup('Choose a page from the suggestions, or enter a path on this site that starts with / (for example /node/123 or /search?keyword=parks), or a full address that starts with https://.');
    }
    if ($card['source_url'] !== '' && $card['source_text'] === '') {
      $errors['source_text'] = new TranslatableMarkup('Enter the source link text, for example "FY2026 Adopted Budget". Avoid "click here".');
    }
    return $errors;
  }

  /**
   * Mood of a trend: good, bad or neutral.
   *
   * @param array<string, string> $card
   *   A normalized card.
   */
  public static function trendMood(array $card): string {
    if (!in_array($card['trend'], ['up', 'down'], TRUE) || $card['trend_mood'] === 'neither') {
      return 'neutral';
    }
    $up_good = $card['trend_mood'] === 'up_good';
    return ($card['trend'] === 'up') === $up_good ? 'good' : 'bad';
  }

  /**
   * Whether the card still uses the 1.2.0 free-text Trend text.
   *
   * @param array<string, string> $card
   *   A normalized card.
   */
  public static function isLegacyTrend(array $card): bool {
    return $card['trend_text'] !== '' && $card['trend_amount'] === '' && $card['trend_compare'] === '';
  }

  /**
   * Splits a Y-m-d date, or NULL when it is not a real date.
   *
   * @return int[]|null
   *   [year, month, day].
   */
  public static function dateParts(string $date): ?array {
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m)) {
      return NULL;
    }
    [$y, $mo, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];
    return checkdate($mo, $d, $y) ? [$y, $mo, $d] : NULL;
  }

  /**
   * Formats an As of date in AP style ("July 1, 2026", "Sept. 30, 2026").
   */
  public static function formatDate(string $date): string {
    $parts = self::dateParts($date);
    if ($parts === NULL) {
      return '';
    }
    [$y, $mo, $d] = $parts;
    $months = [
      1 => new TranslatableMarkup('Jan.', [], ['context' => 'AP style month']),
      2 => new TranslatableMarkup('Feb.', [], ['context' => 'AP style month']),
      3 => new TranslatableMarkup('March', [], ['context' => 'AP style month']),
      4 => new TranslatableMarkup('April', [], ['context' => 'AP style month']),
      5 => new TranslatableMarkup('May', [], ['context' => 'AP style month']),
      6 => new TranslatableMarkup('June', [], ['context' => 'AP style month']),
      7 => new TranslatableMarkup('July', [], ['context' => 'AP style month']),
      8 => new TranslatableMarkup('Aug.', [], ['context' => 'AP style month']),
      9 => new TranslatableMarkup('Sept.', [], ['context' => 'AP style month']),
      10 => new TranslatableMarkup('Oct.', [], ['context' => 'AP style month']),
      11 => new TranslatableMarkup('Nov.', [], ['context' => 'AP style month']),
      12 => new TranslatableMarkup('Dec.', [], ['context' => 'AP style month']),
    ];
    return (string) new TranslatableMarkup('@month @day, @year', [
      '@month' => $months[$mo],
      '@day' => $d,
      '@year' => $y,
    ]);
  }

  /**
   * Turns a stored source link into a URL string, or NULL when not allowed.
   */
  public static function sourceUrl(string $url): ?string {
    $url = trim($url);
    if ($url === '') {
      return NULL;
    }
    try {
      if (preg_match('#^https?://#i', $url)) {
        if (!UrlHelper::isValid($url, TRUE)) {
          return NULL;
        }
        return Url::fromUri($url)->toString();
      }
      if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
        return Url::fromUserInput($url)->toString();
      }
    }
    catch (\Throwable) {
      return NULL;
    }
    return NULL;
  }

  /**
   * Turns typed or stored card link input into a stored URI.
   *
   * Follows the core link widget: "Title (12)" from the autocomplete becomes
   * entity:node/12, paths starting with /, ? or # become internal:..., and
   * <front> becomes internal:/. Only http and https external addresses are
   * accepted, so javascript:, data: and other schemes are refused.
   *
   * @return string|null
   *   The URI, or NULL when the input is not an allowed link.
   */
  public static function linkUri(string $input): ?string {
    $input = trim($input);
    if ($input === '') {
      return NULL;
    }
    if (preg_match('#^entity:' . self::LINK_TARGET_TYPE . '/(\d+)$#', $input)) {
      return $input;
    }
    if ($input === '<front>') {
      return 'internal:/';
    }
    if (str_starts_with($input, 'internal:')) {
      $path = substr($input, 9);
      return self::isLocalPath($path) ? $input : NULL;
    }
    if (self::isLocalPath($input)) {
      return 'internal:' . $input;
    }
    if (preg_match('#^https?://#i', $input)) {
      return UrlHelper::isValid($input, TRUE) ? $input : NULL;
    }
    // "Page title (12)" from the autocomplete.
    if (preg_match('/.+\s\((\d+)\)$/', $input, $m)) {
      return 'entity:' . self::LINK_TARGET_TYPE . '/' . $m[1];
    }
    return NULL;
  }

  /**
   * Whether a string is a path on this site (/..., ?... or #..., not //).
   */
  protected static function isLocalPath(string $path): bool {
    if ($path === '' || str_starts_with($path, '//')) {
      return FALSE;
    }
    if (!in_array($path[0], ['/', '?', '#'], TRUE)) {
      return FALSE;
    }
    // No control characters or backslashes (browsers treat /\ as //).
    return !preg_match('/[\x00-\x1f\x7f\\\\]/', $path);
  }

  /**
   * The Url object for a stored card link, or NULL when it is not allowed.
   */
  public static function linkUrl(string $uri): ?Url {
    $uri = self::linkUri($uri);
    if ($uri === NULL) {
      return NULL;
    }
    try {
      return Url::fromUri($uri);
    }
    catch (\Throwable) {
      return NULL;
    }
  }

  /**
   * Shows a stored card link the way the editor typed it.
   *
   * For example entity:node/12 becomes "Page title (12)" (the autocomplete
   * format) and internal:/path becomes /path.
   */
  public static function linkDisplay(string $uri): string {
    if (preg_match('#^entity:' . self::LINK_TARGET_TYPE . '/(\d+)$#', $uri, $m)) {
      if (\Drupal::hasContainer()) {
        try {
          $entity = \Drupal::entityTypeManager()->getStorage(self::LINK_TARGET_TYPE)->load($m[1]);
          if ($entity) {
            return $entity->label() . ' (' . $m[1] . ')';
          }
        }
        catch (\Throwable) {
          // Fall through to the path.
        }
      }
      return '/' . self::LINK_TARGET_TYPE . '/' . $m[1];
    }
    if (str_starts_with($uri, 'internal:')) {
      return substr($uri, 9);
    }
    return $uri;
  }

  /**
   * Whether a value looks abbreviated (K, M, B, k, %, symbols, FY...).
   *
   * Used to suggest a spoken version; never blocks saving.
   */
  public static function looksAbbreviated(string $value): bool {
    return (bool) preg_match('/\d\s*[KMBT]\b|\d\s*(k|bn|mm)\b|[~<>≈±]/u', $value);
  }

  /**
   * Trims and shortens plain text.
   */
  protected static function text(mixed $value, int $max): string {
    $value = is_scalar($value) ? (string) $value : '';
    $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');
    return mb_substr($value, 0, $max);
  }

}
