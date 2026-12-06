<?php

declare(strict_types=1);

namespace Drupal\responsive_youtube;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use GuzzleHttp\ClientInterface;

/**
 * Fetches YouTube thumbnails on the server and keeps them in public files.
 *
 * Visitors then load the poster from this site, so nothing is requested from
 * Google until they press Play. A failed fetch is remembered for six hours so
 * pages never wait on i.ytimg.com repeatedly; the facade shows a neutral
 * placeholder meanwhile.
 */
class ThumbnailCache {

  /**
   * Directory for cached posters.
   */
  public const DIRECTORY = 'public://responsive_youtube';

  /**
   * Largest thumbnail accepted, in bytes.
   */
  private const MAX_BYTES = 2097152;

  /**
   * Seconds to wait before retrying a failed fetch.
   */
  public const RETRY_AFTER = 21600;

  public function __construct(
    protected ClientInterface $httpClient,
    protected FileSystemInterface $fileSystem,
    protected FileUrlGeneratorInterface $fileUrlGenerator,
    protected CacheBackendInterface $cache,
    protected LoggerChannelFactoryInterface $loggerFactory,
  ) {}

  /**
   * The public:// URI of a video's cached poster.
   */
  public function uri(string $id): string {
    // The hash suffix keeps IDs that differ only in letter case apart on
    // case-insensitive file systems.
    return self::DIRECTORY . '/' . $id . '-' . substr(hash('sha256', $id), 0, 8) . '.jpg';
  }

  /**
   * Returns the cached poster, fetching it first if allowed.
   *
   * @param string $id
   *   A validated 11-character video ID.
   * @param bool $fetch
   *   Whether to download the thumbnail when it is not cached yet.
   *
   * @return array{url: string, width: int, height: int}|null
   *   Root-relative URL and size, or NULL if there is no poster.
   */
  public function get(string $id, bool $fetch = TRUE): ?array {
    if (!preg_match(YouTubeUrl::ID_PATTERN, $id)) {
      return NULL;
    }
    $uri = $this->uri($id);
    if (!file_exists($uri) && $fetch) {
      $this->fetch($id);
    }
    if (!file_exists($uri)) {
      return NULL;
    }
    $size = @getimagesize($uri);
    if (!$size) {
      return NULL;
    }
    return [
      'url' => $this->fileUrlGenerator->generateString($uri),
      'width' => (int) $size[0],
      'height' => (int) $size[1],
    ];
  }

  /**
   * Downloads the best available thumbnail. Returns TRUE on success.
   */
  public function fetch(string $id): bool {
    if (!preg_match(YouTubeUrl::ID_PATTERN, $id)) {
      return FALSE;
    }
    $cid = 'responsive_youtube:thumbnail_failed:' . $id;
    if ($this->cache->get($cid)) {
      return FALSE;
    }
    foreach (['maxresdefault', 'hqdefault'] as $name) {
      try {
        $response = $this->httpClient->request('GET', 'https://i.ytimg.com/vi/' . $id . '/' . $name . '.jpg', [
          'timeout' => 5,
          'connect_timeout' => 3,
          'http_errors' => FALSE,
          'allow_redirects' => FALSE,
          'headers' => ['Accept' => 'image/jpeg'],
        ]);
      }
      catch (\Throwable $e) {
        $this->loggerFactory->get('responsive_youtube')->notice('Could not fetch the thumbnail for YouTube video @id: @message', [
          '@id' => $id,
          '@message' => $e->getMessage(),
        ]);
        break;
      }
      if ($response->getStatusCode() !== 200) {
        continue;
      }
      $data = (string) $response->getBody();
      $info = strlen($data) <= self::MAX_BYTES ? @getimagesizefromstring($data) : FALSE;
      // Only real JPEGs, and not YouTube's 120x90 "no thumbnail" image.
      if (!$info || $info[2] !== IMAGETYPE_JPEG || $info[0] < 200) {
        continue;
      }
      $directory = self::DIRECTORY;
      if (!$this->fileSystem->prepareDirectory($directory, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS)) {
        break;
      }
      try {
        $this->fileSystem->saveData($data, $this->uri($id), FileExists::Replace);
        return TRUE;
      }
      catch (\Throwable $e) {
        $this->loggerFactory->get('responsive_youtube')->error('Could not save the thumbnail for YouTube video @id: @message', [
          '@id' => $id,
          '@message' => $e->getMessage(),
        ]);
        break;
      }
    }
    $this->cache->set($cid, TRUE, time() + self::RETRY_AFTER);
    return FALSE;
  }

  /**
   * Whether a stored video title is a generic placeholder, not a real title.
   *
   * Migrated embeds carry YouTube's own iframe title "YouTube video player"
   * (#408), which names nothing for a screen reader.
   */
  public static function isGenericTitle(string $title): bool {
    return (bool) preg_match('/^\s*(?:youtube(?:\s+video)?(?:\s+player)?|video(?:\s+player)?|embedded\s+video|untitled)\s*$/i', $title);
  }

  /**
   * The video's real title from YouTube's oEmbed endpoint, cached.
   *
   * @return string|null
   *   The title, or NULL when YouTube did not give one (retried later).
   */
  public function title(string $id): ?string {
    if (!preg_match(YouTubeUrl::ID_PATTERN, $id)) {
      return NULL;
    }
    $cid = 'responsive_youtube:title:' . $id;
    if ($hit = $this->cache->get($cid)) {
      return $hit->data ?: NULL;
    }
    $title = '';
    try {
      $response = $this->httpClient->request('GET', 'https://www.youtube.com/oembed', [
        'query' => ['url' => 'https://www.youtube.com/watch?v=' . $id, 'format' => 'json'],
        'timeout' => 5,
        'connect_timeout' => 3,
        'http_errors' => FALSE,
        'allow_redirects' => FALSE,
        'headers' => ['Accept' => 'application/json'],
      ]);
      if ($response->getStatusCode() === 200) {
        $data = json_decode(substr((string) $response->getBody(), 0, 65536), TRUE);
        $title = is_array($data) && is_string($data['title'] ?? NULL) ? trim(mb_substr(strip_tags($data['title']), 0, 255)) : '';
      }
    }
    catch (\Throwable $e) {
      $this->loggerFactory->get('responsive_youtube')->notice('Could not fetch the title for YouTube video @id: @message', [
        '@id' => $id,
        '@message' => $e->getMessage(),
      ]);
    }
    // A found title for a week; a miss is retried after RETRY_AFTER.
    $this->cache->set($cid, $title, time() + ($title !== '' ? 604800 : self::RETRY_AFTER));
    return $title !== '' ? $title : NULL;
  }

}
