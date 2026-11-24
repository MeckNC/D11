<?php

declare(strict_types=1);

namespace Drupal\acquia_dam_test\Plugin\media\acquia_dam;

use Drupal\acquia_dam\Plugin\media\acquia_dam\MediaSourceTypeBase;
use Drupal\acquia_dam\Plugin\media\acquia_dam\MediaSourceTypeInterface;

/**
 * Test Media Source Type with metadata search key.
 *
 * @AssetMediaSource(
 *   id = "metadataassettestmediasource",
 *   label = @Translation("Acquia DAM: Metadata Test Source"),
 *   default_thumbnail_filename = "generic.png",
 *   asset_search_key = "assettype",
 *   asset_search_value = "my value",
 * )
 */
final class MetadataAssetTestMediaSource extends MediaSourceTypeBase implements MediaSourceTypeInterface {}
