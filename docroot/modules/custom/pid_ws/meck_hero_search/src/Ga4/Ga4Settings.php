<?php

declare(strict_types=1);

namespace Drupal\meck_hero_search\Ga4;

use Drupal\Core\State\StateInterface;
use Drupal\meck_keys\KeyStore;
use Symfony\Component\HttpFoundation\RequestStack;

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

  /**
   * "Search terms from": every county site, this site's address, or a list.
   */
  public const SCOPES = ['all', 'site', 'list'];

  /**
   * Most addresses in the "These addresses" list.
   */
  public const MAX_HOSTS = 20;

  /**
   * The property ID's id on Keys and settings (1.7.1).
   */
  public const PROPERTY_STORE_ID = 'meck_hero_search.ga4_property';

  public function __construct(
    protected StateInterface $state,
    protected ?RequestStack $requestStack = NULL,
    protected ?KeyStore $keyStore = NULL,
  ) {}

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
      'hosts' => [],
      'site_host' => '',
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
    // 1.7.1: Keys and settings (or the environment's secrets file) first.
    $stored = trim((string) $this->keyStore?->get(self::PROPERTY_STORE_ID));
    if (self::validProperty($stored)) {
      return $stored;
    }
    return (string) $this->get()['property_id'];
  }

  /**
   * Sets the property ID.
   */
  public function setPropertyId(string $id): void {
    $id = trim($id);
    if ($this->keyStore !== NULL && self::validProperty($id)) {
      $this->keyStore->set(self::PROPERTY_STORE_ID, $id);
    }
    $this->put('property_id', $id);
  }

  /**
   * Keys and settings check for the property ID (empty is allowed).
   */
  public static function validatePropertyValue(string $value): ?string {
    $value = trim($value);
    return $value === '' || self::validProperty($value)
      ? NULL
      : (string) t('Use the property number, 6 to 12 digits (for example @id).', ['@id' => self::DEFAULT_PROPERTY]);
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

  /**
   * "Search terms from" (1.5.0): 'all', 'site' or 'list'.
   *
   * Not saved yet: 'all' on the county (www) site, 'site' on every other
   * site, so a fresh install or reinstall is right without anyone saving.
   */
  public function scope(): string {
    $scope = $this->get()['scope'] ?? NULL;
    return in_array($scope, self::SCOPES, TRUE) ? $scope : $this->defaultScope();
  }

  /**
   * The scope used until one is saved.
   */
  public function defaultScope(): string {
    try {
      if (class_exists('\\Drupal\\meck_regions\\CountySite') && \Drupal::moduleHandler()->moduleExists('meck_regions')) {
        return \Drupal\meck_regions\CountySite::isCounty() ? 'all' : 'site';
      }
    }
    catch (\Throwable) {
      // No site role available: keep the county-wide behavior.
    }
    return 'all';
  }

  /**
   * TRUE when a scope has been saved on this site.
   */
  public function scopeSaved(): bool {
    return in_array($this->get()['scope'] ?? NULL, self::SCOPES, TRUE);
  }

  /**
   * The saved "These addresses" list.
   */
  public function hostList(): array {
    return self::cleanHosts((array) $this->get()['hosts']);
  }

  /**
   * Saves the scope and the address list.
   */
  public function setScope(string $scope, array $hosts): void {
    $all = $this->get();
    $all['scope'] = in_array($scope, self::SCOPES, TRUE) ? $scope : 'all';
    $all['hosts'] = self::cleanHosts($hosts);
    $this->state->set(self::STATE_KEY, $all);
  }

  /**
   * This site's public address (1.7.1), for example www.mecknc.gov.
   *
   * The address visitors use and Google Analytics records. Set it where the
   * site is opened on another address (the Cloud IDE, Stage's Acquia address
   * or before the domain moves); empty means the address the site is on.
   */
  public function publicHost(): string {
    $host = (string) ($this->get()['public_host'] ?? '');
    return self::validHost($host) ? $host : '';
  }

  /**
   * Saves the public address; anything not a host name clears it.
   */
  public function setPublicHost(string $host): void {
    $clean = self::cleanHosts($host);
    $this->put('public_host', $clean[0] ?? '');
  }

  /**
   * The address the site is opened on: the current request's, else the last
   * one seen (cron from drush without --uri has no real host, "default").
   */
  public function currentHost(): string {
    $request = $this->requestStack?->getCurrentRequest();
    $host = $request ? strtolower($request->getHost()) : '';
    if (self::validHost($host)) {
      if (($this->get()['site_host'] ?? '') !== $host) {
        $this->put('site_host', $host);
      }
      return $host;
    }
    $saved = (string) ($this->get()['site_host'] ?? '');
    return self::validHost($saved) ? $saved : '';
  }

  /**
   * This site's address: the public address when set (1.7.1), else the
   * address the site is opened on (currentHost()).
   */
  public function siteHost(): string {
    $public = $this->publicHost();
    return $public !== '' ? $public : $this->currentHost();
  }

  /**
   * The GA4 hostName values to filter on.
   *
   * @return string[]|null
   *   [] for every county site, the addresses to keep, or NULL when this
   *   site's address (or the list) is not known, so nothing is fetched.
   */
  public function resolvedHosts(): ?array {
    return match ($this->scope()) {
      'site' => ($host = $this->siteHost()) !== '' ? [$host] : NULL,
      'list' => $this->hostList() ?: NULL,
      default => [],
    };
  }

  /**
   * TRUE for a host name such as parks.mecknc.gov (no scheme, port or path).
   */
  public static function validHost(string $host): bool {
    return strlen($host) <= 253
      && preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $host) === 1;
  }

  /**
   * Host names from typed text: lower case, no scheme or path, no duplicates.
   *
   * @param array|string $hosts
   *   A list, or text with one address per line (commas also split).
   */
  public static function cleanHosts(array|string $hosts): array {
    $items = is_array($hosts) ? $hosts : preg_split('/[\s,]+/', $hosts);
    $out = [];
    foreach ($items as $item) {
      $host = strtolower(trim((string) $item));
      $host = (string) preg_replace('~^[a-z][a-z0-9+.-]*://~', '', $host);
      $host = (string) preg_replace('~[/:?#].*$~', '', $host);
      if (self::validHost($host)) {
        $out[$host] = $host;
      }
    }
    return array_slice(array_values($out), 0, self::MAX_HOSTS);
  }

}
