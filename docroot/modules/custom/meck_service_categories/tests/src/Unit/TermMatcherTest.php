<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_service_categories\Unit;

use Drupal\meck_service_categories\CategoryLists;
use Drupal\meck_service_categories\Form\ServiceCategoriesForm;
use Drupal\meck_service_categories\TermMatcher;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;

/**
 * Suggested mappings from old terms to the shared lists.
 */
#[Group('meck_service_categories')]
#[CoversClass(TermMatcher::class)]
class TermMatcherTest extends UnitTestCase {

  /**
   * Departments: exact, cloned copies, short names, shared words.
   */
  public function testDepartments(): void {
    $departments = [
      'public-health' => 'Public Health',
      'community-support-services' => 'Community Support Services',
      'board-of-elections' => 'Board of Elections',
      'park-recreation' => 'Park & Recreation',
    ];
    $this->assertSame(['key' => 'public-health', 'confidence' => 'exact'], TermMatcher::suggest('departments', 'Public Health', $departments));
    $this->assertSame(['key' => 'public-health', 'confidence' => 'exact'], TermMatcher::suggest('departments', 'Public Health - Cloned', $departments));
    $this->assertSame(['key' => 'community-support-services', 'confidence' => 'alias'], TermMatcher::suggest('departments', 'CSS', $departments));
    $this->assertSame(['key' => 'park-recreation', 'confidence' => 'exact'], TermMatcher::suggest('departments', 'Park and Recreation', $departments));
    $this->assertSame(['key' => 'board-of-elections', 'confidence' => 'likely'], TermMatcher::suggest('departments', 'Elections Office', $departments));
    $this->assertSame(['key' => '', 'confidence' => 'none'], TermMatcher::suggest('departments', 'Zoning Board', $departments));
  }

  /**
   * Categories and audiences by keyword.
   */
  public function testKeywords(): void {
    $categories = CategoryLists::STARTER['categories'];
    $audiences = CategoryLists::STARTER['audiences'];
    $this->assertSame('environment-trash-recycling', TermMatcher::suggest('categories', 'Garbage Collection', $categories)['key']);
    $this->assertSame('health-wellness', TermMatcher::suggest('categories', 'Immunizations', $categories)['key']);
    $this->assertSame('keyword', TermMatcher::suggest('categories', 'Voter Registration', $categories)['confidence']);
    $this->assertSame('voting-elections', TermMatcher::suggest('categories', 'Voter Registration', $categories)['key']);
    $this->assertSame('seniors', TermMatcher::suggest('audiences', 'Older Adults', $audiences)['key']);
    $this->assertSame('veterans', TermMatcher::suggest('audiences', 'Veterans', $audiences)['key']);
    $this->assertSame('exact', TermMatcher::suggest('audiences', 'Veterans', $audiences)['confidence']);
  }

  /**
   * The "Add several at once" box.
   */
  public function testBulk(): void {
    $added = ServiceCategoriesForm::bulk("key,label,uses\npublic-health,Public Health,12\nBoard of Elections\n\nseniors,Seniors\nBoard of Elections", ['seniors']);
    $this->assertSame(['public-health', 'board-of-elections'], array_column($added, 'key'));
    $this->assertSame('Board of Elections', $added[1]['label']);
  }

}
