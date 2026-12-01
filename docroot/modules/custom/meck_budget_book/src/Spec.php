<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book;

/**
 * Template layouts (templates/schema.json) plus how each table is shown.
 *
 * schema.json is written by tools/build_templates.py, the same script that
 * builds the Excel templates, so the importer and the files never drift.
 */
final class Spec {

  /**
   * Public pages: key => [title, path suffix, item, sections].
   *
   * Each section is "item:table". Agency pages are built separately.
   */
  public const PAGES = [
    'landing' => ['Budget at a glance', '', ['glance:tbl_RevenueBySource', 'glance:tbl_ExpenseByCategory']],
    'summaries' => ['Budget Summaries', 'summaries', [
      'summaries:tbl_AgencyProgram', 'summaries:tbl_ChoiceMatrix', 'summaries:tbl_ScorecardFocusAreas',
      'summaries:tbl_CmsFunding', 'summaries:tbl_CpccFunding', 'summaries:tbl_StaffSummary', 'summaries:tbl_StaffChanges',
    ]],
    'revenue' => ['Revenue Detail', 'revenue', [
      'glance:tbl_RevenueBySource', 'revenue:tbl_CountyDollarRevenue', 'revenue:tbl_AssessedValuation',
      'revenue:tbl_PropertyTaxRevenue', 'revenue:tbl_SalesTaxAllocation', 'revenue:tbl_ServiceDistricts',
      'revenue:tbl_DistrictOtherFunding', 'revenue:tbl_InterestEarned', 'revenue:tbl_LotteryDistribution',
      'revenue:tbl_CountyRevenueComparison', 'revenue:tbl_AgencyFundingSources',
    ]],
    'expenditure' => ['Expenditure Detail', 'expenditure', [
      'glance:tbl_ExpenseByCategory', 'expenditure:tbl_ServiceAreas', 'expenditure:tbl_FinancialCategories',
      'expenditure:tbl_AgencyComparison', 'expenditure:tbl_AllFunds', 'expenditure:tbl_DebtServiceFund',
      'expenditure:tbl_FundBalanceAllocations', 'expenditure:tbl_EducationLiteracy', 'expenditure:tbl_EmployeeInvestments',
      'expenditure:tbl_GeneralFundHistory', 'expenditure:tbl_EnterpriseReserves', 'expenditure:tbl_ReserveProjects',
    ]],
    'capital' => ['Capital Improvement Program', 'capital', [
      'cip:tbl_CapitalProjects', 'cip:tbl_ProjectsByStartYear', 'cip:tbl_CapitalMaintenance',
      'cip:tbl_DebtRatios', 'cip:tbl_LegalDebtMargin',
    ]],
    'appendices' => ['Financial Appendices', 'appendices', [
      'appendix:tbl_PeerCountyTaxRates', 'appendix:tbl_TaxRateHistory', 'appendix:tbl_TaxPerCapita',
      'appendix:tbl_RevaluationBudget', 'appendix:tbl_FeeChanges',
    ]],
  ];

  /**
   * Pages that carry an editable intro text (copied year to year).
   */
  public const TEXT_PAGES = [
    'landing' => 'Landing page: subtitle and "In plain words"',
    'summaries' => 'Budget Summaries intro',
    'revenue' => 'Revenue Detail intro',
    'expenditure' => 'Expenditure Detail intro',
    'capital' => 'Capital Improvement Program intro',
    'appendices' => 'Financial Appendices intro',
  ];

