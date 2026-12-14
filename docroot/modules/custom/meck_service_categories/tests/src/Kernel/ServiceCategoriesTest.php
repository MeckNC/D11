<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_service_categories\Kernel;

use Drupal\Core\Config\FileStorage;
use Drupal\Core\Form\FormState;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\meck_service_categories\FacilityFields;
use Drupal\node\Entity\NodeType;
use Drupal\taxonomy\Entity\Vocabulary;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_service_categories\Form\ServiceCategoriesForm;
use Drupal\meck_service_categories\CategoryLists;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Www saves and publishes the lists; other sites read them and match terms.
 */
#[Group('meck_service_categories')]
#[RunTestsInSeparateProcesses]
class ServiceCategoriesTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'text',
    'filter',
    'taxonomy',
    'node',
    'meck_fontawesome',
    'meck_service_categories',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('taxonomy_term');
    $this->installConfig(['meck_service_categories']);
    // 1.0.2: the module no longer creates Meck Department (the sites use the
    // Department vocabulary). The shared Departments list still works when a
    // site has it, so these tests add it from a fixture.
    $this->assertNull(Vocabulary::load('meck_department'));
    $fixture = new FileStorage(dirname(__DIR__, 2) . '/fixtures/meck_department');
    Vocabulary::create($fixture->read('taxonomy.vocabulary.meck_department'))->save();
    FieldConfig::create($fixture->read('field.field.taxonomy_term.meck_department.field_meck_key'))->save();
  }

  /**
   * The lists service, rebuilt for the current settings.
   */
  protected function lists(): CategoryLists {
    return $this->container->get('meck_service_categories.lists');
  }

  /**
   * Terms of a vocabulary: key => [name, published, weight].
   */
  protected function terms(string $vid): array {
    $out = [];
    foreach ($this->container->get('entity_type.manager')->getStorage('taxonomy_term')->loadByProperties(['vid' => $vid]) as $term) {
      $out[$term->get('field_meck_key')->value] = [$term->label(), $term->isPublished(), (int) $term->getWeight()];
    }
    ksort($out);
    return $out;
  }

  /**
   * On www: starter lists, save, sync, feed.
   */
  public function testSource(): void {
    $this->setSetting('meck_fontawesome_role', 'source');
    $lists = $this->lists();
    $this->assertTrue($lists->isSource());
    $current = $lists->current();
    $this->assertSame('starter', $current['origin']);
    $this->assertSame('Seniors', $lists->options('audiences')['seniors']);

    $this->assertTrue($lists->save([
      'departments' => [
        ['key' => 'public-health', 'label' => 'Public Health', 'url' => 'https://health.mecknc.gov', 'hidden' => FALSE],
        ['key' => 'Bad Key', 'label' => 'Dropped'],
        ['key' => 'elections', 'label' => '<b>Board of Elections</b>', 'url' => 'javascript:alert(1)'],
      ],
      'categories' => [['key' => 'food-nutrition', 'label' => 'Food & nutrition']],
      'audiences' => [
        ['key' => 'seniors', 'label' => 'Seniors'],
        ['key' => 'veterans', 'label' => 'Veterans', 'hidden' => TRUE],
      ],
      'unknown' => [['key' => 'x', 'label' => 'X']],
    ]));
    $current = $lists->current();
    $this->assertSame('www', $current['origin']);
    $this->assertSame(['public-health', 'elections'], array_column($current['lists']['departments'], 'key'));
    $this->assertSame('Board of Elections', $current['lists']['departments'][1]['label']);
    $this->assertSame('', $current['lists']['departments'][1]['url']);
    $this->assertArrayNotHasKey('unknown', $current['lists']);
    $this->assertSame(['seniors' => 'Seniors'], $lists->options('audiences'));

    $sync = $this->container->get('meck_service_categories.sync');
    $this->assertSame(['created' => 5, 'updated' => 0, 'unpublished' => 0], $sync->sync($current['lists']));
    $this->assertSame([
      'seniors' => ['Seniors', TRUE, 0],
      'veterans' => ['Veterans', FALSE, 1],
    ], $this->terms('meck_audience'));
    // Running again changes nothing.
    $this->assertSame(['created' => 0, 'updated' => 0, 'unpublished' => 0], $sync->sync($current['lists']));

    // Rename, reorder, remove: the term keeps its key, a removed one is
    // unpublished, not deleted.
    $lists->save([
      'departments' => [
        ['key' => 'elections', 'label' => 'Elections'],
        ['key' => 'public-health', 'label' => 'Public Health'],
      ],
      'categories' => [],
      'audiences' => [['key' => 'veterans', 'label' => 'Veterans']],
    ]);
    $sync->sync($lists->current()['lists']);
    $this->assertSame([
      'elections' => ['Elections', TRUE, 0],
      'public-health' => ['Public Health', TRUE, 1],
    ], $this->terms('meck_department'));
    $this->assertSame(['food-nutrition' => ['Food & nutrition', FALSE, 0]], $this->terms('meck_service_category'));
    $this->assertSame(['seniors' => ['Seniors', FALSE, 0], 'veterans' => ['Veterans', TRUE, 0]], $this->terms('meck_audience'));

    $feed = $lists->feed();
    $this->assertSame(CategoryLists::FORMAT, $feed['format']);
    $this->assertSame($lists->current()['lists'], $feed['lists']);
  }

  /**
   * On another site: read-only, reads www's feed, keeps the last good copy.
   */
  public function testSubscriber(): void {
    $this->setSetting('meck_fontawesome_role', 'subscriber');
    $this->setSetting('meck_fontawesome_source_url', 'https://www.example.gov');
    $good = json_encode([
      'format' => CategoryLists::FORMAT,
      'updated' => 5,
      'lists' => [
        'departments' => [['key' => 'public-health', 'label' => 'Public Health', 'hidden' => FALSE, 'url' => '']],
        'categories' => [],
        'audiences' => [['key' => 'seniors', 'label' => 'Seniors', 'hidden' => FALSE, 'url' => '']],
      ],
    ]);
    $mock = new MockHandler([
      new Response(200, ['Content-Type' => 'application/json'], $good),
      new Response(500, ['Content-Type' => 'application/json'], '{}'),
      new Response(200, ['Content-Type' => 'application/json'], '{"format":"meck_service_categories/1","lists":{"departments":[{"key":"<x>","label":"y"}]}}'),
    ]);
    $this->container->set('http_client', new Client(['handler' => HandlerStack::create($mock)]));
    $this->container->set('meck_service_categories.lists', NULL);
    $lists = $this->lists();

    $this->assertFalse($lists->isSource());
    $this->assertSame('none', $lists->current()['origin']);
    $this->assertFalse($lists->save(['audiences' => [['key' => 'x', 'label' => 'X']]]));
    $this->assertNull($lists->feed());

    $this->assertTrue($lists->refresh());
    $this->assertSame('feed', $lists->current()['origin']);
    $this->assertSame(['seniors' => 'Seniors'], $lists->options('audiences'));
    $this->assertSame('https://www.example.gov/meck-service-categories.json', $lists->status()['url']);

    // A server error, then a bad list: both keep the last good copy.
    $this->assertFalse($lists->refresh());
    $this->assertFalse($lists->status()['ok']);
    $this->assertFalse($lists->refresh());
    $this->assertSame(['seniors' => 'Seniors'], $lists->options('audiences'));

    $this->container->get('meck_service_categories.sync')->sync($lists->current()['lists']);
    $this->assertSame(['public-health' => ['Public Health', TRUE, 0]], $this->terms('meck_department'));
  }

  /**
   * The www form: build, then add, hide and remove options.
   */
  public function testForm(): void {
    $this->setSetting('meck_fontawesome_role', 'source');
    $builder = $this->container->get('form_builder');
    $form = $builder->getForm(ServiceCategoriesForm::class);
    $this->assertArrayHasKey('submit', $form['actions']);
    // 11 starter audiences + 3 empty rows.
    $this->assertCount(14, array_filter(array_keys($form['lists']['audiences']['options']), 'is_int'));
    $this->lists()->save([
      'departments' => [],
      'categories' => [],
      'audiences' => [
        ['key' => 'seniors', 'label' => 'Seniors'],
        ['key' => 'veterans', 'label' => 'Veterans'],
        ['key' => 'youth-teens', 'label' => 'Youth & teens'],
      ],
    ]);

    $state = new FormState();
    $state->setValues([
      'lists' => [
        'departments' => [
          'options' => [
            [
              'label' => 'Public Health',
              'key' => 'public-health',
              'url' => 'https://health.mecknc.gov',
              'hidden' => 0,
              'weight' => 0,
            ],
          ],
        ],
        'categories' => ['options' => []],
        'audiences' => [
          'options' => [
            ['label' => 'Seniors', 'key' => ['value' => 'seniors'], 'hidden' => 0, 'remove' => 0, 'weight' => 2],
            ['label' => 'Veterans', 'key' => ['value' => 'veterans'], 'hidden' => 1, 'remove' => 0, 'weight' => 1],
            ['label' => 'Youth & teens', 'key' => ['value' => 'youth-teens'], 'remove' => 1, 'weight' => 3],
            ['label' => 'Café Owners', 'key' => '', 'hidden' => 0, 'weight' => 0],
          ],
        ],
      ],
      'op' => 'Save and share with every site',
    ]);
    $builder->submitForm(ServiceCategoriesForm::class, $state);
    $this->assertSame([], $state->getErrors());
    $current = $this->lists()->current();
    $this->assertSame(['cafe-owners', 'veterans', 'seniors'], array_column($current['lists']['audiences'], 'key'));
    $this->assertTrue($current['lists']['audiences'][1]['hidden']);
    $this->assertSame([], $current['lists']['categories']);
    $this->assertSame('Public Health', $this->terms('meck_department')['public-health'][0]);

    // Two rows with the same key are refused.
    $state = new FormState();
    $state->setValues([
      'lists' => [
        'departments' => ['options' => []],
        'categories' => [
          'options' => [
            ['label' => 'Food', 'key' => 'food', 'weight' => 0],
            ['label' => 'Food!', 'key' => 'food', 'weight' => 1],
          ],
        ],
        'audiences' => ['options' => []],
      ],
      'op' => 'Save and share with every site',
    ]);
    $builder->submitForm(ServiceCategoriesForm::class, $state);
    $this->assertNotEmpty($state->getErrors());
  }

  /**
   * A new Meck Service starts with this site's department.
   */
  public function testSiteDepartment(): void {
    $this->setSetting('meck_fontawesome_role', 'source');
    $this->installEntitySchema('node');
    NodeType::create(['type' => 'meck_service', 'name' => 'Meck Service'])->save();
    FieldStorageConfig::create([
      'field_name' => 'field_department',
      'entity_type' => 'node',
      'type' => 'entity_reference',
      'settings' => ['target_type' => 'taxonomy_term'],
    ])->save();
    FieldConfig::create([
      'field_name' => 'field_department',
      'entity_type' => 'node',
      'bundle' => 'meck_service',
      'settings' => [
        'handler' => 'default:taxonomy_term',
        'handler_settings' => ['target_bundles' => ['meck_department' => 'meck_department']],
      ],
    ])->save();
    $this->lists()->save([
      'departments' => [['key' => 'public-health', 'label' => 'Public Health']],
      'categories' => [],
      'audiences' => [],
    ]);
    $sync = $this->container->get('meck_service_categories.sync');
    $sync->sync($this->lists()->current()['lists']);
    $this->config('meck_service_categories.site')->set('department', 'public-health')->save();

    $nodes = $this->container->get('entity_type.manager')->getStorage('node');
    $node = $nodes->create(['type' => 'meck_service', 'title' => 'New']);
    $this->assertTrue($sync->usesSharedList($node, 'field_department', 'departments'));
    $this->assertFalse($sync->usesSharedList($node, 'field_department', 'audiences'));
    \Drupal::moduleHandler()->loadInclude('meck_service_categories', 'module');
    meck_service_categories_node_prepare_form($node, 'default', new FormState());
    $this->assertSame('Public Health', $node->get('field_department')->entity->label());
  }


  /**
   * 1.1.0: facility Amenities and Region, and an older www's feed.
   */
  public function testFacilityLists(): void {
    // Lists added after www saved its page start with their options.
    $this->setSetting('meck_fontawesome_role', 'source');
    \Drupal::state()->set(CategoryLists::STATE_SOURCE, ['lists' => ['categories' => [], 'audiences' => [], 'departments' => []], 'updated' => 1]);
    $current = $this->lists()->current();
    $this->assertSame('north', $current['lists']['regions'][0]['key']);
    $this->assertNotEmpty($current['lists']['amenities']);

    // A feed from a www without the new lists is still read.
    $old = ['format' => CategoryLists::FORMAT, 'updated' => 5, 'lists' => ['departments' => [], 'categories' => [['key' => 'a', 'label' => 'A']], 'audiences' => []]];
    $copy = CategoryLists::validateFeed($old);
    $this->assertNotNull($copy);
    $this->assertSame([], $copy['lists']['amenities']);
    // A required list missing still rejects the feed.
    unset($old['lists']['audiences']);
    $this->assertNull(CategoryLists::validateFeed($old));

    // The facility fields: shared amenities, plus Park amenities where the
    // site has them; Region from the shared list.
    NodeType::create(['type' => 'meck_facility', 'name' => 'Meck Facility'])->save();
    Vocabulary::create(['vid' => 'meck_park_amenity', 'name' => 'Park amenity'])->save();
    \Drupal\meck_service_categories\FacilityFields::ensure();
    $amenities = FieldConfig::loadByName('node', 'meck_facility', 'field_facility_amenities');
    $this->assertEquals(['meck_facility_amenity' => 'meck_facility_amenity', 'meck_park_amenity' => 'meck_park_amenity'], $amenities->getSetting('handler_settings')['target_bundles']);
    $this->assertSame(-1, FieldStorageConfig::loadByName('node', 'field_facility_amenities')->getCardinality());
    $region = FieldConfig::loadByName('node', 'meck_facility', 'field_facility_region');
    $this->assertEquals(['meck_region' => 'meck_region'], $region->getSetting('handler_settings')['target_bundles']);
    $form = \Drupal::service('entity_display.repository')->getFormDisplay('node', 'meck_facility', 'default');
    $this->assertSame('options_buttons', $form->getComponent('field_facility_amenities')['type']);
    $this->assertSame('Nothing to add.', \Drupal\meck_service_categories\FacilityFields::ensure(), 'Safe to run again.');

    // The terms follow the lists, by key.
    $this->container->get('meck_service_categories.sync')->sync($current['lists']);
    $this->assertSame(['Central', TRUE, 1], $this->terms('meck_region')['central']);
    $this->assertArrayHasKey('restrooms', $this->terms('meck_facility_amenity'));
  }


  /**
   * 1.2.0: Facility category is one dropdown per category, terms as a tree.
   */
  public function testCategoryDropdown(): void {
    $this->installEntitySchema('node');
    NodeType::create(['type' => 'meck_facility', 'name' => 'Meck Facility'])->save();
    Vocabulary::create(['vid' => 'facility_category', 'name' => 'Facility category'])->save();
    FieldStorageConfig::create(['field_name' => 'field_facility_category', 'entity_type' => 'node', 'type' => 'entity_reference', 'cardinality' => -1, 'settings' => ['target_type' => 'taxonomy_term']])->save();
    FieldConfig::create(['field_name' => 'field_facility_category', 'entity_type' => 'node', 'bundle' => 'meck_facility', 'label' => 'Category', 'settings' => ['handler' => 'default:taxonomy_term', 'handler_settings' => ['target_bundles' => ['facility_category' => 'facility_category']]]])->save();
    \Drupal::service('entity_display.repository')->getFormDisplay('node', 'meck_facility', 'default')->setComponent('field_facility_category', ['type' => 'entity_reference_autocomplete', 'weight' => 7])->save();
    $terms = $this->container->get('entity_type.manager')->getStorage('taxonomy_term');
    $parent = $terms->create(['vid' => 'facility_category', 'name' => 'Park and Rec']);
    $parent->save();
    $terms->create(['vid' => 'facility_category', 'name' => 'Dog Parks', 'parent' => $parent->id()])->save();
    $terms->create(['vid' => 'facility_category', 'name' => 'Pavilions', 'status' => 0])->save();

    $this->assertSame(['the Facility category dropdown'], \Drupal\meck_service_categories\FacilityFields::categoryDropdown());
    $this->assertSame([], \Drupal\meck_service_categories\FacilityFields::categoryDropdown(), 'Safe to run again.');
    $display = \Drupal::service('entity_display.repository')->getFormDisplay('node', 'meck_facility', 'default');
    $this->assertSame('meck_term_dropdown', $display->getComponent('field_facility_category')['type']);
    $this->assertSame(7, $display->getComponent('field_facility_category')['weight']);

    $node = $this->container->get('entity_type.manager')->getStorage('node')->create(['type' => 'meck_facility', 'title' => 'T']);
    $form = ['#parents' => []];
    $element = $display->getRenderer('field_facility_category')->form($node->get('field_facility_category'), $form, new FormState());
    $form['field_facility_category'] = $element;
    $select = $form['field_facility_category']['widget'][0]['target_id'];
    $this->assertSame('select', $select['#type']);
    $this->assertSame(['Park and Rec', '– Dog Parks'], array_values(array_map('strval', $select['#options'])), 'Children indented; unpublished left out.');
    $this->assertArrayHasKey('add_more', $form['field_facility_category']['widget']);
  }

  /**
   * 1.3.0: Parent location on Meck Facility, its widget and options.
   */
  public function testParentLocation(): void {
    $this->installEntitySchema('node');
    $this->installSchema('node', ['node_access']);
    $this->assertSame([], FacilityFields::parentField(), 'No Meck Facility: nothing.');
    NodeType::create(['type' => 'meck_facility', 'name' => 'Meck Facility'])->save();
    NodeType::create(['type' => 'meck_park', 'name' => 'Meck Park'])->save();
    $this->assertContains('field field_parent_location', FacilityFields::parentField());
    $this->assertSame([], FacilityFields::parentField(), 'Safe to run again.');
    $field = FieldConfig::loadByName('node', 'meck_facility', 'field_parent_location');
    $this->assertSame(['meck_facility' => 'meck_facility', 'meck_park' => 'meck_park'], $field->getSetting('handler_settings')['target_bundles'], 'Only the types this site has.');
    $display = \Drupal::service('entity_display.repository')->getFormDisplay('node', 'meck_facility', 'default');
    $this->assertSame('meck_parent_location', $display->getComponent('field_parent_location')['type']);

    $nodes = $this->container->get('entity_type.manager')->getStorage('node');
    $reedy = $nodes->create(['type' => 'meck_park', 'title' => 'Reedy Creek Park']);
    $reedy->save();
    $nodes->create(['type' => 'meck_park', 'title' => 'Freedom Park', 'status' => 0])->save();
    $dog = $nodes->create(['type' => 'meck_facility', 'title' => 'Barkingham Park']);
    $dog->save();
    $options = FacilityFields::parentOptions((int) $dog->id());
    $this->assertSame(['meck_park'], array_keys($options), 'The facility itself is left out, so no Facility type.');
    $this->assertSame(['Freedom Park (unpublished)', 'Reedy Creek Park'], array_values($options['meck_park']['pages']));

    // The widget: No by default; Yes + Park + Reedy Creek Park stores it.
    $form = ['#parents' => []];
    $form['field_parent_location'] = $display->getRenderer('field_parent_location')->form($dog->get('field_parent_location'), $form, new FormState());
    $widget = $form['field_parent_location']['widget'][0];
    $this->assertSame('no', $widget['has_parent']['#default_value']);
    $this->assertSame(['meck_park' => 'Park'], $widget['type']['#options']);
    $this->assertArrayHasKey('page_meck_park', $widget);
    $massage = $display->getRenderer('field_parent_location');
    $this->assertSame([['target_id' => (int) $reedy->id()]], $massage->massageFormValues([['has_parent' => 'yes', 'type' => 'meck_park', 'page_meck_park' => $reedy->id()]], [], new FormState()));
    $this->assertSame([], $massage->massageFormValues([['has_parent' => 'no', 'type' => 'meck_park', 'page_meck_park' => $reedy->id()]], [], new FormState()));

    $dog->set('field_parent_location', $reedy->id())->save();
    $form = ['#parents' => []];
    $form['field_parent_location'] = $display->getRenderer('field_parent_location')->form($dog->get('field_parent_location'), $form, new FormState());
    $widget = $form['field_parent_location']['widget'][0];
    $this->assertSame(['yes', 'meck_park', (int) $reedy->id()], [$widget['has_parent']['#default_value'], $widget['type']['#default_value'], $widget['page_meck_park']['#default_value']]);
  }

}
