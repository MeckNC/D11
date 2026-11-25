<?php

declare(strict_types=1);

namespace Drupal\acquia_dam_integration_links\Hook;

use Drupal\acquia_dam_integration_links\EnhancedIntegrationLinkRegister;
use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Hook implementations for Acquia DAM - Enhanced integration links.
 */
class IntegrationLinksHooks {

  /**
   * Constructs an IntegrationLinksHooks object.
   *
   * @param \Drupal\acquia_dam_integration_links\EnhancedIntegrationLinkRegister $enhancedRegister
   *   The enhanced integration link register service.
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   */
  public function __construct(
    private readonly EnhancedIntegrationLinkRegister $enhancedRegister,
    private readonly Connection $database,
  ) {}

  /**
   * Implements hook_entity_insert().
   */
  #[Hook('entity_insert')]
  public function entityInsert(EntityInterface $entity): void {
    $this->enhancedRegister->trackAssetUsage($entity);
  }

  /**
   * Implements hook_entity_update().
   */
  #[Hook('entity_update')]
  public function entityUpdate(EntityInterface $entity): void {
    $this->enhancedRegister->trackAssetUsage($entity);
    $this->enhancedRegister->retrackCohesionLayoutHosts($entity);
  }

  /**
   * Implements hook_entity_delete().
   */
  #[Hook('entity_delete')]
  public function entityDelete(EntityInterface $entity): void {
    $count = $this->database
      ->select('acquia_dam_integration_link_tracking')
      ->condition('entity_uuid', $entity->uuid())
      ->countQuery()
      ->execute()
      ->fetchField();

    // Do not list for deletion if media or the integration is already deleted.
    if ($entity->uuid() && $count && $entity->getEntityTypeId() !== 'media') {
      $this->enhancedRegister->removeAssetUsage($entity);
    }
  }

}
