<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_park\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_park\ParkTerms;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Installing Meck Park adds the type, its own fields and the starting terms.
 */
#[Group('meck_park')]
#[RunTestsInSeparateProcesses]
class MeckParkInstallTest extends KernelTestBase {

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
  ];

  /**
   * The type, fields and terms.
   */
  public function testInstall(): void {
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('taxonomy_term');
    $this->container->get('module_installer')->install(['meck_park']);
    $etm = $this->container->get('entity_type.manager');
    $this->assertNotNull($etm->getStorage('node_type')->load('meck_park'));
    $fields = $this->container->get('entity_field.manager')->getFieldDefinitions('node', 'meck_park');
    $own = [
      'field_park_amenities', 'field_park_region', 'field_park_hours', 'field_park_tag',
      'field_park_alert', 'field_park_contacts', 'field_park_reserve',
    ];
    foreach ($own as $name) {
      $this->assertArrayHasKey($name, $fields, $name);
    }
    $terms = $etm->getStorage('taxonomy_term')->loadByProperties(['vid' => 'meck_park_amenity']);
    $this->assertCount(count(ParkTerms::AMENITIES), $terms);
    $dog = $etm->getStorage('taxonomy_term')->loadByProperties(['vid' => 'meck_park_amenity', 'name' => 'Dog Park']);
    $this->assertSame('dog', reset($dog)->get('field_meck_icon')->value);
    $this->assertCount(3, $etm->getStorage('taxonomy_term')->loadByProperties(['vid' => 'meck_park_region']));
    // Seeding again adds nothing.
    $this->assertSame(0, ParkTerms::seed($etm));

    $park = $etm->getStorage('node')->create([
      'type' => 'meck_park',
      'title' => 'Freedom Park',
      'field_park_amenities' => array_keys($terms),
      'field_park_reserve' => [['uri' => 'https://example.com/reserve', 'title' => 'Reserve a Pavilion']],
    ]);
    $park->save();
    $this->assertCount(count(ParkTerms::AMENITIES), $park->get('field_park_amenities'));
  }

}
