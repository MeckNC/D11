<?php

declare(strict_types=1);

namespace Drupal\meck_hero_search\Suggestion;

/**
 * A pluggable source of top site-search terms (pill SUGGESTIONS only).
 *
 * A source only reads search terms. What it returns goes into the
 * suggestion store; it never touches a block's live pills. Editors approve
 * each suggestion in the Hero search block form before it can appear.
 *
 * Add a source: a service tagged "meck_hero_search.suggestion_source" whose
 * class implements this interface. Credentials (API keys, service accounts)
 * belong in settings.php or the site's key store, never in this module.
 */
interface SuggestionSourceInterface {

  /**
   * Machine name, for example "ga4".
   */
  public function id(): string;

  /**
   * Name shown to editors, for example "Google Analytics site search".
   */
  public function label(): string;

  /**
   * TRUE when the source can be read right now (connected and configured).
   */
  public function isAvailable(): bool;

  /**
   * One line for editors: connected, or what is missing.
   */
  public function status(): string;

  /**
   * The top search terms, most searched first.
   *
   * @param int $limit
   *   Most terms to return.
   *
   * @return array<int, array{term: string, count: int}>
   *   Terms and how often they were searched (0 when unknown).
   */
  public function fetch(int $limit = 20): array;

}
