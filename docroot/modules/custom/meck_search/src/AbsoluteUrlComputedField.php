<?php
/**
 * @file
 * Contains \Drupal\meck_search\AbsoluteUrlComputedField.
 */

namespace Drupal\meck_search;

use Drupal\Core\Field\FieldItemList;
use Drupal\Core\TypedData\ComputedItemListTrait;

/**
 * Mecklenburg Absolute URL compute field.
 */
class AbsoluteUrlComputedField extends FieldItemList {
  use ComputedItemListTrait;

  /**
   * { @inheritdoc }
   */
  protected function computeValue():void {
    if (!$this->getEntity()->isNew()) {
      $url = $this->getEntity()->toUrl('canonical', ['absolute' => TRUE])->toString();
      $this->list[0] = $this->createItem(0, $url);
    }
  }

}
