<?php

declare(strict_types=1);

namespace Drupal\office_hours_card;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\node\NodeInterface;

/**
 * Reads closed days from a Holiday and Closure Schedule block (optional).
 *
 * The holiday_schedule module keeps its data in the block configuration of
 * the page it is placed on, so the editor names that page. This is a soft
 * dependency: it is only used when the module is enabled, checked at
 * runtime. The page's cache tags are added to this block, so editing the
 * holiday page updates every office hours card that uses it.
 */
final class OfficeHoursCardHolidays {

  /**
   * Whether the holiday_schedule module is enabled.
   */
  public static function available(): bool {
    return \Drupal::moduleHandler()->moduleExists('holiday_schedule');
  }

  /**
   * Loads the closed days for one service column.
   *
   * @return array{items: array<int, array{s: string, e: string, name: string, note: string}>, tags: string[], error: string, column: string, page: string}
   *   Closed days, cache tags, an error code ('' = none), the column name
   *   and the page title.
   */
  public static function load(string $source, int $service): array {
    $out = ['items' => [], 'tags' => [], 'error' => '', 'column' => '', 'page' => ''];
    $source = trim($source);
    if ($source === '') {
      return $out;
    }
    if (!static::available()) {
      $out['error'] = 'module';
      return $out;
    }
    $service = max(1, min(6, $service));
    $nid = static::nodeId($source);
    $node = $nid ? \Drupal::entityTypeManager()->getStorage('node')->load($nid) : NULL;
    if (!$node instanceof NodeInterface) {
      $out['error'] = 'page';
      return $out;
    }
    $out['tags'] = $node->getCacheTags();
    $out['page'] = (string) $node->label();
    if (!$node->isPublished()) {
      $out['error'] = 'unpublished';
      return $out;
    }
    $sections = [];
    if ($node->hasField('layout_builder__layout') && !$node->get('layout_builder__layout')->isEmpty()) {
      /** @var \Drupal\layout_builder\Field\LayoutSectionItemList $field */
      $field = $node->get('layout_builder__layout');
      $sections = $field->getSections();
    }
    else {
      $display = \Drupal::service('entity_display.repository')->getViewDisplay('node', $node->bundle(), 'default');
      // Layout Builder may be off on the site, so call it only when present.
      if (is_object($display) && method_exists($display, 'isLayoutBuilderEnabled') && method_exists($display, 'getSections') && $display->isLayoutBuilderEnabled()) {
        $sections = $display->getSections();
        $out['tags'] = array_merge($out['tags'], $display->getCacheTags());
      }
    }
    $found = FALSE;
    foreach ($sections as $section) {
      foreach ($section->getComponents() as $component) {
        $conf = $component->get('configuration');
        if (!is_array($conf) || ($conf['id'] ?? '') !== 'holiday_schedule') {
          continue;
        }
        $found = TRUE;
        $data = (array) ($conf['data'] ?? []);
        $class = '\Drupal\holiday_schedule\HolidayScheduleData';
        if (is_callable([$class, 'normalize'])) {
          $data = (array) $class::normalize($data);
        }
        if ($out['column'] === '') {
          $out['column'] = trim((string) ($data['service_' . $service] ?? ''));
        }
        $holidays = (array) ($data['holidays'] ?? []);
        if (isset($holidays['items']) && is_array($holidays['items'])) {
          $holidays = $holidays['items'];
        }
        foreach ($holidays as $h) {
          if (!is_array($h) || ($h['s' . $service] ?? '') !== 'closed') {
            continue;
          }
          $s = (string) ($h['date'] ?? '');
          if (!OfficeHoursCardRenderer::isDate($s)) {
            continue;
          }
          $e = (string) ($h['end_date'] ?? '');
          $out['items'][] = [
            's' => $s,
            'e' => OfficeHoursCardRenderer::isDate($e) && $e >= $s ? $e : $s,
            'name' => trim((string) ($h['name'] ?? '')),
            'note' => trim((string) ($h['s' . $service . '_text'] ?? '')),
          ];
        }
      }
    }
    if (!$found) {
      $out['error'] = 'block';
    }
    return $out;
  }

  /**
   * The node ID for a path, alias, URL or node ID.
   */
  public static function nodeId(string $source): ?int {
    if (ctype_digit($source)) {
      return (int) $source;
    }
    if (preg_match('#^https?://#i', $source)) {
      $source = (string) (parse_url($source, PHP_URL_PATH) ?: '/');
    }
    $source = '/' . ltrim($source, '/');
    $url = \Drupal::pathValidator()->getUrlIfValidWithoutAccessCheck($source);
    if ($url && $url->isRouted() && $url->getRouteName() === 'entity.node.canonical') {
      return (int) ($url->getRouteParameters()['node'] ?? 0) ?: NULL;
    }
    return NULL;
  }

  /**
   * A message for an error code.
   */
  public static function message(string $code): TranslatableMarkup {
    return match ($code) {
      'module' => new TranslatableMarkup('The Holiday and Closure Schedule module is not enabled.'),
      'unpublished' => new TranslatableMarkup('The Holiday schedule page is not published.'),
      'block' => new TranslatableMarkup('The Holiday schedule page has no Holiday and Closure Schedule block.'),
      default => new TranslatableMarkup('The Holiday schedule page was not found. Use its path (for example /holidays) or node ID.'),
    };
  }

}
