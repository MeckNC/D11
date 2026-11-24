<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book\Controller;

use Drupal\Core\Cache\CacheableJsonResponse;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Cache\CacheableResponse;
use Drupal\Core\Controller\ControllerBase;
use Drupal\meck_budget_book\Feed;
use Drupal\meck_budget_book\Store;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Request;

/**
 * The read-only JSON budget feed under /budget/api (1.6.0).
 *
 * Responses are cacheable (page cache, Varnish) and carry the budget book
 * cache tag, so publishing, importing or renaming clears them right away.
 */
final class FeedController extends ControllerBase {

  public function __construct(private readonly Feed $feed) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static($container->get('meck_budget_book.feed'));
  }

  /**
   * A JSON response with the budget book cache tag.
   */
  private static function json(?array $data, string $missing): CacheableJsonResponse {
    $res = new CacheableJsonResponse($data ?? ['schema' => Feed::SCHEMA, 'error' => $missing], $data === NULL ? 404 : 200);
    $res->setEncodingOptions(JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    $res->addCacheableDependency((new CacheableMetadata())->setCacheTags([Store::TAG])->setCacheContexts(['url.path']));
    $res->headers->set('X-Robots-Tag', 'noindex');
    return $res;
  }

  /**
   * /budget/api/years.
   */
  public function years(): CacheableJsonResponse {
    return self::json($this->feed->years(), '');
  }

  /**
   * /budget/api/{year}/departments.
   */
  public function departments(string $year): CacheableJsonResponse {
    $fy = $this->feed->resolve($year);
    return self::json($fy ? $this->feed->departments($fy) : NULL, 'No published budget year ' . $year . '.');
  }

  /**
   * /budget/api/{year}/department/{slug}.
   */
  public function department(string $year, string $slug): CacheableJsonResponse {
    $fy = $this->feed->resolve($year, $slug);
    return self::json($fy ? $this->feed->department($fy, $slug) : NULL, 'No published ' . $year . ' budget for ' . $slug . '.');
  }

  /**
   * /budget/api/{year}/departments/all: every department, full payloads.
   *
   * With ?download=1 the browser saves it as mecklenburg-budget-fy2027.json
   * (the "Download the data" links on /budget).
   */
  public function all(string $year, Request $request): CacheableJsonResponse {
    $fy = $this->feed->resolve($year);
    $data = $fy ? $this->feed->all($fy) : NULL;
    $res = self::json($data, 'No published budget year ' . $year . '.');
    $res->addCacheableDependency((new CacheableMetadata())->setCacheContexts(['url.query_args:download']));
    if ($data !== NULL && $request->query->get('download')) {
      $res->headers->set('Content-Disposition', HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, Feed::fileName($fy, 'json')));
    }
    return $res;
  }

  /**
   * /budget/api/{year}/departments/all.csv: the same data as flat rows.
   */
  public function csv(string $year): CacheableResponse {
    $fy = $this->feed->resolve($year);
    $rows = $fy ? $this->feed->csvRows($fy) : NULL;
    $res = new CacheableResponse($rows === NULL ? 'No published budget year ' . $year . '.' : Feed::csv($rows), $rows === NULL ? 404 : 200, [
      'Content-Type' => $rows === NULL ? 'text/plain; charset=utf-8' : 'text/csv; charset=utf-8',
      'X-Robots-Tag' => 'noindex',
    ]);
    if ($rows !== NULL) {
      $res->headers->set('Content-Disposition', HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, Feed::fileName($fy, 'csv')));
    }
    $res->addCacheableDependency((new CacheableMetadata())->setCacheTags([Store::TAG])->setCacheContexts(['url.path']));
    return $res;
  }

}
