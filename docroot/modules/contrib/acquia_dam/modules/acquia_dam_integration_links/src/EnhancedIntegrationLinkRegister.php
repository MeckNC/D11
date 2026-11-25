<?php

namespace Drupal\acquia_dam_integration_links;

use Drupal\acquia_dam\IntegrationLinkRegister;
use Drupal\acquia_dam_integration_links\AssetDetector\CanvasAssetDetector;
use Drupal\Core\Config\Entity\ConfigEntityInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\media\MediaInterface;
use Drupal\paragraphs\ParagraphInterface;
use Psr\Log\LoggerInterface;

/**
 * Enhanced integration link register service.
 */
class EnhancedIntegrationLinkRegister {

  /**
   * Entity field manager service.
   *
   * @var \Drupal\Core\Entity\EntityFieldManagerInterface
   */
  protected $entityFieldManager;

  /**
   * Integration link register service.
   *
   * @var \Drupal\acquia_dam\IntegrationLinkRegister
   */
  protected $register;

  /**
   * Asset tracker service.
   *
   * @var \Drupal\acquia_dam_integration_links\AssetTracker
   */
  protected $assetTracker;

  /**
   * The logger.
   *
   * @var \Psr\Log\LoggerInterface
   */
  protected $logger;

  /**
   * The Canvas asset detector, used for Canvas config entities.
   *
   * @var \Drupal\acquia_dam_integration_links\AssetDetector\CanvasAssetDetector
   */
  protected $canvasDetector;

  /**
   * Entity type manager service.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * AssetTracker constructor.
   *
   * @param \Drupal\Core\Entity\EntityFieldManagerInterface $entityFieldManager
   *   Entity field manager.
   * @param \Drupal\acquia_dam_integration_links\AssetTracker $assetTracker
   *   Asset tracker service.
   * @param \Drupal\acquia_dam\IntegrationLinkRegister $register
   *   Integration link register service.
   * @param \Psr\Log\LoggerInterface $logger
   *   The logger.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   Entity type manager service.
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   * @param \Drupal\acquia_dam_integration_links\AssetDetector\CanvasAssetDetector $canvasDetector
   *   The Canvas asset detector.
   */
  public function __construct(EntityFieldManagerInterface $entityFieldManager, AssetTracker $assetTracker, IntegrationLinkRegister $register, LoggerInterface $logger, EntityTypeManagerInterface $entityTypeManager, Connection $database, CanvasAssetDetector $canvasDetector) {
    $this->entityFieldManager = $entityFieldManager;
    $this->assetTracker = $assetTracker;
    $this->register = $register;
    $this->logger = $logger;
    $this->entityTypeManager = $entityTypeManager;
    $this->database = $database;
    $this->canvasDetector = $canvasDetector;
  }

  /**
   * Discover asset usage updates, saves locally and notifies the service.
   *
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *   Entity instance.
   */
  public function trackAssetUsage(EntityInterface $entity) {
    if (!$this->isEntityEligible($entity)) {
      return;
    }

    $title_changed = $this->isTitleChanged($entity);
    if ($entity instanceof ContentEntityInterface) {
      $field_definitions = $this
        ->entityFieldManager
        ->getFieldDefinitions($entity->getEntityTypeId(), $entity->bundle());
      $result = $this->assetTracker->runAssetDiscovery($entity, $field_definitions, $title_changed);
    }
    else {
      // Config entities have no fields, so the component tree is read from
      // configuration and reconciled like AssetTracker::runAssetDiscovery().
      $assets = $this->canvasDetector->discoverConfigEntityAssets($entity);
      $result = $title_changed ? [
        'asset_to_register' => array_unique($assets['asset_to_register']),
        'assets_to_remove' => [],
      ] : [
        'asset_to_register' => array_unique(array_diff($assets['asset_to_register'], $assets['assets_to_remove'])),
        'assets_to_remove' => array_unique(array_diff($assets['assets_to_remove'], $assets['asset_to_register'])),
      ];
    }

    // If title changes we re-register everything because of description change.
    if ($title_changed) {
      $this->removeAssetUsage($entity);
    }

    if (!empty($result['asset_to_register'])) {
      $this->registerIntegrationLinks($result['asset_to_register'], $entity);
    }

    if (!empty($result['assets_to_remove'])) {
      foreach ($result['assets_to_remove'] as $asset_id) {
        if ($asset_id === NULL || $asset_id === '') {
          $this->logger->warning("Empty asset ID found when removing integration link for {$entity->label()} ({$entity->id()}.");
          continue;
        }
        $this->register->addToTrackingDeleteList($asset_id, $entity->uuid());
      }
    }
  }

