<?php

declare(strict_types=1);

namespace Drupal\acquia_dam\Hook;

use Drupal\acquia_dam\AssetVersionResolver;
use Drupal\acquia_dam\BundleFieldMapService;
use Drupal\acquia_dam\Entity\ImageAltTextField;
use Drupal\acquia_dam\Entity\ManagedFileField;
use Drupal\acquia_dam\Entity\ManagedImageField;
use Drupal\acquia_dam\Entity\MediaSourceField;
use Drupal\acquia_dam\IntegrationLinkRegister;
use Drupal\acquia_dam\ImageStyleHelper;
use Drupal\acquia_dam\Plugin\Field\FieldType\AssetItem;
use Drupal\acquia_dam\Plugin\media\Source\Asset;
use Drupal\acquia_dam\Service\Y2038CompatibilityService;
use Drupal\Component\Utility\Unicode;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Config\Config;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\Display\EntityViewDisplayInterface;
use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\WidgetPluginManager;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\file\FileUsage\FileUsageInterface;
use Drupal\media\Entity\MediaType;
use Drupal\media\MediaInterface;
use Drupal\media\MediaTypeInterface;

/**
 * Media entity hook implementations for the Acquia DAM module.
 *
 * Covers all hooks related to media and media_type entity lifecycle events.
 */
class AcquiaDamMediaHooks {

  use StringTranslationTrait;

