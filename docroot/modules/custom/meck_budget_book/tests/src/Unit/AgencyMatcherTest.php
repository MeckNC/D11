<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_budget_book\Unit;

use Drupal\meck_budget_book\AgencyMatcher;
use PHPUnit\Framework\TestCase;

/**
 * Tests agency name matching between budget years.
 *
 * @group meck_budget_book
 * @coversDefaultClass \Drupal\meck_budget_book\AgencyMatcher
 */
final class AgencyMatcherTest extends TestCase {

  /**
   * An index like Store::agencyIndex().
   */
  private function index(): array {
    $a = fn($slug, $name, $years, $aliases = []) => [$slug => ['slug' => $slug, 'name' => $name, 'kind' => 'agency', 'names' => array_merge([$name], $aliases), 'years' => $years]];
    return $a('office-of-economic-development', 'Office of Economic Development', [2026, 2027])
      + $a('park-and-recreation', 'Park & Recreation', [2026, 2027])
      + $a('public-library', 'Public Library', [2026, 2027])
      + $a('public-health-department', 'Public Health Department', [2027])
      + $a('human-resources', 'Human Resources', [2027])
      + $a('board-of-elections', 'Board of Elections', [2027])
      + $a('board-of-county-commissioners', 'Board of County Commissioners', [2027])
      + $a('sheriffs-office', "Sheriff's Office", [2027])
      + $a('land-use-and-environmental-services', 'Land Use & Environmental Services', [2027], ['LUESA']);
  }

  /**
   * Word order and stopwords.
   */
  public function testWordOrder(): void {
    $this->assertSame(100, AgencyMatcher::score('Economic Development Office', 'Office of Economic Development'));
    $this->assertSame(100, AgencyMatcher::score('Office of the Sheriff', "Sheriff's Office"));
    $this->assertSame(['development', 'economic'], AgencyMatcher::tokens('Office of Economic Development'));
  }

  /**
   * Ampersand and "and", punctuation and case.
   */
  public function testAmpersand(): void {
    $this->assertSame(100, AgencyMatcher::score('Park and Recreation', 'Park & Recreation'));
    $this->assertSame(100, AgencyMatcher::score('PARKS & RECREATION', 'Park and Recreation'));
    $this->assertSame(100, AgencyMatcher::score('Child, Family, & Adult Services', 'Child Family and Adult Services'));
    $this->assertSame(AgencyMatcher::key('Park and Recreation'), AgencyMatcher::key('Park & Recreation'));
  }

  /**
   * Small misspellings and shortened words.
   */
  public function testTypos(): void {
    $this->assertGreaterThanOrEqual(AgencyMatcher::STRONG, AgencyMatcher::score('Pubic Library', 'Public Library'));
    $this->assertGreaterThanOrEqual(AgencyMatcher::STRONG, AgencyMatcher::score('Land Use and Enviromental Services', 'Land Use & Environmental Services'));
    $this->assertGreaterThanOrEqual(AgencyMatcher::THRESHOLD, AgencyMatcher::score('Office of Tax Admin', 'Office of Tax Administration'));
  }

  /**
   * Clear non-matches stay under the threshold.
   */
  public function testNonMatches(): void {
    foreach ([
      ['Human Services', 'Human Resources'],
      ['Public Health', 'Public Library'],
      ['Board of Elections', 'Board of County Commissioners'],
      ['Office of Space Exploration', 'Office of Economic Development'],
      ['Criminal Justice Services', 'Community Support Services'],
      ['Medical Examiner', 'Emergency Medical Services'],
    ] as [$a, $b]) {
      $this->assertLessThan(AgencyMatcher::THRESHOLD, AgencyMatcher::score($a, $b), "$a vs $b");
    }
  }

  /**
   * The plan: exact links silently, fuzzy asks, unknown has no suggestion.
   */
  public function testPlan(): void {
    $plan = AgencyMatcher::plan([
      'Park and Recreation',
      'LUESA',
      'Economic Development Office',
      'Parks & Recreation',
      'Pubic Library',
      'Office of Space Exploration',
    ], $this->index());
    $this->assertSame(['exact', 'park-and-recreation'], [$plan[0]['status'], $plan[0]['slug']]);
    $this->assertSame(['exact', 'land-use-and-environmental-services'], [$plan[1]['status'], $plan[1]['slug']]);
    // Same words in another order are still only a suggestion, never exact.
    $this->assertSame('fuzzy', $plan[2]['status']);
    $this->assertNull($plan[2]['slug']);
    $this->assertSame('office-of-economic-development', $plan[2]['suggestions'][0]['slug']);
    $this->assertSame(100, $plan[2]['suggestions'][0]['score']);
    $this->assertSame([2026, 2027], $plan[2]['suggestions'][0]['years']);
    $this->assertSame('fuzzy', $plan[3]['status']);
    $this->assertSame('park-and-recreation', $plan[3]['suggestions'][0]['slug']);
    $this->assertSame('public-library', $plan[4]['suggestions'][0]['slug']);
    $this->assertSame(['none', []], [$plan[5]['status'], $plan[5]['suggestions']]);
  }

  /**
   * Suggestions: best first, capped, and matched through former names.
   */
  public function testSuggestions(): void {
    $s = AgencyMatcher::suggest('Public Library Department', $this->index());
    $this->assertLessThanOrEqual(AgencyMatcher::LIMIT, count($s));
    $this->assertSame('public-library', $s[0]['slug']);
    $scores = array_column($s, 'score');
    $sorted = $scores;
    rsort($sorted);
    $this->assertSame($sorted, $scores);
    $s = AgencyMatcher::suggest('LUESA Dept', $this->index());
    $this->assertSame('land-use-and-environmental-services', $s[0]['slug']);
    $this->assertSame('LUESA', $s[0]['via']);
  }

}