  /**
   * Display rules per table.
   *
   * title: section heading. chart: [label column, value column].
   * share: column to show as share of the total. total: add a total row.
   * group: column that groups rows with subtotals. calc: added columns
   * [label, op, columns, kind]. derived: added rows for fixed tables
   * [label, op, row keys, kind]. change: [from, to] columns.
   * compare: column compared across years (FALSE = not comparable).
   * total_where: only rows where [column => ''] count toward totals.
   * collapse: (1.8.6, grouped tables) the group noun ('department',
   * 'quadrant'): each group is an accordion that opens on its own. Closed,
   * it shows the group name, its row count and its "<Noun> total"; open,
   * the rows in between. The noun names the find box and Expand all.
   * rows: (1.8.6, with collapse) what a row is, for the count ('program' if
   * not set; 'objective' for focus areas).
   * fold: (1.8.6, flat tables) on phones (stacked cards) each row folds to
   * one line with its name and its key figure (the compare column, else the
   * last column); its Total folds too. Wide screens are unchanged.
   */
  public const DISPLAY = [
    'tbl_KeyFigures' => ['title' => 'Key figures', 'fold' => TRUE, 'compare' => 'Budget year', 'change' => ['Prior year', 'Budget year']],
    'tbl_RevenueBySource' => ['title' => 'Where the money comes from', 'fold' => TRUE, 'chart' => ['Source', 'Budget year'], 'share' => 'Budget year', 'total' => TRUE],
    'tbl_ExpenseByCategory' => ['title' => 'Where the money goes', 'chart' => ['Category', 'Budget year'], 'share' => 'Budget year', 'total' => TRUE],
    'tbl_ChoiceMatrix' => ['title' => 'Program funding choice matrix', 'group' => 'Quadrant', 'total' => TRUE, 'collapse' => 'quadrant',
      'calc' => [['Total cost', 'sum', ['Federal', 'State', 'Other', 'Fund balance', 'County'], 'money']], 'compare' => 'Total cost', 'class' => 'programs'],
    'tbl_AgencyProgram' => ['title' => 'Budget by agency and program', 'group' => 'Agency', 'total' => TRUE, 'collapse' => 'department',
      'calc' => [['Total cost', 'sum', ['Federal', 'State', 'Other', 'Fund balance', 'County'], 'money']], 'compare' => 'Total cost', 'class' => 'programs'],
    'tbl_ScorecardFocusAreas' => ['title' => 'Budget by Balanced Scorecard focus area', 'group' => 'Focus area', 'total' => TRUE, 'collapse' => 'focus area', 'rows' => 'objective', 'share' => 'Total budget', 'compare' => 'Total budget'],
    'tbl_CmsFunding' => ['title' => 'Charlotte-Mecklenburg Schools funding', 'fold' => TRUE, 'derived' => [
      ['Operating total', 'sum', ['Ongoing operating', 'One-time operating'], 'money'],
      ['Combined enrollment', 'sum', ['CMS enrollment', 'Charter enrollment'], 'count'],
      ['Operating cost per pupil', 'div', ['Operating total', 'Combined enrollment'], 'money'],
      ['Capital total', 'sum', ['Capital maintenance', 'One-time capital maintenance', 'Debt service'], 'money'],
    ]],
    'tbl_CpccFunding' => ['title' => 'Central Piedmont Community College funding', 'fold' => TRUE, 'derived' => [
      ['Capital total', 'sum', ['Capital maintenance', 'One-time capital maintenance', 'Debt service'], 'money'],
    ]],
    'tbl_StaffSummary' => ['title' => 'Staff summary by agency', 'fold' => TRUE, 'total' => TRUE, 'band' => TRUE, 'compare' => 'Budget year FT'],
    'tbl_StaffChanges' => ['title' => 'Staff changes by agency', 'fold' => TRUE, 'total' => TRUE, 'band' => TRUE, 'total_where' => ['Position title' => ''],
      'calc' => [
        ['Budget year FT', 'sum', ['Prior year FT', 'Transfers FT', 'Changes after prior-year budget FT', 'Changes in budget year FT'], 'count'],
        ['Budget year PT', 'sum', ['Prior year PT', 'Transfers PT', 'Changes after prior-year budget PT', 'Changes in budget year PT'], 'count'],
        ['Budget year LPT', 'sum', ['Prior year LPT', 'Transfers LPT', 'Changes after prior-year budget LPT', 'Changes in budget year LPT'], 'count'],
      ], 'compare' => 'Budget year FT'],
    'tbl_CountyDollarRevenue' => ['title' => 'County dollar revenue', 'fold' => TRUE, 'chart' => ['Source', 'Budget year'], 'share' => 'Budget year', 'total' => TRUE],
    'tbl_AssessedValuation' => ['title' => 'Assessed valuation', 'fold' => TRUE, 'derived' => [
      ['Total assessed value', 'sum', ['Real Property', 'Personal Property', 'Vehicles', 'State Certifications'], 'millions'],
      ['Percent change in total', 'yoy', ['Total assessed value'], 'pct'],
    ]],
    'tbl_PropertyTaxRevenue' => ['title' => 'Property tax revenue', 'fold' => TRUE, 'change' => ['Prior year', 'Budget year'],
      'derived' => [['Total property taxes', 'sum', ['Net Property Taxes - Current', 'Net Property Taxes - Prior'], 'money']]],
    'tbl_SalesTaxAllocation' => ['title' => 'Sales tax allocation', 'fold' => TRUE, 'derived' => [['Total', 'sum', ['CMS Debt Service', 'Unclassified'], 'money']]],
    'tbl_ServiceDistricts' => ['title' => 'Fire protection and law enforcement service districts', 'group' => 'District type', 'collapse' => 'district type', 'rows' => 'district', 'total' => FALSE, 'compare' => 'Budget year revenue'],
    'tbl_DistrictOtherFunding' => ['title' => 'Service district revenue summary', 'group' => 'District type', 'collapse' => 'district type', 'rows' => 'source', 'total' => TRUE, 'compare' => 'Amount'],
    'tbl_InterestEarned' => ['title' => 'Total interest earned', 'fold' => TRUE, 'derived' => [['Total', 'sum', ['General Fund', 'Enterprise Fund', 'Debt Service Fund'], 'money']]],
    'tbl_LotteryDistribution' => ['title' => 'Distribution of lottery proceeds', 'fold' => TRUE, 'total' => TRUE, 'sum_pct' => TRUE, 'compare' => 'Percent'],
    'tbl_CountyRevenueComparison' => ['title' => 'Comparison of county revenue', 'fold' => TRUE, 'derived' => [
      ['Total revenues', 'sum', ['Net Property Tax - Current', 'Net Property Tax - Prior', 'Sales Tax - One cent', 'Sales Tax - Half cent', 'Sales Tax - Additional half cent', 'Other Revenues', 'Interest On Investments'], 'money'],
    ]],
    'tbl_AgencyFundingSources' => ['title' => 'Budget summary by agency and funding source', 'group' => 'Section', 'collapse' => 'section', 'rows' => 'agency', 'total' => TRUE,
      'calc' => [['Total budget', 'sum', ['Federal', 'State', 'Other', 'Fund balance', 'County'], 'money']], 'compare' => 'Total budget'],
    'tbl_ServiceAreas' => ['title' => 'Appropriations by service area', 'chart' => ['Service area', 'Budget year'], 'share' => 'Budget year',
      'derived' => [['Total appropriation', 'sum', ['County Services', 'Funding for CMS & CPCC', 'Debt Service'], 'money']]],
    'tbl_FinancialCategories' => ['title' => 'Expense by financial category', 'total' => TRUE, 'share' => 'Total funding', 'chart' => ['Category', 'Total funding'], 'compare' => 'Total funding'],
    'tbl_DebtServiceFund' => ['title' => 'Debt service fund', 'group' => 'Group', 'total' => TRUE,
      'calc' => [['Total funding', 'sum', ['Debt service revenue', 'County funding'], 'money']], 'compare' => 'Total funding'],
    'tbl_FundBalanceAllocations' => ['title' => 'Fund balance allocation', 'total' => TRUE, 'compare' => 'Amount'],
    'tbl_EducationLiteracy' => ['title' => 'Education and literacy funding', 'total' => TRUE, 'compare' => 'Total'],
    'tbl_EmployeeInvestments' => ['title' => 'Investments in employees', 'total' => TRUE, 'compare' => 'Amount'],
    'tbl_GeneralFundHistory' => ['title' => 'General Fund allocation comparison', 'compare' => FALSE,
      'calc' => [['Total General Fund', 'sum', ['CMS operating', 'Central Piedmont operating', 'County services'], 'money']]],
    'tbl_AllFunds' => ['title' => 'All funds comparison summary', 'group' => 'Fund group', 'total' => TRUE],
    'tbl_AgencyComparison' => ['title' => 'Budget comparison summary by agency', 'group' => 'Section', 'total' => TRUE, 'change' => ['Prior year', 'Budget year']],
    'tbl_EnterpriseReserves' => ['title' => 'Enterprise reserve funds', 'change' => ['Prior year', 'Budget year'],
      'derived' => [['Total', 'sum', ['Capital', 'Technology', 'Fleet', 'Park'], 'money']]],
    'tbl_ReserveProjects' => ['title' => 'Technology, capital and park capital reserve lists', 'group' => 'List', 'total' => TRUE, 'compare' => 'Amount'],
    // 1.5.7: pivoted, one row per department and one column per start year.
    'tbl_ProjectsByStartYear' => ['title' => 'Project count by fiscal year start date', 'group' => 'Department', 'total' => TRUE, 'compare' => 'Project count',
      'pivot' => ['row' => 'Department', 'col' => 'Start fiscal year', 'vals' => ['Project count'], 'label' => 'Projects starting %s', 'total' => TRUE]],
    'tbl_CapitalMaintenance' => ['title' => 'Capital maintenance funding', 'total' => TRUE, 'share' => 'Amount', 'chart' => ['Category', 'Amount'], 'compare' => 'Amount'],
    'tbl_DebtRatios' => ['title' => 'Debt ratios', 'compare' => 'Prior-year estimate'],
    'tbl_LegalDebtMargin' => ['title' => 'Computation of legal debt margin', 'compare' => 'Amount', 'derived' => [
      ['Debt limit', 'mul', ['Assessed value', 'Debt limit percent'], 'money'],
      ['Total debt applicable to the limit', 'sum', ['Total bonded debt', 'Installment financings', 'Bonds authorized and unissued'], 'money'],
      ['Legal debt margin', 'sub', ['Debt limit', 'Total debt applicable to the limit'], 'money'],
    ]],
    'tbl_CapitalProjects' => ['title' => 'Capital projects', 'group' => 'List', 'total' => TRUE, 'compare' => 'Budget'],
    // 1.5.7: pivoted, one row per county, each fiscal year over Tax rate and
    // Change; a revaluation year is marked R next to the tax rate.
    'tbl_PeerCountyTaxRates' => ['title' => 'Five-year comparison of peer county tax rates', 'group' => 'County', 'compare' => FALSE,
      'pivot' => ['row' => 'County', 'col' => 'Fiscal year', 'vals' => ['Tax rate', 'Change'], 'label' => '%s %v', 'mark' => ['Revaluation year', 'Yes', 'R', 'revaluation year']]],
    'tbl_TaxRateHistory' => ['title' => 'Tax rate and board majority by year', 'compare' => FALSE],
    'tbl_TaxPerCapita' => ['title' => 'Property tax per capita', 'compare' => FALSE,
      'calc' => [['Tax per capita', 'div', ['Property tax', 'County population'], 'fee']]],
    'tbl_RevaluationBudget' => ['title' => 'Revaluation budget', 'total' => TRUE],
    // 1.4.1: laid out like the printed book (pages 488-496): a heading row
    // per department, then one row group per fee group; columns Item,
    // Current, New, Change, Comments, Revenue generated; no totals (the
    // printed book has none). A blank current fee is a new fee ("New").
    'tbl_FeeChanges' => ['title' => 'Adopted fee changes', 'group' => 'Department', 'subgroup' => 'Fee group', 'compare' => 'New fee',
      'calc' => [['Change', 'sub', ['New fee', 'Current fee'], 'fee']],
      'order' => ['Item', 'Current fee', 'New fee', 'Change', 'Comments', 'Revenue generated'],
      'wide' => ['Item' => 'item', 'Comments' => 'note'], 'blank' => ['Current fee' => 'New'], 'class' => 'fees'],
  ];

