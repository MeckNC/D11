<?php

namespace Drupal\aggregator_test\Hook;

use Drupal\Core\Hook\Attribute\Hook;

/**
 * Hook implementations for aggregator_test.
 */
class AggregatorTestHooks {
  /**
   * @file
   * Helper module for the Aggregator tests.
   */

  /**
   * Implements hook_aggregator_fetcher_info_alter().
   */
  #[Hook('aggregator_fetcher_info_alter')]
  public static function aggregatorFetcherInfoAlter(array &$info) {
    $info['aggregator_test_fetcher']['definition_altered'] = TRUE;
  }

  /**
   * Implements hook_aggregator_parser_info_alter().
   */
  #[Hook('aggregator_parser_info_alter')]
  public static function aggregatorParserInfoAlter(array &$info) {
    $info['aggregator_test_parser']['definition_altered'] = TRUE;
  }

  /**
   * Implements hook_aggregator_processor_info_alter().
   */
  #[Hook('aggregator_processor_info_alter')]
  public static function aggregatorProcessorInfoAlter(array &$info) {
    $info['aggregator_test_processor']['definition_altered'] = TRUE;
  }

}
