<?php

namespace Drupal\acquia_dam;

use Drupal\acquia_dam\Entity\ManagedImageField;
use Drupal\acquia_dam\Entity\MediaSourceField;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\crop\CropInterface;
use Drupal\file\FileInterface;
use Drupal\focal_point\FocalPointEffectBase;
use Drupal\image\Entity\ImageStyle;
use Drupal\media\MediaInterface;

/**
 * Helper functions for image style operations.
 */
class ImageStyleHelper {

  /**
   * Image effect plugin ids which are currently not supported by Acquia DAM.
   */
  const UNSUPPORTED_IMAGE_EFFECT_PLUGIN_IDS = [];

  /**
   * Acquia DAM settings.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $acquiaDamSettings;

  /**
   * Entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Cache backend service.
   *
   * @var \Drupal\Core\Cache\CacheBackendInterface
   */
  protected $cache;

  /**
   * Module handler service.
   *
   * @var \Drupal\Core\Extension\ModuleHandlerInterface
   */
  protected $moduleHandler;

  /**
   * ImageStyleHelper constructor.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   Config factory.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   Entity type manager.
   * @param \Drupal\Core\Cache\CacheBackendInterface $cache
   *   Cache backend service.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $module_handler
   *   Module handler.
   */
  public function __construct(ConfigFactoryInterface $configFactory, EntityTypeManagerInterface $entityTypeManager, CacheBackendInterface $cache, ModuleHandlerInterface $module_handler) {
    $this->acquiaDamSettings = $configFactory;
    $this->entityTypeManager = $entityTypeManager;
    $this->cache = $cache;
    $this->moduleHandler = $module_handler;
  }

  /**
   * Returns all image style based on support status.
   *
   * @return array[]
   *   Supported and non-supported image styles.
   */
  public function getImageStylesBySupportStatus(): array {
    $cid = 'acquia_dam:image_styles:support_status';

    // Try to get from cache.
    if ($cached = $this->cache->get($cid)) {
      return $cached->data;
    }

    // Cache miss - perform calculation.
    $image_styles = [
      'supported' => [],
      'not-supported' => [],
    ];

    $image_styles_storage = $this->entityTypeManager->getStorage('image_style');
    foreach ($image_styles_storage->loadMultiple() as $image_style) {
      $supported = TRUE;
      if ($effects = $image_style->getEffects()) {
        foreach ($effects as $effect) {
          if (in_array($effect->getPluginId(), self::UNSUPPORTED_IMAGE_EFFECT_PLUGIN_IDS, TRUE)) {
            $image_styles['not-supported'][] = $image_style;
            $supported = FALSE;
            break;
          }
        }
      }

      if ($supported) {
        $image_styles['supported'][] = $image_style;
      }
    }

    // Store in cache with appropriate tags.
    $this->cache->set(
      $cid,
      $image_styles,
      CacheBackendInterface::CACHE_PERMANENT,
      array_merge(
        $this->entityTypeManager->getDefinition('image_style')->getListCacheTags(),
        ['config:acquia_dam.settings']
      )
    );

    return $image_styles;
  }

  /**
   * Returns allowed image styles.
   *
   * @return \Drupal\image\ImageStyleInterface[]
   *   Image styles set in config or all which is supported.
   */
  public function getAllowedImageStyles(): array {
    $cid = 'acquia_dam:allowed_image_styles';

    // Try to get from cache.
    if ($cached = $this->cache->get($cid)) {
      return $cached->data;
    }

    // Cache miss - perform calculation.
    $styles = $this->acquiaDamSettings->get('acquia_dam.settings')->get('allowed_image_styles') ?? [];

    $allowed_styles = [];
    if (empty($styles)) {
      $allowed_styles = $this->getImageStylesBySupportStatus()['supported'];
    }
    else {
      $allowed_styles = ImageStyle::loadMultiple($styles);
    }

    // Store in cache with appropriate tags.
    $this->cache->set(
      $cid,
      $allowed_styles,
      CacheBackendInterface::CACHE_PERMANENT,
      array_merge(
        $this->entityTypeManager->getDefinition('image_style')->getListCacheTags(),
        ['config:acquia_dam.settings']
      )
    );

    return $allowed_styles;
  }

