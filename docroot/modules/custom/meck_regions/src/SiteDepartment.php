<?php

namespace Drupal\meck_regions;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Url;
use Drupal\node\NodeInterface;

/**
 * The Department term (synced from Content Hub) that this site represents.
 *
 * Stored by term UUID, because Content Hub keeps UUIDs the same on every
 * site while term IDs differ.
 *
 * 1.0.13: department sites take the Department list from the parent site
 * (/meck-regions/settings/departments on www, County Stage for Stage), so a
 * new site needs no terms of its own. Local terms are the fallback when the
 * parent cannot be reached, and www itself always uses its own.
 */
final class SiteDepartment {

  /** Value meaning "this site is www". */
  public const COUNTY = 'county';
  public const VOCABULARY = 'department';
  public const LIST_TAG = 'taxonomy_term_list:' . self::VOCABULARY;

  /** The parent site's feed. */
  public const FEED = '/meck-regions/settings/departments';

  public function __construct(
    private ConfigFactoryInterface $config,
    private EntityTypeManagerInterface $entities,
    private ?CountySource $county = NULL,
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
   * The department's short name (1.0.15), for example BOCC. Since 1.0.19
   * it no longer names the breadcrumb (the home page's Breadcrumb title
   * does): the saved abbreviation, else the department name's initials
   * ("and", "of", "the", "for" skipped), else ''.
   */
  public function abbreviation(?CacheableMetadata $cache = NULL): string {
    $cache?->addCacheTags([CountySource::TAG]);
    $saved = trim((string) ($this->config->get(CountySource::CONFIG)->get('site_abbreviation') ?? ''));
    if ($saved !== '') {
      return $saved;
    }
    $department = $this->current($cache);
    return $department ? self::initials($department['name']) : '';
  }

  /**
   * The site home crumb's text (1.0.19, Mike, Dec. 12, 2026).
   *
   * The home page's Breadcrumb title (its Edit form, "Breadcrumb"), else the
   * home page's title, else ''. One tool for every crumb: there is no site
   * setting for the breadcrumb any more.
   */
  public function homeCrumb(?CacheableMetadata $cache = NULL): string {
    $node = $this->homeNode($cache);
    if (!$node) {
      return '';
    }
    $own = $this->ownBreadcrumbTitle($node);
    return $own !== '' ? $own : trim((string) $node->label());
  }

  /**
   * The home page's own Breadcrumb title (1.0.19), or '' when it is empty.
   */
  public function homeBreadcrumbTitle(?CacheableMetadata $cache = NULL): string {
    $node = $this->homeNode($cache);
    return $node ? $this->ownBreadcrumbTitle($node) : '';
  }

  /**
   * A node's Breadcrumb title, or ''.
   */
  private function ownBreadcrumbTitle(NodeInterface $node): string {
    return $node->hasField('meck_breadcrumb_title') ? trim((string) $node->get('meck_breadcrumb_title')->value) : '';
  }

  /**
   * The site's home page node (Basic site settings' front page), or NULL.
   */
  private function homeNode(?CacheableMetadata $cache = NULL): ?NodeInterface {
    $cache?->addCacheTags(['config:system.site']);
    $front = (string) $this->config->get('system.site')->get('page.front');
    if ($front === '') {
      return NULL;
    }
    try {
      $url = Url::fromUserInput($front);
      if (!$url->isRouted() || $url->getRouteName() !== 'entity.node.canonical') {
        return NULL;
      }
      $node = $this->entities->getStorage('node')->load($url->getRouteParameters()['node'] ?? 0);
    }
    catch (\Throwable) {
      return NULL;
    }
    if (!$node instanceof NodeInterface) {
      return NULL;
    }
    $cache?->addCacheableDependency($node);
    $node = \Drupal::service('entity.repository')->getTranslationFromContext($node);
    return $node instanceof NodeInterface ? $node : NULL;
  }

  /**
   * Initials of a name: "Office of Tax Administration" gives OTA.
   */
  public static function initials(string $name): string {
    $words = preg_split('/[\s\-\/,]+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);
    $words = array_values(array_filter($words, static fn(string $w): bool => !in_array(mb_strtolower($w), ['and', '&', 'of', 'the', 'for'], TRUE)));
    if (count($words) === 1) {
      return $words[0];
    }
    return implode('', array_map(static fn(string $w): string => mb_strtoupper(mb_substr($w, 0, 1)), $words));
  }

  /**
   * Department options for the select, sorted by name, keyed by UUID.
   */
  public function options(): array {
    $parent = $this->parentList();
    if ($parent) {
      $options = array_map(static fn(array $d): string => $d['name'], $parent);
      asort($options, SORT_NATURAL | SORT_FLAG_CASE);
      return $options;
    }
    return $this->localOptions();
  }

  /**
   * This site's own Department terms, sorted by name, keyed by UUID.
   */
  public function localOptions(): array {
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
      // 1.0.13: the department comes from the parent site's list.
      $cache?->addCacheTags(CountySource::ROLE_TAGS)->mergeCacheMaxAge(600);
      $parent = $this->parentList()[$uuid] ?? NULL;
      return $parent ? ['name' => $parent['name'], 'url' => $parent['url'], 'uuid' => $uuid] : NULL;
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


  /**
   * Every Department term as uuid => [name, url] (the parent's feed).
   */
  public function export(): array {
    if (!$this->entities->hasDefinition('taxonomy_term')) {
      return [];
    }
    $storage = $this->entities->getStorage('taxonomy_term');
    $ids = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('vid', self::VOCABULARY)
      ->condition('status', 1)
      ->sort('name')
      ->execute();
    $out = [];
    foreach ($storage->loadMultiple($ids) as $term) {
      $url = '';
      if ($term->hasField('field_department_url') && !$term->get('field_department_url')->isEmpty()) {
        try {
          $url = $term->get('field_department_url')->first()->getUrl()->setAbsolute()->toString();
        }
        catch (\Throwable) {
          $url = '';
        }
      }
      $out[$term->uuid()] = ['name' => (string) $term->label(), 'url' => $url];
    }
    return $out;
  }

  /**
   * The parent site's Department list, or [] on www or when unavailable.
   */
  private function parentList(): array {
    if (!$this->county || $this->county->role() === 'county') {
      return [];
    }
    $data = $this->county->fetch(self::FEED);
    $list = [];
    foreach ((array) ($data['departments'] ?? []) as $uuid => $row) {
      if (is_string($uuid) && preg_match('/^[0-9a-f-]{36}$/i', $uuid) && is_array($row) && is_string($row['name'] ?? NULL) && $row['name'] !== '') {
        $url = (string) ($row['url'] ?? '');
        $list[$uuid] = [
          'name' => $row['name'],
          'url' => preg_match('~^https?://~i', $url) ? $url : '',
        ];
      }
    }
    return $list;
  }

}
