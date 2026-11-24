<?php

declare(strict_types=1);

namespace Drupal\meck_aq_data_widgets;

use Drupal\Component\Utility\Html;
use Drupal\meck_component_base\Heading;

/**
 * Builds maq_recent from live public feeds; query values are strictly validated.
 */
final class RecentBuilder {

  public function __construct(private RecentFeed $feed, private ?\Drupal\Core\PageCache\ResponsePolicy\KillSwitch $killSwitch = NULL) {}

  public function build(array $config, mixed $date, mixed $month): array {
    $this->killSwitch?->trigger();
    $today = $this->feed->today();
    $f = $this->feed->index();
    $index = Recent::index($f['raw'], $today);
    $selected = Recent::date($date, $today);
    $m = $selected !== NULL ? substr($selected, 0, 7) : Recent::month($month, $today);
    if ($selected === NULL) {
      if ($m !== NULL) {
        $inMonth = array_filter(array_keys($index), static fn(string $d): bool => str_starts_with($d, $m));
        $selected = $inMonth ? end($inMonth) : NULL;
      }
      else {
        $selected = Recent::latest($index);
        $m = $selected !== NULL ? substr($selected, 0, 7) : substr($today, 0, 7);
      }
    }
    $rows = [];
    $dayState = 'none';
    $timing = $f['timing'];
    if ($selected !== NULL && !Recent::outage($selected)) {
      $day = $this->feed->day($selected);
      $dayState = $day['state'];
      $rows = Recent::rows($day['raw'], $selected);
      if (in_array($dayState, ['ok', 'stale', 'unavailable'], TRUE) && $day['timing']['disposition'] !== 'none') {
        $timing = $day['timing'];
      }
    }
    $registry = $this->registryIds();
    foreach ($rows as &$r) {
      $r['station_id'] = $registry[mb_strtolower(Recent::STATION_ALIASES[$r['site']] ?? $r['site'])] ?? NULL;
    }
    unset($r);
    $key = hash('sha256', 'maq_recent|' . ($config['_runtime_id'] ?? Html::getUniqueId('aqr-instance')));
    $level = max(2, min(6, (int) ($config['heading_level'] ?? 2)));
    // Shared heading style, highlight and alignment classes.
    $classes = Heading::props(['heading_none' => FALSE, 'heading' => 'x'] + $config)['classes'];
    return [
      '#theme' => 'meck_aq_recent', '#title' => trim((string) ($config['heading'] ?? '')) ?: 'Recent air quality',
      '#tag' => 'h' . $level, '#child' => 'h' . min(6, $level + 1), '#classes' => $classes, '#id' => Html::getUniqueId('aqr'),
      '#data' => Recent::view($index, $rows, $selected, $m, $today, $f['state'], $dayState, $timing, $key),
      '#attached' => ['library' => ['meck_aq_data_widgets/recent', 'meck_component_base/heading']],
      '#cache' => ['max-age' => 0, 'contexts' => ['url.query_args:aqr_date', 'url.query_args:aqr_month'], 'tags' => ['meck_aq_data_widgets', 'location_exchange']],
    ];
  }

  /**
   * Lower-cased station ID => ID from the shared, importable AQ station registry.
   */
  private function registryIds(): array {
    try {
      $ids = array_keys(\Drupal::service('location_exchange.repository')->aq());
    }
    catch (\Throwable) {
      $ids = array_keys(Geography::registry());
    }
    $out = [];
    foreach ($ids as $id) {
      $out[mb_strtolower((string) $id)] = (string) $id;
    }
    return $out;
  }

}
