<?php

declare(strict_types=1);

namespace Drupal\meck_services_cards;

use Drupal\Component\Utility\Html;
use Drupal\Component\Utility\Unicode;
use Drupal\Core\Entity\FieldableEntityInterface;
use Drupal\Core\TypedData\ComplexDataInterface;
use Drupal\meck_news_listing\CardImage;
use Drupal\views\ResultRow;
use Drupal\views\Views;

/**
 * Service data for the Meck Services Cards block.
 *
 * Runs views.view.services_listing (the services listing search on the
 * Search API index "content": type service, published) on its Ungrouped
 * display (block_2, sorted by title) with its contextual filters: Age group,
 * Program type, Facility and Service type UUIDs, then the site hash. The
 * site hash filter is this site, or every county site when Services listing
 * is set to all sites (meck_search listing settings).
 *
 * Card data, all from existing Service fields:
 * - title (Title), url, summary (Summary, as plain text);
 * - image (Image) for services on this site, only with "Display images".
 *   Services from another site have no image here;
 * - department (Department term name), for grouping and the Department
 *   filter. Names are compared, not IDs, because term IDs differ between
 *   county sites;
 * - facilities (Facility: each referenced facility's title and absolute
 *   URL), for the "This service is available at:" links.
 */
class ServiceSource {

  public const VIEW = 'services_listing';
  public const DISPLAY = 'block_2';

  /**
   * Longest summary shown on a card, in characters.
   */
  public const SUMMARY_LENGTH = 220;

  public function __construct(protected CardImage $cardImage) {}

  /**
   * Cards for the given filters.
   *
   * @param string[] $args
   *   Age group, Program type, Facility, Service type ("uuid+uuid" or "all").
   * @param int $limit
   *   Most cards to return; 0 for all.
   * @param bool $images
   *   Whether cards get their image.
   * @param bool $preview
   *   Whether this is a Layout Builder preview.
   * @param string[] $departments
   *   Department names to keep (any case); empty keeps every service.
   */
  public function cards(array $args, int $limit = 0, bool $images = FALSE, bool $preview = FALSE, array $departments = []): array {
    $wanted = array_map(static fn(string $n): string => mb_strtolower(trim($n)), $departments);
    $view = Views::getView(self::VIEW);
    // No $view->access() here: the view's access is "none", and its block
    // displays report no access outside a block placement. The old Services
    // listing block ran the view the same way.
    if (!$view || !$view->setDisplay(self::DISPLAY)) {
      return [];
    }
    $view->setArguments(array_values($args));
    $view->block_preview = $preview;
    try {
      $view->execute();
    }
    catch (\Throwable $e) {
      \Drupal::logger('meck_services_cards')->warning('Services listing view failed: @m', ['@m' => $e->getMessage()]);
      return [];
    }
    $out = [];
    $seen = [];
    foreach ($view->result as $row) {
      $card = $this->rowToCard($row, $images);
      if (!$card) {
        continue;
      }
      if ($wanted && !in_array(mb_strtolower($card['department']), $wanted, TRUE)) {
        continue;
      }
      // The same service published on two sites shows once.
      $key = mb_strtolower($card['title'] . '|' . $card['summary']);
      if (isset($seen[$key]) || isset($seen[$card['url']])) {
        continue;
      }
      $seen[$key] = $seen[$card['url']] = TRUE;
      $out[] = $card;
      if ($limit > 0 && count($out) >= $limit) {
        break;
      }
    }
    return $out;
  }

  /**
   * Card data from one view row.
   */
  public function rowToCard(ResultRow $row, bool $images = FALSE): ?array {
    $image = NULL;
    if ($images && ($node = static::rowEntity($row))) {
      $image = $this->cardImage->forNode($node);
    }
    return static::card([
      'title' => static::rowValue($row, ['entity:node/title'], 'title'),
      'url' => static::rowValue($row, ['search_api_url|url', 'search_api_url'], 'url'),
      'summary' => static::rowValue($row, ['entity:node/field_summary'], 'field_summary'),
      'image' => $image,
      'department' => static::rowValue($row, ['entity:node/field_department:entity:name'], 'department_name'),
      'facility_titles' => static::rowValues($row, ['entity:node/field_service_facility:entity:title'], 'field_service_facility_title'),
      'facility_urls' => static::rowValues($row, ['entity:node/field_service_facility:entity:absolute_url'], 'field_service_facility_absolute_url'),
    ]);
  }

  /**
   * Card data from raw values, or NULL without a title or link.
   */
  public static function card(array $raw): ?array {
    $title = static::plain((string) ($raw['title'] ?? ''));
    $url = trim((string) ($raw['url'] ?? ''));
    if ($title === '' || $url === '') {
      return NULL;
    }
    $image = $raw['image'] ?? NULL;
    return [
      'title' => $title,
      'url' => $url,
      'summary' => Unicode::truncate(static::plain((string) ($raw['summary'] ?? '')), self::SUMMARY_LENGTH, TRUE, TRUE),
      'image' => is_array($image) && !empty($image['src']) ? [
        'src' => (string) $image['src'],
        'alt' => (string) ($image['alt'] ?? ''),
        'width' => $image['width'] ?? NULL,
        'height' => $image['height'] ?? NULL,
      ] : NULL,
      'department' => static::plain((string) ($raw['department'] ?? '')),
      'facilities' => static::facilities((array) ($raw['facility_titles'] ?? []), (array) ($raw['facility_urls'] ?? [])),
      'cache_tags' => is_array($image) ? array_values($image['tags'] ?? []) : [],
    ];
  }

