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
 * Provides a 'NewsViews' Block.
 *
 * @Block(
 *  id = "news_views_block",
 *  admin_label = @Translation("News listing"),
 * )
 */
class NewsViewsBlock extends MeckViewsBlockBase implements ContainerFactoryPluginInterface {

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
          'news_categories' => [
            'title' => 'News Category',
            'description' => 'Select the news categories to show news for',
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
                  'target_bundles' => ['news_category'],
                  'sort'=> [
                    'field' => '_none',
                    'direction' => 'ASC',
                  ],
                ]
              ]
            ],
          ],
          'facilities' => [
            'title' => 'Facility',
            'description' => 'Select the facilities to show news for',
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
        ],
      ],
      '#uiSchema' => [
        'news_categories' => [
          'ui:field' => 'entity_autocomplete'
        ],
        'facilities' => [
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

    $news_categories = $this->preprocessUUIDs((array) $values->news_categories ?? []);
    $facilities = $this->preprocessUUIDs((array) $values->facilities ?? []);

    $view = Views::getView('news_listing');
    $display_id = 'block_1';

    $args = [
      $news_categories,
      $facilities
    ];

    $view->block_preview = $this->inPreview;

    return $this->buildViewRenderArray($view, $display_id, $args);
  }

}
