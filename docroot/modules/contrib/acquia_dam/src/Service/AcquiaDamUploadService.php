<?php

declare(strict_types=1);

namespace Drupal\acquia_dam\Service;

use Drupal\acquia_dam\Client\AcquiaDamClientFactory;
use Drupal\Core\Logger\LoggerChannelInterface;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\ServerException;
use Symfony\Component\Mime\MimeTypes;

/**
 * Service for uploading assets to Acquia DAM.
 */
class AcquiaDamUploadService {

  /**
   * Maximum retry attempts for failed uploads.
   */
  const MAX_RETRY_ATTEMPTS = 3;

  /**
   * File size threshold in MB to use chunked upload.
   */
  const CHUNK_THRESHOLD_MB = 5;

  /**
   * Chunk size in bytes for chunked uploads.
   */
  const CHUNK_SIZE = 5 * 1024 * 1024;

  /**
   * HTTP request timeout in seconds.
   */
  const UPLOAD_TIMEOUT = 300;

  /**
   * Constructs a new AcquiaDamUploadService.
   *
   * @param \Drupal\acquia_dam\Client\AcquiaDamClientFactory $client
   *   The client factory.
   * @param \Drupal\Core\Logger\LoggerChannelInterface $logger
   *   The logger service.
   */
  public function __construct(
    private readonly AcquiaDamClientFactory $client,
    private readonly LoggerChannelInterface $logger,
  ) {}

  /**
   * Upload a file to Acquia DAM.
   *
   * @param string $path
   *   The local file path or Drupal file URI.
   * @param array $metadata
   *   Optional metadata including:
   *   - filename: The desired filename
   *   - description: File description/alt text
   *   - profile: Access profile (public, private, restricted)
   *
   * @return array|null
   *   The full API response array on success, NULL on failure.
   */
  public function uploadToDam(string $path, array $metadata = []): ?array {
    if (!$path || !file_exists($path)) {
      $this->logger->error('File not found for upload: @path', ['@path' => $path]);
      return NULL;
    }

    $file_size = filesize($path);
    $upload_metadata = $this->prepareMetadata($path, $metadata, $file_size);
    $last_error = NULL;

    for ($attempt = 1; $attempt <= self::MAX_RETRY_ATTEMPTS; $attempt++) {
      try {
        $file_size_mb = round($file_size / (1000 * 1000), 2);
        $response = $file_size_mb > self::CHUNK_THRESHOLD_MB
          ? $this->chunkUploadAsset($path, $upload_metadata)
          : $this->performDirectUpload($path, $upload_metadata);

        if ($response) {
          $asset_data = [];
          $asset_id = $this->getUploadedAssetId($response);
          if ($asset_id) {
            $asset_data = $this->client->getSiteClient()->getAsset($asset_id);
          }
          return $asset_data;
        }
      }
      catch (\Exception $e) {
        $last_error = $e->getMessage();
        $this->logger->warning('Upload attempt @attempt failed for @filename: @message', [
          '@attempt' => $attempt,
          '@filename' => $upload_metadata['filename'],
          '@message' => $last_error,
        ]);

        if ($attempt >= self::MAX_RETRY_ATTEMPTS) {
          $this->logger->error('Failed to upload file to Acquia DAM after @attempts attempts: @filename. @message', [
            '@attempts' => self::MAX_RETRY_ATTEMPTS,
            '@filename' => $upload_metadata['filename'],
            '@message' => $last_error,
          ]);
        }
      }
    }

    return NULL;
  }

  /**
   * Prepare metadata for upload.
   *
   * @param string $file_path
   *   The file path.
   * @param array $metadata
   *   Optional metadata including:
   *   - filename: The desired filename
   *   - description: File description/alt text
   *   - profile: Access profile (public, private, restricted)
   *   - fields: DAM metadata fields keyed by display key, each value being
   *     an array of string values, e.g.
   *     ['keywords' => ['foo', 'bar'], 'description' => ['caption']].
   * @param int|null $file_size
   *   The file size.
   *
   * @return array
   *   Prepared metadata array.
   */
  protected function prepareMetadata(string $file_path, array $metadata, ?int $file_size = NULL): array {
    $filename = $metadata['filename'] ?? basename($file_path);

    $prepared = [
      'filename' => $filename,
      'description' => $metadata['description'] ?? '',
      'profile' => $metadata['profile'] ?? 'public',
      'file_size' => $file_size ?? filesize($file_path),
      'mime_type' => $this->detectMimeType($file_path),
    ];

    if (!empty($metadata['fields']) && is_array($metadata['fields'])) {
      $prepared['metadata'] = json_encode(['fields' => $metadata['fields']]);
    }

    return $prepared;
  }

