<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_listing_filter\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_listing_filter\Plugin\Block\MeckListingExplorerBlock;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * Parks from this site's content, the Explorer box and Popular parks.
 */
#[Group('meck_listing_filter')]
#[RunTestsInSeparateProcesses]
class ParksAndPopularTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'node',
    'field',
    'text',
    'filter',
    'link',
    'menu_ui',
    'taxonomy',
    'block',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('taxonomy_term');
    $this->installSchema('node', ['node_access']);
    $this->container->get('module_installer')->install(['meck_park', 'meck_listing_filter']);
    $this->container->get('kernel')->rebuildContainer();
  }

  /**
   * A term's ID by vocabulary and name.
   */
  protected function term(string $vid, string $name): int {
    $storage = $this->container->get('entity_type.manager')->getStorage('taxonomy_term');
    $terms = $storage->loadByProperties(['vid' => $vid, 'name' => $name]);
    return (int) array_key_first($terms);
  }

  /**
   * Parks list, facets, instant refresh, Explorer and Popular.
   */
  public function testParks(): void {
    $nodes = $this->container->get('entity_type.manager')->getStorage('node');
    $parks = [
      'Freedom Park' => ['North', ['Dog Park', 'Playground']],
      'Latta Park' => ['Central', ['Playground']],
      'Marshall Park' => ['Central', ['Splash Pad']],
    ];
    foreach ($parks as $title => [$region, $amenities]) {
      $nodes->create([
        'type' => 'meck_park',
        'title' => $title,
        'status' => 1,
        'field_park_region' => $this->term('meck_park_region', $region),
        'field_park_amenities' => array_map(fn(string $a): int => $this->term('meck_park_amenity', $a), $amenities),
        'field_park_tag' => $title === 'Freedom Park' ? 'Dog Park' : '',
      ])->save();
    }
    $source = $this->container->get('meck_listing_filter.sources')->get('parks');
    $this->assertNotNull($source);
    $snapshot = $this->container->get('meck_listing_filter.snapshot');
    // Saving a park rebuilt the list at once (from the database).
    $items = $snapshot->peek('parks');
    $this->assertCount(3, $items);
    $freedom = $items[0];
    $this->assertSame('Freedom Park', $freedom['title']);
    $this->assertSame(['north' => 'North'], $freedom['facets']['region']);
    $this->assertSame(['dog-park' => 'Dog Park', 'playground' => 'Playground'], $freedom['facets']['amenities']);
    // Icons in amenity order (most common first).
    $expected = [
      ['label' => 'Playground', 'icon' => 'solid:child-reaching'],
      ['label' => 'Dog Park', 'icon' => 'solid:dog'],
    ];
    $this->assertSame($expected, $freedom['icons']);
    $this->assertSame('Dog Park', $freedom['tag']);
    $facets = $source->facets();
    $this->assertSame('solid:dog', $facets['amenities']['option_icons']['dog-park']);
    $this->assertSame(['north', 'central', 'south'], $facets['region']['order']);

    // Unpublishing a park takes it off at once.
    $latta = $nodes->loadByProperties(['title' => 'Latta Park']);
    reset($latta)->setUnpublished()->save();
    $this->assertCount(2, $snapshot->peek('parks'));

    // Popular: a fake Google Analytics report; pins first, hides skipped.
    $this->container->set('meck_hero_search.ga4_client', new class {

      /**
       * Page views.
       */
      public function topPages(array $key, string $property, int $days, array $hosts): array {
        return [
          ['host' => $hosts[0], 'path' => '/node/3', 'views' => 90],
          ['host' => $hosts[0], 'path' => '/node/1', 'views' => 50],
          ['host' => $hosts[0], 'path' => '/somewhere-else', 'views' => 40],
        ];
      }

    });
    $this->container->set('meck_hero_search.ga4_credentials', new class {

      /**
       * A key.
       */
      public function get(): array {
        return ['client_email' => 'x', 'private_key' => 'y'];
      }

    });
    $this->container->set('meck_hero_search.ga4_settings', new class {

      /**
       * The property.
       */
      public function propertyId(): string {
        return '307552172';
      }

    });
    $popular = $this->container->get('meck_listing_filter.popular');
    $this->assertTrue($popular->refresh('parks'));
    $this->assertSame(['Marshall Park', 'Freedom Park'], array_column($popular->items('parks'), 'title'));
    $this->config('meck_listing_filter.settings')->set('popular', [
      'parks' => ['count' => 9, 'days' => 30, 'pins' => ['/node/1'], 'hides' => ['/node/3']],
    ])->save();
    $this->assertSame(['Freedom Park'], array_column($popular->items('parks'), 'title'));

    // The Explorer box: Region dropdown, Amenities list, Popular parks.
    $this->container->get('request_stack')->push(Request::create('/'));
    $block = $this->container->get('plugin.manager.block')->createInstance('meck_listing_explorer', [
      'source' => 'parks',
      'target' => '/park-search',
    ] + MeckListingExplorerBlock::DEFAULTS);
    $build = $block->build();
    $html = (string) $this->container->get('renderer')->renderInIsolation($build);
    $this->container->get('request_stack')->pop();
    $this->assertStringContainsString('<h2 class="mlx__heading">Park Explorer</h2>', $html);
    $this->assertStringContainsString('action="/park-search"', $html);
    $this->assertStringContainsString('<select class="mlf__select mlx__select"', $html);
    $this->assertStringContainsString('name="f[amenities][]" value="dog-park"', $html);
    $this->assertStringContainsString('Popular Parks', $html);
    $this->assertStringContainsString('>Freedom Park<', $html);
    $this->assertStringContainsString('>Apply</button>', $html);
  }

}
