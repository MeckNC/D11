<?php

declare(strict_types=1);

namespace Drupal\meck_shared_terms;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Site\Settings;
use Drupal\Core\State\StateInterface;
use Drupal\meck_fontawesome\AllowedList;
use Drupal\taxonomy\TermInterface;
use GuzzleHttp\ClientInterface;

/**
 * County's shared vocabularies, followed by every other site.
 *
 * 1.2.0: Facility Category joins the six earlier lists.
 * 1.4.0: Facilities (meck_service_locations 1.1.0), the buildings services
 * are offered at, with each one's page and address.
 *
 * County (www: meck_fontawesome's source site) publishes its terms at
 * /meck-shared-terms.json. Every other site reads that feed on cron (at most
 * every cache_ttl, 10 minutes, with If-None-Match so an unchanged feed is a
 * tiny 304) and makes its terms match by UUID: the cross-site listings and
 * the services search match terms by UUID. Terms are created and updated,
 * never deleted; a term that came from County and is gone there is
 * unpublished. Terms made locally (not from County) are left alone.
 */
final class SharedTerms {

  /**
   * The shared vocabularies.
   */
  public const VOCABULARIES = ['department', 'service_type', 'program_type', 'age_group', 'news_category', 'events_category', 'facility_category', 'meck_facilities'];

  /**
   * Lists each site kept on its own before (Dec. 2026): a local term with
   * the same name as County's takes County's ID instead of being reported,
   * so its news and events keep their category.
   */
  public const ADOPT_BY_NAME = ['news_category', 'events_category', 'facility_category'];

  /**
   * Lists whose local terms that County doesn't have are reported (1.2.0).
   *
   * Facility Category was a local list on every site until Dec. 2026. A
   * local term County has (same name) takes County's ID above; one County
   * doesn't have stays as it is, so facilities tagged with it keep it, and
   * is listed on the status page and in drush instead of being deleted.
   */
  public const REPORT_LOCAL = ['facility_category'];

  public const FORMAT = 'meck-shared-terms/1';

  public const FEED_PATH = '/meck-shared-terms.json';

  public const MAX_BYTES = 1048576;

  private const STATE_STATUS = 'meck_shared_terms.status';

  private const STATE_SYNCED = 'meck_shared_terms.synced';

  private const STATE_LOCAL = 'meck_shared_terms.local_only';

  /**
   * Extra fields copied when both sites have them.
   */
  public const FIELDS = ['field_department_url', 'field_facility_page', 'field_facility_address'];

  /**
   * Term ids that took County's ID in the current apply().
   *
   * @var int[]
   */
  private array $adopted = [];

  public function __construct(
    private readonly AllowedList $fontawesome,
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly StateInterface $state,
    private readonly ClientInterface $httpClient,
    private readonly TimeInterface $time,
    private readonly ConfigFactoryInterface $configFactory,
    private readonly LoggerChannelFactoryInterface $loggerFactory,
  ) {}

  /**
   * TRUE on County (the site the others follow).
   */
  public function isSource(): bool {
    return $this->fontawesome->isSource();
  }

  /**
   * County's address, for messages.
   */
  public function sourceHost(): string {
    $host = AllowedList::hostOf($this->fontawesome->sourceUrl());
    return $host !== '' ? $host : 'www.mecknc.gov';
  }

  /**
   * The feed address on County.
   */
  public function feedUrl(): string {
    return $this->fontawesome->sourceUrl() . self::FEED_PATH;
  }

  /**
   * This site's shared terms, as the feed (County only).
   *
   * @return array<string, mixed>
   *   format, vocabularies => [uuid => term data], hash.
   */
  public function feed(): array {
    $storage = $this->entityTypeManager->getStorage('taxonomy_term');
    $out = [];
    foreach (self::VOCABULARIES as $vid) {
      $out[$vid] = [];
      $tree = $storage->loadTree($vid, 0, NULL, TRUE);
      $uuids = [];
      foreach ($tree as $term) {
        $uuids[(int) $term->id()] = $term->uuid();
      }
      foreach ($tree as $term) {
        /** @var \Drupal\taxonomy\TermInterface $term */
        $item = [
          'name' => $term->label(),
          'description' => (string) $term->getDescription(),
          'format' => $term->getFormat(),
          'weight' => (int) $term->getWeight(),
          'parents' => array_values(array_filter(array_map(static fn($p) => $uuids[(int) $p] ?? NULL, array_column($term->get('parent')->getValue(), 'target_id')))),
          'status' => $term->isPublished(),
        ];
        foreach (self::FIELDS as $field) {
          if ($term->hasField($field) && !$term->get($field)->isEmpty()) {
            $item[$field] = $term->get($field)->first()->getValue()['uri'] ?? (string) $term->get($field)->value;
          }
        }
        $out[$vid][$term->uuid()] = $item;
      }
    }
    return ['format' => self::FORMAT, 'vocabularies' => $out, 'hash' => hash('sha256', json_encode($out))];
  }

