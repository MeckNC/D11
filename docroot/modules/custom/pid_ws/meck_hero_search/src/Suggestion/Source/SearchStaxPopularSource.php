<?php

declare(strict_types=1);

namespace Drupal\meck_hero_search\Suggestion\Source;

use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\meck_hero_search\Suggestion\SuggestionSourceInterface;

/**
 * SearchStax popular searches (connected in 1.4.0 through Search suggest).
 *
 * Reads the optional service meck_search_suggest.popular (module Search
 * suggest 1.0.0), which calls the SearchStax Popular Search API with the
 * entries on Configuration > Meck Components > Keys and settings. Without
 * that module, or without the entries, this source is "Not connected" and
 * the SearchStax list in the block form shows only the unavailable note.
 * Since 1.4.0 it no longer reads $settings['meck_hero_search']['sources'].
 *
 * The SearchStax terms and counts are a SEPARATE list (lock D9): they are
 * never written into the GA4 suggestion rows or counts, and the GA4 re-rank
 * never touches them. Editors pick from them by hand in the block form;
 * nothing is approved or shown automatically, and Top N automatic stays
 * GA4 only.
 *
 * @see \Drupal\meck_search_suggest\PopularTerms
 */
final class SearchStaxPopularSource implements SuggestionSourceInterface {

  use StringTranslationTrait;

  /**
   * @param object|null $popular
   *   The meck_search_suggest.popular service, or NULL when Search suggest
   *   is not installed.
   */
  public function __construct(
    protected ?object $popular = NULL,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function id(): string {
    return 'searchstax';
  }

  /**
   * {@inheritdoc}
   */
  public function label(): string {
    return (string) $this->t('SearchStax popular searches');
  }

  /**
   * {@inheritdoc}
   *
   * Connected: Search suggest is on and its popular-search entries are set.
   */
  public function isAvailable(): bool {
    return $this->popular !== NULL && $this->popular->configured();
  }

  /**
   * TRUE when the SearchStax list can be shown (latest fetch ok, < 7 days).
   */
  public function listAvailable(): bool {
    return $this->popular !== NULL && $this->popular->available();
  }

  /**
   * The SearchStax terms with their own view counts (empty if unavailable).
   *
   * @return array<int, array{term: string, count: int}>
   *   Most viewed first.
   */
  public function terms(): array {
    return $this->listAvailable() ? $this->popular->terms() : [];
  }

  /**
   * Asks Search suggest for a new list (it allows one call an hour).
   */
  public function refresh(): bool {
    return $this->isAvailable() && $this->popular->refresh();
  }

  /**
   * Nightly refresh from cron.
   */
  public function cron(): bool {
    return $this->isAvailable() && $this->popular->cron();
  }

  /**
   * {@inheritdoc}
   */
  public function status(): string {
    if ($this->popular === NULL) {
      return (string) $this->t('Not connected. Turn on the Search suggest module and enter the SearchStax popular search entries on Configuration > Meck Components > Keys and settings.');
    }
    if (!$this->popular->configured()) {
      return (string) $this->t('Not connected. Enter the SearchStax Popular Search API URL, app ID and key on Configuration > Meck Components > Keys and settings.');
    }
    if (!$this->popular->available()) {
      return (string) $this->t('SearchStax popular searches are unavailable right now.');
    }
    return (string) $this->t('Connected. @n terms. Refreshes every night.', ['@n' => count($this->popular->terms())]);
  }

  /**
   * {@inheritdoc}
   *
   * The SearchStax list for reading only. SuggestionSources::refresh() never
   * adds these to the GA4 suggestion store.
   */
  public function fetch(int $limit = 20): array {
    return array_slice($this->terms(), 0, max(0, $limit));
  }

}