  /**
   * Add image style to allowed image styles.
   *
   * @param string $style
   *   Image style id.
   */
  public function addAllowedImageStyle(string $style): void {
    // If style is not set, do nothing.
    if (!$style) {
      return;
    }
    $styles = $this->acquiaDamSettings->get('acquia_dam.settings')->get('allowed_image_styles');
    if (!empty($styles) && !in_array($style, $styles)) {
      $styles[] = $style;
      // Cache is automatically invalidated by config:acquia_dam.settings tag.
      $this->acquiaDamSettings->getEditable('acquia_dam.settings')->set('allowed_image_styles', $styles)->save();
    }
  }

  /**
   * Save crop entity for focal point.
   *
   * @param int $x
   *   Relative x position.
   * @param int $y
   *   Relative y position.
   * @param \Drupal\media\MediaInterface $media
   *   Media entity.
   * @param string $image_style
   *   Image style.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function saveCropEntity(int $x, int $y, MediaInterface $media, string $image_style): void {
    $image_properties = $media->getSource()->getMetadata($media, 'image_properties');
    $asset_id = $media->get('acquia_dam_asset_id')->asset_id;
    $version_id = $media->get('acquia_dam_asset_id')->version_id;

    /** @var \Drupal\crop\CropStorageInterface $storage */
    $storage = $this->entityTypeManager->getStorage('crop');
    /** @var \Drupal\crop\CropInterface $crop */
    $crop = $storage->create([
      'type' => $this->getCropTypeOfFocalPointEffect($image_style),
      'uri' => $this->buildUriForCrop($asset_id, $version_id, $image_style),
      'entity_type' => $media->getEntityTypeId(),
      'entity_id' => $media->id(),
    ]);

