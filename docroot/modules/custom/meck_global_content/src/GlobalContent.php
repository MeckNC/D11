<?php

declare(strict_types=1);

namespace Drupal\meck_global_content;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Component\Uuid\Uuid;
use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Entity\FieldableEntityInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Site\Settings;
use Drupal\Core\State\StateInterface;
use Drupal\Core\Url;
use Drupal\meck_fontawesome\AllowedList;
use GuzzleHttp\ClientInterface;

/**
 * Global content: what www shares, and copying it to this site.
 *
 * Www chooses reusable custom blocks (Custom block library) and redirects in
 * Appearance > Meck Global Content, and publishes them at the public feed
 * /meck-global-content.json. Every other site copies them when code is
 * deployed (drush meck-global:sync, in the deploy workflow) or when someone
 * presses "Sync now" (Run cron > Global content sync). Never on a schedule.
 *
 * Blocks keep the same UUID on every site, so a page or a Meck Tabs panel
 * that shows "block_content:<uuid>" shows the shared block everywhere.
 * Shared blocks are read-only on other sites. A failed or bad read changes
 * nothing. Which site is www comes from meck_fontawesome.
 */
class GlobalContent {

  public const STATE_SHARED = 'meck_global_content.shared';
  public const STATE_SYNC = 'meck_global_content.last_sync';
  public const FORMAT = 'meck_global_content/1';
  public const FEED_PATH = '/meck-global-content.json';
  public const CACHE_TAG = 'meck_global_content:shared';
  public const MAX_BYTES = 2097152;
  public const MAX_BLOCKS = 200;
  public const MAX_REDIRECTS = 200;

  /**
   * Field types copied as they are.
   */
  public const PLAIN_TYPES = [
    'string', 'string_long', 'text', 'text_long', 'text_with_summary', 'boolean', 'integer', 'decimal',
    'float', 'list_string', 'list_integer', 'list_float', 'email', 'telephone', 'datetime', 'timestamp',
  ];

  /**
   * Field types whose targets are matched by UUID on the other site.
   */
  public const REFERENCE_TYPES = ['entity_reference', 'entity_reference_revisions'];

  public function __construct(
    protected AllowedList $fontawesome,
    protected EntityTypeManagerInterface $entityTypeManager,
    protected EntityFieldManagerInterface $entityFieldManager,
    protected StateInterface $state,
    protected ClientInterface $httpClient,
    protected TimeInterface $time,
    protected CacheTagsInvalidatorInterface $invalidator,
    protected LoggerChannelFactoryInterface $loggerFactory,
    protected ModuleHandlerInterface $moduleHandler,
  ) {}

  /**
   * TRUE on www.
   */
  public function isSource(): bool {
    return $this->fontawesome->isSource();
  }

  /**
   * The www host, for notes on other sites.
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
   * What www shares: block UUIDs and redirects.
   *
   * @return array{blocks: string[], redirects: array<int, array{from: string, to: string}>, updated: int}
   *   The settings (www only; empty elsewhere).
   */
  public function shared(): array {
    $saved = $this->state->get(self::STATE_SHARED);
    return (is_array($saved) ? $saved : []) + ['blocks' => [], 'redirects' => [], 'updated' => 0];
  }

  /**
   * Saves what www shares (www only).
   */
  public function saveShared(array $blocks, array $redirects): bool {
    if (!$this->isSource()) {
      return FALSE;
    }
    $this->state->set(self::STATE_SHARED, [
      'blocks' => array_values(array_unique(array_filter($blocks, [Uuid::class, 'isValid']))),
      'redirects' => static::cleanRedirects($redirects),
      'updated' => $this->time->getCurrentTime(),
    ]);
    $this->invalidator->invalidateTags([self::CACHE_TAG]);
    return TRUE;
  }

