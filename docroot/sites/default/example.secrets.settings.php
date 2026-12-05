<?php

/**
 * @file
 * Template for the per-environment secrets file. NEVER commit real values.
 *
 * Copy to /mnt/files/<AH_SITE_GROUP>.<AH_SITE_ENVIRONMENT>/secrets.settings.php
 * on each Acquia environment (dev, test, prod). Every site in the environment
 * loads it (factory-hooks/post-settings-php/secrets.php), so a reinstalled or
 * new site gets these values without anyone entering them again.
 *
 * Meck keys and settings (meck_keys 1.1.0): a value here wins over the value
 * saved on Configuration > Meck Components > Keys and settings. Delete or
 * comment out any line you do not use; an empty string means "not set here".
 */

// Hero search: the whole JSON key file of the GA4 service account. Keep the
// JSON file next to this file, outside the docroot and the repository.
// $settings['meck_keys']['meck_hero_search.ga4_key'] = file_get_contents(__DIR__ . '/ga4-service-account.json');

// Meck Recite Me: browser key for the accessibility and language tools.
$settings['meck_keys']['meck_reciteme.key'] = '';

// Site search (SearchStax). Fill in the entries for this environment only
// (dev, stage or prod); local and the Acquia IDE read the dev entries.
$settings['meck_keys']['meck_search_suggest.autosuggest_endpoint_dev'] = '';
$settings['meck_keys']['meck_search_suggest.autosuggest_token_dev'] = '';
$settings['meck_keys']['meck_search_suggest.tracking_key_dev'] = '';
$settings['meck_keys']['meck_search_suggest.autosuggest_endpoint_stage'] = '';
$settings['meck_keys']['meck_search_suggest.autosuggest_token_stage'] = '';
$settings['meck_keys']['meck_search_suggest.tracking_key_stage'] = '';
$settings['meck_keys']['meck_search_suggest.autosuggest_endpoint_prod'] = '';
$settings['meck_keys']['meck_search_suggest.autosuggest_token_prod'] = '';
$settings['meck_keys']['meck_search_suggest.tracking_key_prod'] = '';

// SearchStax popular searches (shared by all environments).
$settings['meck_keys']['meck_search_suggest.popular_api_url'] = '';
$settings['meck_keys']['meck_search_suggest.popular_app_id'] = '';
$settings['meck_keys']['meck_search_suggest.popular_api_key'] = '';

// Search API: the SearchStax Read & Write token Drupal uses to read and index
// (App Settings > All APIs > Search & Indexing > Tokens in SearchStax). The
// server config in config/envs/{stage,prod} has an empty token; only the line
// for this environment's server belongs in its secrets file.
// Dev (app mecklenburgmeodev-16664, mecklenburgmeo_dev; dev indexes there):
// $config['search_api.server.searchstax_studio_dev_server']['backend_config']['connector_config']['update_token'] = '';
// Stage (app mecklenburgmeostage-16665):
// $config['search_api.server.searchstax_studio_stage_server']['backend_config']['connector_config']['update_token'] = '';
// Prod (app mecklenburgmeoprod-8118):
// $config['search_api.server.searchstax_studio_prod_server']['backend_config']['connector_config']['update_token'] = '';

// Acquia Optimize service account (meck_optimize). Normally entered once in Keys and
// settings on County, which writes the shared platform file instead.
$settings['meck_keys']['meck_optimize.api_key'] = '';
$settings['meck_keys']['meck_optimize.api_url'] = '';
$settings['meck_keys']['meck_optimize.accessibility'] = '';
