<?php

namespace Drupal\meck_content_display\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Render\RendererInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * @Block(
 *   id = "event_header",
 *   admin_label = @Translation("Event header"),
 *   category = @Translation("Dynamic components"),
 *   context_definitions = {
 *     "node" = @ContextDefinition(
 *       "entity:node",
 *       label = @Translation("Current Node")
 *     )
 *   }
 * )
 */
class EventHeader extends BlockBase implements ContainerFactoryPluginInterface {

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
      if (in_array($node->getType(), ['event', 'meck_event'], TRUE)) {
        $build['#node_title'] = $node->getTitle();
        if ($node->get('field_date_time_description')) {
          $build['#date_time_description'] = $node->get('field_date_time_description')->value;
        }

        if ($node->get('field_event_category')->entity) {
          $build['#category'] = $node->get('field_event_category')->entity->getName();
        }

        if ($facilities = $node->get('field_facility')) {
          foreach ($facilities as $facility) {
            $build['#facilities'][] = [
              'facility' => $facility->entity->getTitle(),
            ];
          }
        }

        if ($node->get('field_event_address')) {
          $address = $node->get('field_event_address')->view('teaser');
          $address = $this->renderer->render($address);
          $address = strip_tags($address);
          $address = trim($address);
          $address = str_replace("\n", ' ',$address);

          $build['#location'] = trim($address);
        }

        if ($node->get('field_event_datetime')) {
          $datetime = $node->field_event_datetime->view('teaser');
          $markup_datetime = $this->renderer->render($datetime);
          $build['#datetime'] = $markup_datetime;
        }

        if ($image = $node->get('field_image')->entity) {
          $build_image = $this->entityTypeManager->getViewBuilder('media')->view($image, 'hero_banner_news_events');
          $markup_image = $this->renderer->renderInIsolation($build_image);
          $build['#node_image'][0] = $markup_image;
        }
      }
    }

    return $build;
  }

}