    $this->applyAbsoluteToCrop(
      $this->relativeToAbsoluteEmbed($x, $y, $image_properties['width'], $image_properties['height']),
      $crop
    );
  }

  /**
   * Update crop entity with new position values.
   *
   * @param int $x
   *   Relative x position.
   * @param int $y
   *   Relative y position.
   * @param \Drupal\media\MediaInterface $media
   *   Media entity.
   * @param int $crop_id
   *   Id of crop entity to update.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function updateCrop(int $x, int $y, MediaInterface $media, int $crop_id): void {
    /** @var \Drupal\crop\CropInterface $crop */
    if ($crop = $this->entityTypeManager->getStorage('crop')->load($crop_id)) {
      $image_properties = $media->getSource()->getMetadata($media, 'image_properties');

      $this->applyAbsoluteToCrop(
        $this->relativeToAbsoluteEmbed($x, $y, $image_properties['width'], $image_properties['height']),
        $crop
      );
    }

  }

  /**
   * Gets all crop instances for DAM image.
   *
   * @param \Drupal\media\MediaInterface $media
   *   Media entity.
   *
   * @return \Drupal\crop\CropInterface[]
   *   Crop instance if there is one, NULL otherwise.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  public function getCrops(MediaInterface $media): array {
    $result = $this->entityTypeManager
      ->getStorage('crop')
      ->getQuery()
      ->accessCheck()
      ->condition('entity_type', $media->getEntityTypeId())
      ->condition('entity_id', $media->id())
      ->execute();

    return $result ? $this->entityTypeManager->getStorage('crop')->loadMultiple($result) : [];
  }

  /**
   * Mirrors an Embed mode focal point onto the Download and sync file crop.
   *
   * @param int $x
   *   Relative horizontal focal point.
   * @param int $y
   *   Relative vertical focal point.
   * @param \Drupal\media\MediaInterface $media
   *   The media entity to write the file crop on.
   * @param int[]|null $dimensions
   *   Optional [width, height] to use instead of the source metadata, for
   *   callers that already resolved them (image_properties is often still
   *   empty right after a download).
   */
  public function setFocalPointOnFile(int $x, int $y, MediaInterface $media, ?array $dimensions = NULL): void {
    $file = $this->getDownloadedFile($media);
    [$width, $height] = $dimensions ?? $this->getImageDimensions($media) ?? [0, 0];
    $crop_type = (string) $this->acquiaDamSettings->get('focal_point.settings')->get('crop_type');
    if (!$file || !$width || !$height || $crop_type === '') {
      return;
    }

    $storage = $this->entityTypeManager->getStorage('crop');
    $crop = $storage->getCrop($file->getFileUri(), $crop_type) ?: $storage->create([
      'type' => $crop_type,
      'uri' => $file->getFileUri(),
      'entity_type' => 'file',
      'entity_id' => $file->id(),
    ]);

    // File crops live in true (unclamped) pixel space.
    $this->applyAbsoluteToCrop($this->relativeToAbsoluteFile($x, $y, $width, $height), $crop);
  }

  /**
   * Mirrors the Download and sync focal point onto every Embed style.
   *
   * Also flushes each changed style against the ".png" source URI, so the
   * change takes effect without a separate media save.
   *
   * @param \Drupal\media\MediaInterface $media
   *   The media entity to mirror.
   * @param bool $force
   *   When TRUE, re-flush every focal point Embed style even when in sync.
   *
   * @return bool
   *   TRUE when at least one Embed crop was written, or a style was flushed
   *   while in sync. Core's flush() is a no-op when no derivative exists, so
   *   the forced case reports the attempt, not a deletion.
   */
  public function mirrorSyncFocalPointOntoEmbed(MediaInterface $media, bool $force = FALSE): bool {
    $file = $this->getDownloadedFile($media);
    [$width, $height] = $this->getImageDimensions($media) ?? [0, 0];
    $crop_type = (string) $this->acquiaDamSettings->get('focal_point.settings')->get('crop_type');
    $storage = $this->entityTypeManager->getStorage('crop');
    $file_crop = $file && $crop_type !== '' ? $storage->getCrop($file->getFileUri(), $crop_type) : NULL;
    if (!$file_crop || !$width || !$height) {
      return FALSE;
    }

    $position = $file_crop->position();
    $relative = $this->absoluteToRelativeFile((int) $position['x'], (int) $position['y'], $width, $height);
    $source_field = $media->get(MediaSourceField::SOURCE_FIELD_NAME);
    $asset_id = $source_field->asset_id;
    $version_id = $source_field->version_id;

    $changed = FALSE;
    foreach ($this->getAllowedImageStyles() as $image_style) {
      $style_id = $image_style->id();
      if ($this->getCropTypeOfFocalPointEffect($style_id) !== $crop_type) {
        continue;
      }
      $existing_crop = $this->getCropEntityByPossibleUris($this->buildUriForCrop($asset_id, $version_id, $style_id), $crop_type);
      if ($existing_crop) {
        // Already in sync (compared in embed space): only re-flush when forced.
        $existing_position = $existing_crop->position();
        $existing_relative = $this->absoluteToRelativeEmbed((int) $existing_position['x'], (int) $existing_position['y'], $width, $height);
        if ($existing_relative['x'] === $relative['x'] && $existing_relative['y'] === $relative['y']) {
          if ($force && $this->flushEmbedStyle($style_id, $asset_id, $version_id)) {
            $changed = TRUE;
          }
          continue;
        }
        $this->updateCrop($relative['x'], $relative['y'], $media, (int) $existing_crop->id());
        $changed = TRUE;
      }
      else {
        $this->saveCropEntity($relative['x'], $relative['y'], $media, $style_id);
        $changed = TRUE;
      }
      // A written crop is a change even when no derivative existed to flush;
      // only the flush result is conditional.
      $this->flushEmbedStyle($style_id, $asset_id, $version_id);
    }

    return $changed;
  }

  /**
   * Flushes an Embed style's derivatives against its candidate source URIs.
   *
   * The same URI variants used to look the crop up are flushed, so a crop
   * stored under a legacy URI shape is not left with a stale derivative.
   * ImageStyle::flush() takes the original image path, so the derivative URI
   * itself is never passed: core rebuilds the derivative path from its
   * argument, so a derivative would be re-prefixed and match nothing.
   *
   * @param string $style_id
   *   The image style ID.
   * @param string $asset_id
   *   The DAM asset ID.
   * @param string $version_id
   *   The DAM asset version ID.
   *
   * @return bool
   *   TRUE when the style was flushed. Core's flush() is a no-op when no
   *   derivative exists yet, so this reports the attempt, not a deletion; the
   *   caller treats a flush as a change worth invalidating caches for.
   */
  private function flushEmbedStyle(string $style_id, string $asset_id, string $version_id): bool {
    if (!$asset_id || !$version_id) {
      return FALSE;
    }
    $image_style = $this->entityTypeManager->getStorage('image_style')->load($style_id);
    if (!$image_style) {
      return FALSE;
    }

    $derivative_uri = $image_style->buildUri("acquia-dam://$asset_id/$version_id.png");
    // Only the source forms are valid flush inputs. ImageStyle::flush() prepends
    // the derivative prefix, so passing an existing derivative URI would build a
    // nested, non-existent path. Filter on the derivative marker instead of
    // relying on candidate ordering.
    $candidates = array_filter(
      EmbedCodeUrlBuilder::getCropSourceUris($derivative_uri),
      static fn (string $candidate): bool => !str_contains($candidate, '://styles/')
    );

    // No file_exists() probe here: that resolves the acquia-dam:// wrapper and
    // costs a live Acquia DAM (Widen) request per candidate.
    foreach ($candidates as $source_uri) {
      $image_style->flush($source_uri);
    }

    return TRUE;
  }

  /**
   * Finds an embed crop row across the URI forms it may be stored under.
   *
   * Legacy rows can be keyed to the bare source URI or its .png form
   * instead of the derivative URI, so all candidates are checked to avoid
   * creating duplicates.
   *
   * @param string $uri
   *   The derivative image URI.
   * @param string $crop_type
   *   The crop type to look up.
   *
   * @return \Drupal\crop\CropInterface|null
   *   The crop entity, or NULL when no known URI form has a matching row.
   */
  private function getCropEntityByPossibleUris(string $uri, string $crop_type): ?CropInterface {
    if ($uri === '') {
      return NULL;
    }
    $storage = $this->entityTypeManager->getStorage('crop');
    foreach (EmbedCodeUrlBuilder::getCropSourceUris($uri) as $candidate) {
      $crop = $storage->getCrop($candidate, $crop_type);
      if ($crop) {
        return $crop;
      }
    }
    return NULL;
  }

  /**
   * Gets the media's downloaded file for Download and sync mode, if any.
   */
  public function getDownloadedFile(MediaInterface $media): ?FileInterface {
    if (!$media->hasField(ManagedImageField::MANAGED_IMAGE_FIELD_NAME)) {
      return NULL;
    }
    $managed_image = $media->get(ManagedImageField::MANAGED_IMAGE_FIELD_NAME)->first();
    return $managed_image && !$managed_image->isEmpty() ? $managed_image->entity : NULL;
  }

  /**
   * Gets the media's validated source image [width, height], or NULL.
   */
  public function getImageDimensions(MediaInterface $media): ?array {
    $image_properties = $media->getSource()->getMetadata($media, 'image_properties');
    if (empty($image_properties['width']) || empty($image_properties['height'])) {
      return NULL;
    }
    return [(float) $image_properties['width'], (float) $image_properties['height']];
  }

  /**
   * Converts relative (%) to absolute pixels in the 2048-clamped Embed space.
   *
   * Widen never receives images larger than 2048px, so embed crop positions
   * use the clamped size, not true pixels. Use relativeToAbsoluteFile()/
   * absoluteToRelativeFile() for Download and sync file crops.
   *
   * @param int $x
   *   Relative x position.
   * @param int $y
   *   Relative y position.
   * @param float $width
   *   Image width.
   * @param float $height
   *   Image height.
   *
   * @return int[]
   *   Array with 'x' and 'y' keys where values are absolute pixel positions.
   */
  public function relativeToAbsoluteEmbed(int $x, int $y, float $width, float $height): array {
    [$width, $height] = $this->handleLargeImages($width, $height);

    // Convert the JS relative position to absolute crop coordinates.
    return [
      'x' => (int) round(($x / 100.0) * $width),
      'y' => (int) round(($y / 100.0) * $height),
    ];
  }

  /**
   * Sets a crop's position and persists it.
   *
   * Compute the absolute position with the relativeToAbsolute*() helper that
   * matches the crop's URI space (acquia-dam:// vs a local file URI), then
   * apply and save it here.
   *
   * @param int[] $absolute
   *   Array with 'x' and 'y' keys, in the same pixel space the crop itself
   *   is keyed to.
   * @param \Drupal\crop\CropInterface $crop
   *   Crop instance.
   *
   * @return \Drupal\crop\CropInterface
   *   Crop instance after position is set and saved.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function applyAbsoluteToCrop(array $absolute, CropInterface $crop): CropInterface {
    $crop->setPosition($absolute['x'], $absolute['y']);
    $crop->save();
    return $crop;
  }

  /**
   * Converts absolute pixels to relative (%) in the Embed side's clamped space.
   *
   * See relativeToAbsoluteEmbed() for why this differs from the file-crop
   * variant.
   *
   * @param int $x
   *   Relative x position.
   * @param int $y
   *   Relative y position.
   * @param float $width
   *   Image width.
   * @param float $height
   *   Image height.
   *
   * @return int[]
   *   Array with 'x' and 'y' keys where values are relative position values.
   */
  public function absoluteToRelativeEmbed(int $x, int $y, float $width, float $height): array {
    // Apply the same clamp as relativeToAbsoluteEmbed() so the two invert.
    [$width, $height] = $this->handleLargeImages($width, $height);

    return [
      'x' => $width ? (int) round($x / $width * 100) : 0,
      'y' => $height ? (int) round($y / $height * 100) : 0,
    ];
  }

  /**
   * Calculates absolute coordinates of position and updates crop instance.
   *
   * @param int $x
   *   Relative x position.
   * @param int $y
   *   Relative y position.
   * @param float $width
   *   Image width.
   * @param float $height
   *   Image height.
   * @param \Drupal\crop\CropInterface $crop
   *   Crop instance.
   *
   * @return \Drupal\crop\CropInterface
   *   Crop instance after position is set and saved.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   *
   * @deprecated in acquia_dam:1.1.19 and is removed from acquia_dam:2.0.0. Use
   *   ImageStyleHelper::applyAbsoluteToCrop() together with
   *   ImageStyleHelper::relativeToAbsoluteEmbed() instead.
   * @see https://www.drupal.org/project/acquia_dam/issues/3620012
   */
  public function relativeToAbsolute(int $x, int $y, float $width, float $height, CropInterface $crop): CropInterface {
    @trigger_error('ImageStyleHelper::relativeToAbsolute() is deprecated in acquia_dam:1.1.19 and is removed from acquia_dam:2.0.0. Use ImageStyleHelper::applyAbsoluteToCrop() together with ImageStyleHelper::relativeToAbsoluteEmbed() instead. See https://www.drupal.org/project/acquia_dam/issues/3620012', E_USER_DEPRECATED);
    return $this->applyAbsoluteToCrop(
      $this->relativeToAbsoluteEmbed($x, $y, $width, $height),
      $crop
    );
  }

  /**
   * Calculates relative coordinates of a position.
   *
   * @param int $x
   *   Absolute x position.
   * @param int $y
   *   Absolute y position.
   * @param float $width
   *   Image width.
   * @param float $height
   *   Image height.
   *
   * @return int[]
   *   Array with 'x' and 'y' keys where values are relative position values.
   *
   * @deprecated in acquia_dam:1.1.19 and is removed from acquia_dam:2.0.0. Use
   *   ImageStyleHelper::absoluteToRelativeEmbed() instead.
   * @see https://www.drupal.org/project/acquia_dam/issues/3620012
   */
  public function absoluteToRelative(int $x, int $y, float $width, float $height): array {
    @trigger_error('ImageStyleHelper::absoluteToRelative() is deprecated in acquia_dam:1.1.19 and is removed from acquia_dam:2.0.0. Use ImageStyleHelper::absoluteToRelativeEmbed() instead. See https://www.drupal.org/project/acquia_dam/issues/3620012', E_USER_DEPRECATED);
    return $this->absoluteToRelativeEmbed($x, $y, $width, $height);
  }

  /**
   * Converts relative (%) to absolute pixels in true, unclamped space.
   *
   * File crops are rendered by focal_point directly, which applies no 2048px
   * cap, so their positions must use the image's true dimensions. Do not use
   * the Embed variants here; they would silently clamp.
   *
   * @param int $x
   *   Relative x position.
   * @param int $y
   *   Relative y position.
   * @param float $width
   *   True image width.
   * @param float $height
   *   True image height.
   *
   * @return int[]
   *   Array with 'x' and 'y' keys where values are absolute pixel positions.
   */
  public function relativeToAbsoluteFile(int $x, int $y, float $width, float $height): array {
    return [
      'x' => (int) round($x / 100.0 * $width),
      'y' => (int) round($y / 100.0 * $height),
    ];
  }

  /**
   * Converts absolute pixels to relative (%) in true, unclamped space.
   *
   * See relativeToAbsoluteFile() for why this differs from the embed-crop
   * variant.
   *
   * @param int $x
   *   Absolute x position, in true pixels.
   * @param int $y
   *   Absolute y position, in true pixels.
   * @param float $width
   *   True image width.
   * @param float $height
   *   True image height.
   *
   * @return int[]
   *   Array with 'x' and 'y' keys where values are relative position values.
   */
  public function absoluteToRelativeFile(int $x, int $y, float $width, float $height): array {
    return [
      'x' => $width ? (int) round($x / $width * 100) : 0,
      'y' => $height ? (int) round($y / $height * 100) : 0,
    ];
  }

  /**
   * Recalculate crop position if image width or height is bigger than 2048.
   *
   * @param float $width
   *   Original width.
   * @param float $height
   *   Original height.
   *
   * @return int[]
   *   Rescaled image width and height.
   */
  public function handleLargeImages(float $width, float $height): array {
    if ($width > 2048 || $height > 2048) {
      if ($width > $height) {
        return [2048, intval(2048 / $width * $height)];
      }

      return [intval(2048 / $height * $width), 2048];
    }

    return [(int) $width, (int) $height];
  }

  /**
   * Returns the crop type used by the focal point effect of a style.
   *
   * Detects every effect plugin provided by focal_point (focal_point_crop,
   * focal_point_scale_and_crop, focal_point_crop_by_width and any future
   * subclass), mirroring the detection in focal_point's own
   * FocalPointPreviewController::getFocalPointImageStyles(). Plain crop module
   * effects are intentionally not matched.
   *
   * @param string $image_style
   *   Image style id.
   *
   * @return string
   *   The crop_type configured on the effect, or an empty string when the
   *   style does not exist or has no focal point effect.
   */
  public function getCropTypeOfFocalPointEffect(string $image_style): string {
    if (!$this->moduleHandler->moduleExists('focal_point')) {
      return '';
    }

    $image_style = ImageStyle::load($image_style);
    if (!$image_style) {
      return '';
    }

    foreach ($image_style->getEffects() as $effect) {
      if (is_subclass_of($effect, FocalPointEffectBase::class)) {
        $config = $effect->getConfiguration();
        return $config['data']['crop_type'] ?? '';
      }
    }

    return '';
  }

  /**
   * Returns the default focal point position from focal_point settings.
   *
   * @return string
   *   Default position in "x,y" form.
   */
  public function getDefaultPosition(): string {
    return $this->acquiaDamSettings->get('focal_point.settings')->get('default_value') ?: '50,50';
  }

  /**
   * Build uri for crop entity.
   *
   * @param string $asset_id
   *   Asset id.
   * @param string $version_id
   *   Version id.
   * @param string $image_style
   *   Image style id.
   *
   * @return string
   *   Asset uri.
   */
  public function buildUriForCrop(string $asset_id, string $version_id, string $image_style) {
    $image_style = ImageStyle::load($image_style);
    if (!$image_style) {
      return '';
    }

    $uri = "acquia-dam://$asset_id/$version_id.png";
    return $image_style->buildUri($uri);
  }

}
