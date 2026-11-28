<?php

declare(strict_types=1);

namespace Drupal\meck_service_categories;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Entity\FieldableEntityInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;

/**
 * Keeps this site's three shared vocabularies matching the lists.
 *
 * Terms are matched by their Key field, never by name, so a renamed label
 * renames the term and services keep their tags. An option that is hidden,
 * or no longer in the list, is unpublished rather than deleted, so nothing
 * that points at it breaks; it comes back if the option returns.
 */
class TermSync {

  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
    protected LoggerChannelFactoryInterface $loggerFactory,
  ) {}

  /**
   * Makes the vocabularies match the lists.
   *
   * @param array $lists
   *   Clean lists (CategoryLists::clean()).
   *
   * @return array{created: int, updated: int, unpublished: int}
   *   What changed.
   */
  public function sync(array $lists): array {
    $storage = $this->entityTypeManager->getStorage('taxonomy_term');
    $done = ['created' => 0, 'updated' => 0, 'unpublished' => 0];
    foreach (CategoryLists::LISTS as $id => $info) {
      if (!$this->entityTypeManager->getStorage('taxonomy_vocabulary')->load($info['vocabulary'])) {
        continue;
      }
      /** @var \Drupal\taxonomy\TermInterface[] $terms */
      $terms = $storage->loadByProperties(['vid' => $info['vocabulary']]);
      $by_key = [];
      foreach ($terms as $term) {
        $key = $term->hasField('field_meck_key') ? (string) $term->get('field_meck_key')->value : '';
        if ($key !== '' && !isset($by_key[$key])) {
          $by_key[$key] = $term;
        }
      }
      $wanted = [];
      foreach (array_values((array) ($lists[$id] ?? [])) as $weight => $option) {
        $key = (string) $option['key'];
        $wanted[$key] = TRUE;
        $published = empty($option['hidden']);
        $term = $by_key[$key] ?? NULL;
        if (!$term) {
          $storage->create([
            'vid' => $info['vocabulary'],
            'name' => $option['label'],
            'field_meck_key' => $key,
            'weight' => $weight,
            'status' => $published,
          ])->save();
          $done['created']++;
          continue;
        }
        if ($term->label() !== $option['label'] || (int) $term->getWeight() !== $weight || $term->isPublished() !== $published) {
          $term->setName($option['label']);
          $term->setWeight($weight);
          $published ? $term->setPublished() : $term->setUnpublished();
          $term->save();
          $done['updated']++;
        }
      }
      // Terms no longer in the list (or with no key): unpublished, kept.
      foreach ($terms as $term) {
        $key = $term->hasField('field_meck_key') ? (string) $term->get('field_meck_key')->value : '';
        $kept = $key !== '' && isset($wanted[$key]) && ($by_key[$key] ?? NULL) === $term;
        if (!$kept && $term->isPublished()) {
          $term->setUnpublished()->save();
          $done['unpublished']++;
        }
      }
    }
    if (array_sum($done)) {
      $this->loggerFactory->get('meck_service_categories')->info('Shared service lists applied: @c created, @u updated, @n unpublished.', [
        '@c' => $done['created'],
        '@u' => $done['updated'],
        '@n' => $done['unpublished'],
      ]);
    }
    return $done;
  }

  /**
   * The term ID of this site's department, or NULL.
   */
  public function siteDepartmentTerm(): ?int {
    $key = (string) \Drupal::config('meck_service_categories.site')->get('department');
    if ($key === '') {
      return NULL;
    }
    return $this->termByKey('meck_department', $key);
  }

  /**
   * A shared term's ID by key, or NULL.
   */
  public function termByKey(string $vocabulary, string $key): ?int {
    $terms = $this->entityTypeManager->getStorage('taxonomy_term')->loadByProperties([
      'vid' => $vocabulary,
      'field_meck_key' => $key,
    ]);
    return $terms ? (int) array_key_first($terms) : NULL;
  }

  /**
   * TRUE when a node's field points at the shared vocabulary of a list.
   */
  public function usesSharedList(EntityInterface $node, string $field, string $list): bool {
    if (!$node instanceof FieldableEntityInterface || !$node->hasField($field)) {
      return FALSE;
    }
    $bundles = (array) ($node->getFieldDefinition($field)->getSetting('handler_settings')['target_bundles'] ?? []);
    return array_keys($bundles) === [CategoryLists::LISTS[$list]['vocabulary']];
  }

}