  /**
   * Last check: checked, ok, message, etag, url, counts.
   */
  public function status(): array {
    return (array) $this->state->get(self::STATE_STATUS, []) + ['checked' => 0, 'ok' => NULL, 'message' => '', 'etag' => '', 'url' => ''];
  }

  /**
   * Local terms County doesn't have, from the last sync (REPORT_LOCAL lists).
   *
   * @return array<string, array<int, string>>
   *   vid => [term id => name].
   */
  public function localOnly(): array {
    return (array) $this->state->get(self::STATE_LOCAL, []);
  }

  /**
   * Reads County's feed when the last check is older than cache_ttl.
   */
  public function refreshIfStale(): ?array {
    if ($this->isSource()) {
      return NULL;
    }
    $ttl = max(60, (int) ($this->configFactory->get('meck_fontawesome.settings')->get('cache_ttl') ?? 600));
    if ($this->time->getCurrentTime() - (int) $this->status()['checked'] >= $ttl) {
      return $this->refresh();
    }
    return NULL;
  }

  /**
   * Reads County's feed now and applies it ("Load now", drush, deploy).
   *
   * @param bool $force
   *   Skip If-None-Match (apply even when County says nothing changed) and,
   *   since 1.2.0, ask past Drupal's page cache and Varnish (a query string
   *   the feed ignores), so a deploy or "Load now" never reads a copy cached
   *   before County's code changed.
   *
   * @return array<string, int>|null
   *   Counts (created, updated, unpublished, conflicts), NULL on failure or
   *   when nothing changed.
   */
  public function refresh(bool $force = FALSE): ?array {
    if ($this->isSource()) {
      return NULL;
    }
    $status = $this->status();
    $url = $this->feedUrl();
    $result = NULL;
    try {
      $scheme = parse_url($url, PHP_URL_SCHEME);
      if (AllowedList::hostOf($url) === '' || ($scheme !== 'https' && !($scheme === 'http' && Settings::get('meck_fontawesome_allow_http', FALSE)))) {
        throw new \RuntimeException('the County address must start with https://');
      }
      $headers = ['Accept' => 'application/json'];
      if (!$force && $status['etag'] !== '' && $status['url'] === $url) {
        $headers['If-None-Match'] = $status['etag'];
      }
      $request_url = $force ? $url . '?fresh=' . $this->time->getCurrentTime() : $url;
      $response = $this->httpClient->request('GET', $request_url, [
        'timeout' => 10,
        'connect_timeout' => 3,
        'allow_redirects' => FALSE,
        'http_errors' => FALSE,
        'headers' => $headers,
      ]);
      $code = $response->getStatusCode();
      if ($code === 304) {
        $this->state->set(self::STATE_STATUS, ['checked' => $this->time->getCurrentTime(), 'ok' => TRUE, 'message' => 'no change on County'] + $status);
        return NULL;
      }
      if ($code !== 200) {
        throw new \RuntimeException('County answered HTTP ' . $code);
      }
      $body = (string) $response->getBody()->read(self::MAX_BYTES + 1);
      if (strlen($body) > self::MAX_BYTES) {
        throw new \RuntimeException('the feed is larger than 1 MB');
      }
      $feed = json_decode($body, TRUE, 16);
      if (!is_array($feed) || ($feed['format'] ?? '') !== self::FORMAT || !is_array($feed['vocabularies'] ?? NULL)) {
        throw new \RuntimeException('the feed was not in the expected format');
      }
      $result = $this->apply($feed['vocabularies']);
      $etag = $response->getHeaderLine('ETag') ?: '"' . ($feed['hash'] ?? '') . '"';
      $message = vsprintf('%d created, %d updated, %d unpublished, %d matched by name, %d left alone (same name, other ID)', [$result['created'], $result['updated'], $result['unpublished'], $result['adopted'], $result['conflicts']]);
      foreach ($this->localOnly() as $vid => $names) {
        if ($names) {
          $message .= vsprintf('; %s: %d local term(s) County does not have, kept as they are (%s)', [$vid, count($names), implode(', ', $names)]);
        }
      }
      $this->state->set(self::STATE_STATUS, ['checked' => $this->time->getCurrentTime(), 'ok' => TRUE, 'message' => $message, 'etag' => $etag, 'url' => $url]);
      if ($result['created'] || $result['updated'] || $result['unpublished'] || $result['adopted']) {
        $this->loggerFactory->get('meck_shared_terms')->notice('Shared terms from @host: @message.', ['@host' => $this->sourceHost(), '@message' => $message]);
      }
    }
    catch (\Throwable $e) {
      $this->state->set(self::STATE_STATUS, ['checked' => $this->time->getCurrentTime(), 'ok' => FALSE, 'message' => $e->getMessage(), 'url' => $url] + $status);
      $this->loggerFactory->get('meck_shared_terms')->warning('Shared terms not read from @url: @message. The terms here are unchanged.', ['@url' => $url, '@message' => $e->getMessage()]);
    }
    return $result;
  }