  /**
   * Detect MIME type of a file.
   *
   * Uses Symfony MimeTypes component for better accuracy, falls back
   * to PHP's built-in mime_content_type().
   *
   * @param string $file_path
   *   The file path.
   *
   * @return string
   *   The detected MIME type.
   */
  protected function detectMimeType(string $file_path): string {
    if (class_exists(MimeTypes::class)) {
      $mime_types = MimeTypes::getDefault();
      $guessed = $mime_types->guessMimeType($file_path);
      if ($guessed && $guessed !== 'application/octet-stream') {
        return $guessed;
      }
    }

    return mime_content_type($file_path) ?: 'application/octet-stream';
  }

  /**
   * Upload a file directly (non-chunked) to Acquia DAM.
   *
   * @param string $path
   *   The local file path.
   * @param array $metadata
   *   The upload metadata.
   *
   * @return array|null
   *   The API response or NULL on failure.
   *
   * @throws \Exception
   *   When upload fails.
   */
  protected function performDirectUpload(string $path, array $metadata): ?array {
    $upload_endpoint = '/v2/uploads';

    $multipart = [
      ['name' => 'filename', 'contents' => $metadata['filename']],
      ['name' => 'profile', 'contents' => $metadata['profile']],
      [
        'name' => 'file',
        'contents' => fopen($path, 'r'),
        'filename' => $metadata['filename'],
      ],
    ];

    if (!empty($metadata['description'])) {
      $multipart[] = ['name' => 'description', 'contents' => $metadata['description']];
    }

    if (!empty($metadata['metadata'])) {
      $multipart[] = ['name' => 'metadata', 'contents' => $metadata['metadata']];
    }

    return $this->sendUploadRequest($upload_endpoint, $multipart);
  }

  /**
   * Complete a chunked upload by referencing the assembled file ID.
   *
   * @param string $file_id
   *   The file ID returned from the chunked upload completion.
   * @param array $metadata
   *   The upload metadata.
   *
   * @return array|null
   *   The API response or NULL on failure.
   *
   * @throws \Exception
   *   When upload fails.
   */
  protected function performChunkedUpload(string $file_id, array $metadata): ?array {
    $upload_endpoint = '/v2/uploads';

    $multipart = [
      ['name' => 'filename', 'contents' => $metadata['filename']],
      ['name' => 'profile', 'contents' => $metadata['profile']],
      ['name' => 'file_id', 'contents' => $file_id],
    ];

    if (!empty($metadata['description'])) {
      $multipart[] = ['name' => 'description', 'contents' => $metadata['description']];
    }

    if (!empty($metadata['metadata'])) {
      $multipart[] = ['name' => 'metadata', 'contents' => $metadata['metadata']];
    }

    return $this->sendUploadRequest($upload_endpoint, $multipart);
  }

  /**
   * Send a multipart upload request to the DAM API.
   *
   * @param string $endpoint
   *   The API endpoint path.
   * @param array $multipart
   *   The multipart form data.
   *
   * @return array|null
   *   The parsed API response.
   *
   * @throws \Exception
   *   When the request fails or returns an unexpected status code.
   */
  protected function sendUploadRequest(string $endpoint, array $multipart): ?array {
    $options = [
      'multipart' => $multipart,
      'timeout' => self::UPLOAD_TIMEOUT,
    ];

    try {
      $response = $this->client->getSiteClient()->post($endpoint, $options);
      $body = $response->getBody()->getContents();
      $data = json_decode($body, TRUE);

      if ($response->getStatusCode() === 200 || $response->getStatusCode() === 201) {
        return $data;
      }
      else {
        throw new \Exception("Upload failed with status code: {$response->getStatusCode()}");
      }
    }
    catch (ClientException $e) {
      $response_body = $e->hasResponse() ? (string) $e->getResponse()->getBody() : '';

      // Surface the DAM API's own error message up front so it survives log
      // truncation, while keeping the full response body for debugging.
      $api_error = '';
      if ($response_body !== '') {
        $decoded = json_decode($response_body, TRUE);
        $api_error = $decoded['error_message'] ?? '';
      }

      $message = $api_error !== ''
        ? "API error during upload: $api_error"
        : "Client error during upload: {$e->getMessage()}";
      if ($response_body !== '') {
        $message .= " Response body: $response_body";
      }
      throw new \Exception($message);
    }
    catch (ServerException $e) {
      throw new \Exception("Server error during upload: {$e->getMessage()}");
    }
    catch (RequestException $e) {
      throw new \Exception("Request error during upload: {$e->getMessage()}");
    }
  }

