<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_event_page\Kernel;

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_event_page\EventDates;
use Drupal\meck_event_page\FieldSetup;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use PHPUnit\Framework\Attributes\Group;

/**
 * Meck Event page: fields, old-date copy, and the derived fields.
 */
#[Group('meck_event_page')]
class EventPageKernelTest extends KernelTestBase {

  protected static $modules = ['system', 'user', 'node', 'field', 'text', 'link', 'options', 'taxonomy', 'datetime', 'smart_date', 'filter', 'block', 'layout_discovery', 'layout_builder'];

  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('taxonomy_term');
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['node', 'filter']);
    NodeType::create(['type' => 'meck_event', 'name' => 'Meck Event'])->save();
    FieldStorageConfig::create(['field_name' => 'field_event_datetime', 'entity_type' => 'node', 'type' => 'smartdate', 'cardinality' => -1])->save();
    FieldConfig::create(['field_name' => 'field_event_datetime', 'entity_type' => 'node', 'bundle' => 'meck_event', 'label' => 'Event datetime'])->save();
    FieldStorageConfig::create(['field_name' => 'field_event_attendance', 'entity_type' => 'node', 'type' => 'list_string', 'settings' => ['allowed_values' => ['in_person' => 'In person', 'online' => 'Online', 'hybrid' => 'Hybrid']]])->save();
    FieldConfig::create(['field_name' => 'field_event_attendance', 'entity_type' => 'node', 'bundle' => 'meck_event', 'label' => 'Attendance'])->save();
  }

  public function testFieldsDerivedAndMigrate(): void {
    // An event made before the module, with the old date field only.
    $old = Node::create(['type' => 'meck_event', 'title' => 'Old meeting', 'field_event_datetime' => [['value' => 2000000000, 'end_value' => 2000005400, 'duration' => 90, 'timezone' => 'UTC']]]);
    $old->save();

    \Drupal::service('module_installer')->install(['meck_event_page']);
    foreach ([EventDates::DATES, EventDates::SERIES, EventDates::ONLINE, EventDates::INFO, EventDates::CONTACTS] as $name) {
      $this->assertNotNull(FieldConfig::loadByName('node', 'meck_event', $name), $name);
    }
    $this->assertSame('Meck Event already has the new fields.', FieldSetup::ensure());

    // The install copied the old date into Dates.
    $old = Node::load($old->id());
    $this->assertSame(2000000000, (int) $old->get(EventDates::DATES)->start);
    $this->assertSame(2000005400, (int) $old->get(EventDates::DATES)->end);

    // Dates with a place and an event Join Online link: Hybrid; the old date
    // field follows Dates, earliest first.
    $node = Node::create([
      'type' => 'meck_event',
      'title' => 'Commission meeting',
      EventDates::DATES => [
        ['start' => 2100000000, 'end' => 2100003600, 'place' => 'Library Room'],
        ['start' => 2050000000, 'place' => 'Library Room', 'note' => 'Earlier'],
      ],
      EventDates::ONLINE => ['uri' => 'https://example.org/join'],
    ]);
    $node->save();
    $this->assertSame('hybrid', $node->get('field_event_attendance')->value);
    $this->assertSame(2, $node->get('field_event_datetime')->count());
    $this->assertSame(2050000000, (int) $node->get('field_event_datetime')->value);
    $this->assertSame(2050003600, EventDates::next($node, 2000000000)['end']);

    // No place: Online. No link either: In person needs a place, so a place only.
    $node->set(EventDates::DATES, [['start' => 2100000000]]);
    $node->save();
    $this->assertSame('online', $node->get('field_event_attendance')->value);
    $node->set(EventDates::ONLINE, NULL);
    $node->set(EventDates::DATES, [['start' => 2100000000, 'address' => '9154 Sherrills Ford Rd.']]);
    $node->save();
    $this->assertSame('in_person', $node->get('field_event_attendance')->value);

    // Past dates are not upcoming; next() falls back to the last date.
    $this->assertSame([], EventDates::upcoming($node, 2200000000));
    $this->assertSame(2100000000, EventDates::next($node, 2200000000)['start']);
  }


  /**
   * 1.1.0: AP times, the banner, related cards and the .ics file.
   */
  public function testPageParts(): void {
    \Drupal::service('module_installer')->install(['meck_event_page']);
    $this->config('system.date')->set('timezone.default', 'America/New_York')->save();
    date_default_timezone_set('America/New_York');
    $t = static fn(string $s): int => (new \DateTime($s, new \DateTimeZone('America/New_York')))->getTimestamp();
    $this->assertSame('2 p.m.', \Drupal\meck_event_page\EventView::time($t('2030-04-04 14:00')));
    $this->assertSame('3:30 p.m.', \Drupal\meck_event_page\EventView::time($t('2030-04-04 15:30')));
    $this->assertSame('noon', \Drupal\meck_event_page\EventView::time($t('2030-04-04 12:00')));
    $this->assertSame('9 a.m. to noon', \Drupal\meck_event_page\EventView::times(['start' => $t('2030-04-04 09:00'), 'end' => $t('2030-04-04 12:00')]));

    $node = Node::create([
      'type' => 'meck_event',
      'title' => 'Air Quality Commission Meeting',
      'status' => 1,
      EventDates::DATES => [
        ['start' => $t('2030-04-04 14:00'), 'end' => $t('2030-04-04 15:30'), 'place' => 'Library Room', 'address' => "9154 Sherrills Ford Rd.\nTerrell, NC 28682", 'signup' => 'https://example.org/signup'],
        ['start' => $t('2030-05-02 14:00'), 'end' => $t('2030-05-02 15:30'), 'place' => 'Other Room'],
      ],
      EventDates::ONLINE => ['uri' => 'https://example.org/join'],
    ]);
    $node->save();
    $card = \Drupal\meck_event_page\EventView::card($node);
    $this->assertSame('hybrid', $card['type']);
    $this->assertSame('Multiple Locations', $card['place']);

    $banner = \Drupal::service('plugin.manager.block')->createInstance('meck_event_banner');
    $banner->setContextValue('entity', $node);
    $html = (string) \Drupal::service('renderer')->renderInIsolation($banner->build());
    $this->assertStringContainsString('Air Quality Commission Meeting</h1>', $html);
    $this->assertStringContainsString('Thursday, April 4, 2030', $html);
    $this->assertStringContainsString('<time datetime="2030-04-04">Thursday, April 4, 2030</time>', $html);
    $this->assertStringContainsString('2 to 3:30 p.m.', $html);
    $this->assertStringContainsString('href="https://example.org/signup"', $html);
    $this->assertStringContainsString('href="https://example.org/join"', $html);
    $this->assertStringContainsString('/meck-event/' . $node->id() . '/calendar/' . $t('2030-04-04 14:00'), $html);

    $future = \Drupal::service('plugin.manager.block')->createInstance('meck_event_future_dates');
    $future->setContextValue('entity', $node);
    $html = (string) \Drupal::service('renderer')->renderInIsolation($future->build());
    $this->assertStringContainsString('Thursday, May 2, 2030', $html);
    $this->assertStringNotContainsString('April 4', $html);

    $ics = (new \Drupal\meck_event_page\Controller\IcsController())->download($node, (string) $t('2030-04-04 14:00'));
    $body = (string) $ics->getContent();
    $this->assertStringContainsString('DTSTART:' . gmdate('Ymd\\THis\\Z', $t('2030-04-04 14:00')), $body);
    $this->assertStringContainsString('SUMMARY:Air Quality Commission Meeting', $body);
    $this->assertStringContainsString('LOCATION:Library Room\\, 9154 Sherrills Ford Rd.\\, Terrell\\, NC 28682', $body);
  }

}
