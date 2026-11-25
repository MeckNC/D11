<?php

declare(strict_types=1);

namespace Drupal\acquia_dam\Plugin\media\Source;

use Drupal\acquia_dam\Entity\MediaSourceField;
use Drupal\acquia_dam\Enum\AssetStatus;
use Drupal\acquia_dam\Plugin\Field\FieldType\AssetItem;
use Drupal\Component\Utility\Unicode;
use Drupal\Core\Config\Config;
use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\file\FileInterface;
use Drupal\Core\StreamWrapper\StreamWrapperInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\datetime\Plugin\Field\FieldType\DateTimeItem;
use Drupal\datetime\Plugin\Field\FieldType\DateTimeItemInterface;
use Drupal\media\Attribute\MediaSource;
use Drupal\media\MediaInterface;
use Drupal\media\MediaSourceBase;
use Drupal\media\MediaTypeInterface;
use GuzzleHttp\Exception\TransferException;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Media source plugin for DAM assets.
 *
 * @MediaSource(
 *   id = "acquia_dam_asset",
 *   label = @Translation("DAM asset"),
 *   description = @Translation("Reference a media asset from the Acquia DAM."),
 *   allowed_field_types = {"acquia_dam_asset"},
 *   default_thumbnail_filename = "no-thumbnail.png",
 *   deriver = "Drupal\acquia_dam\Plugin\media\Source\AssetDeriver"
 * )
 */
#[MediaSource(
  id: 'acquia_dam_asset',
  label: new TranslatableMarkup('DAM asset'),
  description: new TranslatableMarkup('Reference a media asset from the Acquia DAM.'),
  allowed_field_types: ['acquia_dam_asset'],
  default_thumbnail_filename: 'no-thumbnail.png',
  deriver: 'Drupal\acquia_dam\Plugin\media\Source\AssetDeriver',
)]
final class Asset extends MediaSourceBase {

  /**
   * Asset storage.
   *
   * @var array
   */
  protected $assetData = [];

  /**
   * The DAM client factory.
   *
   * @var \Drupal\acquia_dam\Client\AcquiaDamClientFactory
   */
  private $clientFactory;

  /**
   * The DAM asset version resolver.
   *
   * @var \Drupal\acquia_dam\AssetVersionResolver
   */
  protected $assetVersionResolver;

  /**
   * The HTTP client.
   *
   * @var \GuzzleHttp\Client
   */
  private $httpClient;

  /**
   * The file system.
   *
   * @var \Drupal\Core\File\FileSystemInterface
   */
  private $fileSystem;

  /**
   * The managed file tracking service.
   *
   * @var \Drupal\file\FileRepositoryInterface
   */
  private $fileRepository;

  /**
   * Records which asset version produced a thumbnail within this request.
   *
   * Keyed by asset UUID, each entry maps to ['version' => version ID,
   * 'uri' => local thumbnail URI]. This is request-scoped only; it is what
   * lets the thumbnail logic avoid re-downloading when both
   * hook_media_presave() and core's media_prepareSave() fetch the preview for
   * the same asset/version within a single save operation. It is not a
   * persistent source of truth.
   *
   * @var array
   */
  private $thumbnailGeneratedForVersion = [];

  /**
   * Logger channel interface.
   *
   * @var \Drupal\Core\Logger\LoggerChannelInterface
   */
  private $damLoggerChannel;

  /**
   * The config factory service.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * Acquia DAM module config.
   *
   * @var \Drupal\Core\Config\ImmutableConfig
   */
  protected $moduleConfig;

  /**
   * A service helping to handle managed files of assets.
   *
   * @var \Drupal\acquia_dam\AssetFileEntityHelper
   */
  protected $assetFileHelper;

  /**
   * The current route match.
   *
   * @var \Drupal\Core\Routing\RouteMatchInterface
   */
  protected $routeMatch;

  /**
   * The route provider service.
   *
   * @var \Drupal\Core\Routing\RouteProvider
   */
  protected $routeProvider;

  /**
   * Derivative Plugin for Media Source data.
   *
   * @var \Drupal\acquia_dam\Plugin\media\acquia_dam\MediaSourceTypeInterface
   */
  protected $derivativePlugin;

  /**
   * The DAM domail url.
   *
   * @var string
   */
  protected static $damDomainName;

  /**
   * The Acquia DAM key service.
   *
   * @var \Drupal\acquia_dam\AcquiadamAuthService
   */
  protected $authService;

  /**
   * The stream wrapper manager service.
   *
   * @var \Drupal\Core\StreamWrapper\StreamWrapperManager
   */
  protected $streamWrapperManager;

  /**
   * The entity reference resolver.
   *
   * @var \Drupal\acquia_dam\Service\EntityReferenceResolver
   */
  private $entityReferenceResolver;

