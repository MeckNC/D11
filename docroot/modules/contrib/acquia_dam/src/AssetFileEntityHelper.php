<?php

declare(strict_types=1);

namespace Drupal\acquia_dam;

use Drupal\acquia_dam\Entity\ImageAltTextField;
use Drupal\acquia_dam\Entity\ManagedFileField;
use Drupal\acquia_dam\Entity\ManagedImageField;
use Drupal\acquia_dam\Entity\MediaSourceField;
use Drupal\acquia_dam\Plugin\media\Source\Asset;
use Drupal\Component\Utility\Unicode;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityStorageException;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\File\Exception\FileException;
use Drupal\Core\File\Exception\InvalidStreamWrapperException;
use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\Core\Utility\Token;
use Drupal\file\FileInterface;
use Drupal\file\FileRepositoryInterface;
use Drupal\file\FileUsage\FileUsageInterface;
use Drupal\media\MediaInterface;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\TransferException;

/**
 * The `Asset File Entity Helper` service.
 *
 * Abstracts out primarily file entity and system file related functionality.
 */
final class AssetFileEntityHelper {

  /**
   * Entity Type Manager service.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Entity Field Manager service.
   *
   * @var \Drupal\Core\Entity\EntityFieldManagerInterface
   */
  protected $entityFieldManager;

  /**
   * Drupal config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * Drupal filesystem service.
   *
   * @var \Drupal\Core\File\FileSystemInterface
   */
  protected $fileSystem;

  /**
   * Drupal token service.
   *
   * @var \Drupal\Core\Utility\Token
   */
  protected $token;

  /**
   * Acquia DAM config.
   *
   * @var \Drupal\Core\Config\ImmutableConfig
   */
  protected $config;

  /**
   * Acquia DAM logger channel.
   *
   * @var \Drupal\Core\Logger\LoggerChannelInterface
   */
  protected $loggerChannel;

  /**
   * The file repository.
   *
   * @var \Drupal\file\FileRepositoryInterface
   */
  protected $fileRepository;

  /**
   * The file usage service.
   *
   * @var \Drupal\file\FileUsage\FileUsageInterface
   */
  protected $fileUsage;

  /**
   * The HTTP client.
   *
   * @var \GuzzleHttp\Client
   */
  protected $httpClient;

  /**
   * The image style helper service.
   *
   * @var \Drupal\acquia_dam\ImageStyleHelper
   */
  protected $imageStyleHelper;

  /**
   * AssetFileEntityHelper constructor.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   Entity Type Manager service.
   * @param \Drupal\Core\Entity\EntityFieldManagerInterface $entityFieldManager
   *   Entity Field Manager service.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   Drupal config factory.
   * @param \Drupal\Core\File\FileSystemInterface $fileSystem
   *   Drupal filesystem service.
   * @param \Drupal\Core\Utility\Token $token
   *   Drupal token service.
   * @param \Drupal\Core\Logger\LoggerChannelInterface $loggerChannel
   *   This module's own dedicated logger service.
   * @param \Drupal\file\FileRepositoryInterface $fileRepository
   *   The file repository service.
   * @param \Drupal\file\FileUsage\FileUsageInterface $fileUsage
   *   The file usage service.
   * @param \GuzzleHttp\Client $client
   *   The HTTP client.
   * @param \Drupal\acquia_dam\ImageStyleHelper $imageStyleHelper
   *   The image style helper service.
   */
  public function __construct(
    EntityTypeManagerInterface $entityTypeManager,
    EntityFieldManagerInterface $entityFieldManager,
    ConfigFactoryInterface $configFactory,
    FileSystemInterface $fileSystem,
    Token $token,
    LoggerChannelInterface $loggerChannel,
    FileRepositoryInterface $fileRepository,
    FileUsageInterface $fileUsage,
    Client $client,
    ImageStyleHelper $imageStyleHelper,
  ) {
    $this->entityTypeManager = $entityTypeManager;
    $this->entityFieldManager = $entityFieldManager;
    $this->configFactory = $configFactory;
    $this->config = $configFactory->get('acquia_dam.settings');
    $this->fileSystem = $fileSystem;
    $this->token = $token;
    $this->loggerChannel = $loggerChannel;
    $this->fileRepository = $fileRepository;
    $this->fileUsage = $fileUsage;
    $this->httpClient = $client;
    $this->imageStyleHelper = $imageStyleHelper;
  }

