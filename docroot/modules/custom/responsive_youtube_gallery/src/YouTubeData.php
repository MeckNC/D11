<?php

declare(strict_types=1);

namespace Drupal\responsive_youtube_gallery;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Site\Settings;
use Drupal\Core\State\StateInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\StringTranslation\TranslationInterface;
use Drupal\meck_keys\KeyStore;
use GuzzleHttp\ClientInterface;
use Psr\Log\LoggerInterface;

/**
 * Reads public video and playlist details from the YouTube Data API v3.
 *
 * Server side only: the key is read here and sent to googleapis.com, never
 * to the browser, and never logged. Every answer is cached (per video and
 * per playlist) so visitors never wait for YouTube: videos.list asks for up
 * to 50 IDs per request (1 quota unit), a playlist costs one unit per 50
 * videos plus one for its title. Failures are cached for 15 minutes and
 * logged once; callers then fall back to the 1.3.0 behavior (no length, CC
 * badge from the editor's checkbox only).
 *
 * The key comes from, in order: settings.php
 * ($settings['youtube_gallery_api_key'],
 * $config['responsive_youtube_gallery.settings']['api_key'] or
 * $settings['meck_keys']['responsive_youtube_gallery.api_key']), a Key
 * module key chosen on the settings page, or the key entered on
 * Configuration > Meck Components > Keys and settings (1.7.0; meck_keys
 * store, never exported). A key saved on this module's own page before 1.7.0
 * (State) is still read until update 10106 moves it.
 */
final class YouTubeData {

  use StringTranslationTrait;

  /**
   * API base URL.
   */
  public const API = 'https://www.googleapis.com/youtube/v3/';

  /**
   * Most IDs (or playlist items) per request; the API's own maximum.
   */
  public const BATCH = 50;

  /**
   * Most videos a playlist gallery shows.
   */
  public const MAX_PLAYLIST = 50;

  /**
   * Cache tag on everything read from the API (cleared when the key changes).
   */
  public const CACHE_TAG = 'responsive_youtube_gallery_api';

  /**
   * How long a failed request is remembered before trying again (seconds).
   */
  public const FAILURE_TTL = 900;

  /**
   * Settings.php key that overrides the key saved on the settings page.
   */
  public const SETTINGS_KEY = 'youtube_gallery_api_key';

  /**
   * State key for the key saved on the settings page before 1.7.0.
   */
  public const STATE_KEY = 'responsive_youtube_gallery.api_key';

  /**
   * Meck keys store id (Configuration > Meck Components > Keys and settings).
   */
  public const STORE_ID = 'responsive_youtube_gallery.api_key';

  /**
   * State key for the last "Test key" result.
   */
  public const STATE_TEST = 'responsive_youtube_gallery.api_test';

  /**
   * State: when each playlist is due for a check (for cron).
   */
  public const STATE_DUE = 'responsive_youtube_gallery.playlists_due';

  /**
   * A public video used by "Test key" (YouTube Developers channel).
   */
  public const TEST_VIDEO = 'M7lc1UVf-VE';

  /**
   * Cache ID for the last failed request made with the site's key.
   */
  public const CID_FAILURE = 'responsive_youtube_gallery:last_failure';

  /**
   * Whether a request failed during this page request.
   */
  private bool $failed = FALSE;

  public function __construct(
    private readonly ClientInterface $httpClient,
    private readonly CacheBackendInterface $cache,
    private readonly ConfigFactoryInterface $configFactory,
    private readonly StateInterface $state,
    private readonly ModuleHandlerInterface $moduleHandler,
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly TimeInterface $time,
    private readonly LoggerInterface $logger,
    TranslationInterface $string_translation,
    private readonly CacheTagsInvalidatorInterface $cacheTagsInvalidator,
    private readonly ?KeyStore $keyStore = NULL,
  ) {
    $this->setStringTranslation($string_translation);
  }

  /**
   * Cache lifetime choices for video details (seconds => label).
   *
   * @return array<int, \Drupal\Core\StringTranslation\TranslatableMarkup>
   *   The options.
   */
  public function lifetimeOptions(): array {
    return [
      3600 => $this->t('1 hour'),
      21600 => $this->t('6 hours'),
      86400 => $this->t('1 day'),
    ];
  }

