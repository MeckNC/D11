<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_dam_collections\Unit;

use Drupal\acquia_dam\Client\AcquiaDamClient;
use Drupal\acquia_dam\Client\AcquiaDamClientFactory;
use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\Core\Cache\MemoryBackend;
use Drupal\Core\KeyValueStore\KeyValueMemoryFactory;
use Drupal\Core\Lock\NullLockBackend;
use Drupal\meck_dam_collections\AssetEventHandler;
use Drupal\meck_dam_collections\CollectionDirectory;
use Drupal\meck_dam_collections\CollectionSync;
use Drupal\meck_dam_collections\CollectionValue;
use Drupal\meck_dam_collections\SnapshotStore;
use Drupal\Tests\UnitTestCase;
use GuzzleHttp\Psr7\Response;
use Psr\Log\NullLogger;

/**
 * Collection sync against a fake DAM: paging, failures, empty, deleted.
 *
 * @group meck_dam_collections
 * @coversDefaultClass \Drupal\meck_dam_collections\CollectionSync
 */
final class CollectionSyncTest extends UnitTestCase {

  const ID = '11111111-2222-3333-4444-555555555555';

  /**
   * The fake DAM: collections and their assets, plus failure switches.
   */
  protected array $dam = [];

  protected array $invalidated = [];

  protected int $searchCalls = 0;

  protected SnapshotStore $store;

  protected CollectionSync $sync;

  protected function setUp(): void {
    parent::setUp();
    $this->dam = [
      'collections' => [self::ID => 'Code Reports'],
      'assets' => ['Code Reports' => $this->assets(3)],
      'fail_page' => NULL,
      'shrink_total' => FALSE,
    ];
    $client = $this->createMock(AcquiaDamClient::class);
    $client->method('get')->willReturnCallback(function (string $path, array $options = []) {
      $q = $options['query'] ?? [];
      $all = [];
      foreach ($this->dam['collections'] as $id => $title) {
        $all[] = ['id' => $id, 'title' => $title, 'total_items' => count($this->dam['assets'][$title] ?? [])];
      }
      $items = array_slice($all, (int) ($q['offset'] ?? 0), (int) ($q['limit'] ?? 100));
      return new Response(200, [], json_encode(['total_count' => count($all), 'items' => $items]));
    });
    $client->method('search')->willReturnCallback(function (string $query, string $sort, int $limit, int $offset) {
      $this->searchCalls++;
      if ($this->dam['fail_page'] !== NULL && intdiv($offset, $limit) === $this->dam['fail_page']) {
        throw new \RuntimeException('DAM unavailable https://api.widencollective.com/x?token=secret');
      }
      preg_match('/acn:\(\{(.*)\}\)/', $query, $m);
      $assets = $this->dam['assets'][$m[1]] ?? [];
      $total = count($assets) + ($this->dam['shrink_total'] && $offset > 0 ? -1 : 0);
      return ['total_count' => $total, 'items' => array_slice($assets, $offset, $limit)];
    });
    $factory = $this->createMock(AcquiaDamClientFactory::class);
    $factory->method('getSiteClient')->willReturn($client);
    $time = $this->createMock(TimeInterface::class);
    $time->method('getRequestTime')->willReturn(1797120000);
    $time->method('getCurrentTime')->willReturn(1797120000);
    $invalidator = $this->createMock(CacheTagsInvalidatorInterface::class);
    $invalidator->method('invalidateTags')->willReturnCallback(function (array $tags) {
      $this->invalidated = array_merge($this->invalidated, $tags);
    });
    $directory = new CollectionDirectory($factory, new MemoryBackend($time), $time);
    $this->store = new SnapshotStore(new KeyValueMemoryFactory(), $time);
    $this->sync = new CollectionSync($directory, $this->store, $factory, new NullLockBackend(), $invalidator, $time, new NullLogger());
  }

