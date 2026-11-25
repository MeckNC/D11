<?php

namespace Drupal\acquia_dam\Drush\Commands;

use Consolidation\AnnotatedCommand\CommandData;
use Consolidation\AnnotatedCommand\CommandError;
use Consolidation\AnnotatedCommand\Hooks\HookManager;
use Drupal\acquia_dam\AssetDownloader;
use Drupal\acquia_dam\AssetRepository;
use Drupal\acquia_dam\Plugin\media\Source\Asset;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\media\MediaTypeInterface;
use Drush\Attributes as CLI;
use Drush\Commands\DrushCommands;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Download assets drush command class definition.
 */
final class DownloadAssetsDrushCommands extends DrushCommands {

  use StringTranslationTrait;
  use DamTargetIdsTrait;

  /**
   * Constructs a CustomDrushCommands object.
   */
  public function __construct(private readonly AssetRepository $assetRepository, private readonly EntityTypeManagerInterface $entityTypeManager) {
    parent::__construct();
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('acquia_dam.asset_repository'),
      $container->get('entity_type.manager'),
    );
  }

  /**
   * Download and sync media for specific acquia dam media type.
   */
  #[CLI\Command(name: 'acquia-dam:download-assets', aliases: ['ad:das', 'das'])]
  #[CLI\Argument(name: 'media_type', description: 'Media type to download & sync assets from.')]
  #[CLI\Option(name: 'redownload', description: 'Force redownload of assets.')]
  #[CLI\Option(name: 'limit', description: 'Limit the number of assets to process.')]
  #[CLI\Option(name: 'offset', description: 'Offset to start processing assets from.')]
  #[CLI\Option(name: 'asset_id', description: 'Comma-separated DAM asset IDs to download (within the media type). Ignores --limit/--offset.')]
  #[CLI\Option(name: 'media_id', description: 'Comma-separated media IDs to download (within the media type). Ignores --limit/--offset.')]
  #[CLI\Usage(name: 'acquia-dam:download-assets acquia_dam_video_asset', description: 'Download & sync media from acquia DAM video.')]
  #[CLI\Usage(name: 'acquia-dam:download-assets acquia_dam_video_asset --redownload', description: 'Force redownload & sync media from acquia DAM video.')]
  #[CLI\Usage(name: 'acquia-dam:download-assets acquia_dam_image_asset --limit=10000 --offset=0', description: 'Process first 10000 assets.')]
  #[CLI\Usage(name: 'acquia-dam:download-assets acquia_dam_image_asset --limit=10000 --offset=10000', description: 'Process next 10000 assets.')]
  #[CLI\Usage(name: 'acquia-dam:download-assets acquia_dam_image_asset --asset_id=abc123,def456', description: 'Download only the given DAM assets.')]
  #[CLI\Usage(name: 'acquia-dam:download-assets acquia_dam_image_asset --media_id=12,34', description: 'Download only the given media items.')]
  public function downloadAssets(
    ?string $media_type = NULL,
    array $options = [
      'redownload' => TRUE,
      'limit' => 0,
      'offset' => 0,
      'asset_id' => '',
      'media_id' => '',
    ],
  ): void {
    $redownload = !empty($options['redownload']) ? $options['redownload'] : FALSE;
    $limit = (int) ($options['limit'] ?? 0);
    $offset = (int) ($options['offset'] ?? 0);
    $targets = $this->parseTargetIds($options);
    $targeted = $targets['targeted'];
    /** @var \Drupal\media\MediaTypeInterface $media_type */
    $media_type = $this->entityTypeManager->getStorage('media_type')->load($media_type);
    $local_assets = $this->assetRepository->countLocalAssets($media_type);
    $total = $redownload
      ? $this->assetRepository->countTotalAssets($media_type->id())
      : $this->assetRepository->countLocalAssets($media_type, FALSE);
    /** @var \Drupal\acquia_dam\Plugin\media\Source\Asset $source */
    $source = $media_type->getSource();

    // If uri_scheme is not explicitly configured, or if it is configured but
    // no local assets are present, ask for confirmation before proceeding.
    if (empty($source->getConfiguration()['uri_scheme']) || $local_assets == 0) {
      $fallback_scheme = $source->getUriScheme();
      $edit_url = Url::fromRoute('entity.media_type.edit_form', ['media_type' => $media_type->id()])->setAbsolute()->toString();
      $confirmed = $this->io()->confirm(
        $this->t('The upload destination is not configured as "@scheme" for "@media_type" media type. Proceed with the current fallback scheme "@scheme"?', [
          '@media_type' => $media_type->label(),
          '@scheme' => $fallback_scheme,
        ])
      );
      if (!$confirmed) {
        $this->io()->info($this->t('Please configure the upload destination from the media type edit form: @url', ['@url' => $edit_url]));
        return;
      }
    }

    // When specific asset/media IDs are requested, process only those items
    // and ignore the paging options.
    if ($targeted) {
      if ($limit > 0 || $offset > 0) {
        $this->logger()->notice((string) $this->t('The --limit and --offset options are ignored when --asset_id or --media_id is provided.'));
      }
      $result = $this->assetRepository->resolveMediaTargets($targets['asset_ids'], $targets['media_ids'], $media_type->id());
      $this->reportSkippedTargets($result['skipped']);
      $resolved = $result['media_ids'];
      if (!empty($resolved)) {
        AssetDownloader::buildBatchForMediaIds($resolved, $redownload);
        drush_backend_batch_process();
      }
      else {
        $this->logger()->success($this->t('No assets are available for download and sync for the selected bundle.'));
      }
      return;
    }

    $available = max(0, $total - $offset);
    if ($limit > 0) {
      $available = min($available, $limit);
    }
    if ($available > 0) {
      AssetDownloader::buildBatch($media_type, $redownload, $limit, $offset);
      drush_backend_batch_process();
    }
    else {
      $this->logger()->success($this->t('No assets are available for download and sync for the selected bundle.'));
    }
  }

  /**
   * Validate command argument.
   */
  #[CLI\Hook(type: HookManager::ARGUMENT_VALIDATOR, target: 'acquia-dam:download-assets')]
  public function validateDownloadAssetsArgument(CommandData $command) {
    $media_type = $command->input()->getArgument('media_type');
    $allowed_media_types = array_filter($this->entityTypeManager->getStorage('media_type')->loadMultiple(), static function (MediaTypeInterface $media_type) {
      return $media_type->getSource() instanceof Asset;
    });
    if (!in_array($media_type, array_keys($allowed_media_types))) {
      $this->io()->text('<fg=white;bg=red>[error]</> Media type must be from one of the following:');
      $elements = array_map(fn ($element) => \sprintf(' * %s', $element), array_keys($allowed_media_types));
      $this->io()->text($elements);
      $this->writeln("");
      return new CommandError($this->t('Invalid media type argument.'));
    }
  }

}
