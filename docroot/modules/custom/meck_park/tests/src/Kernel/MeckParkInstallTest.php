<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_park\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_park\Form\ParkContactForm;
use Drupal\meck_park\ParkContact;
use Drupal\meck_park\ParkDisplay;
use Drupal\meck_park\ParkTerms;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Installing Meck Park adds the type, its own fields and the starting terms.
 */
#[Group('meck_park')]
#[RunTestsInSeparateProcesses]
class MeckParkInstallTest extends KernelTestBase {

  use \Drupal\Tests\user\Traits\UserCreationTrait;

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
      'field_park_alert', 'field_park_reserve',
    ];
    foreach ($own as $name) {
      $this->assertArrayHasKey($name, $fields, $name);
    }
    $terms = $etm->getStorage('taxonomy_term')->loadByProperties(['vid' => 'meck_park_amenity']);
    $this->assertCount(count(ParkTerms::AMENITIES), $terms);
    $dog = $etm->getStorage('taxonomy_term')->loadByProperties(['vid' => 'meck_park_amenity', 'name' => 'Dog Park']);
    $this->assertSame('solid:dog', reset($dog)->get('field_meck_icon')->value);
    $this->assertCount(3, $etm->getStorage('taxonomy_term')->loadByProperties(['vid' => 'meck_park_region']));
    $this->assertCount(count(ParkTerms::TYPES), $etm->getStorage('taxonomy_term')->loadByProperties(['vid' => 'meck_park_type']));
    $this->assertArrayHasKey('field_park_type', $fields);
    // Seeding again adds nothing.
    $this->assertSame(0, ParkTerms::seed($etm));

    // County icons (1.0.1): new terms get them; the update moves a term
    // still on the old icon and keeps one an editor changed.
    $by_name = fn(string $name) => current($etm->getStorage('taxonomy_term')->loadByProperties([
      'vid' => 'meck_park_amenity',
      'name' => $name,
    ]));
    $this->assertSame('solid:playground', $by_name('Playground')->get('field_meck_icon')->value);
    $by_name('Playground')->set('field_meck_icon', 'regular:child-reaching')->save();
    $by_name('Gazebo')->set('field_meck_icon', 'solid:tree')->save();
    \Drupal::moduleHandler()->loadInclude('meck_park', 'install');
    $this->assertStringContainsString('Playground', meck_park_update_10002());
    $this->assertSame('regular:playground', $by_name('Playground')->get('field_meck_icon')->value);
    $this->assertSame('solid:tree', $by_name('Gazebo')->get('field_meck_icon')->value);

    $park = $etm->getStorage('node')->create([
      'type' => 'meck_park',
      'title' => 'Freedom Park',
      'field_park_amenities' => array_keys($terms),
      'field_park_reserve' => [['uri' => 'https://example.com/reserve', 'title' => 'Reserve a Pavilion']],
    ]);
    $park->save();
    $this->assertCount(count(ParkTerms::AMENITIES), $park->get('field_park_amenities'));
  }

  /**
   * The amenity form uses the Font Awesome picker and saves "style:name".
   */
  public function testIconPicker(): void {
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('taxonomy_term');
    $this->container->get('module_installer')->install(['meck_fontawesome', 'meck_park']);
    $this->assertSame(['regular', 'dog'], ParkTerms::splitIcon('Regular:Dog'));
    $this->assertSame(['solid', 'dog'], ParkTerms::splitIcon('dog'));
    $this->assertSame('', ParkTerms::joinIcon('', 'solid'));
    $this->assertSame('solid:tree', ParkTerms::joinIcon('tree', ''));

    $terms = $this->container->get('entity_type.manager')->getStorage('taxonomy_term');
    $dog = $terms->loadByProperties(['vid' => 'meck_park_amenity', 'name' => 'Dog Park']);
    $dog = reset($dog);
    $form = $this->container->get('entity.form_builder')->getForm($dog);
    $this->assertSame('meck_fa_icon_picker', $form['meck_icon']['#type']);
    $this->assertSame(['icon' => 'dog', 'style' => 'solid'], $form['meck_icon']['#default_value']);
    $this->assertContains('meck_park_amenity_icon_builder', $form['#entity_builders']);

    $state = new FormState();
    $state->setValue('meck_icon', ['icon' => 'paw', 'style' => 'regular']);
    $form_array = [];
    meck_park_amenity_icon_builder('taxonomy_term', $dog, $form_array, $state);
    $this->assertSame('regular:paw', $dog->get('field_meck_icon')->value);
  }

  /**
   * The shared Contact Us section: defaults, cleaning, form and block.
   */
  public function testContact(): void {
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('taxonomy_term');
    $this->container->get('module_installer')->install(['meck_park']);
    $contact = $this->container->get('meck_park.contact');
    $this->assertSame('Contact Us', $contact->get()['heading']);
    $this->assertSame('General Inquiries or Concerns', $contact->get()['entries'][0]['title']);
    $this->assertSame('tel:9803141000', ParkContact::tel('(980) 314-1000'));
    $this->assertSame('', ParkContact::tel('911'));

    $empty = ['title' => '', 'text' => '', 'phone' => '', 'link_label' => '', 'link_url' => ''];
    $state = new FormState();
    $state->setValues([
      'heading' => 'Questions?',
      'entries' => [
        ['title' => 'Parks office <b>main</b>', 'phone' => '980-314-1000'] + $empty,
        $empty,
        ['title' => 'Bad link', 'link_label' => 'Go', 'link_url' => 'javascript:alert(1)'] + $empty,
      ],
    ]);
    $this->container->get('form_builder')->submitForm(ParkContactForm::class, $state);
    $this->assertNotEmpty($state->getErrors());

    $state = new FormState();
    $state->setValues([
      'heading' => 'Questions?',
      'entries' => [
        ['title' => 'Parks office <b>main</b>', 'phone' => '980-314-1000'] + $empty,
        $empty,
        ['title' => 'Maintenance', 'link_label' => 'Request', 'link_url' => '/service-request'] + $empty,
        ...array_fill(0, 3, $empty),
      ],
    ]);
    $this->container->get('form_builder')->submitForm(ParkContactForm::class, $state);
    $this->assertSame([], $state->getErrors());
    $saved = $contact->get();
    $this->assertSame('Questions?', $saved['heading']);
    $this->assertSame(['Parks office main', 'Maintenance'], array_column($saved['entries'], 'title'));

    $block = $this->container->get('plugin.manager.block')->createInstance('meck_park_contact', []);
    $build = $block->build();
    $html = (string) $this->container->get('renderer')->renderInIsolation($build);
    $this->assertStringContainsString('href="tel:9803141000"', $html);
    $this->assertStringContainsString('href="/service-request"', $html);
    $this->assertContains(ParkContact::CACHE_TAG, $build['#cache']['tags']);
    $this->assertStringContainsString('<h2 class="mpc__heading mpc__heading--2" id="mpc-heading">Questions?</h2>', $html);
    $this->assertStringContainsString('<h3 class="mpc__title">Parks office main</h3>', $html);

    // 1.4.0: the heading level and style are separate choices.
    $block = $this->container->get('plugin.manager.block')->createInstance('meck_park_contact', ['heading_level' => '3', 'heading_display' => '5']);
    $build = $block->build();
    $html = (string) $this->container->get('renderer')->renderInIsolation($build);
    $this->assertStringContainsString('<h3 class="mpc__heading mpc__heading--5" id="mpc-heading">Questions?</h3>', $html);
    $this->assertStringContainsString('<h4 class="mpc__title">Parks office main</h4>', $html);
  }

  /**
   * Without the Park Details layout, parks get a plain page with contact.
   *
   * (No Layout Builder here, so the layout cannot be installed.)
   */
  public function testPlainDisplay(): void {
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('taxonomy_term');
    $this->installConfig(['system', 'filter', 'node']);
    $installer = $this->container->get('module_installer');
    $installer->install(['meck_park']);
    // Meck Park turns Meck Property Page on with it.
    $this->assertTrue($this->container->get('module_handler')->moduleExists('meck_property_page'));

    $service = $this->container->get('meck_park.display');
    $display = $service->display();
    $this->assertNotNull($display);
    $this->assertFalse(ParkDisplay::usesLayout($display));
    $this->assertSame('above', $display->getComponent('field_park_hours')['label']);
    $this->assertNotNull($display->getComponent('field_park_amenities'));
    $this->assertLessThan(
      $display->getComponent('field_park_hours')['weight'],
      $display->getComponent('field_park_tag')['weight'],
    );

    // Running it again changes nothing that matters; no layout to swap in.
    $service->ensurePlain();
    $this->assertFalse($service->applyParkLayout());
    $this->assertFalse(ParkDisplay::usesLayout($service->display()));

    $park = $this->container->get('entity_type.manager')->getStorage('node')->create([
      'type' => 'meck_park',
      'title' => 'Freedom Park',
      'field_park_hours' => '6 a.m. to 11 p.m.',
    ]);
    $park->save();
    $build = $this->container->get('entity_type.manager')->getViewBuilder('node')->view($park, 'full');
    $html = (string) $this->container->get('renderer')->renderInIsolation($build);
    $this->assertStringContainsString('6 a.m. to 11 p.m.', $html);
    $this->assertStringContainsString('Contact Us', $html);
  }

  /**
   * 1.3.0: Park amenities can be managed on Parks only.
   */
  public function testParkAmenitiesOnParksOnly(): void {
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('taxonomy_term');
    $this->container->get('module_installer')->install(['meck_park']);
    $this->assertSame('parkandrec', \Drupal\meck_park\ParksSite::keyForHost('parks-mecklenburgmeostage.prod.acquia-sites.com'));
    $this->assertSame('parkandrec', \Drupal\meck_park\ParksSite::keyForHost('parkandrec.mecknc.gov'));
    $this->assertSame('www', \Drupal\meck_park\ParksSite::keyForHost('county-mecklenburgmeostage.prod.acquia-sites.com'));
    $admin = $this->createUser([], NULL, TRUE);
    $vocabulary = \Drupal\taxonomy\Entity\Vocabulary::load('meck_park_amenity');
    $term = \Drupal\taxonomy\Entity\Term::create(['vid' => 'meck_park_amenity', 'name' => 'Dog park']);
    $term->save();
    $handler = $this->container->get('entity_type.manager')->getAccessControlHandler('taxonomy_term');

    foreach ([FALSE, TRUE] as $parks) {
      $this->setSetting('meck_park_parks_site', $parks);
      $this->container->get('entity_type.manager')->getAccessControlHandler('taxonomy_vocabulary')->resetCache();
      $handler->resetCache();
      $this->assertSame($parks, $vocabulary->access('access taxonomy overview', $admin), 'Term list.');
      $this->assertSame($parks, $term->access('update', $admin), 'Edit a term.');
      $this->assertSame($parks, $handler->createAccess('meck_park_amenity', $admin), 'Add a term.');
      $this->assertTrue($term->access('view', $admin), 'Terms still show.');
    }
  }

}
