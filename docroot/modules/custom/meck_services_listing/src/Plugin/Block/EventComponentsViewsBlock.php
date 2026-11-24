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
 * Provides a 'EventComponentsViews' Block.
 *
 * @Block(
 *  id = "event_components_views_block",
 *  admin_label = @Translation("Events component"),
 * )
 */
class EventComponentsViewsBlock extends MeckViewsBlockBase implements ContainerFactoryPluginInterface {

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
          'display_title' => [
            'type' => 'boolean',
            'title' => 'Display view title',
            "default" => TRUE,
          ],
          'title' => [
            'type' => 'string',
            'title' => 'Events component title',
          ],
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
          'link' => [
            'title' => 'Link',
            'type' => 'object',
            'required' => ['url', 'title'],
            'properties' => [
              'url' => [
                'type' => "string",
              ],
              'entity' => [
                'type' => "object",
              ],
              'title' => [
                'type' => "string",
              ],
            ],
            '$filters' => [
              '$func' => "link",
              '$vars' => [
                'target_type' => "node",
                'handler' => "default",
                'handler_settings' => [
                  'target_bundles' => NULL,
                  'sort' => [
                    'field' => "_none",
                    'direction' => "ASC",
                  ],
                ],
              ],
            ],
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
        'link' => [
          'ui:field' => 'link',
        ],
      ],
      '#renderPreprocess' => [
        'link' => [
          '$plugins' => [
            '$plugin' => 'link',
          ],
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
    $display_id = 'block_2';

    $args = [
      $event_categories,
      $facilities,
      $age_groups,
      $program_types,
    ];

    $view->block_preview = $this->inPreview;
    $view->display_images = isset($values->display_images) ? $values->display_images :'';
    $view->display_address = isset($values->display_address) ? $values->display_address :'';
    $view->display_title = isset($values->display_title) ? $values->display_title :'';
    $view->component_title = isset($values->title) ? $values->title :'';


    $link_url = "";
    if (isset($values->link->entity->id)) {
      $entity = $this->entityTypeManager->getStorage($values->link->entity->type)->load($values->link->entity->id);
      $link_url = $entity->toUrl()->toString();
      $view->link_url = $link_url;
      $view->link_title = $values->link->title;
    }
    elseif(!empty($values->link->url)) {
      $view->link_url = $values->link->url;
      $view->link_title = $values->link->title;
    }
    else {
      $view->link_url = '/events';
      $view->link_title = t('View all Events');
    }

    $numDisplay = (int) ($values->num_display ?? 4);
    $view->setItemsPerPage($numDisplay);

    return $this->buildViewRenderArray($view, $display_id, $args);
  }

}