  /**
   * Facility links from the indexed titles and URLs, paired by position.
   *
   * Only http(s) addresses are kept; a facility listed twice shows once.
   *
   * @return array<int, array{title: string, url: string}>
   *   The links, in field order.
   */
  public static function facilities(array $titles, array $urls): array {
    $titles = array_values($titles);
    $urls = array_values($urls);
    $out = [];
    foreach ($titles as $i => $title) {
      $title = static::plain((string) static::scalar($title));
      $url = trim((string) static::scalar($urls[$i] ?? NULL));
      if ($title === '' || !preg_match('#^https?://#i', $url) || isset($out[$url])) {
        continue;
      }
      $out[$url] = ['title' => $title, 'url' => $url];
    }
    return array_values($out);
  }

  /**
   * Cards grouped by department, groups sorted by name.
   *
   * Services with no department come last, in a group with no name.
   *
   * @return array<int, array{name: string, cards: array}>
   *   The groups.
   */
  public static function group(array $cards): array {
    $groups = [];
    foreach ($cards as $card) {
      $name = (string) ($card['department'] ?? '');
      $groups[$name][] = $card;
    }
    uksort($groups, static function ($a, $b): int {
      $a = (string) $a;
      $b = (string) $b;
      if ($a === '' || $b === '') {
        return $a === '' ? ($b === '' ? 0 : 1) : -1;
      }
      return strnatcasecmp($a, $b);
    });
    $out = [];
    foreach ($groups as $name => $items) {
      $out[] = ['name' => (string) $name, 'cards' => $items];
    }
    return $out;
  }

  /**
   * Plain text from stored HTML: tags removed, entities decoded, spaces
   * collapsed. Old-site summaries are indexed as markup such as
   * "<p>Text&nbsp;</p>".
   */
  public static function plain(string $value): string {
    $text = Html::decodeEntities(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], ' ', $value)));
    $text = preg_replace('/[\s\x{00A0}]+/u', ' ', $text) ?? $text;
    return trim($text);
  }

  /**
   * The node behind a Search API row, when it is on this site.
   */
  public static function rowEntity(ResultRow $row): ?FieldableEntityInterface {
    $object = NULL;
    if (isset($row->_item) && is_object($row->_item) && method_exists($row->_item, 'getOriginalObject')) {
      try {
        $object = $row->_item->getOriginalObject(FALSE);
      }
      catch (\Throwable) {
        $object = NULL;
      }
    }
    if ($object instanceof ComplexDataInterface && method_exists($object, 'getValue')) {
      $object = $object->getValue();
    }
    if (!$object && isset($row->_entity)) {
      $object = $row->_entity;
    }
    return $object instanceof FieldableEntityInterface ? $object : NULL;
  }

  /**
   * The first value of a row property, else of the index field.
   */
  protected static function rowValue(ResultRow $row, array $keys, string $field_id): ?string {
    foreach ($keys as $key) {
      if (isset($row->{$key}) && ($value = static::scalar($row->{$key})) !== NULL) {
        return $value;
      }
    }
    if (isset($row->_item) && is_object($row->_item) && method_exists($row->_item, 'getField')) {
      $field = $row->_item->getField($field_id, FALSE);
      if ($field) {
        return static::scalar($field->getValues());
      }
    }
    return NULL;
  }

  /**
   * Every value of a row property, else of the index field.
   *
   * @return string[]
   *   The values as strings (empty ones dropped).
   */
  protected static function rowValues(ResultRow $row, array $keys, string $field_id): array {
    $raw = NULL;
    foreach ($keys as $key) {
      if (isset($row->{$key})) {
        $raw = $row->{$key};
        break;
      }
    }
    if ($raw === NULL && isset($row->_item) && is_object($row->_item) && method_exists($row->_item, 'getField')) {
      $field = $row->_item->getField($field_id, FALSE);
      $raw = $field ? $field->getValues() : NULL;
    }
    $out = [];
    foreach (is_array($raw) ? $raw : [$raw] as $value) {
      if (($text = static::scalar($value)) !== NULL) {
        $out[] = $text;
      }
    }
    return $out;
  }

  /**
   * A string from a row value (first item; text objects use getText()).
   */
  protected static function scalar(mixed $value): ?string {
    if (is_array($value)) {
      $value = $value ? reset($value) : NULL;
    }
    if (is_object($value) && method_exists($value, 'getText')) {
      $value = $value->getText();
    }
    if (is_object($value) && method_exists($value, '__toString')) {
      $value = (string) $value;
    }
    return is_scalar($value) && trim((string) $value) !== '' ? (string) $value : NULL;
  }

}
