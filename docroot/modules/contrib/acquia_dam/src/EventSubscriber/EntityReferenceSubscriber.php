<?php

declare(strict_types=1);

namespace Drupal\acquia_dam\EventSubscriber;

use Drupal\acquia_dam\Service\EntityReferenceResolver;
use Drupal\acquia_dam\Event\MappedFieldEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Resolves entity reference fields during mapped field refresh.
 *
 * For fields mapped to entity_reference target types, this subscriber resolves
 * raw metadata values (e.g., term names) to target entity IDs using the
 * EntityReferenceResolver service.
 */
final class EntityReferenceSubscriber implements EventSubscriberInterface {

  /**
   * The entity reference resolver.
   *
   * @var \Drupal\acquia_dam\Service\EntityReferenceResolver
   */
  private $entityReferenceResolver;

  /**
   * Constructs a new EntityReferenceSubscriber object.
   *
   * @param \Drupal\acquia_dam\Service\EntityReferenceResolver $entity_reference_resolver
   *   The entity reference resolver service.
   */
  public function __construct(EntityReferenceResolver $entity_reference_resolver) {
    $this->entityReferenceResolver = $entity_reference_resolver;
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      MappedFieldEvent::EVENT_NAME => 'onMappedFieldRefresh',
    ];
  }

  /**
   * Resolves entity reference values during metadata refresh.
   *
   * @param \Drupal\acquia_dam\Event\MappedFieldEvent $event
   *   The event.
   */
  public function onMappedFieldRefresh(MappedFieldEvent $event): void {
    $field_definition = $event->getFieldDefinition();
    if ($field_definition->getType() !== 'entity_reference') {
      return;
    }

    $metadata = $event->getMetadata();

    // If value is already resolved (contains target_id keys), skip to avoid
    // double-resolution. This happens during initial creation where
    // getMetadata() has already resolved the entity reference.
    if (is_array($metadata) && !empty($metadata) && isset($metadata[0]['target_id'])) {
      return;
    }

    $resolved = $this->entityReferenceResolver->resolve((array) $metadata, $field_definition);
    $event->setMetadata($resolved);
  }

}
