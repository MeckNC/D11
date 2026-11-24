<?php

/**
 * @file
 * Hooks provided by Meck keys and settings.
 */

/**
 * @addtogroup hooks
 * @{
 */

/**
 * Lists the keys and settings a module keeps in the Meck keys store.
 *
 * Each entry shows up on Configuration > Meck Components > Keys and settings.
 * Read a value with \Drupal::service('meck_keys.store')->get($id). Never put
 * a key value in code, configuration, a log message or an exception.
 *
 * @return array<string, array<string, mixed>>
 *   Keyed by a store id, which must start with the module name and a dot
 *   (for example "mymodule.api_key"). Each entry:
 *   - title: (string) Label on the page.
 *   - description: (string, optional) Help text. Never include the value.
 *   - secret: (bool, optional) TRUE (default) for keys: a password field,
 *     never shown again, page says Set / Not set. FALSE for plain site
 *     settings (for example an ID): a text field showing the saved value.
 *   - validate: (callable, optional) Receives the entered value and returns
 *     NULL when it is fine, or a plain-words error (never quoting the value).
 *   - group: (string, optional) Group title; defaults to the module name.
 *   - weight: (int, optional) Order inside the group.
 */
function hook_meck_keys_info(): array {
  return [
    'mymodule.api_key' => [
      'title' => t('Example API key'),
      'description' => t('Used by Example to call its API.'),
      'secret' => TRUE,
      'validate' => [\Drupal\mymodule\ExampleKey::class, 'validate'],
    ],
  ];
}

/**
 * Alters the list from hook_meck_keys_info().
 *
 * @param array $definitions
 *   All definitions, keyed by store id; each has a "provider" (module name).
 */
function hook_meck_keys_info_alter(array &$definitions): void {
  unset($definitions['mymodule.api_key']['validate']);
}

/**
 * @} End of "addtogroup hooks".
 */