  /**
   * Remove all asset usage, deletes from local store and notifies the service.
   *
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *   Entity instance.
   */
  public function removeAssetUsage(EntityInterface $entity): void {
    $this->register->addIntegrationToDeleteList($entity->uuid());
  }

  /**
   * Unlinks DAM assets removed from a Site Studio layout canvas.
   *
   * An in-place canvas edit changes the Site Studio layout entity's
   * json_values without saving the host, whose reference value is unchanged,
   * so no detector reports a removal. Tracking is reconciled against what the
   * hosts reference now.
   *
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *   The updated entity.
   */
  public function retrackCohesionLayoutHosts(EntityInterface $entity): void {
    if ($entity->getEntityTypeId() !== 'cohesion_layout') {
      return;
    }
    // Unchanged canvas JSON means no asset can have been removed. getOriginal()
    // only exists from Drupal 11.2, storage clears the original after save.
    // @see \Drupal\Core\Entity\EntityStorageBase::doPostSave()
    $original = method_exists($entity, 'getOriginal') ? $entity->getOriginal() : ($entity->original ?? NULL);
    if ($original && $original->get('json_values')->value === $entity->get('json_values')->value) {
      return;
    }

    // A tracking failure must never break the layout save.
    try {
      foreach ($this->getCohesionLayoutHosts((int) $entity->id()) as $host) {
        $tracked = $this->database
          ->select('acquia_dam_integration_link_tracking', 't')
          ->fields('t', ['asset_uuid'])
          ->condition('entity_uuid', $host->uuid())
          ->execute()
          ->fetchCol();
        // Nothing tracked means nothing can be stale, and the host's own save
        // already registered its current assets.
        if (!$tracked) {
          continue;
        }

        $field_definitions = $this->entityFieldManager->getFieldDefinitions($host->getEntityTypeId(), $host->bundle());
        // json_values is translatable and tracking has no langcode column, so
        // every translation's assets count as current, not only the loaded one.
        $current = [];
        foreach (array_keys($host->getTranslationLanguages()) as $langcode) {
          $discovered = $this->assetTracker->runAssetDiscovery(
            $this->withSavedLayoutRevision($host->getTranslation($langcode), (int) $entity->id(), (int) $entity->getRevisionId()),
            $field_definitions
          );
          $current = array_merge($current, $discovered['asset_to_register']);
        }
        $current = array_unique(array_filter($current, static fn($asset_id): bool => $asset_id !== NULL && $asset_id !== ''));

        // Register only what is not tracked yet, so repeated canvas saves do
        // not queue duplicate links for the same asset.
        $to_register = array_values(array_diff($current, $tracked));
        if (!empty($to_register)) {
          $this->registerIntegrationLinks($to_register, $host);
        }

        // Assets the canvas no longer reaches are unlinked. Queued like any
        // other unlink, so no blocking DAM API call runs during the save.
        foreach (array_diff($tracked, $current) as $asset_id) {
          $this->register->addToTrackingDeleteList($asset_id, $host->uuid());
        }
      }
    }
    catch (\Throwable $exception) {
      $this->logger->warning('Failed to reconcile DAM integration tracking for Site Studio layout @id: @message', [
        '@id' => $entity->id(),
        '@message' => $exception->getMessage(),
      ]);
    }
  }

