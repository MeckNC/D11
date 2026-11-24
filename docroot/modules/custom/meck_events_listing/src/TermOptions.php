<?php

declare(strict_types=1);

namespace Drupal\meck_events_listing;

use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * Filter choices read live from the real vocabularies and Facility pages.
 *
 * Nothing is hardcoded: the options are the vocabulary's terms at the time
 * the form is built, in the vocabulary's own order (weight, then name),
 * indented by depth. Values are term UUIDs, the same values the Datum blocks
 * pass to views.view.event_listing.
 */
class TermOptions {

  public function __construct(protected EntityTypeManagerInterface $entityTypeManager) {}

  /**
   * Whether the vocabulary exists on this site.
   */
  public function hasVocabulary(string $vid): bool {
    return $this->entityTypeManager->hasDefinition('taxonomy_vocabulary')
      && $this->entityTypeManager->getStorage('taxonomy_vocabulary')->load($vid) !== NULL;
  }

  /**
   * UUID => label for every term in a vocabulary ("- " per depth level).
   *
   * @return array<string, string>
   *   The options.
   */
  public function options(string $vid): array {
    if (!$this->hasVocabulary($vid)) {
      return [];
    }
    $options = [];
    /** @var \Drupal\taxonomy\TermStorageInterface $storage */
    $storage = $this->entityTypeManager->getStorage('taxonomy_term');
    foreach ($storage->loadTree($vid, 0, NULL, TRUE) as $term) {
      $depth = (int) ($term->depth ?? 0);
      $options[(string) $term->uuid()] = str_repeat('- ', $depth) . $term->label();
    }
    return $options;
  }

  /**
   * Node IDs for saved node UUIDs (for the Facility autocomplete).
   *
   * @return \Drupal\Core\Entity\EntityInterface[]
   *   The nodes that still exist.
   */
  public function nodesByUuid(array $uuids): array {
    $uuids = array_values(array_filter(array_map('strval', $uuids)));
    if (!$uuids) {
      return [];
    }
    $storage = $this->entityTypeManager->getStorage('node');
    $ids = $storage->getQuery()->accessCheck(FALSE)->condition('uuid', $uuids, 'IN')->execute();
    return $ids ? array_values($storage->loadMultiple($ids)) : [];
  }

  /**
   * UUIDs for autocomplete values ([['target_id' => 12], ...]).
   *
   * @return string[]
   *   The UUIDs.
   */
  public function uuidsForNodeValues(mixed $values): array {
    $ids = [];
    foreach ((array) $values as $value) {
      $id = is_array($value) ? ($value['target_id'] ?? NULL) : $value;
      if (is_numeric($id)) {
        $ids[] = (int) $id;
      }
    }
    if (!$ids) {
      return [];
    }
    $out = [];
    foreach ($this->entityTypeManager->getStorage('node')->loadMultiple($ids) as $node) {
      $out[] = (string) $node->uuid();
    }
    return $out;
  }

}
