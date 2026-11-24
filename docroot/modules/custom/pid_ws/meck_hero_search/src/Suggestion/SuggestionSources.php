<?php

declare(strict_types=1);

namespace Drupal\meck_hero_search\Suggestion;

use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\meck_hero_search\Suggestion\Source\SearchStaxPopularSource;

/**
 * Collects the suggestion sources and refreshes the suggestion store.
 */
final class SuggestionSources {

  /**
   * Sources by id.
   *
   * @var \Drupal\meck_hero_search\Suggestion\SuggestionSourceInterface[]
   */
  protected array $sources = [];

  public function __construct(
    protected SuggestionStore $store,
    protected LoggerChannelFactoryInterface $loggerFactory,
  ) {}

  /**
   * Service collector callback.
   */
  public function addSource(SuggestionSourceInterface $source): void {
    $this->sources[$source->id()] = $source;
  }

  /**
   * Every source, available or not.
   *
   * @return \Drupal\meck_hero_search\Suggestion\SuggestionSourceInterface[]
   *   Sources by id.
   */
  public function all(): array {
    return $this->sources;
  }

  /**
   * TRUE when at least one source is connected.
   */
  public function anyAvailable(): bool {
    foreach ($this->sources as $source) {
      if ($source->isAvailable()) {
        return TRUE;
      }
    }
    return FALSE;
  }

  /**
   * Reads every connected source into the store (suggestions only).
   *
   * Ranged sources (GA4) re-rank for $days (NULL: their saved default);
   * other sources add terms, except SearchStax (1.4.0), which refreshes its
   * own separate list. No block's live pills are touched.
   *
   * @return array<string, int>
   *   Source id => new suggestions added.
   */
  public function refresh(int $limit = 25, ?int $days = NULL): array {
    $out = [];
    foreach ($this->sources as $id => $source) {
      if (!$source->isAvailable()) {
        continue;
      }
      if ($source instanceof SearchStaxPopularSource) {
        // 1.4.0: the SearchStax list is kept apart; never added to the store.
        $out[$id] = $source->refresh() ? count($source->terms()) : 0;
        continue;
      }
      try {
        $out[$id] = $source instanceof RangedSuggestionSourceInterface
          ? $this->store->rerank($days === NULL ? $source->fetch($limit) : $source->fetchRange($days, $limit), $id, $days ?? 0)
          : $this->store->add($source->fetch($limit), $id);
      }
      catch (\Throwable $e) {
        $this->loggerFactory->get('meck_hero_search')->warning('Suggestion source @id failed: @m', [
          '@id' => $id,
          '@m' => $e->getMessage(),
        ]);
        $out[$id] = 0;
      }
    }
    return $out;
  }

}
