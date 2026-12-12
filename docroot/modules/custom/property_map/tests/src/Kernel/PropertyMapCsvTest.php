<?php

declare(strict_types=1);

namespace Drupal\Tests\property_map\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\Core\Site\Settings;
use Drupal\file\Entity\File;
use Drupal\KernelTests\KernelTestBase;
use Drupal\media\MediaInterface;
use Drupal\property_map\DirectoryCsv;
use Drupal\property_map\DirectoryData;
use Drupal\property_map\DirectoryRenderer;
use Drupal\property_map\Form\LocationRowsForm;
use Drupal\property_map\Geocoder;
use Drupal\Tests\media\Traits\MediaTypeCreationTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

/**
 * Locations from a CSV file (1.4.0).
 *
 * @group property_map
 */
#[Group('property_map')]
class PropertyMapCsvTest extends KernelTestBase {

  use MediaTypeCreationTrait;
  use UserCreationTrait;

  private const CSV = "\xEF\xBB\xBFCategory,Clinic name,Phone,Street address,City,State,Zip,Web address,Notes,Lat,Long\r\n"
    . "Medical,\"Amity, Harris\",704-208-4134,6010 East W.T. Harris Blvd.,Charlotte,NC,28215,www.amitymed.org,\"Two\nlines\",,\r\n"
    . "dental,Agape Dental,704-778-1204,\"7839 Idlewild Rd., Charlotte, NC 28212\",,,,https://www.agape.org/a,,35.1652,-80.7137\r\n"
    . ",,,,,,,,,,\r\n"
    . "Dental,Affordable Dentures,,2842 Boyer St.,Charlotte,NC,28208,,,,\r\n";

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    \Drupal::service('module_installer')->install(['property_map']);
    $this->container = \Drupal::getContainer();
    $type = $this->createMediaType('file', ['id' => 'document']);
    $type->getSource()->getSourceFieldDefinition($type)->setSetting('file_extensions', 'csv pdf')->save();
    $this->setUpCurrentUser([], ['view media', 'access content', 'administer media']);
  }

  /**
   * Columns in any order, joined addresses, line breaks and row numbers.
   */
  public function testParse(): void {
    $parsed = DirectoryCsv::parse(self::CSV);
    $this->assertTrue($parsed['matched']);
    $this->assertSame([2, 3, 5], $parsed['lines']);
    $this->assertSame([
      'name' => 'Amity, Harris',
      'address' => '6010 East W.T. Harris Blvd., Charlotte, NC 28215',
      'phone' => '704-208-4134',
      'category' => 'Medical',
      'description' => 'Two lines',
      'url' => 'https://www.amitymed.org',
      'latitude' => '',
      'longitude' => '',
    ], $parsed['rows'][0]);
    // Written and read again, nothing changes.
    $this->assertSame($parsed['rows'], DirectoryCsv::parse(DirectoryCsv::write($parsed['rows']))['rows']);
    $this->assertFalse(DirectoryCsv::parse("Title,Cost\nA,1")['matched']);
  }

  /**
   * Formulas are kept as text for Excel; phone numbers are left alone.
   */
  public function testFormulas(): void {
    $row = array_fill_keys(DirectoryCsv::WRITE_ORDER, '');
    $row = ['name' => '=HYPERLINK("x")', 'address' => '1 Main', 'phone' => '+1 704-555-0100', 'longitude' => '-80.8'] + $row;
    $csv = DirectoryCsv::write([$row]);
    $this->assertStringContainsString("'=HYPERLINK", $csv);
    $this->assertStringContainsString('"+1 704-555-0100"', $csv);
    $this->assertStringNotContainsString("'-80.8", $csv);
    $this->assertEquals($row, DirectoryCsv::parse($csv)['rows'][0]);
  }

  /**
   * Categories come from the file; capitals do not make a second one.
   */
  public function testCategoriesFromFile(): void {
    $data = DirectoryCsv::toData(DirectoryCsv::parse(self::CSV)['rows']);
    $this->assertSame("Medical\ndental", $data['categories']);
    $this->assertSame($data['locations'][1]['category'], $data['locations'][2]['category']);
    $this->assertCount(3, array_unique(array_column($data['locations'], 'id')));
  }

  /**
   * The file check names the rows to look at.
   */
  public function testCheck(): void {
    $this->assertSame([], DirectoryCsv::check(DirectoryCsv::parse(self::CSV)['rows']));
    $parsed = DirectoryCsv::parse("Name,Address,Category,Website,Lat,Long\nA & B,1 Main,X,javascript:x,91,0\nA & B,1 Main,X,,,\nC,,,,,\n,2 Main,X,,,\n");
    $issues = implode("\n", DirectoryCsv::check($parsed['rows'], $parsed['lines']));
    foreach ([
      'Row 2 (A & B): check the web address "javascript:x"',
      'Row 2 (A & B): check the latitude',
      'Row 3 (A & B) repeats row 2',
      'Row 4 (C) has no address',
      'Row 4 (C) has no category',
      'Row 5 has no name',
    ] as $message) {
      $this->assertStringContainsString($message, $issues);
    }
  }

  /**
   * The example file editors download can be read as it is.
   */
  public function testExampleFile(): void {
    $parsed = DirectoryCsv::parse((string) file_get_contents(dirname(__DIR__, 3) . '/assets/location-directory-example.csv'));
    $this->assertTrue($parsed['matched']);
    $this->assertCount(4, $parsed['rows']);
    $this->assertSame("Medical\nDental", DirectoryCsv::toData($parsed['rows'])['categories']);
    // Only the row that shows the required columns has something to note.
    $this->assertCount(1, DirectoryCsv::check($parsed['rows'], $parsed['lines']));
  }

  /**
   * Visitors see the file's locations; the block's own are not shown.
   */
  public function testRender(): void {
    $media = $this->csvMedia(self::CSV);
    $data = [
      'source' => 'file',
      'data_file' => $media->uuid(),
      'categories' => 'Own',
      'locations' => [['id' => 'own', 'name' => 'Own place', 'address' => '1 Own St']],
    ];
    $html = $this->directoryHtml($data);
    $this->assertSame(3, substr_count($html, 'class="property-map__card '));
    $this->assertStringContainsString('6010 East W.T. Harris Blvd., Charlotte, NC 28215', $html);
    $this->assertStringContainsString('>Medical</option>', $html);
    $this->assertStringNotContainsString('Own', $html);
    $this->assertStringContainsString('Own place', $this->directoryHtml(['source' => 'block'] + $data));
    // An unpublished file shows nothing to visitors.
    $media->setUnpublished()->save();
    $this->setUpCurrentUser([], ['view media', 'access content']);
    $this->assertStringNotContainsString('Amity', $this->directoryHtml($data));
  }

  /**
   * Saving the block keeps its own list, and looks up only missing pins.
   */
  public function testBlockSave(): void {
    $http = $this->fakeGoogle(5);
    $media = $this->csvMedia(self::CSV);
    $own = ['id' => \Drupal::service('uuid')->generate(), 'name' => 'Own place', 'address' => '1 Own St', 'category' => substr(hash('sha256', 'Own'), 0, 16)];
    $block = \Drupal::service('plugin.manager.block')->createInstance('property_map');
    $save = function () use ($block, $media, $own): array {
      $state = (new FormState())->setValue('data', [
        'source' => 'file',
        'data_file_pick' => ['target_id' => 'media:' . $media->id()],
        'categories' => 'Own',
        'locations' => [$own],
      ]);
      $block->blockSubmit([], $state);
      return $block->getConfiguration()['data'];
    };
    $data = $save();
    $this->assertSame('file', $data['source']);
    $this->assertSame($media->uuid(), $data['data_file']);
    $this->assertSame('Own place', $data['locations'][0]['name']);
    $this->assertArrayNotHasKey('data_file_pick', $data);
    // A color for each category in the file.
    $this->assertCount(2, $data['category_colors']);
    // Two of the three rows have no coordinates of their own.
    $this->assertSame(3, $http->count());
    $this->assertSame([], DirectoryCsv::missingPins(DirectoryCsv::read($media)['rows']));
    // Saving again makes no new paid request.
    $save();
    $this->assertSame(3, $http->count());
  }

  /**
   * Edit rows: a new file on a new revision, and no overwriting.
   */
  public function testEditRows(): void {
    $this->fakeGoogle(0);
    $media = $this->csvMedia(self::CSV);
    $old_file = DirectoryCsv::file($media);
    $old_revision = $media->getRevisionId();
    $rows = DirectoryCsv::read($media)['rows'];
    $rows[0]['phone'] = '704-555-0199';
    $rows[0]['latitude'] = $rows[2]['latitude'] = '35.2';
    $rows[0]['longitude'] = $rows[2]['longitude'] = '-80.8';

    $state = $this->submitRows($media, $rows, (string) $old_file->id());
    $this->assertSame([], $state->getErrors());
    $media = \Drupal::entityTypeManager()->getStorage('media')->loadUnchanged($media->id());
    $this->assertNotSame($old_revision, $media->getRevisionId());
    $this->assertSame('704-555-0199', DirectoryCsv::read($media)['rows'][0]['phone']);
    $this->assertFileExists($old_file->getFileUri());

    // The editor started from the earlier file.
    $this->assertNotEmpty($this->submitRows($media, $rows, (string) $old_file->id())->getErrors());
    // A name and an address are required.
    $rows[0]['address'] = '';
    $this->assertNotEmpty($this->submitRows($media, $rows, (string) DirectoryCsv::file($media)->id())->getErrors());
  }

  /**
   * Validates and submits the Edit rows form.
   */
  private function submitRows(MediaInterface $media, array $rows, string $base): FormState {
    $form_object = LocationRowsForm::create(\Drupal::getContainer());
    $state = new FormState();
    $state->setFormObject($form_object);
    $form = $form_object->buildForm([], $state, $media);
    $state->setUserInput(['base_file' => $base])
      ->setValue('rows_json', json_encode($rows))
      ->setValue('summary', 'test');
    $form_object->validateForm($form, $state);
    if (!$state->getErrors()) {
      $form_object->submitForm($form, $state);
    }
    return $state;
  }

  /**
   * A document media item holding this CSV text.
   */
  private function csvMedia(string $csv): MediaInterface {
    file_put_contents('public://clinics.csv', $csv);
    $file = File::create(['uri' => 'public://clinics.csv', 'filename' => 'clinics.csv', 'status' => 1]);
    $file->save();
    $type = \Drupal::entityTypeManager()->getStorage('media_type')->load('document');
    $media = \Drupal::entityTypeManager()->getStorage('media')->create([
      'bundle' => 'document',
      'name' => 'Clinics',
      $type->getSource()->getConfiguration()['source_field'] => $file->id(),
    ]);
    $media->save();
    return $media;
  }

  /**
   * Answers address lookups without Google.
   */
  private function fakeGoogle(int $answers): MockHandler {
    new Settings(['property_map_geocoding_key' => 'test'] + Settings::getAll());
    $body = json_encode(['status' => 'OK', 'results' => [['geometry' => ['location' => ['lat' => 35.2, 'lng' => -80.8]]]]]);
    $http = new MockHandler($answers ? array_fill(0, $answers, new Response(200, [], $body)) : []);
    \Drupal::getContainer()->set('property_map.geocoder', new Geocoder(\Drupal::database(), new Client(['handler' => HandlerStack::create($http)]), \Drupal::time()));
    return $http;
  }

  /**
   * Renders a directory.
   */
  private function directoryHtml(array $data): string {
    $request = Request::create('/map');
    $request->setSession(new Session(new MockArraySessionStorage()));
    \Drupal::requestStack()->push($request);
    $build = DirectoryRenderer::build(DirectoryData::normalize($data), 'kt-csv');
    $html = (string) \Drupal::service('renderer')->renderInIsolation($build);
    \Drupal::requestStack()->pop();
    return $html;
  }

}
