<?php

namespace Drupal\meck_regions;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * The Department term (synced from Content Hub) that this site represents.
 *
 * Stored by term UUID, because Content Hub keeps UUIDs the same on every
 * site while term IDs differ.
 */
final class SiteDepartment {

  /** Value meaning "this site is www". */
  public const COUNTY = 'county';
  public const VOCABULARY = 'department';
  public const LIST_TAG = 'taxonomy_term_list:' . self::VOCABULARY;

  public function __construct(
    private ConfigFactoryInterface $config,
    private EntityTypeManagerInterface $entities,
  ) {}

  /**
   * The saved value: '', 'county', or a Department term UUID.
   */
  public function value(): string {
    return (string) ($this->config->get(CountySource::CONFIG)->get('site_department') ?? '');
  }

  /**
   * The header title shown next to the seal on the parent (www) site.
   */
  public function countyTitle(): string {
    $title = trim((string) ($this->config->get(CountySource::CONFIG)->get('county_title') ?? ''));
    return $title !== '' ? $title : 'Mecklenburg County Government';
  }

  /**
   * Department options for the select, sorted by name, keyed by UUID.
   */
  public function options(): array {
    if (!$this->entities->hasDefinition('taxonomy_term')) {
      return [];
    }
    $storage = $this->entities->getStorage('taxonomy_term');
    $ids = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('vid', self::VOCABULARY)
      ->sort('name')
      ->execute();
    $options = [];
    foreach ($storage->loadMultiple($ids) as $term) {
      $options[$term->uuid()] = $term->label();
    }
    return $options;
  }

  /**
   * The chosen department as [name, url], or NULL for www or none chosen.
   */
  public function current(?CacheableMetadata $cache = NULL): ?array {
    $cache?->addCacheTags([CountySource::TAG, self::LIST_TAG]);
    $uuid = $this->value();
    if ($uuid === '' || $uuid === self::COUNTY || !$this->entities->hasDefinition('taxonomy_term')) {
      return NULL;
    }
    $terms = $this->entities->getStorage('taxonomy_term')->loadByProperties([
      'uuid' => $uuid,
      'vid' => self::VOCABULARY,
    ]);
    $term = reset($terms);
    if (!$term) {
      return NULL;
    }
    $cache?->addCacheableDependency($term);
    $url = '';
    if ($term->hasField('field_department_url') && !$term->get('field_department_url')->isEmpty()) {
      try {
        $url = $term->get('field_department_url')->first()->getUrl()->toString();
      }
      catch (\Throwable) {
        $url = '';
      }
    }
    return ['name' => (string) $term->label(), 'url' => $url, 'uuid' => $uuid];
  }

}