  /**
   * Redirects with a site path and an https:// target, one per path.
   */
  public static function cleanRedirects(array $redirects): array {
    $out = [];
    foreach ($redirects as $redirect) {
      $from = '/' . trim((string) ($redirect['from'] ?? ''), " \t/");
      $to = trim((string) ($redirect['to'] ?? ''));
      if ($from === '/' || !preg_match('#^/[A-Za-z0-9._~\-/%]{1,250}$#', $from) || !preg_match('#^https://[^\s<>"]{4,500}$#i', $to)) {
        continue;
      }
      $out[strtolower($from)] = ['from' => $from, 'to' => $to];
      if (count($out) >= self::MAX_REDIRECTS) {
        break;
      }
    }
    return array_values($out);
  }

  /**
   * Redirect lines from the settings box: "/privacy => https://…".
   */
  public static function parseRedirects(string $text): array {
    $out = [];
    foreach (preg_split('/\R/u', $text) ?: [] as $line) {
      if (str_contains($line, '=>')) {
        [$from, $to] = array_map('trim', explode('=>', $line, 2));
        $out[] = ['from' => $from, 'to' => $to];
      }
    }
    return static::cleanRedirects($out);
  }

  /**
   * The public feed body (www only; NULL elsewhere).
   */
  public function feed(): ?array {
    if (!$this->isSource()) {
      return NULL;
    }
    $shared = $this->shared();
    $blocks = [];
    $storage = $this->entityTypeManager->getStorage('block_content');
    foreach ($shared['blocks'] as $uuid) {
      $found = $storage->loadByProperties(['uuid' => $uuid]);
      $block = reset($found);
      if ($block instanceof FieldableEntityInterface) {
        $blocks[] = $this->exportBlock($block);
      }
    }
    return [
      'format' => self::FORMAT,
      'source' => $this->fontawesome->ownHost(),
      'updated' => (int) $shared['updated'],
      'blocks' => $blocks,
      'redirects' => $shared['redirects'],
    ];
  }

  /**
   * One block as plain data: uuid, bundle, label and its field values.
   */
  public function exportBlock(FieldableEntityInterface $block): array {
    $fields = [];
    foreach ($block->getFields() as $name => $items) {
      $definition = $items->getFieldDefinition();
      if (!str_starts_with($name, 'field_') && $name !== 'body') {
        continue;
      }
      $type = $definition->getType();
      if (in_array($type, self::PLAIN_TYPES, TRUE)) {
        $fields[$name] = ['type' => $type, 'values' => $items->getValue()];
      }
      elseif ($type === 'link') {
        $values = [];
        foreach ($items as $item) {
          $values[] = [
            'uri' => static::absoluteUri((string) $item->uri),
            'title' => (string) $item->title,
            'options' => [],
          ];
        }
        $fields[$name] = ['type' => $type, 'values' => $values];
      }
      elseif (in_array($type, self::REFERENCE_TYPES, TRUE)) {
        $values = [];
        foreach ($items as $item) {
          if ($item->entity) {
            $values[] = ['target_uuid' => $item->entity->uuid(), 'target_type' => $item->entity->getEntityTypeId()];
          }
        }
        $fields[$name] = ['type' => $type, 'values' => $values];
      }
    }
    return [
      'uuid' => $block->uuid(),
      'bundle' => $block->bundle(),
      'info' => (string) $block->label(),
      'fields' => $fields,
    ];
  }

  /**
   * A link that works on any site: this site's own links made absolute.
   */
  public static function absoluteUri(string $uri): string {
    if (preg_match('#^(entity|internal|route):#', $uri)) {
      try {
        return Url::fromUri($uri, ['absolute' => TRUE])->toString();
      }
      catch (\Throwable) {
        return '';
      }
    }
    return $uri;
  }

