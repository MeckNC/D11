<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_service_locations\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\Core\Render\Element;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_service_locations\Plugin\Field\FieldFormatter\ServiceLocationListFormatter;
use Drupal\meck_service_locations\Plugin\Field\FieldWidget\ServiceLocationChecklistWidget;
use Drupal\node\Entity\NodeType;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The field, the checklist values and the "Where to go" list.
 */
#[Group('meck_service_locations')]
#[RunTestsInSeparateProcesses]
class ServiceLocationsTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'node', 'field', 'text', 'filter', 'block', 'taxonomy', 'link'];

  /**
   * Install, save locations, read them back, render the list.
   */
  public function testLocations(): void {
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installSchema('node', ['node_access']);
    $this->installEntitySchema('taxonomy_term');
    NodeType::create(['type' => 'meck_service', 'name' => 'Meck Service'])->save();
    $this->container->get('module_installer')->install(['meck_service_locations']);
    $this->assertNotNull($this->container->get('entity_type.manager')->getStorage('field_config')->load('node.meck_service.field_meck_locations'));
    $form = $this->container->get('entity_display.repository')->getFormDisplay('node', 'meck_service', 'default');
    $this->assertSame('meck_service_location_checklist', $form->getComponent('field_meck_locations')['type']);

    // 1.1.0: the shared Facilities vocabulary.
    $this->assertNotNull($this->container->get('entity_type.manager')->getStorage('taxonomy_vocabulary')->load('meck_facilities'));
    $terms = $this->container->get('entity_type.manager')->getStorage('taxonomy_term');
    $make = static fn(string $name, string $page, string $address) => $terms->create([
      'vid' => 'meck_facilities',
      'name' => $name,
      'field_facility_page' => [['uri' => $page]],
      'field_facility_address' => $address,
    ]);
    $freedom_term = $make('Freedom Park Center', 'https://www.mecknc.gov/facility/freedom-park-center', '1900 East Blvd, Charlotte, NC 28203');
    $freedom_term->save();
    $northwest_term = $make('Northwest Health Department', 'https://www.mecknc.gov/facility/northwest-health', '');
    $northwest_term->save();
    $hidden = $make('Closed Center', 'https://www.mecknc.gov/facility/closed', '');
    $hidden->setUnpublished()->save();
    $freedom = $freedom_term->uuid();
    $northwest = $northwest_term->uuid();
    $facilities = $this->container->get('meck_service_locations.facilities')->all();
    $this->assertSame([$freedom, $northwest], array_keys($facilities));
    $this->assertSame('https://www.mecknc.gov/facility/freedom-park-center', $facilities[$freedom]['url']);
    $this->assertSame('/facility/northwest-health', \Drupal\meck_service_locations\FacilityOptions::path('HTTP://Stage.example/facility/Northwest-Health/?x'));

    $items = ServiceLocationChecklistWidget::itemsFromValues([
      'online' => ['on' => 1, 'note' => '  By phone <b>only</b>  '],
      'facilities' => [
        'a' => ['on' => 0, 'key' => $freedom, 'title' => 'Freedom Park Center', 'url' => 'https://www.mecknc.gov/facility/freedom-park-center', 'note' => ''],
        'b' => [
          'on' => 1,
          'key' => $northwest,
          'title' => 'Northwest Health Department',
          'url' => 'https://www.mecknc.gov/facility/northwest-health',
          'note' => 'Tuesdays only',
        ],
      ],
    ]);
    $this->assertSame(['online', $northwest], array_column($items, 'key'));
    $this->assertSame('By phone only', $items[0]['note']);

    $node = $this->container->get('entity_type.manager')->getStorage('node')->create([
      'type' => 'meck_service',
      'title' => 'Immunizations',
      'field_meck_locations' => $items,
    ]);
    $node->save();
    $node = $this->container->get('entity_type.manager')->getStorage('node')->load($node->id());
    $this->assertCount(2, $node->get('field_meck_locations'));
    $this->assertSame('Tuesdays only', $node->get('field_meck_locations')[1]->note);

    $row = ServiceLocationListFormatter::row($freedom, 'Old name', '', '<script>x</script>', $facilities);
    $html = ServiceLocationListFormatter::markup($row);
    $this->assertStringContainsString('>Freedom Park Center</a>', $html);
    $this->assertStringContainsString('1900 East Blvd', $html);
    $this->assertStringContainsString('&lt;script&gt;', $html);
    $this->assertStringContainsString('google.com/maps/dir', $html);

    $build = $node->get('field_meck_locations')->view(['type' => 'meck_service_location_list']);
    $html = (string) $this->container->get('renderer')->renderInIsolation($build);
    $this->assertStringContainsString('Online', $html);
    $this->assertStringContainsString('Tuesdays only', $html);

    // The widget form element builds with saved values ticked first.
    $widget = $this->container->get('plugin.manager.field.widget')->getInstance([
      'field_definition' => $node->getFieldDefinition('field_meck_locations'),
      'form_mode' => 'default',
      'configuration' => ['type' => 'meck_service_location_checklist', 'settings' => []],
    ]);
    $form = [];
    $element = $widget->formElement($node->get('field_meck_locations'), 0, ['#title' => 'Where'], $form, new FormState());
    $this->assertTrue((bool) $element['online']['on']['#default_value']);
    $first = $element['facilities'][Element::children($element['facilities'])[0]];
    $this->assertSame($northwest, $first['key']['#value']);
  }

}
