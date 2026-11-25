<?php

declare(strict_types=1);

namespace Drupal\acquia_dam;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\RedirectCommand;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Url;
use Drupal\media_library\MediaLibraryOpenerInterface;
use Drupal\media_library\MediaLibraryState;

/**
 * Media library opener for the standalone /media/add DAM route.
 *
 * Unlike the field-widget or editor openers, this opener has no "parent"
 * consumer to send a selection back to. Its only job is:
 *  - grant access when the user can create the requested media type, and
 *  - after the user saves the imported asset(s), issue an AJAX redirect to
 *    the media administration overview (/admin/content/media) so the user
 *    can immediately see the newly imported items.
 */
final class AcquiaDamStandaloneOpener implements MediaLibraryOpenerInterface {

  /**
   * The opener service ID registered in acquia_dam.services.yml.
   */
  const OPENER_ID = 'acquia_dam.standalone_opener';

  /**
   * The media entity storage.
   *
   * @var \Drupal\Core\Entity\ContentEntityStorageInterface
   */
  protected $mediaStorage;

  /**
   * The media type entity storage.
   *
   * @var \Drupal\Core\Config\Entity\ConfigEntityStorageInterface
   */
  protected $mediaTypeStorage;

  /**
   * Constructs an AcquiaDamStandaloneOpener.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager) {
    $this->mediaStorage = $entity_type_manager->getStorage('media');
    $this->mediaTypeStorage = $entity_type_manager->getStorage('media_type');
  }

  /**
   * {@inheritdoc}
   *
   * Access is granted when the user has permission to create media of the
   * selected type AND access the media overview (required for the media
   * library UI to function properly).
   */
  public function checkAccess(MediaLibraryState $state, AccountInterface $account): AccessResult {
    $media_type_id = $state->getSelectedTypeId();
    $media_type = $this->mediaTypeStorage->load($media_type_id);

    if (!$media_type) {
      return AccessResult::forbidden("Media type '$media_type_id' does not exist.")
        ->addCacheTags(['media_type_list']);
    }

    // User needs create permission for this media type.
    $create_access = AccessResult::allowedIfHasPermission($account, 'create media')
      ->orIf(AccessResult::allowedIfHasPermission($account, "create $media_type_id media"));

    // User also needs access to the media overview for the UI to work.
    $overview_access = AccessResult::allowedIfHasPermission($account, 'access media overview');

    return $create_access
      ->andIf($overview_access)
      ->addCacheableDependency($media_type);
  }

  /**
   * {@inheritdoc}
   *
   * After assets are imported and saved, redirect the user to the media
   * administration overview so they can see the newly created items.
   */
  public function getSelectionResponse(MediaLibraryState $state, array $selected_ids): AjaxResponse {
    $redirect_url = Url::fromRoute('entity.media.collection')->toString();

    return (new AjaxResponse())
      ->addCommand(new RedirectCommand($redirect_url));
  }

}
