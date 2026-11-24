<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\Plugin\Tool;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\FieldableEntityInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\lb_plus\LbPlusToolTrait;
use Drupal\navigation_plus\ButtonBuilderTrait;
use Drupal\navigation_plus\ToolPluginBase;

// Tool discovery can scan this namespace with only Navigation Plus enabled.
if (!class_exists(ToolPluginBase::class) || !trait_exists(LbPlusToolTrait::class) || !trait_exists(ButtonBuilderTrait::class)) {
  return;
}

/**
 * Shared parts of the Meck tools in Layout Builder Plus's toolbar.
 *
 * The tools sit in the left "Editing Tools" list next to Layout Builder
 * Plus's own and apply where it does (a Layout Builder page). Their names
 * carry the "Meck" badge in the editor CSS.
 */
abstract class MeckToolBase extends ToolPluginBase {

  use LbPlusToolTrait;
  use ButtonBuilderTrait;

  /**
   * The permission the tool needs besides Layout Builder access, or ''.
   */
  protected const PERMISSION = '';

  /**
   * {@inheritdoc}
   */
  public function applies(EntityInterface $entity): bool {
    if (static::PERMISSION !== '' && !\Drupal::currentUser()->hasPermission(static::PERMISSION)) {
      return FALSE;
    }
    return (bool) $this->lbPlusToolApplies($entity);
  }

  /**
   * {@inheritdoc}
   */
  public function addAttachments(array &$attachments): void {
    if (\Drupal::moduleHandler()->moduleExists('lb_plus')) {
      $attachments['library'][] = 'meck_layouts/lb_tools';
    }
  }


  /**
   * A screen of this page's layout (export or import), or NULL.
   *
   * The page's own layout is the "overrides" storage "<type>.<id>", the
   * same IDs Layout Builder Plus's own links use.
   */
  protected function screenUrl(string $route): ?Url {
    $entity = \Drupal::service('navigation_plus.ui')->deriveEntityFromRoute();
    if (!$entity instanceof FieldableEntityInterface || $entity->isNew()) {
      return NULL;
    }
    return Url::fromRoute($route, [
      'section_storage_type' => 'overrides',
      'section_storage' => $entity->getEntityTypeId() . '.' . $entity->id(),
    ]);
  }

  /**
   * A top bar link button, put first in the global (right) area.
   */
  protected function addTopBarLink(array &$global_top_bar, string $key, string $route, TranslatableMarkup $label, string $icon): void {
    $url = $this->screenUrl($route);
    if ($url === NULL) {
      return;
    }
    $button = $this->buildTopBarButton('meck-layouts-' . $icon, $label, $label, 'meck_layouts', $icon, $url);
    $button['wrapper']['#attributes']['class'][] = 'meck-lb-topbar-link';
    $button['#cache']['contexts'] = ['url.path', 'user.permissions'];
    $global_top_bar = [$key => $button] + $global_top_bar;
  }

}
