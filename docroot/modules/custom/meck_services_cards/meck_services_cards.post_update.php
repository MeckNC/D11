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

/**
 * Services listing view: match the D11 service content type (meck_service).
 *
 * The view still filtered on the D10 type "service", so it returned nothing
 * and every Services listing and Meck Services Cards block was empty. Both
 * types are kept, so a site with old "service" items still lists them.
 */
function meck_services_cards_post_update_view_type_meck_service(): string {
  $config = \Drupal::configFactory()->getEditable('views.view.services_listing');
  if ($config->isNew()) {
    return 'No services_listing view on this site.';
  }
  $changed = [];
  foreach (array_keys((array) $config->get('display')) as $display) {
    $path = "display.$display.display_options.filters.type.value";
    $value = $config->get($path);
    if (is_array($value) && !isset($value['meck_service'])) {
      $value['meck_service'] = 'meck_service';
      $config->set($path, $value);
      $changed[] = $display;
    }
  }
  if ($changed) {
    $config->save();
  }
  return $changed ? 'Services listing view now lists meck_service (' . implode(', ', $changed) . ').' : 'Services listing view already lists meck_service.';
}