  /**
   * Checks a decoded feed. Returns it cleaned, or NULL (reject it all).
   */
  public static function validateFeed(mixed $data): ?array {
    if (!is_array($data) || ($data['format'] ?? NULL) !== self::FORMAT) {
      return NULL;
    }
    $blocks = $data['blocks'] ?? NULL;
    $redirects = $data['redirects'] ?? NULL;
    if (!is_array($blocks) || !array_is_list($blocks) || count($blocks) > self::MAX_BLOCKS || !is_array($redirects)) {
      return NULL;
    }
    foreach ($blocks as $block) {
      if (!is_array($block) || !Uuid::isValid((string) ($block['uuid'] ?? ''))
        || !preg_match('/^[a-z0-9_]{1,64}$/', (string) ($block['bundle'] ?? ''))
        || !is_string($block['info'] ?? NULL) || !is_array($block['fields'] ?? NULL)) {
        return NULL;
      }
      foreach ($block['fields'] as $name => $field) {
        if (!is_string($name) || !preg_match('/^(body|field_[a-z0-9_]{1,58})$/', $name) || !is_array($field['values'] ?? NULL)) {
          return NULL;
        }
      }
    }
    return [
      'blocks' => $blocks,
      'redirects' => static::cleanRedirects($redirects),
      'updated' => is_int($data['updated'] ?? NULL) ? $data['updated'] : 0,
    ];
  }

  /**
   * Last sync on this site: [time, ok, message, report].
   */
  public function lastSync(): array {
    $defaults = ['time' => 0, 'ok' => NULL, 'message' => '', 'report' => [], 'blocks' => []];
    return (array) $this->state->get(self::STATE_SYNC, []) + $defaults;
  }

  /**
   * TRUE when a block came from www (and is read-only here).
   */
  public function isShared(string $uuid): bool {
    return in_array($uuid, (array) $this->lastSync()['blocks'], TRUE);
  }

  /**
   * Reads www's feed and copies it here (deploy and "Sync now").
   *
   * @return array{ok: bool, message: string, report: string[]}
   *   What happened, line by line.
   */
  public function sync(): array {
    if ($this->isSource()) {
      return ['ok' => TRUE, 'message' => 'This is www: it shares content, it does not copy it.', 'report' => []];
    }
    $url = $this->feedUrl();
    try {
      $scheme = parse_url($url, PHP_URL_SCHEME);
      if (AllowedList::hostOf($url) === '' || ($scheme !== 'https' && !($scheme === 'http' && Settings::get('meck_fontawesome_allow_http', FALSE)))) {
        throw new \RuntimeException('the www address must start with https://');
      }
      $response = $this->httpClient->request('GET', $url, [
        'timeout' => 10,
        'connect_timeout' => 3,
        'allow_redirects' => FALSE,
        'http_errors' => FALSE,
        'headers' => ['Accept' => 'application/json'],
      ]);
      if ($response->getStatusCode() !== 200) {
        throw new \RuntimeException('www answered HTTP ' . $response->getStatusCode());
      }
      $body = (string) $response->getBody()->read(self::MAX_BYTES + 1);
      if (strlen($body) > self::MAX_BYTES) {
        throw new \RuntimeException('the shared content is larger than 2 MB');
      }
      $feed = static::validateFeed(json_decode($body, TRUE, 32));
      if ($feed === NULL) {
        throw new \RuntimeException('the shared content was not in the expected format');
      }
      $report = $this->apply($feed);
      $result = [
        'ok' => TRUE,
        'message' => count($feed['blocks']) . ' blocks, ' . count($feed['redirects']) . ' redirects',
        'report' => $report,
      ];
      $blocks = array_column($feed['blocks'], 'uuid');
    }
    catch (\Throwable $e) {
      $result = ['ok' => FALSE, 'message' => $e->getMessage(), 'report' => []];
      $blocks = (array) $this->lastSync()['blocks'];
      $this->loggerFactory->get('meck_global_content')->warning('Global content sync from @url failed: @m. Nothing was changed.', [
        '@url' => $url,
        '@m' => $e->getMessage(),
      ]);
    }
    $this->state->set(self::STATE_SYNC, $result + ['time' => $this->time->getCurrentTime(), 'blocks' => $blocks]);
    return $result;
  }