  /**
   * Relative year headers and their offset from the budget year.
   */
  public const OFFSETS = [
    'Four years prior' => -4,
    'Three years prior' => -3,
    'Two years prior' => -2,
    'Prior year' => -1,
    'Budget year' => 0,
  ];

  private static ?array $schema = NULL;

  /**
   * The decoded schema.json.
   */
  public static function schema(): array {
    if (self::$schema === NULL) {
      $path = dirname(__DIR__) . '/templates/schema.json';
      self::$schema = json_decode((string) file_get_contents($path), TRUE) ?: [];
    }
    return self::$schema;
  }

  /**
   * One workbook spec (glance, summaries, revenue, ... agency).
   */
  public static function workbook(string $key): ?array {
    return self::schema()['workbooks'][$key] ?? NULL;
  }

  /**
   * Short names for each workbook.
   */
  public const NAMES = [
    'glance' => 'Budget at a glance',
    'summaries' => 'Budget Summaries',
    'revenue' => 'Revenue Detail',
    'expenditure' => 'Expenditure Detail',
    'cip' => 'Capital Improvement Program',
    'appendix' => 'Financial Appendices',
    'agency' => 'Agency page',
  ];

  /**
   * Public page key for each chapter workbook.
   */
  public const WB_PAGE = [
    'glance' => 'landing',
    'summaries' => 'summaries',
    'revenue' => 'revenue',
    'expenditure' => 'expenditure',
    'cip' => 'capital',
    'appendix' => 'appendices',
  ];

