<?php

declare(strict_types=1);

namespace Drupal\meck_news_page;

/**
 * Story and event addresses at the site root (1.6.0, 1.6.1).
 *
 * Mike, Dec. 10, 2026: news.mecknc.gov/story, not news.mecknc.gov/news/story,
 * and the same for Calendar events (no /event/). The extra segment made the
 * breadcrumb longer, and on County News repeated the site name, since /news
 * is the listing page of the same name. This points the site's pattern at
 * /[node:title] and moves the items still under the prefix.
 *
 * Only on the sites in SITES; every other site keeps its patterns.
 */
final class RootPaths {

  /**
   * Site (index name, SiteScope::own()) => its rule.
   *
   * pattern: the pathauto pattern ID and label; bundles: the content types
   * (a type is kept only while it exists); prefix: the old segment.
   */
  public const SITES = [
    'countynews' => [
      'pattern' => 'news_path',
      'label' => 'News path',
      'bundles' => ['meck_news', 'news'],
      'prefix' => '/news/',
    ],
    'calendar' => [
      'pattern' => 'meck_event_path',
      'label' => 'Meck Event path',
      'bundles' => ['meck_event'],
      'prefix' => '/event/',
    ],
  ];

  /**
   * The new pattern.
   */
  public const PATTERN = '/[node:title]';

  /**
   * The rule for a site, or NULL.
   *
   * @param string|null $site
   *   The site's index name; NULL for this site.
   *
   * @return array{pattern: string, label: string, bundles: string[], prefix: string}|null
   *   The rule.
   */
  public static function rule(?string $site = NULL): ?array {
    if ($site === NULL) {
      $site = class_exists('\Drupal\meck_search\SiteScope') ? \Drupal\meck_search\SiteScope::own() : '';
    }
    return self::SITES[$site] ?? NULL;
  }

  /**
   * The root alias for an alias one level under a prefix, or NULL.
   *
   * "/news/county-closings" => "/county-closings". The listing page itself
   * ("/news") and deeper paths ("/news/a/b") are left alone.
   */
  public static function rootAlias(string $alias, string $prefix): ?string {
    if (!str_starts_with($alias, $prefix)) {
      return NULL;
    }
    $slug = substr($alias, strlen($prefix));
    return ($slug !== '' && !str_contains($slug, '/')) ? '/' . $slug : NULL;
  }

  /**
   * New items of the rule's types get /[node:title].
   *
   * @return string
   *   What changed.
   */
  public static function pattern(array $rule): string {
    if (!\Drupal::moduleHandler()->moduleExists('pathauto')) {
      return 'Pathauto is not on: no pattern changed.';
    }
    $storage = \Drupal::entityTypeManager()->getStorage('pathauto_pattern');
    /** @var \Drupal\pathauto\PathautoPatternInterface|null $pattern */
    $pattern = $storage->load($rule['pattern']);
    if (!$pattern) {
      $pattern = $storage->create([
        'id' => $rule['pattern'],
        'label' => $rule['label'],
        'type' => 'canonical_entities:node',
        'weight' => -5,
      ]);
    }
    $bundles = [];
    $types = \Drupal::entityTypeManager()->getStorage('node_type');
    foreach ($rule['bundles'] as $i => $bundle) {
      // The first type always; older ones while they exist.
      if ($i === 0 || $types->load($bundle)) {
        $bundles[$bundle] = $bundle;
      }
    }
    foreach ($pattern->getSelectionConditions() as $uuid => $condition) {
      if ($condition->getPluginId() === 'entity_bundle:node') {
        $pattern->removeSelectionCondition($uuid);
      }
    }
    $pattern->addSelectionCondition([
      'id' => 'entity_bundle:node',
      'negate' => FALSE,
      'context_mapping' => ['node' => 'node'],
      'bundles' => $bundles,
    ]);
    $pattern->setPattern(self::PATTERN);
    $pattern->setStatus(TRUE);
    $pattern->save();
    return $rule['label'] . ' pattern: ' . self::PATTERN . ' for ' . implode(', ', array_keys($bundles)) . '.';
  }

  /**
   * IDs of the aliases one level under the prefix, of the rule's types.
   *
   * @return int[]
   *   path_alias IDs.
   */
  public static function aliasIds(array $rule): array {
    $ids = \Drupal::entityQuery('path_alias')
      ->accessCheck(FALSE)
      ->condition('alias', $rule['prefix'], 'STARTS_WITH')
      ->condition('path', '/node/', 'STARTS_WITH')
      ->sort('id')
      ->execute();
    if (!$ids) {
      return [];
    }
    $nids = [];
    foreach (\Drupal::entityTypeManager()->getStorage('path_alias')->loadMultiple($ids) as $id => $alias) {
      if (self::rootAlias($alias->getAlias(), $rule['prefix']) !== NULL && preg_match('#^/node/(\d+)$#', $alias->getPath(), $m)) {
        $nids[(int) $id] = (int) $m[1];
      }
    }
    $news = \Drupal::entityQuery('node')
      ->accessCheck(FALSE)
      ->condition('nid', array_values($nids) ?: [0], 'IN')
      ->condition('type', $rule['bundles'], 'IN')
      ->execute();
    $news = array_flip(array_map('intval', $news));
    return array_keys(array_filter($nids, static fn($nid) => isset($news[$nid])));
  }

  /**
   * Moves some aliases to the root, each with a 301 from its old address.
   *
   * The slug stays the same; one already taken (another page, or a route)
   * gets pathauto's suffix ("-0").
   *
   * @param array $rule
   *   The site's rule.
   * @param int[] $ids
   *   path_alias IDs.
   *
   * @return array{moved: int, renamed: string[], redirects: int}
   *   Counts, and the slugs that needed a suffix.
   */
  public static function move(array $rule, array $ids): array {
    $out = ['moved' => 0, 'renamed' => [], 'redirects' => 0];
    $uniquifier = \Drupal::hasService('pathauto.alias_uniquifier') ? \Drupal::service('pathauto.alias_uniquifier') : NULL;
    $redirects = \Drupal::moduleHandler()->moduleExists('redirect');
    foreach (\Drupal::entityTypeManager()->getStorage('path_alias')->loadMultiple($ids) as $alias) {
      $old = $alias->getAlias();
      $new = self::rootAlias($old, $rule['prefix']);
      if ($new === NULL) {
        continue;
      }
      $want = $new;
      if ($uniquifier) {
        $uniquifier->uniquify($new, $alias->getPath(), $alias->language()->getId());
      }
      if ($new !== $want) {
        $out['renamed'][] = $want . ' => ' . $new;
      }
      // Redirect's auto_redirect adds the 301 from $old when this saves.
      $alias->setAlias($new)->save();
      $out['moved']++;
      // A plain lookup: Redirect's findMatchingRedirect() keeps the IDs it
      // found and reports a loop when asked twice in one request.
      if ($redirects && !\Drupal::entityTypeManager()->getStorage('redirect')->loadByProperties(['redirect_source__path' => ltrim($old, '/')])) {
        $redirect = \Drupal::entityTypeManager()->getStorage('redirect')->create();
        $redirect->setSource($old);
        $redirect->setRedirect($alias->getPath());
        $redirect->setLanguage($alias->language()->getId());
        $redirect->setStatusCode(301);
        $redirect->save();
        $out['redirects']++;
      }
    }
    return $out;
  }

}
