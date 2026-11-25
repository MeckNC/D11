<?php

declare(strict_types=1);

namespace Drupal\meck_layouts;

use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Entity\RevisionableInterface;
use Drupal\Core\Entity\TranslatableInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Lock\LockBackendInterface;
use Drupal\Core\Routing\LocalRedirectResponse;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\layout_builder\Entity\LayoutEntityDisplayInterface;
use Drupal\layout_builder\LayoutTempstoreRepositoryInterface;
use Drupal\layout_builder\Plugin\SectionStorage\OverridesSectionStorage;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionStorageInterface;
use Drupal\layout_builder\TempStoreIdentifierInterface;
use Drupal\lb_plus\NestedSectionStorageInterface;
use Drupal\tempstore_plus\Strategy\LayoutTempstoreStrategy;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Offers a no-save exit for layouts matching the persisted sections.
 */
final class LayoutClose implements ContainerInjectionInterface {

  public function __construct(
    private readonly EntityTypeManagerInterface $entities,
    private readonly LayoutTempstoreRepositoryInterface $tempstore,
    private readonly LockBackendInterface $lock,
    private readonly ModuleHandlerInterface $modules,
    private readonly ?LayoutTempstoreStrategy $tempstoreStrategy = NULL,
  ) {}

  public static function create(ContainerInterface $container): static {
    return $container->get(self::class);
  }

  public static function afterBuild(array $form, FormStateInterface $form_state): array {
    $object = $form_state->getFormObject();
    if (!is_callable([$object, 'getSectionStorage']) || !isset($form['actions']['discard_changes'])) {
      return $form;
    }
    $storage = $object->getSectionStorage();
    if (!$storage instanceof SectionStorageInterface || !in_array($storage->getStorageType(), ['overrides', 'defaults'], TRUE)) {
      return $form;
    }

    // The canvas, including Ajax replacements, controls which action is visible.
    $form['actions']['discard_changes']['#access'] = TRUE;
    $form['actions']['discard_changes']['#attributes']['class'][] = 'meck-lb-discard';
    $form['actions']['meck_close_layout'] = [
      '#type' => 'link',
      '#title' => new TranslatableMarkup('Close layout'),
      '#url' => Url::fromRoute('meck_layouts.close_layout', [
        'section_storage_type' => $storage->getStorageType(),
        'section_storage' => $storage->getStorageId(),
      ]),
      // A button, like Save layout and Discard changes beside it.
      '#attributes' => [
        'class' => ['button', 'glb-button', 'glb-button--secondary', 'meck-lb-close'],
        'role' => 'button',
      ],
      '#weight' => max(
        $form['actions']['submit']['#weight'] ?? 0,
        $form['actions']['discard_changes']['#weight'] ?? 0,
      ) + 1,
    ];
    $form['actions']['#sorted'] = FALSE;
    $form['#attached']['library'][] = 'meck_layouts/editor';
    return $form;
  }

  /**
   * Checks the latest tempstore copy before deleting an unchanged draft.
   */
  public function close(SectionStorageInterface $section_storage): LocalRedirectResponse {
    // Use the same key as core SharedTempStore to prevent an edit from being
    // written between the comparison and deletion.
    $key = $section_storage instanceof TempStoreIdentifierInterface
      ? $section_storage->getTempstoreKey()
      : $section_storage->getStorageId();
    $key = $this->tempstoreStrategy?->getKey($section_storage) ?? $key;
    $return_url = $section_storage->getLayoutBuilderUrl();
    $closed = FALSE;
    if ($this->lock->acquire($key)) {
      try {
        // Load the draft only after acquiring the lock.
        $current = $this->tempstore->get($section_storage);
        if (!$this->tempstore->has($section_storage)) {
          $closed = TRUE;
        }
        elseif ($this->isClean($current)) {
          $this->tempstore->delete($section_storage);
          $closed = TRUE;
        }
      }
      finally {
        $this->lock->release($key);
      }
    }
    if ($closed) {
      $return_url = $section_storage->getRedirectUrl();
      if ($this->modules->moduleExists('navigation_plus')) {
        $return_url->setOption('query', ['navigationMode' => 'none'] + ($return_url->getOption('query') ?? []));
      }
    }
    return new LocalRedirectResponse($return_url->toString(), 303, ['Cache-Control' => 'private, no-store']);
  }

  /**
   * Compares the editor's sections with a fresh copy of the persisted layout.
   */
  public function isClean(SectionStorageInterface $storage): bool {
    if ($storage instanceof NestedSectionStorageInterface) {
      if ($storage->getLayoutBlockScope() !== NULL) {
        return FALSE;
      }
      $storage = $storage->getRootStorage();
    }

    $current = $storage->getSections();
    if ($storage instanceof OverridesSectionStorage) {
      $entity = $storage->getContextValue('entity');
      $entity_storage = $this->entities->getStorage($entity->getEntityTypeId());
      $original = $entity instanceof RevisionableInterface && !$entity->isDefaultRevision()
        ? $entity_storage->loadRevision($entity->getRevisionId())
        : $entity_storage->loadUnchanged($entity->id());
      if (!$original || ($original instanceof TranslatableInterface && !$original->hasTranslation($entity->language()->getId()))) {
        return FALSE;
      }
      if ($original instanceof TranslatableInterface) {
        $original = $original->getTranslation($entity->language()->getId());
      }
      $original_sections = $original->get(OverridesSectionStorage::FIELD_NAME)->getSections();
      if (!$original_sections) {
        // Core seeds a new override with its display's default sections.
        $original_sections = $storage->getDefaultSectionStorage()?->getSections() ?? [];
      }
    }
    elseif ($storage->getStorageType() === 'defaults') {
      $display = $this->entities->getStorage('entity_view_display')->loadUnchanged($storage->getStorageId());
      if (!$display instanceof LayoutEntityDisplayInterface) {
        return FALSE;
      }
      $original_sections = $display->getSections();
    }
    else {
      return FALSE;
    }

    return array_map(self::sectionData(...), $current) === array_map(self::sectionData(...), $original_sections);
  }

  private static function sectionData(Section $section): array {
    $data = $section->toArray();
    // Plus assigns section UUIDs during rendering, including on a clean layout.
    unset($data['third_party_settings']['lb_plus']['uuid']);
    if (empty($data['third_party_settings']['lb_plus'])) {
      unset($data['third_party_settings']['lb_plus']);
    }
    return $data;
  }

}
