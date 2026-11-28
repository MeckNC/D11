<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_historic_property_cards\Kernel;

use Drupal\Core\Config\FileStorage;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\taxonomy\Entity\Term;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The Meck Historic Property fields in config/default install and work.
 *
 * @group meck_historic_property_cards
 */
#[RunTestsInSeparateProcesses]
final class HistoricPropertyFieldsTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system', 'user', 'node', 'field', 'text', 'filter', 'taxonomy', 'datetime', 'options',
  ];

  /**
   * The historic fields.
   */
  private const FIELDS = [
    'field_historic_area', 'field_historic_neighborhood', 'field_historic_property_type', 'field_designation_status',
    'field_designation_date', 'field_year_built', 'field_architect',
    'field_architectural_style', 'field_open_to_public',
  ];

  /**
   * Vocabularies, storages and fields install from the exported files.
   */
  public function testFieldsInstall(): void {
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('taxonomy_term');
    NodeType::create(['type' => 'meck_historic_property', 'name' => 'Meck Historic Property'])->save();
    $files = new FileStorage(DRUPAL_ROOT . '/../config/default');
    $etm = \Drupal::entityTypeManager();
    $names = [
      'taxonomy.vocabulary.meck_historic_area',
      'taxonomy.vocabulary.meck_historic_neighborhood',
      'taxonomy.vocabulary.meck_historic_property_type',
    ];
    foreach (self::FIELDS as $field) {
      $names[] = "field.storage.node.$field";
    }
    foreach (self::FIELDS as $field) {
      $names[] = "field.field.node.meck_historic_property.$field";
    }
    $cm = \Drupal::service('config.manager');
    foreach ($names as $name) {
      $data = $files->read($name);
      $this->assertIsArray($data, $name);
      $type = $cm->getEntityTypeIdByName($name);
      $etm->getStorage($type)->createFromStorageRecord($data)->save();
    }

    $area = Term::create(['vid' => 'meck_historic_area', 'name' => 'Plaza Midwood']);
    $area->save();
    $hood = Term::create(['vid' => 'meck_historic_neighborhood', 'name' => 'Fourth Ward']);
    $hood->save();
    $house = Term::create(['vid' => 'meck_historic_property_type', 'name' => 'House']);
    $house->save();
    $node = Node::create([
      'type' => 'meck_historic_property',
      'title' => 'Garinger High School',
      'field_historic_area' => $area->id(),
      'field_historic_neighborhood' => $hood->id(),
      'field_historic_property_type' => [$house->id()],
      'field_designation_status' => 'designated',
      'field_designation_date' => '1992-04-13',
      'field_year_built' => 'ca. 1890',
      'field_architect' => 'C. C. Hook',
      'field_architectural_style' => 'Collegiate Gothic',
      'field_open_to_public' => TRUE,
    ]);
    $this->assertCount(0, $node->validate());
    $node->save();
    $node = Node::load($node->id());
    $this->assertSame('Plaza Midwood', $node->get('field_historic_area')->entity->label());
    $this->assertSame('Fourth Ward', $node->get('field_historic_neighborhood')->entity->label());
    $this->assertSame('House', $node->get('field_historic_property_type')->entity->label());
    $this->assertSame('designated', $node->get('field_designation_status')->value);
    $this->assertSame('1992-04-13', $node->get('field_designation_date')->value);
    $this->assertSame('ca. 1890', $node->get('field_year_built')->value);
    $this->assertTrue((bool) $node->get('field_open_to_public')->value);

    // An unknown designation is refused.
    $node->set('field_designation_status', 'bogus');
    $this->assertGreaterThan(0, $node->validate()->count());
  }

}
