<?php

/**
 * @file
 * Post-updates for Meck Services Cards.
 */

declare(strict_types=1);

use Drupal\meck_services_cards\DepartmentColorField;

/**
 * Adds the Department color field (field_meck_color) to Department terms.
 */
function meck_services_cards_post_update_department_color_field(): void {
  DepartmentColorField::install();
}
