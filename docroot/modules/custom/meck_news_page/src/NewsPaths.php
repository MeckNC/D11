<?php

declare(strict_types=1);

namespace Drupal\meck_news_page;

/**
 * County News story addresses at the site root (1.6.0).
 *
 * Mike, Dec. 10, 2026: news.mecknc.gov/story, not news.mecknc.gov/news/story.
 * The /news segment made the breadcrumb repeat the site name ("Mecklenburg
 * County News Releases > Mecklenburg County News Releases > story"), since
 * /news is the news listing page of the same name. Most stories were already
 * imported at the root; this moves the rest and points the News path
 * pattern (which still named the old "news" type) at Meck News.
 *
 * County News only: other sites keep their news patterns and addresses.
 */
final class NewsPaths {

  /**
   * The site this applies to (its index name, SiteScope::own()).
   */
  public const SITE = 'countynews';

  /**
   * The Meck News pathauto pattern.
   */
  public const PATTERN_ID = 'news_path';
  public const PATTERN = '/[node:title]';

  /**
   * The old prefix.
   */
  public const PREFIX = '/news/';

  /**
   * Whether this is the County News site.
   */
  public static function applies(): bool {
    return class_exists('\Drupal\meck_search\SiteScope') && \Drupal\meck_search\SiteScope::own() === self::SITE;
  }

  /**
   * The root alias for an alias under /news/, or NULL.
   *
   * "/news/county-closings" => "/county-closings". The listing page itself
   * ("/news") and deeper paths ("/news/a/b") are left alone.
   */
  public static function rootAlias(string $alias): ?string {
    if (!str_starts_with($alias, self::PREFIX)) {
      return NULL;
    }
    $slug = substr($alias, strlen(self::PREFIX));
    return ($slug !== '' && !str_contains($slug, '/')) ? '/' . $slug : NULL;
  }

  /**
   * New Meck News stories get /[node:title].
   *
   * @return string
   *   What changed.
   */
  public static function pattern(): string {
    if (!\Drupal::moduleHandler()->moduleExists('pathauto')) {
      return 'Pathauto is not on: no pattern changed.';
    }
    $storage = \Drupal::entityTypeManager()->getStorage('pathauto_pattern');
    /** @var \Drupal\pathauto\PathautoPatternInterface|null $pattern */
    $pattern = $storage->load(self::PATTERN_ID);
    if (!$pattern) {
      $pattern = $storage->create([
        'id' => self::PATTERN_ID,
        'label' => 'News path',
        'type' => 'canonical_entities:node',
        'weight' => -5,
      ]);
    }
    $bundles = ['meck_news' => 'meck_news'];
    // Keep the old type while it exists.
    if (\Drupal::entityTypeManager()->getStorage('node_type')->load('news')) {
      $bundles['news'] = 'news';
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
    return 'News path pattern: ' . self::PATTERN . ' for ' . implode(', ', array_keys($bundles)) . '.';
  }

  /**
   * IDs of the /news/… aliases of Meck News stories.
   *
   * @return int[]
   *   path_alias IDs.
   */
  public static function aliasIds(): array {
    $ids = \Drupal::entityQuery('path_alias')
      ->accessCheck(FALSE)
      ->condition('alias', self::PREFIX, 'STARTS_WITH')
      ->condition('path', '/node/', 'STARTS_WITH')
      ->sort('id')
      ->execute();
    if (!$ids) {
      return [];
    }
    $nids = [];
    foreach (\Drupal::entityTypeManager()->getStorage('path_alias')->loadMultiple($ids) as $id => $alias) {
      if (self::rootAlias($alias->getAlias()) !== NULL && preg_match('#^/node/(\d+)$#', $alias->getPath(), $m)) {
        $nids[(int) $id] = (int) $m[1];
      }
    }
    $news = \Drupal::entityQuery('node')
      ->accessCheck(FALSE)
      ->condition('nid', array_values($nids) ?: [0], 'IN')
      ->condition('type', ['meck_news', 'news'], 'IN')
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
   * @param int[] $ids
   *   path_alias IDs.
   *
   * @return array{moved: int, renamed: string[], redirects: int}
   *   Counts, and the slugs that needed a suffix.
   */
  public static function move(array $ids): array {
    $out = ['moved' => 0, 'renamed' => [], 'redirects' => 0];
    $uniquifier = \Drupal::hasService('pathauto.alias_uniquifier') ? \Drupal::service('pathauto.alias_uniquifier') : NULL;
    $redirects = \Drupal::moduleHandler()->moduleExists('redirect');
    foreach (\Drupal::entityTypeManager()->getStorage('path_alias')->loadMultiple($ids) as $alias) {
      $old = $alias->getAlias();
      $new = self::rootAlias($old);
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
