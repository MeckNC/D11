<?php

declare(strict_types=1);

namespace Drupal\meck_listing_search;

/**
 * When a snapshot may be rebuilt from SearchStax.
 *
 * Default: every 60 minutes from 8am to 6pm Eastern, Monday to Friday. A
 * source with no snapshot yet is always due, so a new site fills its
 * listing on the first cron run.
 */
final class RefreshWindow {

  /**
   * Creates a window.
   *
   * @param int $interval
   *   Minutes between rebuilds (15 to 1440).
   * @param int $start
   *   First hour of the day a rebuild may run (0 to 23).
   * @param int $end
   *   Hour the window closes (1 to 24; a rebuild may start before it).
   * @param bool $weekdays
   *   TRUE for Monday to Friday only.
   * @param string $timezone
   *   The window's time zone.
   */
  public function __construct(
    public readonly int $interval = 60,
    public readonly int $start = 8,
    public readonly int $end = 18,
    public readonly bool $weekdays = TRUE,
    public readonly string $timezone = 'America/New_York',
  ) {}

  /**
   * A window from the module settings.
   */
  public static function fromSettings(array $settings): self {
    $interval = min(1440, max(15, (int) ($settings['interval'] ?? 60)));
    $start = min(23, max(0, (int) ($settings['start_hour'] ?? 8)));
    $end = min(24, max($start + 1, (int) ($settings['end_hour'] ?? 18)));
    $timezone = (string) ($settings['timezone'] ?? 'America/New_York');
    if (!in_array($timezone, \DateTimeZone::listIdentifiers(), TRUE)) {
      $timezone = 'America/New_York';
    }
    return new self($interval, $start, $end, (bool) ($settings['weekdays_only'] ?? TRUE), $timezone);
  }

  /**
   * TRUE when the time is inside the window.
   */
  public function isOpen(int $now): bool {
    $time = (new \DateTimeImmutable('@' . $now))->setTimezone(new \DateTimeZone($this->timezone));
    if ($this->weekdays && (int) $time->format('N') >= 6) {
      return FALSE;
    }
    $hour = (int) $time->format('G');
    return $hour >= $this->start && $hour < $this->end;
  }

  /**
   * TRUE when a snapshot built at $built should be rebuilt now.
   *
   * @param int $now
   *   The time now.
   * @param int $built
   *   When the snapshot was built; 0 for never.
   */
  public function isDue(int $now, int $built): bool {
    if ($built <= 0) {
      return TRUE;
    }
    // A few seconds' slack, so cron running on the hour is not skipped
    // because the last run started a moment later.
    return $this->isOpen($now) && $now - $built >= $this->interval * 60 - 120;
  }

  /**
   * A short description for the settings page.
   */
  public function describe(): string {
    $hour = static function (int $h): string {
      $h %= 24;
      return ($h % 12 === 0 ? 12 : $h % 12) . ($h < 12 ? 'am' : 'pm');
    };
    return sprintf(
      'Every %d minutes, %s to %s%s (%s).',
      $this->interval,
      $hour($this->start),
      $this->end === 24 ? 'midnight' : $hour($this->end),
      $this->weekdays ? ', Monday to Friday' : ', every day',
      $this->timezone,
    );
  }

}
