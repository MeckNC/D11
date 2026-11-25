<?php

namespace Drupal\acquia_contenthub_moderation\EventSubscriber\PreEntitySave;

use Drupal\acquia_contenthub\AcquiaContentHubEvents;
use Drupal\acquia_contenthub\Event\PreEntitySaveEvent;
use Drupal\content_moderation\ModerationInformationInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ImmutableConfig;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Entity\RevisionableInterface;
use Drupal\paragraphs\ParagraphInterface;
use Drupal\workflows\WorkflowInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Forces a new revision for imported paragraphs during moderated import.
 *
 * Prevents in-place paragraph updates when a non-published ACH import state is
 * configured. Without this, paragraphs bypass CreateNewRevision (ParagraphsType
 * does not implement RevisionableEntityBundleInterface) and silently overwrite
 * the revision referenced by the published node, exposing draft content early.
 *
 * resolveWorkflowParent() walks the full ancestor chain to the root host entity
 * so the workflow check is scoped correctly on multi-workflow sites, avoiding
 * false-positives for nested paragraphs.
 *
 * @see \Drupal\acquia_contenthub_moderation\EventSubscriber\PreEntitySave\CreateModeratedForwardRevision
 */
class SetParagraphForwardRevision implements EventSubscriberInterface {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * The acquia_contenthub_moderation configuration.
   *
   * @var \Drupal\Core\Config\ImmutableConfig
   */
  protected ImmutableConfig $config;

  /**
   * The content moderation information service.
   *
   * @var \Drupal\content_moderation\ModerationInformationInterface
   */
  protected ModerationInformationInterface $moderationInformation;

  /**
   * Per-workflow cache of the "is non-published import state" boolean.
   *
   * Keyed by workflow entity ID. Shared by both isParentWorkflowNonPublished()
   * and isWorkflowNonPublished() so each workflow is loaded at most once per
   * request.
   *
   * @var array<string, bool>
   */
  private array $workflowNonPublishedCache = [];

  /**
   * Cached result of anyConfiguredWorkflowIsNonPublished(). NULL = not yet set.
   *
   * @var bool|null
   */
  private $anyNonPublishedCache = NULL;

  /**
   * Lazily cached copy of the 'workflows' config array.
   *
   * @var array<string, mixed>|null
   */
  private $workflowsConfig = NULL;

  /**
   * SetParagraphForwardRevision constructor.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   * @param \Drupal\content_moderation\ModerationInformationInterface $moderation_information
   *   The content moderation information service.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, ConfigFactoryInterface $config_factory, ModerationInformationInterface $moderation_information) {
    $this->entityTypeManager = $entity_type_manager;
    $this->config = $config_factory->get('acquia_contenthub_moderation.settings');
    $this->moderationInformation = $moderation_information;
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    $events[AcquiaContentHubEvents::PRE_ENTITY_SAVE][] = ['onPreEntitySave', 4];
    return $events;
  }

  /**
   * Forces a new paragraph revision during moderated import.
   *
   * @param \Drupal\acquia_contenthub\Event\PreEntitySaveEvent $event
   *   The pre-entity-save event.
   */
  public function onPreEntitySave(PreEntitySaveEvent $event): void {
    $entity = $event->getEntity();

    if ($entity->getEntityTypeId() !== 'paragraph'
        || !($entity instanceof RevisionableInterface)
        || $entity->isNew()
    ) {
      return;
    }

    if (!($entity instanceof ParagraphInterface)) {
      return;
    }

    $root_parent = $this->resolveWorkflowParent($entity);
    if ($this->hasNonPublishedImportState($root_parent)) {
      $entity->setNewRevision(TRUE);
    }
  }

  /**
   * Walks the parent chain to find the first non-paragraph ancestor.
   *
   * Traverses paragraph → paragraph → … → node until a non-paragraph
   * ContentEntityInterface is found. Returns NULL for orphaned paragraphs,
   * causing the caller to fall back to anyConfiguredWorkflowIsNonPublished().
   *
   * @param \Drupal\paragraphs\ParagraphInterface $paragraph
   *   The paragraph whose ancestor should be resolved.
   *
   * @return \Drupal\Core\Entity\ContentEntityInterface|null
   *   The first non-paragraph ancestor, or NULL if none is found.
   */
  protected function resolveWorkflowParent(ParagraphInterface $paragraph): ?ContentEntityInterface {
    $current = $paragraph;
    while ($current instanceof ParagraphInterface) {
      $parent = $current->getParentEntity();
      if (!($parent instanceof ContentEntityInterface)) {
        return NULL;
      }
      $current = $parent;
    }
    return $current;
  }