  /**
   * The chapter workbook keys in wizard order.
   */
  public static function chapters(): array {
    return ['glance', 'summaries', 'revenue', 'expenditure', 'cip', 'appendix'];
  }

  /**
   * Workbook key for a data item ("agency:public-library" => agency).
   */
  public static function workbookKey(string $item): string {
    return str_starts_with($item, 'agency:') ? 'agency' : $item;
  }

  /**
   * One table spec plus its display rules.
   */
  public static function table(string $wb, string $table): ?array {
    foreach (self::workbook($wb)['tables'] ?? [] as $t) {
      if ($t['table'] === $table) {
        return $t + ['display' => self::DISPLAY[$table] ?? ['title' => $t['title']]];
      }
    }
    return NULL;
  }

  /**
   * The year a relative header points to, or NULL.
   */
  public static function headerYear(string $header, int $fy): ?int {
    foreach (self::OFFSETS as $k => $o) {
      if (str_starts_with($header, $k)) {
        return $fy + $o;
      }
    }
    return NULL;
  }

  /**
   * A public header label: "Prior year FT" => "FY2026 FT".
   */
  public static function headerLabel(string $header, int $fy, string $stage = ''): string {
    foreach (self::OFFSETS as $k => $o) {
      if (str_starts_with($header, $k)) {
        $rest = trim(substr($header, strlen($k)));
        $label = 'FY' . ($fy + $o);
        if ($o === 0 && $stage !== '' && $rest === '') {
          $label .= ' ' . $stage;
        }
        return trim($label . ' ' . $rest);
      }
    }
    return $header;
  }

