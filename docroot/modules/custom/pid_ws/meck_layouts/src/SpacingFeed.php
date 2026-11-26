<?php

declare(strict_types=1);

namespace Drupal\meck_layouts;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Lock\LockBackendInterface;
use Drupal\Core\State\StateInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Publishes and refreshes the numeric spacing feed.
 */
final class SpacingFeed {

  /**
   * 2.0.28: read through meck_regions' settings feed, the same parent
   * endpoint as Meck Colors, Typography and Tabs.
   */
  public const PATH = '/meck-regions/settings/spacing';
  private const TTL = 600;
  private const CHECKED = 'meck_layouts.spacing_checked';
  private const READ = 'meck_layouts.spacing_read';

  public function __construct(
    private readonly Spacing $spacing,
    private readonly ConfigFactoryInterface $configFactory,
    private readonly StateInterface $state,
    private readonly TimeInterface $time,
    private readonly LockBackendInterface $lock,
    private readonly RequestStack $requests,
  ) {}

  public function sourceUrl(): ?string {
    return \Drupal::service('meck_regions.county_source')->baseUrl();
  }

  public function isSource(): bool {
    return \Drupal::service('meck_regions.county_source')->role() === 'county';
  }

  /**
   * Department sites always follow the parent site (2.0.28).
   *
   * The per-site pull_enabled switch is no longer read: section spacing has
   * one source, the parent set in meck_regions, like Meck Colors.
   */
  public function isEnabled(): bool {
    return TRUE;
  }

  public function lastRead(): ?int {
    return $this->state->get(self::READ)[$this->sourceUrl() ?? ''] ?? NULL;
  }

  /**
   * Tries at most once every ten minutes, keeping spacing on any bad read.
   */
  public function refreshIfStale(): bool {
    $url = $this->sourceUrl();
    if (!$this->isEnabled() || $this->isSource() || $url === NULL || $this->requests->getMainRequest() === NULL) {
      return FALSE;
    }
    $now = $this->time->getCurrentTime();
    if (($this->state->get(self::CHECKED)[$url] ?? 0) > $now - self::TTL
      || !$this->lock->acquire(self::CHECKED, 30.0)) {
      return FALSE;
    }
    try {
      $this->state->resetCache();
      if (($this->state->get(self::CHECKED)[$url] ?? 0) > $now - self::TTL) {
        return FALSE;
      }
      $this->state->set(self::CHECKED, [$url => $now]);
      $payload = \Drupal::service('meck_regions.county_source')->fetch(self::PATH, self::TTL, FALSE, 8192);
      $values = Spacing::normalize($payload);
      if ($values === NULL) {
        return FALSE;
      }
      $this->spacing->save($values);
      $this->state->set(self::READ, [$url => $now]);
      return TRUE;
    }
    catch (\RuntimeException) {
      return FALSE;
    }
    finally {
      $this->lock->release(self::CHECKED);
    }
  }

}
