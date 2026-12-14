<?php

declare(strict_types=1);

namespace Drupal\Tests\responsive_photo_gallery\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_dam_collections\CollectionSync;
use Drupal\responsive_photo_gallery\GalleryBuilder;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;

/**
 * Photo Gallery fed by an Acquia DAM collection (1.6.0).
 *
 * The collection copy is written straight into the store, as a sync would.
 *
 * @group responsive_photo_gallery
 */
#[Group('responsive_photo_gallery')]
class CollectionGalleryTest extends KernelTestBase {

  use UserCreationTrait;

  const ID = '11111111-2222-3333-4444-555555555555';

  protected static $modules = ['system', 'user', 'file', 'image', 'field', 'filter', 'views', 'media', 'media_library', 'meck_component_base', 'meck_colors', 'responsive_photo_gallery'];

  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('file');
    $this->installEntitySchema('media');
    $this->installConfig(['system', 'user', 'image', 'media', 'media_library', 'meck_colors', 'responsive_photo_gallery']);
    \Drupal::service('module_installer')->install(['meck_dam_collections']);
    $this->setUpCurrentUser([], ['access content']);
  }

  /**
   * A copy: two released photos (one without alt), a hidden one, a PDF.
   */
  protected function seed(): void {
    $raw = [
      ['id' => 'a1', 'filename' => 'Park_1.jpg', 'released' => TRUE, 'w' => 2400, 'h' => 1600, 'meta' => ['altText' => ['Children on a slide'], 'photographer' => ['Ann Lee']]],
      ['id' => 'a2', 'filename' => 'Park_2.jpg', 'released' => TRUE, 'w' => 1200, 'h' => 800, 'meta' => []],
      ['id' => 'a3', 'filename' => 'Park_3.jpg', 'released' => FALSE, 'w' => 1200, 'h' => 800, 'meta' => []],
      ['id' => 'a4', 'filename' => 'Rules.pdf', 'released' => TRUE, 'w' => 0, 'h' => 0, 'meta' => []],
    ];
    $items = [];
    foreach ($raw as $r) {
      $items[$r['id']] = CollectionSync::item([
        'id' => $r['id'],
        'version_id' => 'v',
        'filename' => $r['filename'],
        'released_and_not_expired' => $r['released'],
        'file_properties' => ['format' => 'JPEG', 'size_in_bytes' => 300000, 'image_properties' => $r['w'] ? ['width' => $r['w'], 'height' => $r['h']] : NULL],
        'metadata' => ['fields' => $r['meta']],
        'embeds' => ['x' => ['url' => 'https://mecknc.widen.net/content/c' . $r['id'] . '/jpeg/' . $r['filename']]],
      ]);
    }
    \Drupal::service('meck_dam_collections.store')->saveSnapshot(['id' => self::ID, 'title' => 'Park photos', 'items' => $items, 'fetched' => 1797120000, 'hash' => 'x', 'missing' => FALSE]);
  }

  /**
   * Released images only, Widen CDN sizes, alt and credit from the DAM.
   */
  public function testCollectionGallery(): void {
    $this->seed();
    $block = \Drupal::service('plugin.manager.block')->createInstance('responsive_photo_gallery', [
      'image_source' => 'dam_collection',
      'dam_collection' => self::ID,
      'heading' => 'Park photos',
    ]);
    $this->assertTrue($block->access(\Drupal::currentUser()));
    $build = $block->build();
    $html = (string) \Drupal::service('renderer')->renderInIsolation($build);
    // 1.7.2: shown from Widen's resizable /jpeg/ rendition, never the
    // original (Widen ignores sizes on /original/).
    $this->assertStringContainsString('https://mecknc.widen.net/content/ca1/jpeg/Park_1.jpg?', $html);
    $this->assertDoesNotMatchRegularExpression('#(src|srcset)="[^"]*/original/#', $html, 'No original as an image source.');
    $this->assertStringContainsString('alt="Children on a slide"', $html);
    $this->assertStringContainsString('Ann Lee', $html);
    $this->assertStringContainsString('ca2/jpeg/Park_2.jpg', $html);
    $this->assertStringNotContainsString('Park_3.jpg', $html, 'Not released: not shown.');
    $this->assertStringNotContainsString('Rules.pdf', $html, 'Not an image: not shown.');
    $this->assertContains('meck-dam-collection:' . self::ID, $build['#cache']['tags'] ?? $this->tags($build));
  }

  /**
   * Widen originals map to their resizable rendition; other URLs don't.
   */
  public function testWidenRendition(): void {
    $this->assertSame('https://mecknc.widen.net/content/ab12/jpeg/A%20b.jpg?v=1', GalleryBuilder::widenRendition('https://mecknc.widen.net/content/ab12/original/A%20b.jpg?v=1'));
    $this->assertSame('https://mecknc.widen.net/content/ab12/png/Logo.PNG', GalleryBuilder::widenRendition('https://mecknc.widen.net/content/ab12/original/Logo.PNG'));
    $this->assertSame('https://mecknc.widen.net/content/ab12/jpeg/A.jpg', GalleryBuilder::widenRendition('https://mecknc.widen.net/content/ab12/jpeg/A.jpg'));
    $this->assertSame('https://example.com/content/ab12/original/A.jpg', GalleryBuilder::widenRendition('https://example.com/content/ab12/original/A.jpg'));
  }

  /**
   * Every cache tag in a render array.
   */
  private function tags(array $build): array {
    $tags = [];
    array_walk_recursive($build, static function ($v, $k) use (&$tags): void {
      if (is_string($v) && str_starts_with($v, 'meck-dam-collection:')) {
        $tags[] = $v;
      }
    });
    return $tags;
  }

}