  /**
   * Get upload statistics for a batch of files.
   *
   * @param array $results
   *   Array of upload results.
   *
   * @return array
   *   Statistics including success/failure counts.
   */
  public function getUploadStats(array $results): array {
    $stats = [
      'total' => count($results),
      'successful' => 0,
      'failed' => 0,
      'failed_files' => [],
    ];

    foreach ($results as $file_path => $result) {
      if ($result === NULL) {
        $stats['failed']++;
        $stats['failed_files'][] = $file_path;
      }
      else {
        $stats['successful']++;
      }
    }

    return $stats;
  }

  /**
   * Upload large files in chunks to Acquia DAM.
   *
   * @param string $filePath
   *   The local file path.
   * @param array $metadata
   *   Optional metadata for the upload.
   *
   * @return array|null
   *   The API response or NULL on failure.
   *
   * @throws \GuzzleHttp\Exception\GuzzleException
   */
  public function chunkUploadAsset($filePath, $metadata = []): ?array {
    $sessionId = $this->chunkUploadStart();
    if (!$sessionId) {
      $this->logger->error('Failed to start chunked upload session.');
      return NULL;
    }

    $file = fopen($filePath, 'rb');
    $chunkNumber = 1;
    $tags = [];
    while (!feof($file)) {
      $chunkData = fread($file, self::CHUNK_SIZE);
      $tag = $this->chunkUploads($sessionId, $chunkNumber, $chunkData);
      if (!$tag) {
        $this->logger->error("Failed to upload chunk @number.", ['@number' => $chunkNumber]);
        return NULL;
      }
      $tags[] = $tag;

      $this->logger->info('Uploaded chunk @number for file: @filename', [
        '@number' => $chunkNumber,
        '@filename' => basename($filePath),
      ]);

      $chunkNumber++;
    }
    fclose($file);

    $fileId = $this->chunkUploadComplete($sessionId, $tags);
    if (!$fileId) {
      $this->logger->error('Failed to complete chunked upload session.');
      return NULL;
    }

    return $this->performChunkedUpload($fileId, $metadata);
  }

  /**
   * Helper to start a chunked upload session.
   *
   * @return string|null
   *   The session ID or NULL on failure.
   *
   * @throws \GuzzleHttp\Exception\GuzzleException
   */
  protected function chunkUploadStart(): ?string {
    $endpoint = "/v2/uploads/chunks/start";
    $response = $this->client->getSiteClient()->post($endpoint);
    $response = json_decode($response->getBody()->getContents(), TRUE);

    return $response['session_id'] ?? NULL;
  }

  /**
   * Helper to upload a chunk.
   *
   * @param string $sessionId
   *   The upload session ID.
   * @param int $chunkNumber
   *   The chunk number (1-based).
   * @param string $chunkData
   *   The binary chunk data.
   *
   * @return string|null
   *   The chunk tag or NULL on failure.
   *
   * @throws \GuzzleHttp\Exception\GuzzleException
   */
  protected function chunkUploads(string $sessionId, int $chunkNumber, string $chunkData): ?string {
    $endpoint = "/v2/uploads/chunks/upload";

    $multipart = [
      ['name' => 'session_id', 'contents' => $sessionId],
      ['name' => 'chunk_number', 'contents' => (string) $chunkNumber],
      [
        'name' => 'file',
        'contents' => $chunkData,
        'filename' => 'chunk',
      ],
    ];

    $response = $this->client->getSiteClient()->post($endpoint, [
      'multipart' => $multipart,
    ]);

    $response = json_decode($response->getBody()->getContents(), TRUE);
    return $response['tag'] ?? NULL;
  }