  /**
   * Returns an associated file or creates a new one.
   *
   * @todo Supply the missing paramater list in this docblock once it's final.
   * @todo pay attention to the case when large files are being saved to the disk. Use queue instead maybe?
   *
   * @return \Drupal\file\FileInterface|null
   *   The file entity or NULL on failure.
   *
   * @throws \GuzzleHttp\Exception\TransferException
   * @throws \Drupal\Core\File\Exception\FileException
   */
  public function downloadFile(
    MediaInterface $media_entity,
    Asset $source_plugin,
    array $asset_data,
    string $asset_id,
    bool $redownload = FALSE,
  ): ?FileInterface {

    if (!$this->validateMediaEntity($media_entity, $source_plugin, $asset_id)) {
      return NULL;
    }

    $this->ensureAssetMetadata($media_entity, $asset_data, $asset_id);

    $file_entity = (!$redownload && !$this->shouldRedownloadAsset($media_entity, $asset_data))
      ? $this->getExistingFile($media_entity, $source_plugin)
      : NULL;

    $is_new_file = FALSE;
    if (!$file_entity) {
      $file_content = $this->downloadAssetContent($asset_data, $asset_id);
      if (!$file_content) {
        return NULL;
      }

      $file_entity = $this->createOrUpdateFileEntity($media_entity, $source_plugin, $file_content);
      if (!$file_entity) {
        return NULL;
      }

      $is_new_file = TRUE;
      $this->updateMediaEntityReference($media_entity, $source_plugin, $file_entity, $asset_data);
    }

    // Mirror before generating derivatives, so a fresh download's styles are
    // built from the preserved crop rather than the site default.
    if ($file_entity && $source_plugin->getDerivativeId() === 'image') {
      $this->mirrorEmbedFocalPointOntoSync($media_entity);
    }

    if ($is_new_file && $file_entity) {
      $this->handleImageDerivatives($source_plugin, $file_entity);
    }

    return $file_entity;
  }

