<?php

declare(strict_types=1);

namespace Drupal\meck_listing_search\Controller;

use Drupal\Core\Cache\CacheableJsonResponse;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\meck_listing_search\Searcher;
use Drupal\meck_listing_search\Snapshot;
use Drupal\meck_listing_search\SourceManager;
use Drupal\meck_listing_search\Suggestions;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * GET /meck-listing-search/suggestions/{source}: the Keyword box list.
 *
 * Built from the saved copy only (never from SearchStax, and never builds a
 * copy), cached until the copy or the synonyms change. Titles, page
 * addresses and filter labels that are already public on the listing page.
 */
final class SuggestionsController implements ContainerInjectionInterface {

  public function __construct(
    protected SourceManager $sources,
    protected Snapshot $snapshot,
    protected ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('meck_listing_search.sources'),
      $container->get('meck_listing_search.snapshot'),
      $container->get('config.factory'),
    );
  }

  /**
   * The suggestions for one listing.
   */
  public function suggestions(string $source): Response {
    $listing = $this->sources->get($source);
    $meta = (new CacheableMetadata())
      ->addCacheTags([Snapshot::cacheTag($source), 'config:meck_listing_search.settings'])
      ->setCacheMaxAge(3600);
    if (!$listing) {
      $response = new CacheableJsonResponse(['error' => 'No such listing.'], 404);
    }
    else {
      $synonyms = Searcher::parseSynonyms((string) $this->configFactory->get('meck_listing_search.settings')->get('synonyms'));
      $response = new CacheableJsonResponse([
        'source' => $source,
        'suggestions' => Suggestions::build($this->snapshot->peek($source), $listing->facets(), $synonyms),
      ]);
      $response->setPublic();
      $response->setMaxAge(3600);
    }
    $response->headers->set('X-Content-Type-Options', 'nosniff');
    $response->headers->set('X-Robots-Tag', 'noindex');
    $response->addCacheableDependency($meta);
    return $response;
  }

}
