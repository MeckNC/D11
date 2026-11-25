<?php

namespace Drupal\acquia_dam_integration_links\AssetDetector;

/**
 * Reads media entity uuids out of '<drupal-media>' CKEditor embed tags.
 *
 * Shared by detectors that scan raw markup/JSON for embedded media rather
 * than following a typed entity reference field.
 */
trait MediaEmbedExtractionTrait {

  /**
   * Regex matching CKEditor media embed tags.
   *
   * @var string
   */
  protected $mediaEmbedRegex = '/<drupal-media\b[^>]*>/i';

  /**
   * Regex reading the entity uuid from a media embed tag.
   *
   * Quotes may be escaped in the surrounding markup/JSON, so any
   * non-alphanumeric characters are skipped between '=' and the value.
   *
   * @var string
   */
  protected $mediaEmbedUuidRegex = '/\bdata-entity-uuid\s*=\s*[^a-z0-9]*([a-z0-9-]{36})/i';

  /**
   * Regex asserting a media embed tag points at a media entity.
   *
   * @var string
   */
  protected $mediaEmbedTypeRegex = '/\bdata-entity-type\s*=\s*[^a-z0-9]*media/i';

  /**
   * Reads the media entity uuid from a media embed tag.
   *
   * @param string $tag
   *   A single '<drupal-media ...>' opening tag.
   *
   * @return string|null
   *   Referenced media uuid, or NULL when the tag is not a media embed.
   */
  protected function extractEmbedUuid(string $tag): ?string {
    if (!preg_match($this->mediaEmbedTypeRegex, $tag)) {
      return NULL;
    }

    if (!preg_match($this->mediaEmbedUuidRegex, $tag, $matches)) {
      return NULL;
    }

    return $matches[1];
  }

}