  /**
   * Slug for a department name.
   */
  public static function slug(string $name): string {
    $s = strtolower(str_replace(['&', "'", '’'], ['and', '', ''], $name));
    return trim((string) preg_replace('/[^a-z0-9]+/', '-', $s), '-');
  }

  /**
   * 1.14.0: a Non-departmental program's name as a non-County agency
   * name. Drops the "(NDP)" tag; names typed in capitals become title case,
   * with short words lower case and known acronyms kept
   * ("CENTRALINA REGIONAL COUNCIL OF GOVERNMENTS (NDP)" → "Centralina
   * Regional Council of Governments"). Mixed-case names are kept as typed.
   */
  public static function programName(string $raw): string {
    $n = trim((string) preg_replace('/\s*\(NDP\)\s*$/i', '', trim($raw)));
    if ($n === '' || $n !== mb_strtoupper($n)) {
      return $n;
    }
    $small = ['a', 'an', 'and', 'as', 'at', 'by', 'for', 'in', 'of', 'on', 'or', 'the', 'to', 'with'];
    $keep = ['ABC', 'COG', 'NC', 'CMS', 'CPCC', 'YMCA', 'MEDIC', 'US'];
    $words = preg_split('/(\s+|-|\/)/', mb_strtolower($n), -1, PREG_SPLIT_DELIM_CAPTURE);
    $out = '';
    $first = TRUE;
    foreach ($words as $w) {
      if ($w === '' || preg_match('/^(\s+|-|\/)$/', $w)) {
        $out .= $w;
        continue;
      }
      if (in_array(mb_strtoupper($w), $keep, TRUE)) {
        $out .= mb_strtoupper($w);
      }
      elseif (!$first && in_array($w, $small, TRUE)) {
        $out .= $w;
      }
      else {
        $out .= mb_strtoupper(mb_substr($w, 0, 1)) . mb_substr($w, 1);
      }
      $first = FALSE;
    }
    return $out;
  }

  /**
   * The default department list for a first budget year.
   */
  public static function defaultDepartments(): array {
    $names = [
      'Asset & Facility Management', 'Board of County Commissioners', 'Board of Elections', 'Child, Family, & Adult Services',
      'Community Support Services', "County Manager's Office", 'Criminal Justice Services', 'Department of Community Resources',
      'Emergency Medical Services', 'Financial Services Department', 'Historic Landmarks', 'Human Resources',
      'Information Technology Services', 'Internal Audit', 'Land Use & Environmental Services', "Medical Examiner's Office",
      'Office of Economic Development', 'Office of Housing & Community Development', 'Office of Tax Administration',
      'Office of the County Attorney', 'Park & Recreation', 'Public Health Department', 'Public Information Department',
      'Public Library', 'Register of Deeds', "Sheriff's Office",
    ];
    $out = [];
    foreach ($names as $n) {
      $out[] = ['slug' => self::slug($n), 'name' => $n, 'kind' => 'agency', 'focus' => self::FOCUS_DEFAULTS[self::slug($n)] ?? ''];
    }
    $out[] = ['slug' => 'non-departmental', 'name' => 'Non-Departmental', 'kind' => 'nondept', 'focus' => self::FOCUS_DEFAULTS['non-departmental']];
    return $out;
  }