  /**
   * Playlist "Refresh every" choices (seconds => label).
   *
   * @return array<int, \Drupal\Core\StringTranslation\TranslatableMarkup>
   *   The options.
   */
  public function refreshOptions(): array {
    return [
      3600 => $this->t('1 hour'),
      21600 => $this->t('6 hours'),
      86400 => $this->t('1 day'),
      604800 => $this->t('1 week'),
    ];
  }

  /**
   * Where the key comes from and its value.
   *
   * @return array{source: string, key: string, label: string}
   *   Source 'settings' (settings.php), 'key' (Key module), 'site' (entered
   *   on Keys and settings) or '' (none).
   */
  public function keyInfo(): array {
    if ($this->keyStore && $this->keyStore->fromEnvironment(self::STORE_ID)) {
      return ['source' => 'settings', 'key' => (string) $this->keyStore->get(self::STORE_ID), 'label' => ''];
    }
    $value = Settings::get(self::SETTINGS_KEY);
    if (is_string($value) && trim($value) !== '') {
      return ['source' => 'settings', 'key' => trim($value), 'label' => ''];
    }
    // $config['responsive_youtube_gallery.settings']['api_key'] in
    // settings.php (or a secrets file it includes). The key is never saved
    // in the active configuration, so it is never exported.
    $config = $this->configFactory->get('responsive_youtube_gallery.settings');
    $value = $config->get('api_key');
    if (is_string($value) && trim($value) !== '') {
      return ['source' => 'settings', 'key' => trim($value), 'label' => ''];
    }
    $key_id = (string) ($config->get('key_id') ?? '');
    if ($key_id !== '' && $this->moduleHandler->moduleExists('key') && $this->entityTypeManager->hasDefinition('key')) {
      try {
        /** @var \Drupal\key\KeyInterface|null $key */
        $key = $this->entityTypeManager->getStorage('key')->load($key_id);
        if ($key && method_exists($key, 'getKeyValue')) {
          $value = trim((string) $key->getKeyValue());
          if ($value !== '') {
            return ['source' => 'key', 'key' => $value, 'label' => (string) $key->label()];
          }
        }
      }
      catch (\Throwable $e) {
        $this->logger->warning('The Key module key @id could not be read.', ['@id' => $key_id]);
      }
    }
    $value = $this->keyStore?->get(self::STORE_ID);
    if (is_string($value) && $value !== '') {
      return ['source' => 'site', 'key' => $value, 'label' => ''];
    }
    // Saved on this module's page before 1.7.0 (update 10106 moves it).
    $value = $this->state->get(self::STATE_KEY);
    if (is_string($value) && $value !== '') {
      return ['source' => 'site', 'key' => $value, 'label' => ''];
    }
    return ['source' => '', 'key' => '', 'label' => ''];
  }

  /**
   * Validate callback for the Keys and settings entry (never quotes it).
   */
  public static function validateKey(string $value): ?string {
    return preg_match('/^[A-Za-z0-9_-]{20,128}$/', trim($value))
      ? NULL
      : (string) t('That doesn’t look like a YouTube API key. Keys are letters, numbers, dashes and underscores, usually 39 characters starting with “AIza”.');
  }

  /**
   * Moves a key saved on this module's page (State) to Keys and settings.
   *
   * @return string
   *   'moved', 'kept' (Keys and settings already had one) or 'none'.
   */
  public function moveLegacyKey(): string {
    $old = $this->state->get(self::STATE_KEY);
    if (!is_string($old) || $old === '' || !$this->keyStore) {
      return 'none';
    }
    $result = 'kept';
    if (!$this->keyStore->has(self::STORE_ID)) {
      $this->keyStore->set(self::STORE_ID, $old);
      $result = 'moved';
    }
    $this->state->delete(self::STATE_KEY);
    $this->cacheTagsInvalidator->invalidateTags([self::CACHE_TAG]);
    return $result;
  }

  /**
   * Called when Keys and settings is saved: galleries pick up a new key.
   */
  public function keysSaved(): void {
    $this->state->delete(self::STATE_TEST);
    $this->cacheTagsInvalidator->invalidateTags([self::CACHE_TAG]);
  }

  /**
   * The API key, or '' when none is set.
   */
  public function apiKey(): string {
    return $this->keyInfo()['key'];
  }

  /**
   * Whether a key is set.
   */
  public function hasKey(): bool {
    return $this->apiKey() !== '';
  }