  /**
   * Helper to complete chunked upload.
   *
   * @param string $sessionId
   *   The upload session ID.
   * @param array $tags
   *   The array of chunk tags.
   *
   * @return string|null
   *   The file ID or NULL on failure.
   *
   * @throws \GuzzleHttp\Exception\GuzzleException
   */
  protected function chunkUploadComplete(string $sessionId, array $tags): ?string {
    $endpoint = "/v2/uploads/chunks/complete";
    $data['body'] = json_encode([
      'session_id' => $sessionId,
      'tags' => $tags,
    ]);
    try {
      $response = $this->client->getSiteClient()->post($endpoint, $data);
      $response = json_decode($response->getBody()->getContents(), TRUE);
    }
    catch (ClientException $e) {
      $this->logger->error('Error completing chunked upload: @message', ['@message' => $e->getMessage()]);
      return NULL;
    }

    return $response['file_id'] ?? NULL;
  }

  /**
   * Extract the uploaded asset ID from the API response.
   *
   * @param array $data
   *   The API response data.
   *
   * @return string
   *   The asset ID.
   */
  public function getUploadedAssetId(array $data): string {
    $asset_link = $data['_links']['self'] ?? '';
    if (empty($asset_link) || !is_string($asset_link)) {
      $this->logger->warning('Upload response missing asset link, using response id as fallback.');
      return (string) ($data['id'] ?? '');
    }

    $parts = explode('/', rtrim($asset_link, '/'));
    return end($parts);
  }

