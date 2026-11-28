<?php

declare(strict_types=1);

namespace Drupal\meck_listing_filter_test;

use Drupal\Core\State\StateInterface;
use Drupal\meck_listing_filter\ListingSourceInterface;

/**
 * Items from State, counting how often the "index" is read.
 */
class TestSource implements ListingSourceInterface {

  public function __construct(protected StateInterface $state) {}

  /**
   * {@inheritdoc}
   */
  public function id(): string {
    return 'test';
  }

  /**
   * {@inheritdoc}
   */
  public function label(): string {
    return 'Test things';
  }

  /**
   * {@inheritdoc}
   */
  public function nouns(): array {
    return ['thing', 'things'];
  }

  /**
   * {@inheritdoc}
   */
  public function facets(): array {
    return ['color' => ['label' => 'Color']];
  }

  /**
   * {@inheritdoc}
   */
  public function cardLayout(): string {
    return 'grid';
  }

  /**
   * {@inheritdoc}
   */
  public function items(): array {
    $this->state->set('meck_listing_filter_test.reads', (int) $this->state->get('meck_listing_filter_test.reads', 0) + 1);
    if ($this->state->get('meck_listing_filter_test.fail')) {
      throw new \RuntimeException('index down');
    }
    return (array) $this->state->get('meck_listing_filter_test.items', []);
  }

}