  /**
   * How long video details are kept (seconds).
   */
  public function lifetime(): int {
    $value = (int) ($this->configFactory->get('responsive_youtube_gallery.settings')->get('cache_lifetime') ?? 21600);
    return array_key_exists($value, $this->lifetimeOptions()) ? $value : 21600;
  }

  /**
   * Whether a request failed during this page request.
   */
  public function failed(): bool {
    return $this->failed;
  }

  /**
   * The last failed YouTube request made with the site's key, if recent.
   *
   * Kept for FAILURE_TTL seconds (the same time a failed answer is kept), and
   * cleared by the next request that works or when the key changes.
   *
   * @return array{message: string, time: int}|null
   *   A message for editors (never contains the key) and when it failed.
   */
  public function lastFailure(): ?array {
    if (!$this->hasKey()) {
      return NULL;
    }
    $item = $this->cache->get(self::CID_FAILURE);
    return $item && is_array($item->data) && !empty($item->data['message']) ? $item->data : NULL;
  }

  /**
   * Details for videos, from the cache or one request per 50 IDs.
   *
   * @param string[] $ids
   *   Video IDs.
   * @param \Drupal\Core\Cache\CacheableMetadata|null $cacheability
   *   Gets the API cache tag and, when a key is set, the max-age.
   *
   * @return array<string, array{duration: int, caption: bool, title: string, description: string, hd: bool, tags: list<string>, checked: int}>
   *   Details by video ID. IDs that YouTube does not return (private,
   *   deleted) or that could not be checked are missing.
   */
  public function videos(array $ids, ?CacheableMetadata $cacheability = NULL): array {
    // 1.5.7: nothing here may stop a gallery from showing or playing. Any
    // failure (missing, bad or restricted key, quota, network, an odd answer,
    // the cache) gives no details: the same as having no key.
    try {
      $out = [];
      foreach ($this->fetchVideos($ids, $cacheability) as $id => $details) {
        $clean = is_array($details) ? self::cleanDetails($details) : NULL;
        if (is_string($id) && $clean !== NULL) {
          $out[$id] = $clean;
        }
      }
      return $out;
    }
    catch (\Throwable $e) {
      $this->fallback('videos', $e, $cacheability);
      return [];
    }
  }

  /**
   * Reads video details (videos() catches every failure).
   *
   * @param string[] $ids
   *   Video IDs.
   * @param \Drupal\Core\Cache\CacheableMetadata|null $cacheability
   *   Gets the API cache tag and, when a key is set, the max-age.
   *
   * @return array<string, mixed>
   *   Details by video ID.
   */
  private function fetchVideos(array $ids, ?CacheableMetadata $cacheability = NULL): array {
    $cacheability?->addCacheTags([self::CACHE_TAG]);
    $ids = array_values(array_unique(array_filter($ids, static fn($id) => is_string($id) && preg_match(YouTubeUrl::ID_PATTERN, $id))));
    $key = $this->apiKey();
    if ($key === '' || !$ids) {
      return [];
    }
    $out = [];
    $max_age = $this->lifetime();
    $cids = array_map(static fn($id) => 'responsive_youtube_gallery:video:' . $id, $ids);
    $cached = $this->cache->getMultiple($cids);
    $missing = [];
    foreach ($ids as $id) {
      $item = $cached['responsive_youtube_gallery:video:' . $id] ?? NULL;
      if (!$item) {
        $missing[] = $id;
        continue;
      }
      $max_age = min($max_age, max(60, $item->expire - $this->time->getRequestTime()));
      if (!empty($item->data['error'])) {
        $max_age = min($max_age, self::FAILURE_TTL);
      }
      elseif (!empty($item->data['found']) && !array_key_exists('tags', (array) $item->data['details'])) {
        // Cached by 1.4.0, before tags were kept: ask YouTube again.
        $missing[] = $id;
      }
      elseif (!empty($item->data['found'])) {
        $out[$id] = $item->data['details'];
      }
    }
    foreach (array_chunk($missing, self::BATCH) as $chunk) {
      $data = $this->request('videos', [
        'part' => 'contentDetails,snippet',
        'id' => implode(',', $chunk),
        'maxResults' => self::BATCH,
      ], $key);
      $expire = $this->time->getRequestTime() + $this->lifetime();
      if ($data === NULL) {
        $max_age = min($max_age, self::FAILURE_TTL);
        foreach ($chunk as $id) {
          $this->cache->set('responsive_youtube_gallery:video:' . $id, ['error' => TRUE], $this->time->getRequestTime() + self::FAILURE_TTL, [self::CACHE_TAG]);
        }
        continue;
      }
      $found = [];
      foreach (is_array($data['items'] ?? NULL) ? $data['items'] : [] as $row) {
        if (!is_array($row) || !is_string($row['id'] ?? NULL)) {
          continue;
        }
        $id = $row['id'];
        if (!in_array($id, $chunk, TRUE)) {
          continue;
        }
        $found[$id] = $this->details($row);
      }
      foreach ($chunk as $id) {
        $this->cache->set('responsive_youtube_gallery:video:' . $id, isset($found[$id]) ? ['found' => TRUE, 'details' => $found[$id]] : ['found' => FALSE], $expire, [self::CACHE_TAG]);
      }
      $out += $found;
    }
    $cacheability?->mergeCacheMaxAge($max_age);
    // Keep the caller's order.
    return array_intersect_key(array_replace(array_flip($ids), $out), $out);
  }