  /**
   * Copies an entity with its layout references pointing at the saved revision.
   *
   * A canvas save stores a new 'cohesion_layout' revision while the host keeps
   * referencing the previous one, so the host's own field values still describe
   * the old canvas and discovery there would report the removed asset as
   * current. Discovery runs on a copy repointed at the saved revision; the
   * loaded host is never modified or saved. When the host already references
   * that revision the entity is returned unchanged.
   *
   * @param \Drupal\Core\Entity\ContentEntityInterface $entity
   *   Host entity (or one translation of it).
   * @param int $layout_id
   *   The 'cohesion_layout' entity ID that was saved.
   * @param int $revision_id
   *   The revision ID that was just written.
   *
   * @return \Drupal\Core\Entity\ContentEntityInterface
   *   Entity to run discovery on.
   */
  protected function withSavedLayoutRevision(ContentEntityInterface $entity, int $layout_id, int $revision_id): ContentEntityInterface {
    $repointed = FALSE;
    foreach ($this->entityFieldManager->getFieldDefinitions($entity->getEntityTypeId(), $entity->bundle()) as $field_name => $definition) {
      if ($definition->getType() !== 'cohesion_entity_reference_revisions' || !$entity->hasField($field_name)) {
        continue;
      }
      $items = $entity->get($field_name)->getValue();
      $changed = FALSE;
      foreach ($items as $delta => $item) {
        if ((int) ($item['target_id'] ?? 0) === $layout_id && (int) ($item['target_revision_id'] ?? 0) !== $revision_id) {
          $items[$delta]['target_revision_id'] = $revision_id;
          $changed = TRUE;
        }
      }
      if (!$changed) {
        continue;
      }
      // Clone lazily: only a host pinned to an older revision needs a copy.
      if (!$repointed) {
        $entity = clone $entity;
        $repointed = TRUE;
      }
      $entity->set($field_name, $items);
    }

    return $entity;
  }

  /**
   * Finds hosts referencing a Site Studio layout through ERR fields.
   *
   * @param int $layout_id
   *   The Site Studio layout entity ID.
   *
   * @return \Drupal\Core\Entity\ContentEntityInterface[]
   *   Referencing host entities.
   */
  protected function getCohesionLayoutHosts(int $layout_id): array {
    $hosts = [];

    foreach ($this->entityFieldManager->getFieldMapByFieldType('cohesion_entity_reference_revisions') as $entity_type_id => $fields) {
      $storage = $this->entityTypeManager->getStorage($entity_type_id);
      foreach (array_keys($fields) as $field_name) {
        $ids = $storage->getQuery()
          ->accessCheck(FALSE)
          ->condition($field_name . '.target_id', $layout_id)
          ->execute();
        foreach ($storage->loadMultiple($ids) as $host) {
          $hosts[$entity_type_id . ':' . $host->id()] = $host;
        }
      }
    }

    return array_values($hosts);
  }

  /**
   * Passes discovered usage information to integration link register.
   *
   * @param array $discovered_usage
   *   Discovered assets.
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *   Related entity instance.
   */
  protected function registerIntegrationLinks(array $discovered_usage, EntityInterface $entity): void {
    foreach ($discovered_usage as $asset_uuid) {
      $this->register->addIntegrationLinksList($asset_uuid, $entity);
    }
  }

  /**
   * Determines if entity is eligible for discovery process.
   *
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *   Entity instance.
   *
   * @return bool
   *   TRUE if discovery process can start, FALSE otherwise.
   */
  protected function isEntityEligible(EntityInterface $entity): bool {
    if ($entity instanceof MediaInterface || $entity instanceof ParagraphInterface) {
      // Media entity reference tracked by the main module.
      // Tracking of paragraphs started within ParagraphsAssetDetector.
      return FALSE;
    }

    if ($entity instanceof ContentEntityInterface) {
      return TRUE;
    }

    // Canvas config entities store their component tree in configuration.
    return $entity instanceof ConfigEntityInterface && in_array($entity->getEntityTypeId(), [
      'content_template',
      'page_variant',
    ], TRUE);
  }

  /**
   * Checks title changed or not.
   *
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *   Entity instance.
   *
   * @return bool
   *   TRUE if label changed, FALSE otherwise.
   */
  protected function isTitleChanged(EntityInterface $entity): bool {
    // EntityInterface::getOriginal() only exists from Drupal 11.2.
    $original = method_exists($entity, 'getOriginal') ? $entity->getOriginal() : ($entity->original ?? NULL);
    if ($original === NULL) {
      // Title not changed since entity is new, return FALSE.
      return FALSE;
    }
    return $entity->label() !== $original->label();
  }

}