  /**
   * Copies the Embed mode focal point onto the downloaded file.
   *
   * Prevents focal_point from setting the file crop to the site default.
   * Runs before the caller saves the media. No-ops when: no crop type,
   * missing dimensions, no downloaded file, file crop already set by the
   * editor, no Embed crops, or Embed styles disagree (logs a warning).
   */
  protected function mirrorEmbedFocalPointOntoSync(MediaInterface $media_entity): void {
    $focal_point_settings = $this->configFactory->get('focal_point.settings');
    $crop_type = (string) $focal_point_settings->get('crop_type');
    if ($crop_type === '') {
      return;
    }

    // Prefer the source metadata, but fall back to the downloaded file, since
    // image_properties is often still empty right after a download and the
    // mirror would otherwise silently no-op.
    $dimensions = $this->imageStyleHelper->getImageDimensions($media_entity);
    [$width, $height] = $dimensions ?? [0, 0];
    $file = $this->imageStyleHelper->getDownloadedFile($media_entity);
    if ((!$width || !$height) && $file) {
      $file_dimensions = @getimagesize($file->getFileUri());
      if ($file_dimensions) {
        [$width, $height] = $file_dimensions;
      }
    }
    if (!$width || !$height) {
      return;
    }

    if ($file) {
      $default_position = $this->imageStyleHelper->getDefaultPosition();
      $crop_storage = $this->entityTypeManager->getStorage('crop');
      $file_crop = $crop_storage->getCrop($file->getFileUri(), $crop_type);
      if ($file_crop) {
        $current = $file_crop->position();
        $current_relative = $this->imageStyleHelper->absoluteToRelativeFile(
          (int) $current['x'],
          (int) $current['y'],
          $width,
          $height
        );
        $current_key = $current_relative['x'] . ',' . $current_relative['y'];
        if ($current_key !== $default_position) {
          return;
        }
      }
    }

    // Mirror only when all Embed styles agree, avoiding a load-order winner.
    $positions = [];
    foreach ($this->imageStyleHelper->getCrops($media_entity) as $crop) {
      if ($crop->bundle() !== $crop_type) {
        continue;
      }
      $uri = (string) $crop->get('uri')->value;
      if (!str_starts_with($uri, 'acquia-dam://styles/')) {
        continue;
      }
      $position = $crop->position();
      $relative = $this->imageStyleHelper->absoluteToRelativeEmbed(
        (int) $position['x'],
        (int) $position['y'],
        $width,
        $height
      );
      $key = $relative['x'] . ',' . $relative['y'];
      $positions[$key] = [$relative['x'], $relative['y']];
    }

    if (!$positions) {
      $this->loggerChannel->notice(
        'Skipping focal point mirror for media @media_id: no Embed crop rows to copy from.',
        ['@media_id' => $media_entity->id()]
      );
    }
    elseif (count($positions) === 1) {
      [$x, $y] = reset($positions);
      $this->imageStyleHelper->setFocalPointOnFile(
        (int) $x,
        (int) $y,
        $media_entity,
        [$width, $height]
      );
    }
    elseif (count($positions) > 1) {
      $this->loggerChannel->warning(
        'Skipping focal point mirror for media @media_id: Embed image styles disagree on the focal point position (@positions).',
        [
          '@media_id' => $media_entity->id(),
          '@positions' => implode(', ', array_keys($positions)),
        ]
      );
    }
  }

  /**
   * Validates the media entity has the required field.
   */
  protected function validateMediaEntity(MediaInterface $media_entity, Asset $source_plugin, string $asset_id): bool {
    $field_name = $this->getFieldName($source_plugin);

    if (!$media_entity->hasField($field_name)) {
      $this->loggerChannel->error(sprintf(
        'Media entity %s (type: %s) is missing required field %s for asset %s',
        $media_entity->id(),
        $source_plugin->getDerivativeId(),
        $field_name,
        $asset_id
      ));
      return FALSE;
    }

    return TRUE;
  }

  /**
   * Gets the appropriate field name based on the media type.
   */
  protected function getFieldName(Asset $source_plugin): string {
    return $source_plugin->getDerivativeId() === 'image'
      ? ManagedImageField::MANAGED_IMAGE_FIELD_NAME
      : ManagedFileField::MANAGED_FILE_FIELD_NAME;
  }

  /**
   * Ensures asset metadata is present on the media entity.
   */
  protected function ensureAssetMetadata(MediaInterface $media_entity, array $asset_data, string $asset_id): void {
    $asset_field = $media_entity->get(MediaSourceField::SOURCE_FIELD_NAME)->first();
    $asset_ids = $asset_field->getValue();

    if (empty($asset_ids['version_id']) || empty($asset_ids['external_id'])) {
      $field_values = [
        'asset_id' => $asset_ids['asset_id'] ?? $asset_id,
        'version_id' => $asset_data['version_id'],
        'external_id' => $asset_data['external_id'],
      ];
      $media_entity->set(MediaSourceField::SOURCE_FIELD_NAME, $field_values);
    }
  }

  /**
   * Determines if the asset should be redownloaded based on version comparison.
   */
  protected function shouldRedownloadAsset(MediaInterface $media_entity, array $asset_data): bool {
    if ($media_entity->isNew()) {
      return TRUE;
    }

    $asset_field = $media_entity->get(MediaSourceField::SOURCE_FIELD_NAME)->first();
    $local_version_id = $asset_field->getValue()['version_id'] ?? '';
    $remote_version_id = $asset_data['version_id'];

    return $local_version_id !== $remote_version_id;
  }

