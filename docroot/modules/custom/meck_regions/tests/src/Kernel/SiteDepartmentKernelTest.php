<?php

namespace Drupal\Tests\meck_regions\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\Entity\Vocabulary;

/**
 * Tests "This site is" on the Meck regions settings.
 *
 * @group meck_regions
 */
final class SiteDepartmentKernelTest extends KernelTestBase {

  protected static $modules = ['system', 'user', 'text', 'filter', 'taxonomy', 'block', 'meck_colors', 'meck_regions'];

  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('taxonomy_term');
    $this->installConfig(['meck_regions']);
    Vocabulary::create(['vid' => 'department', 'name' => 'Department'])->save();
  }

  public function testRoleAndHeaderName(): void {
    $parks = Term::create(['vid' => 'department', 'name' => 'Park and Recreation']);
    $parks->save();
    Term::create(['vid' => 'department', 'name' => 'Animal Care'])->save();
    $departments = $this->container->get('meck_regions.site_department');
    $source = $this->container->get('meck_regions.county_source');

    $this->assertSame(['Animal Care', 'Park and Recreation'], array_values($departments->options()));
    $this->assertSame('department', $source->role());
    $this->assertNull($departments->current());

    $this->config('meck_regions.settings')->set('site_department', 'county')->save();
    $this->assertSame('county', $source->role());
    $this->assertNull($departments->current());

    $this->config('meck_regions.settings')->set('site_department', $parks->uuid())->save();
    $this->assertSame('department', $source->role());
    $this->assertSame('Park and Recreation', $departments->current()['name']);

    $this->assertSame('Mecklenburg County Government', $departments->countyTitle());
    $this->config('meck_regions.settings')->set('county_title', 'MeckNC.gov')->save();
    $this->assertSame('MeckNC.gov', $departments->countyTitle());

    // A term that has gone away falls back to the site name.
    $parks->delete();
    $this->assertNull($departments->current());
  }

}
