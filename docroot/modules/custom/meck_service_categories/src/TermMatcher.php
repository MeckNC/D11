<?php

declare(strict_types=1);

namespace Drupal\meck_service_categories;

/**
 * Suggests which shared option an old term should become.
 *
 * For the mapping spreadsheet: every old Department, Service type and User
 * type term in use gets a suggested key with a confidence, so reviewers
 * mostly confirm rather than type. Matching, best first:
 * 1. same label (ignoring case, "&"/"and", punctuation): exact;
 * 2. a known alias or keyword ("CSS" => Community Support Services,
 *    "elderly" => Seniors, "garbage" => Environment, trash & recycling);
 * 3. most shared words between the labels: likely;
 * otherwise none (the reviewer decides).
 */
final class TermMatcher {

  /**
   * Keywords per category key: a term containing one of them maps there.
   */
  public const CATEGORY_WORDS = [
    'health-wellness' => ['health', 'clinic', 'immuniz', 'vaccin', 'dental', 'medical', 'wellness', 'std', 'hiv', 'tb'],
    'mental-health-substance-use' => ['mental', 'substance', 'addiction', 'behavioral', 'opioid', 'overdose'],
    'housing-homelessness' => ['housing', 'homeless', 'shelter', 'rent', 'eviction', 'home repair'],
    'food-nutrition' => ['food', 'nutrition', 'wic', 'snap', 'meal'],
    'jobs-financial-help' => [
      'job', 'employ', 'career', 'financial', 'assistance', 'benefit', 'work first', 'workforce',
    ],
    'taxes-property' => ['tax', 'assessor', 'property value', 'revaluation', 'appraisal'],
    'courts-legal-justice' => ['court', 'legal', 'justice', 'jail', 'detention', 'reentry', 'sheriff', 'criminal'],
    'voting-elections' => ['vote', 'voting', 'voter', 'election', 'ballot'],
    'records-permits-licenses' => ['record', 'permit', 'license', 'deed', 'certificate', 'inspection'],
    'environment-trash-recycling' => [
      'trash', 'garbage', 'recycl', 'waste', 'landfill', 'air quality', 'water quality', 'storm', 'environment',
    ],
    'animals-pets' => ['animal', 'pet', 'dog', 'cat', 'adopt'],
    'safety-emergencies' => ['safety', 'emergency', 'fire', 'disaster', 'preparedness', 'ems', '911'],
    'children-family-support' => ['child', 'family', 'families', 'foster', 'youth', 'parent', 'baby', 'adoption'],
    'senior-adult-services' => ['senior', 'aging', 'adult service', 'elder', 'older adult'],
    'community-volunteering' => ['volunteer', 'community', 'library', 'park', 'recreation', 'event'],
  ];

  /**
   * Keywords per audience key.
   */
  public const AUDIENCE_WORDS = [
    'residents' => ['resident', 'everyone', 'public', 'citizen', 'general'],
    'seniors' => ['senior', 'elder', 'older', 'aging', 'retire'],
    'veterans' => ['veteran', 'military'],
    'families-children' => ['family', 'families', 'child', 'parent', 'kid'],
    'youth-teens' => ['youth', 'teen', 'student', 'young'],
    'people-with-disabilities' => ['disab', 'accessib', 'ada'],
    'businesses' => ['business', 'employer', 'vendor', 'contractor', 'developer'],
    'property-owners' => ['property owner', 'homeowner', 'landlord', 'owner'],
    'job-seekers' => ['job seeker', 'applicant', 'unemploy'],
    'immigrants-new-residents' => ['immigrant', 'refugee', 'newcomer', 'new resident', 'limited english'],
    'nonprofits-partners' => ['nonprofit', 'non-profit', 'partner', 'agency', 'organization'],
  ];

  /**
   * Department short names and old names => department label words.
   */
  public const DEPARTMENT_ALIASES = [
    'css' => 'community support services',
    'dss' => 'social services',
    'cjs' => 'criminal justice services',
    'afm' => 'asset facility management',
    'omb' => 'management budget',
    'pid' => 'public information',
    'boe' => 'elections',
    'board of elections' => 'elections',
    'park and rec' => 'park recreation',
    'parks and recreation' => 'park recreation',
    'hl' => 'historic landmarks',
    'luesa' => 'land use environmental services',
    'cmo' => 'county manager',
  ];

  /**
   * Suggests a key for an old term.
   *
   * @param string $list
   *   Departments, categories or audiences.
   * @param string $label
   *   The old term's name.
   * @param array<string, string> $options
   *   The shared options: key => label.
   *
   * @return array{key: string, confidence: string}
   *   confidence: exact, alias, keyword, likely or none (key '').
   */
  public static function suggest(string $list, string $label, array $options): array {
    $norm = static::normalize($label);
    if ($norm === '') {
      return ['key' => '', 'confidence' => 'none'];
    }
    foreach ($options as $key => $option) {
      if (static::normalize($option) === $norm || $key === CategoryLists::keyFor($label)) {
        return ['key' => (string) $key, 'confidence' => 'exact'];
      }
    }
    if ($list === 'departments') {
      $alias = static::DEPARTMENT_ALIASES[$norm] ?? NULL;
      if ($alias !== NULL) {
        $best = static::bestOverlap($alias, $options);
        if ($best !== '') {
          return ['key' => $best, 'confidence' => 'alias'];
        }
      }
    }
    $words = match ($list) {
      'categories' => self::CATEGORY_WORDS,
      'audiences' => self::AUDIENCE_WORDS,
      default => [],
    };
    $hits = [];
    foreach ($words as $key => $keywords) {
      if (!isset($options[$key])) {
        continue;
      }
      foreach ($keywords as $keyword) {
        if (preg_match('/(^| )' . preg_quote($keyword, '/') . '/', $norm)) {
          $hits[$key] = ($hits[$key] ?? 0) + strlen($keyword);
        }
      }
    }
    if ($hits) {
      arsort($hits);
      return ['key' => (string) array_key_first($hits), 'confidence' => 'keyword'];
    }
    $best = static::bestOverlap($norm, $options);
    return $best !== '' ? ['key' => $best, 'confidence' => 'likely'] : ['key' => '', 'confidence' => 'none'];
  }

  /**
   * The option sharing the most meaningful words with the text, or ''.
   */
  public static function bestOverlap(string $text, array $options): string {
    $stop = [
      'and', 'of', 'the', 'a', 'for', 'services', 'service', 'department', 'office', 'county', 'mecklenburg',
      'board', 'division', 'program', 'programs', 'center', 'commission',
    ];
    $mine = array_diff(explode(' ', static::normalize($text)), $stop);
    if (!$mine) {
      return '';
    }
    $best = '';
    $score = 0;
    foreach ($options as $key => $label) {
      $theirs = array_diff(explode(' ', static::normalize((string) $label)), $stop);
      $shared = count(array_intersect($mine, $theirs));
      if ($shared > $score) {
        $score = $shared;
        $best = (string) $key;
      }
    }
    return $best;
  }

  /**
   * Lower case words: "&" as "and", punctuation and "- Cloned" removed.
   */
  public static function normalize(string $text): string {
    $text = mb_strtolower(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $text = (string) preg_replace('/\s*-\s*cloned\b.*$/', '', $text);
    $text = str_replace('&', ' and ', $text);
    $text = (string) preg_replace('/[^a-z0-9]+/', ' ', $text);
    return trim($text);
  }

}
