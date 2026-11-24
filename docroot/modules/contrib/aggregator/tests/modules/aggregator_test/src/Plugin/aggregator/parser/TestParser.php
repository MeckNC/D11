<?php

namespace Drupal\aggregator_test\Plugin\aggregator\parser;

use Drupal\aggregator\Attribute\AggregatorParser;
use Drupal\aggregator\FeedInterface;
use Drupal\aggregator\Plugin\aggregator\parser\DefaultParser;
use Drupal\aggregator\Plugin\ParserInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Defines a Test parser implementation.
 *
 * Parses RSS, Atom and RDF feeds.
 */
#[AggregatorParser(
  id: 'aggregator_test_parser',
  title: new TranslatableMarkup('Test parser'),
)]
class TestParser extends DefaultParser implements ParserInterface {

  /**
   * Implements \Drupal\aggregator\Plugin\ParserInterface::parse().
   *
   * @todo Actually test this.
   * // phpcs:disable
   */
  public function parse(FeedInterface $feed) {
    return parent::parse($feed);
  }

}
