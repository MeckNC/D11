<?php

declare(strict_types=1);

namespace Drupal\meck_datalayer;

use Drupal\Component\Utility\Unicode;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\EntityRepositoryInterface;
use Drupal\Core\Render\Markup;
use Drupal\Core\Routing\AdminContext;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\node\NodeInterface;
use Drupal\taxonomy\TermInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Builds the dataLayer push for the current page.
 *
 * Output only on the canonical node page (entity.node.canonical) and never
 * on an admin route. The push holds page facts only (content type, node ID,
 * site host, published term names). Nothing about the visitor is read, so the
 * same values are safe in the anonymous page cache and in Varnish. Cache
 * contexts: route (which node) and url.site (which host). Cache tags: the
 * node and every pushed term.
 */
class DataLayerBuilder {

  /**
   * The JavaScript global the google_tag module uses (its default).
   */
  public const DATA_LAYER = 'dataLayer';

  /**
   * Key prefix for the term names of one vocabulary: tags_<vocabulary id>.
   */
  public const TERM_PREFIX = 'tags_';

  /**
   * Most term names pushed per vocabulary.
   */
  public const MAX_TERMS = 10;

  /**
   * Most vocabularies pushed per page.
   */
  public const MAX_VOCABULARIES = 10;

  /**
   * Longest term name pushed (characters); GA4 values stop at 100.
   */
  public const MAX_LABEL = 100;

  /**
   * Head weight: after the charset meta tag (-1000), before everything else.
   */
  public const WEIGHT = -999;

  public function __construct(
    protected RouteMatchInterface $routeMatch,
    protected AdminContext $adminContext,
    protected RequestStack $requestStack,
    protected EntityRepositoryInterface $entityRepository,
  ) {}

  /**
   * Adds the head script (when the page is a public node page) + cacheability.
   */
  public function attach(array &$attachments): void {
    $cache = CacheableMetadata::createFromRenderArray($attachments);
    $cache->addCacheContexts(['route', 'url.site']);
    $node = $this->currentNode();
    if ($node) {
      $request = $this->requestStack->getCurrentRequest();
      $host = $request ? $request->getHost() : '';
      $data = $this->build($node, $host, $cache);
      $attachments['#attached']['html_head'][] = [static::scriptElement($data), 'meck_datalayer'];
    }
    $cache->applyTo($attachments);
  }

  /**
   * The node of a public node page, or NULL (admin, edit, layout, user...).
   */
  public function currentNode(): ?NodeInterface {
    if ($this->routeMatch->getRouteName() !== 'entity.node.canonical') {
      return NULL;
    }
    $route = $this->routeMatch->getRouteObject();
    if ($route && $this->adminContext->isAdminRoute($route)) {
      return NULL;
    }
    $node = $this->routeMatch->getParameter('node');
    return $node instanceof NodeInterface ? $node : NULL;
  }

  /**
   * The values to push for one node.
   *
   * @return array
   *   contentType, nodeId, siteHost, then tags_<vocabulary> => term names
   *   (published terms only, field order, no duplicates, capped).
   */
  public function build(NodeInterface $node, string $host, ?CacheableMetadata $cache = NULL): array {
    $cache = $cache ?? new CacheableMetadata();
    $cache->addCacheableDependency($node);
    $cache->addCacheContexts(['languages:language_content']);
    $data = [
      'contentType' => (string) $node->bundle(),
      'nodeId' => (string) $node->id(),
      'siteHost' => static::cleanHost($host),
    ];
    $terms = [];
    foreach ($node->getFieldDefinitions() as $name => $definition) {
      if ($definition->getType() !== 'entity_reference' || $definition->getSetting('target_type') !== 'taxonomy_term') {
        continue;
      }
      if ($node->get($name)->isEmpty()) {
        continue;
      }
      foreach ($node->get($name)->referencedEntities() as $term) {
        if (!$term instanceof TermInterface) {
          continue;
        }
        $term = $this->entityRepository->getTranslationFromContext($term);
        if (!$term->isPublished()) {
          continue;
        }
        $key = static::vocabularyKey((string) $term->bundle());
        $label = static::cleanLabel((string) $term->label());
        if ($key === NULL || $label === '') {
          continue;
        }
        if (!isset($terms[$key]) && count($terms) >= static::MAX_VOCABULARIES) {
          continue;
        }
        $terms[$key] = $terms[$key] ?? [];
        if (count($terms[$key]) < static::MAX_TERMS && !in_array($label, $terms[$key], TRUE)) {
          $terms[$key][] = $label;
          $cache->addCacheableDependency($term);
        }
      }
    }
    ksort($terms);
    return $data + $terms;
  }

  /**
   * The dataLayer key for a vocabulary machine name, e.g. tags_department.
   */
  public static function vocabularyKey(string $vid): ?string {
    $vid = strtolower($vid);
    return preg_match('/^[a-z0-9_]{1,64}$/', $vid) ? static::TERM_PREFIX . $vid : NULL;
  }

  /**
   * A term name on one line (no control characters), at most MAX_LABEL chars.
   *
   * The text is kept as typed; script() makes it safe inside the page.
   */
  public static function cleanLabel(string $label): string {
    $label = trim((string) preg_replace('/[\s\p{Cc}]+/u', ' ', $label));
    return Unicode::truncate($label, static::MAX_LABEL, TRUE);
  }

  /**
   * The host name only (lower case, no port), or '' when it is not a host.
   */
  public static function cleanHost(string $host): string {
    $host = strtolower(trim($host));
    return preg_match('/^[a-z0-9.-]{1,253}$/', $host) ? $host : '';
  }

  /**
   * The inline script: JSON with <, >, &, ' and " escaped (safe in HTML).
   */
  public static function script(array $data): string {
    $json = json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === FALSE) {
      $json = '{}';
    }
    $name = static::DATA_LAYER;
    return "window.$name=window.$name||[];window.$name.push($json);";
  }

  /**
   * The html_head render element for the script.
   */
  public static function scriptElement(array $data): array {
    return [
      '#type' => 'html_tag',
      '#tag' => 'script',
      '#value' => Markup::create(static::script($data)),
      '#attributes' => ['data-meck-datalayer' => '1.0.0'],
      '#weight' => static::WEIGHT,
    ];
  }

}
