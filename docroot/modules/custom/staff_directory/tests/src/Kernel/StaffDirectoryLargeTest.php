<?php

declare(strict_types=1);

namespace Drupal\Tests\staff_directory\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\KernelTests\KernelTestBase;
use Drupal\staff_directory\Element\StaffDirectoryBuilder;
use Drupal\staff_directory\StaffDirectoryData;
use Drupal\staff_directory\StaffDirectoryRenderer;
use Drupal\staff_directory\StaffDirectorySpec;
use PHPUnit\Framework\Attributes\Group;

/**
 * 1.6.0: one block holds up to 500 people (Mike, Dec. 7, 2026).
 *
 * Paste import in add and replace modes, compressed saving that fits
 * Layout Builder's 64 KB section column, a paged edit form that keeps every
 * person, and one photo query per block.
 *
 * @group staff_directory
 */
#[Group('staff_directory')]
class StaffDirectoryLargeTest extends KernelTestBase {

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
    \Drupal::service('module_installer')->install(['staff_directory']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * Tab-separated rows like a paste from Excel.
   */
  protected function paste(int $n, int $offset = 0): string {
    $lines = ["First name\tLast name\tJob title\tDivision\tPhone\tEmail"];
    for ($i = 1 + $offset; $i <= $n + $offset; $i++) {
      $lines[] = "Person$i\tLastname$i\tCode Enforcement Inspector Senior $i\tDivision " . ($i % 9) . "\t7043361" . sprintf('%03d', $i % 1000) . "\tperson$i.lastname@mecklenburgcountync.gov";
    }
    return implode("\n", $lines);
  }

  /**
   * 300 pasted people in add and replace modes; the cap is 500.
   */
  public function testImportAndCap(): void {
    $this->assertSame(500, StaffDirectorySpec::definition()['lists']['people']['max']);
    $section = StaffDirectoryData::normalize(['bulk' => $this->paste(300), 'bulk_headings' => TRUE, 'bulk_mode' => 'replace'], TRUE);
    $result = StaffDirectorySpec::importRows($section);
    $this->assertSame(300, $result['added']);
    $this->assertSame(0, $result['over']);

    $section = StaffDirectoryData::normalize(['people' => $result['items'], 'bulk' => $this->paste(250, 300), 'bulk_headings' => TRUE, 'bulk_mode' => 'add'], TRUE);
    $result = StaffDirectorySpec::importRows($section);
    $this->assertSame(200, $result['added']);
    $this->assertSame(50, $result['over']);
    $this->assertCount(500, $result['items']);
    $this->assertStringContainsString('up to 500 people', StaffDirectorySpec::importMessage($result));
  }

  /**
   * 500 people save compressed under 64 KB and come back unchanged.
   */
  public function testPackedStorage(): void {
    $section = StaffDirectoryData::normalize(['bulk' => $this->paste(500), 'bulk_headings' => TRUE, 'bulk_mode' => 'replace'], TRUE);
    $people = StaffDirectorySpec::importRows($section)['items'];
    $this->assertCount(500, $people);
    $data = StaffDirectoryData::normalize(['people' => $people, 'heading' => 'Staff']);
    $packed = StaffDirectoryData::pack($data);
    $this->assertSame([], $packed['people']);
    $this->assertNotEmpty($packed['people_z']);
    $this->assertLessThan(65535, strlen(serialize(['data' => $packed])));
    $this->assertSame($data, StaffDirectoryData::normalize($packed));
    // A short list is saved as before.
    $small = StaffDirectoryData::normalize(['people' => array_slice($people, 0, 3)]);
    $this->assertArrayNotHasKey('people_z', StaffDirectoryData::pack($small));
    $this->assertSame([], StaffDirectoryData::unpackPeople('not packed'));
  }

  /**
   * The paged edit form merges the shown page into the full list.
   */
  public function testPagedValue(): void {
    $section = StaffDirectoryData::normalize(['bulk' => $this->paste(300), 'bulk_headings' => TRUE, 'bulk_mode' => 'replace'], TRUE);
    $people = StaffDirectorySpec::importRows($section)['items'];
    $form_state = new FormState();
    $form_state->set(['staff_directory', 'settings][data'], [
      'section' => StaffDirectoryData::normalize(['people' => $people], TRUE),
      'paged' => TRUE,
    ]);
    $element = ['#parents' => ['settings', 'data']];
    // Page 3 (people 51 to 75) was shown and person 60 renamed.
    $input = ['people' => ['items' => [59 => ['first' => 'Renamed'] + $people[59]]]];
    $value = StaffDirectoryBuilder::valueCallback($element, $input, $form_state);
    $this->assertCount(300, $value['people']['items']);
    $this->assertSame('Renamed', $value['people']['items'][59]['first']);
    $this->assertSame($people[299]['last'], $value['people']['items'][299]['last']);
    $this->assertCount(300, StaffDirectoryData::normalize($value)['people']);
  }

  /**
   * 300 people render, grouped by division, in list markup.
   */
  public function testRender(): void {
    $section = StaffDirectoryData::normalize(['bulk' => $this->paste(300), 'bulk_headings' => TRUE, 'bulk_mode' => 'replace'], TRUE);
    $people = StaffDirectorySpec::importRows($section)['items'];
    $data = StaffDirectoryData::normalize(['people' => $people, 'heading' => 'Staff']);
    $build = StaffDirectoryRenderer::build($data, 'test');
    $html = (string) $this->container->get('renderer')->renderInIsolation($build);
    $this->assertGreaterThanOrEqual(300, substr_count($html, 'Lastname'));
    $this->assertStringContainsString('<ul', $html);
  }

}
