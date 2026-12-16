<?php

declare(strict_types=1);

namespace Drupal\meck_listing_filter;

use Drupal\Core\DestructableInterface;

/**
 * Rebuilds local listings once per request, after everything is saved.
 *
 * Rebuilding reads every item of the listing. Doing that on each save made a
 * bulk update on hl (386 historic properties) take 34 seconds a page, and
 * made an editor wait as long to save one (1.8.1).
 */
final class LocalRefresh implements DestructableInterface {

  /**
   * The sources to rebuild, keyed by ID.
   *
   * @var array<string, true>
   */
  private array $sources = [];

  public function __construct(
    private readonly SourceManager $manager,
    private readonly Snapshot $snapshot,
  ) {}

  /**
   * Marks a source to be rebuilt at the end of the request.
   */
  public function add(string $id): void {
    $this->sources[$id] = TRUE;
  }

  /**
   * {@inheritdoc}
   */
  public function destruct(): void {
    $ids = array_keys($this->sources);
    $this->sources = [];
    foreach ($ids as $id) {
      $source = $this->manager->get($id);
      if ($source && (!method_exists($source, 'isLocal') || $source->isLocal())) {
        $this->snapshot->refresh($id);
      }
    }
  }

}