  /**
   * Gets the existing file entity if it exists and is valid.
   */
  protected function getExistingFile(MediaInterface $media_entity, Asset $source_plugin): ?FileInterface {
    $field_name = $this->getFieldName($source_plugin);
    $field_item = $media_entity->get($field_name)->first();

    if (!$field_item || $field_item->isEmpty()) {
      return NULL;
    }

    $file_entity = $this->entityTypeManager->getStorage('file')
      ->load($field_item->getValue()['target_id']);

    return ($file_entity instanceof FileInterface) ? $file_entity : NULL;
  }

  /**
   * Downloads the asset content from the remote source.
   */
  protected function downloadAssetContent(array $asset_data, string $asset_id): ?string {
    try {
      $response = $this->httpClient->request('GET', $asset_data['_links']['download']);
    }
    catch (TransferException | FileException $e) {
      $this->loggerChannel->error(sprintf(
        'Unable to download asset file at %s: %s %s',
        $asset_data['_links']['download'],
        get_class($e),
        $e->getMessage()
      ));
      return NULL;
    }

    if ($response->getStatusCode() !== 200) {
      $this->loggerChannel->warning('Unknown error occurred during the HTTP request while fetching data of @asset_id asset.', [
        '@asset_id' => $asset_id,
      ]);
      return NULL;
    }

    return (string) $response->getBody();
  }

  /**
   * Creates or updates the file entity with the downloaded content.
   */
  protected function createOrUpdateFileEntity(MediaInterface $media_entity, Asset $source_plugin, string $file_content): ?FileInterface {
    $directory = $this->prepareFileDirectory($media_entity);
    if (!$directory) {
      return NULL;
    }

    $local_asset_file_uri = $directory . DIRECTORY_SEPARATOR . $source_plugin->getMetadata($media_entity, 'filename');
    $existing_file_entity = $this->getExistingFileEntity($media_entity, $source_plugin);

    if ($existing_file_entity instanceof FileInterface) {
      return $this->updateExistingFile($existing_file_entity, $local_asset_file_uri, $file_content, $source_plugin, $media_entity);
    }

    return $this->createNewFile($file_content, $local_asset_file_uri);
  }

  /**
   * Prepares the file directory for storing the asset.
   */
  protected function prepareFileDirectory(MediaInterface $media_entity): ?string {
    $custom_path = $this->config->get('asset_file_directory_path');

    // Get the uri_scheme from media type source configuration.
    $media_type = $this->entityTypeManager->getStorage('media_type')->load($media_entity->bundle());
    if (!$media_type) {
      return NULL;
    }
    $uri_scheme = $media_type->getSource()->getUriScheme();

    // Build the directory path with tokens.
    $directory = $uri_scheme . '://' . $this->token->replace($custom_path, ['media' => $media_entity]);

    // Prepare the directory.
    if (!$this->fileSystem->prepareDirectory($directory, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS)) {
      $this->loggerChannel->warning('Unable to prepare @dir_name directory.', [
        '@dir_name' => $directory,
      ]);
      return NULL;
    }

    return $directory;
  }

  /**
   * Gets the existing file entity for the media.
   */
  protected function getExistingFileEntity(MediaInterface $media_entity, Asset $source_plugin): ?FileInterface {
    if ($media_entity->isNew()) {
      return NULL;
    }

    $field_name = $this->getFieldName($source_plugin);
    if (!$media_entity->hasField($field_name)) {
      return NULL;
    }

    $field_item = $media_entity->get($field_name)->first();
    if (!$field_item || $field_item->isEmpty()) {
      return NULL;
    }

    $file_entity = $this->entityTypeManager->getStorage('file')
      ->load($field_item->getValue()['target_id']);

    return ($file_entity instanceof FileInterface) ? $file_entity : NULL;
  }

