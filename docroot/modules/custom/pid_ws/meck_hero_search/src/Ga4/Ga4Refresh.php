<?php

declare(strict_types=1);

namespace Drupal\meck_hero_search\Ga4;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\meck_hero_search\Suggestion\Source\Ga4SiteSearchSource;
use Drupal\meck_hero_search\Suggestion\SuggestionStore;

/**
 * Re-ranks GA4 suggestions: on demand (editor) and once a night (cron).
 *
 * SUGGESTIONS ONLY. This writes the suggestion store and the last-refresh
 * summary; it never reads or writes a block, a layout or a live pill.
 */
final class Ga4Refresh {

  /**
   * Terms kept per refresh (the brief: top 25).
   */
  public const TOP = 25;

  /**
   * The nightly run starts at or after this hour, site time.
   */
  public const NIGHT_HOUR = 1;

  public function __construct(
    protected Ga4SiteSearchSource $source,
    protected SuggestionStore $store,
    protected Ga4Settings $settings,
    protected TimeInterface $time,
    protected ConfigFactoryInterface $configFactory,
    protected LoggerChannelFactoryInterface $loggerFactory,
  ) {}

  /**
   * TRUE when a GA4 key is saved (the key itself is never returned).
   */
  public function isConnected(): bool {
    return $this->source->isAvailable();
  }

  /**
   * Re-ranks for $days now.
   *
   * @return array{ok: bool, added: int, terms: int, days: int, from: string, to: string, message: string}
   *   Result (message is plain words, never the key).
   */
  public function run(int $days, string $how): array {
    $result = ['ok' => FALSE, 'added' => 0, 'terms' => 0, 'days' => $days, 'from' => '', 'to' => '', 'message' => ''];
    if (!Ga4Range::valid($days)) {
      $result['message'] = 'The time range must be 1 to 730 days.';
      return $result;
    }
    $result = Ga4Range::span($days, $this->time->getRequestTime(), $this->zone()) + $result;
    if (!$this->source->isAvailable()) {
      $result['message'] = 'Google Analytics is not connected (no key saved).';
      return $result;
    }
    try {
      $terms = $this->source->fetchRange($days, self::TOP);
      $result['added'] = $this->store->rerank($terms, 'ga4', $days);
      $result['terms'] = count($terms);
      $result['ok'] = TRUE;
    }
    catch (Ga4Exception $e) {
      $result['message'] = $e->getMessage();
      $this->loggerFactory->get('meck_hero_search')->warning('GA4 suggestions refresh (@how) failed: @m', [
        '@how' => $how,
        '@m' => $e->getMessage(),
      ]);
    }
    catch (\Throwable $e) {
      $result['message'] = 'Unexpected problem while reading Google Analytics (' . get_class($e) . ').';
      $this->loggerFactory->get('meck_hero_search')->warning('GA4 suggestions refresh (@how) failed: @c', [
        '@how' => $how,
        '@c' => get_class($e),
      ]);
    }
    $this->settings->setLast([
      'time' => $this->time->getRequestTime(),
      'zone' => $this->zone(),
      'how' => $how,
    ] + $result);
    return $result;
  }

  /**
   * The site time zone.
   */
  protected function zone(): string {
    return (string) ($this->configFactory->get('system.date')->get('timezone.default') ?: 'America/New_York');
  }

  /**
   * Cron: once a night, after 1 AM site time.
   *
   * Each range saved in a Hero search block (1.2.0), then the saved default
   * range.
   *
   * @return bool
   *   TRUE when it ran this time.
   */
  public function nightly(): bool {
    if (!$this->source->isAvailable()) {
      return FALSE;
    }
    $zone = $this->zone();
    $now = (new \DateTimeImmutable('@' . $this->time->getRequestTime()))->setTimezone(new \DateTimeZone($zone));
    if ((int) $now->format('G') < self::NIGHT_HOUR) {
      return FALSE;
    }
    $last = $this->settings->last();
    if (($last['how'] ?? '') === 'cron' && !empty($last['time'])) {
      $then = (new \DateTimeImmutable('@' . (int) $last['time']))->setTimezone(new \DateTimeZone($zone));
      if ($then->format('Y-m-d') === $now->format('Y-m-d')) {
        return FALSE;
      }
    }
    // Ranges saved in blocks first, the saved default last (so the
    // settings page's counts and "last refresh" are the default range).
    foreach (array_keys($this->settings->blockRanges($this->time->getRequestTime())) as $days) {
      $this->run((int) $days, 'cron');
    }
    $this->run($this->settings->rangeDays(), 'cron');
    return TRUE;
  }

}
