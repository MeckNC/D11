<?php

declare(strict_types=1);

namespace Drupal\acquia_dam\Drush\Commands;

use Drupal\acquia_dam\Entity\ManagedImageField;
use Drupal\acquia_dam\Entity\MediaSourceField;
use Drupal\acquia_dam\ImageStyleHelper;
use Drupal\acquia_dam\MediaTypeResolver;
use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\ContentEntityStorageInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\crop\Entity\Crop;
use Drupal\media\MediaInterface;
use Drush\Attributes as CLI;
use Drush\Commands\DrushCommands;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Syncs Acquia DAM image media focal points onto their Embed styles.
 */
final class FocalPointUpdateDrushCommands extends DrushCommands {

  use StringTranslationTrait;

  /**
   * Upper bound of the --batch-size option.
   */
  private const MAX_BATCH_SIZE = 200;

  /**
   * Crop type used when focal_point.settings does not define one.
   */
  private const DEFAULT_CROP_TYPE = 'focal_point';

  /**
   * Constructs a new FocalPointUpdateDrushCommands object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory.
   * @param \Drupal\acquia_dam\MediaTypeResolver $mediaTypeResolver
   *   The Acquia DAM media type resolver.
   * @param \Drupal\acquia_dam\ImageStyleHelper $imageStyleHelper
   *   The Acquia DAM image style helper.
   * @param \Drupal\Core\Cache\CacheTagsInvalidatorInterface $cacheTagsInvalidator
   *   The cache tags invalidator.
   */
  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly ConfigFactoryInterface $configFactory,
    private readonly MediaTypeResolver $mediaTypeResolver,
    private readonly ImageStyleHelper $imageStyleHelper,
    private readonly CacheTagsInvalidatorInterface $cacheTagsInvalidator,
  ) {
    parent::__construct();
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('config.factory'),
      $container->get('acquia_dam.media_type_resolver'),
      $container->get('acquia_dam.image_style_support'),
      $container->get('cache_tags.invalidator'),
    );
  }

  /**
   * Syncs the Download and sync focal point onto Acquia DAM Embed styles.
   *
   * For each image media that has a file (Download and sync) focal point, the
   * focal point is written into the Embed image style crops and those style
   * derivatives are flushed. Items whose Embed crops already match the file
   * focal point are skipped, so re-runs are cheap; pass --resave-all to force
   * a re-flush of the already-matching styles. Items without a file focal
   * point are skipped. The command exits non-zero when any media item fails.
   *
   * @param array $options
   *   The command options.
   */
  #[CLI\Command(name: 'acquia-dam:update-media-focal-point', aliases: ['ad:umfp'])]
  #[CLI\Option(name: 'limit', description: 'Maximum number of media items to process. 0 means no limit.')]
  #[CLI\Option(name: 'offset', description: 'Number of media items to skip before processing.')]
  #[CLI\Option(name: 'media-type', description: 'Restrict processing to one Acquia DAM image media type.')]
  #[CLI\Option(name: 'media-id', description: 'Restrict processing to these media entity IDs, comma separated (e.g. 44,45,46).')]
  #[CLI\Option(name: 'resave-all', description: 'Force a re-flush of every focal point Embed style, even when already in sync.')]
  #[CLI\Option(name: 'batch-size', description: 'Media items loaded per batch, 1 to 200 (default 50).')]
  #[CLI\Help(description: "Writes each image media's Download and sync (file) focal point into its Embed image style crops and flushes those derivatives, so both delivery modes render the same focal point. Items whose Embed crops already match the file focal point are skipped (cheap re-runs); pass --resave-all to force a re-flush of the matching styles. Items without a file focal point are skipped. Requires the focal_point module and at least one image style using a focal point effect. Exits non-zero when any media item fails. Examples: drush acquia-dam:update-media-focal-point | drush acquia-dam:update-media-focal-point --limit=200 --offset=200 | drush acquia-dam:update-media-focal-point --media-type=acquia_dam_image_asset | drush acquia-dam:update-media-focal-point --media-id=123,124 | drush acquia-dam:update-media-focal-point --resave-all")]
  public function updateFocalPointMedia(
    array $options = [
      'limit' => 0,
      'offset' => 0,
      'media-type' => NULL,
      'media-id' => NULL,
      'resave-all' => FALSE,
      'batch-size' => 50,
    ],
  ): void {
    // An image style carrying a focal_point effect is the gate for everything
    // else: without one there is no focal point pipeline to rebuild.
    $focal_point_styles = $this->getFocalPointStyles();
    if (!$focal_point_styles) {
      $this->io()->warning((string) $this->t('No image style uses a focal point effect. Enable focal_point and add a focal point effect to an image style.'));
      return;
    }

    // A --media-type filter must name a real DAM-backed media type. The
    // resolver silently ignores an unknown filter and returns every DAM type,
    // so validate up front and stop instead of processing the wrong set.
    $media_type_filter = $options['media-type'] ?: NULL;
    $dam_bundles = $this->mediaTypeResolver->getDamMediaTypeIds();
    if ($media_type_filter !== NULL && !in_array($media_type_filter, $dam_bundles, TRUE)) {
      $this->io()->warning((string) $this->t('@media_type is not an Acquia DAM-backed media type. Nothing to process.', [
        '@media_type' => $media_type_filter,
      ]));
      return;
    }

    // Keep only DAM media types rendered with a focal point style, which also
    // limits this to the image media types.
    if ($media_type_filter !== NULL) {
      $dam_bundles = [$media_type_filter];
    }
    $bundles = array_filter(
      $dam_bundles,
      fn (string $bundle): bool => $this->isDisplayedWithFocalPointStyle($bundle, $focal_point_styles),
    );

    // Sites that keep the shipped default embed styles (original, link_text,
    // remote_streaming, remotely_referenced_thumbnail_image) have no display
    // resolving to a single focal point image style. Fall back to the focal
    // point styles the site allows, the same fallback the focal point form
    // alter uses. Media items without the image field are skipped below.
    if (!$bundles && $this->hasAllowedFocalPointStyles($focal_point_styles)) {
      $this->io()->note((string) $this->t('No view display resolves to a single focal point image style; falling back to the site allowed focal point image styles.'));
      $bundles = $dam_bundles;
    }

    if (!$bundles) {
      $this->io()->warning((string) $this->t('No Acquia DAM image media type is displayed with a focal point image style. Nothing to process.'));
      return;
    }

    $media_storage = $this->entityTypeManager->getStorage('media');
    // Narrow to a single media entity when requested. The token is validated
    // rather than cast, so "abc" or "0" fails loudly instead of silently
    // becoming mid=0 and reporting success with nothing processed. A comma
    // separated list is accepted, e.g. --media-id=44,45,46.
    $media_ids = NULL;
    if ($options['media-id'] !== NULL && $options['media-id'] !== '') {
      $tokens = array_map('trim', explode(',', (string) $options['media-id']));
      $media_ids = [];
      foreach ($tokens as $token) {
        if (!ctype_digit($token) || (int) $token < 1) {
          throw new \InvalidArgumentException("The --media-id option must be a comma separated list of positive integers, got '$token'.");
        }
        $media_ids[] = (int) $token;
      }
      $media_ids = array_values(array_unique($media_ids));
    }

    $query = $media_storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('bundle', $bundles, 'IN')
      ->exists(ManagedImageField::MANAGED_IMAGE_FIELD_NAME)
      ->sort('mid');

    $limit = (int) $options['limit'];
    $offset = (int) $options['offset'];
    if ($media_ids !== NULL) {
      $query->condition('mid', $media_ids, 'IN');
      if ($limit > 0 || $offset > 0) {
        $this->io()->warning('Ignoring --limit and --offset because --media-id is set.');
      }
    }
    elseif ($limit > 0 || $offset > 0) {
      $query->range($offset, $limit ?: NULL);
    }

    $ids = $query->execute();
    if (!$ids) {
      $this->io()->warning((string) $this->t('No media items found to process.'));
      return;
    }

    $resave_all = filter_var($options['resave-all'], FILTER_VALIDATE_BOOLEAN);
    $crop_type = (string) ($this->configFactory->get('focal_point.settings')->get('crop_type') ?: self::DEFAULT_CROP_TYPE);
    $batch_size = (int) $options['batch-size'];
    $batch_size = min($batch_size <= 0 ? 50 : $batch_size, self::MAX_BATCH_SIZE);
    $counts = ['saved' => 0, 'no_focal_point' => 0, 'in_sync' => 0, 'unresolved' => 0, 'errors' => 0];
    // Cache tags of media whose embed crops changed, invalidated in one call
    // below so nodes show the new focal point without a full cache rebuild.
    $tags_to_invalidate = [];
    // Asset IDs already refreshed, so media sharing one asset does not each
    // force a live Acquia DAM (Widen) metadata request. FALSE marks an asset
    // whose dimensions stayed unresolved, so the cohort is reported, not
    // hidden.
    $refreshed_assets = [];

    $this->io()->progressStart(count($ids));
    foreach (array_chunk($ids, $batch_size) as $chunk) {
      foreach ($media_storage->loadMultiple($chunk) as $media) {
        try {
          $file = $media->get(ManagedImageField::MANAGED_IMAGE_FIELD_NAME)->entity;
          // Skip media with no file focal point crop; nothing to mirror.
          if (!$file || !Crop::cropExists($file->getFileUri(), $crop_type)) {
            $counts['no_focal_point']++;
          }
          else {
            // Refresh a stale/empty image_properties cache (common on migrated
            // media) so the mirror does not silently skip. Deduplicated per
            // asset so a shared asset is fetched once, not once per media.
            // getImageDimensions() is resolved once: after an invalidation a
            // repeat call can trigger another refetch.
            $asset_id = (string) $media->get(MediaSourceField::SOURCE_FIELD_NAME)->asset_id;
            $dimensions = $this->imageStyleHelper->getImageDimensions($media);
            if ($dimensions === NULL && !array_key_exists($asset_id, $refreshed_assets)) {
              $media = $this->ensureImageDimensions($media, $media_storage);
              $dimensions = $this->imageStyleHelper->getImageDimensions($media);
              $refreshed_assets[$asset_id] = $dimensions !== NULL;
            }

            if ($dimensions === NULL) {
              // Asset metadata could not be resolved; counted separately so a
              // shared-asset cohort is visible rather than silently skipped.
              $counts['unresolved']++;
            }
            // Mirror onto the Embed styles and flush; skips when already in
            // sync unless --resave-all forces a re-flush. No media save needed.
            elseif ($this->imageStyleHelper->mirrorSyncFocalPointOntoEmbed($media, $resave_all)) {
              $counts['saved']++;
              foreach ($media->getCacheTags() as $tag) {
                $tags_to_invalidate[$tag] = TRUE;
              }
            }
            else {
              $counts['in_sync']++;
            }
          }
        }
        catch (\Throwable $e) {
          $counts['errors']++;
          $this->logger()->error($this->t('Failed to sync focal point for media @id: @message', [
            '@id' => $media->id(),
            '@message' => $e->getMessage(),
          ]));
        }
        $this->io()->progressAdvance();
      }
      $media_storage->resetCache($chunk);
    }
    $this->io()->progressFinish();

    if ($tags_to_invalidate) {
      $this->cacheTagsInvalidator->invalidateTags(array_keys($tags_to_invalidate));
    }

    if ($counts['unresolved'] > 0) {
      $this->io()->warning((string) $this->t('@count media items were skipped because their DAM asset dimensions could not be resolved. Re-run once the asset metadata is available.', [
        '@count' => $counts['unresolved'],
      ]));
    }

    $this->io()->table([
      (string) $this->t('Result'),
      (string) $this->t('Media items'),
    ], [
      [
        $resave_all
          ? (string) $this->t('Synced or force-flushed')
          : (string) $this->t('Synced focal point'),
        $counts['saved'],
      ],
      [(string) $this->t('Skipped, no focal point'), $counts['no_focal_point']],
      [(string) $this->t('Skipped, already in sync'), $counts['in_sync']],
      [(string) $this->t('Skipped, dimensions unresolved'), $counts['unresolved']],
      [(string) $this->t('Errors'), $counts['errors']],
    ]);

    // Print the table first, then fail on errors for CI and scripts.
    if ($counts['errors'] > 0) {
      throw new \RuntimeException($counts['errors'] . ' media items could not be synced. See the log for details.');
    }
  }

  /**
   * Refreshes a media's DAM asset cache when its image dimensions are missing.
   *
   * The mirror needs the source width and height; migrated media often have an
   * empty image_properties cached, so bust the asset cache and reload.
   *
   * @param \Drupal\media\MediaInterface $media
   *   The media entity to check.
   * @param \Drupal\Core\Entity\ContentEntityStorageInterface $media_storage
   *   The media storage, used to reload the entity after a cache refresh.
   *
   * @return \Drupal\media\MediaInterface
   *   The same media, or a freshly reloaded copy when a refresh was performed.
   */
  private function ensureImageDimensions(MediaInterface $media, ContentEntityStorageInterface $media_storage): MediaInterface {
    if ($this->imageStyleHelper->getImageDimensions($media) !== NULL) {
      return $media;
    }

    $asset_id = (string) $media->get(MediaSourceField::SOURCE_FIELD_NAME)->asset_id;
    if ($asset_id === '') {
      return $media;
    }

    // Bust the stale asset response and reload so the source re-fetches it.
    $this->cacheTagsInvalidator->invalidateTags(['acquia-dam-asset:' . $asset_id]);
    $media_storage->resetCache([$media->id()]);
    return $media_storage->load($media->id()) ?: $media;
  }

  /**
   * Checks whether a site allowed image style carries a focal point effect.
   *
   * @param array $focal_point_styles
   *   The focal point image styles keyed by ID.
   *
   * @return bool
   *   TRUE when at least one allowed image style is a focal point style.
   */
  private function hasAllowedFocalPointStyles(array $focal_point_styles): bool {
    foreach ($this->imageStyleHelper->getAllowedImageStyles() as $image_style) {
      if (isset($focal_point_styles[$image_style->id()])) {
        return TRUE;
      }
    }

    return FALSE;
  }

  /**
   * Returns the image styles that use an effect provided by focal_point.
   *
   * @return array
   *   Image style IDs keyed by ID.
   */
  private function getFocalPointStyles(): array {
    $styles = [];

    foreach ($this->entityTypeManager->getStorage('image_style')->loadMultiple() as $style_id => $style) {
      foreach ($style->getEffects() as $effect) {
        if (($effect->getPluginDefinition()['provider'] ?? '') === 'focal_point') {
          $styles[$style_id] = TRUE;
          break;
        }
      }
    }

    return $styles;
  }

  /**
   * Checks whether a media type is rendered with a focal point image style.
   *
   * Handles the embed code formatter (settings.embed_style) and the image
   * formatter (settings.image_style) on any displayed media field.
   *
   * @param string $bundle
   *   The media type ID.
   * @param array $focal_point_styles
   *   The focal point image styles keyed by ID.
   *
   * @return bool
   *   TRUE when any view display of the bundle uses a focal point style.
   */
  private function isDisplayedWithFocalPointStyle(string $bundle, array $focal_point_styles): bool {
    $prefix = 'core.entity_view_display.media.' . $bundle . '.';

    foreach ($this->configFactory->listAll($prefix) as $name) {
      $component = $this->configFactory->get($name)->get('content');

      if (!is_array($component)) {
        continue;
      }

      foreach ($component as $settings) {
        $style_id = match ($settings['type'] ?? '') {
          'image' => $settings['settings']['image_style'] ?? '',
          default => $settings['settings']['embed_style'] ?? '',
        };

        if ($style_id && isset($focal_point_styles[$style_id])) {
          return TRUE;
        }
      }
    }

    return FALSE;
  }

}