  /**
   * Updates an existing file entity with new content.
   */
  protected function updateExistingFile(FileInterface $file_entity, string $file_uri, string $content, Asset $source_plugin, MediaInterface $media_entity): ?FileInterface {
    $directory_path = $this->fileSystem->dirname($file_uri);
    $this->fileSystem->prepareDirectory($directory_path, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);

    $this->deleteDirectoryContents($directory_path);

    if (file_put_contents($file_uri, $content) === FALSE) {
      $this->loggerChannel->warning('Unable to write file data to @file_path location.', [
        '@file_path' => $file_uri,
      ]);
      return NULL;
    }

    $file_entity->setFileUri($file_uri);
    $file_entity->setFilename($source_plugin->getMetadata($media_entity, 'filename'));
    $file_entity->save();

    return $file_entity;
  }

  /**
   * Deletes all files in the given directory, keeping subdirectories intact.
   *
   * @param string $directory
   *   The directory path to clean.
   */
  protected function deleteDirectoryContents(string $directory): void {
    if (!is_dir($directory)) {
      return;
    }

    try {
      $files = new \FilesystemIterator($directory, \FilesystemIterator::SKIP_DOTS);
      foreach ($files as $file_info) {
        if ($file_info->isFile() || $file_info->isLink()) {
          @unlink($file_info->getPathname());
        }
      }
    }
    catch (\UnexpectedValueException $e) {
      $this->loggerChannel->warning(
        'Directory @directory was deleted during cleanup iteration. Error: @message', [
          '@directory' => $directory,
          '@message' => $e->getMessage(),
        ]
      );
    }
  }

  /**
   * Creates a new file entity.
   */
  protected function createNewFile(string $content, string $file_uri): ?FileInterface {
    $this->fileRepository->writeData($content, $file_uri, FileSystemInterface::EXISTS_REPLACE);

    $file_entity = $this->fileRepository->loadByUri($file_uri);
    if (!$file_entity) {
      $this->loggerChannel->warning('Unable to load the newly created file at @file_path location.', [
        '@file_path' => $file_uri,
      ]);
      return NULL;
    }

    return $file_entity;
  }

  /**
   * Creates or updates the local thumbnail file for a media entity.
   *
   * Mirrors createOrUpdateFileEntity() for the media's base 'thumbnail' field.
   * When the media already references a thumbnail inside the given asset
   * directory the same File entity is updated and re-pointed in place (so the
   * fid stays stable and historical Drupal revisions keep working); otherwise
   * a fresh File entity is created. The directory is cleaned of stale files
   * and image-style derivatives are flushed afterwards.
   *
   * @param \Drupal\media\MediaInterface $media_entity
   *   The media entity.
   * @param string $directory
   *   The asset thumbnail directory URI.
   * @param string $target_uri
   *   The URI the thumbnail should be stored at.
   * @param string $content
   *   The downloaded thumbnail bytes.
   *
   * @return \Drupal\file\FileInterface|null
   *   The thumbnail file entity, or NULL on failure.
   */
  public function createOrUpdateThumbnailFile(MediaInterface $media_entity, string $directory, string $target_uri, string $content): ?FileInterface {
    if (!$this->fileSystem->prepareDirectory($directory, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS)) {
      $this->loggerChannel->warning('Unable to prepare @directory thumbnail directory.', [
        '@directory' => $directory,
      ]);
      return NULL;
    }

    $existing_file = $this->getExistingThumbnailFileEntity($media_entity, $directory);
    if ($existing_file instanceof FileInterface) {
      $file_entity = $this->updateExistingThumbnailFile($existing_file, $target_uri, $content);
    }
    else {
      $file_entity = $this->createNewThumbnailFile($content, $target_uri);
    }

    if (!$file_entity instanceof FileInterface) {
      return NULL;
    }

    // Remove files left over from a previous naming scheme (or earlier
    // versions) without touching files that are still referenced elsewhere.
    $this->cleanThumbnailDirectory($directory, $file_entity->id());

    // The thumbnail is an image regardless of the DAM media type, so cached
    // image-style derivatives must be regenerated with the new bytes.
    $this->clearFileDerivatives($file_entity);

    return $file_entity;
  }