  /**
   * A playlist's videos, from the cache or the API.
   *
   * @param string $playlist_id
   *   Playlist ID.
   * @param int $max
   *   Most videos (1 to 50).
   * @param int $refresh
   *   How long the list is kept (seconds).
   * @param bool $force
   *   Ask YouTube now ("Check playlist now").
   * @param \Drupal\Core\Cache\CacheableMetadata|null $cacheability
   *   Gets the playlist cache tags and max-age.
   *
   * @return array{status: string, title: string, items: array<int, array{id: string, title: string, description: string, hd: bool}>, checked: int, expires: int, message: string}
   *   Status 'ok', 'no_key', 'invalid', 'not_found' or 'error'.
   */
  public function playlist(string $playlist_id, int $max, int $refresh, bool $force = FALSE, ?CacheableMetadata $cacheability = NULL): array {
    // 1.5.7: any failure gives status 'error' (the block then links to the
    // playlist on YouTube, as without a key) instead of breaking the page.
    $empty = ['status' => 'error', 'title' => '', 'items' => [], 'checked' => 0, 'expires' => 0, 'message' => ''];
    try {
      $result = $this->fetchPlaylist($playlist_id, $max, $refresh, $force, $cacheability);
      $status = in_array($result['status'] ?? NULL, ['ok', 'no_key', 'invalid', 'not_found', 'error'], TRUE) ? $result['status'] : 'error';
      $items = [];
      foreach (is_array($result['items'] ?? NULL) ? $result['items'] : [] as $item) {
        if (is_array($item) && is_string($item['id'] ?? NULL) && preg_match(YouTubeUrl::ID_PATTERN, $item['id'])) {
          $items[] = [
            'id' => $item['id'],
            'title' => is_scalar($item['title'] ?? NULL) ? (string) $item['title'] : '',
            'description' => is_scalar($item['description'] ?? NULL) ? (string) $item['description'] : '',
            'hd' => !empty($item['hd']),
          ];
        }
      }
      return [
        'status' => $status,
        'title' => is_scalar($result['title'] ?? NULL) ? (string) $result['title'] : '',
        'items' => $items,
        'checked' => (int) ($result['checked'] ?? 0),
        'expires' => (int) ($result['expires'] ?? 0),
        'message' => is_scalar($result['message'] ?? NULL) ? (string) $result['message'] : '',
      ];
    }
    catch (\Throwable $e) {
      $this->fallback('playlistItems', $e, $cacheability);
      return $empty;
    }
  }

