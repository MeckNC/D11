<?php

declare(strict_types=1);

namespace Drupal\meck_workflow_email;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\RevisionLogInterface;

/**
 * Which workflow emails go out when a webmaster makes the change.
 *
 * Natascha, Dec. 9, 2026: every workflow email (Draft Created, Submit for
 * Publishing, Back to Draft, Published, Archived) goes to the site's
 * Department Webmasters, so a webmaster publishing or archiving a page was
 * emailing themself and the other webmasters about their own work. When the
 * person making the change is a Department Webmaster or an Administrator,
 * none of those are sent. One email is kept: the one to the page's last
 * editor (someone else), who still hears that their page was published,
 * sent back or archived.
 */
final class WorkflowEmailRule {

  /**
   * The roles whose own changes send no workflow emails.
   */
  public const ROLES = ['webmaster', 'administrator'];

  /**
   * Whether an email to $to still goes out when a webmaster made the change.
   *
   * @param string $to
   *   The email's recipient.
   * @param string $actor
   *   The email address of the person who made the change.
   * @param string|null $last_editor
   *   The email address of the page's last editor, if any.
   */
  public static function send(string $to, string $actor, ?string $last_editor): bool {
    $to = mb_strtolower(trim($to));
    $last_editor = mb_strtolower(trim((string) $last_editor));
    return $to !== '' && $to === $last_editor && $to !== mb_strtolower(trim($actor));
  }

  /**
   * The email address of the person who saved the revision before this one.
   *
   * The same person Workbench Email's "Last revision author" recipient
   * names.
   */
  public static function lastEditorEmail(ContentEntityInterface $entity): ?string {
    $id_key = $entity->getEntityType()->getKey('id');
    if (!$id_key || $entity->isNew()) {
      return NULL;
    }
    $storage = \Drupal::entityTypeManager()->getStorage($entity->getEntityTypeId());
    $revisions = $storage->getQuery()
      ->condition($id_key, $entity->id())
      ->accessCheck(FALSE)
      ->allRevisions()
      ->execute();
    ksort($revisions);
    array_pop($revisions);
    $ids = array_keys($revisions);
    $previous = array_pop($ids);
    $revision = $previous ? $storage->loadRevision($previous) : NULL;
    if ($revision instanceof RevisionLogInterface && ($user = $revision->getRevisionUser())) {
      return $user->getEmail() ?: NULL;
    }
    return NULL;
  }

}