  /**
   * Returns TRUE if the import moderation state is non-published.
   *
   * Scopes the check to the parent entity's workflow when available; falls back
   * to the global check (any configured workflow) for orphaned paragraphs.
   *
   * @param \Drupal\Core\Entity\ContentEntityInterface|null $parent
   *   The paragraph's parent entity, or NULL when unavailable.
   *
   * @return bool
   *   TRUE if the applicable import state is non-published.
   */
  protected function hasNonPublishedImportState(?ContentEntityInterface $parent = NULL): bool {
    if ($parent !== NULL) {
      return $this->isParentWorkflowNonPublished($parent);
    }

    return $this->anyConfiguredWorkflowIsNonPublished();
  }

  /**
   * Returns TRUE when parent entity's workflow has non-published import state.
   *
   * @param \Drupal\Core\Entity\ContentEntityInterface $parent
   *   The paragraph's parent content entity.
   *
   * @return bool
   *   TRUE if the parent's workflow import state is non-published.
   */
  private function isParentWorkflowNonPublished(ContentEntityInterface $parent): bool {
    $workflow = $this->moderationInformation->getWorkflowForEntity($parent);
    if (!$workflow) {
      return FALSE;
    }
    $workflow_id = $workflow->id();

    if (array_key_exists($workflow_id, $this->workflowNonPublishedCache)) {
      return $this->workflowNonPublishedCache[$workflow_id];
    }

    $state_id = $this->getWorkflowsConfig()[$workflow_id]['moderation_state'] ?? NULL;
    return $state_id
      ? $this->resolveWorkflowNonPublished($workflow_id, $workflow, $state_id)
      : ($this->workflowNonPublishedCache[$workflow_id] = FALSE);
  }

  /**
   * Returns TRUE when any configured workflow has a non-published import state.
   *
   * Fallback used when no resolvable parent entity is available.
   *
   * @return bool
   *   TRUE if any configured workflow import state is non-published.
   */
  private function anyConfiguredWorkflowIsNonPublished(): bool {
    if ($this->anyNonPublishedCache !== NULL) {
      return $this->anyNonPublishedCache;
    }
    foreach ($this->getWorkflowsConfig() as $workflow_id => $settings) {
      if ($this->isWorkflowNonPublished($workflow_id)) {
        return $this->anyNonPublishedCache = TRUE;
      }
    }
    return $this->anyNonPublishedCache = FALSE;
  }

  /**
   * Returns TRUE when the given workflow's import state is non-published.
   *
   * State ID is always read from config (not a parameter) to ensure the cache
   * key unambiguously corresponds to a single state ID.
   *
   * @param string $workflow_id
   *   The workflow entity ID.
   *
   * @return bool
   *   TRUE if the workflow's configured import state is non-published.
   */
  private function isWorkflowNonPublished(string $workflow_id): bool {
    if (array_key_exists($workflow_id, $this->workflowNonPublishedCache)) {
      return $this->workflowNonPublishedCache[$workflow_id];
    }
    $state_id = $this->getWorkflowsConfig()[$workflow_id]['moderation_state'] ?? NULL;
    /** @var \Drupal\workflows\Entity\Workflow|null $workflow */
    $workflow = $state_id
      ? $this->entityTypeManager->getStorage('workflow')->load($workflow_id)
      : NULL;
    if (!$workflow) {
      return $this->workflowNonPublishedCache[$workflow_id] = FALSE;
    }
    return $this->resolveWorkflowNonPublished($workflow_id, $workflow, $state_id);
  }

  /**
   * Evaluates and caches whether a workflow's import state is non-published.
   *
   * Callers must check $workflowNonPublishedCache before calling this method.
   *
   * @param string $workflow_id
   *   The workflow entity ID, used as the cache key.
   * @param \Drupal\workflows\WorkflowInterface $workflow
   *   The already-loaded workflow entity.
   * @param string $state_id
   *   The configured import moderation state ID to evaluate.
   *
   * @return bool
   *   TRUE if the given state is non-published.
   */
  private function resolveWorkflowNonPublished(string $workflow_id, WorkflowInterface $workflow, string $state_id): bool {
    try {
      /** @var \Drupal\content_moderation\ContentModerationState $state */
      $state = $workflow->getTypePlugin()->getState($state_id);
      $result = !$state->isPublishedState();
    }
    catch (\InvalidArgumentException $e) {
      $result = FALSE;
    }
    return $this->workflowNonPublishedCache[$workflow_id] = $result;
  }

  /**
   * Returns the lazily cached 'workflows' configuration array.
   *
   * @return array<string, mixed>
   *   The configured workflows keyed by workflow entity ID.
   */
  private function getWorkflowsConfig(): array {
    return $this->workflowsConfig ??= $this->config->get('workflows') ?? [];
  }

}