  /**
   * Reads a playlist (playlist() catches every failure).
   *
   * @return array<string, mixed>
   *   See playlist().
   */
  private function fetchPlaylist(string $playlist_id, int $max, int $refresh, bool $force = FALSE, ?CacheableMetadata $cacheability = NULL): array {
    $result = ['status' => 'no_key', 'title' => '', 'items' => [], 'checked' => 0, 'expires' => 0, 'message' => ''];
    $cacheability?->addCacheTags([self::CACHE_TAG, 'responsive_youtube_gallery_playlist:' . $playlist_id]);
    if (!preg_match(YouTubeUrl::LIST_PATTERN, $playlist_id)) {
      return ['status' => 'invalid'] + $result;
    }
    $key = $this->apiKey();
    if ($key === '') {
      return $result;
    }
    $max = max(1, min(self::MAX_PLAYLIST, $max));
    $refresh = array_key_exists($refresh, $this->refreshOptions()) ? $refresh : 21600;
    $cid = 'responsive_youtube_gallery:playlist:' . $playlist_id . ':' . $max;
    $now = $this->time->getRequestTime();
    $cached = $this->cache->get($cid);
    if (!$force && $cached) {
      $data = $cached->data;
      // A shorter "Refresh every" on another block takes effect too.
      if ($data['status'] !== 'ok' || $data['checked'] + $refresh > $now) {
        $expires = $data['status'] === 'ok' ? min((int) $cached->expire, $data['checked'] + $refresh) : (int) $cached->expire;
        $cacheability?->mergeCacheMaxAge(max(60, $expires - $now));
        return ['expires' => $expires] + $data;
      }
    }
    $items = [];
    $title = '';
    $status = 'ok';
    $message = '';
    $info = $this->request('playlists', ['part' => 'snippet', 'id' => $playlist_id, 'maxResults' => 1], $key);
    if ($info === NULL) {
      $status = 'error';
    }
    elseif (empty($info['items'])) {
      $status = 'not_found';
    }
    else {
      $title = (string) ($info['items'][0]['snippet']['title'] ?? '');
      $token = '';
      // Private and deleted videos are skipped, so ask for a few more pages
      // if needed (at most 4 requests).
      for ($page = 0; $page < 4 && count($items) < $max; $page++) {
        $query = ['part' => 'snippet,contentDetails,status', 'playlistId' => $playlist_id, 'maxResults' => self::BATCH];
        if ($token !== '') {
          $query['pageToken'] = $token;
        }
        $data = $this->request('playlistItems', $query, $key);
        if ($data === NULL) {
          $status = 'error';
          break;
        }
        foreach ((array) ($data['items'] ?? []) as $row) {
          $id = (string) ($row['contentDetails']['videoId'] ?? $row['snippet']['resourceId']['videoId'] ?? '');
          $privacy = (string) ($row['status']['privacyStatus'] ?? 'public');
          $row_title = (string) ($row['snippet']['title'] ?? '');
          if (!preg_match(YouTubeUrl::ID_PATTERN, $id) || $privacy === 'private' || $privacy === 'privacyStatusUnspecified' || in_array($row_title, ['Private video', 'Deleted video'], TRUE) || isset($items[$id])) {
            continue;
          }
          $items[$id] = [
            'id' => $id,
            'title' => self::plain($row_title, 255),
            'description' => self::firstParagraph((string) ($row['snippet']['description'] ?? '')),
            'hd' => isset($row['snippet']['thumbnails']['maxres']),
          ];
          if (count($items) >= $max) {
            break;
          }
        }
        $token = (string) ($data['nextPageToken'] ?? '');
        if ($token === '') {
          break;
        }
      }
    }
    if ($status === 'error') {
      $message = (string) $this->t('YouTube could not be reached or refused the request.');
    }
    $ttl = $status === 'ok' ? $refresh : ($status === 'not_found' ? min($refresh, 3600) : self::FAILURE_TTL);
    $result = [
      'status' => $status,
      'title' => self::plain($title, 255),
      'items' => array_values($items),
      'checked' => $now,
      'expires' => $now + $ttl,
      'message' => $message,
    ];
    if ($status === 'error' && $cached && $cached->data['status'] === 'ok') {
      // Keep showing the last good list while YouTube is unreachable.
      $result = ['expires' => $now + self::FAILURE_TTL] + $cached->data;
      $this->cache->set($cid, $cached->data, $now + self::FAILURE_TTL, [self::CACHE_TAG, 'responsive_youtube_gallery_playlist:' . $playlist_id]);
      $ttl = self::FAILURE_TTL;
    }
    else {
      $old = $cached ? array_column((array) $cached->data['items'], 'id') : NULL;
      if ($old !== NULL && ($old !== array_column($result['items'], 'id') || $cached->data['title'] !== $result['title'] || $cached->data['status'] !== $status)) {
        // The list changed: rebuild pages that show it.
        $this->cacheTagsInvalidator->invalidateTags(['responsive_youtube_gallery_playlist:' . $playlist_id]);
      }
      $this->cache->set($cid, array_diff_key($result, ['expires' => TRUE]), $now + $ttl, [self::CACHE_TAG, 'responsive_youtube_gallery_playlist:' . $playlist_id]);
    }
    $this->trackExpiry($playlist_id, $now + $ttl);
    $cacheability?->mergeCacheMaxAge($ttl);
    return $result;
  }

