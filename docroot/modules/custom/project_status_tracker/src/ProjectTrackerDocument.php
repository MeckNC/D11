<?php

declare(strict_types=1);

namespace Drupal\project_status_tracker;

use Drupal\Component\Serialization\Yaml;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\file\FileInterface;
use Drupal\media\MediaInterface;
use Drupal\media\MediaTypeInterface;

/**
 * Reads a document media item: its link, file type, icon, size and date.
 *
 * The file comes from, in order:
 * 1. a local file (core File source media such as "Document", or Acquia DAM
 *    with "Download and sync assets" on);
 * 2. for Acquia DAM documents in embed mode, the Widen URL through Acquia
 *    DAM's acquia-dam:// stream wrapper. Size, format and the Updated date
 *    then come from the DAM asset (see damFileInfo()); if that fails the
 *    card shows the type only and editors get a note.
 * A media item with neither is left out and logged, never a broken link.
 */
final class ProjectTrackerDocument {

  /**
   * Acquia DAM asset types that are documents.
   *
   * Matched against the source plugin's derivative ID (for example "pdf" in
   * acquia_dam_asset:pdf) and its Widen asset type (for example "office").
   * Images, video, audio, spin sets and archives are not documents.
   */
  const DAM_DOCUMENT_PATTERN = '/pdf|doc|office|sheet|excel|presentation|powerpoint|generic|binary|text/';

  /**
   * Whether a media type holds documents.
   *
   * TRUE for core File source types and Acquia DAM document-like assets,
   * whatever the media type is called.
   */
  public static function isDocumentType(MediaTypeInterface $type): bool {
    try {
      $source = $type->getSource();
    }
    catch (\Throwable) {
      // A source plugin from an uninstalled module.
      return FALSE;
    }
    $plugin = $source->getPluginId();
    if ($plugin === 'file') {
      return TRUE;
    }
    $definition = (array) $source->getPluginDefinition();
    if (!str_starts_with($plugin, 'acquia_dam') && ($definition['provider'] ?? '') !== 'acquia_dam') {
      return FALSE;
    }
    $asset = strtolower(substr($plugin, (int) strpos($plugin . ':', ':') + 1) . ' ' . (is_scalar($definition['asset_search_value'] ?? NULL) ? (string) $definition['asset_search_value'] : ''));
    return (bool) preg_match(self::DAM_DOCUMENT_PATTERN, $asset);
  }

  /**
   * The Acquia DAM asset ID field.
   */
  const DAM_SOURCE_FIELD = 'acquia_dam_asset_id';

  /**
   * Builds document data for a media UUID.
   *
   * @return array|null
   *   Keys: url, type (upper-case extension, may be ''), family (color group,
   *   see type()), icon (Font Awesome icon name), size (for example "2.4 MB",
   *   may be ''), bytes, date (Y-m-d), date_source ("dam" or "media"), label,
   *   source ("file" or "dam"). NULL when there is no file to link to.
   */
  public static function document(string $uuid, CacheableMetadata $cacheability): ?array {
    $media = ProjectTrackerData::loadMedia($uuid);
    if ($media === NULL) {
      return NULL;
    }
    $cacheability->addCacheableDependency($media);
    $access = $media->access('view', NULL, TRUE);
    $cacheability->addCacheableDependency($access);
    if (!$access->isAllowed()) {
      return NULL;
    }
    // 1.3.0: the Updated date. Fallback: the date the media item last
    // changed (core File media, or when the DAM date cannot be read).
    $date = static::ymd((string) $media->getChangedTime());
    $file = static::localFile($media);
    if ($file !== NULL) {
      $cacheability->addCacheableDependency($file);
      $name = (string) $file->getFilename();
      $bytes = (int) $file->getSize();
      $date_source = 'media';
      // Acquia DAM with "Download and sync assets": the date still comes
      // from the DAM (file_upload_date), from the same cached asset data.
      $dam = static::damIds($media);
      if ($dam !== NULL) {
        $cacheability->addCacheTags(['acquia-dam-asset:' . $dam[0]]);
        $dam_date = static::damFileInfo($media, $media->getSource(), $dam[0], $dam[1], $cacheability)['date'];
        if ($dam_date !== '') {
          [$date, $date_source] = [$dam_date, 'dam'];
        }
      }
      return [
        'url' => \Drupal::service('file_url_generator')->generateString($file->getFileUri()),
        'bytes' => $bytes,
        'size' => $bytes > 0 ? static::formatSize($bytes) : '',
        'date' => $date,
        'date_source' => $date_source,
        'label' => (string) $media->label(),
        'source' => 'file',
      ] + static::type($name);
    }
    return static::damDocument($media, $date, $cacheability);
  }

