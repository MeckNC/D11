<?php

declare(strict_types=1);

namespace Drupal\meck_service_categories;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Site\Settings;
use Drupal\Core\State\StateInterface;
use Drupal\meck_fontawesome\AllowedList;
use GuzzleHttp\ClientInterface;

/**
 * The shared service lists: Departments, Categories and Audiences.
 *
 * The Meck Tabs method: www.mecknc.gov keeps the lists in State and
 * publishes them at the public, read-only feed /meck-service-categories.json.
 * Every other site reads that feed (cron, the settings page, "Load now"),
 * checks it, and keeps the last good copy in State. A failed or bad read
 * changes nothing. State is not configuration, so a config import never
 * touches the lists. Which site is www comes from meck_fontawesome.
 *
 * Every option has a fixed key (for example "seniors"): renaming a label
 * never breaks the services tagged with it, and the same key means the same
 * option on every site.
 */
class CategoryLists {

  public const STATE_SOURCE = 'meck_service_categories.lists';
  public const STATE_REMOTE = 'meck_service_categories.remote';
  public const STATE_STATUS = 'meck_service_categories.remote_status';
  public const FORMAT = 'meck_service_categories/1';
  public const FEED_PATH = '/meck-service-categories.json';
  public const CACHE_TAG = 'meck_service_categories:lists';
  public const KEY_PATTERN = '/^[a-z0-9][a-z0-9-]{0,63}$/';
  public const MAX_OPTIONS = 300;
  public const MAX_BYTES = 262144;

  /**
   * The lists: id => [label, vocabulary, whether options have a web page].
   */
  public const LISTS = [
    'departments' => ['label' => 'Departments', 'vocabulary' => 'meck_department', 'url' => TRUE],
    'categories' => ['label' => 'Categories', 'vocabulary' => 'meck_service_category', 'url' => FALSE],
    'audiences' => ['label' => 'Audiences', 'vocabulary' => 'meck_audience', 'url' => FALSE],
    // 1.1.0 (Mike, Dec. 13, 2026): facility filters, on every facility edit
    // form and in the facility listings. Optional in the feed, so sites keep
    // reading a www that has not been updated yet.
    'amenities' => ['label' => 'Facility amenities', 'vocabulary' => 'meck_facility_amenity', 'url' => FALSE, 'optional' => TRUE],
    'regions' => ['label' => 'Regions', 'vocabulary' => 'meck_region', 'url' => FALSE, 'optional' => TRUE],
  ];

  /**
   * Starting lists on www, until someone saves the page.
   *
   * From docs/search-and-content-plan.md; Departments are filled from the
   * approved mapping spreadsheet.
   */
  public const STARTER = [
    'departments' => [],
    'categories' => [
      'health-wellness' => 'Health & wellness',
      'mental-health-substance-use' => 'Mental health & substance use',
      'housing-homelessness' => 'Housing & homelessness',
      'food-nutrition' => 'Food & nutrition',
      'jobs-financial-help' => 'Jobs & financial help',
      'taxes-property' => 'Taxes & property',
      'courts-legal-justice' => 'Courts, legal & justice',
      'voting-elections' => 'Voting & elections',
      'records-permits-licenses' => 'Records, permits & licenses',
      'environment-trash-recycling' => 'Environment, trash & recycling',
      'animals-pets' => 'Animals & pets',
      'safety-emergencies' => 'Safety & emergencies',
      'children-family-support' => 'Children & family support',
      'senior-adult-services' => 'Senior & adult services',
      'community-volunteering' => 'Community & volunteering',
    ],
    'audiences' => [
      'residents' => 'Residents (everyone)',
      'seniors' => 'Seniors',
      'veterans' => 'Veterans',
      'families-children' => 'Families & children',
      'youth-teens' => 'Youth & teens',
      'people-with-disabilities' => 'People with disabilities',
      'businesses' => 'Businesses',
      'property-owners' => 'Property owners',
      'job-seekers' => 'Job seekers',
      'immigrants-new-residents' => 'Immigrants & new residents',
      'nonprofits-partners' => 'Nonprofits & partners',
    ],
    'amenities' => [
      'restrooms' => 'Restrooms',
      'parking' => 'Parking',
      'accessible-entrance' => 'Accessible entrance',
      'wi-fi' => 'Wi-Fi',
      'meeting-rooms' => 'Meeting rooms',
      'rentals' => 'Rooms or spaces to rent',
      'gymnasium' => 'Gymnasium',
      'fitness-room' => 'Fitness room',
      'indoor-pool' => 'Indoor pool',
      'outdoor-pool' => 'Outdoor pool',
      'kitchen' => 'Kitchen',
      'computer-lab' => 'Computer lab',
      'walking-track' => 'Walking track',
      'playground' => 'Playground',
      'picnic-area' => 'Picnic area',
      'ev-charging' => 'EV charging',
    ],
    'regions' => [
      'north' => 'North',
      'central' => 'Central',
      'south' => 'South',
    ],
  ];