  /**
   * Remembers when a playlist is due, for cron.
   *
   * The internal page cache keeps pages for anonymous visitors without
   * looking at max-age, so cron clears the playlist's cache tag when it is
   * due, and the next visitor gets a fresh list.
   */
  private function trackExpiry(string $playlist_id, int $expires): void {
    $due = (array) $this->state->get(self::STATE_DUE, []);
    if (($due[$playlist_id] ?? NULL) !== $expires) {
      $due[$playlist_id] = $expires;
      $this->state->set(self::STATE_DUE, $due);
    }
  }

  /**
   * Cron: clears the cache tag of playlists that are due for a check.
   *
   * @return int
   *   How many playlists were cleared.
   */
  public function cron(): int {
    $due = (array) $this->state->get(self::STATE_DUE, []);
    $now = $this->time->getRequestTime();
    $tags = [];
    foreach ($due as $id => $expires) {
      if ((int) $expires <= $now) {
        $tags[] = 'responsive_youtube_gallery_playlist:' . $id;
        unset($due[$id]);
      }
    }
    if ($tags) {
      $this->cacheTagsInvalidator->invalidateTags($tags);
      $this->state->set(self::STATE_DUE, $due);
    }
    return count($tags);
  }

  /**
   * Checks a key with one videos.list request (1 quota unit).
   *
   * @return array{ok: bool, message: string, time: int}
   *   Whether YouTube accepted the key, and a message for the editor.
   */
  public function test(string $key): array {
    $time = $this->time->getCurrentTime();
    if ($key === '') {
      return ['ok' => FALSE, 'message' => (string) $this->t('There is no key to test.'), 'time' => $time];
    }
    $error = '';
    $data = $this->request('videos', ['part' => 'id', 'id' => self::TEST_VIDEO], $key, $error);
    if ($data === NULL) {
      return ['ok' => FALSE, 'message' => $error !== '' ? $error : (string) $this->t('YouTube could not be reached.'), 'time' => $time];
    }
    return ['ok' => TRUE, 'message' => (string) $this->t('The key works.'), 'time' => $time];
  }

  /**
   * Makes one GET request. Never logs or returns the key.
   *
   * @param string $endpoint
   *   'videos', 'playlists' or 'playlistItems'.
   * @param array<string, mixed> $query
   *   Query parameters (without the key).
   * @param string $key
   *   API key.
   * @param string|null $error
   *   Set to a message for the editor when the request fails.
   *
   * @return array<string, mixed>|null
   *   The decoded answer, or NULL on failure.
   */
  private function request(string $endpoint, array $query, string $key, ?string &$error = NULL): ?array {
    $error = '';
    $code = 0;
    $reason = '';
    try {
      $response = $this->httpClient->request('GET', self::API . $endpoint, [
        'query' => $query + ['key' => $key],
        'timeout' => 5,
        'connect_timeout' => 3,
        'http_errors' => FALSE,
        'headers' => ['Accept' => 'application/json'],
      ]);
      $code = $response->getStatusCode();
      $data = json_decode((string) $response->getBody(), TRUE);
      if ($code === 200 && is_array($data)) {
        if ($key === $this->apiKey()) {
          $this->cache->delete(self::CID_FAILURE);
        }
        return $data;
      }
      if (is_array($data)) {
        $reason = (string) ($data['error']['errors'][0]['reason'] ?? $data['error']['status'] ?? '');
      }
    }
    catch (\Throwable $e) {
      // The exception message can contain the request URL (and key).
      $reason = get_class($e);
    }
    $reason = self::plain(str_replace($key, '…', $reason), 80);
    $error = match (TRUE) {
      in_array($reason, ['keyInvalid', 'badRequest'], TRUE) && $code === 400 => (string) $this->t('YouTube says the key is not valid. Check that it was copied in full.'),
      $code === 400 => (string) $this->t('YouTube says the key is not valid (@reason).', ['@reason' => $reason]),
      $code === 403 && str_contains(strtolower($reason), 'quota') => (string) $this->t('The key has used its free daily requests. It works again after midnight Pacific time.'),
      $code === 403 => (string) $this->t('YouTube refused the key (@reason). Check that YouTube Data API v3 is enabled for its project and allowed in its API restrictions.', ['@reason' => $reason ?: 'forbidden']),
      $code === 0 => (string) $this->t('YouTube could not be reached (@reason).', ['@reason' => $reason ?: 'no answer']),
      default => (string) $this->t('YouTube answered with error @code (@reason).', ['@code' => $code, '@reason' => $reason ?: 'unknown']),
    };
    $this->failed = TRUE;
    if ($key === $this->apiKey()) {
      // Remembered so the block form can say why lengths and CC badges are
      // missing, instead of only "Uses the site's key".
      $now = $this->time->getRequestTime();
      $this->cache->set(self::CID_FAILURE, ['message' => $error, 'time' => $now], $now + self::FAILURE_TTL, [self::CACHE_TAG]);
    }
    $this->logger->warning('YouTube Data API @endpoint request failed: HTTP @code @reason. Videos show without length and the automatic CC badge until it works again (checked again in 15 minutes).', [
      '@endpoint' => $endpoint,
      '@code' => $code,
      '@reason' => $reason,
    ]);
    return NULL;
  }

