<?php

namespace Drupal\meck_search\Plugin\search_api\processor;

use Drupal\search_api\Datasource\DatasourceInterface;
use Drupal\search_api\Item\ItemInterface;
use Drupal\search_api\Processor\ProcessorPluginBase;
use Drupal\search_api\Processor\ProcessorProperty;

/**
 * Adds a event date field to each indexed data.
 *
 * @SearchApiProcessor(
 *   id = "event_date",
 *   label = @Translation("Meck event date"),
 *   description = @Translation("Get the closest upcoming date for recurring event"),
 *   stages = {
 *     "add_properties" = 0,
 *   },
 *   locked = false,
 *   hidden = false,
 * )
 */
class EventDate extends ProcessorPluginBase {
  /**
   * {@inheritdoc}
   */
  public function getPropertyDefinitions(DatasourceInterface $datasource = NULL) {
    $properties = [];

    if (!$datasource) {
      $definition = [
        'label' => $this->t('Meck event date'),
        'description' => $this->t('Meck event date'),
        'type' => 'string',
        'processor_id' => $this->getPluginId(),
      ];
      $properties['event_date'] = new ProcessorProperty($definition);
    }
    return $properties;
  }

  /**
   * {@inheritdoc}
   */
  public function addFieldValues(ItemInterface $item) {
    $datasource_id = $item->getDatasourceId();
    if ($datasource_id == 'entity:node') {
      $node = $item->getOriginalObject()->getValue();
      $content_type = $node->getType();
      // Meck Event (Layout Builder) is indexed the same way as Event.
      if (in_array($content_type, ['event', 'meck_event'], TRUE)) {
        $meck_event_date = '';
        if ($event_dates = $node->get('field_event_datetime')) {
          $current = time();
          $diff = -1;
          foreach ($event_dates as $date) {
            $timestamp = $date->get('value')->getString();
            if ($timestamp > $current) {
              if ($diff < 0 or $timestamp - $current < $diff) {
                $diff = $timestamp - $current;
                $meck_event_date = $timestamp;
              }
            }
          }
        }

        $fields = $this->getFieldsHelper()->filterForPropertyPath($item->getFields(), NULL, 'event_date');
        foreach($fields as $field) {
          $field->addValue($meck_event_date);
        }
      }
    }
  }
}
