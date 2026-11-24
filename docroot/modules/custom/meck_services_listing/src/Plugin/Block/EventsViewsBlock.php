<?php

namespace Drupal\meck_services_listing\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_services_listing\MeckViewsBlockBase;
use Drupal\views\Element\View;
use Drupal\views\Views;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;

/**
 * Provides a 'EventsViews' Block.
 *
 * @Block(
 *  id = "events_views_block",
 *  admin_label = @Translation("Event listing"),
 * )
 */
class EventsViewsBlock extends MeckViewsBlockBase implements ContainerFactoryPluginInterface {

  /**
   * {@inheritdoc}
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, EntityTypeManagerInterface $entityTypeManager) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->entityTypeManager = $entityTypeManager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new self(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('entity_type.manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $values = json_decode($this->configuration['filters']['value'] ?? '{}');

    $form['filters'] = [
      '#type' => 'rjsf_editor',
      '#server_validation' => TRUE,
      '#client_validation' => TRUE,
      '#default_value' => $values,
      '#schema' => [
        'type' => 'object',
        'properties' => [
          'num_display' => [
            'title' => 'Number to display',
            'type' => 'integer',
            'min' => 1,
            'default' => 4,
          ],
          'event_categories' => [
            'title' => 'Event Category',
            'description' => 'Select the event categories to show events for',
            'type' => 'array',
            'maxItems' => 100,
            'items' => [
              'type' => 'object',
            ],
            'default' => [],
            'format' => 'entity_reference',
            '$filters' => [
              '$func' => 'entity_autocomplete',
              '$vars' => [
                'target_type' => 'taxonomy_term',
                'handler' => 'default',
                'handler_settings' => [
                  'target_bundles' => ['events_category'],
                  'sort'=> [
                    'field' => '_none',
                    'direction' => 'ASC',
                  ],
                ]
              ]
            ]
          ],
          'facilities' => [
            'title' => 'Facility',
            'description' => 'Select the facilities to show events for',
            'type' => 'array',
            'maxItems' => 100,
            'items' => [
              'type' => 'object',
            ],
            'default' => [],
            'format' => 'entity_reference',
            '$filters' => [
              '$func' => 'entity_autocomplete',
              '$vars' => [
                'target_type' => 'node',
                'handler' => 'default',
                'handler_settings' => [
                  'target_bundles' => ['facility'],
                  'sort'=> [
                    'field' => '_none',
                    'direction' => 'ASC',
                  ],
                ]
              ]
            ],
          ],
          'age_groups' => [
            'title' => 'Age groups',
            'description' => 'Select the age groups to show services for',
            'type' => 'array',
            'maxItems' => 100,
            'items' => [
              'type' => 'object',
            ],
            'default' => [],
            'format' => 'entity_reference',
            '$filters' => [
              '$func' => 'entity_autocomplete',
              '$vars' => [
                'target_type' => 'taxonomy_term',
                'handler' => 'default',
                'handler_settings' => [
                  'target_bundles' => ['age_group'],
                  'sort'=> [
                    'field' => '_none',
                    'direction' => 'ASC',
                  ],
                ]
              ]
            ],
          ],
          'program_types' => [
            'title' => 'Program types',
            'description' => 'Select the program types to show services for',
            'type' => 'array',
            'maxItems' => 100,
            'items' => [
              'type' => 'object',
            ],
            'default' => [],
            'format' => 'entity_reference',
            '$filters' => [
              '$func' => 'entity_autocomplete',
              '$vars' => [
                'target_type' => 'taxonomy_term',
                'handler' => 'default',
                'handler_settings' => [
                  'target_bundles' => ['program_type'],
                  'sort'=> [
                    'field' => '_none',
                    'direction' => 'ASC',
                  ],
                ]
              ]
            ]
          ],
          'display_images' => [
            'type' => 'boolean',
            'title' => 'Display images',
            "default" => TRUE,
          ],
          'display_address' => [
            'type' => 'boolean',
            'title' => 'Display Address',
            "default" => TRUE,
          ],

        ],
      ],
      '#uiSchema' => [
        'event_categories' => [
          'ui:field' => 'entity_autocomplete'
        ],
        'facilities' => [
          'ui:field' => 'entity_autocomplete'
        ],
        'age_groups' => [
          'ui:field' => 'entity_autocomplete'
        ],
        'program_types' => [
          'ui:field' => 'entity_autocomplete'
        ],
      ],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    $this->configuration['filters'] = $form_state->getValue('filters');
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $values = json_decode($this->configuration['filters']['value'] ?? '{}');

    $event_categories = $this->preprocessUUIDs((array) $values?->event_categories ?? []);
    $facilities = $this->preprocessUUIDs((array) $values?->facilities ?? []);
    $age_groups= $this->preprocessUUIDs((array) $values?->age_groups ?? []);
    $program_types = $this->preprocessUUIDs((array) $values?->program_types ?? []);

    $view = Views::getView('event_listing');
    $display_id = 'block_1';

    $args = [
      $event_categories,
      $facilities,
      $age_groups,
      $program_types,
    ];

    $view->block_preview = $this->inPreview;
    $view->display_images = isset($values->display_images) ? $values->display_images :'';
    $view->display_address = isset($values->display_address) ? $values->display_address :'';

    $numDisplay = (int) ($values->num_display ?? 4);
    $view->setItemsPerPage($numDisplay);

    return $this->buildViewRenderArray($view, $display_id, $args);
  }

}
