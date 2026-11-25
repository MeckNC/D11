<?php

namespace Drupal\acquia_dam_integration_links\AssetDetector;

use Drupal\acquia_dam\Plugin\media\Source\Asset;
use Drupal\Component\Uuid\Uuid;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\media\MediaInterface;

/**
 * Resolves media entities to their Acquia DAM asset id.
 *
 * Shared by detectors holding a media reference (numeric id or uuid) that
 * need to know whether the media is DAM-sourced.
 *
 * The entity type manager is a parameter, not a stored property, because
 * MediaReferenceAssetDetector resolves already-loaded entities only and
 * injects no manager.
 */
trait DamAssetResolverTrait {

  /**
   * Loads a media entity by numeric id or uuid.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   Entity type manager service.
   * @param int|string $id
   *   A media entity id or uuid.
   *
   * @return \Drupal\media\MediaInterface|null
   *   The media entity, or NULL if not found.
   */
  protected function loadMedia(EntityTypeManagerInterface $entity_type_manager, $id): ?MediaInterface {
    $media_storage = $entity_type_manager->getStorage('media');

    if (is_string($id) && Uuid::isValid(strtolower($id))) {
      $media_entities = $media_storage->loadByProperties(['uuid' => strtolower($id)]);
      $media = reset($media_entities);
    }
    elseif (is_int($id) || (is_string($id) && is_numeric($id))) {
      $media = $media_storage->load((int) $id);
    }
    else {
      $media = NULL;
    }

    return $media instanceof MediaInterface ? $media : NULL;
  }

  /**
   * Resolves a media entity to its Acquia DAM asset id.
   *
   * @param \Drupal\media\MediaInterface $media
   *   The media entity.
   *
   * @return string|null
   *   The DAM asset id, or NULL if the media is not DAM-sourced or has no
   *   asset id.
   */
  protected function resolveAssetId(MediaInterface $media): ?string {
    if (!$media->getSource() instanceof Asset) {
      return NULL;
    }

    if (!$media->hasField('acquia_dam_asset_id') || $media->get('acquia_dam_asset_id')->isEmpty()) {
      return NULL;
    }

    $asset_id = $media->get('acquia_dam_asset_id')->asset_id;
    return $asset_id === NULL || $asset_id === '' ? NULL : $asset_id;
  }

  /**
   * Resolves a set of already-loaded media entities to DAM asset ids.
   *
   * @param \Drupal\media\MediaInterface[] $media_entities
   *   Already-loaded media entities.
   *
   * @return array
   *   Unique DAM asset ids.
   */
  protected function resolveAssetIdsFromMedia(array $media_entities): array {
    $asset_ids = [];

    foreach ($media_entities as $media) {
      if (!$media instanceof MediaInterface) {
        continue;
      }

      $asset_id = $this->resolveAssetId($media);
      if ($asset_id !== NULL) {
        $asset_ids[] = $asset_id;
      }
    }

    return array_values(array_unique($asset_ids));
  }

  /**
   * Loads and resolves a set of media ids/uuids to DAM asset ids.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   Entity type manager service.
   * @param array $media_ids
   *   Mixed array of media uuids and/or numeric ids.
   *
   * @return array
   *   Unique DAM asset ids.
   */
  protected function resolveAssetIds(EntityTypeManagerInterface $entity_type_manager, array $media_ids): array {
    $media_entities = [];

    foreach (array_unique($media_ids) as $id) {
      $media = $this->loadMedia($entity_type_manager, $id);
      if ($media !== NULL) {
        $media_entities[] = $media;
      }
    }

    return $this->resolveAssetIdsFromMedia($media_entities);
  }

}
