<?php

declare(strict_types=1);

namespace Drupal\meck_page_title_color\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint as ConstraintAttribute;
use Symfony\Component\Validator\Constraint;

/**
 * Validates a page title color against the node's title background.
 */
#[ConstraintAttribute(
  id: 'MeckPageTitleColor',
  label: new TranslatableMarkup('Meck page title color'),
  type: 'field_item_list',
)]
final class PageTitleColor extends Constraint {

  public const MESSAGE = 'Choose Default or a color with enough contrast for the automatic title text.';

}
