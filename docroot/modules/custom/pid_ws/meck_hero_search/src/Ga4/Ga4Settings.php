<?php

declare(strict_types=1);

namespace Drupal\meck_hero_search\Ga4;

use Drupal\Core\State\StateInterface;

/**
 * GA4 settings in the State API (not config, so never in a config export).
 *
 * Property ID, the saved default time range and the last refresh summary.
 * The key itself is kept by Ga4Credentials.
 */
final class Ga4Settings {

  /**
   * State key.
   */
  public const STATE_KEY = 'meck_hero_search.ga4_settings';

  /**
   * The mecknc.gov GA4 property (Mike, Nov 16, 2026).
   */
  public const DEFAULT_PROPERTY = '307552172';

  public function __construct(protected StateInterface $state) {}

  /**
   * All settings with defaults.
   */
  protected function get(): array {
    $saved = $this->state->get(self::STATE_KEY, []);
    return (is_array($saved) ? $saved : []) + [
      'property_id' => self::DEFAULT_PROPERTY,
      'range_days' => Ga4Range::DEFAULT,
      'last' => [],
      'block_ranges' => [],
    ];
  }

  /**
   * Saves one setting.
   */
  protected function put(string $name, mixed $value): void {
    $all = $this->get();
    $all[$name] = $value;
    $this->state->set(self::STATE_KEY, $all);
  }

  /**
   * TRUE for a GA4 numeric property ID.
   */
  public static function validProperty(string $id): bool {
    return preg_match('/^\d{6,12}$/', trim($id)) === 1;
  }

  /**
   * The GA4 property ID.
   */
  public function propertyId(): string {
    return (string) $this->get()['property_id'];
  }

  /**
   * Sets the property ID.
   */
  public function setPropertyId(string $id): void {
    $this->put('property_id', trim($id));
  }

  /**
   * The saved default range (used by the nightly refresh).
   */
  public function rangeDays(): int {
    $days = (int) $this->get()['range_days'];
    return Ga4Range::valid($days) ? $days : Ga4Range::DEFAULT;
  }

  /**
   * Saves the default range.
   */
  public function setRangeDays(int $days): void {
    if (!Ga4Range::valid($days)) {
      throw new \InvalidArgumentException('Range must be 1-730 days.');
    }
    $this->put('range_days', $days);
  }

  /**
   * The last refresh: time, days, terms, ok, message, how ("cron"/"editor").
   */
  public function last(): array {
    $last = $this->get()['last'];
    return is_array($last) ? $last : [];
  }

  /**
   * Records a refresh.
   */
  public function setLast(array $last): void {
    $this->put('last', $last);
  }

  /**
   * Most extra ranges refreshed each night (besides the default).
   */
  public const MAX_BLOCK_RANGES = 4;

  /**
   * A range saved in a block is refreshed nightly for this long.
   */
  public const BLOCK_RANGE_TTL = 180 * 86400;

  /**
   * Ranges saved in Hero search blocks: days => last saved (timestamp).
   *
   * Only ranges other than the default; newest first, at most
   * MAX_BLOCK_RANGES, none older than BLOCK_RANGE_TTL before $now.
   */
  public function blockRanges(int $now): array {
    $ranges = $this->get()['block_ranges'];
    $out = [];
    foreach (is_array($ranges) ? $ranges : [] as $days => $time) {
      $days = (int) $days;
      if (Ga4Range::valid($days) && $days !== $this->rangeDays() && (int) $time >= $now - self::BLOCK_RANGE_TTL) {
        $out[$days] = (int) $time;
      }
    }
    arsort($out);
    return array_slice($out, 0, self::MAX_BLOCK_RANGES, TRUE);
  }

  /**
   * Notes that a block uses a range (so the nightly refresh covers it).
   */
  public function registerBlockRange(int $days, int $now): void {
    if (!Ga4Range::valid($days) || $days === $this->rangeDays()) {
      return;
    }
    $ranges = $this->blockRanges($now);
    $ranges[$days] = $now;
    arsort($ranges);
    $this->put('block_ranges', array_slice($ranges, 0, self::MAX_BLOCK_RANGES, TRUE));
  }

}
