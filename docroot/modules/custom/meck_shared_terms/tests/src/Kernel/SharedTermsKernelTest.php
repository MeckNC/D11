<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_shared_terms\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\Entity\Vocabulary;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;

/**
 * County's feed, applied on a site that follows it; the lock.
 */
#[Group('meck_shared_terms')]
class SharedTermsKernelTest extends KernelTestBase {

  use UserCreationTrait;

  protected static $modules = ['system', 'user', 'field', 'text', 'filter', 'taxonomy', 'meck_fontawesome', 'meck_keys', 'meck_shared_terms'];

  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('taxonomy_term');
    $this->installConfig(['filter']);
    foreach (['department', 'service_type', 'program_type', 'age_group', 'news_category', 'events_category', 'facility_category'] as $vid) {
      Vocabulary::create(['vid' => $vid, 'name' => $vid])->save();
    }
  }

  public function testFeedAndApply(): void {
    $sync = $this->container->get('meck_shared_terms.sync');
    // County's terms, as its feed builds them.
    $luesa = Term::create(['vid' => 'department', 'name' => 'LUESA', 'weight' => 3]);
    $luesa->save();
    $storm = Term::create(['vid' => 'department', 'name' => 'Storm Water Services', 'parent' => [$luesa->id()]]);
    $storm->save();
    $feed = $sync->feed();
    $this->assertSame([$luesa->uuid()], $feed['vocabularies']['department'][$storm->uuid()]['parents']);
    $this->assertSame(64, strlen($feed['hash']));
    $items = $feed['vocabularies'];

    // A following site starts with an old copy of LUESA (same ID, old name)
    // and a local term that does not come from County.
    $luesa->delete();
    $storm->delete();
    Term::create(['vid' => 'department', 'name' => 'Land Use', 'uuid' => array_key_first(array_filter($items['department'], fn($i) => $i['name'] === 'LUESA'))])->save();
    Term::create(['vid' => 'department', 'name' => 'Local only'])->save();

    $counts = $sync->apply($items);
    $this->assertSame(['created' => 1, 'updated' => 1, 'unpublished' => 0, 'conflicts' => 0, 'adopted' => 0], $counts);
    $terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties(['vid' => 'department']);
    $by_name = [];
    foreach ($terms as $t) {
      $by_name[$t->label()] = $t;
    }
    $this->assertArrayHasKey('LUESA', $by_name);
    $this->assertSame((int) $by_name['LUESA']->id(), (int) $by_name['Storm Water Services']->get('parent')->target_id);
    $this->assertSame(3, (int) $by_name['LUESA']->getWeight());
    $this->assertArrayHasKey('Local only', $by_name);

    // Nothing changed: nothing saved.
    $this->assertSame(['created' => 0, 'updated' => 0, 'unpublished' => 0, 'conflicts' => 0, 'adopted' => 0], $sync->apply($items));

    // Gone on County: unpublished here, not deleted; local terms untouched.
    $storm_uuid = $by_name['Storm Water Services']->uuid();
    unset($items['department'][$storm_uuid]);
    $this->assertSame(1, $sync->apply($items)['unpublished']);
    $this->assertFalse(\Drupal::service('entity.repository')->loadEntityByUuid('taxonomy_term', $storm_uuid)->isPublished());
    $this->assertTrue($by_name['Local only']->isPublished());

    // A County term whose name is already used here by another ID: left alone.
    $items['department']['11111111-2222-3333-4444-555555555555'] = ['name' => 'Local only', 'parents' => [], 'weight' => 0, 'status' => TRUE];
    $this->assertSame(1, $sync->apply($items)['conflicts']);
    // Unpublished on County and never here: skipped, not a clash.
    $items['department']['11111111-2222-3333-4444-555555555555']['status'] = FALSE;
    $this->assertSame(['created' => 0, 'updated' => 0, 'unpublished' => 0, 'conflicts' => 0, 'adopted' => 0], $sync->apply($items));

    // News categories made here before: the same name takes County's ID and
    // keeps its term number (so tagged news keep their category).
    $local_cat = Term::create(['vid' => 'news_category', 'name' => 'Top stories']);
    $local_cat->save();
    $items['news_category'] = ['99999999-2222-3333-4444-555555555555' => ['name' => 'Top Stories', 'parents' => [], 'weight' => 2, 'status' => TRUE]];
    $result = $sync->apply($items);
    $this->assertSame(1, $result['adopted']);
    $this->assertSame(0, $result['created']);
    $adopted = Term::load($local_cat->id());
    $this->assertSame('99999999-2222-3333-4444-555555555555', $adopted->uuid());
    $this->assertSame('Top Stories', $adopted->label());
    $this->assertSame(2, (int) $adopted->getWeight());

    // On a following site the shared lists are read-only for everyone.
    $this->setUpCurrentUser([], ['administer taxonomy']);
    $this->assertFalse(\Drupal::entityTypeManager()->getAccessControlHandler('taxonomy_term')->createAccess('department'));
    $this->assertFalse($by_name['LUESA']->access('update'));
    Vocabulary::create(['vid' => 'tags', 'name' => 'Tags'])->save();
    $this->assertTrue(\Drupal::entityTypeManager()->getAccessControlHandler('taxonomy_term')->createAccess('tags'));
  }


  /**
   * 1.2.0: Facility Category follows County; local terms map by name or stay.
   */
  public function testFacilityCategory(): void {
    $sync = $this->container->get('meck_shared_terms.sync');
    $this->assertContains('facility_category', \Drupal\meck_shared_terms\SharedTerms::VOCABULARIES);
    // A site with its own list: one name County has, one it doesn't.
    $solid = Term::create(['vid' => 'facility_category', 'name' => 'solid waste']);
    $solid->save();
    $parks = Term::create(['vid' => 'facility_category', 'name' => 'Parks only']);
    $parks->save();
    $items = [
      'facility_category' => [
        'aaaaaaaa-2222-3333-4444-555555555555' => ['name' => 'Solid Waste', 'parents' => [], 'weight' => 0, 'status' => TRUE],
        'bbbbbbbb-2222-3333-4444-555555555555' => ['name' => 'Recycling Centers', 'parents' => [], 'weight' => 1, 'status' => TRUE],
      ],
    ];
    $result = $sync->apply($items);
    $this->assertSame(['created' => 1, 'updated' => 0, 'unpublished' => 0, 'conflicts' => 0, 'adopted' => 1], $result);
    // Same term number, County's ID and spelling: tagged facilities keep it.
    $mapped = Term::load($solid->id());
    $this->assertSame('aaaaaaaa-2222-3333-4444-555555555555', $mapped->uuid());
    $this->assertSame('Solid Waste', $mapped->label());
    // The one County doesn't have is kept and listed, not deleted.
    $this->assertNotNull(Term::load($parks->id()));
    $this->assertSame(['facility_category' => [(int) $parks->id() => 'Parks only']], $sync->localOnly());
    // Other lists are not reported this way.
    Term::create(['vid' => 'department', 'name' => 'Local department'])->save();
    $sync->apply($items);
    $this->assertArrayNotHasKey('department', $sync->localOnly());
    // Read-only here, like the other shared lists.
    $this->setUpCurrentUser([], ['administer taxonomy']);
    $this->assertFalse(\Drupal::entityTypeManager()->getAccessControlHandler('taxonomy_term')->createAccess('facility_category'));
    $this->assertFalse($mapped->access('update'));
    $this->assertFalse($mapped->access('delete'));
  }

}