  /**
   * Gets the allowed/configured values for a Drupal field on a media type.
   *
   * Resolves field values from the media type's field definition, not from a
   * specific media entity. The returned strings are suitable for passing
   * directly to compareVocabularyFieldValues() and
   * updateVocabularyFieldValues() to sync Drupal's allowed values into a
   * DAM controlled vocabulary field.
   *
   * Supported field types:
   *   - list_string, list_integer, list_float: returns configured allowed
   *     values (the option labels, not the stored keys).
   *   - entity_reference → taxonomy_term: returns all term names from the
   *     referenced vocabulary/vocabularies, regardless of term status.
   *   - entity_reference → user: returns all user account names via
   *     getAccountName().
   *   - entity_reference → node: not supported; logs a warning and returns [].
   *   - All other field types: logs a warning and returns [].
   *
   * @param string $media_type_id
   *   The media type bundle ID (e.g. 'acquia_dam_image_asset').
   * @param string $media_field
   *   The field name on the media type (e.g. 'field_tags', 'field_category').
   * @param bool $text_values
   *   The flag to gather text field values.
   *
   * @return string[]
   *   Flat array of string values available for the field, ready to pass to
   *   compareVocabularyFieldValues() or updateVocabularyFieldValues().
   *   Returns an empty array if the field does not exist on the media type,
   *   the field type is unsupported, or no values are configured.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  public function getDrupalFieldValues(string $media_type_id, string $media_field, bool $text_values = FALSE): array {
    $field_definitions = \Drupal::service('entity_field.manager')
      ->getFieldDefinitions('media', $media_type_id);

    if (!isset($field_definitions[$media_field])) {
      $this->logger->warning(
        'Field "@field" does not exist on media type "@bundle".',
        [
          '@field'  => $media_field,
          '@bundle' => $media_type_id,
        ]
      );
      return [];
    }

    $field_definition = $field_definitions[$media_field];
    $field_type = $field_definition->getType();

    // Handle list field types: list_string, list_integer, list_float.
    // The allowed_values setting is keyed by stored key => label. We return
    // the labels since those are what editors see and what DAM should display.
    if (in_array($field_type, ['list_string', 'list_integer', 'list_float'], TRUE)) {
      $allowed_values = $field_definition->getSetting('allowed_values') ?? [];
      return array_values($allowed_values);
    }

    // Handle entity reference fields.
    if ($field_type === 'entity_reference') {
      $target_type = $field_definition->getSetting('target_type');

      // Taxonomy terms: load all terms from each referenced vocabulary.
      if ($target_type === 'taxonomy_term') {
        $handler_settings = $field_definition->getSetting('handler_settings') ?? [];
        $target_bundles   = $handler_settings['target_bundles'] ?? [];

        if (empty($target_bundles)) {
          $this->logger->warning(
            'Field "@field" on media type "@bundle" has no target vocabularies configured.',
            [
              '@field'  => $media_field,
              '@bundle' => $media_type_id,
            ]
          );
          return [];
        }

        $term_storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
        $values = [];

        foreach ($target_bundles as $vocabulary_id) {
          $terms = $term_storage->loadByProperties(['vid' => $vocabulary_id]);
          foreach ($terms as $term) {
            $values[] = $term->getName();
          }
        }

        return $values;
      }

      // User references: return account names for all users.
      if ($target_type === 'user') {
        $user_storage = \Drupal::entityTypeManager()->getStorage('user');

        // Exclude the anonymous user (uid 0) — not a meaningful DAM vocabulary
        // value and would result in an empty string from getAccountName().
        $uids = $user_storage->getQuery()
          ->accessCheck(FALSE)
          ->condition('uid', 0, '>')
          ->execute();

        $users  = $user_storage->loadMultiple($uids);
        $values = [];
        foreach ($users as $user) {
          $values[] = $user->getAccountName();
        }

        return $values;
      }

      // Node references: not supported — skip with a log warning.
      if ($target_type === 'node') {
        $this->logger->warning(
          'Field "@field" on media type "@bundle" references nodes. Node reference fields are not supported by getDrupalFieldValues().',
          [
            '@field'  => $media_field,
            '@bundle' => $media_type_id,
          ]
        );
        return [];
      }

      // Any other entity reference target type: unsupported.
      $this->logger->warning(
        'Field "@field" on media type "@bundle" references entity type "@type", which is not supported by getDrupalFieldValues().',
        [
          '@field'  => $media_field,
          '@bundle' => $media_type_id,
          '@type'   => $target_type,
        ]
      );
      return [];
    }

    // Collect text field values as mapped DAM field is controlled vocabulary.
    // Since text fields have no configured allowed-values list, we query all
    // distinct values currently stored across every media entity of this type
    // and return them as the vocabulary candidates.
    if ($text_values) {
      if (!in_array($field_type, ['string', 'string_long', 'text', 'text_long', 'text_with_summary'], TRUE)) {
        $this->logger->warning(
          'Field "@field" on media type "@bundle" has type "@type". The $text_values flag is only applicable to text field types (string, string_long, text, text_long, text_with_summary).',
          [
            '@field'  => $media_field,
            '@bundle' => $media_type_id,
            '@type'   => $field_type,
          ]
        );
        return [];
      }

      $media_storage = \Drupal::entityTypeManager()->getStorage('media');

      $mids = $media_storage->getQuery()
        ->accessCheck(FALSE)
        ->condition('bundle', $media_type_id)
        ->condition($media_field, NULL, 'IS NOT NULL')
        ->condition($media_field, '', '<>')
        ->execute();

      if (empty($mids)) {
        return [];
      }

      $values = [];
      foreach (array_chunk($mids, 50) as $chunk) {
        $media_entities = $media_storage->loadMultiple($chunk);
        foreach ($media_entities as $media_entity) {
          if (!$media_entity->hasField($media_field)) {
            continue;
          }
          foreach ($media_entity->get($media_field)->getValue() as $item) {
            $value = trim($item['value'] ?? '');
            if ($value !== '') {
              $values[] = $value;
            }
          }
        }
        // Free memory after each chunk — media entities can be large.
        $media_storage->resetCache($chunk);
      }

      // Return distinct values only — multiple media entities may share the
      // same text value and we don't want duplicates in the DAM vocabulary.
      return array_values(array_unique($values));
    }

    // Unsupported field type.
    $this->logger->warning(
      'Field "@field" on media type "@bundle" has unsupported type "@type". Supported types: list_string, list_integer, list_float, entity_reference (taxonomy_term, user).',
      [
        '@field'  => $media_field,
        '@bundle' => $media_type_id,
        '@type'   => $field_type,
      ]
    );
    return [];
  }

  /**
   * Compares desired values against a controlled vocabulary field's vocabulary.
   *
   * Fetches the current vocabulary for the given display key and returns any
   * values from $desired_values not yet present. Comparison is
   * case-insensitive, matching the DAM API's own behaviour (vocabulary values
   * are case-insensitive per the Acquia DAM API specification).
   *
   * Only applicable to controlled vocabulary field types (checkbox groups,
   * selection lists, palette fields). Free-text fields do not have a vocabulary
   * and do not require this check before updating asset metadata.
   *
   * @param string $display_key
   *   The metadata field display key (e.g. 'flavors', 'asset_category').
   *   Use getDisplayKeyVocabulary() to verify the field supports vocabulary.
   * @param string[] $desired_values
   *   The set of values you want to be present in the field vocabulary.
   *
   * @return string[]
   *   Values from $desired_values missing from the current vocabulary.
   *   Returns an empty array when the vocabulary already contains all values.
   *
   * @throws \Drupal\acquia_dam\Exception\DamClientException
   * @throws \Drupal\acquia_dam\Exception\DamServerException
   * @throws \Drupal\acquia_dam\Exception\DamConnectException
   *
   * @see https://docs.acquia.com/acquia-dam/api-v2#tag/Metadata/operation/vocabularyListValues
   * @see \Drupal\acquia_dam\Client\AcquiaDamClient::getDisplayKeyVocabulary()
   * @see \Drupal\acquia_dam\Client\AcquiaDamClient::updateVocabularyFieldValues()
   */
  public function compareVocabularyFieldValues(string $display_key, array $desired_values): array {
    $vocabulary_response = $this->client->getSiteClient()->getDisplayKeyVocabulary($display_key);
    $current_values = $vocabulary_response['vocabulary'] ?? [];

    // Fold to lowercase for case-insensitive comparison — the DAM API treats
    // vocabulary values as case-insensitive per the API specification.
    $current_lower = array_map('mb_strtolower', $current_values);

    $missing = [];
    foreach ($desired_values as $value) {
      if (!in_array(mb_strtolower($value), $current_lower, TRUE)) {
        $missing[] = $value;
      }
    }

    return $missing;
  }

