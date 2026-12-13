<?php

declare(strict_types=1);

namespace Drupal\Tests\document_list\Kernel;

use Drupal\document_list\DocumentListData;
use Drupal\document_list\DocumentListSpec;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_dam_collections\CollectionSync;
use PHPUnit\Framework\Attributes\Group;

/**
 * Document List fed by an Acquia DAM collection (1.7.0).
 *
 * The site's copy of the collection is written straight into the store (as
 * a sync would), so no DAM is needed: what is checked is what visitors get
 * from a copy, and that saved manual blocks are unaffected.
 *
 * @group document_list
 */
#[Group('document_list')]
class DocumentListCollectionTest extends KernelTestBase {

  const ID = '11111111-2222-3333-4444-555555555555';

  protected static $modules = ['system', 'user'];

  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    \Drupal::service('module_installer')->install(['document_list', 'meck_dam_collections']);
  }

  /**
   * A copy with $n released files and one that is not released.
   */
  protected function seed(int $n): void {
    $items = [];
    for ($i = 1; $i <= $n + 1; $i++) {
      $id = sprintf('aaaaaaaa-0000-0000-0000-%012d', $i);
      $items[$id] = CollectionSync::item([
        'id' => $id,
        'version_id' => 'v' . $i,
        'filename' => "Report_$i.pdf",
        'file_upload_date' => '2026-10-01T12:00:00Z',
        'released_and_not_expired' => $i <= $n,
        'file_properties' => ['format' => 'PdfDocument', 'size_in_bytes' => 2048],
        'metadata' => ['fields' => ['documentType' => [$i % 2 ? 'Forms' : 'Reports'], 'description' => ["About $i"]]],
        'embeds' => ['v' => ['url' => "https://mecknc.widen.net/content/c$i/pdf/Report_$i.pdf"]],
      ]);
    }
    \Drupal::service('meck_dam_collections.store')->saveSnapshot([
      'id' => self::ID,
      'title' => 'Code Reports',
      'items' => $items,
      'fetched' => 1797120000,
      'hash' => 'x',
      'missing' => FALSE,
    ]);
  }

  /**
   * Block data for a collection block.
   */
  protected function blockConfig(array $extra = []): array {
    return ['data' => DocumentListData::normalize($extra + [
      'heading' => 'Reports',
      'doc_source' => 'dam_collection',
      'dam_collection' => 'Code Reports [' . self::ID . ']',
      'dam_category' => 'documentType',
      'dam_page_size' => '25',
    ] + DocumentListData::defaults())];
  }

  /**
   * Every released file of a large collection, with the collection's tag.
   */
  public function testCollectionListing(): void {
    $this->seed(70);
    $build = \Drupal::service('plugin.manager.block')->createInstance('document_list', $this->blockConfig())->build();
    $props = $build['#props'];
    $this->assertSame(70, $props['total']);
    $this->assertSame(25, $props['page_size']);
    $docs = $props['groups'][0]['docs'];
    $titles = array_column($docs, 'title');
    $this->assertContains('Report 1', $titles);
    $this->assertNotContains('Report 71', $titles, 'Not released: not shown.');
    $doc = $docs[array_search('Report 1', $titles, TRUE)];
    $this->assertSame('https://mecknc.widen.net/content/c1/original/Report_1.pdf?v=v1', $doc['url']);
    $this->assertSame('Forms', $doc['category']);
    $this->assertSame('About 1', $doc['description']);
    $this->assertSame('PDF', $doc['type']);
    $this->assertSame('2 KB', $doc['size']);
    $this->assertContains('meck-dam-collection:' . self::ID, $build['#cache']['tags']);
    $this->assertSame(['forms' => 'Forms', 'reports' => 'Reports'], $props['categories']);
  }

  /**
   * Before the first sync: nothing shown, the collection is queued.
   */
  public function testNotReadYet(): void {
    $build = \Drupal::service('plugin.manager.block')->createInstance('document_list', $this->blockConfig())->build();
    $this->assertArrayNotHasKey('#props', $build);
    $this->assertContains('meck-dam-collection:' . self::ID, $build['#cache']['tags']);
    $this->assertSame(1, \Drupal::queue('meck_dam_collection_sync')->numberOfItems());
    // Several blocks on the same collection: still one queue item.
    \Drupal::service('plugin.manager.block')->createInstance('document_list', $this->blockConfig(['heading' => 'Other']))->build();
    $this->assertSame(1, \Drupal::queue('meck_dam_collection_sync')->numberOfItems());
  }

  /**
   * Validation: a collection block needs a collection, not documents.
   */
  public function testValidation(): void {
    $ok = DocumentListData::validate($this->blockConfig()['data']);
    $this->assertSame([], $ok);
    $missing = DocumentListData::validate($this->blockConfig(['dam_collection' => 'Code Reports'])['data']);
    $this->assertArrayHasKey('section.dam_collection', $missing);
    $this->assertSame('manual', DocumentListData::normalize([])['doc_source'], 'Saved blocks stay manual.');
    $this->assertNotEmpty(DocumentListSpec::editorNotes($this->blockConfig()['data']));
  }

  /**
   * An empty (or deleted) collection: no list, and its tag still listens.
   */
  public function testEmptyCollection(): void {
    $this->seed(0);
    $build = \Drupal::service('plugin.manager.block')->createInstance('document_list', $this->blockConfig())->build();
    $this->assertArrayNotHasKey('#props', $build);
    $this->assertContains('meck-dam-collection:' . self::ID, $build['#cache']['tags']);
  }

}
