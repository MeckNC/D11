<?php

namespace Drupal\meck_services_listing\Plugin\Block;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\meck_services_listing\MeckViewsBlockBase;
use Drupal\views\Views;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a 'ServicesViews' Block.
 *
 * @Block(
 *  id = "services_views_block",
 *  admin_label = @Translation("Services listing"),
 * )
 */
class ServicesViewsBlock extends MeckViewsBlockBase implements ContainerFactoryPluginInterface {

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

    // Gracefully handle previous values.
    if ($values->age_group) {
      if (!is_object($values->age_group[0])) {
        foreach ($values->age_group as &$age_group) {
          $term = $this->entityTypeManager
            ->getStorage('taxonomy_term')->load($age_group);
          $n = new \stdClass();
          $n->id = $term->id();
          $n->uuid = $term->uuid();
          $n->label = $term->label();
          $n->type = 'taxonomy_term';
          $n->bundle = 'age_group';
          $age_group = $n;
        }
      }
    }

    if ($values->service_type) {
      if (!is_object($values->service_type[0])) {
        foreach ($values->service_type as &$program_type) {
          $term = $this->entityTypeManager
            ->getStorage('taxonomy_term')->load($program_type);
          $n = new \stdClass();
          $n->id = $term->id();
          $n->uuid = $term->uuid();
          $n->label = $term->label();
          $n->type = 'taxonomy_term';
          $n->bundle = 'age_group';
          $program_type = $n;
        }
      }
    }

    $form['filters'] = [
      '#type' => 'rjsf_editor',
      '#server_validation' => TRUE,
      '#client_validation' => TRUE,
      '#default_value' => $values,
      '#schema' => [
        'type' => 'object',
        'properties' => [
          'group' => [
            'title' => 'Group results by',
            'type' => 'string',
            'default' => 'block_1',
            'enum' => [
              'block_2',
              'block_1',
            ],
            'enumNames' => [
              'None',
              'Department',
            ],
          ],
          'service_image' => [
            'title' => 'Display Service Image',
            'type' => 'boolean',
            'default' => FALSE,
          ],
          'facilities' => [
            'title' => 'Facility',
            'description' => 'Add facility to show services for facility',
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
                  'sort' => [
                    'field' => '_none',
                    'direction' => 'ASC',
                  ],
                ],
              ],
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
                  'sort' => [
                    'field' => '_none',
                    'direction' => 'ASC',
                  ],
                ],
              ],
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
                  'sort' => [
                    'field' => '_none',
                    'direction' => 'ASC',
                  ],
                ],
              ],
            ],
          ],
          'service_types' => [
            'title' => 'Service types',
            'description' => 'Select the service types to show services for',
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
                  'target_bundles' => ['service_type'],
                  'sort' => [
                    'field' => '_none',
                    'direction' => 'ASC',
                  ],
                ],
              ],
            ],
          ],
        ],
        'dependencies' => [
          'group' => [
            'oneOf' => [
                [
                  'properties' => [
                    'group' => [
                      'enum' => ['block_1'],
                    ],
                    'hide_images' => [
                      'title' => 'Display Department Image',
                      'type' => 'boolean',
                      'default' => FALSE,
                    ],
                    'no_description' => [
                      'type' => 'boolean',
                      'title' => 'No Description',
                      "default" => FALSE,
                    ],
                  ],
                ],
                [
                  'properties' => [
                    'group' => [
                      'enum' => ['block_2'],
                    ],
                  ],
                ],
            ],
          ],
        ],
      ],
      '#uiSchema' => [
        'facilities' => [
          'ui:field' => 'entity_autocomplete',
        ],
        'age_groups' => [
          'ui:field' => 'entity_autocomplete',
        ],
        'program_types' => [
          'ui:field' => 'entity_autocomplete',
        ],
        'service_types' => [
          'ui:field' => 'entity_autocomplete',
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

    // Gracefully handle previous values.
    if (isset($values->age_groups) && $values->age_groups) {
      if (!is_object($values->age_groups[0])) {
        foreach ($values->age_group as &$age_group) {
          $term = $this->entityTypeManager
            ->getStorage('taxonomy_term')->load($age_group);
          $n = new \stdClass();
          $n->id = $term->id();
          $n->uuid = $term->uuid();
          $n->label = $term->label();
          $n->type = 'taxonomy_term';
          $n->bundle = 'age_group';
          $age_group = $n;
        }
      }
    }

    if (isset($values->program_types) && $values->program_types) {
      if (!is_object($values->program_types[0])) {
        foreach ($values->program_types as &$program_type) {
          $term = $this->entityTypeManager
            ->getStorage('taxonomy_term')->load($program_type);
          $n = new \stdClass();
          $n->id = $term->id();
          $n->uuid = $term->uuid();
          $n->label = $term->label();
          $n->type = 'taxonomy_term';
          $n->bundle = 'program_type';
          $program_type = $n;
        }
      }
    }

    $age_groups = $this->preprocessUUIDs((array) $values->age_groups ?? []);
    $program_types = $this->preprocessUUIDs((array) $values->program_types ?? []);
    $facilities = $this->preprocessUUIDs((array) $values->facilities ?? []);
    $service_types = $this->preprocessUUIDs((array) $values->service_types ?? []);

    $view = Views::getView('services_listing');
    $display_id = $values->group;

    $args = [
      $age_groups,
      $program_types,
      $facilities,
      $service_types,
    ];

    $view->hide_images = FALSE;
    $view->service_image = FALSE;
    $view->no_description = FALSE;

    if (empty($values->hide_images)) {
      $view->hide_images = TRUE;
    }
    if (!empty($values->service_image)) {
      $view->service_image = TRUE;
    }
    if (empty($values->no_description)) {
      $view->no_description = TRUE;
    }
    $view->group = $values->group;
    $view->block_preview = $this->inPreview;

    return $this->buildViewRenderArray($view, $display_id, $args);
  }

}