  /**
   * Checks details read from the cache or the API before they are used.
   *
   * @param array<string, mixed> $details
   *   Details as returned by details().
   *
   * @return array{duration: int, caption: bool, title: string, description: string, hd: bool, tags: list<string>, checked: int}|null
   *   Clean details, or NULL when they are not usable.
   */
  private static function cleanDetails(array $details): ?array {
    if (!array_key_exists('duration', $details) || !array_key_exists('caption', $details)) {
      return NULL;
    }
    return [
      'duration' => is_numeric($details['duration']) ? max(0, (int) $details['duration']) : 0,
      'caption' => $details['caption'] === TRUE,
      'title' => is_scalar($details['title'] ?? NULL) ? (string) $details['title'] : '',
      'description' => is_scalar($details['description'] ?? NULL) ? (string) $details['description'] : '',
      'hd' => ($details['hd'] ?? FALSE) === TRUE,
      'tags' => self::tags($details['tags'] ?? []),
      'checked' => (int) ($details['checked'] ?? 0),
    ];
  }

  /**
   * Records an unexpected failure; the caller then acts as if no key is set.
   *
   * The exception message is not logged: it can contain the request URL,
   * which includes the key.
   */
  private function fallback(string $endpoint, \Throwable $e, ?CacheableMetadata $cacheability): void {
    $this->failed = TRUE;
    $cacheability?->mergeCacheMaxAge(self::FAILURE_TTL);
    try {
      $this->logger->warning('YouTube Data API @endpoint could not be used (@class). The gallery shows and plays its videos without the extra details until it works again.', [
        '@endpoint' => $endpoint,
        '@class' => get_class($e),
      ]);
    }
    catch (\Throwable) {
      // Never let logging break the page either.
    }
  }

  /**
   * Picks the fields used from one videos.list item.
   *
   * @param array<string, mixed> $row
   *   The API item.
   *
   * @return array{duration: int, caption: bool, title: string, description: string, hd: bool, tags: list<string>, checked: int}
   *   The details.
   */
  public function details(array $row): array {
    // 1.5.7: an unexpected shape (missing parts, arrays where text should be)
    // gives empty values instead of warnings or errors.
    $content = is_array($row['contentDetails'] ?? NULL) ? $row['contentDetails'] : [];
    $snippet = is_array($row['snippet'] ?? NULL) ? $row['snippet'] : [];
    $text = static fn(mixed $value): string => is_scalar($value) ? (string) $value : '';
    return [
      'duration' => self::parseDuration($text($content['duration'] ?? '')) ?? 0,
      'caption' => self::captionFlag($content['caption'] ?? NULL),
      'title' => self::plain($text($snippet['title'] ?? ''), 255),
      'description' => self::firstParagraph($text($snippet['description'] ?? '')),
      'hd' => is_array($snippet['thumbnails'] ?? NULL) && isset($snippet['thumbnails']['maxres']),
      'tags' => self::tags($snippet['tags'] ?? []),
      'checked' => $this->time->getRequestTime(),
    ];
  }

