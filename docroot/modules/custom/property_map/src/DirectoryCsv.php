<?php

declare(strict_types=1);

namespace Drupal\property_map;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Link;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\file\FileInterface;
use Drupal\media\MediaInterface;
use Drupal\meck_component_base\ImportBox;

/**
 * Locations from a CSV file (1.4.0): read, check and write.
 *
 * Works like the Fee Schedule's "A CSV file": the block points at a local
 * Document media item and reads its rows. Editors replace the document, or
 * change it on the Edit rows page, which saves a new file on a new media
 * revision. Columns are matched by their headings, in any order. Name and
 * Address are required; the categories are the ones used in the file.
 */
final class DirectoryCsv {

  public const MAX_ROWS = 1000;
  public const MAX_BYTES = 2097152;

  /**
   * The columns a saved file has, in order.
   */
  public const WRITE_ORDER = ['name', 'address', 'phone', 'category', 'description', 'url', 'latitude', 'longitude'];

  /**
   * The columns that can be read, keyed by location key.
   *
   * City, State and ZIP code are added to the address. "Web address" comes
   * before "Address", and "Type of service" is the category.
   */
  public static function columns(): array {
    return [
      'url' => ['label' => 'Web address', 'match' => '/^web|^url|^link|details page/i', 'maxlength' => 500],
      'name' => ['label' => 'Name', 'match' => '/^((location|clinic|site|facility|place|organization|agency)s?\s*)?name$|^(location|clinic|site|facility|place|organization|agency|title)$/i', 'maxlength' => 255, 'required' => TRUE],
      'address' => ['label' => 'Address', 'match' => '/^((street|full|mailing|location)\s*)?address|^street$/i', 'maxlength' => 500, 'required' => TRUE],
      'phone' => ['label' => 'Phone', 'match' => '/phone|^tel\b/i', 'maxlength' => 60],
      'category' => ['label' => 'Category', 'match' => '/categor|^type|^group$|service.?area/i', 'maxlength' => 100],
      'description' => ['label' => 'Description', 'match' => '/descri|^details$|^notes?$|^about/i', 'maxlength' => 2000],
      'latitude' => ['label' => 'Latitude', 'match' => '/^lat/i', 'maxlength' => 30],
      'longitude' => ['label' => 'Longitude', 'match' => '/^(lon|lng)/i', 'maxlength' => 30],
      'city' => ['label' => 'City', 'match' => '/^(city|town)$/i', 'maxlength' => 100],
      'state' => ['label' => 'State', 'match' => '/^state$/i', 'maxlength' => 40],
      'zip' => ['label' => 'ZIP code', 'match' => '/^(zip|postal)/i', 'maxlength' => 20],
    ];
  }

  /**
   * Parses CSV text.
   *
   * @return array
   *   Keys: rows (keyed by WRITE_ORDER), lines (each row's spreadsheet row),
   *   matched (the headings named Name and Address) and over (rows left out).
   */
  public static function parse(string $text): array {
    $text = preg_replace('/^\xEF\xBB\xBF/', '', $text) ?? $text;
    if (!mb_check_encoding($text, 'UTF-8')) {
      // Excel's plain "CSV" is Windows-1252.
      $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
    }
    $parsed = ImportBox::parse(self::oneLinePerRow($text), TRUE, self::columns());
    $rows = [];
    $lines = [];
    $over = 0;
    foreach ($parsed['rows'] as $row) {
      $v = array_map(static fn($cell): string => self::readCell((string) $cell), $row['values']);
      $region = trim($v['state'] . ' ' . $v['zip']);
      $v['address'] = implode(', ', array_filter([$v['address'], $v['city'], $region], static fn(string $part): bool => $part !== ''));
      if ($v['url'] !== '' && !DirectoryData::safeUrl($v['url']) && preg_match('#^[a-z0-9-]+(\.[a-z0-9-]+)+([/?]\S*)?$#i', $v['url'])) {
        $v['url'] = 'https://' . $v['url'];
      }
      $clean = [];
      foreach (self::WRITE_ORDER as $key) {
        $clean[$key] = $v[$key];
      }
      if (implode('', $clean) === '') {
        continue;
      }
      if (count($rows) >= self::MAX_ROWS) {
        $over++;
        continue;
      }
      $rows[] = $clean;
      $lines[] = (int) $row['line'];
    }
    return [
      'rows' => $rows,
      'lines' => $lines,
      'matched' => (bool) $parsed['matched'],
      'over' => $over,
    ];
  }