  /**
   * The entity type manager service.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): self {
    $instance = parent::create($container, $configuration, $plugin_id, $plugin_definition);
    $instance->derivativePlugin = new $plugin_definition['asset_class']($configuration, $plugin_definition['id'], $plugin_definition);
    $instance->clientFactory = $container->get('acquia_dam.client.factory');
    $instance->assetVersionResolver = $container->get('acquia_dam.asset_version_resolver');
    $instance->httpClient = $container->get('http_client');
    $instance->fileSystem = $container->get('file_system');
    $instance->fileRepository = $container->get('file.repository');
    $instance->damLoggerChannel = $container->get('logger.channel.acquia_dam');
    $instance->assetFileHelper = $container->get('acquia_dam.asset_file_helper');
    $instance->routeMatch = $container->get('current_route_match');
    $instance->routeProvider = $container->get('router.route_provider');
    $instance->configFactory = $container->get('config.factory');
    $instance->moduleConfig = $container->get('config.factory')->get('acquia_dam.settings');
    $instance->authService = $container->get('acquia_dam.authentication_service');
    $instance->streamWrapperManager = $container->get('stream_wrapper_manager');
    $instance->entityTypeManager = $container->get('entity_type.manager');
    $instance->entityReferenceResolver = $container->get('acquia_dam.entity_reference_resolver');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'source_field' => '',
      'download_assets' => FALSE,
      'uri_scheme' => $this->getUriScheme(),
      'preserve_filename_case' => FALSE,
      'file_extensions' => isset($this->derivativePlugin) ? $this->derivativePlugin->getDefaultFileExtensions() : '',
    ];
  }

  /**
   * Gets the URI scheme for file storage from configuration.
   *
   * @return string
   *   The URI scheme (e.g., 'public' or 'private').
   */
  public function getUriScheme(): string {
    // First, try to get from source configuration.
    $uri_scheme = !empty($this->configuration['uri_scheme']) ? $this->configuration['uri_scheme'] : '';
    if (empty($uri_scheme)) {
      $uri_scheme = $this->configFactory->get('system.file')->get('default_scheme') ?? 'public';
    }

    return $uri_scheme;
  }

  /**
   * Gets the preserve filename case flag value.
   *
   * @return bool
   *   The filename case preservation flag.
   */
  public function getPreserveFilenameCase(): bool {
    return !empty($this->configuration['preserve_filename_case']) ? $this->configuration['preserve_filename_case'] : FALSE;
  }

  /**
   * Gets the file extensions from configuration.
   *
   * Falls back to the derivative plugin's default extensions when the stored
   * configuration is empty. This covers the case where a media type was
   * created before this default was introduced.
   *
   * @return string
   *   The file extensions.
   */
  public function getFileExtensions(): string {
    $extensions = $this->configuration['file_extensions'] ?? '';
    if ($extensions === '' && isset($this->derivativePlugin)) {
      return $this->derivativePlugin->getDefaultFileExtensions();
    }
    return $extensions;
  }

