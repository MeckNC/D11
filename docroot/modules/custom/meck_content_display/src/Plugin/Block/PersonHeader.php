<?php

namespace Drupal\meck_content_display\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Render\RendererInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * @Block(
 *   id = "person_header",
 *   admin_label = @Translation("Person header"),
 *   category = @Translation("Dynamic components"),
 *   context_definitions = {
 *     "node" = @ContextDefinition(
 *       "entity:node",
 *       label = @Translation("Current Node")
 *     )
 *   }
 * )
 */
class PersonHeader extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * @var EntityTypeManagerInterface
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * @var RendererInterface
   */
  protected RendererInterface $renderer;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $instance = new self($configuration, $plugin_id, $plugin_definition);
    $instance->injectServices($container);

    return $instance;
  }

  /**
   * Inject additional services.
   *
   * @param \Symfony\Component\DependencyInjection\ContainerInterface $container
   *   The symfony container.
   */
  public function injectServices(ContainerInterface $container) {
    $this->entityTypeManager = $container->get('entity_type.manager');
    $this->renderer = $container->get('renderer');
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $build = [];
    if ($node = $this->getContextValue('node')) {
      if ($node->getType() == 'person') {
        $build['#node_title'] = $node->getTitle();

        if ($node->get('field_job_title')) {
          $build['#job_title'] = $node->get('field_job_title')->value;
        }

        if ($node->get('field_person_telephone')) {
          $build['#phone'] = $node->get('field_person_telephone')->value;
        }

        if ($node->get('field_email')) {
          $build['#email'] = $node->get('field_email')->value;
        }

        if ($image = $node->get('field_image')->entity) {
          $build_image = $this->entityTypeManager->getViewBuilder('media')
            ->view($image, '142x142');
          $markup_image = $this->renderer->renderInIsolation($build_image);
          $build['#node_image'][0] = $markup_image;
        }
      }
    }

    return $build;
  }

}
