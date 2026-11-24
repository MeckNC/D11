<?php

/**
 * @file
 * Post-updates for MeckNC Page Title Color.
 */

use Drupal\meck_page_title_color\FieldSetup;

/**
 * Adds the title color field to existing bundles and their displays.
 */
function meck_page_title_color_post_update_configure_field(): void {
  FieldSetup::install();
}

/**
 * Sets the Page default and repairs any missing title color configuration.
 */
function meck_page_title_color_post_update_page_orange_default(): void {
  FieldSetup::install(page_only: TRUE);
}

/**
 * Repairs title field instances and widget placement on existing sites.
 */
function meck_page_title_color_post_update_title_band(): void {
  FieldSetup::install();
}

/**
 * Adds the title color field and widget to the Meck page bundle.
 */
function meck_page_title_color_post_update_meck_page_title_field(): void {
  FieldSetup::install();
}
