<?php

declare(strict_types=1);

namespace Drupal\acquia_dam\Hook;

use Drupal\acquia_dam\AcquiadamAuthService;
use Drupal\acquia_dam\BundleFieldMapService;
use Drupal\acquia_dam\Entity\ComputedEmbedCodesField;
use Drupal\acquia_dam\Entity\ImageAltTextField;
use Drupal\acquia_dam\Entity\ManagedFileField;
use Drupal\acquia_dam\Entity\ManagedImageField;
use Drupal\acquia_dam\Entity\MediaExpiryDateField;
use Drupal\acquia_dam\Entity\MediaItemField;
use Drupal\acquia_dam\Entity\MediaSourceField;
use Drupal\acquia_dam\Enum\AssetStatus;
use Drupal\acquia_dam\Plugin\media\acquia_dam\AssetMediaSourceManager;
use Drupal\acquia_dam\Plugin\media\Source\Asset;
use Drupal\Core\Entity\Display\EntityViewDisplayInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\media\Entity\MediaType;
use Drupal\media\MediaTypeInterface;

/**
 * Entity hook implementations for the Acquia DAM module.
 *
 * Covers field info, entity operation, extra field info, entity_view_display
 * presave, entity_bundle_create, and entity_extra_field_info hooks.
 * Media entity lifecycle hooks live in AcquiaDamMediaHooks.
 * Filter/system hooks live in AcquiaDamSystemHooks.
 */
class AcquiaDamEntityHooks {

  use StringTranslationTrait;

