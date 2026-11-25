<?php

declare(strict_types=1);

namespace Drupal\acquia_dam;

use Drupal\acquia_dam\Plugin\media\Source\Asset;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\media\MediaTypeInterface;

/**
 * Media type resolver for assets.
 */
final class MediaTypeResolver {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  private $entityTypeManager;

  /**
   * Constructs a new MediaTypeResolver object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager) {
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * Resolves the media type for an asset.
   *
   * @param array $asset
   *   The asset data.
   * @param array $bundles
   *   The media type list.
   *
   * @return \Drupal\media\MediaTypeInterface|null
   *   The media type, or NULL if one cannot be resolved.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  public function resolve(array $asset, array $bundles = []): ?MediaTypeInterface {
    $result = NULL;

    if (!isset($asset['file_properties'])) {
      return $result;
    }
    $mapping = [
      'ft' => 'format_type',
      'ff' => 'format',
    ];

    // 1. Run a simple mapping logic based on media source plugin definitions.
    foreach ($this->getDamMediaTypes() as $media_type) {
      $source = $media_type->getSource();
      $definition = $source->getPluginDefinition();
      $property_name = $mapping[$definition['asset_search_key']] ?? $definition['asset_search_key'];

      // Look for property in both file_properties and metadata.
      $property_value = $asset['file_properties'][$property_name] ?? $asset['metadata']['fields'][$property_name] ?? '';
      if (is_array($property_value)) {
        $property_value = reset($property_value);
      }

      // Compare the data type the actual source plugin can handle vs. the type
      // of the current asset in question.
      if ($definition['asset_search_value'] === $property_value && (empty($bundles) || in_array($media_type->id(), $bundles))) {
        $result = $media_type;
        break;
      }
    }

    // 2. Refine the decision based on the conceptual difference between Widen
    // and Drupal. Widen considers, for example, '.svg/.tiff/.ai' files as an
    // image, so a media item of type 'Image' would be created. With on-site
    // storing enabled, reference to the locally saved asset file would be
    // stored in an 'Image' field. In this case, Drupal is unable to apply
    // image styles on such files when rendering the field. Therefore override
    // here the media type based on what an 'Image' field can render.
    if ($result instanceof MediaTypeInterface
      && $this->isImageMediaType($result)) {
      $media_type_config = $result->get('source_configuration');

      if (isset($media_type_config['download_assets']) && $media_type_config['download_assets']) {
        $filename = $result->getSource()->getValidFilename($asset);
        $file_extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        $accepted_file_extensions = $media_type_config['file_extensions'] ?? '';
        // If there are no file extensions explicitly configured for
        // the media type, then we should not override the media type to
        // generic since the image media type is still valid for the asset even
        // if it has an uncommon file extension.
        if (empty($accepted_file_extensions)) {
          return $result;
        }

        // Define the values to search for in an array.
        $search = [", ", ","];
        // Define the replacement value (a single space)
        $replace = " ";
        // Normalise entries so that they match the lower-case, dot-less
        // extension derived from pathinfo() below.
        $accepted_file_extensions = array_map(
          static function (string $extension): string {
            return ltrim(strtolower(trim($extension)), '.');
          },
          explode(' ', str_replace($search, $replace, $accepted_file_extensions))
        );
        if (!in_array($file_extension, $accepted_file_extensions)) {
          // Rely on the generic fallback at the end.
          $result = NULL;
        }
      }
    }

    // 3. Finally, if none of the media types with Asset source plugin can be
    // matched to the asset, then the media type with 'Acquia DAM: Generic'
    // source plugin will be used if exists.
    if (!$result) {
      // Fallback to the media type with 'Acquia DAM: Generic'
      // source plugin as a last resort.
      $generic_types = $this->entityTypeManager->getStorage('media_type')->loadByProperties(['source' => 'acquia_dam_asset:generic']);
      // If there are multiple media types with the generic source plugin,
      // then the first one will be used.
      $result = $generic_types ? reset($generic_types) : NULL;
    }

    return $result;
  }

  /**
   * Checks whether a media type is backed by the Image asset source plugin.
   *
   * Media type IDs are customer-defined, so the Image source plugin is
   * identified by its derivative plugin ID rather than by a hardcoded bundle
   * ID.
   *
   * @param \Drupal\media\MediaTypeInterface|null $media_type
   *   The media type to check, or NULL if it could not be loaded.
   *
   * @return bool
   *   TRUE if the media type uses the Image asset source plugin.
   */
  public function isImageMediaType(?MediaTypeInterface $media_type): bool {
    if (!$media_type instanceof MediaTypeInterface) {
      return FALSE;
    }
    $source = $media_type->getSource();

    return $source instanceof Asset && $source->getDerivativeId() === 'image';
  }

  /**
   * Gets media types with Asset source plugin.
   *
   * @param string|null $media_type_filter
   *   Optional media type ID to narrow the result to. If the given ID is not
   *   a DAM-backed media type, the filter is ignored and all DAM media types
   *   are returned.
   *
   * @return \Drupal\media\MediaTypeInterface[]
   *   The media types, keyed by media type ID.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   *
   * @phpstan-return array<string, \Drupal\media\MediaTypeInterface>
   */
  public function getDamMediaTypes(?string $media_type_filter = NULL): array {
    // Deliberately uncached here: entity storage already maintains its own
    // static cache for loadMultiple() and correctly invalidates it when a
    // media type is saved, so an extra cache layer on top would risk
    // returning stale results within the same request (e.g. right after a
    // new DAM-backed media type is created).
    $media_type_storage = $this->entityTypeManager->getStorage('media_type');
    $media_types = array_filter($media_type_storage->loadMultiple(), static function (MediaTypeInterface $media_type) {
      return $media_type->getSource() instanceof Asset;
    });

    return $media_type_filter && isset($media_types[$media_type_filter])
      ? [$media_type_filter => $media_types[$media_type_filter]]
      : $media_types;
  }

  /**
   * Gets the IDs of DAM-backed media types.
   *
   * @param string|null $media_type_filter
   *   Optional media type ID to narrow the result to. If the given ID is not
   *   a DAM-backed media type, the filter is ignored and all DAM media type
   *   IDs are returned.
   *
   * @return string[]
   *   The DAM-backed media type IDs.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  public function getDamMediaTypeIds(?string $media_type_filter = NULL): array {
    return array_keys($this->getDamMediaTypes($media_type_filter));
  }

}
