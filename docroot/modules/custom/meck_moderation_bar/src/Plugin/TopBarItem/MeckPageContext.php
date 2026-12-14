<?php

declare(strict_types=1);

namespace Drupal\meck_moderation_bar\Plugin\TopBarItem;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Url;
use Drupal\navigation\Plugin\TopBarItem\PageContext;

/**
 * Page title and status in the top bar, with a red "Draft available" (1.1.0).
 *
 * Takes the place of core's Page Context item (hook_top_bar_item_alter).
 * Core shows one green badge such as "Published (Draft available)". When the
 * published page has a newer draft, this shows the green "Published" badge
 * and, right beside it, a red "Draft available" badge that links to the
 * draft (Mike, Dec. 13, 2026).
 */
class MeckPageContext extends PageContext {

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $build = parent::build();
    $entity = $this->entityRouteHelper->getContentEntityFromRoute();
    if (!$entity instanceof ContentEntityInterface || $entity->isNew() || !$this->moderationInformation || !$this->moderationInformation->isModeratedEntity($entity)) {
      return $build;
    }
    $cacheability = CacheableMetadata::createFromRenderArray($build)->addCacheableDependency($entity)->addCacheContexts(['user.permissions']);
    $type = $entity->getEntityTypeId();
    if ($entity->isDefaultRevision() && $this->moderationInformation->hasPendingRevision($entity)) {
      $url = Url::fromRoute("entity.$type.latest_version", [$type => $entity->id()]);
      $access = $url->access(NULL, TRUE);
      $cacheability->addCacheableDependency($access);
      if ($access->isAllowed()) {
        $generated = $url->toString(TRUE);
        $cacheability->addCacheableDependency($generated);
        $build['meck_draft'] = [
          '#type' => 'html_tag',
          '#tag' => 'a',
          '#value' => $this->t('Draft available'),
          '#attributes' => [
            'href' => $generated->getGeneratedUrl(),
            'class' => ['meck-draft-badge'],
            'title' => $this->t('This page has a newer draft. Open it.'),
          ],
          '#attached' => ['library' => ['meck_moderation_bar/top_bar']],
        ];
      }
    }
    $cacheability->applyTo($build);
    return $build;
  }

  /**
   * {@inheritdoc}
   *
   * The state alone ("Published"): the draft has its own red badge.
   */
  protected function getBadgeLabel(EntityInterface $entity): ?string {
    if ($entity instanceof ContentEntityInterface && $this->moderationInformation && $this->moderationInformation->isModeratedEntity($entity)) {
      return (string) $this->moderationInformation
        ->getWorkflowForEntity($entity)
        ->getTypePlugin()
        ->getState((string) $entity->get('moderation_state')->value)
        ->label();
    }
    return parent::getBadgeLabel($entity);
  }

}