  /**
   * Makes this site's shared terms match the feed.
   *
   * @param array<string, array<string, array<string, mixed>>> $vocabularies
   *   vid => uuid => term data, as feed() builds it.
   *
   * @return array<string, int>
   *   created, updated, unpublished, conflicts.
   */
  public function apply(array $vocabularies): array {
    $storage = $this->entityTypeManager->getStorage('taxonomy_term');
    $counts = ['created' => 0, 'updated' => 0, 'unpublished' => 0, 'conflicts' => 0, 'adopted' => 0];
    $this->adopted = [];
    $synced = (array) $this->state->get(self::STATE_SYNCED, []);
    $local_only = [];
    foreach (self::VOCABULARIES as $vid) {
      if (!isset($vocabularies[$vid]) || !is_array($vocabularies[$vid]) || !$this->entityTypeManager->getStorage('taxonomy_vocabulary')->load($vid)) {
        continue;
      }
      $items = $vocabularies[$vid];
      // Parents before children.
      $order = [];
      $visit = static function (string $uuid) use (&$visit, &$order, $items): void {
        if (isset($order[$uuid]) || !isset($items[$uuid])) {
          return;
        }
        $order[$uuid] = FALSE;
        foreach ((array) ($items[$uuid]['parents'] ?? []) as $parent) {
          $visit((string) $parent);
        }
        $order[$uuid] = TRUE;
      };
      foreach (array_keys($items) as $uuid) {
        $visit((string) $uuid);
      }
      $local = [];
      foreach ($storage->loadByProperties(['vid' => $vid]) as $term) {
        $local[$term->uuid()] = $term;
      }
      $by_name = [];
      foreach ($local as $term) {
        $by_name[mb_strtolower(trim($term->label()))][] = $term->uuid();
      }
      foreach (array_keys($order) as $uuid) {
        $item = $items[$uuid];
        if (!is_array($item) || !preg_match('/^[0-9a-f-]{36}$/', (string) $uuid) || trim((string) ($item['name'] ?? '')) === '') {
          continue;
        }
        $term = $local[$uuid] ?? NULL;
        if (!$term && empty($item['status'])) {
          // Unpublished on County and never here: nothing to follow.
          continue;
        }
        if (!$term) {
          $same = array_diff($by_name[mb_strtolower(trim((string) $item['name']))] ?? [], [$uuid]);
          $adopt = NULL;
          if ($same && in_array($vid, self::ADOPT_BY_NAME, TRUE)) {
            foreach ($same as $candidate) {
              if (!in_array($candidate, $synced[$vid] ?? [], TRUE) && !isset($items[$candidate])) {
                $adopt = $candidate;
                break;
              }
            }
          }
          if ($adopt) {
            // Same name, made here before County had it: it becomes County's
            // term (same term number, so everything tagged with it keeps it).
            $term = $local[$adopt];
            $term->set('uuid', $uuid);
            unset($local[$adopt]);
            $local[$uuid] = $term;
            $by_name[mb_strtolower(trim((string) $item['name']))] = array_values(array_diff($by_name[mb_strtolower(trim((string) $item['name']))], [$adopt]));
            $counts['adopted']++;
            $this->adopted[] = (int) $term->id();
            $same = [];
          }
          if ($same) {
            // A local term with this name but another ID: report, do not
            // duplicate (as scripts/meck-www-terms.php).
            $counts['conflicts']++;
            continue;
          }
          if (!$adopt) {
            $term = $storage->create(['vid' => $vid, 'uuid' => $uuid]);
          }
        }
        $parents = [];
        foreach ((array) ($item['parents'] ?? []) as $p) {
          if (isset($local[$p])) {
            $parents[] = (int) $local[$p]->id();
          }
        }
        $changed = $this->setValues($term, $item, $parents ?: [0]);
        if ($term->isNew()) {
          $term->save();
          $local[$uuid] = $term;
          $counts['created']++;
        }
        elseif ($changed || in_array((int) $term->id(), $this->adopted, TRUE)) {
          $term->save();
          if (!in_array((int) $term->id(), $this->adopted, TRUE)) {
            $counts['updated']++;
          }
        }
      }
      // From County before, gone there now: unpublish (never delete).
      foreach ((array) ($synced[$vid] ?? []) as $uuid) {
        if (!isset($items[$uuid]) && isset($local[$uuid]) && $local[$uuid]->isPublished()) {
          $local[$uuid]->setUnpublished()->save();
          $counts['unpublished']++;
        }
      }
      $synced[$vid] = array_values(array_filter(array_keys($items), static fn($u) => isset($local[$u])));
      if (in_array($vid, self::REPORT_LOCAL, TRUE)) {
        foreach ($local as $uuid => $term) {
          if (!isset($items[$uuid]) && !$term->isNew()) {
            $local_only[$vid][(int) $term->id()] = (string) $term->label();
          }
        }
      }
    }
    $this->state->set(self::STATE_SYNCED, $synced);
    $this->state->set(self::STATE_LOCAL, $local_only);
    if ($this->adopted) {
      $this->reindexTaggedWith($this->adopted);
    }
    return $counts;
  }