  public function __construct(
    protected AllowedList $fontawesome,
    protected ConfigFactoryInterface $configFactory,
    protected StateInterface $state,
    protected ClientInterface $httpClient,
    protected TimeInterface $time,
    protected CacheTagsInvalidatorInterface $invalidator,
    protected LoggerChannelFactoryInterface $loggerFactory,
  ) {}

  /**
   * TRUE on www (meck_fontawesome's setting).
   */
  public function isSource(): bool {
    return $this->fontawesome->isSource();
  }

  /**
   * The www host, for the note on other sites.
   */
  public function sourceHost(): string {
    $host = AllowedList::hostOf($this->fontawesome->sourceUrl());
    return $host !== '' ? $host : 'www.mecknc.gov';
  }

  /**
   * The feed address on www.
   */
  public function feedUrl(): string {
    return $this->fontawesome->sourceUrl() . self::FEED_PATH;
  }

  /**
   * The starting lists, as saved lists.
   */
  public static function starter(): array {
    $lists = [];
    foreach (self::STARTER as $id => $options) {
      $lists[$id] = [];
      foreach ($options as $key => $label) {
        $lists[$id][] = ['key' => $key, 'label' => $label, 'hidden' => FALSE, 'url' => ''];
      }
    }
    return $lists;
  }

  /**
   * The lists in force on this site.
   *
   * @return array{lists: array, origin: string, updated: int}
   *   origin: 'www' (www's own lists), 'starter' (www, nothing saved yet),
   *   'feed' (last good copy from www) or 'none' (not read from www yet:
   *   every list is empty).
   */
  public function current(bool $refresh = FALSE): array {
    if ($this->isSource()) {
      $saved = $this->state->get(self::STATE_SOURCE);
      if (is_array($saved) && isset($saved['lists'])) {
        // 1.1.0: a list added after the page was last saved starts with its
        // starting options.
        foreach (static::starter() as $id => $options) {
          if (!array_key_exists($id, $saved['lists'])) {
            $saved['lists'][$id] = $options;
          }
        }
        return $saved + ['origin' => 'www', 'updated' => 0];
      }
      return ['lists' => static::starter(), 'updated' => 0, 'origin' => 'starter'];
    }
    if ($refresh) {
      $this->refreshIfStale();
    }
    $saved = $this->state->get(self::STATE_REMOTE);
    if (is_array($saved) && isset($saved['lists'])) {
      return $saved + ['origin' => 'feed', 'updated' => 0];
    }
    return ['lists' => array_fill_keys(array_keys(self::LISTS), []), 'updated' => 0, 'origin' => 'none'];
  }