  /**
   * N fake assets as the search API returns them.
   */
  protected function assets(int $n, int $from = 1): array {
    $out = [];
    for ($i = $from; $i < $from + $n; $i++) {
      $id = sprintf('aaaaaaaa-0000-0000-0000-%012d', $i);
      $out[] = [
        'id' => $id,
        'version_id' => 'v' . $i,
        'filename' => "Report_$i.pdf",
        'file_upload_date' => '2026-10-0' . (($i % 9) + 1) . 'T12:00:00Z',
        'last_update_date' => '2026-11-01T12:00:00Z',
        'released_and_not_expired' => $i !== 2,
        'file_properties' => ['format' => 'PdfDocument', 'format_type' => 'pdf', 'size_in_bytes' => 1000 * $i],
        'metadata' => ['fields' => ['documentType' => ['Reports'], 'description' => ["About $i"], 'empty' => []]],
        'embeds' => ['document_viewer' => ['url' => "https://mecknc.widen.net/content/code$i/pdf/Report_$i.pdf?u=x"]],
      ];
    }
    return $out;
  }

  /**
   * @covers ::sync
   */
  public function testFirstSyncPublishesEverything(): void {
    $r = $this->sync->sync(self::ID);
    $this->assertSame('ok', $r['result']);
    $snap = $this->store->snapshot(self::ID);
    $this->assertCount(3, $snap['items']);
    $item = $snap['items']['aaaaaaaa-0000-0000-0000-000000000001'];
    $this->assertSame('Report 1', $item['title']);
    $this->assertSame('https://mecknc.widen.net/content/code1/original/Report_1.pdf?v=v1', $item['url']);
    $this->assertSame(['Reports'], $item['meta']['documentType']);
    $this->assertArrayNotHasKey('empty', $item['meta']);
    $this->assertFalse($snap['items']['aaaaaaaa-0000-0000-0000-000000000002']['released']);
    $this->assertContains('meck-dam-collection:' . self::ID, $this->invalidated);
    $this->assertSame([self::ID], $this->store->collectionsWithAsset('aaaaaaaa-0000-0000-0000-000000000003'));
  }

  /**
   * Nothing changed: no new snapshot, no cache invalidation.
   *
   * @covers ::sync
   */
  public function testUnchangedInvalidatesNothing(): void {
    $this->sync->sync(self::ID);
    $this->invalidated = [];
    $r = $this->sync->sync(self::ID);
    $this->assertSame('unchanged', $r['result']);
    $this->assertSame([], $this->invalidated);
  }

  /**
   * An unchanged asset moved into and out of the collection is picked up.
   *
   * @covers ::sync
   */
  public function testMembershipChangesWithoutAssetEdits(): void {
    $this->sync->sync(self::ID);
    $extra = $this->assets(1, 50);
    $this->dam['assets']['Code Reports'][] = $extra[0];
    array_shift($this->dam['assets']['Code Reports']);
    $this->invalidated = [];
    $this->assertSame('ok', $this->sync->sync(self::ID)['result']);
    $items = $this->store->snapshot(self::ID)['items'];
    $this->assertArrayHasKey('aaaaaaaa-0000-0000-0000-000000000050', $items);
    $this->assertArrayNotHasKey('aaaaaaaa-0000-0000-0000-000000000001', $items);
    $this->assertContains('acquia-dam-asset:aaaaaaaa-0000-0000-0000-000000000001', $this->invalidated);
    $this->assertSame([], $this->store->collectionsWithAsset('aaaaaaaa-0000-0000-0000-000000000001'));
  }

  /**
   * More than 60 items and more than one API page (250 assets, 3 pages).
   *
   * @covers ::fetch
   */
  public function testLargeCollectionReadsEveryPage(): void {
    $this->dam['assets']['Code Reports'] = $this->assets(250);
    $this->assertSame('ok', $this->sync->sync(self::ID)['result']);
    $this->assertCount(250, $this->store->snapshot(self::ID)['items']);
    $this->assertSame(3, $this->searchCalls);
  }

  /**
   * A failed or inconsistent read keeps the last good copy.
   *
   * @covers ::sync
   */
  public function testPartialReadKeepsTheLastGoodCopy(): void {
    $this->dam['assets']['Code Reports'] = $this->assets(150);
    $this->sync->sync(self::ID);
    $this->dam['assets']['Code Reports'] = $this->assets(140);
    $this->dam['fail_page'] = 1;
    $r = $this->sync->sync(self::ID);
    $this->assertSame('failed', $r['result']);
    $this->assertStringNotContainsString('secret', $r['error']);
    $this->assertStringNotContainsString('widencollective', $r['error']);
    $this->assertCount(150, $this->store->snapshot(self::ID)['items']);
    $this->assertSame(1, $this->store->status(self::ID)['failures']);

    $this->dam['fail_page'] = NULL;
    $this->dam['shrink_total'] = TRUE;
    $this->assertSame('failed', $this->sync->sync(self::ID)['result']);
    $this->assertCount(150, $this->store->snapshot(self::ID)['items']);
  }

