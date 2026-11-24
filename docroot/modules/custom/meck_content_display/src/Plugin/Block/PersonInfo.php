<?php

namespace Drupal\meck_content_display\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Render\RendererInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides Person Content type information.
 *
 * @Block(
 *   id = "person_info",
 *   admin_label = @Translation("Person info"),
 *   category = @Translation("Dynamic components"),
 *   context_definitions = {
 *     "node" = @ContextDefinition(
 *       "entity:node",
 *       label = @Translation("Current Node")
 *     )
 *   }
 * )
 */
class PersonInfo extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * Stores the entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * Stores the renderer interface.
   *
   * @var \Drupal\Core\Render\RendererInterface
   */
  protected RendererInterface $renderer;

  /**
   * Constructs a PersonInfo object.
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, EntityTypeManagerInterface $entityTypeManager, RendererInterface $renderer) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->entityTypeManager = $entityTypeManager;
    $this->renderer = $renderer;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('entity_type.manager'),
      $container->get('renderer'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $build = [];
    if ($node = $this->getContextValue('node')) {
      if ($node->getType() == 'person') {
        if ($node->get('field_person_telephone')) {
          $build['#phoneNumber'] = $node->get('field_person_telephone')->value;
        }

        if ($node->get('field_email')) {
          $build['#email'] = $node->get('field_email')->value;
        }

        if ($image = $node->get('field_image')->entity) {
          $build_image = $this->entityTypeManager->getViewBuilder('media')->view($image, '400x400');
          $markup_image = $this->renderer->renderInIsolation($build_image);
          $build['#image'][0] = $markup_image;
        }

        if (!empty($node->get('field_address')->getValue())) {
          $entities = $node->get('field_address')->getValue();
          $build['#officeLocation'] = [
            'address1' => $entities[0]['address_line1'] ?? '',
            'address2' => $entities[0]['address_line2'] ?? '',
            'city' => $entities[0]['locality'] ?? '',
            'state' => $entities[0]['administrative_area'] ?? '',
            'zipcode' => $entities[0]['postal_code'] ?? '',
          ];
        }

        if ($node->get('field_office_hours')) {
          $build['#officeHours'] = $node->get('field_office_hours')->value;
        }

        if (!empty($node->get('field_social_icons')->getValue())) {
          $build['#socialIcons'] = json_decode($node->get('field_social_icons')->getValue()[0]['value'], TRUE);
        }
      }

      return $build;
    }
  }

}
