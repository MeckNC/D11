/**
 * @file
 * Generic helper to persist a per-user editor preference.
 */
(($, Drupal) => {

  'use strict';

  Drupal.NavigationPlus = Drupal.NavigationPlus || {};

  /**
   * Persists a namespaced editor preference for the current user.
   *
   * Server-side counterpart: navigation_plus.settings.save_setting route ->
   * Settings::saveSetting -> EditorSettings::set. Use for any preference the
   * server needs to read back (not for purely visual client-only toggles).
   *
   * @param {string} namespace
   *   The owning module's machine name.
   * @param {string} key
   *   The preference key within the namespace.
   * @param {string} value
   *   The value to store (path-safe scalar, e.g. '1' / '0').
   */
  Drupal.NavigationPlus.saveSetting = (namespace, key, value) => {
    const ajaxConfig = {
      url: `/navigation-plus/setting/${namespace}/${key}/${value}`,
      event: 'navigation-plus-save-setting',
      error: error => {
        console.error('Unable to save setting: ', error.responseText || error);
      },
    };
    Drupal.NavigationPlus.ModePluginBase.ajax(ajaxConfig).execute();
  };

})(jQuery, Drupal);
