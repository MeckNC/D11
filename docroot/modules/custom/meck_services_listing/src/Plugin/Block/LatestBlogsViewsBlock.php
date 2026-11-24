<?php

namespace Drupal\meck_services_listing\Plugin\Block;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\meck_services_listing\MeckViewsBlockBase;
use Drupal\views\Views;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a 'LatestBlogsViews' Block.
 *
 * @Block(
 *  id = "latest_blogs_views_block",
 *  admin_label = @Translation("Latest Blogs listing"),
 * )
 */
class LatestBlogsViewsBlock extends MeckViewsBlockBase implements ContainerFactoryPluginInterface {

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
          'layout' => [
            'title' => 'Layout',
            'type' => 'string',
            'default' => 'block_1',
            'enum' => ['block_1', 'block_2'],
            'enumNames' => ['2x2', '3x2'],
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
    $view = Views::getView('blog_listing');
    $view->view_title = $this->configuration['label'] ?? '';
    $display_id = $values->layout;

    $link_url = "";
    if (isset($values->link->entity->id)) {
      $entity = $this->entityTypeManager->getStorage($values->link->entity->type)->load($values->link->entity->id);
      $link_url = $entity->toUrl()->toString();
    }
    elseif(!empty($values->link->url)) {
      $link_url = $values->link->url;
    }

    $view->block_preview = $this->inPreview;

    if (!empty($link_url)) {
      $view->link_url = $link_url;
      $view->link_title = $values->link->title;
    }
    return $this->buildViewRenderArray($view, $display_id, []);
  }

}