  /**
   * Puts each record on one line, so a cell can hold line breaks or tabs.
   *
   * Line numbers then match the spreadsheet's row numbers.
   */
  private static function oneLinePerRow(string $text): string {
    $in = fopen('php://temp', 'r+');
    fwrite($in, str_replace(["\r\n", "\r"], "\n", $text));
    rewind($in);
    $out = fopen('php://temp', 'r+');
    while (($cells = fgetcsv($in, NULL, ',', '"', '')) !== FALSE) {
      $cells = array_map(static fn($cell): string => trim((string) preg_replace('/\s+/u', ' ', (string) $cell)), $cells);
      implode('', $cells) === '' ? fwrite($out, "\n") : fputcsv($out, $cells, ',', '"', '');
    }
    rewind($out);
    $lines = (string) stream_get_contents($out);
    fclose($in);
    fclose($out);
    return $lines;
  }

  /**
   * Writes rows as CSV text (UTF-8 with a byte order mark, for Excel).
   */
  public static function write(array $rows): string {
    $columns = self::columns();
    $out = fopen('php://temp', 'r+');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, array_map(static fn(string $key): string => $columns[$key]['label'], self::WRITE_ORDER), ',', '"', '');
    foreach ($rows as $row) {
      fputcsv($out, array_map(static fn(string $key): string => self::writeCell((string) ($row[$key] ?? '')), self::WRITE_ORDER), ',', '"', '');
    }
    rewind($out);
    $csv = (string) stream_get_contents($out);
    fclose($out);
    return $csv;
  }

  /**
   * One cell as plain text: no tags, control characters or line breaks.
   */
  public static function cleanCell(string $value, int $max): string {
    $value = (string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', strip_tags($value));
    return mb_substr(trim((string) preg_replace('/\s{2,}/u', ' ', $value)), 0, $max);
  }

  /**
   * Keeps a cell that looks like a formula as text in Excel.
   */
  private static function writeCell(string $value): string {
    $safe = is_numeric($value) || preg_match('/^\+[\d\s().-]+$/', $value);
    return !$safe && preg_match('/^[=+@-]/', $value) ? "'" . $value : $value;
  }

  /**
   * Undoes writeCell().
   */
  private static function readCell(string $value): string {
    $value = trim($value);
    return preg_match("/^'[=+@-]/", $value) ? substr($value, 1) : $value;
  }

  /**
   * The file check: rows an editor should look at. Never blocks a save.
   *
   * @return string[]
   *   Plain-text messages.
   */
  public static function check(array $rows, array $lines = []): array {
    $issues = [];
    $seen = [];
    foreach ($rows as $i => $row) {
      $line = $lines[$i] ?? $i + 2;
      $args = ['@l' => $line, '@name' => $row['name']];
      if ($row['name'] === '') {
        $issues[] = new TranslatableMarkup('Row @l has no name, so it is left out.', $args);
        continue;
      }
      if ($row['address'] === '') {
        $issues[] = new TranslatableMarkup('Row @l (@name) has no address, so it gets no pin.', $args);
      }
      if ($row['category'] === '') {
        $issues[] = new TranslatableMarkup('Row @l (@name) has no category, so it shows as "Other".', $args);
      }
      if ($row['url'] !== '' && !DirectoryData::safeUrl($row['url'])) {
        $issues[] = new TranslatableMarkup('Row @l (@name): check the web address "@url". It is not linked.', $args + ['@url' => $row['url']]);
      }
      if (($row['latitude'] !== '' || $row['longitude'] !== '') && !DirectoryData::coordinatesValid($row['latitude'], $row['longitude'])) {
        $issues[] = new TranslatableMarkup('Row @l (@name): check the latitude and longitude. The address is used instead.', $args);
      }
      $same = mb_strtolower($row['name'] . "\0" . $row['address']);
      if (isset($seen[$same])) {
        $issues[] = new TranslatableMarkup('Row @l (@name) repeats row @first.', $args + ['@first' => $seen[$same]]);
      }
      $seen += [$same => $line];
    }
    // The messages are shown as plain text, so undo the placeholder escaping.
    return array_map(static fn($issue): string => Html::decodeEntities((string) $issue), $issues);
  }

  /**
   * The block's data with the file's locations and categories.
   *
   * Data whose source is the block itself is returned as it is.
   */
  public static function apply(array $data, ?CacheableMetadata $cache = NULL): array {
    if (($data['source'] ?? '') !== DirectoryData::SOURCE_FILE) {
      return $data;
    }
    $data['locations'] = [];
    $data['categories'] = '';
    $media = self::loadMedia((string) ($data['data_file'] ?? ''));
    if ($media === NULL) {
      return $data;
    }
    $access = $media->access('view', NULL, TRUE);
    $cache?->addCacheableDependency($media)->addCacheableDependency($access);
    if (!$access->isAllowed()) {
      return $data;
    }
    return self::toData(self::read($media)['rows']) + $data;
  }

  /**
   * File rows as block locations and category lines.
   */
  public static function toData(array $rows): array {
    $labels = [];
    $locations = [];
    $used = [];
    foreach ($rows as $row) {
      if ($row['name'] === '') {
        continue;
      }
      // "dental" and "Dental" are one category: the first spelling is used.
      $category = '';
      if ($row['category'] !== '') {
        $labels += [mb_strtolower($row['category']) => $row['category']];
        $category = substr(hash('sha256', $labels[mb_strtolower($row['category'])]), 0, 16);
      }
      // The same row keeps the same ID while its name and address stay.
      $hash = hash('sha256', $row['name'] . "\0" . $row['address']);
      $used[$hash] = ($used[$hash] ?? 0) + 1;
      $valid = DirectoryData::coordinatesValid($row['latitude'], $row['longitude']);
      $locations[] = [
        'id' => substr($hash, 0, 24) . ($used[$hash] > 1 ? '-' . $used[$hash] : ''),
        'category' => $category,
        'latitude' => $valid ? $row['latitude'] : '',
        'longitude' => $valid ? $row['longitude'] : '',
      ] + $row;
    }
    return ['locations' => $locations, 'categories' => implode("\n", $labels)];
  }

  /**
   * The addresses that need a pin looked up: no coordinates, none cached.
   */
  public static function missingPins(array $rows): array {
    $addresses = [];
    foreach ($rows as $row) {
      if ($row['name'] !== '' && $row['address'] !== '' && !DirectoryData::coordinatesValid($row['latitude'], $row['longitude'])) {
        $addresses[] = $row['address'];
      }
    }
    return \Drupal::service('property_map.geocoder')->missing($addresses);
  }

  /**
   * Media types that can hold the file: local documents that allow .csv.
   *
   * Acquia DAM documents are left out, because Edit rows saves a new file.
   */
  public static function mediaTypes(): array {
    $types = [];
    foreach (\Drupal::entityTypeManager()->getStorage('media_type')->loadMultiple() as $id => $type) {
      $source = $type->getSource();
      if ($source->getPluginId() !== 'file') {
        continue;
      }
      $extensions = preg_split('/\s+/', (string) $source->getSourceFieldDefinition($type)?->getSetting('file_extensions')) ?: [];
      if (in_array('csv', $extensions, TRUE)) {
        $types[] = (string) $id;
      }
    }
    return $types;
  }

  /**
   * Loads the data file's media item by UUID.
   */
  public static function loadMedia(string $uuid): ?MediaInterface {
    $media = $uuid === '' ? NULL : \Drupal::service('entity.repository')->loadEntityByUuid('media', $uuid);
    return $media instanceof MediaInterface ? $media : NULL;
  }

  /**
   * The media item's UUID from submitted form values.
   *
   * @param array $data
   *   The editor's values. "data_file_pick" is the picker's value.
   * @param string $saved
   *   The saved UUID, kept when there was no picker.
   */
  public static function pickedUuid(array $data, string $saved): string {
    if (!is_array($data['data_file_pick'] ?? NULL)) {
      return $saved;
    }
    if (!preg_match('/(\d+)$/', (string) ($data['data_file_pick']['target_id'] ?? ''), $match)) {
      return '';
    }
    $media = \Drupal::entityTypeManager()->getStorage('media')->load($match[1]);
    return $media && $media->access('view') && in_array($media->bundle(), self::mediaTypes(), TRUE) ? (string) $media->uuid() : '';
  }

  /**
   * The file of a media item, or NULL.
   */
  public static function file(?MediaInterface $media): ?FileInterface {
    $field = $media?->getSource()->getConfiguration()['source_field'] ?? '';
    $file = $field !== '' && $media->hasField($field) ? $media->get($field)->entity : NULL;
    return $file instanceof FileInterface ? $file : NULL;
  }

  /**
   * Reads a media item's CSV.
   *
   * @return array
   *   As parse(), plus error ('' when the file was read) and file.
   */
  public static function read(?MediaInterface $media): array {
    $file = self::file($media);
    $fail = static fn($message): array => [
      'error' => (string) $message,
      'file' => $file,
      'rows' => [],
      'lines' => [],
      'matched' => FALSE,
      'over' => 0,
    ];
    if ($file === NULL) {
      return $fail(new TranslatableMarkup('The location file is missing.'));
    }
    if (!preg_match('/\.csv$/i', (string) $file->getFilename())) {
      return $fail(new TranslatableMarkup('The location file must be a .csv file (in Excel: Save As, "CSV UTF-8").'));
    }
    $size = @filesize($file->getFileUri());
    if ($size !== FALSE && $size > self::MAX_BYTES) {
      return $fail(new TranslatableMarkup('The location file is larger than 2 MB.'));
    }
    $text = $size === FALSE ? FALSE : @file_get_contents($file->getFileUri());
    if ($text === FALSE) {
      return $fail(new TranslatableMarkup('The location file could not be read.'));
    }
    $parsed = self::parse($text);
    if (!$parsed['matched']) {
      return $fail(new TranslatableMarkup('The first row of the location file must name the columns, with at least Name and Address.'));
    }
    return $parsed + ['error' => '', 'file' => $file];
  }

  /**
   * Saves rows as a new file on a new revision of the media item.
   *
   * The earlier file stays on the earlier revision.
   */
  public static function save(MediaInterface $media, array $rows, string $log): FileInterface {
    $old = self::file($media);
    $file_system = \Drupal::service('file_system');
    $directory = $old ? $file_system->dirname($old->getFileUri()) : 'public://' . date('Y-m');
    $base = $old ? preg_replace('/(_\d+)?\.csv$/i', '', $old->getFilename()) : 'locations';
    $file_system->prepareDirectory($directory, FileSystemInterface::CREATE_DIRECTORY);
    $file = \Drupal::service('file.repository')->writeData(self::write($rows), $directory . '/' . $base . '.csv', FileExists::Rename);
    $file->setPermanent();
    $file->save();
    $media->set($media->getSource()->getConfiguration()['source_field'], ['target_id' => $file->id()]);
    $media->setNewRevision(TRUE);
    $media->setRevisionLogMessage($log);
    $media->setRevisionUserId((int) \Drupal::currentUser()->id());
    $media->setRevisionCreationTime(\Drupal::time()->getRequestTime());
    $media->save();
    return $file;
  }

  /**
   * Block form: what was read, Download, Edit rows and the file check.
   */
  public static function tools(?MediaInterface $media): array {
    $box = ['#type' => 'container', '#attributes' => ['class' => ['pm-file']]];
    $sample = \Drupal::service('extension.list.module')->getPath('property_map') . '/assets/location-directory-example.csv';
    $box['sample'] = [
      '#type' => 'link',
      '#title' => new TranslatableMarkup('Download an example CSV file to fill in'),
      '#url' => Url::fromUri('base:' . $sample),
      '#attributes' => ['download' => 'location-directory-example.csv'],
      '#prefix' => '<p>',
      '#suffix' => '</p>',
      '#weight' => 10,
    ];
    if ($media === NULL) {
      $box['none'] = self::help(new TranslatableMarkup('Choose the .csv file, then save this block. Download, Edit rows and the file check show here the next time you open it.'));
      return $box;
    }
    $read = self::read($media);
    if ($read['error'] !== '') {
      $box['error'] = ['#type' => 'html_tag', '#tag' => 'p', '#value' => Html::escape($read['error']), '#attributes' => ['class' => ['pm-file__error']]];
      return $box;
    }
    $box['status'] = [
      '#markup' => '<p>' . new TranslatableMarkup('%name: @count read.', [
        '%name' => $read['file']->getFilename(),
        '@count' => \Drupal::translation()->formatPlural(count($read['rows']), '1 location', '@count locations'),
      ]) . '</p>',
    ];
    if (!$media->isPublished()) {
      $box['unpublished'] = ['#markup' => '<p class="pm-file__error">' . new TranslatableMarkup('This document is not published, so visitors see no locations.') . '</p>'];
    }
    $missing = count(self::missingPins($read['rows']));
    if ($missing) {
      $box['pins'] = self::help(new TranslatableMarkup('Addresses with no map pin yet: @count. Use Edit rows, then Find missing pins.', ['@count' => $missing]));
    }
    if ($media->access('update')) {
      $button = ['meck-button', 'meck-button--white', 'meck-button--blue'];
      $box['links'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['pm-file__links']],
        'edit' => Link::createFromRoute(new TranslatableMarkup('Edit rows (opens in a new tab)'), 'property_map.rows', ['media' => $media->id()], [
          'attributes' => ['class' => $button, 'target' => '_blank', 'rel' => 'noopener'],
        ])->toRenderable(),
        'download' => Link::createFromRoute(new TranslatableMarkup('Download current CSV'), 'property_map.download', ['media' => $media->id()], [
          'attributes' => ['class' => $button],
        ])->toRenderable(),
      ];
      $box['how'] = self::help(new TranslatableMarkup('A few changes: Edit rows, then Save new version. Many changes: Download current CSV, edit it in Excel, save it as "CSV UTF-8", add it to the Media Library and use Replace document above.'));
    }
    $box['check'] = self::checkList(self::check($read['rows'], $read['lines']), $read['over']);
    return $box;
  }

  /**
   * The file check as a render array.
   */
  public static function checkList(array $issues, int $over = 0): array {
    if ($over > 0) {
      array_unshift($issues, (string) new TranslatableMarkup('A file holds up to @max locations. The last @n were left out.', ['@n' => $over, '@max' => self::MAX_ROWS]));
    }
    if (!$issues) {
      return ['#markup' => '<p class="pm-file__ok">' . new TranslatableMarkup('File check: no problems found.') . '</p>'];
    }
    return [
      '#type' => 'container',
      '#attributes' => ['class' => ['pm-file__check']],
      'title' => [
        '#markup' => '<p><strong>' . \Drupal::translation()->formatPlural(count($issues), 'File check: 1 thing to look at', 'File check: @count things to look at') . '</strong> ' . new TranslatableMarkup('(warnings only; they do not stop a save)') . '</p>',
      ],
      'list' => [
        '#theme' => 'item_list',
        '#items' => array_map(static fn(string $issue): array => ['#plain_text' => $issue], $issues),
      ],
    ];
  }

  /**
   * A help paragraph.
   */
  private static function help(TranslatableMarkup $text): array {
    return ['#markup' => '<p class="mk-builder__help">' . $text . '</p>'];
  }

}