  /**
   * Returns the thumbnail File entity the media currently references.
   *
   * Only thumbnails the module owns (i.e. located inside the given asset
   * directory) are eligible for an in-place update. The default media icon,
   * which is shared by every media item, must never be re-pointed or deleted.
   *
   * @param \Drupal\media\MediaInterface $media_entity
   *   The media entity.
   * @param string $directory
   *   The asset thumbnail directory URI.
   *
   * @return \Drupal\file\FileInterface|null
   *   The existing thumbnail file entity, or NULL when the media does not yet
   *   reference a thumbnail in the asset directory.
   */
  protected function getExistingThumbnailFileEntity(MediaInterface $media_entity, string $directory): ?FileInterface {
    $field_items = $media_entity->get('thumbnail');
    if ($field_items->isEmpty() || !($file_entity = $field_items->first()->entity) instanceof FileInterface) {
      return NULL;
    }

    $uri = $file_entity->getFileUri();
    if (!is_string($uri) || !str_starts_with($uri, $directory . '/')) {
      return NULL;
    }

    return $file_entity;
  }

  /**
   * Updates an existing thumbnail File entity with fresh content.
   *
   * Writes the new bytes to the target URI and re-points the same File entity
   * (same fid) so Drupal media fields and their references keep working when
   * the DAM asset is renamed between versions.
   *
   * @param \Drupal\file\FileInterface $file_entity
   *   The existing thumbnail file entity.
   * @param string $target_uri
   *   The URI the thumbnail should be stored at.
   * @param string $content
   *   The downloaded thumbnail bytes.
   *
   * @return \Drupal\file\FileInterface|null
   *   The updated thumbnail file entity, or NULL on failure.
   */
  protected function updateExistingThumbnailFile(FileInterface $file_entity, string $target_uri, string $content): ?FileInterface {
    if (file_put_contents($this->fileSystem->realpath($target_uri), (string) $content) === FALSE) {
      $this->loggerChannel->warning('Unable to write thumbnail data to @file_path location.', [
        '@file_path' => $target_uri,
      ]);
      return NULL;
    }

    $file_entity->setFileUri($target_uri);
    $file_entity->setFilename(basename($target_uri));
    $file_entity->save();

    return $file_entity;
  }

  /**
   * Creates a new thumbnail File entity from the given content.
   *
   * @param string $content
   *   The downloaded thumbnail bytes.
   * @param string $target_uri
   *   The URI the thumbnail should be stored at.
   *
   * @return \Drupal\file\FileInterface|null
   *   The new thumbnail file entity, or NULL on failure.
   */
  protected function createNewThumbnailFile(string $content, string $target_uri): ?FileInterface {
    // w.r.t CR - https://www.drupal.org/node/3426517
    if (version_compare(\Drupal::VERSION, '10.3.0', '>=')) {
      $file_exists = FileExists::Replace;
    }
    else {
      // @phpstan-ignore-next-line
      $file_exists = FileSystemInterface::EXISTS_REPLACE;
    }

    try {
      $this->fileRepository->writeData((string) $content, $target_uri, $file_exists);
    }
    catch (FileException | EntityStorageException | InvalidStreamWrapperException $e) {
      $this->loggerChannel->error(sprintf(
        'Unable to create thumbnail file at %s: %s %s',
        $target_uri,
        get_class($e),
        $e->getMessage()
      ));
      return NULL;
    }

    $file_entity = $this->fileRepository->loadByUri($target_uri);
    if (!$file_entity instanceof FileInterface) {
      $this->loggerChannel->warning('Unable to load the newly created thumbnail at @file_path location.', [
        '@file_path' => $target_uri,
      ]);
      return NULL;
    }

    return $file_entity;
  }

