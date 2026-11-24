<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\LbPlus;

use Drupal\Core\Access\CsrfTokenGenerator;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Url;
use Drupal\layout_builder\LayoutTempstoreRepositoryInterface;
use Drupal\layout_builder\SectionStorage\SectionStorageManagerInterface;
use Drupal\layout_builder\SectionStorageInterface;

/**
 * Loads the unsaved layout by storage type and ID, and signs action links.
 *
 * Layout Builder Plus tells its tool-indicator events only the storage type
 * and ID. This does what core's tempstore parameter converter does, once per
 * request. The token protects the actions that change the unsaved layout
 * (move and duplicate), which are plain links in the editor.
 */
final class StorageLoader {

  /**
   * Loaded storages, keyed "type:id".
   *
   * @var array<string, \Drupal\layout_builder\SectionStorageInterface|null>
   */
  private array $loaded = [];

  public function __construct(
    private readonly SectionStorageManagerInterface $storageManager,
    private readonly LayoutTempstoreRepositoryInterface $tempstore,
    private readonly CsrfTokenGenerator $csrfToken,
  ) {}

  /**
   * The tempstore copy of a storage, or NULL when it cannot be loaded.
   */
  public function load(string $type, string $id): ?SectionStorageInterface {
    $key = $type . ':' . $id;
    if (!array_key_exists($key, $this->loaded)) {
      $storage = NULL;
      try {
        $contexts = $this->storageManager->loadEmpty($type)->deriveContextsFromRoute($id, [], 'section_storage', []);
        $storage = $contexts ? $this->storageManager->load($type, $contexts) : NULL;
        $storage = $storage ? $this->tempstore->get($storage) : NULL;
      }
      catch (\Throwable) {
        $storage = NULL;
      }
      $this->loaded[$key] = $storage;
    }
    return $this->loaded[$key];
  }

  /**
   * Forgets a loaded storage (after an action saved a new copy).
   */
  public function reset(): void {
    $this->loaded = [];
  }

  /**
   * The token value for one layout.
   */
  private function tokenValue(string $type, string $id): string {
    return 'meck_layouts:lb:' . $type . ':' . $id;
  }

  /**
   * A token for the action links of one layout.
   */
  public function token(string $type, string $id): string {
    return $this->csrfToken->get($this->tokenValue($type, $id));
  }

  /**
   * TRUE when a token from token() matches this layout and session.
   */
  public function validToken(mixed $token, string $type, string $id): bool {
    return is_string($token) && $token !== '' && $this->csrfToken->validate($token, $this->tokenValue($type, $id));
  }

  /**
   * Where to send people back to: the page in edit mode, or the core screen.
   */
  public function returnUrl(SectionStorageInterface $storage): Url {
    try {
      $entity = $storage->getContextValue('entity');
      if ($entity instanceof EntityInterface && $entity->hasLinkTemplate('canonical') && !$entity->isNew()) {
        return $entity->toUrl('canonical');
      }
    }
    catch (\Throwable) {
      // Defaults storage has no entity context; use its own screen.
    }
    return $storage->getLayoutBuilderUrl();
  }

}