  /**
   * Cleans snippet.tags: plain text, no blanks or repeats, YouTube's order.
   *
   * YouTube only returns tags to everyone for public videos; they are the
   * uploader's own keywords. At most 30 are kept (each up to 60 characters).
   *
   * @return list<string>
   *   The tags.
   */
  public static function tags(mixed $value): array {
    $out = [];
    foreach (is_array($value) ? $value : [] as $tag) {
      if (!is_string($tag) && !is_int($tag)) {
        continue;
      }
      $tag = self::plain(ltrim((string) $tag, '#'), 60);
      if ($tag === '' || isset($out[mb_strtolower($tag)])) {
        continue;
      }
      $out[mb_strtolower($tag)] = $tag;
      if (count($out) >= 30) {
        break;
      }
    }
    return array_values($out);
  }

  /**
   * Reads contentDetails.caption ("true"/"false" strings in the API).
   */
  public static function captionFlag(mixed $value): bool {
    return $value === TRUE || (is_string($value) && strtolower(trim($value)) === 'true');
  }

  /**
   * Parses an ISO 8601 duration (PT4M32S, PT2H14M5S, P1DT2H, P0D).
   *
   * @return int|null
   *   Seconds, or NULL if the text is not a duration. Live streams and
   *   upcoming premieres give 0 (no length shown).
   */
  public static function parseDuration(string $text): ?int {
    if (!preg_match('/^P(?:(\d+)W)?(?:(\d+)D)?(?:T(?:(\d+)H)?(?:(\d+)M)?(?:(\d+(?:\.\d+)?)S)?)?$/D', trim($text), $m) || trim($text) === 'P' || str_ends_with(trim($text), 'T')) {
      return NULL;
    }
    $seconds = ((int) ($m[1] ?? 0)) * 604800
      + ((int) ($m[2] ?? 0)) * 86400
      + ((int) ($m[3] ?? 0)) * 3600
      + ((int) ($m[4] ?? 0)) * 60
      + (int) floor((float) ($m[5] ?? 0));
    return $seconds;
  }

  /**
   * Formats seconds as h:mm:ss or m:ss (4:32, 2:14:05, 0:58).
   */
  public static function clock(int $seconds): string {
    $seconds = max(0, $seconds);
    $h = intdiv($seconds, 3600);
    $m = intdiv($seconds % 3600, 60);
    $s = $seconds % 60;
    return $h ? sprintf('%d:%02d:%02d', $h, $m, $s) : sprintf('%d:%02d', $m, $s);
  }

  /**
   * Spoken length: "4 minutes 32 seconds", "2 hours 14 minutes 5 seconds".
   */
  public function words(int $seconds): string {
    $seconds = max(0, $seconds);
    $parts = [];
    $h = intdiv($seconds, 3600);
    $m = intdiv($seconds % 3600, 60);
    $s = $seconds % 60;
    if ($h) {
      $parts[] = (string) $this->formatPlural($h, '1 hour', '@count hours');
    }
    if ($m) {
      $parts[] = (string) $this->formatPlural($m, '1 minute', '@count minutes');
    }
    if ($s || !$parts) {
      $parts[] = (string) $this->formatPlural($s, '1 second', '@count seconds');
    }
    return implode(' ', $parts);
  }

  /**
   * Gets a playlist ID from a pasted link or a bare ID.
   */
  public static function playlistId(string $input): ?string {
    $input = trim($input);
    if ($input === '') {
      return NULL;
    }
    // A bare ID: PL…, UU…, OLAK5uy_…, FL…, LL…, RD…; longer than a video ID.
    if (strlen($input) >= 12 && preg_match(YouTubeUrl::LIST_PATTERN, $input)) {
      return $input;
    }
    $parsed = YouTubeUrl::parse($input);
    return $parsed['list'] ?? NULL;
  }

  /**
   * Plain one-line text, at most $max characters.
   */
  public static function plain(string $text, int $max): string {
    $text = trim((string) preg_replace('/\s+/u', ' ', strip_tags($text)));
    return mb_strlen($text) > $max ? rtrim(mb_substr($text, 0, $max - 1)) . '…' : $text;
  }

  /**
   * The first paragraph of a YouTube description, at most 300 characters.
   */
  public static function firstParagraph(string $text): string {
    $first = preg_split('/\R\s*\R/u', trim($text))[0] ?? '';
    return self::plain($first, 300);
  }

}
