<?php

declare(strict_types=1);

namespace Drupal\meck_hero_search;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\meck_component_base\LinkField;
use Drupal\meck_hero_search\Ga4\Ga4Settings;
use Drupal\meck_hero_search\Suggestion\SuggestionStore;

/**
 * Site-wide Popular searches capsules (Appearance > Meck Search, 1.5.0).
 *
 * One set of capsules for the header search panel and for every Hero search
 * block that has "Use site-wide Meck Search capsules" on.
 *
 * The capsules are always the ones an editor approved on the Meck Search
 * page. Google Analytics only SUGGESTS terms there (its top searches for the
 * "Search terms from" addresses); nothing goes live or is replaced
 * automatically. The page flags a live capsule whose term is no longer a
 * top search (status()).
 *
 * The capsule content is configuration (meck_hero_search.site_pills), so it
 * is exported and installs with the site. "Search terms from" is per site
 * (State, Ga4Settings), because each site has its own address.
 */
final class SitePills {

  /**
   * Configuration object.
   */
  public const CONFIG = 'meck_hero_search.site_pills';

  /**
   * Defaults (also config/install).
   */
  public const DEFAULTS = [
    'heading' => 'Popular searches',
    'pills' => [],
    'header' => TRUE,
  ];

  /**
   * How far down the top searches a term still counts as "top".
   */
  public const TOP = 25;

  /**
   * Search page used for term capsules (the header and default Hero search).
   */
  public const SEARCH = [
    'search_path' => HeroSearchData::SEARCH_PATH,
    'search_param' => HeroSearchData::SEARCH_PARAM,
  ];

  public function __construct(
    protected ConfigFactoryInterface $configFactory,
    protected SuggestionStore $store,
    protected Ga4Settings $ga4Settings,
  ) {}

  /**
   * Saved settings, cleaned.
   */
  public function settings(): array {
    return static::normalize((array) $this->configFactory->get(self::CONFIG)->getRawData());
  }

  /**
   * Cleans settings (saved or submitted).
   */
  public static function normalize(array $data): array {
    $d = $data + self::DEFAULTS;
    return [
      'heading' => trim((string) $d['heading']),
      'pills' => array_slice(HeroSearchData::cleanPills(is_array($d['pills']) ? $d['pills'] : []), 0, HeroSearchData::MAX_PILLS),
      'header' => (bool) $d['header'],
    ];
  }

  /**
   * The approved capsules (HeroSearchData::cleanPills() shape).
   */
  public function pills(): array {
    return $this->settings()['pills'];
  }

  /**
   * The current top searches: key => [term, count, rank], best first.
   *
   * Dismissed terms and terms that look like personal data are left out
   * (SuggestionStore::top()).
   */
  public function top(?int $days = NULL): array {
    $out = [];
    foreach ($this->store->top($days ?? $this->ga4Settings->rangeDays(), self::TOP) as $i => $row) {
      $out[SuggestionStore::key($row['term'])] = $row + ['rank' => $i + 1];
    }
    return $out;
  }

  /**
   * Where a capsule stands among the top searches.
   *
   * @return array{state: string, rank: int, count: int}
   *   state: 'top' (still a top search), 'dropped' (a search capsule that is
   *   no longer one), 'link' (links are not searches) or 'nodata' (no
   *   Google Analytics search data on this site yet).
   */
  public static function status(array $pill, array $top): array {
    if ($pill['type'] === 'link') {
      return ['state' => 'link', 'rank' => 0, 'count' => 0];
    }
    if ($top === []) {
      return ['state' => 'nodata', 'rank' => 0, 'count' => 0];
    }
    $row = $top[SuggestionStore::key($pill['term'] !== '' ? $pill['term'] : $pill['label'])] ?? NULL;
    return $row
      ? ['state' => 'top', 'rank' => (int) $row['rank'], 'count' => (int) $row['count']]
      : ['state' => 'dropped', 'rank' => 0, 'count' => 0];
  }

  /**
   * Cache tags for anything that shows these capsules.
   */
  public function cacheTags(): array {
    return ['config:' . self::CONFIG];
  }

  /**
   * Capsules as links for a template: label, href, attributes, suffix.
   */
  public function links(): array {
    $data = self::SEARCH + HeroSearchData::defaults();
    $out = [];
    foreach ($this->pills() as $pill) {
      $href = HeroSearchData::pillHref($data, $pill);
      if ($href === NULL || $pill['label'] === '') {
        continue;
      }
      $link = $pill['type'] === 'link' ? LinkField::attributes($href) : ['attributes' => [], 'suffix' => ''];
      $out[] = [
        'label' => $pill['label'],
        'href' => HeroSearchRenderer::href($href),
        'attributes' => $link['attributes'],
        'suffix' => $link['suffix'],
      ];
    }
    return $out;
  }

}