  /**
   * Removes stale files from an asset's thumbnail directory.
   *
   * Deletes unmanaged and unreferenced files that are not the current
   * thumbnail. Managed files that are still referenced elsewhere are kept so
   * those media are never left with a dangling thumbnail reference.
   *
   * @param string $directory
   *   The asset thumbnail directory URI.
   * @param string $keep_file_id
   *   The ID of the file entity currently in use.
   */
  public function cleanThumbnailDirectory(string $directory, string $keep_file_id): void {
    try {
      $iterator = new \FilesystemIterator($directory, \FilesystemIterator::SKIP_DOTS);
    }
    catch (\UnexpectedValueException $e) {
      // Directory does not exist (or vanished) - nothing to clean.
      return;
    }

    foreach ($iterator as $file_info) {
      if (!$file_info->isFile() && !$file_info->isLink()) {
        continue;
      }

      $uri = $directory . '/' . $file_info->getFilename();

      $file_entity = $this->fileRepository->loadByUri($uri);
      if ($file_entity instanceof FileInterface) {
        // Never delete a managed file that is still referenced, otherwise the
        // referencing media would be left with a dangling thumbnail.
        if ($file_entity->id() === $keep_file_id || !empty($this->fileUsage->listUsage($file_entity))) {
          continue;
        }
        $file_entity->delete();
        continue;
      }

      try {
        $this->fileSystem->delete($uri);
      }
      catch (FileException $e) {
        $this->loggerChannel->error(sprintf(
          'Unable to delete orphaned thumbnail file at %s: %s %s',
          $uri,
          get_class($e),
          $e->getMessage()
        ));
      }
    }
  }

  /**
   * Updates the media entity with file reference and metadata.
   */
  protected function updateMediaEntityReference(MediaInterface $media_entity, Asset $source_plugin, FileInterface $file_entity, array $asset_data): void {
    $field_name = $this->getFieldName($source_plugin);
    $values = ['target_id' => $file_entity->id()];

    switch ($field_name) {
      case ManagedFileField::MANAGED_FILE_FIELD_NAME:
        $values['display'] = 0;
        $values['description'] = $this->getMappedDescription($asset_data, $source_plugin, $media_entity);
        break;

      case ManagedImageField::MANAGED_IMAGE_FIELD_NAME:
        // Core's image field limits alt/title column lengths (see the
        // ManagedImageField constants). DAM descriptions can exceed these,
        // which previously caused SQLSTATE[22001] "Data too long" failures.
        //
        // alt: sourced from whatever the media type maps to acquia_dam_alt_text
        // (the single source of truth). Left empty when nothing is mapped or
        // the mapped value is empty; the filename-without-extension fallback is
        // applied at render by ImageAltTextField::getAltText() (see #3582217).
        // title: the media name (mapped from the DAM filename), for the tooltip
        // attribute — not a duplicate of the long description.
        // Values are truncated (word-safe) to their column limits defensively.
        $alt = $this->getMappedAltText($asset_data, $media_entity);
        if ($alt !== '') {
          $values['alt'] = Unicode::truncate($alt, ManagedImageField::ALT_MAX_LENGTH, TRUE);
        }
        $values['title'] = Unicode::truncate((string) $media_entity->getName(), ManagedImageField::TITLE_MAX_LENGTH, TRUE);
        $values['width'] = (int) $asset_data['file_properties']['image_properties']['width'] ?: NULL;
        $values['height'] = (int) $asset_data['file_properties']['image_properties']['height'] ?: NULL;
        break;

      default:
        $this->loggerChannel->error('No field found on %media_item_name to reference the managed file/image.', [
          '%media_item_name' => $media_entity->getName(),
        ]);
        return;
    }

    $media_entity->set($field_name, $values);
  }

