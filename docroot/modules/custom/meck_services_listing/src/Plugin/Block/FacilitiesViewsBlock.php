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
 * Provides a 'FacilitiesViews' Block.
 *
 * @Block(
 *  id = "facilities_views_block",
 *  admin_label = @Translation("Facilities listing"),
 * )
 */
class FacilitiesViewsBlock extends MeckViewsBlockBase implements ContainerFactoryPluginInterface {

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
          'group' => [
            'title' => 'Group results by',
            'type' => 'string',
            'default' => 'block_2',
            'enum' => [
              'block_2',
              'block_1',
              'block_3',
            ],
            'enumNames' => [
              'None',
              'Category',
              'Category Parents',
            ],
          ],
          'facility_categories' => [
            'title' => 'Facility categories',
            'description' => 'Select the facility categories to show facilities for',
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
                  'target_bundles' => ['facility_category'],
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
            "default" => FALSE,
          ],
        ],
        'dependencies' => [
          'group' => [
            'oneOf' => [
              [
                'properties' => [
                  'group' => [
                    'enum' => ['block_2'],
                  ],
                  'pager' => [
                    'title' => 'Display pager',
                    'type' => 'boolean',
                    'default' => FALSE,
                  ]
                ],
              ],
              [
                'properties' => [
                  'group' => [
                    'enum' => ['block_1','block_3'],
                  ],
                ],
              ]
            ]
          ]
        ]
      ],
      '#uiSchema' => [
        'facility_categories' => [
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

    $facility_categories = $this->preprocessUUIDs((array) $values->facility_categories ?? []);

    $view = Views::getView('facilities_listing');
    $display_id = $values->group;

    if ($display_id === 'block_2' && !empty($values?->pager) && $values?->pager) {
      $display_id = 'block_2_pager';
    }

    $args = [
      $facility_categories,
    ];

    $view->block_preview = $this->inPreview;
    $view->group = $values->group;
    $view->display_images = $values->display_images ?? FALSE;

    return $this->buildViewRenderArray($view, $display_id, $args);
  }

}