  /**
   * Ensures all desired values exist in a controlled vocabulary field.
   *
   * Calls compareVocabularyFieldValues() to identify missing values, then
   * issues POST /v2/metadata/{display_key}/vocabulary once per missing value
   * via the DAM addControlledVocabularyValue API operation.
   *
   * Already-present values are skipped (the API returns 400 for duplicates).
   * Individual value failures are logged and collected rather than thrown, so
   * a single failed addition does not abort the remaining values. The caller
   * is responsible for acting on any values in $result['failed'].
   *
   * The API token's account requires the "Update Field Vocabulary" permission
   * in its DAM role to add new controlled vocabulary values. Without it, all
   * additions will fail with a 403 response.
   *
   * Only applicable to controlled vocabulary field types (checkbox groups,
   * selection lists, palette fields). Do not call this for free-text fields.
   *
   * @param string $display_key
   *   The metadata field display key (e.g. 'flavors', 'asset_category').
   * @param string[] $desired_values
   *   The full set of values that must exist in the field vocabulary before
   *   updating asset metadata with those values.
   *
   * @return array{added: string[], failed: string[]}
   *   - 'added'  Values successfully added to the vocabulary.
   *   - 'failed' Values that could not be added (see Drupal log for details).
   *   Both keys are always present; an empty 'added' array means nothing was
   *   missing and no API calls were made.
   *
   * @throws \Drupal\acquia_dam\Exception\DamClientException
   * @throws \Drupal\acquia_dam\Exception\DamServerException
   * @throws \Drupal\acquia_dam\Exception\DamConnectException
   *
   * @see https://docs.acquia.com/acquia-dam/api-v2#tag/Metadata/operation/addControlledVocabularyValue
   * @see https://docs.acquia.com/acquia-dam/help/90651-update-metadata-value-dam-api
   * @see \Drupal\acquia_dam\Client\AcquiaDamClient::compareVocabularyFieldValues()
   */
  public function updateVocabularyFieldValues(string $display_key, array $desired_values): array {
    $missing = $this->compareVocabularyFieldValues($display_key, $desired_values);

    $result = ['added' => [], 'failed' => []];

    if (empty($missing)) {
      return $result;
    }

    foreach ($missing as $value) {
      try {
        $this->client->getSiteClient()->post("/v2/metadata/$display_key/vocabulary", [
          'json' => ['value' => $value],
        ]);
        $result['added'][] = $value;
      }
      catch (\Exception $e) {
        $this->logger->warning(
          'Failed to add vocabulary value "@value" to field "@field": @message',
          [
            '@value'   => $value,
            '@field'   => $display_key,
            '@message' => $e->getMessage(),
          ]
        );
        $result['failed'][] = $value;
      }
    }

    return $result;
  }

}