  /**
   * Gets the description for a downloaded (non-image) managed file.
   *
   * Resolution order:
   * 1. The DAM attribute the media type maps to the file description
   *    (ManagedFileField::DESCRIPTION_MAP_KEY), when download & sync is on.
   * 2. The DAM 'description' metadata attribute (preserves the behaviour that
   *    existed before mapping was configurable, so existing sites are
   *    unaffected).
   * 3. The filename, with its extension.
   *
   * @param array $asset_data
   *   The DAM asset data.
   * @param \Drupal\acquia_dam\Plugin\media\Source\Asset $source_plugin
   *   The media source plugin.
   * @param \Drupal\media\MediaInterface $media_entity
   *   The media entity.
   *
   * @return string
   *   The file description.
   */
  protected function getMappedDescription(array $asset_data, Asset $source_plugin, MediaInterface $media_entity): string {
    $mapped_attribute = array_search(
      ManagedFileField::DESCRIPTION_MAP_KEY,
      $media_entity->bundle->entity->getFieldMap(),
      TRUE
    );
    if ($mapped_attribute !== FALSE && !empty($asset_data['metadata']['fields'][$mapped_attribute])) {
      return (string) reset($asset_data['metadata']['fields'][$mapped_attribute]);
    }
    if (!empty($asset_data['metadata']['fields']['description'])) {
      return (string) reset($asset_data['metadata']['fields']['description']);
    }
    // Fallback: filename with extension.
    return (string) $source_plugin->getMetadata($media_entity, 'filename');
  }

  /**
   * Gets the DAM metadata value the media type maps to the alt-text field.
   *
   * The value stored for the managed image alt / managed file description is
   * whatever the media type's field map points at acquia_dam_alt_text — the
   * single source of truth for alt text. It is recomputed from the field map
   * here (rather than read from the acquia_dam_alt_text field) because during
   * sync the download runs before that field is refreshed.
   *
   * Returns '' when nothing is mapped to acquia_dam_alt_text or the mapped DAM
   * attribute is empty. The filename-without-extension fallback is applied at
   * render by \Drupal\acquia_dam\Entity\ImageAltTextField::getAltText() and is
   * never persisted here (issue #3582217).
   *
   * @param array $asset_data
   *   The DAM asset data.
   * @param \Drupal\media\MediaInterface $media_entity
   *   The media entity.
   *
   * @return string
   *   The mapped alt text, or '' when unavailable.
   */
  protected function getMappedAltText(array $asset_data, MediaInterface $media_entity): string {
    $alt_attribute = array_search(
      ImageAltTextField::IMAGE_ALT_TEXT_FIELD_NAME,
      $media_entity->bundle->entity->getFieldMap(),
      TRUE
    );
    if ($alt_attribute !== FALSE && !empty($asset_data['metadata']['fields'][$alt_attribute])) {
      return (string) reset($asset_data['metadata']['fields'][$alt_attribute]);
    }
    return '';
  }

  /**
   * Handles image derivative clearing for image assets.
   */
  protected function handleImageDerivatives(Asset $source_plugin, FileInterface $file_entity): void {
    if ($source_plugin->getDerivativeId() === 'image') {
      $this->clearFileDerivatives($file_entity);
    }
  }

  /**
   * Clear all image style derivatives for a file entity.
   *
   * This ensures that when an asset file is replaced, all cached image
   * derivatives (thumbnails, crops, etc.) are removed and will be regenerated
   * with the new file content.
   *
   * @param \Drupal\file\FileInterface $file_entity
   *   The file entity whose derivatives should be cleared.
   */
  protected function clearFileDerivatives(FileInterface $file_entity): void {
    $image_style_storage = $this->entityTypeManager->getStorage('image_style');
    $image_styles = $image_style_storage->loadMultiple();

    $file_uri = $file_entity->getFileUri();

    /** @var \Drupal\image\ImageStyleInterface $image_style */
    foreach ($image_styles as $image_style) {
      $image_style->flush($file_uri);
    }
  }

}
