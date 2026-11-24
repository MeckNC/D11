<?php

declare(strict_types=1);

namespace Drupal\meck_hero_search\Suggestion\Source;

use Drupal\Core\Site\Settings;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\meck_hero_search\Suggestion\SuggestionSourceInterface;

/**
 * Base for a source that needs a connection this module does not create.
 *
 * PLUGGABLE SOURCE, NOT CONNECTED IN 1.0.0. The connection (API key or
 * service account) has to be created and stored by the site owner; this
 * module never creates keys or tokens. Until a subclass implements
 * fetchConnected() and the setting below is filled in, isAvailable() is
 * FALSE and fetch() returns nothing, so no suggestion ever appears from it.
 *
 * settings.php: $settings['meck_hero_search']['sources'][ID] = [...].
 */
abstract class NotConnectedSourceBase implements SuggestionSourceInterface {

  use StringTranslationTrait;

  /**
   * The settings.php array for this source ([] when absent).
   */
  protected function settings(): array {
    $all = Settings::get('meck_hero_search', []);
    $mine = is_array($all) ? ($all['sources'][$this->id()] ?? []) : [];
    return is_array($mine) ? $mine : [];
  }

  /**
   * Settings keys that must be present before the source can be read.
   *
   * @return string[]
   *   Keys.
   */
  abstract protected function requiredSettings(): array;

  /**
   * Reads the terms once connected (not implemented in 1.0.0).
   */
  protected function fetchConnected(int $limit): array {
    return [];
  }

  /**
   * Whether a subclass has a working reader.
   */
  protected function hasReader(): bool {
    return FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public function isAvailable(): bool {
    if (!$this->hasReader()) {
      return FALSE;
    }
    $settings = $this->settings();
    foreach ($this->requiredSettings() as $key) {
      if (empty($settings[$key])) {
        return FALSE;
      }
    }
    return TRUE;
  }

  /**
   * {@inheritdoc}
   */
  public function fetch(int $limit = 20): array {
    return $this->isAvailable() ? $this->fetchConnected($limit) : [];
  }

}
