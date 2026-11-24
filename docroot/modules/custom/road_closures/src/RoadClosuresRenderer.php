<?php

declare(strict_types=1);

namespace Drupal\road_closures;

use Drupal\meck_component_base\AltText;
use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\HeadingSettingsTrait;

/**
 * Builds the road closures render array.
 */
final class RoadClosuresRenderer {

  use HeadingSettingsTrait;

  /**
   * Status order for sorting.
   */
  public const ORDER = ['closed' => 0, 'lane' => 1, 'upcoming' => 2, 'reopened' => 3];

  /**
   * Status labels.
   *
   * @return array<string, string>
   *   Status => label.
   */
  public static function labels(): array {
    return [
      'closed' => (string) new TranslatableMarkup('Road closed'),
      'lane' => (string) new TranslatableMarkup('Lane closure'),
      'upcoming' => (string) new TranslatableMarkup('Upcoming'),
      'reopened' => (string) new TranslatableMarkup('Reopened'),
    ];
  }

  /**
   * Builds the block.
   */
  public static function build(array $section, string $seed, ?\DateTimeImmutable $today = NULL): array {
    $cacheability = new CacheableMetadata();
    $today ??= new \DateTimeImmutable('today');
    $ymd = $today->format('Y-m-d');
    $items = [];
    foreach (array_values($section['items'] ?? []) as $i => $d) {
      if (RoadClosuresData::isEmptyItem('items', $d)) {
        continue;
      }
      if ($section['hide_ended'] && $d['end'] !== '' && $d['end'] < $ymd) {
        continue;
      }
      $d['_i'] = $i;
      $items[] = $d;
    }
    if ($section['hide_ended']) {
      // An item drops off at midnight: cache until then. The browser hides
      // ended items too, for pages kept longer by a page cache.
      $cacheability->setCacheMaxAge(max(60, $today->modify('+1 day')->getTimestamp() - \Drupal::time()->getRequestTime()));
    }
    if ($section['sort'] !== 'manual') {
      usort($items, static function (array $a, array $b) use ($section): int {
        $sa = $a['start'] !== '' ? $a['start'] : '0000';
        $sb = $b['start'] !== '' ? $b['start'] : '0000';
        if ($section['sort'] === 'status') {
          $c = (static::ORDER[$a['status']] ?? 9) <=> (static::ORDER[$b['status']] ?? 9);
          if ($c !== 0) {
            return $c;
          }
        }
        return [$sa, $a['_i']] <=> [$sb, $b['_i']];
      });
    }
    if (!$items && trim($section['empty_text']) === '') {
      $build = [];
      $cacheability->applyTo($build);
      return $build;
    }
    $map = NULL;
    if ($section['map_show'] !== 'none' && $section['map_image'] !== '') {
      $map = RoadClosuresMedia::image($section['map_image'], $cacheability, 'wide');
      if ($map !== NULL) {
        // The shared "Alternative text" choice (default Decorative: the list
        // has everything on the map).
        $map['alt'] = AltText::resolve((string) ($section['map_alt'] ?? 'media'), (string) ($section['map_alt_text'] ?? ''), AltText::mediaAlt(AltText::loadMedia((string) $section['map_image'])));
      }
    }
    $labels = static::labels();
    $rows = [];
    $pins = [];
    foreach ($items as $n => $d) {
      $num = $n + 1;
      $has_pin = $map !== NULL && $d['pin_x'] !== '' && $d['pin_y'] !== '';
      if ($has_pin) {
        $pins[] = ['num' => $num, 'x' => max(0, min(100, (int) $d['pin_x'])), 'y' => max(0, min(100, (int) $d['pin_y'])), 'status' => $d['status'], 'end' => $d['end']];
      }
      $lat = trim($d['lat']);
      $lng = trim($d['lng']);
      $rows[] = [
        'num' => $num,
        'pin' => $has_pin,
        'location' => $d['location'],
        'status' => isset($labels[$d['status']]) ? $d['status'] : 'closed',
        'status_label' => $labels[$d['status']] ?? $labels['closed'],
        'project' => $d['project'],
        'dates' => static::dates($d['start'], $d['end'], $d['status']),
        'end' => $d['end'],
        'detour' => $d['detour'],
        'link' => ($u = RoadClosuresData::safeUrl($d['link_url'])) !== NULL && $d['link_text'] !== '' ? ['text' => $d['link_text'], 'url' => $u] : NULL,
        'gmaps' => is_numeric($lat) && is_numeric($lng) ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(((float) $lat) . ',' . ((float) $lng)) : '',
      ];
    }
    $heading = static::headingProps($section);
    $count = count($rows);
    $build = [
      '#type' => 'component',
      '#component' => 'road_closures:road-closures',
      '#props' => [
        'id' => Html::getUniqueId('rdc-' . substr(hash('sha256', $seed), 0, 8)),
        'title' => $section['heading'],
        'title_level' => $heading['level'],
        'heading_classes' => $heading['classes'],
        'sub_level' => $heading['sub_level'],
        'intro' => $section['intro'],
        'background_class' => static::backgroundClass($section['background']),
        // Theme-independent root picks (palette background, heading
        // highlight): inline --meck-block-* only, '' for defaults.
        'block_style' => static::rootStyle($section),
        // Only the statuses used by the items shown, in the fixed order.
        'legend' => $section['show_legend'] ? array_intersect_key($labels, array_flip(array_column($rows, 'status'))) : [],
        'items' => $rows,
        'count_text' => static::countText($count),
        'count_one' => (string) new TranslatableMarkup('1 closure or project'),
        'count_many' => (string) new TranslatableMarkup('@count closures and projects', ['@count' => '@count']),
        'count_none' => (string) new TranslatableMarkup('No current closures or projects'),
        'map' => $map,
        'pins' => $pins,
        'map_hidden' => $section['map_show'] === 'hidden',
        'map_caption' => $section['map_caption'],
        'hide_ended' => (bool) $section['hide_ended'],
        'today' => $ymd,
        'empty_text' => $section['empty_text'],
      ],
      '#attached' => static::headingAttached(),
    ];
    if (!ButtonStyles::themeHasMeckButtons()) {
      $build['#attached']['library'][] = 'road_closures/button_fallback';
    }
    $cacheability->addCacheTags(['config:system.theme']);
    $cacheability->applyTo($build);
    return $build;
  }

  /**
   * "4 closures and projects".
   */
  public static function countText(int $count): string {
    return (string) \Drupal::translation()->formatPlural($count, '1 closure or project', '@count closures and projects');
  }

  /**
   * Date text with machine-readable dates.
   *
   * @return array{prefix: string, start: array|null, end: array|null}|null
   *   Parts for the template.
   */
  public static function dates(string $start, string $end, string $status): ?array {
    $f = static function (string $ymd, bool $year): array {
      return ['iso' => $ymd, 'text' => RoadClosuresData::displayDate($ymd, $year ? 'M j, Y' : 'M j')];
    };
    if ($start !== '' && $end !== '') {
      // AP Style, year always shown (public record).
      return ['prefix' => '', 'start' => $f($start, TRUE), 'end' => $f($end, TRUE)];
    }
    if ($start !== '') {
      return ['prefix' => (string) ($status === 'reopened' ? new TranslatableMarkup('Since') : new TranslatableMarkup('Starts')), 'start' => $f($start, TRUE), 'end' => NULL];
    }
    if ($end !== '') {
      return ['prefix' => (string) ($status === 'reopened' ? new TranslatableMarkup('Reopened') : new TranslatableMarkup('Until')), 'start' => NULL, 'end' => $f($end, TRUE)];
    }
    return NULL;
  }

}