  /**
   * {@inheritdoc}
   */
  public function setConfiguration(array $configuration) {
    parent::setConfiguration($configuration);
    if (isset($this->derivativePlugin)) {
      $this->derivativePlugin->setConfiguration($configuration);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function getMetadataAttributes(): array {
    $attributes = [
      'created_date' => $this->t('Created date'),
      'filename' => $this->t('File name'),
      'size' => $this->t('Size'),
      'last_update_date' => $this->t('Last updated date'),
      'file_upload_date' => $this->t('File upload date'),
      'expiration_date' => $this->t('Expiration date'),
      'release_date' => $this->t('Release date'),
      'deleted_date' => $this->t('Deleted date'),
      'format_type' => $this->t('Format Type'),
      'format' => $this->t('Format'),
    ];
    if ($this->moduleConfig->get('allowed_metadata')) {
      return array_merge($attributes, $this->moduleConfig->get('allowed_metadata'));
    }
    return $attributes;
  }

  /**
   * {@inheritdoc}
   *
   * Disable PHPMD.CyclomaticComplexity due to the switch statement, which is
   * a pattern used in all the implementations of this method.
   *
   * @SuppressWarnings(PHPMD.CyclomaticComplexity)
   *
   * @throws \Drupal\acquia_dam\Exception\DamServerException
   */
  public function getMetadata(MediaInterface $media, $attribute_name) {
    [$asset_id, $version_id, $external_id] = array_values($this->getSourceFieldValue($media));

    if (empty($asset_id)) {
      return NULL;
    }

    if (empty($version_id)) {
      $version_id = $this->assetVersionResolver->getFinalizedVersion($asset_id);
    }

    // If the requested attribute is already known at this point let's fulfill.
    switch ($attribute_name) {
      case 'id':
      case 'asset_id':
        return $asset_id;

      case 'version_id':
        return $version_id;

      // If known, return it. If not, then its value will be assigned later.
      case 'external_id':
        if ($external_id) {
          return $external_id;
        }
    }

    $asset = $this->fetchAssetData($asset_id, $version_id);
    if (!$asset) {
      return NULL;
    }

    // If the DAM asset has gone, then better to cut off the method call chain.
    if (isset($asset['exception_code'])) {
      return NULL;
    }

    if (empty($external_id)) {
      $external_id = $asset['external_id'];
    }

    // The field mapping is used by some attributes to transform values for
    // better storage compatibility.
    $field_map = $media->bundle->entity->getFieldMap();
    $field_definition = NULL;

    if (isset($field_map[$attribute_name])) {
      $field_definition = $media->getFieldDefinition($field_map[$attribute_name]);
    }

    switch ($attribute_name) {
      // By till now it has a value for sure, no condition is needed.
      case 'external_id':
        return $external_id;

      case 'default_name':
        return $asset['filename'];

      case 'filename':
        return $this->getValidFilename($asset);

      case 'size':
        return $asset['file_properties']['size_in_kbytes'] * 1024;

      case 'thumbnail_uri':
        return $this->getLocalThumbnailUri($media, $asset_id, $version_id, $external_id);

      case 'thumbnail_uri_remote':
        return $this->getRemoteThumbnailUri($external_id, $this->getValidFilename($asset), $version_id);

      case 'file':
        return $this->assetFileHelper->downloadFile(
          $media,
          $this,
          $asset,
          $asset_id
        );

      case 'embeds':
        return $asset['embeds'];

      case 'image_properties':
        return $asset['file_properties']['image_properties'];

      case 'format_type':
        return $asset['file_properties']['format_type'];

      case 'format':
        return $asset['file_properties']['format'];

      case 'video_properties':
        return $asset['file_properties']['video_properties'];

      case 'created_date':
      case 'last_update_date':
      case 'file_upload_date':
      case 'deleted_date':
        return $asset[$attribute_name] ? $this->transformMetadataForStorage($asset[$attribute_name], 'datetime', $field_definition) : NULL;

      case 'expiration_date':
      case 'release_date':
        return $asset['security'][$attribute_name] ? $this->transformMetadataForStorage($asset['security'][$attribute_name], 'datetime', $field_definition) : NULL;

      case 'is_asset_available':
        return $asset['released_and_not_expired'];

      default:
        if (!array_key_exists($attribute_name, $asset['metadata']['fields'])) {
          return NULL;
        }
        $value = $asset['metadata']['fields'][$attribute_name];
        if (count($asset['metadata']['fields'][$attribute_name]) === 0) {
          return NULL;
        }

        $is_multiple = $field_definition && $field_definition->getFieldStorageDefinition()->isMultiple();

        // Handle entity reference fields: resolve metadata values to target
        // IDs. This must happen before transformMetadataForStorage to avoid
        // string truncation.
        if ($field_definition !== NULL && $field_definition->getType() === 'entity_reference') {
          return $this->entityReferenceResolver->resolve($value, $field_definition);
        }

        if (isset($asset['metadata_info']) && $field_definition !== NULL) {
          $metadata_type = self::getMetadataFieldType($asset['metadata_info'], $attribute_name);
          if ($metadata_type !== NULL) {
            $value = $this->transformMetadataForStorage($value, $metadata_type, $field_definition);
          }
        }
        return $is_multiple ? $value : implode(', ', $value);
    }
  }

  /**
   * Transforms metadata values for field storage.
   *
   * @param string|array $value
   *   The metadata's value.
   * @param string $metadata_type
   *   The metadata's type.
   * @param \Drupal\Core\Field\FieldDefinitionInterface|null $field_definition
   *   The field definition, if metadata is mapped to a field.
   *
   * @return string|array
   *   The transformed metadata values.
   */
  private function transformMetadataForStorage($value, string $metadata_type, ?FieldDefinitionInterface $field_definition): string|array {
    if ($field_definition === NULL) {
      return $value;
    }
    $field_type = $field_definition->getType();
    $field_storage_definition = $field_definition->getFieldStorageDefinition();

    if ($field_type === 'string') {
      $max_length = $field_definition->getSetting('max_length');
      if (is_array($value)) {
        $value = array_map(function ($value) use ($max_length) {
          return $this->formatStringValues($value, $max_length);
        }, $value);
      }
      else {
        $value = $this->formatStringValues($value, $max_length);
      }
    }

    if (in_array($metadata_type, ['date', 'datetime'])) {
      $source_format = $metadata_type === 'date' ? 'Y-m-d' : \DateTimeInterface::ATOM;
      if ($field_type === 'datetime') {
        $datetime_type = $field_storage_definition->getSetting('datetime_type');
        $format = $datetime_type === DateTimeItem::DATETIME_TYPE_DATETIME ? DateTimeItemInterface::DATETIME_STORAGE_FORMAT : DateTimeItemInterface::DATE_STORAGE_FORMAT;
      }
      elseif ($field_type === 'timestamp') {
        $format = 'U';
      }
      else {
        return $value;
      }

      if (is_array($value)) {
        $value = array_map(function ($value) use ($source_format, $format) {
          return $this->formatDateForDateField($value, $source_format, $format);
        }, $value);
      }
      else {
        $value = $this->formatDateForDateField($value, $source_format, $format);
      }
    }

    return $value;
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state): array {
    $form = parent::buildConfigurationForm($form, $form_state);
    $form['source_field']['#default_value'] = MediaSourceField::SOURCE_FIELD_NAME;
    $form['source_field']['#disabled'] = TRUE;
    $description = $this->t('Please enable this option if you wish to serve assets from the Drupal file system. Otherwise, leave it unchecked to serve assets from the Widen CDN URL.');

    // Check for existing media items and locally-downloaded files to control
    // form element availability.
    $media_type_id = $form_state->getFormObject()->getEntity()->id();
    $has_data = $this->hasMediaItems($media_type_id);
    $local_file_field = $this->getLocalFileAssetField();
    $media_with_local_files = $this->entityTypeManager->getStorage('media')->getQuery()
      ->condition('bundle', $media_type_id)
      ->condition($local_file_field, NULL, 'IS NOT NULL')
      ->range(0, 1)
      ->accessCheck(FALSE)
      ->execute();
    $has_local_data = !empty($media_with_local_files);

    // Rendering method for assets.
    // By default, the media source serves assets from the Widen CDN URL.
    // When the "Download and sync assets" option is enabled,
    // the media source will download assets from Widen and serve them from the
    // Drupal file system. Enabling this option may increase load times for
    // media items, but allows for better integration with Drupal's file
    // handling capabilities, such as image styles and access control.
    // Disable the checkbox when media items exist but none are downloaded yet,
    // unless a uri_scheme is already configured — the user must first choose
    // an upload destination before enabling downloads.
    $form['download_assets'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Download and sync assets'),
      '#description' => $description,
      '#default_value' => $this->configuration['download_assets'],
      '#disabled' => $has_data && !$has_local_data,
    ];

    // Option to preserve original filename case when downloading assets.
    $form['preserve_filename_case'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Preserve original filename case'),
      '#description' => [
        '#theme' => 'item_list',
        '#items' => [
          $this->t('When enabled, downloaded filenames will retain their original mixed-case format (e.g., "MyDocument.PDF"). When disabled, filenames are converted to lowercase (e.g., "mydocument.pdf").'),
          $this->t('Note: This setting only affects media items created after the change; existing media items are not updated.'),
        ],
      ],
      '#default_value' => $this->getPreserveFilenameCase(),
    ];
    // When locally-downloaded media items exist, only show
    // preserve_filename_case when download_assets is enabled. Otherwise,
    // always show it so users can configure it before downloading.
    if ($has_local_data) {
      $form['preserve_filename_case']['#states'] = [
        'visible' => [
          ':input[name="source_configuration[download_assets]"]' => ['checked' => TRUE],
        ],
      ];
    }

    // Support public and private file systems.
    // Private file storage has significantly more overhead than public files,
    // but allows restricted access to files within this field.
    $form['uri_scheme'] = [
      '#type' => 'radios',
      '#title' => $this->t('Upload destination'),
      '#description' => $this->t('Select where the final files should be stored. Private file storage has significantly more overhead than public files, but allows restricted access to files within this field.'),
      '#options' => $this->streamWrapperManager->getNames(StreamWrapperInterface::WRITE_VISIBLE),
      '#default_value' => $this->getUriScheme(),
      '#disabled' => $has_local_data,
    ];
    // When locally-downloaded media items exist, uri_scheme is always visible
    // so users can see the current upload destination. Otherwise, show it only
    // when download_assets is enabled.
    if ($has_local_data) {
      $form['uri_scheme']['#states'] = [
        'visible' => [
          ':input[name="source_configuration[download_assets]"]' => ['checked' => TRUE],
        ],
      ];
    }

    // Only for Image plugin.
    if (isset($this->derivativePlugin) && $this->derivativePlugin->getPluginId() === 'image') {
      // Support custom file extensions.
      $form['file_extensions'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Allowed file extensions'),
        '#default_value' => $this->configuration['file_extensions'] ?? '',
        '#element_validate' => [[static::class, 'validateExtensions']],
        '#states' => [
          'visible' => [
            ':input[name="source_configuration[download_assets]"]' => ['checked' => TRUE],
          ],
        ],
      ];
      $form['file_extensions']['#description'] = [
        '#theme' => 'item_list',
        '#items' => [
          $this->t('Separate extensions with a comma or space. Each extension can contain alphanumeric characters, ".", and "_", and must start and end with an alphanumeric character.'),
          $this->t('If left empty, all image file extensions supported by Acquia DAM will be accepted. If set, assets with extensions not listed here will be created using the Generic media type instead.'),
          $this->t('Note: This setting only affects media items created after the change; existing media items are not updated.'),
        ],
      ];
    }

    return $form;
  }

  /**
   * Form API callback.
   *
   * This function is assigned as an #element_validate callback in
   * fieldSettingsForm().
   *
   * This doubles as a convenience clean-up function and a validation routine.
   * Commas are allowed by the end-user, but ultimately the value will be stored
   * as a space-separated list for compatibility with the 'FileExtension'
   * constraint.
   */
  public static function validateExtensions($element, FormStateInterface $form_state) {
    if (!empty($element['#value'])) {
      $extensions = preg_replace('/([, ]+\.?)/', ' ', trim(strtolower($element['#value'])));
      $extension_array = array_unique(array_filter(explode(' ', $extensions)));
      $extensions = implode(' ', $extension_array);
      if (!preg_match('/^([a-z0-9]+([._][a-z0-9])* ?)+$/', $extensions)) {
        $form_state->setError($element, new TranslatableMarkup("The list of allowed extensions is not valid. Allowed characters are a-z, 0-9, '.', and '_'. The first and last characters cannot be '.' or '_', and these two characters cannot appear next to each other. Separate extensions with a comma or space."));
      }
      else {
        $form_state->setValueForElement($element, $extensions);
      }
    }
  }

  /**
   * Checks whether there are media items using this source configuration.
   *
   * @param string $media_type_id
   *   The media type ID.
   *
   * @return bool
   *   TRUE if there are media items, FALSE otherwise.
   */
  protected function hasMediaItems(string $media_type_id): bool {
    $media_storage = $this->entityTypeManager->getStorage('media');
    $media_ids = $media_storage->getQuery()
      ->condition('bundle', $media_type_id)
      ->range(0, 1)
      ->accessCheck(FALSE)
      ->execute();

    return !empty($media_ids);
  }

  /**
   * {@inheritdoc}
   */
  public function getSourceFieldValue(MediaInterface $media): array {
    $items = $media->get($this->getSourceFieldName());
    if ($items->isEmpty()) {
      return [
        'asset_id' => '',
        'version_id' => '',
        'external_id' => '',
      ];
    }
    $field_item = $items->first();
    assert($field_item instanceof AssetItem);
    // The ::getValue method on FieldItem only returns an array where properties
    // have been initiated with a value. It does not return properties that have
    // no value. Using ::toArray ensures the result has `version_id`, which may
    // be empty when a media item is first saved.
    return $field_item->toArray();
  }

  /**
   * {@inheritdoc}
   */
  public function createSourceField(MediaTypeInterface $type) {
    return $this->getSourceFieldDefinition($type);
  }

  /**
   * {@inheritdoc}
   */
  public function getSourceFieldDefinition(MediaTypeInterface $type) {
    return MediaSourceField::getFieldDefinition('media', $type->id(), $type->label());
  }

  /**
   * {@inheritdoc}
   */
  protected function getSourceFieldName() {
    return MediaSourceField::SOURCE_FIELD_NAME;
  }

  /**
   * Returns the remote URI of the thumbnail image for the given asset.
   *
   * The proper embed code for the remote thumbnail image is generated by
   * EmbedCodeFactory.
   *
   * @param string $external_id
   *   The external ID of the asset.
   * @param string $filename
   *   The filename of the asset.
   * @param string $version_id
   *   The asset version UUID. Appended as ?v= to bust CDN caches when the
   *   asset is updated to a new finalized version, consistent with the ?v=
   *   pattern used across all other DAM embed URL types (audio, video, PDF).
   *
   * @return string|null
   *   The remote URI to the thumbnail file. NULL if any problem occurred.
   */
  protected function getRemoteThumbnailUri(string $external_id, string $filename, string $version_id = '') {
    if (self::$damDomainName === NULL) {
      self::$damDomainName = strtok($this->authService->getDomain(), '.');
    }
    $embed_code_url = 'https://' . self::$damDomainName . '.widen.net';

    $url = "{$embed_code_url}/content/{$external_id}/web/{$filename}";

    if ($version_id !== '') {
      $url .= '?v=' . $version_id;
    }

    return $url;
  }

  /**
   * Handles local thumbnail images in general.
   *
   * Downloads the latest preview for the given asset version and stores it in
   * the asset's local thumbnail directory, reusing the File entity the media
   * already references (and re-pointing it when the DAM asset is renamed).
   * Stale files from earlier versions are removed with the directory. Because
   * the preview is always fetched for the version being saved, the stored
   * thumbnail never goes stale; no persistent state is required.
   *
   * The method runs twice within a single media save - once from
   * hook_media_presave() and once from core's thumbnail refresh
   * (Media::prepareSave()). A request-scoped memo prevents the second call
   * from re-downloading the same asset version.
   *
   * @param \Drupal\media\MediaInterface $media
   *   The media entity whose thumbnail is being resolved.
   * @param string $asset_id
   *   The asset UUID.
   * @param string $version_id
   *   The asset version UUID.
   * @param string $external_id
   *   The external ID of the asset.
   *
   * @return string|null
   *   The local URI to the thumbnail file. NULL if any problem occurred.
   *
   * @throws \GuzzleHttp\Exception\GuzzleException
   *
   * @see \Drupal\media\Plugin\media\Source\OEmbed::getLocalThumbnailUri
   */
  public function getLocalThumbnailUri(MediaInterface $media, string $asset_id, string $version_id, string $external_id): ?string {
    $asset_directory = 'public://acquia_dam_thumbnails/' . $asset_id;

    // Request-scoped memo: a thumbnail for this asset/version was already
    // materialized earlier in this request (e.g. by core's thumbnail refresh
    // before hook_media_presave() runs). Nothing has changed since, so reuse.
    $generated = $this->thumbnailGeneratedForVersion[$asset_id] ?? NULL;
    if (is_array($generated)
      && $generated['version'] === $version_id
      && $this->fileSystem->realpath($generated['uri'] ?? '') !== FALSE
      && $this->fileRepository->loadByUri($generated['uri']) instanceof FileInterface) {
      return $generated['uri'];
    }

    // Get the asset data.
    $asset_data = $this->fetchAssetData($asset_id, $version_id);
    if ($asset_data === NULL) {
      return $this->existingThumbnailUri($media, $asset_directory);
    }

    // Get filename from the asset data.
    $filename = $this->getValidFilename($asset_data);
    if ($filename === NULL) {
      $this->damLoggerChannel->error(sprintf(
        'Unable to determine a valid filename for the thumbnail of asset "%s"',
        $asset_id,
      ));

      return $this->existingThumbnailUri($media, $asset_directory);
    }

    // The /web/ endpoint returns an image preview regardless of the source
    // asset type. Force a .png extension so the File entity's MIME type
    // matches an image and stays eligible for image-style processing.
    $filename = pathinfo($filename, PATHINFO_FILENAME) . '.png';

    $local_thumbnail_uri = $asset_directory . DIRECTORY_SEPARATOR . $filename;

    // Get remote thumbnail URL.
    $remote_thumbnail_url = $this->getRemoteThumbnailUri($external_id, $filename, $version_id);

    // Download the bytes BEFORE touching local files, so a failed download
    // never destroys the existing thumbnail.
    try {
      $response = $this->httpClient->request('GET', $remote_thumbnail_url);
    }
    catch (TransferException $e) {
      $this->damLoggerChannel->error(sprintf('Unable to fetch thumbnail image data from %s: %s %s',
        $remote_thumbnail_url,
        get_class($e),
        $e->getMessage()
      ));

      return $this->existingThumbnailUri($media, $asset_directory);
    }

    if ($response->getStatusCode() !== 200) {
      $this->damLoggerChannel->error(sprintf('Widen API responded with a non-200 status code at "%s"',
        $remote_thumbnail_url
      ));

      return $this->existingThumbnailUri($media, $asset_directory);
    }

    $thumbnail_content = (string) $response->getBody();
    if ($thumbnail_content === '') {
      $this->damLoggerChannel->error(sprintf('Widen API returned an empty thumbnail at "%s"',
        $remote_thumbnail_url
      ));

      return $this->existingThumbnailUri($media, $asset_directory);
    }

    // Create or update the managed thumbnail File entity. The existing entity
    // is reused and re-pointed when the media already owns one, otherwise a
    // fresh entity is created.
    $file_entity = $this->assetFileHelper->createOrUpdateThumbnailFile($media, $asset_directory, $local_thumbnail_uri, $thumbnail_content);
    if (!$file_entity instanceof FileInterface) {
      return $this->existingThumbnailUri($media, $asset_directory);
    }

    $this->thumbnailGeneratedForVersion[$asset_id] = [
      'version' => $version_id,
      'uri' => $local_thumbnail_uri,
    ];

    return $local_thumbnail_uri;
  }

  /**
   * Returns the URI of the thumbnail the media currently references.
   *
   * Only a thumbnail the module owns (located inside the asset directory) is
   * returned. The shared default media icon or any other external file is
   * ignored, so a failed refresh never falls back to a file we do not manage.
   *
   * @param \Drupal\media\MediaInterface $media
   *   The media entity.
   * @param string $asset_directory
   *   The asset thumbnail directory URI.
   *
   * @return string|null
   *   The existing owned thumbnail URI, or NULL.
   */
  protected function existingThumbnailUri(MediaInterface $media, string $asset_directory): ?string {
    $field_items = $media->get('thumbnail');
    if ($field_items->isEmpty() || !($file_entity = $field_items->first()->entity) instanceof FileInterface) {
      return NULL;
    }

    $uri = $file_entity->getFileUri();
    if (!is_string($uri) || !str_starts_with($uri, $asset_directory . '/')) {
      return NULL;
    }

    return $uri;
  }

  /**
   * Formats date coming from DAM to save into storage.
   *
   * @param string $value
   *   Date string coming from API in ISO8601 format.
   * @param string $source_format
   *   The source date time format.
   * @param string $format
   *   The date time format.
   *
   * @return string
   *   The formatted date.
   */
  protected function formatDateForDateField(string $value, string $source_format, string $format): string {
    $system_date = $this->configFactory->get('system.date');

    try {
      $date = DrupalDateTime::createFromFormat(
        $source_format,
        $value,
        new \DateTimeZone($system_date->get('timezone.default')),
        [
          // We do not want to validate the format. Incoming ISO8601 has the Z
          // timezone offset, while PHP may return +00:00 when comparing the
          // output with the `P` option.
          'validate_format' => FALSE,
        ]
      );
      // If the format did not include an explicit time portion, then the time
      // will be set from the current time instead. Provide a default for
      // consistent values.
      if (!str_contains($value, 'T')) {
        $date->setDefaultDateTime();
      }
    }
    catch (\InvalidArgumentException | \UnexpectedValueException $exception) {
      return $value;
    }
    return $date->format($format);
  }

  /**
   * Cuts last part of the string if it is longer than allowed.
   *
   * @param string $value
   *   String value.
   * @param int $max_length
   *   Allowed max length on field.
   *
   * @return string
   *   Formatted string.
   */
  protected function formatStringValues(string $value, int $max_length): string {
    if ($max_length < strlen($value)) {
      return Unicode::truncate($value, $max_length - 3, TRUE, TRUE);
    }
    return $value;
  }

  /**
   * Sets the asset data.
   *
   * @param array $data
   *   The asset data.
   */
  public function setAssetData(array $data) {
    $this->assetData = $data;
  }

  /**
   * Utility method to bridge over conceptual differences.
   *
   * Widen's liberal asset naming requirements do not guarantee that
   * `$asset_data['filename']` always contains a valid filename. However, some
   * of our operations do require such one, thus we play on the safe side.
   *
   * @param array $asset_data
   *   The asset data.
   *
   * @return string|null
   *   A valid filename together with its file extension or NULL on failure.
   *
   * @throws \RuntimeException
   */
  public function getValidFilename(array $asset_data): ?string {
    $result = NULL;

    if (!$asset_data) {
      return $result;
    }

    // Check if original case preservation is enabled.
    $preserve_case = $this->configuration['preserve_filename_case'] ?? FALSE;
    // Use lowercase-only validation.
    $validity_pattern = '/^[a-z0-9_](?:[a-z0-9._-]*[a-z0-9_])?\.[a-z0-9]{2,}$/';
    // Use case-insensitive pattern if preserving case.
    if ($preserve_case) {
      $validity_pattern = '/^[a-zA-Z0-9_](?:[a-zA-Z0-9._-]*[a-zA-Z0-9_])?\.[a-zA-Z0-9]{2,}$/';
    }

    // First rely on the human label of the asset.
    if (isset($asset_data['filename'])) {
      // Replace spaces with hyphens, optionally lowercase.
      $result = preg_replace('/\s/', '-', $preserve_case ? $asset_data['filename'] : strtolower($asset_data['filename']));

      // If it's entirely valid, then use that as it is.
      if (preg_match($validity_pattern, $result) === 1) {
        return $result;
      }

      // If not, then let's try to obtain from the embed URL.
      if (isset($asset_data['embeds']['templated']['url'])) {
        $embed_url_parts = parse_url($asset_data['embeds']['templated']['url']);

        if ($path = $embed_url_parts['path']) {
          $filename = pathinfo($path, PATHINFO_FILENAME) . '.' . pathinfo($path, PATHINFO_EXTENSION);
          $result = $preserve_case ? $filename : strtolower($filename);

          if (preg_match($validity_pattern, $result) === 1) {
            return $result;
          }
        }
      }

      // From here we need to compose an output from different sources.
      $result_parts = [];

      // If the label fits only to be a filename but file extension is invalid.
      $name_pattern = $preserve_case ? '/^([a-zA-Z0-9](?:[a-zA-Z0-9._-]*[a-zA-Z0-9]){2,})\./' : '/^([a-z0-9](?:[a-z0-9._-]*[a-z0-9]){2,})\./';
      if (preg_match($name_pattern, $result, $matches) === 1) {
        $result_parts['name'] = $matches[1];
      }

      // Continue searching if it's still undetermined.
      if (!isset($result_parts['name'])) {

        // As a last resort, fallback to external ID as name part.
        if (isset($asset_data['external_id'])) {
          $result_parts['name'] = $asset_data['external_id'];
        }
      }

      // If no file extension but the asset label fits to be one, then use it.
      unset($matches);
      $ext_pattern = $preserve_case ? '/\.([a-zA-Z0-9_-]{2,})$/' : '/\.([a-z0-9_-]{2,})$/';
      if (preg_match($ext_pattern, $asset_data['filename'], $matches) === 1) {
        $result_parts['extension'] = $matches[1];
      }

      // As last resort fallback to the file format which might also work.
      elseif (!isset($result_parts['extension']) && isset($asset_data['file_properties']['format'])) {
        $result_parts['extension'] = $preserve_case ? $asset_data['file_properties']['format'] : strtolower($asset_data['file_properties']['format']);
      }

      $result = implode('.', $result_parts);

      if (preg_match($validity_pattern, $result) === 1) {
        return $result;
      }
    }

    // Otherwise leave some traces in Watchdog about the failure.
    if (isset($asset_data['id'])) {

      // @todo Needed only to make `AssetTest::testGetValidFilename()` to pass.
      if ($this->damLoggerChannel) {
        $this->damLoggerChannel->error($this->t('Unable to deduce a valid filename for asset %asset_id.', [
          '%asset_id' => $asset_data['id'],
        ]));
      }

      return $result;
    }

    // Reaching this point is fatal.
    throw new \RuntimeException('Insufficient amount of asset data was received to deduce a valid filename.');
  }

  /**
   * Gets the field type for a metadata field.
   *
   * @param array $metadata_info
   *   The asset's metadata info.
   * @param string $field_name
   *   The metadata field name.
   *
   * @return string|null
   *   The field type.
   */
  private static function getMetadataFieldType(array $metadata_info, string $field_name): ?string {
    $mapping = [];
    foreach ($metadata_info['field_set_fields'] as $field) {
      $mapping[$field['key']] = $field['type'];
    }
    return $mapping[$field_name] ?? NULL;
  }

  /**
   * Get the active field name from the derivative plugin.
   *
   * @return string
   *   The field name.
   */
  public function getActiveFieldName(): string {
    return $this->derivativePlugin->getActiveFieldName();
  }

  /**
   * Get field formatter settings for the specified field name.
   *
   * @param string $managed_field_name
   *   Name of the managed field (asset, image, file, etc).
   *
   * @return array
   *   The field configuration.
   */
  public function getFormatterSettings($managed_field_name): array {
    return $this->derivativePlugin->getFormatter($managed_field_name);
  }

  /**
   * Get the active local field name from the derivative plugin.
   *
   * @return string
   *   The field name.
   */
  public function getLocalFileAssetField(): string {
    return $this->derivativePlugin->getLocalFileAssetField();
  }

  /**
   * Helper function to swap asset fields for a provided view display.
   *
   * @param \Drupal\Core\Config\Config|\Drupal\Core\Entity\Display\EntityViewDisplayInterface $view_display
   *   Current view display to swap fields.
   * @param string $existing_field_name
   *   Existing field to disable in the display.
   * @param string $active_field_name
   *   Name of the (newly) active field.
   * @param array $active_field
   *   Settings for the (newly) active field.
   *
   * @return \Drupal\Core\Config\Config|\Drupal\Core\Entity\Entity\EntityViewDisplay
   *   This method can be used for both Config objects and Entity View Displays.
   */
  public function swapAssetFields(Config|EntityViewDisplay $view_display, string $existing_field_name, string $active_field_name, array $active_field): Config|EntityViewDisplay {
    return $this->derivativePlugin->swapAssetFields($view_display, $existing_field_name, $active_field_name, $active_field);
  }

  /**
   * Helper method to update default and media library view display.
   *
   * @param \Drupal\Core\Entity\Display\EntityViewDisplayInterface $view_display
   *   Current view display to swap fields.
   *
   * @return \Drupal\Core\Entity\Entity\EntityViewDisplay
   *   This method can be used for both Config objects and Entity View Displays.
   */
  public function updateViewDisplay(EntityViewDisplay $view_display): EntityViewDisplay {
    return $this->derivativePlugin->updateViewDisplay($view_display);
  }

  /**
   * Fetches asset data from the DAM.
   *
   * @param string $asset_id
   *   The asset ID.
   * @param string|null $version_id
   *   The version ID.
   *
   * @return array|null
   *   The asset data or NULL if an error occurred.
   */
  private function fetchAssetData(string $asset_id, ?string $version_id = ''): ?array {
    // Type cast the version ID to string to ensure compatibility.
    $version_id = (string) $version_id;
    if ($this->assetData === []) {
      try {
        return $this->clientFactory->getSiteClient()->getAsset($asset_id, $version_id);
      }
      catch (\Exception $exception) {
        $this->damLoggerChannel->error(sprintf(
            'Following error occurred while trying to get asset from dam. Asset: %s, error: %s',
            $asset_id,
            $exception->getMessage()
          )
        );
        return NULL;
      }
    }
    return $this->assetData;
  }

  /**
   * Processes tokens for the asset media type.
   *
   * @param array $tokens
   *   The tokens to process.
   * @param \Drupal\media\MediaInterface $media
   *   The media entity.
   *
   * @return array
   *   The token replacements.
   */
  public function processTokens(array $tokens, MediaInterface $media): array {
    return $this->derivativePlugin->processTokens($tokens, $media);
  }

  /**
   * Get asset status in DAM.
   *
   * @param \Drupal\media\MediaInterface $media_item
   *   The media item which DAM asset needs to be checked.
   *
   * @return \Drupal\acquia_dam\Enum\AssetStatus|null
   *   The asset status enum or NULL if asset ID is not set.
   */
  public function getStatus(MediaInterface $media_item): ?AssetStatus {
    $asset_field = $media_item->get(MediaSourceField::SOURCE_FIELD_NAME)->first();
    if (!$asset_field instanceof AssetItem || $asset_field->isEmpty()) {
      $this->damLoggerChannel->error($this->t('Media item with ID %media_item_id is either not an Acquia DAM media type or does not have an asset ID set, which is unexpected.', [
        '%media_item_id' => $media_item->id(),
      ]), ['link' => $media_item->toLink($this->t('View'))->toString()]);

      // Return NULL if the media item has no asset ID set.
      return NULL;
    }

    // Get the asset ID and version ID from the field value.
    $asset_ids = $asset_field->getValue();
    $asset_data = $this->fetchAssetData($asset_ids['asset_id'], $asset_ids['version_id']);

    return $asset_data ? AssetStatus::getStatusFromAssetData($asset_data) : AssetStatus::DELETED;
  }

}
