<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_property_page\Kernel;

use Drupal\Core\Plugin\Context\EntityContext;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_property_page\PropertyData;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The header and sidebar for a park.
 */
#[Group('meck_property_page')]
#[RunTestsInSeparateProcesses]
class PropertyBlocksTest extends KernelTestBase {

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
    'taxonomy',
    'block',
  ];

  /**
   * Header and sidebar from a park's fields.
   */
  public function testPark(): void {
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('taxonomy_term');
    $this->installConfig(['filter']);
    $this->container->get('module_installer')->install(['meck_park']);
    $terms = $this->container->get('entity_type.manager')->getStorage('taxonomy_term');
    $amenities = array_keys($terms->loadByProperties(['vid' => 'meck_park_amenity']));
    $park = $this->container->get('entity_type.manager')->getStorage('node')->create([
      'type' => 'meck_park',
      'title' => 'Freedom Park',
      'field_park_amenities' => $amenities,
      'field_park_tag' => 'Dog Park',
      'field_park_hours' => 'Daily, 7 a.m. to sunset',
      'field_park_alert' => ['value' => '<p>Renovations: the pond loop is closed.</p>', 'format' => 'plain_text'],
      'field_park_reserve' => [
        ['uri' => 'https://example.com/reserve', 'title' => 'Reserve a Pavilion'],
        ['uri' => 'javascript:alert(1)', 'title' => 'Bad'],
      ],
    ]);
    $park->save();

    $header = PropertyData::header($park);
    $this->assertSame('Dog Park', $header['tag']);
    $this->assertSame([['title' => 'Reserve a Pavilion', 'url' => 'https://example.com/reserve']], $header['buttons']);
    $this->assertSame('Playground', $header['icons'][0]['label']);
    $this->assertSame('', $header['directions']);
    $this->assertSame(
      'https://www.google.com/maps/dir/?api=1&destination=35.1957%2C-80.84',
      PropertyData::directions([], ' 35.1957, -80.84 '),
    );
    $directions = PropertyData::directions(['1900 East Blvd', 'Charlotte, NC 28203'], '');
    $this->assertStringEndsWith('destination=1900%20East%20Blvd%2C%20Charlotte%2C%20NC%2028203', $directions);

    $manager = $this->container->get('plugin.manager.block');
    $context = EntityContext::fromEntity($park);
    $block = $manager->createInstance('meck_property_header', []);
    $block->setContext('entity', $context);
    $build = $block->build();
    $html = (string) $this->container->get('renderer')->renderInIsolation($build);
    $this->assertStringContainsString('<h1 class="mpp-header__title">Freedom Park</h1>', $html);
    $this->assertStringContainsString('<h2 class="mpp-header__label">', $html);

    // 1.5.0: the tag follows the level (labels one below); a style adds
    // meckco-heading-N, hidden adds visually-hidden.
    $styled = $manager->createInstance('meck_property_header', ['heading_level' => 'h3', 'heading_display' => '2']);
    $styled->setContext('entity', $context);
    $styled_build = $styled->build();
    $styled_html = (string) $this->container->get('renderer')->renderInIsolation($styled_build);
    $this->assertStringContainsString('<h3 class="mpp-header__title meckco-heading-2">Freedom Park</h3>', $styled_html);
    $this->assertStringContainsString('<h4 class="mpp-header__label">', $styled_html);
    $this->assertStringNotContainsString('<h1', $styled_html);
    $styled = $manager->createInstance('meck_property_header', ['heading_level' => 'h2', 'heading_display' => 'hidden']);
    $styled->setContext('entity', $context);
    $styled_build = $styled->build();
    $styled_html = (string) $this->container->get('renderer')->renderInIsolation($styled_build);
    $this->assertStringContainsString('<h2 class="mpp-header__title visually-hidden">Freedom Park</h2>', $styled_html);
    $this->assertStringContainsString('Daily, 7 a.m. to sunset', $html);
    $this->assertStringContainsString('Renovations', $html);
    $this->assertStringContainsString('href="https://example.com/reserve"', $html);

    $block = $manager->createInstance('meck_property_details', []);
    $block->setContext('entity', $context);
    $build = $block->build();
    $html = (string) $this->container->get('renderer')->renderInIsolation($build);
    $this->assertStringContainsString('All Amenities', $html);
    $this->assertStringContainsString('See all ' . count($amenities) . ' amenities', $html);
    $this->assertContains('node:' . $park->id(), $build['#cache']['tags']);

    // The map: the map location's coordinates, else the address; nothing
    // without either (or without Responsive Google Map, as here).
    $this->assertSame('', PropertyData::mapSource($park));
    $block = $manager->createInstance('meck_property_map', []);
    $block->setContext('entity', $context);
    $build = $block->build();
    $this->assertArrayNotHasKey('map', $build);
    $this->assertContains('node:' . $park->id(), $build['#cache']['tags']);
  }

  /**
   * With Responsive Google Map, the map is drawn from the map location.
   */
  public function testMap(): void {
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('taxonomy_term');
    $this->installConfig(['filter']);
    $installer = $this->container->get('module_installer');
    $installer->install(['meck_park']);
    if (!$installer->install(['responsive_google_map'])) {
      $this->markTestSkipped('Responsive Google Map could not be installed here.');
    }
    FieldStorageConfig::create(['field_name' => 'field_location', 'entity_type' => 'node', 'type' => 'string'])->save();
    FieldConfig::create([
      'field_name' => 'field_location',
      'entity_type' => 'node',
      'bundle' => 'meck_park',
      'label' => 'Map location',
    ])->save();
    $park = $this->container->get('entity_type.manager')->getStorage('node')->create([
      'type' => 'meck_park',
      'title' => 'Freedom Park',
      'field_location' => ' 35.1957, -80.8401 ',
    ]);
    $park->save();
    $this->assertSame('35.1957,-80.8401', PropertyData::mapSource($park));

    $block = $this->container->get('plugin.manager.block')->createInstance('meck_property_map', []);
    $block->setContext('entity', EntityContext::fromEntity($park));
    $build = $block->build();
    $this->assertSame('responsive_google_map:google-map', $build['map']['#component']);
    $this->assertSame('Map of Freedom Park', $build['map']['#props']['title']);
    $this->assertFalse($build['map']['#props']['click_to_load']);
    $this->assertStringStartsWith('https://www.google.com/maps/dir/', $build['map']['#props']['directions_url']);
    $html = (string) $this->container->get('renderer')->renderInIsolation($build);
    $this->assertStringContainsString('<h2 class="mpp-map__heading">Map</h2>', $html);
    $this->assertStringContainsString('title="Map of Freedom Park"', $html);
    $this->assertStringContainsString('<iframe', $html);
  }

}
