<?php

declare(strict_types=1);

namespace Drupal\meck_dam_collections;

/**
 * The picker field's value: "Title [id]" in the form, the ID when stored.
 */
final class CollectionValue {

  /**
   * The collection ID in a picker value ("Title [id]" or a bare ID), or ''.
   */
  public static function id(mixed $value): string {
    $value = is_scalar($value) ? trim((string) $value) : '';
    if (preg_match('/\[([0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12})\]\s*$/i', $value, $m)) {
      return strtolower($m[1]);
    }
    return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value) ? strtolower($value) : '';
  }

  /**
   * The picker text for a stored ID: "Current title [id]".
   *
   * Falls back to the last synced title, then to the bare ID, when the DAM
   * cannot be asked.
   */
  public static function label(string $id): string {
    if ($id === '') {
      return '';
    }
    $title = '';
    try {
      $title = (string) (\Drupal::service('meck_dam_collections.directory')->get($id)['title'] ?? '');
    }
    catch (\Throwable) {
    }
    if ($title === '' && \Drupal::hasService('meck_dam_collections.store')) {
      $title = (string) (\Drupal::service('meck_dam_collections.store')->snapshot($id)['title'] ?? '');
    }
    return $title !== '' ? $title . ' [' . $id . ']' : $id;
  }

  /**
   * The form element for picking a collection.
   */
  public static function element(array $element, string $id): array {
    return [
      '#type' => 'textfield',
      '#default_value' => static::label($id),
      '#maxlength' => 400,
      '#autocomplete_route_name' => 'meck_dam_collections.autocomplete',
      '#attributes' => ['spellcheck' => 'false'],
    ] + $element;
  }

}
