<?php

namespace Drupal\meck_services_listing\Plugin\Block;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\meck_services_listing\MeckViewsBlockBase;
use Drupal\views\Views;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a 'LatestNewsViews' Block.
 *
 * @Block(
 *  id = "latest_news_views_block",
 *  admin_label = @Translation("Latest News listing"),
 * )
 */
class LatestNewsViewsBlock extends MeckViewsBlockBase implements ContainerFactoryPluginInterface {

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
            'title' => 'News component title',
          ],
          'layout' => [
            'title' => 'Layout',
            'type' => 'string',
            'default' => 'block_2',
            'enum' => ['block_2', 'block_3'],
            'enumNames' => ['2x2', '3x2'],
          ],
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
                  'sort' => [
                    'field' => '_none',
                    'direction' => 'ASC',
                  ],
                ],
              ],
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
                  'sort' => [
                    'field' => '_none',
                    'direction' => 'ASC',
                  ],
                ],
              ],
            ],
          ],
          'display_images' => [
            'type' => 'boolean',
            'title' => 'Display images',
            "default" => FALSE,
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
        'news_categories' => [
          'ui:field' => 'entity_autocomplete',
        ],
        'facilities' => [
          'ui:field' => 'entity_autocomplete',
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

    $news_categories = $this->preprocessUUIDs((array) $values->news_categories ?? []);
    $facilities = $this->preprocessUUIDs((array) $values->facilities ?? []);

    $view = Views::getView('news_listing');
    $display_id = $values->layout;

    $args = [
      $news_categories,
      $facilities,
    ];
    $link_url = "";
    if (isset($values->link->entity->id)) {
      $entity = $this->entityTypeManager->getStorage($values->link->entity->type)->load($values->link->entity->id);
      $link_url = $entity->toUrl()->toString();
    }
    elseif(!empty($values->link->url)) {
      $link_url = $values->link->url;
    }
    $view->block_preview = $this->inPreview;
    $view->display_images = $values->display_images;
    $view->link_url = $link_url;
    $view->link_title = $values->link->title ?? '';
    $view->display_title = isset($values->display_title) ? $values->display_title : '';
    $view->component_title = isset($values->title) ? $values->title :'';

    $view->other_fields = TRUE;

    return $this->buildViewRenderArray($view, $display_id, $args);
  }

}
