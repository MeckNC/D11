<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\meck_budget_book\Builder;
use Drupal\meck_budget_book\Intro;
use Drupal\meck_budget_book\Store;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Routing\LocalRedirectResponse;
use Drupal\Core\Url;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Public budget book pages.
 */
final class PublicController extends ControllerBase {

  public function __construct(
    private readonly Builder $builder,
    private readonly Store $store,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static($container->get('meck_budget_book.builder'), $container->get('meck_budget_book.store'));
  }

  /**
   * Query options from the request.
   */
  private function opts(Request $r): array {
    return [
      'fy' => $r->query->get('fy'),
      'compare' => $r->query->get('compare'),
      'preview' => (bool) $r->query->get('preview'),
      // Page mode: the module prints the H1 inside .mbb-wrap (the theme's
      // page title is emptied in meck_budget_book_preprocess_page_title()),
      // plus the agency jump bar and the Contents nav.
      'h1' => TRUE,
      'eyebrow' => TRUE,
      'mode' => 'page',
    ];
  }

  /**
   * An agency page.
   */
  public function agency(string $slug, Request $request): array {
    $build = $this->builder->agency($slug, $this->opts($request));
    if ($build === NULL) {
      throw new NotFoundHttpException();
    }
    return Builder::titleBand($build);
  }

  /**
   * 1.9.0: an Introduction section page.
   */
  public function intro(string $section, Request $request): array {
    $build = $this->builder->intro($section, $this->opts($request));
    if ($build === NULL) {
      throw new NotFoundHttpException();
    }
    return Builder::titleBand($build);
  }

  /**
   * 1.9.0: Introduction section page title.
   */
  public function introTitle(string $section): string {
    $fy = \Drupal::request()->query->get('fy');
    $year = (is_numeric($fy) ? $this->store->year((int) $fy) : NULL) ?? (($n = $this->store->newestPublished()) ? $this->store->year($n) : NULL);
    return $year ? Intro::title($year, $section) : (Intro::SECTIONS[$section][0] ?? 'Introduction');
  }

  /**
   * Agency page title.
   */
  public function agencyTitle(string $slug): string {
    $fy = \Drupal::request()->query->get('fy');
    $d = (is_numeric($fy) ? $this->store->department($slug, (int) $fy) : NULL) ?? $this->store->department($slug);
    if (!$d) {
      return 'Agency budget';
    }
    return ($d['kind'] ?? '') === 'nondept' ? 'Non-departmental' : $d['name'];
  }

  /**
   * Year and preview query arguments that links keep.
   */
  private static function keep(Request $r): array {
    $q = [];
    if (is_numeric($r->query->get('fy'))) {
      $q['fy'] = (int) $r->query->get('fy');
    }
    if ($r->query->get('preview')) {
      $q['preview'] = 1;
    }
    return $q;
  }

  /**
   * A redirect that varies by its query arguments.
   */
  private static function goTo(Url $url, int $status): LocalRedirectResponse {
    $gen = $url->toString(TRUE);
    $res = new LocalRedirectResponse($gen->getGeneratedUrl(), $status);
    $res->addCacheableDependency($gen);
    $res->addCacheableDependency((new CacheableMetadata())->setCacheContexts(['url.query_args'])->setCacheTags([Store::TAG]));
    return $res;
  }

  /**
   * The full budget book.
   */
  public function book(Request $request): array {
    return Builder::titleBand($this->builder->page('landing', $this->opts($request)));
  }

  /**
   * The agency budget list.
   */
  public function agencies(Request $request): array {
    return Builder::titleBand($this->builder->page('agencies', $this->opts($request)));
  }

  /**
   * 1.13.0: "Jump to a section" without JavaScript. A known section (or a
   * typed name that matches one) opens its page; the Roadmap and anything
   * else go to the Introduction on /budget.
   */
  public function introJump(Request $request): LocalRedirectResponse {
    $keep = self::keep($request);
    $key = (string) $request->query->get('section', '');
    $q = mb_strtolower(trim((string) $request->query->get('q', '')));
    $fy = $keep['fy'] ?? $this->store->newestPublished();
    $year = $fy ? $this->store->year((int) $fy) : NULL;
    $found = NULL;
    if (isset(Intro::SECTIONS[$key])) {
      $found = $key;
    }
    elseif ($q !== '' && $year) {
      $hits = [];
      foreach (Intro::shown($year) as $s) {
        $t = mb_strtolower(Intro::title($year, $s));
        if ($t === $q) {
          $hits = [$s];
          break;
        }
        if (str_contains($t, $q)) {
          $hits[] = $s;
        }
      }
      $found = count($hits) === 1 ? $hits[0] : NULL;
    }
    if ($found !== NULL && $found !== 'roadmap' && (!$year || Intro::filled($year, $found))) {
      return self::goTo(Url::fromRoute('meck_budget_book.intro', ['section' => $found], ['query' => $keep]), 302);
    }
    $frag = $found === 'roadmap' ? Intro::ROADMAP_ID : 'introduction';
    return self::goTo(Builder::bookUrl(['query' => $keep, 'fragment' => $frag]), 302);
  }

  /**
   * "Jump to an agency" without JavaScript: /budget/agency?agency=slug.
   *
   * Also accepts q (typed text): an exact or single matching name opens that
   * agency. Anything else goes to the agency cards on /budget.
   */
  public function jump(Request $request): LocalRedirectResponse {
    $keep = self::keep($request);
    $slug = (string) $request->query->get('agency', '');
    $q = trim((string) $request->query->get('q', ''));
    $found = NULL;
    if ($slug !== '' && preg_match('/^[a-z0-9-]+$/', $slug) && $this->store->department($slug)) {
      $found = $slug;
    }
    elseif ($q !== '') {
      $fy = $this->store->newestPublished();
      $hits = [];
      foreach (($fy ? $this->store->year($fy)['departments'] : []) as $d) {
        $name = ($d['kind'] ?? '') === 'nondept' ? 'Non-departmental' : (string) $d['name'];
        $n = mb_strtolower(str_replace('’', "'", $name));
        $t = mb_strtolower(str_replace('’', "'", $q));
        if ($n === $t) {
          $hits = [$d['slug']];
          break;
        }
        if (str_contains($n, $t)) {
          $hits[] = $d['slug'];
        }
      }
      $found = count($hits) === 1 ? $hits[0] : NULL;
    }
    if ($found !== NULL) {
      return self::goTo(Url::fromRoute('meck_budget_book.agency', ['slug' => $found], ['query' => $keep]), 302);
    }
    return self::goTo(Builder::bookUrl(['query' => $keep, 'fragment' => 'agencies']), 302);
  }

}
