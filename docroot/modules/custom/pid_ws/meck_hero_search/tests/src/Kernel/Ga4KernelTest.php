<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_hero_search\Kernel;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Form\FormState;
use Drupal\KernelTests\KernelTestBase;
use Drupal\block\Entity\Block;
use Drupal\meck_hero_search\Form\SuggestionsForm;
use Drupal\meck_hero_search\Ga4\Ga4Credentials;
use Drupal\meck_hero_search\Ga4\Ga4Settings;
use Drupal\meck_hero_search\Ga4\Ga4Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Group;

/**
 * GA4 source with a MOCKED Google API (no real key, no network).
 *
 * The test key is generated here (openssl_pkey_new) and thrown away.
 *
 * @group meck_hero_search
 */
#[Group('meck_hero_search')]
class Ga4KernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'block'];

  /**
   * Queued mock responses.
   */
  protected MockHandler $mock;

  /**
   * Requests sent to the mock.
   */
  protected array $history = [];

  /**
   * A throwaway test key (JSON).
   *
   * @var string
   */
  protected string $json;

  /**
   * The public half of the throwaway key.
   *
   * @var string
   */
  protected string $public;

  /**
   * The fake service-account e-mail of the throwaway key.
   *
   * @var string
   */
  protected string $email = 'hero-test-only@fake-project.iam.gserviceaccount.com';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installSchema('user', ['users_data']);
    \Drupal::service('module_installer')->install(['meck_hero_search']);
    \Drupal::service('theme_installer')->install(['stark']);
    $this->config('system.date')->set('timezone.default', 'America/New_York')->save();
    $this->mock = new MockHandler();
    $this->mockServices();
    $res = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($res, $pem);
    $this->public = openssl_pkey_get_details($res)['key'];
    $this->json = (string) json_encode([
      'type' => 'service_account',
      'project_id' => 'fake-project',
      'private_key_id' => 'test',
      'private_key' => $pem,
      'client_email' => $this->email,
      'token_uri' => 'https://oauth2.googleapis.com/token',
    ]);
  }

  /**
   * Mocked Google (Guzzle MockHandler) and a fixed clock; fresh GA4 services.
   *
   * Call again after anything that rebuilds the container.
   */
  protected function mockServices(): void {
    $this->container = \Drupal::getContainer();
    $stack = HandlerStack::create($this->mock);
    $stack->push(Middleware::history($this->history));
    $this->container->set('http_client', new Client(['handler' => $stack]));
    // Fixed clock: Nov 16, 2026 3:00 AM ET (cron hour).
    $this->container->set('datetime.time', new FixedTime(1794816000));
    foreach ([
      'meck_hero_search.ga4_client',
      'meck_hero_search.source.ga4',
      'meck_hero_search.ga4_refresh',
      'meck_hero_search.suggestion_store',
    ] as $id) {
      $this->container->set($id, NULL);
    }
  }

  /**
   * A new page request: GA4 services (and the in-memory token) start fresh.
   */
  protected function newRequest(): void {
    foreach (['meck_hero_search.ga4_client', 'meck_hero_search.source.ga4', 'meck_hero_search.ga4_refresh'] as $id) {
      $this->container->set($id, NULL);
    }
  }

  /**
   * Queues a token reply and a runReport reply.
   */
  protected function queueReport(array $rows, int $rowCount = 0): void {
    $this->mock->append(new Response(200, [], (string) json_encode([
      'access_token' => 'mock-access-token',
      'expires_in' => 3599,
    ])));
    $this->mock->append(new Response(200, [], (string) json_encode([
      'rows' => array_map(static fn(array $r): array => [
        'dimensionValues' => [['value' => $r[0]]],
        'metricValues' => [['value' => (string) $r[1]]],
      ], $rows),
      'rowCount' => $rowCount ?: count($rows),
    ])));
  }

  /**
   * Saves the throwaway key.
   */
  protected function saveKey(): void {
    \Drupal::service('meck_hero_search.ga4_credentials')->save($this->json);
  }

  /**
   * Request details: token form, runReport URL, auth and JSON body.
   */
  public function testRunReportRequestAndMerge(): void {
    $this->saveKey();
    $this->queueReport([
      ['Jobs', 50], ['jobs', 30], ['sample ballot', 70], ['Careers ', 20], ['careers', 5], ['(not set)', 999],
    ], 11043);
    $result = \Drupal::service('meck_hero_search.ga4_refresh')->run(30, 'editor');
    $this->assertTrue($result['ok'], $result['message']);
    $this->assertSame(['2026-10-17', '2026-11-15'], [$result['from'], $result['to']]);
    $this->assertCount(2, $this->history);
    /** @var \GuzzleHttp\Psr7\Request $token */
    $token = $this->history[0]['request'];
    $this->assertSame('https://oauth2.googleapis.com/token', (string) $token->getUri());
    parse_str((string) $token->getBody(), $form);
    $this->assertSame('urn:ietf:params:oauth:grant-type:jwt-bearer', $form['grant_type']);
    [$h, $c, $sig] = explode('.', $form['assertion']);
    $claims = json_decode(base64_decode(strtr($c, '-_', '+/')), TRUE);
    $this->assertSame($this->email, $claims['iss']);
    $this->assertSame('https://www.googleapis.com/auth/analytics.readonly', $claims['scope']);
    $this->assertSame('https://oauth2.googleapis.com/token', $claims['aud']);
    $this->assertSame(1, openssl_verify("$h.$c", base64_decode(strtr($sig, '-_', '+/') . str_repeat('=', (4 - strlen($sig) % 4) % 4)), $this->public, OPENSSL_ALGO_SHA256));
    $report = $this->history[1]['request'];
    $this->assertSame('https://analyticsdata.googleapis.com/v1beta/properties/307552172:runReport', (string) $report->getUri());
    $this->assertSame('Bearer mock-access-token', $report->getHeaderLine('Authorization'));
    $body = json_decode((string) $report->getBody(), TRUE);
    $this->assertSame([['startDate' => '30daysAgo', 'endDate' => 'yesterday']], $body['dateRanges']);
    $this->assertSame('searchTerm', $body['dimensions'][0]['name']);
    $this->assertSame('eventCount', $body['metrics'][0]['name']);
    $this->assertSame('view_search_results', $body['dimensionFilter']['filter']['stringFilter']['value']);
    // Merged: "Jobs" (most common spelling) 80, sample ballot 70, Careers 25.
    $all = \Drupal::service('meck_hero_search.suggestion_store')->all();
    $this->assertSame(['jobs', 'sample ballot', 'careers'], array_keys($all));
    $this->assertSame('Jobs', $all['jobs']['term']);
    $this->assertSame(80, $all['jobs']['count']);
    $this->assertSame(25, $all['careers']['count']);
    $this->assertSame('pending', $all['jobs']['status']);
    $this->assertSame(30, $all['jobs']['range_days']);
    $this->assertArrayNotHasKey('(not set)', $all);
  }

  /**
   * A different range re-ranks; dismissed stays dismissed; status kept.
   */
  public function testRerankForRange(): void {
    $this->saveKey();
    $this->queueReport([['jobs', 50], ['ballot', 40], ['deeds', 10]]);
    \Drupal::service('meck_hero_search.ga4_refresh')->run(30, 'editor');
    $store = \Drupal::service('meck_hero_search.suggestion_store');
    $store->dismiss(['ballot']);
    $this->newRequest();
    $this->queueReport([['deeds', 900], ['jobs', 300], ['marriage license', 200]]);
    $result = \Drupal::service('meck_hero_search.ga4_refresh')->run(365, 'editor');
    $this->assertTrue($result['ok']);
    $body = json_decode((string) $this->history[3]['request']->getBody(), TRUE);
    $this->assertSame('365daysAgo', $body['dateRanges'][0]['startDate']);
    $this->assertSame('2025-11-16', $result['from']);
    $all = $store->all();
    $this->assertSame(['deeds', 'jobs', 'marriage license', 'ballot'], array_keys($all));
    $this->assertSame(0, $all['ballot']['count']);
    $this->assertSame('dismissed', $all['ballot']['status']);
    $this->assertSame(365, $all['deeds']['range_days']);
  }

  /**
   * Cron: once a night with the saved default; never touches live pills.
   */
  public function testCronNeverTouchesLivePills(): void {
    $this->saveKey();
    \Drupal::service('meck_hero_search.ga4_settings')->setRangeDays(90);
    $pills = [['label' => 'Pay taxes', 'type' => 'term', 'term' => 'pay taxes', 'link' => '']];
    Block::create([
      'id' => 'hero_live',
      'theme' => 'stark',
      'region' => 'content',
      'plugin' => 'meck_hero_search',
      'settings' => ['data' => ['pills' => $pills]],
    ])->save();
    $before = \Drupal::config('block.block.hero_live')->getRawData();
    $this->queueReport([['sample ballot', 500], ['jobs', 400]]);
    \Drupal::moduleHandler()->invoke('meck_hero_search', 'cron');
    $this->assertCount(2, $this->history);
    $body = json_decode((string) $this->history[1]['request']->getBody(), TRUE);
    $this->assertSame('90daysAgo', $body['dateRanges'][0]['startDate'], 'nightly uses the saved default range');
    // Second cron the same night: no call.
    $this->newRequest();
    \Drupal::moduleHandler()->invoke('meck_hero_search', 'cron');
    $this->assertCount(2, $this->history);
    \Drupal::service('config.factory')->reset();
    $this->assertSame($before, \Drupal::config('block.block.hero_live')->getRawData(), 'block config unchanged');
    $block = Block::load('hero_live')->getPlugin();
    $build = $block->build();
    $html = (string) \Drupal::service('renderer')->renderInIsolation($build);
    $this->assertStringContainsString('Pay taxes', $html);
    $this->assertStringNotContainsString('sample ballot', $html);
    $this->assertStringNotContainsString('jobs', strtolower(strip_tags($html)));
    $this->assertArrayHasKey('sample ballot', \Drupal::service('meck_hero_search.suggestion_store')->pending());
    $this->assertSame('cron', \Drupal::service('meck_hero_search.ga4_settings')->last()['how']);
  }

  /**
   * Google errors in plain words; never the key or the full e-mail.
   */
  public function testErrors(): void {
    $key = Ga4Credentials::parse($this->json);
    $cases = [
      'refused access to property 307552172' => [
        new Response(200, [], '{"access_token":"t"}'),
        new Response(403, [], (string) json_encode(['error' => [
          'code' => 403,
          'message' => 'User does not have sufficient permissions for this property. ' . $this->email,
          'status' => 'PERMISSION_DENIED',
        ]])),
      ],
      'did not accept the key (invalid_grant: Invalid JWT Signature.)' => [
        new Response(400, [], '{"error":"invalid_grant","error_description":"Invalid JWT Signature."}'),
      ],
      'Could not reach Google' => [
        new ConnectException('cURL error 6: Could not resolve host', new Request('POST', 'https://oauth2.googleapis.com/token')),
      ],
      'Check the Property ID' => [
        new Response(200, [], '{"access_token":"t"}'),
        new Response(400, [], '{"error":{"code":400,"message":"Property not found","status":"INVALID_ARGUMENT"}}'),
      ],
    ];
    foreach ($cases as $expect => $replies) {
      // A fresh client each time (tokens are cached per request).
      $this->newRequest();
      $client = \Drupal::service('meck_hero_search.ga4_client');
      foreach ($replies as $r) {
        $this->mock->append($r);
      }
      try {
        $client->topTerms($key, '307552172', 30, 25);
        $this->fail('no exception for ' . $expect);
      }
      catch (Ga4Exception $e) {
        $this->assertStringContainsString($expect, $e->getMessage());
        $this->assertStringNotContainsString($this->email, $e->getMessage());
        $this->assertStringNotContainsString('PRIVATE KEY', $e->getMessage());
      }
    }
    // Bad pasted keys.
    foreach (['not json', '{"type":"user"}', '{"type":"service_account","client_email":"x@y.z","private_key":"nope"}'] as $bad) {
      try {
        Ga4Credentials::parse($bad);
        $this->fail('accepted ' . $bad);
      }
      catch (Ga4Exception $e) {
        $this->assertStringNotContainsString('nope', $e->getMessage());
      }
    }
  }

  /**
   * Key: Meck keys store only, never config; page shows "Key saved" + last 4.
   *
   * Since 1.3.0 the key field is on Keys and settings, not on this page.
   */
  public function testKeyWriteOnly(): void {
    $this->saveKey();
    $creds = \Drupal::service('meck_hero_search.ga4_credentials');
    $this->assertSame(['saved' => TRUE, 'last4' => '.com', 'where' => 'store'], $creds->summary());
    $this->assertNull(\Drupal::state()->get(Ga4Credentials::LEGACY_STATE_KEY));
    $pem_line = explode("\n", json_decode($this->json, TRUE)['private_key'])[1];
    foreach (\Drupal::service('config.storage')->listAll() as $name) {
      $data = (string) json_encode(\Drupal::service('config.storage')->read($name));
      $this->assertStringNotContainsString('hero-test-only', $data, $name);
      $this->assertStringNotContainsString(substr($pem_line, 0, 40), $data, $name);
    }
    $form = \Drupal::formBuilder()->getForm(SuggestionsForm::class);
    $html = (string) \Drupal::service('renderer')->renderInIsolation($form);
    $this->assertStringContainsString('Key saved.', $html);
    $this->assertStringContainsString('ends in “.com”', $html);
    $this->assertStringNotContainsString('hero-test-only', $html);
    $this->assertStringNotContainsString(substr($pem_line, 0, 40), $html);
    $this->assertStringNotContainsString('PRIVATE KEY', $html);
    $this->assertStringNotContainsString('name="ga4_key"', $html);
    $this->assertStringContainsString('href="/admin/config/meck-components/keys"', $html);
    // 1.7.1: the property ID is shown, and changed on Keys and settings.
    $this->assertStringContainsString('307552172. Change it on', $html);
    $this->assertStringNotContainsString('name="ga4_property"', $html);
    // Uninstall forgets the key.
    \Drupal::service('module_installer')->uninstall(['meck_hero_search']);
    $this->assertNull(\Drupal::state()->get(Ga4Credentials::LEGACY_STATE_KEY));
    $this->assertFalse(\Drupal::service('meck_keys.store')->has(Ga4Credentials::STORE_ID));
  }

  /**
   * The range picker form: custom 1-730 only; saving changes the default.
   */
  public function testRangePickerForm(): void {
    $submit = function (string $choice, $custom, string $op): FormState {
      $state = new FormState();
      $state->setValues([
        'range_choice' => $choice,
        'range_custom' => $custom,
        'op' => $op,
      ]);
      \Drupal::formBuilder()->submitForm(SuggestionsForm::class, $state);
      return $state;
    };
    foreach (['0', '731', 'abc', '12.5', ''] as $bad) {
      $state = $submit('custom', $bad, 'Save as the nightly default');
      $this->assertArrayHasKey('range_custom', $state->getErrors(), "custom '$bad' rejected");
    }
    $this->assertSame(30, \Drupal::service('meck_hero_search.ga4_settings')->rangeDays());
    $state = $submit('custom', '45', 'Save as the nightly default');
    $this->assertSame([], $state->getErrors());
    $this->assertSame(45, \Drupal::service('meck_hero_search.ga4_settings')->rangeDays());
    $state = $submit('7', '', 'Save as the nightly default');
    $this->assertSame(7, \Drupal::service('meck_hero_search.ga4_settings')->rangeDays());
    // Re-rank for 90 days without a key: plain error, no request, default kept.
    $state = $submit('90', '', 'Re-rank suggestions for this range');
    $this->assertCount(0, $this->history);
    $this->assertSame(7, \Drupal::service('meck_hero_search.ga4_settings')->rangeDays());
    // With a key: GA4 asked for 90 days; default still 7.
    $this->saveKey();
    $this->newRequest();
    $this->queueReport([['jobs', 10]]);
    $submit('90', '', 'Re-rank suggestions for this range');
    $body = json_decode((string) $this->history[1]['request']->getBody(), TRUE);
    $this->assertSame('90daysAgo', $body['dateRanges'][0]['startDate']);
    $this->assertSame(7, \Drupal::service('meck_hero_search.ga4_settings')->rangeDays());
  }

  /**
   * Queues a runReport reply only (the token is cached in the client).
   */
  protected function queueReportOnly(array $rows): void {
    $this->mock->append(new Response(200, [], (string) json_encode([
      'rows' => array_map(static fn(array $r): array => [
        'dimensionValues' => [['value' => $r[0]]],
        'metricValues' => [['value' => (string) $r[1]]],
      ], $rows),
      'rowCount' => count($rows),
    ])));
  }

  /**
   * The startDate of every runReport request sent, in order.
   */
  protected function reportStarts(): array {
    $out = [];
    foreach ($this->history as $h) {
      if (str_ends_with((string) $h['request']->getUri(), ':runReport')) {
        $out[] = json_decode((string) $h['request']->getBody(), TRUE)['dateRanges'][0]['startDate'];
      }
    }
    return $out;
  }

  /**
   * Renders a block plugin; returns [html, cache tags].
   */
  protected function renderBlock(array $data): array {
    $block = \Drupal::service('plugin.manager.block')->createInstance('meck_hero_search', ['data' => $data + ['pills_site' => FALSE]]);
    $build = $block->build();
    $html = (string) \Drupal::service('renderer')->renderInIsolation($build);
    return [$html, $build['#cache']['tags'] ?? []];
  }

  /**
   * Pill labels in page order.
   */
  protected function pillLabels(string $html): array {
    preg_match_all('#<a[^>]*class="[^"]*meck-hero-search__pill[^"]*"[^>]*>\s*([^<]+?)\s*<#', $html, $m);
    return $m[1];
  }

  /**
   * Since 1.2.0: one count per range; every store write invalidates the tag.
   */
  public function testPerRangeCountsAndCacheTag(): void {
    $this->saveKey();
    $checksum = \Drupal::service('cache_tags.invalidator.checksum');
    $tag = 'meck_hero_search_suggestions';
    $c0 = $checksum->getCurrentChecksum([$tag]);
    $this->queueReport([['jobs', 50], ['deeds', 10]]);
    \Drupal::service('meck_hero_search.ga4_refresh')->run(30, 'editor');
    $c1 = $checksum->getCurrentChecksum([$tag]);
    $this->assertGreaterThan($c0, $c1, 're-rank invalidates');
    $this->newRequest();
    $this->queueReport([['deeds', 900], ['jobs', 300]]);
    \Drupal::service('meck_hero_search.ga4_refresh')->run(90, 'block');
    $store = \Drupal::service('meck_hero_search.suggestion_store');
    $this->assertEquals(['jobs' => 50, 'deeds' => 10], $store->counts(30));
    $this->assertEquals(['deeds' => 900, 'jobs' => 300], $store->counts(90));
    // A range never re-ranked falls back to the latest count.
    $this->assertEquals(['deeds' => 900, 'jobs' => 300], $store->counts(7));
    $c2 = $checksum->getCurrentChecksum([$tag]);
    $store->dismiss(['deeds']);
    $c3 = $checksum->getCurrentChecksum([$tag]);
    $store->restore(['deeds']);
    $c4 = $checksum->getCurrentChecksum([$tag]);
    $store->add([['term' => 'parking', 'count' => 3]], 'import');
    $c5 = $checksum->getCurrentChecksum([$tag]);
    $this->assertTrue($c1 < $c2 && $c2 < $c3 && $c3 < $c4 && $c4 < $c5, 'dismiss, restore and add invalidate');
  }

  /**
   * Sort pills: My order (default) vs Most popular first.
   */
  public function testSortPills(): void {
    $this->saveKey();
    $this->queueReport([['deeds', 900], ['jobs', 300], ['pay taxes', 5]]);
    \Drupal::service('meck_hero_search.ga4_refresh')->run(30, 'editor');
    $pills = [
      ['label' => 'Pay taxes', 'type' => 'term', 'term' => 'pay taxes', 'link' => ''],
      ['label' => 'Parks', 'type' => 'link', 'link' => 'https://parkandrec.mecknc.gov/'],
      ['label' => 'Jobs', 'type' => 'term', 'term' => 'jobs', 'link' => ''],
      ['label' => 'Deeds', 'type' => 'link', 'link' => 'https://deeds.mecknc.gov/'],
    ];
    [$html, $tags] = $this->renderBlock(['pills' => $pills]);
    $this->assertSame(['Pay taxes', 'Parks', 'Jobs', 'Deeds'], $this->pillLabels($html), 'My order by default');
    $this->assertNotContains('meck_hero_search_suggestions', $tags, 'My order never reads the store');
    [$html, $tags] = $this->renderBlock(['pills' => $pills, 'pills_sort' => 'popular']);
    // Link pills match by label; no-count pills keep saved order at the end.
    $this->assertSame(['Deeds', 'Jobs', 'Pay taxes', 'Parks'], $this->pillLabels($html));
    $this->assertContains('meck_hero_search_suggestions', $tags);
    // Nightly re-sort for the block's saved range.
    $this->newRequest();
    $this->queueReport([['pay taxes', 5000], ['jobs', 10]]);
    \Drupal::service('meck_hero_search.ga4_refresh')->run(7, 'cron');
    [$html] = $this->renderBlock(['pills' => $pills, 'pills_sort' => 'popular', 'range_days' => '7']);
    $this->assertSame(['Pay taxes', 'Jobs', 'Parks', 'Deeds'], $this->pillLabels($html));
    [$html] = $this->renderBlock(['pills' => $pills, 'pills_sort' => 'popular', 'range_days' => '30']);
    $this->assertSame(['Deeds', 'Jobs', 'Pay taxes', 'Parks'], $this->pillLabels($html), 'per-range counts');
  }

  /**
   * Top N automatic: N 4-12, dismissed never, no count / personal data never.
   */
  public function testTopAutomatic(): void {
    $this->saveKey();
    $rows = [];
    foreach ([
      'jobs',
      'deeds',
      'sample ballot',
      'pay taxes',
      'parking',
      'recycling',
      'marriage license',
      'birth certificate',
      'library',
      'parks',
      'animal shelter',
      'voter registration',
      'property search',
      'court records',
    ] as $i => $term) {
      $rows[] = [$term, 1000 - $i * 10];
    }
    $rows[] = ['john.doe@example.com', 5000];
    $rows[] = ['704-555-1234 water', 4000];
    $this->queueReport($rows);
    \Drupal::service('meck_hero_search.ga4_refresh')->run(30, 'editor');
    $store = \Drupal::service('meck_hero_search.suggestion_store');
    $store->dismiss(['deeds']);
    $saved = [['label' => 'Hand picked', 'type' => 'term', 'term' => 'hand picked', 'link' => '']];
    foreach ([4, 8, 12] as $n) {
      [$html, $tags] = $this->renderBlock(['pills' => $saved, 'pills_source' => 'auto', 'auto_count' => (string) $n]);
      $labels = $this->pillLabels($html);
      $this->assertCount($n, $labels, "Top $n");
      $this->assertSame(['Jobs', 'Sample ballot', 'Pay taxes', 'Parking'], array_slice($labels, 0, 4));
      $this->assertNotContains('Deeds', $labels, 'dismissed never shown');
      $this->assertNotContains('Hand picked', $labels);
      $this->assertStringNotContainsString('example.com', $html);
      $this->assertStringNotContainsString('555', $html);
      $this->assertStringContainsString('href="/search?keyword=sample%20ballot"', $html);
      $this->assertContains('meck_hero_search_suggestions', $tags);
    }
    // N outside 4-12 is clamped.
    [$html] = $this->renderBlock(['pills_source' => 'auto', 'auto_count' => '2']);
    $this->assertCount(4, $this->pillLabels($html));
    [$html] = $this->renderBlock(['pills_source' => 'auto', 'auto_count' => '40']);
    $this->assertCount(12, $this->pillLabels($html));
    // Dismissing later removes it from the page (tag invalidated).
    $store->dismiss(['jobs']);
    [$html] = $this->renderBlock(['pills_source' => 'auto', 'auto_count' => '4']);
    $this->assertSame(['Sample ballot', 'Pay taxes', 'Parking', 'Recycling'], $this->pillLabels($html));
    // A re-import never brings a dismissed term back.
    $this->newRequest();
    $this->queueReport([['jobs', 99999], ['deeds', 99998], ['parks', 5]]);
    \Drupal::service('meck_hero_search.ga4_refresh')->run(30, 'cron');
    [$html] = $this->renderBlock(['pills_source' => 'auto', 'auto_count' => '4']);
    $labels = $this->pillLabels($html);
    $this->assertSame(['Parks'], $labels, 'terms with no searches in the range are not shown');
  }

  /**
   * Nightly cron also re-ranks ranges saved in blocks, then the default.
   */
  public function testNightlyBlockRanges(): void {
    $this->saveKey();
    $settings = \Drupal::service('meck_hero_search.ga4_settings');
    $now = 1794816000;
    $settings->registerBlockRange(30, $now);
    $settings->registerBlockRange(7, $now - 10);
    $settings->registerBlockRange(365, $now);
    $settings->registerBlockRange(800, $now);
    $this->assertSame([365, 7], array_keys($settings->blockRanges($now)), 'the default (30) and invalid ranges are not added');
    $this->queueReport([['jobs', 10]]);
    $this->queueReportOnly([['jobs', 10]]);
    $this->queueReportOnly([['jobs', 10]]);
    \Drupal::moduleHandler()->invoke('meck_hero_search', 'cron');
    $this->assertSame(['365daysAgo', '7daysAgo', '30daysAgo'], $this->reportStarts());
    $this->assertSame(30, $settings->last()['days'], 'the default runs last');
    $this->assertTrue($settings->last()['ok']);
    // Once a night only.
    $this->newRequest();
    \Drupal::moduleHandler()->invoke('meck_hero_search', 'cron');
    $this->assertCount(4, $this->history);
    // Old block ranges expire; at most 4 are kept.
    $this->assertSame([], $settings->blockRanges($now + 181 * 86400));
    foreach ([1, 2, 3, 4, 5, 6] as $d) {
      $settings->registerBlockRange($d, $now + $d);
    }
    $this->assertSame([6, 5, 4, 3], array_keys($settings->blockRanges($now + 10)));
  }

  /**
   * Block form: Re-rank inside the block settings (mocked Google, no key).
   */
  public function testBlockFormRerank(): void {
    $block = \Drupal::service('plugin.manager.block')->createInstance('meck_hero_search', ['data' => []]);
    $state = function (string $choice, string $custom = '') {
      $s = new FormState();
      $s->setTriggeringElement(['#parents' => ['settings', 'popular', 'range', 'rerank']]);
      $s->setUserInput([
        'settings' => ['popular' => ['range' => ['range_choice' => $choice, 'range_custom' => $custom]]],
      ]);
      return $s;
    };
    $form = [];
    // Not connected: plain words, no request.
    $s = $state('90');
    $block->rerankSubmit($form, $s);
    $this->assertCount(0, $this->history);
    $this->assertStringContainsString('not connected', (string) $s->get('mhs_rerank')['text']);
    $this->assertTrue($s->isRebuilding());
    $this->saveKey();
    // Bad custom range: no request.
    $s = $state('custom', '731');
    $block->rerankSubmit($form, $s);
    $this->assertCount(0, $this->history);
    $this->assertNull($s->get('mhs_rerank')['days']);
    // 90 days: a live (mocked) query for 90 days.
    $this->queueReport([['jobs', 10], ['deeds', 5]]);
    $s = $state('90');
    $block->rerankSubmit($form, $s);
    $this->assertSame(90, $s->get('mhs_rerank')['days']);
    $body = json_decode((string) $this->history[1]['request']->getBody(), TRUE);
    $this->assertSame('90daysAgo', $body['dateRanges'][0]['startDate']);
    $text = (string) $s->get('mhs_rerank')['text'];
    $this->assertStringContainsString('Re-ranked: last 90 days', $text);
    $this->assertStringNotContainsString($this->email, $text);
    $this->assertSame('block', \Drupal::service('meck_hero_search.ga4_settings')->last()['how']);
    // Custom 45 and "site default" (the token is reused in this request).
    $this->queueReportOnly([['jobs', 10]]);
    $this->queueReportOnly([['jobs', 10]]);
    $block->rerankSubmit($form, $state('custom', '45'));
    $block->rerankSubmit($form, $state('default'));
    $this->assertSame(['90daysAgo', '45daysAgo', '30daysAgo'], $this->reportStarts());
    // Flood: 10 tries an hour per editor (4 so far, counting the
    // not-connected one).
    for ($i = 0; $i < 6; $i++) {
      $this->queueReportOnly([['jobs', 10]]);
      $block->rerankSubmit($form, $state('7'));
    }
    $this->assertCount(9, $this->reportStarts());
    $sent = count($this->history);
    $s = $state('7');
    $block->rerankSubmit($form, $s);
    $this->assertCount($sent, $this->history);
    $this->assertStringContainsString('limit reached', (string) $s->get('mhs_rerank')['text']);
    // The block form shows status only: never the key, its e-mail or PEM.
    $built = $block->blockForm([], (new FormState())->setUserInput([]));
    $flat = (string) json_encode($built, JSON_PARTIAL_OUTPUT_ON_ERROR);
    $this->assertStringContainsString('Google Analytics: connected', $flat);
    $this->assertStringNotContainsString('hero-test-only', $flat);
    $this->assertStringNotContainsString('PRIVATE KEY', $flat);
    $this->assertArrayHasKey('rerank', $built['popular']['range']);
    $this->assertSame([], $built['popular']['range']['rerank']['#limit_validation_errors']);
  }

  /**
   * Block save: sort, Top N and range kept; range registered for nightly.
   */
  public function testBlockSubmitAndUpgradeDefaults(): void {
    // A 1.1.0 block (no 1.2.0 keys) reads as My order + pick by hand.
    $old = ['pills' => [['label' => 'Pay taxes', 'type' => 'term', 'term' => 'pay taxes', 'link' => '']]];
    $block = \Drupal::service('plugin.manager.block')->createInstance('meck_hero_search', ['data' => $old]);
    $form = $block->blockForm([], (new FormState())->setUserInput([]));
    $this->assertSame('manual', $form['popular']['pills_sort']['#default_value']);
    $this->assertSame('manual', $form['popular']['pills_source']['#default_value']);
    $this->assertSame(8, $form['popular']['auto_count']['#default_value']);
    $this->assertSame('default', $form['popular']['range']['range_choice']['#default_value']);
    $s = new FormState();
    $s->setValues([
      'text' => ['heading' => 'How can we help you today?', 'heading_level' => '1'],
      'popular' => [
        'pills_sort' => 'popular',
        'pills_source' => 'auto',
        'auto_count' => '6',
        'range' => ['range_choice' => 'custom', 'range_custom' => '45'],
        'pills' => $old['pills'],
      ],
    ]);
    $block->blockSubmit([], $s);
    $data = $block->getConfiguration()['data'];
    $this->assertSame(['popular', 'auto', '6', '45'], [
      $data['pills_sort'],
      $data['pills_source'],
      $data['auto_count'],
      $data['range_days'],
    ]);
    $this->assertSame('Pay taxes', $data['pills'][0]['label'], 'hand-picked pills kept');
    $this->assertSame([45], array_keys(\Drupal::service('meck_hero_search.ga4_settings')->blockRanges(1794816000)));
  }

  /**
   * 1.7.1: the property ID lives on Keys and settings.
   */
  public function testPropertyIdOnKeysAndSettings(): void {
    $ga4 = \Drupal::service('meck_hero_search.ga4_settings');
    $store = \Drupal::service('meck_keys.store');
    $this->assertSame(Ga4Settings::DEFAULT_PROPERTY, $ga4->propertyId());
    $store->set(Ga4Settings::PROPERTY_STORE_ID, '123456789');
    $this->assertSame('123456789', $ga4->propertyId());
    // A bad stored value falls back rather than breaking Fetch now.
    $store->set(Ga4Settings::PROPERTY_STORE_ID, 'abc');
    $this->assertSame(Ga4Settings::DEFAULT_PROPERTY, $ga4->propertyId());
    $this->assertNotNull(Ga4Settings::validatePropertyValue('abc'));
    $this->assertNull(Ga4Settings::validatePropertyValue(''));
    $this->assertNull(Ga4Settings::validatePropertyValue('307552172'));
    // The definition appears on Keys and settings, not as a secret.
    $info = \Drupal::moduleHandler()->invoke('meck_hero_search', 'meck_keys_info');
    $this->assertFalse($info[Ga4Settings::PROPERTY_STORE_ID]['secret']);
    // The update copies a property saved the old way.
    $store->clear(Ga4Settings::PROPERTY_STORE_ID);
    \Drupal::state()->set(Ga4Settings::STATE_KEY, ['property_id' => '555555555']);
    \Drupal::moduleHandler()->loadInclude('meck_hero_search', 'install');
    meck_hero_search_update_10006();
    $this->assertSame('555555555', $store->get(Ga4Settings::PROPERTY_STORE_ID));
  }

}

/**
 * A fixed clock for the tests.
 */
final class FixedTime implements TimeInterface {

  public function __construct(protected int $t) {}

  /**
   * {@inheritdoc}
   */
  public function getRequestTime(): int {
    return $this->t;
  }

  /**
   * {@inheritdoc}
   */
  public function getRequestMicroTime(): float {
    return (float) $this->t;
  }

  /**
   * {@inheritdoc}
   */
  public function getCurrentTime(): int {
    return $this->t;
  }

  /**
   * {@inheritdoc}
   */
  public function getCurrentMicroTime(): float {
    return (float) $this->t;
  }

}