  /**
   * Acquia DAM asset and version IDs of a media item, or NULL.
   *
   * @return array{0: string, 1: string}|null
   *   [asset ID, version ID (may be '')]. NULL for non-DAM media.
   */
  public static function damIds(MediaInterface $media): ?array {
    if (!$media->hasField(static::DAM_SOURCE_FIELD) || $media->get(static::DAM_SOURCE_FIELD)->isEmpty()) {
      return NULL;
    }
    $item = $media->get(static::DAM_SOURCE_FIELD);
    $asset_id = trim((string) $item->asset_id);
    return $asset_id === '' ? NULL : [$asset_id, trim((string) $item->version_id)];
  }

  /**
   * A date as Y-m-d in the site's time zone.
   *
   * Accepts a Unix timestamp, an ISO 8601 date such as the DAM's
   * "2026-10-12T14:23:20Z", or Drupal's datetime storage format (UTC without
   * an offset). Returns '' for anything else.
   */
  public static function ymd(string $value): string {
    $value = trim($value);
    if ($value === '') {
      return '';
    }
    try {
      $utc = new \DateTimeZone('UTC');
      if (preg_match('/^\d{9,11}$/', $value)) {
        $date = new \DateTimeImmutable('@' . $value);
      }
      elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        // A date with no time: keep the day as it is.
        return $value;
      }
      elseif (preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}/', $value)) {
        $date = new \DateTimeImmutable($value, $utc);
      }
      else {
        return '';
      }
      return $date->setTimezone(new \DateTimeZone(date_default_timezone_get()))->format('Y-m-d');
    }
    catch (\Throwable) {
      return '';
    }
  }

  /**
   * A Title suggestion for a picked document (1.3.0).
   *
   * Acquia DAM media are named after the Widen file name when they are
   * added, and core File media have their own media name, so both use the
   * media name: the file extension is removed and dashes and underscores
   * become spaces. "Annual-Budget-Report_2026.pdf" gives
   * "Annual Budget Report 2026".
   */
  public static function suggestedTitle(MediaInterface $media): string {
    return static::cleanName((string) $media->label());
  }

  /**
   * A file name made readable: no extension, no dashes or underscores.
   */
  public static function cleanName(string $name): string {
    $name = trim($name);
    $clean = (string) preg_replace('/\.[a-z0-9]{1,5}$/i', '', $name);
    $clean = (string) preg_replace('/[\s_-]+/u', ' ', $clean);
    $clean = trim($clean);
    return $clean !== '' ? mb_substr($clean, 0, 200) : $name;
  }

  /**
   * Whether a media item comes from Acquia DAM.
   */
  public static function isDam(MediaInterface $media): bool {
    try {
      $plugin = $media->getSource()->getPluginId();
    }
    catch (\Throwable) {
      return FALSE;
    }
    return str_starts_with($plugin, 'acquia_dam') || static::damIds($media) !== NULL;
  }

  /**
   * The media item's readable local file, or NULL.
   */
  public static function localFile(MediaInterface $media): ?FileInterface {
    try {
      $source = $media->getSource();
    }
    catch (\Throwable) {
      return NULL;
    }
    $field = NULL;
    if (method_exists($source, 'getLocalFileAssetField')) {
      $configuration = $source->getConfiguration();
      if (!array_key_exists('download_assets', $configuration) || $configuration['download_assets']) {
        $field = (string) $source->getLocalFileAssetField();
      }
    }
    else {
      $media_type = $media->bundle->entity;
      if ($media_type instanceof MediaTypeInterface) {
        $field = $source->getSourceFieldDefinition($media_type)?->getName();
      }
    }
    if (!$field || !$media->hasField($field) || $media->get($field)->isEmpty()) {
      return NULL;
    }
    $file = $media->get($field)->entity;
    if (!$file instanceof FileInterface) {
      return NULL;
    }
    $uri = (string) $file->getFileUri();
    if (str_contains($uri, '://') && \Drupal::service('stream_wrapper_manager')->isValidUri($uri) && !str_starts_with($uri, 'acquia-dam://') && !@is_file($uri)) {
      \Drupal::logger('project_status_tracker')->warning('Document media @id "@label": the file @uri is missing.', ['@id' => $media->id(), '@label' => $media->label(), '@uri' => $uri]);
      return NULL;
    }
    return $file;
  }

  /**
   * Builds document data for an Acquia DAM document from the Widen URL.
   */
  private static function damDocument(MediaInterface $media, string $date, CacheableMetadata $cacheability): ?array {
    $field = static::DAM_SOURCE_FIELD;
    $context = ['@id' => $media->id(), '@bundle' => $media->bundle(), '@label' => $media->label()];
    $logger = \Drupal::logger('project_status_tracker');
    if (!$media->hasField($field)) {
      $logger->warning('Document media @id (@bundle) "@label" has no file.', $context);
      return NULL;
    }
    $asset_id = trim((string) $media->get($field)->asset_id);
    if ($asset_id === '') {
      $logger->warning('Acquia DAM media @id (@bundle) "@label" has no asset id.', $context);
      return NULL;
    }
    try {
      $source = $media->getSource();
      $version_id = trim((string) $media->get($field)->version_id);
      if ($version_id === '') {
        $version_id = (string) ($source->getMetadata($media, 'version_id') ?? '');
      }
      $url = \Drupal::service('file_url_generator')->generateString('acquia-dam://' . $asset_id . ($version_id !== '' ? '/' . $version_id : ''));
      $name = (string) ($source->getMetadata($media, 'filename') ?? '');
    }
    catch (\Throwable $e) {
      $logger->warning('Acquia DAM media @id (@bundle) "@label" could not be loaded from the DAM: @message', $context + ['@message' => $e->getMessage()]);
      return NULL;
    }
    if (!preg_match('#^https://#', $url)) {
      $logger->warning('Acquia DAM media @id (@bundle) "@label": the asset was not found in the DAM.', $context);
      return NULL;
    }
    $cacheability->addCacheTags(['acquia-dam-asset:' . $asset_id]);
    $meta = static::damFileInfo($media, $source, $asset_id, $version_id, $cacheability);
    $type = static::type($name !== '' ? $name : (string) parse_url($url, PHP_URL_PATH));
    if ($type['type'] === '' && $meta['format'] !== '') {
      $type = static::typeFromFormat($meta['format']) ?? $type;
    }
    return [
      'url' => $url,
      'bytes' => $meta['bytes'],
      'size' => $meta['bytes'] > 0 ? static::formatSize($meta['bytes']) : '',
      'date' => $meta['date'] !== '' ? $meta['date'] : $date,
      'date_source' => $meta['date'] !== '' ? 'dam' : 'media',
      'label' => (string) $media->label(),
      'source' => 'dam',
    ] + $type;
  }

  /**
   * How long a size read from the DAM is kept (seconds).
   */
  const DAM_META_TTL = 86400;

  /**
   * How long to wait before asking the DAM again after a failure (seconds).
   */
  const DAM_RETRY_TTL = 900;

  /**
   * File size (bytes), Widen format and Updated date of an Acquia DAM asset.
   *
   * The Updated date (1.3.0) is the DAM's file_upload_date: when the current
   * file version was uploaded to the DAM. (last_update_date also changes
   * when only metadata is edited, so it is not used.)
   *
   * In order:
   * 1. Stored data: media fields mapped to the source's "size", "format" and
   *    "file_upload_date" metadata attributes on the media type (no API
   *    call).
   * 2. This module's cache (24 hours, cleared with the media item or the
   *    acquia-dam-asset:ID tag that Acquia DAM invalidates on asset updates).
   * 3. The media source plugin's own metadata attributes, getMetadata($media,
   *    'size'), 'format' and 'file_upload_date'. Acquia DAM answers all three
   *    from one GET /v2/assets/{id} answer (file_properties.size_in_kbytes,
   *    file_properties.format, file_upload_date) that its site client keeps
   *    in its own asset cache, so the extra attribute is no extra API call.
   *    Only called when the site is authenticated with the DAM.
   * Any failure gives bytes 0 and date '' (the card then shows the type
   * only and the media item's changed date, with an editor note), and the
   * result is retried after 15 minutes. Nothing about the token or
   * credentials is read or logged here.
   *
   * @return array{bytes: int, format: string, date: string}
   *   For example ['bytes' => 2730000, 'format' => 'PdfDocument',
   *   'date' => '2026-10-12'].
   */
  public static function damFileInfo(MediaInterface $media, object $source, string $asset_id, string $version_id, CacheableMetadata $cacheability): array {
    $info = ['bytes' => 0, 'format' => '', 'date' => ''];
    // 1. Stored data.
    $type = $media->bundle->entity;
    $map = $type instanceof MediaTypeInterface ? (array) $type->getFieldMap() : [];
    foreach (['size' => 'bytes', 'format' => 'format', 'file_upload_date' => 'date'] as $attribute => $key) {
      $field = (string) ($map[$attribute] ?? '');
      if ($field !== '' && $media->hasField($field) && !$media->get($field)->isEmpty()) {
        $value = $media->get($field)->value;
        $info[$key] = match ($key) {
          'bytes' => max(0, (int) $value),
          'date' => static::ymd(is_scalar($value) ? (string) $value : ''),
          default => trim((string) $value),
        };
      }
    }
    if ($info['bytes'] > 0 && $info['format'] !== '' && $info['date'] !== '') {
      return $info;
    }
    // 2. Cache. 1.3.0 uses a new cache ID (the entry now has the date), so
    // entries written by 1.2.x are not read.
    $cid = 'project_status_tracker:dam_info:' . $asset_id . ':' . ($version_id !== '' ? $version_id : 'latest');
    $cache = \Drupal::cache();
    $cached = $cache->get($cid);
    if ($cached !== FALSE && is_array($cached->data)) {
      $data = $cached->data;
      if (empty($data['ok'])) {
        $cacheability->mergeCacheMaxAge(max(1, (int) $cached->expire - \Drupal::time()->getRequestTime()));
      }
    }
    else {
      // 3. The media source's metadata attributes (Acquia DAM API client).
      $data = ['ok' => FALSE, 'bytes' => 0, 'format' => '', 'date' => ''];
      $auth = \Drupal::hasService('acquia_dam.authentication_service') ? \Drupal::service('acquia_dam.authentication_service') : NULL;
      $authenticated = FALSE;
      try {
        $authenticated = $auth !== NULL && method_exists($auth, 'isSiteAuthenticated') && $auth->isSiteAuthenticated();
      }
      catch (\Throwable) {
      }
      if ($authenticated && method_exists($source, 'getMetadata')) {
        // Missing keys in the DAM answer raise PHP warnings inside the
        // source plugin; treat them as "unknown", not as page errors.
        set_error_handler(static function (int $severity, string $message): bool {
          throw new \ErrorException($message, 0, $severity);
        }, E_WARNING | E_NOTICE | E_USER_WARNING | E_USER_NOTICE);
        // One attribute at a time, so an asset with no file_properties still
        // gets its date (and the other way round). All three come from the
        // same cached asset answer.
        $failed = NULL;
        foreach (['file_upload_date', 'size', 'format'] as $attribute) {
          try {
            $value = $source->getMetadata($media, $attribute);
            match ($attribute) {
              'file_upload_date' => $data['date'] = is_scalar($value) ? static::ymd((string) $value) : '',
              'size' => $data['bytes'] = is_numeric($value) ? max(0, (int) $value) : 0,
              'format' => $data['format'] = is_scalar($value) ? trim((string) $value) : '',
            };
          }
          catch (\Throwable $e) {
            $failed ??= $e;
          }
        }
        restore_error_handler();
        $data['ok'] = $data['bytes'] > 0;
        if ($failed !== NULL) {
          \Drupal::logger('project_status_tracker')->notice('Acquia DAM media @id: the file size or date could not be read from the DAM (@class).', ['@id' => $media->id(), '@class' => (new \ReflectionClass($failed))->getShortName()]);
        }
      }
      $ttl = $data['ok'] ? static::DAM_META_TTL : static::DAM_RETRY_TTL;
      $cache->set($cid, $data, \Drupal::time()->getRequestTime() + $ttl, array_merge(['acquia-dam-asset:' . $asset_id], $media->getCacheTags()));
      if (!$data['ok']) {
        $cacheability->mergeCacheMaxAge($ttl);
      }
    }
    if ($info['bytes'] <= 0) {
      $info['bytes'] = (int) ($data['bytes'] ?? 0);
    }
    if ($info['format'] === '') {
      $info['format'] = (string) ($data['format'] ?? '');
    }
    if ($info['date'] === '') {
      $info['date'] = (string) ($data['date'] ?? '');
    }
    return $info;
  }

  /**
   * Widen file_properties.format values and their file type.
   */
  const DAM_FORMATS = [
    'pdf' => 'PDF',
    'microsoftwordooxml' => 'DOCX',
    'microsoftword' => 'DOC',
    'microsoftexcelooxml' => 'XLSX',
    'microsoftexcel' => 'XLS',
    'microsoftpowerpointooxml' => 'PPTX',
    'microsoftpowerpoint' => 'PPT',
    'opendocumenttext' => 'ODT',
    'opendocumentspreadsheet' => 'ODS',
    'opendocumentpresentation' => 'ODP',
    'richtext' => 'RTF',
    'rtf' => 'RTF',
    'csv' => 'CSV',
    'commaseparated' => 'CSV',
    'plaintext' => 'TXT',
    'text' => 'TXT',
    'zip' => 'ZIP',
    'html' => 'HTML',
    'xml' => 'XML',
    'json' => 'JSON',
  ];

  /**
   * File type from a Widen format such as "PdfDocument" or "XLSX".
   *
   * @return array{type: string, family: string, icon: string}|null
   *   NULL when the format is not recognized.
   */
  public static function typeFromFormat(string $format): ?array {
    $key = strtolower((string) preg_replace('/[^a-z0-9]/i', '', $format));
    $key = (string) preg_replace('/(document|file|format)$/', '', $key);
    $ext = static::DAM_FORMATS[$key] ?? (preg_match('/^[a-z0-9]{2,5}$/', $key) ? strtoupper($key) : NULL);
    if ($ext === NULL) {
      return NULL;
    }
    $type = static::type('x.' . strtolower($ext));
    return $type['type'] !== '' ? $type : NULL;
  }

  /**
   * File extensions: [color family, Font Awesome icon name].
   *
   * Icon names are Font Awesome 6/7 names (the meck theme ships Font Awesome
   * Pro 7.x). Every one of them is also in Font Awesome 6 Free (solid).
   * Anything not listed gets the generic "file" icon and the "other" color.
   */
  const EXTENSIONS = [
    'pdf' => ['pdf', 'file-pdf'],
    'doc' => ['word', 'file-word'],
    'docx' => ['word', 'file-word'],
    'odt' => ['word', 'file-word'],
    'rtf' => ['word', 'file-word'],
    'xls' => ['sheet', 'file-excel'],
    'xlsx' => ['sheet', 'file-excel'],
    'ods' => ['sheet', 'file-excel'],
    'csv' => ['sheet', 'file-csv'],
    'ppt' => ['slides', 'file-powerpoint'],
    'pptx' => ['slides', 'file-powerpoint'],
    'odp' => ['slides', 'file-powerpoint'],
    'zip' => ['archive', 'file-zipper'],
    '7z' => ['archive', 'file-zipper'],
    'gz' => ['archive', 'file-zipper'],
    'jpg' => ['image', 'file-image'],
    'jpeg' => ['image', 'file-image'],
    'png' => ['image', 'file-image'],
    'gif' => ['image', 'file-image'],
    'svg' => ['image', 'file-image'],
    'webp' => ['image', 'file-image'],
    'tif' => ['image', 'file-image'],
    'tiff' => ['image', 'file-image'],
    'mp3' => ['audio', 'file-audio'],
    'wav' => ['audio', 'file-audio'],
    'm4a' => ['audio', 'file-audio'],
    'mp4' => ['video', 'file-video'],
    'mov' => ['video', 'file-video'],
    'webm' => ['video', 'file-video'],
    'txt' => ['text', 'file-lines'],
    'md' => ['text', 'file-lines'],
    'html' => ['code', 'file-code'],
    'xml' => ['code', 'file-code'],
    'json' => ['code', 'file-code'],
  ];

  /**
   * The generic icon for an unknown or missing extension.
   */
  /**
   * Whether Font Awesome is available from the meck theme (meck/icon-fa).
   *
   * The theme ships Font Awesome Pro; this module only adds classes. Without
   * the theme (or a version of it with no icon-fa library) the tracker shows
   * its own small document icon instead.
   */
  public static function fontAwesome(): bool {
    static $exists = NULL;
    if ($exists !== NULL) {
      return $exists;
    }
    $exists = FALSE;
    try {
      if (\Drupal::service('theme_handler')->themeExists('meck')) {
        $file = \Drupal::service('extension.list.theme')->getPath('meck') . '/meck.libraries.yml';
        if (is_file($file)) {
          $libs = Yaml::decode((string) file_get_contents($file));
          $exists = is_array($libs) && isset($libs['icon-fa']);
        }
      }
    }
    catch (\Throwable) {
      $exists = FALSE;
    }
    return $exists;
  }

  const FALLBACK_ICON = 'file';

  /**
   * File type label, color family and icon from a file name.
   *
   * @return array{type: string, family: string, icon: string}
   *   For example ['type' => 'PDF', 'family' => 'pdf', 'icon' => 'file-pdf'].
   *   Families: pdf, word, sheet, slides, archive, image, audio, video,
   *   text, code, other.
   */
  public static function type(string $name): array {
    $ext = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));
    [$family, $icon] = static::EXTENSIONS[$ext] ?? ['other', static::FALLBACK_ICON];
    return [
      'type' => preg_match('/^[a-z0-9]{1,5}$/', $ext) ? strtoupper($ext) : '',
      'family' => $family,
      'icon' => $icon,
    ];
  }

  /**
   * "86 KB", "2.4 MB".
   */
  public static function formatSize(int $bytes): string {
    if ($bytes >= 1024 * 1024 * 1024) {
      return rtrim(rtrim(number_format($bytes / (1024 ** 3), 1), '0'), '.') . ' GB';
    }
    if ($bytes >= 1024 * 1024) {
      return rtrim(rtrim(number_format($bytes / (1024 ** 2), 1), '0'), '.') . ' MB';
    }
    return max(1, (int) round($bytes / 1024)) . ' KB';
  }

}