  /**
   * A confirmed empty collection clears the list; a deleted one too.
   *
   * @covers ::sync
   */
  public function testEmptyAndDeletedCollections(): void {
    $this->sync->sync(self::ID);
    $this->dam['assets']['Code Reports'] = [];
    $this->assertSame('ok', $this->sync->sync(self::ID)['result']);
    $this->assertSame([], $this->store->snapshot(self::ID)['items']);

    $this->dam['assets']['Code Reports'] = $this->assets(2);
    $this->sync->sync(self::ID);
    unset($this->dam['collections'][self::ID], $this->dam['assets']['Code Reports']);
    $r = $this->sync->sync(self::ID);
    // The cached list still has it until the copy is found empty under its
    // old title; then the list is read again and the deletion confirmed.
    $this->assertSame('missing', $r['result']);
    $snap = $this->store->snapshot(self::ID);
    $this->assertSame([], $snap['items']);
    $this->assertTrue($snap['missing']);
  }

  /**
   * A renamed collection keeps working: it is found by its ID.
   *
   * @covers ::sync
   */
  public function testRenamedCollection(): void {
    $this->sync->sync(self::ID);
    $this->dam['collections'][self::ID] = 'Code Enforcement Reports';
    $this->dam['assets']['Code Enforcement Reports'] = $this->dam['assets']['Code Reports'];
    unset($this->dam['assets']['Code Reports']);
    $this->assertContains($this->sync->sync(self::ID)['result'], ['ok', 'unchanged']);
    $this->assertSame('Code Enforcement Reports', $this->store->snapshot(self::ID)['title']);
    $this->assertCount(3, $this->store->snapshot(self::ID)['items']);
  }

  /**
   * A webhook for an asset re-reads the used collections that hold it.
   *
   * Repeated deliveries are harmless: an unchanged collection is not
   * published or invalidated again.
   *
   * @covers \Drupal\meck_dam_collections\AssetEventHandler::handle
   */
  public function testAssetEvents(): void {
    $handler = new AssetEventHandler($this->store, $this->sync);
    $this->store->touch(self::ID);
    $this->sync->sync(self::ID);
    $asset = 'aaaaaaaa-0000-0000-0000-000000000003';
    $this->dam['assets']['Code Reports'][2]['filename'] = 'Renamed.pdf';
    $this->invalidated = [];
    $this->assertSame([self::ID], $handler->handle(['event_type' => 'asset_metadata_value_updated', 'asset_id' => $asset]));
    $this->assertSame('Renamed', $this->store->snapshot(self::ID)['items'][$asset]['title']);
    $this->assertContains('meck-dam-collection:' . self::ID, $this->invalidated);
    $this->invalidated = [];
    $handler->handle(['event_type' => 'asset_metadata_value_updated', 'asset_id' => $asset]);
    $this->assertSame([], $this->invalidated, 'A repeated delivery changes nothing.');
    $this->assertSame([], $handler->handle(['event_type' => 'asset_created', 'asset_id' => $asset]));
    $this->assertSame([], $handler->handle(['event_type' => 'asset_deleted', 'asset_id' => 'not-in-any-collection']));
  }

  /**
   * @covers \Drupal\meck_dam_collections\CollectionValue::id
   */
  public function testPickerValue(): void {
    $this->assertSame(self::ID, CollectionValue::id('Code Reports [' . self::ID . ']'));
    $this->assertSame(self::ID, CollectionValue::id(strtoupper(self::ID)));
    $this->assertSame('', CollectionValue::id('Code Reports'));
    $this->assertSame('', CollectionValue::id(NULL));
  }

  /**
   * @covers ::titleFromFilename
   */
  public function testTitles(): void {
    $this->assertSame('11-04-USDC', CollectionSync::titleFromFilename('11-04-USDC.pdf'));
    $this->assertSame('Annual Report 2026', CollectionSync::titleFromFilename('Annual_Report_2026.docx'));
    $this->assertSame('README', CollectionSync::titleFromFilename('README'));
  }

}