  /**
   * Constructs an AcquiaDamEntityHooks object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager.
   * @param \Drupal\acquia_dam\Plugin\media\acquia_dam\AssetMediaSourceManager $assetMediaSourceManager
   *   The asset media source plugin manager.
   * @param \Drupal\Core\Session\AccountInterface $currentUser
   *   The current user.
   * @param \Drupal\acquia_dam\BundleFieldMapService $bundleFieldMap
   *   The bundle field map service.
   * @param \Drupal\acquia_dam\AcquiadamAuthService $authService
   *   The Acquia DAM authentication service.
   */
  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly AssetMediaSourceManager $assetMediaSourceManager,
    private readonly AccountInterface $currentUser,
    private readonly BundleFieldMapService $bundleFieldMap,
    private readonly AcquiadamAuthService $authService,
  ) {}

  /**
   * Implements hook_entity_field_storage_info().
   */
  #[Hook('entity_field_storage_info')]
  public function entityFieldStorageInfo(EntityTypeInterface $entity_type): array {
    $definitions = [];
    if ($entity_type->id() === 'media') {
      $definitions[MediaSourceField::SOURCE_FIELD_NAME] = MediaSourceField::getStorageDefinition($entity_type->id());
      $definitions[MediaExpiryDateField::EXPIRY_DATE_FIELD_NAME] = MediaExpiryDateField::getStorageDefinition($entity_type->id());
      $definitions[ComputedEmbedCodesField::FIELD_NAME] = ComputedEmbedCodesField::getStorageDefinition($entity_type->id());
      $definitions[ImageAltTextField::IMAGE_ALT_TEXT_FIELD_NAME] = ImageAltTextField::getStorageDefinition($entity_type->id());
      $definitions[ManagedFileField::MANAGED_FILE_FIELD_NAME] = ManagedFileField::getStorageDefinition($entity_type->id());
      $definitions[ManagedImageField::MANAGED_IMAGE_FIELD_NAME] = ManagedImageField::getStorageDefinition($entity_type->id());

      foreach ($this->assetMediaSourceManager->getDefinitions() as $plugin_definition) {
        $definitions[MediaItemField::getFieldName($plugin_definition['id'])] = MediaItemField::getStorageDefinition($entity_type->id(), $plugin_definition);
      }
    }
    return $definitions;
  }

  /**
   * Implements hook_entity_bundle_field_info().
   */
  #[Hook('entity_bundle_field_info')]
  public function entityBundleFieldInfo(EntityTypeInterface $entity_type, ?string $bundle, array $base_field_definitions): array {
    $definitions = [];
    if ($entity_type->id() === 'media' && $bundle) {
      $media_type_storage = $this->entityTypeManager->getStorage('media_type');
      $media_type = $media_type_storage->load($bundle);
      // @todo this check vs an `assert` is needed due to MediaLibrarySelectForm.
      //   It can create media entity stubs with invalid bundles when the view
      //   is not properly filtered. This should only happen when editing the
      //   View and the MediaLibrarySelectForm is rendered and non-functional.
      if (!$media_type instanceof MediaTypeInterface) {
        return $definitions;
      }
      $source = $media_type->getSource();
      if ($source instanceof Asset) {
        $definitions[MediaSourceField::SOURCE_FIELD_NAME] = MediaSourceField::getFieldDefinition(
          $entity_type->id(),
          $bundle,
          (string) $media_type->label()
        );
        $definitions[MediaExpiryDateField::EXPIRY_DATE_FIELD_NAME] = MediaExpiryDateField::getFieldDefinition(
          $entity_type->id(),
          $bundle,
          (string) $media_type->label()
        );
        $definitions[ComputedEmbedCodesField::FIELD_NAME] = ComputedEmbedCodesField::getFieldDefinition(
          $entity_type->id(),
          $bundle
        );
        if ($source->getDerivativeId() === 'image') {
          $definitions[ImageAltTextField::IMAGE_ALT_TEXT_FIELD_NAME] = ImageAltTextField::getFieldDefinition(
            $entity_type->id(),
            $bundle,
            (string) $media_type->label()
          );
          $definitions[ManagedImageField::MANAGED_IMAGE_FIELD_NAME] = ManagedImageField::getFieldDefinition(
            $entity_type->id(),
            $bundle
          );
        }
        else {
          $definitions[ManagedFileField::MANAGED_FILE_FIELD_NAME] = ManagedFileField::getFieldDefinition(
            $entity_type->id(),
            $bundle,
            '',
            $source->getFormatterSettings(ManagedFileField::MANAGED_FILE_FIELD_NAME)['file_extensions'] ?? ''
          );
        }
        $pluginDefinition = $source->getPluginDefinition();
        $definitions[MediaItemField::getFieldName(MediaItemField::getMediaSourceId($pluginDefinition))] = MediaItemField::getFieldDefinition($entity_type->id(), $bundle, $pluginDefinition);
      }
    }
    return $definitions;
  }

  /**
   * Implements hook_entity_base_field_info_alter().
   *
   * The constraint is applied to both non-DAM and DAM-related media types too.
   * The constraint validator will decide whether to apply restrictions or not.
   */
  #[Hook('entity_base_field_info_alter')]
  public function entityBaseFieldInfoAlter(array &$fields, EntityTypeInterface $entity_type): void {
    if ($entity_type->id() === 'media' && isset($fields['status'])) {
      $fields['status']->addConstraint('DamAssetMustBeAvailableConstraint');
    }
  }

  /**
   * Implements hook_ENTITY_TYPE_presave() for entity_view_display entities.
   */
  #[Hook('entity_view_display_presave')]
  public function entityViewDisplayPresave(EntityViewDisplayInterface $view_display): mixed {
    if ($view_display->getTargetEntityTypeId() !== 'media' || $view_display->isSyncing()) {
      return $view_display;
    }
    $media_type_id = $view_display->getTargetBundle();
    /** @var \Drupal\media\MediaTypeInterface $media_type */
    $media_type = $this->entityTypeManager->getStorage('media_type')->load($media_type_id);
    $source = $media_type->getSource();
    if (!($source instanceof Asset)) {
      return $view_display;
    }

    // Ensure the correct embed code formatter is being used on the display.
    if ($view_display->isNew()) {
      return $source->updateViewDisplay($view_display);
    }

    return $view_display;
  }

  /**
   * Implements hook_entity_operation().
   */
  #[Hook('entity_operation')]
  public function entityOperation(EntityInterface $media_item): array {
    $operations = [];

    if ($media_item->getEntityTypeId() !== 'media' || !$media_item->getSource() instanceof Asset) {
      return $operations;
    }

    // Do not show Acquia DAM operations if the user is not authenticated.
    if (!$this->authService->isAuthenticated((int) $this->currentUser->id())) {
      return $operations;
    }

    $operations['version_update'] = [
      'title' => $this->t('Check for update'),
      'url' => Url::fromRoute('acquia_dam.asset_update_check_route', ['media' => $media_item->id()]),
      'weight' => -1,
    ];

    // If an asset is no longer available in Acquia DAM (e.g., deleted),
    // do not add the "Sync metadata" operation to prevent invalid actions
    // on the associated Drupal media entity.
    if ($media_item->getSource()->getStatus($media_item) != AssetStatus::DELETED) {
      $operations['metadata_sync'] = [
        'title' => $this->t('Sync metadata'),
        'url' => Url::fromRoute('acquia_dam.metadata_sync', ['media' => $media_item->id()]),
      ];

      // Only expose the "Download asset" operation when the media type is
      // configured to download and sync assets locally.
      if (!empty($media_item->getSource()->getConfiguration()['download_assets'])) {
        $operations['download_asset'] = [
          'title' => $this->t('Download asset'),
          'url' => Url::fromRoute('acquia_dam.asset_download', ['media' => $media_item->id()]),
        ];
      }
    }

    return $operations;
  }

  /**
   * Implements hook_entity_extra_field_info().
   */
  #[Hook('entity_extra_field_info')]
  public function entityExtraFieldInfo(): array {
    $fields = [];

    foreach (MediaType::loadMultiple() as $media_type_name => $media_type) {
      if (!$media_type->getSource() instanceof Asset) {
        continue;
      }

      $fields['media'][$media_type_name]['display']['availability_publishing_status_comparison'] = [
        'label' => $this->t('Availability/Publishing status'),
        'description' => $this->t('Displays the results of comparing the availability flag of the remote DAM asset with the publishing status of its associated local media item.'),
        'weight' => 100,
        'visible' => FALSE,
      ];
    }

    return $fields;
  }

  /**
   * Implements hook_entity_bundle_create().
   */
  #[Hook('entity_bundle_create')]
  public function entityBundleCreate(string $entity_type_id, string $bundle): void {
    // Only act on media bundles.
    if ($entity_type_id !== 'media') {
      return;
    }

    // Check if this is an Acquia DAM media type.
    $media_type = $this->entityTypeManager
      ->getStorage('media_type')
      ->load($bundle);

    if (!$media_type || !($media_type->getSource() instanceof Asset)) {
      return;
    }

    // Register bundle fields for this new media type.
    $this->bundleFieldMap->registerBundleFields();
  }

}
