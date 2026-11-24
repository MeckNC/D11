<?php

declare(strict_types=1);

namespace Drupal\meck_hero_search\Suggestion\Source;

use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\meck_hero_search\Ga4\Ga4Client;
use Drupal\meck_hero_search\Ga4\Ga4Credentials;
use Drupal\meck_hero_search\Ga4\Ga4Exception;
use Drupal\meck_hero_search\Ga4\Ga4Range;
use Drupal\meck_hero_search\Ga4\Ga4Settings;
use Drupal\meck_hero_search\Suggestion\RangedSuggestionSourceInterface;

/**
 * Google Analytics 4 site-search terms (connected in 1.1.0).
 *
 * GA4 Data API runReport on the property from the settings page (default
 * 307552172): dimension searchTerm, metric eventCount, filter eventName =
 * view_search_results, for the chosen range (default last 30 days), top 25
 * after merging duplicates. The key is pasted by the site owner on
 * Configuration > Meck Components > Keys and settings (since 1.3.0); this
 * module never creates keys. Terms
 * only become SUGGESTIONS; editors approve each pill in a block.
 */
final class Ga4SiteSearchSource implements RangedSuggestionSourceInterface {

  use StringTranslationTrait;

  public function __construct(
    protected Ga4Client $client,
    protected Ga4Credentials $credentials,
    protected Ga4Settings $settings,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function id(): string {
    return 'ga4';
  }

  /**
   * {@inheritdoc}
   */
  public function label(): string {
    return (string) $this->t('Google Analytics site-search terms');
  }

  /**
   * {@inheritdoc}
   */
  public function isAvailable(): bool {
    return $this->credentials->has() && Ga4Settings::validProperty($this->settings->propertyId());
  }

  /**
   * {@inheritdoc}
   */
  public function status(): string {
    if (!$this->credentials->has()) {
      return (string) $this->t('Not connected: no key saved. Enter the service-account JSON key on Configuration > Meck Components > Keys and settings. Until then, use "Import top searches".');
    }
    $last = $this->settings->last();
    $when = !empty($last['time']) ? Ga4Range::when((int) $last['time'], (string) ($last['zone'] ?? '')) : '';
    if ($when === '') {
      return (string) $this->t('Connected to property @p. Refreshes every night for the last @d days.', [
        '@p' => $this->settings->propertyId(),
        '@d' => $this->settings->rangeDays(),
      ]);
    }
    return (string) $this->t('Connected to property @p. Refreshes every night for the last @d days. Last refresh @when: @result', [
      '@p' => $this->settings->propertyId(),
      '@d' => $this->settings->rangeDays(),
      '@when' => $when,
      '@result' => !empty($last['ok']) ? $this->t('@n terms (last @days days)', [
        '@n' => $last['terms'] ?? 0,
        '@days' => $last['days'] ?? '',
      ]) : ($last['message'] ?? ''),
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function fetch(int $limit = 25): array {
    return $this->fetchRange($this->settings->rangeDays(), $limit);
  }

  /**
   * {@inheritdoc}
   */
  public function fetchRange(int $days, int $limit = 25): array {
    $key = $this->credentials->get();
    if ($key === NULL) {
      throw new Ga4Exception('No Google Analytics key is saved yet.');
    }
    // 1.5.0: Appearance > Meck Search, "Search terms from".
    $hosts = $this->settings->resolvedHosts();
    if ($hosts === NULL) {
      throw new Ga4Exception('This site\'s address is not known yet, so its search terms cannot be read. Open Appearance > Meck Search once in a browser, or choose "These addresses" and list them.');
    }
    return $this->client->topTerms($key, $this->settings->propertyId(), $days, $limit, $hosts)['terms'];
  }

}