  /**
   * Copies a checked feed here.
   *
   * @return string[]
   *   What changed, line by line.
   */
  public function apply(array $feed): array {
    $report = [];
    $storage = $this->entityTypeManager->getStorage('block_content');
    $types = $this->entityTypeManager->getStorage('block_content_type');
    foreach ($feed['blocks'] as $data) {
      if (!$types->load($data['bundle'])) {
        $report[] = "skipped \"{$data['info']}\": block type {$data['bundle']} does not exist here";
        continue;
      }
      $found = $storage->loadByProperties(['uuid' => $data['uuid']]);
      $block = reset($found);
      $new = !$block;
      if ($new) {
        $block = $storage->create(['type' => $data['bundle'], 'uuid' => $data['uuid'], 'reusable' => TRUE]);
      }
      elseif ($block->bundle() !== $data['bundle']) {
        $report[] = "skipped \"{$data['info']}\": a different kind of block has the same ID here";
        continue;
      }
      $block->set('info', mb_substr($data['info'], 0, 255));
      $missing = [];
      foreach ($data['fields'] as $name => $field) {
        if (!$block->hasField($name)) {
          $missing[] = $name;
          continue;
        }
        $block->set($name, $this->localValues($field, $missing, $name));
      }
      if ($block->hasField('reusable')) {
        $block->set('reusable', TRUE);
      }
      if (method_exists($block, 'setNewRevision')) {
        $block->setNewRevision(TRUE);
        $block->setRevisionLogMessage('Global content sync from www');
      }
      $block->save();
      $report[] = ($new ? 'added' : 'updated') . " block \"{$data['info']}\"" . ($missing ? ' (not copied: ' . implode(', ', array_unique($missing)) . ')' : '');
    }
    return array_merge($report, $this->applyRedirects($feed['redirects']));
  }

  /**
   * Field values for this site; references matched by UUID.
   */
  protected function localValues(array $field, array &$missing, string $name): array {
    $type = (string) ($field['type'] ?? '');
    $values = (array) $field['values'];
    if (!in_array($type, self::REFERENCE_TYPES, TRUE)) {
      return in_array($type, [...self::PLAIN_TYPES, 'link'], TRUE) ? $values : [];
    }
    $out = [];
    foreach ($values as $value) {
      $entity_type = (string) ($value['target_type'] ?? '');
      $uuid = (string) ($value['target_uuid'] ?? '');
      if (!$this->entityTypeManager->hasDefinition($entity_type) || !Uuid::isValid($uuid)) {
        continue;
      }
      $found = $this->entityTypeManager->getStorage($entity_type)->loadByProperties(['uuid' => $uuid]);
      if ($found) {
        $out[] = ['target_id' => array_key_first($found)];
      }
      else {
        $missing[] = $name . ' (' . $entity_type . ' not on this site)';
      }
    }
    return $out;
  }

  /**
   * Creates or updates the shared redirects (with the Redirect module).
   *
   * @return string[]
   *   What changed.
   */
  protected function applyRedirects(array $redirects): array {
    if (!$redirects || !$this->moduleHandler->moduleExists('redirect')) {
      return $redirects ? ['redirects not copied: the Redirect module is off'] : [];
    }
    $report = [];
    $storage = $this->entityTypeManager->getStorage('redirect');
    foreach ($redirects as $redirect) {
      $path = ltrim($redirect['from'], '/');
      $ids = $storage->getQuery()->accessCheck(FALSE)->condition('redirect_source.path', $path)->execute();
      $existing = $ids ? $storage->load(reset($ids)) : NULL;
      if ($existing) {
        if ($existing->get('redirect_redirect')->uri === $redirect['to'] && (int) $existing->getStatusCode() === 301) {
          continue;
        }
        $existing->set('redirect_redirect', ['uri' => $redirect['to']]);
        $existing->setStatusCode(301);
        $existing->save();
        $report[] = "updated redirect {$redirect['from']} → {$redirect['to']}";
        continue;
      }
      $storage->create([
        'redirect_source' => ['path' => $path, 'query' => []],
        'redirect_redirect' => ['uri' => $redirect['to']],
        'status_code' => 301,
        'language' => 'und',
      ])->save();
      $report[] = "added redirect {$redirect['from']} → {$redirect['to']}";
    }
    return $report;
  }

}