  /**
   * Sends content tagged with these terms back to the search index.
   */
  private function reindexTaggedWith(array $tids): void {
    if (!\Drupal::moduleHandler()->moduleExists('search_api')) {
      return;
    }
    $nids = \Drupal::database()->select('taxonomy_index', 't')->fields('t', ['nid'])->condition('tid', $tids, 'IN')->execute()->fetchCol();
    if (!$nids) {
      return;
    }
    foreach ($this->entityTypeManager->getStorage('search_api_index')->loadMultiple() as $index) {
      if ($index->status() && $index->isValidDatasource('entity:node')) {
        $index->trackItemsUpdated('entity:node', array_map(static fn($n) => $n . ':en', array_unique($nids)));
      }
    }
  }

  /**
   * Copies the feed's values onto a term. TRUE when anything changed.
   */
  private function setValues(TermInterface $term, array $item, array $parents): bool {
    $changed = $term->isNew();
    if ($term->label() !== (string) $item['name']) {
      $term->setName((string) $item['name']);
      $changed = TRUE;
    }
    $description = (string) ($item['description'] ?? '');
    if ((string) $term->getDescription() !== $description) {
      $term->setDescription($description);
      $changed = TRUE;
    }
    if ($description !== '' && !empty($item['format']) && $term->getFormat() !== $item['format']
      && $this->entityTypeManager->getStorage('filter_format')->load($item['format'])) {
      $term->setFormat($item['format']);
      $changed = TRUE;
    }
    if ((int) $term->getWeight() !== (int) ($item['weight'] ?? 0)) {
      $term->setWeight((int) ($item['weight'] ?? 0));
      $changed = TRUE;
    }
    $current = array_map('intval', array_column($term->get('parent')->getValue(), 'target_id'));
    sort($current);
    $want = $parents;
    sort($want);
    if ($current !== $want) {
      $term->set('parent', $parents);
      $changed = TRUE;
    }
    $published = (bool) ($item['status'] ?? TRUE);
    if ($term->isPublished() !== $published) {
      $published ? $term->setPublished() : $term->setUnpublished();
      $changed = TRUE;
    }
    foreach (self::FIELDS as $field) {
      if ($term->hasField($field) && array_key_exists($field, $item)) {
        $value = (string) $item[$field];
        $type = $term->getFieldDefinition($field)->getType();
        $now = $type === 'link' ? (string) ($term->get($field)->uri ?? '') : (string) ($term->get($field)->value ?? '');
        if ($now !== $value) {
          $term->set($field, $value === '' ? [] : ($type === 'link' ? [['uri' => $value, 'title' => '', 'options' => []]] : [['value' => $value]]));
          $changed = TRUE;
        }
      }
    }
    return $changed;
  }

}