  /**
   * One list's visible options, in order: key => label.
   *
   * @return array<string, string>
   *   The options.
   */
  public function options(string $list): array {
    $out = [];
    foreach ((array) ($this->current()['lists'][$list] ?? []) as $option) {
      if (empty($option['hidden'])) {
        $out[$option['key']] = $option['label'];
      }
    }
    return $out;
  }

  /**
   * Saves www's lists (www only).
   */
  public function save(array $lists): bool {
    if (!$this->isSource()) {
      return FALSE;
    }
    $this->state->set(self::STATE_SOURCE, [
      'lists' => static::clean($lists),
      'updated' => $this->time->getCurrentTime(),
    ]);
    $this->invalidator->invalidateTags([self::CACHE_TAG]);
    return TRUE;
  }

  /**
   * Clean lists: known lists only, valid unique keys, trimmed labels.
   */
  public static function clean(array $lists): array {
    $out = [];
    foreach (array_keys(self::LISTS) as $id) {
      $out[$id] = [];
      $seen = [];
      foreach (is_array($lists[$id] ?? NULL) ? $lists[$id] : [] as $option) {
        if (!is_array($option)) {
          continue;
        }
        $key = is_string($option['key'] ?? NULL) ? trim($option['key']) : '';
        $label = is_string($option['label'] ?? NULL) ? trim(strip_tags($option['label'])) : '';
        if (!preg_match(self::KEY_PATTERN, $key) || $label === '' || isset($seen[$key]) || count($out[$id]) >= self::MAX_OPTIONS) {
          continue;
        }
        $seen[$key] = TRUE;
        $url = is_string($option['url'] ?? NULL) ? trim($option['url']) : '';
        if (!self::LISTS[$id]['url'] || ($url !== '' && !preg_match('#^(https://|/)[^\s<>"]*$#i', $url))) {
          $url = '';
        }
        $out[$id][] = [
          'key' => $key,
          'label' => mb_substr($label, 0, 120),
          'hidden' => !empty($option['hidden']),
          'url' => mb_substr($url, 0, 500),
        ];
      }
    }
    return $out;
  }

  /**
   * A key made from a label: "Families & children" => families-children.
   */
  public static function keyFor(string $label): string {
    $text = mb_strtolower(trim($label));
    if (class_exists(\Normalizer::class) && is_string($d = \Normalizer::normalize($text, \Normalizer::FORM_D))) {
      $text = (string) preg_replace('/\p{Mn}+/u', '', $d);
    }
    $key = trim((string) preg_replace('/[^a-z0-9]+/', '-', $text), '-');
    return substr($key, 0, 64);
  }

  /**
   * Checks a decoded feed. Returns the clean lists or NULL (reject it all).
   */
  public static function validateFeed(mixed $data): ?array {
    if (!is_array($data) || ($data['format'] ?? NULL) !== self::FORMAT || !is_array($data['lists'] ?? NULL)) {
      return NULL;
    }
    foreach (self::LISTS as $id => $info) {
      $list = $data['lists'][$id] ?? NULL;
      // 1.1.0: lists added later may be missing from an older www.
      if ($list === NULL && !empty($info['optional'])) {
        continue;
      }
      if (!is_array($list) || !array_is_list($list) || count($list) > self::MAX_OPTIONS) {
        return NULL;
      }
      foreach ($list as $option) {
        if (!is_array($option) || !is_string($option['key'] ?? NULL) || !preg_match(self::KEY_PATTERN, $option['key']) || !is_string($option['label'] ?? NULL)) {
          return NULL;
        }
      }
    }
    return [
      'lists' => static::clean($data['lists']),
      'updated' => is_int($data['updated'] ?? NULL) && $data['updated'] >= 0 ? $data['updated'] : 0,
    ];
  }

  /**
   * The public feed body (www only; NULL elsewhere).
   */
  public function feed(): ?array {
    if (!$this->isSource()) {
      return NULL;
    }
    $current = $this->current();
    return [
      'format' => self::FORMAT,
      'source' => $this->fontawesome->ownHost(),
      'updated' => (int) $current['updated'],
      'lists' => $current['lists'],
    ];
  }

