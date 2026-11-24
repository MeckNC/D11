<?php

namespace Drupal\workbench_email\Hook;

use Drupal\content_moderation\Entity\ContentModerationStateInterface;
use Drupal\content_moderation\ModerationInformationInterface;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Hook\Order\OrderAfter;
use Drupal\Core\Mail\MailFormatHelper;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\workbench_email\EventSubscriber\ContentModerationStateChangedEvent;
use Drupal\workbench_email\WorkbenchEmailProcessor;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Hook implementations for workbench_email.
 */
final class WorkbenchEmailHooks {

  use StringTranslationTrait;

  public function __construct(
    private readonly WorkbenchEmailProcessor $workbenchEmailProcessor,
    private readonly ModerationInformationInterface $moderationInformation,
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly EventDispatcherInterface $eventDispatcher,
  ) {
  }

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help(string $route_name, RouteMatchInterface $route_match): ?string {
    switch ($route_name) {
      case 'entity.workbench_email_template.collection':
      case 'help.page.workbench_email':
        return '<p>' . $this->t("The Workbench Email module keeps track of when a piece of entity transitions from one state to another. Admins can create new templates to manage the contents and recipients of email sent when those transitions happen.") . '</p><p>' . $this->t('Each template can be attached to a transition by editing the template and selecting the transitions to use.') . '</p>';
    }
    return NULL;
  }

  /**
   * Implements hook_mail().
   */
  #[Hook('mail')]
  public function mail(string $key, array &$message, array $params): void {
    if (strpos($key, 'template::') === 0) {
      // Mailing one of our templates.
      $message['subject'] = $params['subject'];
      if ($params['template_format'] == 'html') {
        $message['headers']['Content-Type'] = 'text/html';
        $message['params']['convert'] = TRUE;
        $message['body'][] = $params['body'];
      }
      else {
        // Strip out any HTML.
        $message['body'][] = MailFormatHelper::htmlToText($params['body']);
      }
    }
  }

  /**
   * Process moderated entities.
   *
   * Implements hook_entity_update().
   * Implements hook_entity_insert().
   */
  #[Hook('entity_update', order: new OrderAfter(['content_moderation']))]
  #[Hook('entity_insert', order: new OrderAfter(['content_moderation']))]
  public function processIfModerated(EntityInterface $entity): void {
    if ($this->moderationInformation->isModeratedEntity($entity)) {
      $this->workbenchEmailProcessor->processEntity($entity);
    }
  }

  /**
   * Shim for content moderation event.
   *
   * Implements hook_ENTITY_TYPE_insert().
   * Implements hook_ENTITY_TYPE_update().
   *
   * @param \Drupal\content_moderation\Entity\ContentModerationStateInterface $entity
   *   Entity being updated/inserted.
   *
   * @todo Remove when https://www.drupal.org/project/drupal/issues/2873287 is in.
   *
   * @see https://www.drupal.org/project/drupal/issues/2873287#comment-12619624
   */
  #[Hook('content_moderation_state_insert')]
  #[Hook('content_moderation_state_update')]
  public function workbenchEmailContentModerationEventShim(ContentModerationStateInterface $entity): void {
    if (class_exists('\Drupal\content_moderation\Event\ContentModerationStateChangedEvent')) {
      // https://www.drupal.org/project/drupal/issues/2873287 will add this
      // class to core.
      return;
    }
    /** @var \Drupal\Core\Entity\RevisionableStorageInterface $entityStorage */
    $entityStorage = $this->entityTypeManager->getStorage($entity->get('content_entity_type_id')->value);
    /** @var \Drupal\Core\Entity\RevisionableStorageInterface $moderationStateStorage */
    $moderationStateStorage = $this->entityTypeManager->getStorage($entity->getEntityTypeId());
    $moderated_entity = $entityStorage->loadRevision($entity->get('content_entity_revision_id')->value);
    \assert($moderated_entity instanceof ContentEntityInterface);
    /** @var \Drupal\content_moderation\ModerationInformationInterface $moderation_info */
    $moderation_info = $this->moderationInformation;

    // Check to see if the content is moderated or not.
    $is_moderated = $moderation_info->isModeratedEntity($moderated_entity);
    if (!$is_moderated) {
      return;
    }

    if (!$entity->getLoadedRevisionId()) {
      $original_state = FALSE;
    }
    else {
      $original_content_moderation_state = $moderationStateStorage->loadRevision($entity->getLoadedRevisionId());
      if (!$entity->isDefaultTranslation() && $original_content_moderation_state->hasTranslation($entity->activeLangcode)) {
        $original_content_moderation_state = $original_content_moderation_state->getTranslation($entity->activeLangcode);
      }
      $original_state = $original_content_moderation_state->moderation_state->value;
    }
    $new_state = $entity->get('moderation_state')->value;
    if ($original_state !== $new_state) {
      $workflow = $entity->get('workflow')->target_id;
      $this->eventDispatcher->dispatch(new ContentModerationStateChangedEvent($moderated_entity, $new_state, $original_state, $workflow), 'content_moderation.state_changed');
    }
  }

}
