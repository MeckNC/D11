<?php

declare(strict_types=1);

namespace Drupal\acquia_dam\Drush\Commands;

use Consolidation\AnnotatedCommand\CommandData;
use Consolidation\AnnotatedCommand\CommandError;
use Consolidation\AnnotatedCommand\Hooks\HookManager;
use Drupal\acquia_dam\MediaTypeResolver;
use Drupal\acquia_dam\MetadataRefreshTrait;
use Drupal\acquia_dam\Plugin\media\Source\Asset;
use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\State\StateInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\media\MediaInterface;
use Drush\Attributes as CLI;
use Drush\Commands\DrushCommands;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

/**
 * Drush commands for Acquia DAM metadata sync operations.
 */
final class AssetMetadataSyncDrushCommands extends DrushCommands {

  use MetadataRefreshTrait;
  use StringTranslationTrait;

  /**
   * Constructs a new AssetMetadataSyncDrushCommands object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager.
   * @param \Drupal\acquia_dam\MediaTypeResolver $mediaTypeResolver
   *   The media type resolver service.
   * @param \Drupal\Core\State\StateInterface $state
   *   The state service.
   * @param \Drupal\Core\Cache\CacheTagsInvalidatorInterface $cacheTagsInvalidator
   *   The cache tags invalidator.
   * @param \Drupal\Component\Datetime\TimeInterface $time
   *   The time service.
   * @param \Symfony\Component\EventDispatcher\EventDispatcherInterface $eventDispatcher
   *   The event dispatcher.
   */
  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly MediaTypeResolver $mediaTypeResolver,
    private readonly StateInterface $state,
    private readonly CacheTagsInvalidatorInterface $cacheTagsInvalidator,
    private readonly TimeInterface $time,
    private readonly EventDispatcherInterface $eventDispatcher,
  ) {
    parent::__construct();
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('acquia_dam.media_type_resolver'),
      $container->get('state'),
      $container->get('cache_tags.invalidator'),
      $container->get('datetime.time'),
      $container->get('event_dispatcher'),
    );
  }

  /**
   * Re-apply metadata field mappings to all DAM media items.
   *
   * @param string $media_type
   *   The media type machine name.
   * @param array $options
   *   An associative array of options:
   *   - batch-size: Items per batch (default 50).
   *   - resume: Whether to resume from last processed media ID.
   *   - limit: Maximum number of media items to process.
   *   - offset: Number of media items to skip before processing.
   */
  #[CLI\Command(name: 'acquia-dam:asset-metadata-sync', aliases: ['ad:ams'])]
  #[CLI\Argument(name: 'media_type', description: 'Media type to sync metadata mappings for.')]
  #[CLI\Option(name: 'batch-size', description: 'Number of media items per batch. Defaults to 50.')]
  #[CLI\Option(name: 'resume', description: 'Resume from last processed media ID stored in Drupal state.')]
  #[CLI\Option(name: 'limit', description: 'Maximum number of media items to process.')]
  #[CLI\Option(name: 'offset', description: 'Number of media items to skip before processing.')]
  #[CLI\Usage(name: 'acquia-dam:asset-metadata-sync', description: 'Re-apply metadata mappings to all DAM media items.')]
  #[CLI\Usage(name: 'acquia-dam:asset-metadata-sync acquia_dam_image_asset', description: 'Only process image assets.')]
  #[CLI\Usage(name: 'acquia-dam:asset-metadata-sync --batch-size=100', description: 'Process 100 items per batch.')]
  #[CLI\Usage(name: 'acquia-dam:asset-metadata-sync --resume', description: 'Resume from last processed media ID.')]
  #[CLI\Usage(name: 'acquia-dam:asset-metadata-sync --limit=10 --offset=5', description: 'Skip first 5 items and process the next 10.')]
  #[CLI\Help(description: 'Iterates existing DAM media entities and re-applies metadata field
  mappings. This is useful when new field mappings are added to a media type
  configuration. Use --resume to safely restart after interruption. Use
  --limit and --offset to process a specific slice of media entities.')]
  public function assetSyncMetadata(
    string $media_type,
    array $options = [
      'batch-size' => 50,
      'resume' => FALSE,
      'limit' => 0,
      'offset' => 0,
    ],
  ): void {
    $limit = (int) ($options['limit'] ?: 0);
    $offset = (int) ($options['offset'] ?: 0);
    $resume = (bool) ($options['resume'] ?: FALSE);

    $media_ids = $this->getMediaIdsForMetadataSync($media_type, $resume, $limit, $offset);

    if (empty($media_ids)) {
      $this->logger()->notice($this->t('No DAM media items found for @media_type.', [
        '@media_type' => $media_type,
      ]));
      return;
    }

    $batch_size = (int) ($options['batch-size'] ?: 50);
    $total = count($media_ids);
    $total_processed = 0;
    $total_errors = 0;

    $this->logger()->notice($this->t('Found @total media items to process for @media_type.', [
      '@total' => $total,
      '@media_type' => $media_type,
    ]));

    $chunks = array_chunk($media_ids, $batch_size);
    foreach ($chunks as $chunk) {
      $result = $this->processMediaChunk($chunk, $resume);
      $total_processed += $result['processed'];
      $total_errors += $result['errors'];
      $this->logger()->notice($this->t('Processed @processed items. (@errors errors)', [
        '@processed' => $total_processed,
        '@errors' => $total_errors,
      ]));
    }

    $this->logger()->notice($this->t('Metadata sync complete for @media_type. Processed: @processed, Errors: @errors.', [
      '@media_type' => $media_type,
      '@processed' => $total_processed,
      '@errors' => $total_errors,
    ]));
  }

  /**
   * Validates the media_type argument for asset-metadata-sync.
   */
  #[CLI\Hook(type: HookManager::ARGUMENT_VALIDATOR, target: 'acquia-dam:asset-metadata-sync')]
  public function validateAssetSyncMetadataArgument(CommandData $command): ?CommandError {
    $media_type = $command->input()->getArgument('media_type');

    if (empty($media_type)) {
      return new CommandError($this->t('Media type argument is required.'));
    }

    try {
      $storage = $this->entityTypeManager->getStorage('media_type');
      $media_type_entity = $storage->load($media_type);

      if ($media_type_entity === NULL) {
        return new CommandError($this->t('Invalid media type argument.'));
      }

      if (!$media_type_entity->getSource() instanceof Asset) {
        return new CommandError($this->t('Invalid media type argument.'));
      }
    }
    catch (\Exception) {
      return new CommandError($this->t('Invalid media type argument.'));
    }

    return NULL;
  }

  /**
   * Gets the event dispatcher.
   *
   * @return \Symfony\Component\EventDispatcher\EventDispatcherInterface
   *   The event dispatcher.
   */
  protected function getEventDispatcher(): EventDispatcherInterface {
    return $this->eventDispatcher;
  }

  /**
   * Gets media IDs for metadata sync, optionally resuming.
   *
   * @param string $media_type
   *   The media type machine name.
   * @param bool $resume
   *   Whether to resume from last processed media ID.
   * @param int $limit
   *   Maximum number of media items to return (0 = no limit).
   * @param int $offset
   *   Number of media items to skip.
   *
   * @return array
   *   Array of media entity IDs.
   */
  public function getMediaIdsForMetadataSync(string $media_type, bool $resume = FALSE, int $limit = 0, int $offset = 0): array {
    $storage = $this->entityTypeManager->getStorage('media');
    $query = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('acquia_dam_asset_id', NULL, 'IS NOT NULL')
      ->sort('mid');

    $query->condition('bundle', $media_type);

    if ($resume) {
      $last_id = $this->state->get('acquia_dam.metadata_sync.last_processed_id', 0);
      if ($last_id > 0) {
        $query->condition('mid', $last_id, '>');
      }
    }

    if ($limit > 0 || $offset > 0) {
      $query->range($offset, $limit > 0 ? $limit : PHP_INT_MAX);
    }

    return $query->execute();
  }

  /**
   * Processes a single chunk of media IDs.
   *
   * @param int[] $media_ids
   *   Array of media entity IDs to process.
   * @param bool $resume
   *   Whether to track progress in Drupal state.
   *
   * @return array
   *   Associative array with 'processed', 'errors', and 'last_id' keys.
   */
  public function processMediaChunk(array $media_ids, bool $resume): array {
    $processed = 0;
    $errors = 0;
    $last_id = 0;

    /** @var \Drupal\media\MediaInterface[] $media_items */
    $media_items = $this->entityTypeManager->getStorage('media')->loadMultiple($media_ids);

    foreach ($media_items as $media) {
      try {
        $this->refreshMetadataMappings($media);
        $processed++;
        $last_id = (int) $media->id();
      }
      catch (\Exception $e) {
        $this->logger()->error('Error refreshing metadata for media @id: @message', [
          '@id' => $media->id(),
          '@message' => $e->getMessage(),
        ]);
        $errors++;
      }
    }

    if ($resume && $last_id > 0) {
      $this->state->set('acquia_dam.metadata_sync.last_processed_id', $last_id);
    }

    return [
      'processed' => $processed,
      'errors' => $errors,
      'last_id' => $last_id,
    ];
  }

  /**
   * Refreshes all mapped metadata fields on a single media entity.
   *
   * Invalidates the asset cache, applies all field mappings via the media
   * source's getMetadata(), and saves the entity.
   *
   * @param \Drupal\media\MediaInterface $media
   *   The media entity to refresh.
   */
  public function refreshMetadataMappings(MediaInterface $media): void {
    // Invalidate cache for this asset to ensure fresh API data.
    $source_field = $media->get('acquia_dam_asset_id');
    if (!$source_field->isEmpty()) {
      $source_field_item = $source_field->first();
      $this->cacheTagsInvalidator->invalidateTags([
        "acquia-dam-asset:{$source_field_item->asset_id}",
      ]);
    }

    // Use the shared trait — handles all translations and field map iteration.
    $this->forceMappedFieldRefresh($media);

    $media->setChangedTime($this->time->getCurrentTime());
    $media->save();
  }

}