  /**
   * Focus areas for grouping agencies on /budget, in display order.
   *
   * The 5 community-facing Balanced Scorecard focus areas of the budget book,
   * then "Internal services" for agencies whose programs are tagged only
   * with the internal areas (Financial Stewardship, Internal Processes,
   * Organizational Effectiveness). Value => Font Awesome icon class.
   */
  public const FOCUS_AREAS = [
    'Healthy and Thriving Community' => 'fa-heart-pulse',
    'Learning and Educational Opportunities' => 'fa-graduation-cap',
    'Jobs and Economic Opportunities' => 'fa-briefcase',
    'Environment, Culture, and Recreation' => 'fa-tree',
    'Safe and Prepared Community' => 'fa-shield-halved',
    'Internal services' => 'fa-gear',
  ];

  /**
   * Fallback group when an agency has no focus area.
   */
  public const FOCUS_FALLBACK = 'Internal services';

  /**
   * FY2027 primary focus area per agency (used to backfill 1.0.x data and
   * for new departments with a known slug).
   *
   * Method: each program's FY2027 Total expense is added up by its "Focus
   * Area:" tag in the FY2027 Adopted budget book. The 3 internal Scorecard
   * areas are pooled as "Internal services". The largest pool wins; program
   * count breaks ties (none in FY2027). Untagged programs are left out.
   * Board of County Commissioners, County Manager's Office, Office of
   * Housing & Community Development and Non-Departmental have no Scorecard
   * program pages and were assigned by judgment (see README).
   */
  public const FOCUS_DEFAULTS = [
    'asset-and-facility-management' => 'Internal services',
    'board-of-county-commissioners' => 'Internal services',
    'board-of-elections' => 'Safe and Prepared Community',
    'child-family-and-adult-services' => 'Healthy and Thriving Community',
    'community-support-services' => 'Healthy and Thriving Community',
    'county-managers-office' => 'Internal services',
    'criminal-justice-services' => 'Safe and Prepared Community',
    'department-of-community-resources' => 'Healthy and Thriving Community',
    'emergency-medical-services' => 'Safe and Prepared Community',
    'financial-services-department' => 'Internal services',
    'historic-landmarks' => 'Environment, Culture, and Recreation',
    'human-resources' => 'Internal services',
    'information-technology-services' => 'Internal services',
    'internal-audit' => 'Internal services',
    'land-use-and-environmental-services' => 'Environment, Culture, and Recreation',
    'medical-examiners-office' => 'Safe and Prepared Community',
    'non-departmental' => 'Internal services',
    'office-of-economic-development' => 'Jobs and Economic Opportunities',
    'office-of-housing-and-community-development' => 'Healthy and Thriving Community',
    'office-of-tax-administration' => 'Internal services',
    'office-of-the-county-attorney' => 'Internal services',
    'park-and-recreation' => 'Environment, Culture, and Recreation',
    'public-health-department' => 'Healthy and Thriving Community',
    'public-information-department' => 'Internal services',
    'public-library' => 'Learning and Educational Opportunities',
    'register-of-deeds' => 'Safe and Prepared Community',
    'sheriffs-office' => 'Safe and Prepared Community',
  ];

  /**
   * A valid focus area value, or '' (case and spacing are forgiven).
   */
  public static function focusValue(mixed $v): string {
    $v = is_string($v) ? trim($v) : '';
    if ($v === '') {
      return '';
    }
    foreach (array_keys(self::FOCUS_AREAS) as $a) {
      if (self::slug($a) === self::slug($v)) {
        return $a;
      }
    }
    return '';
  }

  /**
   * The focus area a department is shown under: override, then the value
   * from its workbook (or the 1.1.0 backfill), then Internal services.
   */
  public static function focus(array $d): string {
    return self::focusValue($d['focus_override'] ?? '') ?: (self::focusValue($d['focus'] ?? '') ?: self::FOCUS_FALLBACK);
  }

}