  /**
   * Last read of www's feed: [checked, ok, message, url].
   */
  public function status(): array {
    $defaults = ['checked' => 0, 'ok' => NULL, 'message' => '', 'url' => ''];
    return (array) $this->state->get(self::STATE_STATUS, []) + $defaults;
  }

  /**
   * Reads www's feed when the last read is older than the cache time.
   *
   * The cache time is meck_fontawesome's cache_ttl (10 minutes).
   *
   * @return bool
   *   TRUE when the lists changed.
   */
  public function refreshIfStale(): bool {
    if ($this->isSource()) {
      return FALSE;
    }
    $ttl = max(60, (int) ($this->configFactory->get('meck_fontawesome.settings')->get('cache_ttl') ?? 600));
    if ($this->time->getCurrentTime() - (int) $this->status()['checked'] >= $ttl) {
      return $this->refresh();
    }
    return FALSE;
  }

  /**
   * Reads www's feed now ("Load now"). Any failure keeps the last good copy.
   *
   * @return bool
   *   TRUE when a good copy was read and it differs from the last one.
   */
  public function refresh(): bool {
    if ($this->isSource()) {
      return FALSE;
    }
    $url = $this->feedUrl();
    $ok = FALSE;
    $changed = FALSE;
    $message = '';
    try {
      $scheme = parse_url($url, PHP_URL_SCHEME);
      if (AllowedList::hostOf($url) === '' || ($scheme !== 'https' && !($scheme === 'http' && Settings::get('meck_fontawesome_allow_http', FALSE)))) {
        throw new \RuntimeException('the www address must start with https://');
      }
      $response = $this->httpClient->request('GET', $url, [
        'timeout' => 5,
        'connect_timeout' => 3,
        'allow_redirects' => FALSE,
        'http_errors' => FALSE,
        'headers' => ['Accept' => 'application/json'],
      ]);
      $code = $response->getStatusCode();
      if ($code !== 200) {
        throw new \RuntimeException('www answered HTTP ' . $code);
      }
      if (!str_contains(strtolower($response->getHeaderLine('Content-Type')), 'json')) {
        throw new \RuntimeException('www did not answer with JSON');
      }
      $body = (string) $response->getBody()->read(self::MAX_BYTES + 1);
      if (strlen($body) > self::MAX_BYTES) {
        throw new \RuntimeException('the lists are larger than 256 KB');
      }
      $copy = static::validateFeed(json_decode($body, TRUE, 8));
      if ($copy === NULL) {
        throw new \RuntimeException('the lists were not in the expected format');
      }
      $old = $this->state->get(self::STATE_REMOTE);
      $this->state->set(self::STATE_REMOTE, $copy + ['fetched' => $this->time->getCurrentTime()]);
      $changed = !is_array($old) || ($old['lists'] ?? NULL) !== $copy['lists'];
      if ($changed) {
        $this->invalidator->invalidateTags([self::CACHE_TAG]);
      }
      $ok = TRUE;
      $counts = array_map('count', $copy['lists']);
      $message = vsprintf('%d departments, %d categories, %d audiences, %d facility amenities, %d regions', [
        $counts['departments'],
        $counts['categories'],
        $counts['audiences'],
        $counts['amenities'] ?? 0,
        $counts['regions'] ?? 0,
      ]);
    }
    catch (\Throwable $e) {
      $message = $e->getMessage();
      $this->loggerFactory->get('meck_service_categories')->warning('Could not read the Meck Service Categories from www (@url): @m. The last good copy is kept.', [
        '@url' => $url,
        '@m' => $message,
      ]);
    }
    $this->state->set(self::STATE_STATUS, [
      'checked' => $this->time->getCurrentTime(),
      'ok' => $ok,
      'message' => $message,
      'url' => $url,
    ]);
    return $changed;
  }

}