  /**
   * Constructs an AcquiaDamMediaHooks object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager.
   * @param \Drupal\Core\Entity\EntityFieldManagerInterface $entityFieldManager
   *   The entity field manager.
   * @param \Drupal\acquia_dam\IntegrationLinkRegister $integrationLinkRegister
   *   The integration link register service.
   * @param \Drupal\Core\Logger\LoggerChannelInterface $logger
   *   The logger channel for acquia_dam.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $moduleHandler
   *   The module handler.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory.
   * @param \Drupal\Core\Messenger\MessengerInterface $messenger
   *   The messenger service.
   * @param \Drupal\Core\Session\AccountInterface $currentUser
   *   The current user.
   * @param \Drupal\Core\Cache\CacheBackendInterface $acquiaDamCache
   *   The acquia_dam cache bin.
   * @param \Drupal\Core\File\FileSystemInterface $fileSystem
   *   The file system service.
   * @param \Drupal\acquia_dam\Service\Y2038CompatibilityService $y2038Compatibility
   *   The Y2038 compatibility service.
   * @param \Drupal\acquia_dam\BundleFieldMapService $bundleFieldMap
   *   The bundle field map service.
   * @param \Drupal\acquia_dam\AssetVersionResolver $assetVersionResolver
   *   The asset version resolver.
   * @param \Drupal\file\FileUsage\FileUsageInterface $fileUsage
   *   The file usage service.
   * @param \Drupal\Core\Field\WidgetPluginManager $fieldWidgetManager
   *   The field widget manager.
   * @param \Drupal\acquia_dam\ImageStyleHelper $imageStyleHelper
   *   The image style helper service.
   */
  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly EntityFieldManagerInterface $entityFieldManager,
    private readonly IntegrationLinkRegister $integrationLinkRegister,
    private readonly LoggerChannelInterface $logger,
    private readonly ModuleHandlerInterface $moduleHandler,
    private readonly ConfigFactoryInterface $configFactory,
    private readonly MessengerInterface $messenger,
    private readonly AccountInterface $currentUser,
    private readonly CacheBackendInterface $acquiaDamCache,
    private readonly FileSystemInterface $fileSystem,
    private readonly Y2038CompatibilityService $y2038Compatibility,
    private readonly BundleFieldMapService $bundleFieldMap,
    private readonly AssetVersionResolver $assetVersionResolver,
    private readonly FileUsageInterface $fileUsage,
    private readonly WidgetPluginManager $fieldWidgetManager,
    private readonly ImageStyleHelper $imageStyleHelper,
  ) {}

  /**
   * Implements hook_ENTITY_TYPE_presave() for media_type entities.
   */
  #[Hook('media_type_presave')]
  public function mediaTypePresave(MediaTypeInterface $media_type): void {
    // Update the field formatters and settings for acquia_dam
    // media type only and the media type is not syncing.
    if (!($media_type->getSource() instanceof Asset) || $media_type->isSyncing()) {
      return;
    }

    $media_type_id = $media_type->id();
    $source_configuration = $media_type->get('source_configuration');
    $download_assets = $source_configuration['download_assets'] ?? FALSE;

    // Check if download_assets setting has changed for existing media types.
    $original_media_type = $this->getOriginalMediaType($media_type);
    $original_source_configuration = $original_media_type?->get('source_configuration') ?? [];
    $download_assets_unchanged = isset($original_source_configuration['download_assets'])
      && $original_source_configuration['download_assets'] == $download_assets;

    // Only update view modes if the download_assets setting has changed.
    if (!$download_assets_unchanged) {
      $context = 'view';
      $fields = array_filter(
        $this->entityFieldManager->getFieldDefinitions('media', $media_type->getOriginalId()),
        function (FieldDefinitionInterface $field_definition) use ($context) {
          return (
            $field_definition->isDisplayConfigurable($context)
            && $field_definition instanceof BaseFieldDefinition
            && $field_definition->getProvider() === 'acquia_dam'
          );
        }
      );

      // The media_library view mode uses a different rendering system,
      // so changes to the media type, such as enabling the download & sync
      // option, do not require updates to the media_library view mode.
      $config_names = array_filter(
        $this->configFactory->listAll('core.entity_view_display.media.' . $media_type_id),
        fn($config_name) => substr($config_name, -14) !== '.media_library'
      );

      $updated_view_modes = [];
      foreach ($config_names as $config_name) {
        $view_mode_config = $this->configFactory->getEditable($config_name);
        assert($view_mode_config instanceof Config);

        // Update all fields that match acquia DAM fields.
        $content_region = $view_mode_config->get('content');

        // If there isn't exactly one acquia_dam field in the content region,
        // bail out.
        $existing_field = array_intersect(array_keys($fields), array_keys($content_region));
        if (count($existing_field) !== 1) {
          continue;
        }

        // Get active field settings & field to display/hide.
        $source = $media_type->getSource();
        assert($source instanceof Asset);
        $active_field_name = $source->getActiveFieldName();
        $active_field = $source->getFormatterSettings($active_field_name);
        $existing_field = array_shift($existing_field);
        if ($existing_field == $active_field_name) {
          continue;
        }
        $view_mode_config = $source->swapAssetFields($view_mode_config, $existing_field, $active_field_name, $active_field);
        $view_mode_config->save();

        // Collect the updated view mode name.
        $updated_view_modes[] = preg_replace('/^(.*)\.(\w+)$/', '$2', $config_name);
      }

      // No update was necessary, nothing has changed, so we are done.
      if (!empty($updated_view_modes)) {
        if ($this->moduleHandler->moduleExists('field_ui') && $this->currentUser->hasPermission('administer media display')) {
          $this->messenger->addMessage($this->t('The media <em>@media</em> and its associated <a href="@url">view modes</a> has been updated.', [
            '@url' => Url::fromRoute('entity.entity_view_display.media.default', ['media_type' => $media_type_id])
              ->toString(),
            '@media' => $media_type->label(),
          ]));
        }

        $this->logger->info('The formatter of old fields have been replaced with the one of %field_new on all view modes of %media_type which were necessary to update: @list_of_updated_view_modes', [
          '%field_new' => $active_field,
          '%media_type' => $media_type_id,
          '@list_of_updated_view_modes' => implode(', ', $updated_view_modes),
        ]);
      }
    }

    $original_field_map = [];
    if (!$media_type->isNew() && ($original_media_type = $this->getOriginalMediaType($media_type))) {
      $original_field_map = $original_media_type->getFieldMap();
    }

    $this->syncManagedImageFormDisplay($media_type);

    // Find timestamp fields that need BIGINT conversion (only changed
    // mappings).
    $fields_need_update = $this->y2038Compatibility->findFieldsNeedingBigintConversion($media_type, TRUE, $original_field_map);

    // Update fields to BIGINT if any were found.
    if (!empty($fields_need_update)) {
      $this->y2038Compatibility->ensureBigintForMappedDateFields($media_type, $fields_need_update);
    }
  }

  /**
   * Implements hook_ENTITY_TYPE_presave() for media entities.
   *
   * Act on a specific type of entity before it is created or updated:
   *   - Sets 'version_id' and 'external_id' properties.
   *   - Initiates downloading asset files locally.
   */
  #[Hook('media_presave')]
  public function mediaPresave(MediaInterface $media_entity): void {
    $source = $media_entity->getSource();

    // Skip if the source is not an Acquia DAM asset.
    if (!$source instanceof Asset) {
      return;
    }

    $this->capAltTextLength($media_entity);

    // Handle unavailable assets during presave.
    // When an asset is no longer available in Acquia DAM (deleted), we need to
    // unpublish the associated Drupal media entity to prevent access.
    $is_asset_available = $source->getMetadata($media_entity, 'is_asset_available');
    if (!$media_entity->isNew() || !$is_asset_available) {
      if (!$is_asset_available && $media_entity->isPublished()) {
        $asset_id = $media_entity->getSource()->getMetadata($media_entity, 'asset_id');
        $media_entity->setUnpublished();
        $this->logger->warning(
          'Asset %asset_id is unavailable in Acquia DAM. Media entity @mid has been unpublished.',
          ['%asset_id' => $asset_id, '@mid' => $media_entity->id()]
        );
      }
      return;
    }

    $source_field = $media_entity->get(MediaSourceField::SOURCE_FIELD_NAME);

    if ($source_field->isEmpty()) {
      return;
    }

    $source_field_item = $source_field->first();
    assert($source_field_item instanceof AssetItem);

    if (empty($source_field_item->version_id)) {
      $source_field_item->version_id = $this->assetVersionResolver
        ->getFinalizedVersion($source_field_item->asset_id);
    }

    if (empty($source_field_item->external_id)) {
      $source_field_item->external_id = $source->getMetadata($media_entity, 'external_id');
    }

    $source->getLocalThumbnailUri(
      $media_entity,
      $source_field_item->asset_id,
      $source_field_item->version_id,
      $source_field_item->external_id,
    );

    // If the media type specifies downloading the asset file itself too, then
    // fetch and save them locally in Drupal as a managed file.
    $media_type = MediaType::load($media_entity->bundle());
    $bundle_source_config = $media_type->get('source_configuration');

    if (isset($bundle_source_config['download_assets']) && $bundle_source_config['download_assets'] === TRUE) {
      if (!$source->getMetadata($media_entity, 'file')) {
        $this->logger->warning('Unable to create the local file of the asset for %media_id.', [
          '%media_id' => $media_entity->id(),
        ]);
      }
    }
  }

  /**
   * Returns the unsaved original of a media type being updated.
   *
   * Drupal core renamed how the storage exposes the original entity: up to
   * 11.1 it was a dynamic $entity->original property, from 11.2 onwards it is
   * set with EntityInterface::setOriginal() and only readable through
   * getOriginal() (the magic property access remains as a deprecated fallback).
   * property_exists($entity, 'original') therefore returns FALSE on 11.2+ and
   * must not be used to detect the original.
   *
   * @param \Drupal\media\MediaTypeInterface $media_type
   *   The media type being saved.
   *
   * @return \Drupal\media\MediaTypeInterface|null
   *   The original entity, or NULL when the entity is new or the original is
   *   not available on this core version.
   */
  private function getOriginalMediaType(MediaTypeInterface $media_type): ?MediaTypeInterface {
    if ($media_type->isNew()) {
      return NULL;
    }
    if (method_exists($media_type, 'getOriginal')) {
      $original = $media_type->getOriginal();
      return $original instanceof MediaTypeInterface ? $original : NULL;
    }
    // Drupal 9.5 - 11.1: dynamic property set by ConfigEntityStorage.
    return property_exists($media_type, 'original') || isset($media_type->original)
      ? $media_type->get('original')
      : NULL;
  }

  /**
   * Syncs the managed image field widget on the default form display.
   *
   * The managed image field is a bundle field, so it has no Field UI form
   * display entry and cannot be configured through the UI. Its form display
   * state on the default form display is derived from two media type
   * settings:
   * - "Download and sync assets" disabled: the field never receives data, so
   *   it is hidden.
   * - Enabled and selected as the crop image field: mirror what crop's
   *   hook_form_media_type_form_alter() does for configurable fields — set
   *   the focal point widget.
   *
   * Any other combination (downloads enabled with crop targeting another
   * field) leaves the form display untouched.
   *
   * Scope is deliberately limited to the default form display, matching the
   * requirement's reference to "Manage Form Display". Custom form modes are
   * intentionally NOT synced: widgets there remain whatever an administrator
   * configured.
   *
   * @param \Drupal\media\MediaTypeInterface $media_type
   *   The media type being saved.
   */
  private function syncManagedImageFormDisplay(MediaTypeInterface $media_type): void {
    $source_configuration = $media_type->get('source_configuration');
    $download_assets = (bool) ($source_configuration['download_assets'] ?? FALSE);
    $crop_image_field = (string) $media_type->getThirdPartySetting('crop', 'image_field');

    $field_definitions = $this->entityFieldManager->getFieldDefinitions('media', $media_type->id());
    // Presence of the managed image field implies an image-derivative bundle:
    // hook_entity_bundle_field_info() only defines it for those.
    $managed_field_present = isset($field_definitions[ManagedImageField::MANAGED_IMAGE_FIELD_NAME]);

    $widget_id = ManagedImageField::FOCAL_POINT_WIDGET_ID;
    $apply_focal_point = $download_assets
      && $managed_field_present
      && $crop_image_field === ManagedImageField::MANAGED_IMAGE_FIELD_NAME
      && $this->fieldWidgetManager->hasDefinition($widget_id);
    $hide = !$download_assets && $managed_field_present;

    if (!$apply_focal_point && !$hide) {
      return;
    }

    $display = EntityFormDisplay::load("media.{$media_type->id()}.default");
    if (!$display instanceof EntityFormDisplay) {
      // Form displays are created lazily; a bundle that has never had its
      // "Manage form display" page visited may not have one yet. Create the
      // default so the widget can be applied.
      if (!$apply_focal_point) {
        // Hiding is pointless on a display that does not exist yet.
        return;
      }
      $display = EntityFormDisplay::create([
        'targetEntityType' => 'media',
        'bundle' => $media_type->id(),
        'mode' => 'default',
        'status' => TRUE,
      ]);
    }

    if ($apply_focal_point) {
      $component = $display->getComponent(ManagedImageField::MANAGED_IMAGE_FIELD_NAME);
      if (($component['type'] ?? NULL) === $widget_id) {
        return;
      }

      $options = [];
      if ($component !== NULL && isset($component['settings'])) {
        $options['settings'] = $component['settings'];
      }
      // Place the on-site stored asset image at the top of the form display
      // when it gets enabled.
      $display->setComponent(ManagedImageField::MANAGED_IMAGE_FIELD_NAME, ['type' => $widget_id, 'weight' => 0] + $options);
      $display->save();
      $this->logger->info('The %widget widget has been applied to the %field field on the default media form display of %media_type.', [
        '%widget' => $widget_id,
        '%field' => ManagedImageField::MANAGED_IMAGE_FIELD_NAME,
        '%media_type' => $media_type->id(),
      ]);
    }
    elseif ($display->getComponent(ManagedImageField::MANAGED_IMAGE_FIELD_NAME) !== NULL) {
      $display->removeComponent(ManagedImageField::MANAGED_IMAGE_FIELD_NAME);
      $display->save();
      $this->logger->info('The %field field has been hidden on the default media form display of %media_type because asset downloads are disabled.', [
        '%field' => ManagedImageField::MANAGED_IMAGE_FIELD_NAME,
        '%media_type' => $media_type->id(),
      ]);
    }
  }

  /**
   * Keeps alt text within the field's length limit.
   *
   * Asset::transformMetadataForStorage() already caps values coming from DAM
   * metadata mapping, but alt text can also be set from the CKEditor media
   * dialog or programmatically, and those paths do not run entity validation.
   * This is the last line of defence before the value reaches a varchar
   * column, so it is what guarantees no SQLSTATE[22001] on save.
   *
   * The value is otherwise left exactly as given.
   *
   * @param \Drupal\media\MediaInterface $media_entity
   *   The media entity being saved.
   */
  private function capAltTextLength(MediaInterface $media_entity): void {
    $field_name = ImageAltTextField::IMAGE_ALT_TEXT_FIELD_NAME;
    if (!$media_entity->hasField($field_name)) {
      return;
    }
    $alt_field = $media_entity->get($field_name);
    if ($alt_field->isEmpty()) {
      return;
    }

    $max_length = (int) $media_entity->getFieldDefinition($field_name)
      ->getSetting('max_length');
    if ($max_length <= 0 || mb_strlen((string) $alt_field->value) <= $max_length) {
      return;
    }

    $media_entity->set(
      $field_name,
      Unicode::truncate((string) $alt_field->value, $max_length, TRUE, TRUE)
    );
    $this->logger->warning('Alt text for media %media_id exceeded @max characters and was truncated. Shorten the mapped DAM metadata field to avoid losing text.', [
      '%media_id' => $media_entity->id() ?? 'new',
      '@max' => $max_length,
    ]);
  }

  /**
   * Implements hook_ENTITY_TYPE_insert() for media entities.
   *
   * This hook runs once the entity has been stored. Note that its
   * implementations may not alter the stored entity data.
   *  - Register integration link on Acquia DAM.
   */
  #[Hook('media_insert')]
  public function mediaInsert(MediaInterface $media_entity): void {
    $source = $media_entity->getSource();
    if (!str_starts_with($source->getPluginId(), 'acquia_dam_asset')) {
      return;
    }
    // Do not attempt to insert media if there's no asset_id, e.g. when layout
    // builder is generating a sample entity.
    if (empty($media_entity->get('acquia_dam_asset_id')->first())) {
      return;
    }

    $asset_id = $media_entity->get('acquia_dam_asset_id')->first()->getValue();

    if (empty($asset_id['asset_id'])) {
      return;
    }

    $this->integrationLinkRegister->addIntegrationLinksList($asset_id['asset_id'], $media_entity);
  }

  /**
   * Implements hook_ENTITY_TYPE_delete() for media entities.
   *
   * Respond to entity deletion of a particular type. This hook runs once the
   * entity has been deleted from the storage.
   *  - Remove integration link from Acquia DAM when media gets deleted.
   *  - Delete the associated managed file / image entities.
   */
  #[Hook('media_delete')]
  public function mediaDelete(MediaInterface $media_entity): void {
    /** @var \Drupal\acquia_dam\Plugin\media\Source\Asset $source */
    $source = $media_entity->getSource();

    if (!$source instanceof Asset) {
      return;
    }

    $asset_id = $media_entity->get(MediaSourceField::SOURCE_FIELD_NAME)->first()->asset_id;

    if (!$asset_id) {
      return;
    }

    $this->acquiaDamCache->invalidateMultiple([
      'asset:' . $asset_id,
      'asset_versions:' . $asset_id,
    ]);

    if ($source->getDerivativeId() === 'image' && $this->moduleHandler->moduleExists('crop')) {
      if ($crops = $this->imageStyleHelper->getCrops($media_entity)) {
        foreach ($crops as $crop) {
          $crop->delete();
        }
      }
    }

    foreach ($this->integrationLinkRegister->getAllEntityUuuidsIntegratingAsset($asset_id) as $entity_uuid) {
      $this->integrationLinkRegister->addIntegrationToDeleteList($entity_uuid);
    }

    // Delete the associated managed file / image entities as well.
    foreach ([ManagedFileField::MANAGED_FILE_FIELD_NAME, ManagedImageField::MANAGED_IMAGE_FIELD_NAME, 'thumbnail'] as $field_name) {
      if (!$media_entity->hasField($field_name)) {
        continue;
      }

      $field_item = $media_entity->get($field_name)->first();

      if (!$field_item || $field_item->isEmpty()) {
        continue;
      }

      $storage_service = $this->entityTypeManager->getStorage('file');
      $file_entity = $storage_service->load($field_item->getValue()['target_id']);

      // Skip if the File entity is missing (e.g. residue from a prior install).
      if (!$file_entity) {
        continue;
      }

      $file_usage_data = $this->fileUsage->listUsage($file_entity);

      // Check if someone else also refers to the file: first remove our usage
      // from the array then compare the remainder.
      $module_name = 'acquia_dam';
      unset($file_usage_data[$module_name]);
      if (!empty($file_usage_data)) {
        $this->fileUsage->delete($file_entity, $module_name);
        continue;
      }

      $file_uri = $file_entity->getFileUri();
      $storage_service->delete([$file_entity]);
      // Remove the parent directory if it's empty after file deletion.
      if (!empty($file_uri)) {
        $parent_dir = dirname($this->fileSystem->realpath($file_uri));
        if (is_dir($parent_dir) && count(scandir($parent_dir)) === 2) {
          rmdir($parent_dir);
        }
      }
    }
  }

  /**
   * Implements hook_ENTITY_TYPE_view() for media entities.
   */
  #[Hook('media_view')]
  public function mediaView(array &$build, EntityInterface $entity, EntityViewDisplayInterface $display, string $view_mode): void {
    $pseudo_field_name = 'availability_publishing_status_comparison';

    if (!$display->getComponent($pseudo_field_name)) {
      return;
    }

    $build[$pseudo_field_name] = [
      'label' => [
        '#type' => 'container',
        '#attributes' => ['class' => ['field__label']],
        'children' => [
          '#markup' => $this->t('This media item compared to its associated DAM asset:'),
        ],
      ],
      'value' => [
        '#type' => 'container',
        '#attributes' => [
          'class' => [
            'field',
            'field--name-availability-publishing-status-comparison',
            'field--type-text',
            'field__item',
          ],
        ],
        'children' => [
          '#markup' => $entity->getSource()->getStatus($entity)?->isInSync($entity)
            ? $this->t('In sync')
            : $this->t('Out of sync'),
        ],
      ],
    ];
  }

  /**
   * Implements hook_ENTITY_TYPE_predelete() for media_type entities.
   */
  #[Hook('media_type_predelete')]
  public function mediaTypePredelete(MediaTypeInterface $media_type): void {
    if (!($media_type->getSource() instanceof Asset)) {
      return;
    }
    $this->bundleFieldMap->unregisterBundleFields($media_type->id());
  }

}
