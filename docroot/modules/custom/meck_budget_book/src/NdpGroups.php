<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book;

/**
 * 1.15.0: the groups the Non-departmental programs are shown in.
 *
 * Each program (a block of the Non-departmental workbook, keyed by the slug
 * of its tidied name, Spec::programName()) belongs to one group. OMB sets
 * the group per year on "Non-departmental groups" (Form\NdpGroupsForm);
 * the choice is stored in the year's texts JSON under TEXT_KEY and copied
 * forward when a new year starts. A program with no choice uses DEFAULTS,
 * else "Other".
 */
final class NdpGroups {

  /**
   * Year texts key: slug => group key.
   */
  public const TEXT_KEY = 'ndp_groups';

  /**
   * Group key => [title, one-line description], in display order.
   */
  public const GROUPS = [
    'outside' => ['Outside agencies and partners', 'County funding for organizations outside County government.'],
    'passthrough' => ['Pass-through funds', 'Money the County collects or holds and passes on to others.'],
    'employee' => ['Countywide employee costs', 'Pay and benefit costs for the whole County workforce, not tied to one department.'],
    'reserves' => ['Reserves and accounting', 'Set-asides and accounting entries that do not fund a service.'],
    'other' => ['Other Non-departmental budgets', 'Other countywide costs budgeted outside the departments.'],
  ];

  /**
   * Default group by program slug (the FY2027 programs).
   */
  public const DEFAULTS = [
    'centralina-regional-council-of-governments' => 'outside',
    'lake-norman-marine-commission' => 'outside',
    'lake-wylie-marine-commission' => 'outside',
    'grassroots-nonprofits' => 'outside',
    'road-to-hire' => 'outside',
    'association-dues' => 'outside',
    'abc-profit-passthrough' => 'passthrough',
    'fee-collection-for-state-fund' => 'passthrough',
    'representative-payee-fund' => 'passthrough',
    'employee-compensation' => 'employee',
    'retiree-medical-insurance' => 'employee',
    'unemployment-insurance' => 'employee',
    'law-enforcement-special-separation' => 'employee',
    'contingency' => 'reserves',
    'accounting' => 'reserves',
    'revenues' => 'reserves',
  ];

  /**
   * The group key of a program in a year.
   */
  public static function of(?array $year, string $slug): string {
    $set = (string) ($year['texts'][self::TEXT_KEY][$slug] ?? '');
    if (isset(self::GROUPS[$set])) {
      return $set;
    }
    return self::DEFAULTS[$slug] ?? 'other';
  }

  /**
   * TRUE when OMB chose the group (not the default).
   */
  public static function isSet(?array $year, string $slug): bool {
    return isset(self::GROUPS[(string) ($year['texts'][self::TEXT_KEY][$slug] ?? '')]);
  }

  /**
   * A group's title.
   */
  public static function title(string $key): string {
    return self::GROUPS[$key][0] ?? self::GROUPS['other'][0];
  }

  /**
   * Group key => title, for a select list.
   */
  public static function options(): array {
    return array_map(fn($g) => $g[0], self::GROUPS);
  }

}
