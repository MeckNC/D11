<?php

declare(strict_types=1);

namespace Drupal\meck_listing_filter\Source;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Entity\FieldableEntityInterface;
use Drupal\meck_listing_filter\Query;

/**
 * Reads listing items from this site's own content (no search index).
 *
 * Parks live only on parkandrec and historic properties only on hl, so on
 * their home site the listing reads the database directly: nothing to
 * index, nothing to query on SearchStax.
 */
class LocalNodes {

  public function __construct(protected EntityTypeManagerInterface $entityTypeManager) {}

  /**
   * Published nodes of a type, A to Z.
   *
   * @return \Drupal\Core\Entity\FieldableEntityInterface[]
   *   The nodes.
   */
  public function published(string $bundle): array {
    $storage = $this->entityTypeManager->getStorage('node');
    $ids = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('type', $bundle)
      ->condition('status', 1)
      ->sort('title')
      ->execute();
    $nodes = [];
    foreach (array_chunk(array_values($ids), 100) as $chunk) {
      foreach ($storage->loadMultiple($chunk) as $node) {
        if ($node instanceof FieldableEntityInterface && !static::excluded($node)) {
          $nodes[] = $node;
        }
      }
    }
    return $nodes;
  }

  /**
   * How many published nodes of a type there are.
   */
  public function count(string $bundle): int {
    return (int) $this->entityTypeManager->getStorage('node')->getQuery()
      ->accessCheck(FALSE)
      ->condition('type', $bundle)
      ->condition('status', 1)
      ->count()
      ->execute();
  }

  /**
   * TRUE when the node is set to "Exclude from search".
   */
  public static function excluded(FieldableEntityInterface $node): bool {
    return $node->hasField('field_exclude_from_search') && (bool) $node->get('field_exclude_from_search')->value;
  }

  /**
   * The parts every item has: id, title, url, summary, image.
   */
  public static function base(FieldableEntityInterface $node): array {
    try {
      $url = $node->toUrl('canonical', ['absolute' => TRUE])->toString();
    }
    catch (\Throwable) {
      $url = '';
    }
    $image = NULL;
    if (\Drupal::hasService('meck_news_listing.card_image')) {
      $data = \Drupal::service('meck_news_listing.card_image')->forNode($node);
      if (is_array($data) && !empty($data['src'])) {
        $image = ['src' => (string) $data['src'], 'alt' => (string) ($data['alt'] ?? '')];
      }
    }
    $summary = '';
    if ($node->hasField('field_summary') && !$node->get('field_summary')->isEmpty()) {
      $summary = trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) $node->get('field_summary')->value)));
    }
    return [
      'id' => strtolower(rtrim($url, '/')),
      'title' => (string) $node->label(),
      'url' => $url,
      'summary' => $summary,
      'image' => $image,
      'address' => '',
      'tag' => '',
      'icons' => [],
      'facets' => [],
      'text' => '',
    ];
  }

  /**
   * Facet options from a term reference field: key => label.
   *
   * @return array<string, string>
   *   The options.
   */
  public static function termOptions(FieldableEntityInterface $node, string $field): array {
    $out = [];
    if (!$node->hasField($field)) {
      return $out;
    }
    foreach ($node->get($field) as $item) {
      $term = $item->entity;
      if ($term && (!method_exists($term, 'isPublished') || $term->isPublished())) {
        $out[Query::optionKey((string) $term->label())] = (string) $term->label();
      }
    }
    return $out;
  }

  /**
   * A vocabulary's terms in order: key => [label, icon].
   *
   * @return array<string, array{label: string, icon: string}>
   *   The terms.
   */
  public function vocabulary(string $vid): array {
    $out = [];
    try {
      $terms = $this->entityTypeManager->getStorage('taxonomy_term')->loadByProperties(['vid' => $vid, 'status' => 1]);
    }
    catch (\Throwable) {
      return $out;
    }
    uasort($terms, static fn($a, $b): int => ((int) $a->getWeight() <=> (int) $b->getWeight()) ?: strnatcasecmp((string) $a->label(), (string) $b->label()));
    foreach ($terms as $term) {
      $out[Query::optionKey((string) $term->label())] = [
        'label' => (string) $term->label(),
        'icon' => $term->hasField('field_meck_icon') ? trim((string) $term->get('field_meck_icon')->value) : '',
      ];
    }
    return $out;
  }

  /**
   * A one-line address from an address field, or ''.
   *
   * For example "1900 East Blvd, Charlotte, NC 28203".
   */
  public static function address(FieldableEntityInterface $node): string {
    if (!$node->hasField('field_address') || $node->get('field_address')->isEmpty()) {
      return '';
    }
    $a = $node->get('field_address')->first()->getValue();
    $parts = array_filter([
      trim((string) ($a['address_line1'] ?? '')),
      trim((string) ($a['locality'] ?? '')),
      trim(trim((string) ($a['administrative_area'] ?? '')) . ' ' . trim((string) ($a['postal_code'] ?? ''))),
    ]);
    return implode(', ', $parts);
  }

}
