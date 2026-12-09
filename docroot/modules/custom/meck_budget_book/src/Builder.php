<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book;

use Drupal\meck_component_base\ComponentColors;
use Drupal\Core\Render\BubbleableMetadata;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Url;

/**
 * Builds the public budget book pages and blocks as render arrays.
 */
final class Builder {

  /**
   * Card accent colors in order; each card gets a different brand color.
   *
   * 1.7.5 (Addendum 19): gold (2.74:1) and green (1.73:1) were under 3:1 on
   * the white card; they are now County 2027 Light orange and County 2027
   * Green (see REPLACED).
   */
  private const ACCENTS = [
    'primary-color-teal', 'primary-color-purple', 'primary-color-poppy-red',
    'secondary-color-logo-blue', 'county-2027-light-orange', 'county-2027-green',
  ];

  /**
   * Stat card bar colors outside the theme names (1.7.5): name => ref, hex.
   *
   * Each has a class in stat-cards.css that reads the palette token with a
   * same-hex fallback, and passes 3:1 on the white card.
   */
  public const EXTRA_BARS = [
    'county-2027-light-orange' => [
      'ref' => 'county_2027/light_orange',
      'label' => 'Light orange (County 2027)',
      'hex' => '#df663d',
    ],
    'county-2027-green' => [
      'ref' => 'county_2027/green',
      'label' => 'Green (County 2027)',
      'hex' => '#357320',
    ],
  ];

  /**
   * Bar colors under 3:1 on white => their 1.7.5 replacement.
   *
   * Nearest passing palette color by CIEDE2000 that stays distinct from the
   * rest of the rotation (ΔE 10 or more from teal, purple, poppy red and
   * logo blue).
   */
  public const REPLACED = [
    'secondary-color-gold' => 'county-2027-light-orange',
    'secondary-color-green' => 'county-2027-green',
  ];

  /**
   * Settings key for one top bar color on every stat card (1.7.4).
   *
   * Empty (the default, and every site before 1.7.4): the cards rotate
   * through ACCENTS exactly as before. A theme color name: every card uses
   * that color (MeckNC Colors picker on the Budget book settings page).
   */
  public const CARD_BAR_KEY = 'stat_card_bar';

  /**
   * The stat card bar colors that have a CSS class (stat-cards.css).
   */
  public const CARD_BAR_NAMES = [
    'primary-color-purple', 'primary-color-teal', 'primary-color-poppy-red',
    'primary-color-poppy-red-adjusted', 'secondary-color-logo-blue',
    'secondary-color-blue', 'secondary-color-gold', 'secondary-color-green',
    'secondary-color-cool-gray',
  ];

  public function __construct(
    private readonly Store $store,
    private readonly AccountInterface $user,
  ) {}

  /**
   * Cacheability metadata of the links generated for the current build.
   */
  private ?BubbleableMetadata $links = NULL;

  /**
   * Agency summaries per year and link options (see agencyList()).
   */
  private array $agencyMemo = [];

  /**
   * The landing page (in page mode, the whole one-page book) or, in the
   * Budget book block, one chapter or part (see buildPage()).
   */
  public function page(string $page, array $o = []): array {
    $this->links = NULL;
    return $this->applyLinks($this->buildPage($page, $o));
  }

  /**
   * An agency page (see buildAgency()); NULL when the agency is unknown.
   */
  public function agency(string $slug, array $o = []): ?array {
    $this->links = NULL;
    return $this->applyLinks($this->buildAgency($slug, $o));
  }

  /**
   * 1.14.0: a Non-departmental program's own page, at (1.15.0)
   * /budget/non-departmental/{slug}. NULL when no program has that slug.
   */
  public function nonCounty(string $slug, array $o = []): ?array {
    $this->links = NULL;
    $fy = is_numeric($o['fy'] ?? NULL) ? (int) $o['fy'] : $this->store->newestPublished();
    foreach (array_unique(array_filter([$fy, $this->store->newestPublished()])) as $y) {
      foreach ($this->store->year((int) $y)['departments'] ?? [] as $d) {
        if (($d['kind'] ?? '') !== 'nondept') {
          continue;
        }
        foreach (array_keys($this->store->get((int) $y, 'agency:' . $d['slug'])['data']['tables']['blocks'] ?? []) as $pname) {
          if ($pname !== 'Agency total' && Spec::slug(Spec::programName((string) $pname)) === $slug) {
            return $this->applyLinks($this->buildAgency((string) $d['slug'], ['program' => (string) $pname, 'program_slug' => $slug] + $o));
          }
        }
      }
    }
    return NULL;
  }

  /**
   * Settings key for the title band color (1.10.0): a Meck palette ref, or
   * empty for the standard pages' default Page title color.
   */
  public const TITLE_BAND_KEY = 'title_band_color';

  /**
   * The title band's palette ref: the setting when it is still an allowed
   * page title color, otherwise the standard pages' default (1.10.0).
   */
  public static function titleBandRef(): string {
    $ref = (string) \Drupal::config('meck_budget_book.settings')->get(self::TITLE_BAND_KEY);
    if ($ref !== '' && \Drupal::hasService('meck_page_title_color.colors')
      && in_array($ref, \Drupal::service('meck_page_title_color.colors')->allowedRefs(), TRUE)) {
      return $ref;
    }
    return \Drupal\meck_page_title_color\FieldSetup::PAGE_DEFAULT;
  }

  /**
   * 1.10.0: the solid color page title band of standard pages.
   *
   * The public budget routes are not nodes, so meck_page_title_color does
   * not band their title. This gives a page-mode build the same band
   * (header.meck-node-title.meck-title-band, H1 and summary) in the Title
   * band color setting (Budget book settings), by default the standard
   * pages' default Page title color. The background is the palette token
   * (var(--meck-…)); the text color is the palette's AA foreground for it.
   * Without meck_page_title_color, or when the color does not resolve, the
   * build is unchanged (plain H1).
   */
  public static function titleBand(array $build): array {
    if (empty($build['#title']) || ($build['#mode'] ?? '') !== 'page' || !empty($build['#in_block'])
      || (int) ($build['#title_level'] ?? 1) !== 1
      || !\Drupal::hasService('meck_page_title_color.colors')
      || !class_exists('Drupal\\meck_page_title_color\\FieldSetup')) {
      return $build;
    }
    $build['#cache']['tags'] = array_merge($build['#cache']['tags'] ?? [], \Drupal\meck_colors\Palette::TAGS, ['config:meck_budget_book.settings']);
    $ref = self::titleBandRef();
    $color = \Drupal::service('meck_page_title_color.colors')->resolve($ref);
    $var = \Drupal::service('meck_colors.palette')->cssVar($ref);
    if (!$color || !$var) {
      return $build;
    }
    $build['#band'] = [
      'background' => $var,
      'foreground' => $color['foreground']['text'],
    ];
    $build['#attached']['library'][] = 'meck_page_title_color/title';
    return $build;
  }

  /**
   * 1.9.0: an Introduction section page (/budget/introduction/{section});
   * NULL when the section is unknown or empty in the year shown.
   */
  public function intro(string $section, array $o = []): ?array {
    $this->links = NULL;
    $build = $this->buildIntro($section, $o);
    return $build === NULL ? NULL : $this->applyLinks($build);
  }

  /**
   * 1.9.0: an Introduction section's URL.
   */
  public static function introUrl(string $section, array $query = []): Url {
    return Url::fromRoute('meck_budget_book.intro', ['section' => $section], ['query' => $query]);
  }

  /**
   * 1.9.0: the Introduction chapter on /budget: the section picker
   * (mbb_intro) and the Budget Roadmap. NULL when the year has neither.
   */
  private function introChapter(array $year, int $fy, string $h1, int $shift, array $o, BubbleableMetadata $meta): ?array {
    $pages = Intro::pages($year);
    $content = [];
    if ($pages) {
      $items = [];
      foreach ($pages as $i => $s) {
        $v = Intro::get($year, $s);
        $items[] = [
          'key' => $s,
          'n' => $i + 1,
          'title' => Intro::title($year, $s),
          'kicker' => Intro::kicker($year, $s),
          'summary' => $v['summary'],
          'facts' => array_slice($v['facts'], 0, Intro::FACTS),
          'read' => Intro::readMinutes($v),
          'url' => $this->link('meck_budget_book.intro', ['section' => $s], $fy, $o),
        ];
      }
      $content['picker'] = ['#theme' => 'mbb_intro', '#id' => 'mbb-intro', '#items' => $items, '#shift' => $shift];
    }
    $road = ComponentChapters::roadmap($year, 3 + $shift, $meta);
    if ($road) {
      $content['roadmap'] = [
        '#type' => 'container',
        '#attributes' => ['id' => Intro::ROADMAP_ID, 'class' => ['mbb-roadmap']],
        'timeline' => $road,
      ];
    }
    if (!$content) {
      return NULL;
    }
    return [
      '#theme' => 'mbb_chapter',
      '#id' => 'introduction',
      '#title' => 'Introduction',
      '#modifier' => ['intro'],
      '#content' => $content,
      '#top_title' => $h1,
    ];
  }

  /**
   * The Introduction entry of the Contents nav, or NULL when the year shows
   * no Introduction. 1.13.0: one plain link to #introduction on /budget
   * (no section sublinks: the nav keeps to links on the page, and the
   * carousel there leads to each section). Marked current on a section
   * page.
   */
  private function introNav(array $year, int $fy, array $o, bool $book, ?string $current): ?array {
    if (!Intro::shown($year)) {
      return NULL;
    }
    $bookUrl = $book ? '' : $this->link(self::BOOK, [], $fy, $o);
    return [
      'key' => 'introduction',
      'title' => 'Introduction',
      'url' => $bookUrl . '#introduction',
      'plain' => TRUE,
      'current' => $current !== NULL,
      'sections' => [],
    ];
  }

  /**
   * 1.9.0: an Introduction section page. The Contents nav (Introduction
   * open, this page marked), a progress bar over the text sections, the
   * kicker, read time, "On this page" chips from the body's H3s, the key
   * figure cards (Executive Summary only), the body, "In plain words", and
   * Previous / Next (the Roadmap links to /budget#budget-process).
   */
  private function buildIntro(string $section, array $o = []): ?array {
    if (!isset(Intro::SECTIONS[$section])) {
      return NULL;
    }
    $o += ['fy' => NULL, 'compare' => NULL, 'preview' => FALSE, 'level' => 2, 'h1' => TRUE, 'picker' => TRUE, 'fixed_fy' => NULL, 'mode' => 'page'];
    [$fy, , $avail, $preview] = $this->years(NULL, $o['fy'], NULL, (bool) $o['preview'], $o['fixed_fy']);
    if (!$fy) {
      return NULL;
    }
    $year = $this->store->year($fy);
    if (!$year || !Intro::filled($year, $section)) {
      return NULL;
    }
    $stage = $year['stage'] ?? '';
    $v = Intro::get($year, $section);
    $title = Intro::title($year, $section);
    $pages = Intro::pages($year);
    $order = Intro::shown($year);
    $pos = array_search($section, $order, TRUE);
    $near = function (int $i) use ($order, $year, $fy, $o): ?array {
      $s = $order[$i] ?? NULL;
      if ($s === NULL) {
        return NULL;
      }
      $url = $s === 'roadmap'
        ? $this->link(self::BOOK, [], $fy, $o) . '#' . Intro::ROADMAP_ID
        : $this->link('meck_budget_book.intro', ['section' => $s], $fy, $o);
      return ['title' => Intro::title($year, $s), 'url' => $url];
    };
    $body = NULL;
    if (trim(strip_tags($v['body']['value'])) !== '') {
      $body = [
        '#type' => 'processed_text',
        '#text' => $v['body']['value'],
        '#format' => $v['body']['format'] ?: Intro::FORMAT,
        '#post_render' => [[Intro::class, 'postRender']],
      ];
    }
    $content = [
      'page' => [
        '#theme' => 'mbb_intro_page',
        '#step' => array_search($section, $pages, TRUE) + 1,
        '#steps' => count($pages),
        '#kicker' => Intro::kicker($year, $section),
        '#read' => Intro::readMinutes($v),
        '#summary' => $v['summary'],
        '#facts' => array_slice($v['facts'], 0, Intro::FACTS),
        '#toc' => array_map(fn($h) => ['id' => $h[0], 'title' => $h[1]], Intro::headings($v['body']['value'])),
        '#cards' => $section === 'executive-summary' ? $this->keyCards($fy, $stage, 2, 'Key figures') : NULL,
        '#body' => $body,
        '#plain' => $v['plain'],
        '#prev' => $pos > 0 ? $near($pos - 1) : NULL,
        '#next' => $near($pos + 1),
        '#book_url' => $this->link(self::BOOK, [], $fy, $o) . '#introduction',
      ],
    ];
    $nav = $this->chapterNav('intro', [], $fy, $o, NULL, $this->introNav($year, $fy, $o, FALSE, $section));
    $nav['#where'] = $title;
    return $nav + [
      '#theme' => 'mbb_page',
      '#mode' => $o['mode'],
      '#jump' => $o['mode'] === 'page' ? $this->introJump($year, $fy, $section, $o) : NULL,
      '#title' => $o['h1'] ? $title : NULL,
      '#eyebrow' => 'FY' . $fy . ' ' . $stage . ' Budget · Introduction',
      '#level' => 2,
      '#picker' => $o['picker'] ? $this->picker($avail, $fy, NULL, $preview, 'mbb-picker-intro') : NULL,
      '#banners' => $this->banners(FALSE, $year, $preview, $o['fy'] ?? NULL, $title),
      '#content' => $content,
      '#attached' => ['library' => ['meck_budget_book/public']],
      '#cache' => self::cache(),
    ];
  }

  /**
   * 1.13.0: "Jump to a section" on an Introduction section page, laid out
   * and working like "Jump to an agency": a type-ahead box (a select and Go
   * without JavaScript, GET /budget/introduction), "Full approved budget",
   * and the previous and next sections (wrapping round, the Roadmap
   * included, which is on /budget).
   */
  private function introJump(array $year, int $fy, string $current, array $o): ?array {
    $order = Intro::shown($year);
    if (!$order) {
      return NULL;
    }
    $book = $this->link(self::BOOK, [], $fy, $o);
    $items = [];
    foreach ($order as $s) {
      $items[] = [
        'slug' => $s,
        'name' => Intro::title($year, $s),
        'url' => $s === 'roadmap' ? $book . '#' . Intro::ROADMAP_ID : $this->link('meck_budget_book.intro', ['section' => $s], $fy, $o),
        'amt' => '',
        'nondept' => FALSE,
      ];
    }
    $prev = $next = NULL;
    $i = array_search($current, $order, TRUE);
    if ($i !== FALSE && count($items) > 1) {
      $p = $items[($i - 1 + count($items)) % count($items)];
      $n = $items[($i + 1) % count($items)];
      $prev = ['name' => $p['name'], 'url' => $p['url']];
      $next = ['name' => $n['name'], 'url' => $n['url']];
    }
    $hidden = [];
    if (!empty($o['preview'])) {
      $hidden = ['fy' => $fy, 'preview' => 1];
    }
    elseif ($o['fy'] && (int) $o['fy'] === $fy) {
      $hidden = ['fy' => $fy];
    }
    $action = Url::fromRoute('meck_budget_book.intro_jump')->toString(TRUE);
    $this->links = ($this->links ?? new BubbleableMetadata())->merge(BubbleableMetadata::createFromObject($action));
    return [
      '#theme' => 'mbb_jump',
      '#action' => $action->getGeneratedUrl(),
      '#items' => $items,
      '#departments' => count($items),
      '#has_nondept' => FALSE,
      '#current' => $current,
      '#prev' => $prev,
      '#next' => $next,
      '#hidden' => $hidden,
      '#book_url' => $book,
      '#kind' => 'section',
    ];
  }

  /**
   * Cache metadata shared by every budget book render array.
   */
  public static function cache(): array {
    return [
      'tags' => [Store::TAG],
      'contexts' => ['url.query_args:fy', 'url.query_args:compare', 'url.query_args:preview', 'user.permissions'],
    ];
  }

  /**
   * Picks the shown year and compare year for an item.
   *
   * For a NULL item, select from all fiscal years, regardless of workbooks.
   * Otherwise, select only from years that have data for the item.
   *
   * @return array
   *   [fy|null, compare|null, available years, preview flag].
   */
  public function years(?string $item, mixed $fy = NULL, mixed $compare = NULL, bool $preview = FALSE, ?int $fixed = NULL): array {
    $preview = $preview && $this->user->hasPermission('administer budget book');
    $avail = $item === NULL
      ? array_keys($this->store->years($preview ? NULL : 'published'))
      : $this->store->yearsWith($item, !$preview);
    if (!$avail) {
      return [NULL, NULL, [], $preview];
    }
    $sel = $fixed && in_array($fixed, $avail, TRUE) ? $fixed : (is_numeric($fy) && in_array((int) $fy, $avail, TRUE) ? (int) $fy : NULL);
    if ($sel === NULL) {
      $sel = $item === NULL
        ? ($this->store->newestPublished() ?? $avail[0])
        : ($this->store->yearsWith($item, TRUE)[0] ?? $avail[0]);
    }
    $cmp = is_numeric($compare) && in_array((int) $compare, $avail, TRUE) && (int) $compare !== $sel ? (int) $compare : NULL;
    return [$sel, $cmp, $avail, $preview];
  }

  /**
   * The year picker (a plain GET form; works without JavaScript).
   */
  public function picker(array $avail, int $fy, ?int $cmp, bool $preview, string $id): array {
    $stages = [];
    foreach ($avail as $y) {
      $rec = $this->store->year($y);
      $stages[$y] = 'FY' . $y . ' ' . ($rec['stage'] ?? '') . ($rec && $rec['status'] !== 'published' ? ' (draft preview)' : '');
    }
    return [
      '#theme' => 'mbb_picker',
      '#id' => $id,
      '#years' => $stages,
      '#fy' => $fy,
      '#compare' => $cmp,
      '#preview' => $preview,
    ];
  }

  /**
   * A table section: heading, optional chart, table (or comparison).
   */
  public function section(string $wb, string $table, int $fy, ?int $cmp, int $level, string $stage, ?string $title = NULL): ?array {
    $t = Spec::table($wb, $table);
    $set = $this->store->get($fy, $wb);
    if (!$t || !$set) {
      return NULL;
    }
    $rows = $set['data']['tables'][$table] ?? [];
    $title = $title ?? $t['display']['title'];
    $id = 'mbb-' . strtolower(str_replace('tbl_', '', $table));
    $note = '';
    $chart = NULL;
    if ($cmp && ($other = $this->store->get($cmp, $wb))) {
      $ostage = $this->store->year($cmp)['stage'] ?? '';
      $view = Tables::compare($t, [
        $fy => ['rows' => $rows, 'stage' => $stage],
        $cmp => ['rows' => $other['data']['tables'][$table] ?? [], 'stage' => $ostage],
      ]);
      if ($view === NULL) {
        $note = 'This table lists several years already, so it is not compared. It shows FY' . $fy . '.';
        $view = Tables::view($t, $rows, $fy, $stage);
      }
      $caption = $title . ', FY' . min($fy, $cmp) . ' compared with FY' . max($fy, $cmp);
    }
    else {
      if (!$rows) {
        return [
          '#theme' => 'mbb_section', '#id' => $id, '#level' => $level, '#title' => $title,
          '#note' => 'No figures for FY' . $fy . '.', '#cache' => self::cache(),
        ];
      }
      $view = Tables::view($t, $rows, $fy, $stage);
      $chart = Tables::chart($t, $rows, $fy);
      $caption = $title . ', FY' . $fy;
    }
    // 1.11.0: an accordion is one table per group.
    if (!empty($view['collapse'])) {
      $view['parts'] = Tables::parts($view);
      $view['widths'] = Tables::colWidths(count($view['head']));
    }
    // 1.8.6: phones fold each row of a flat table to one line (Spec fold).
    if (empty($view['collapse']) && !empty($t['display']['fold']) && !empty($view['head'])) {
      $view['fold'] = TRUE;
      $view['key'] = min((int) ($view['key'] ?? PHP_INT_MAX), count($view['head']) - 1);
    }
    return [
      '#theme' => 'mbb_section',
      '#id' => $id,
      '#level' => $level,
      '#title' => $title,
      '#note' => $note,
      '#chart' => $chart,
      '#chart_title' => $chart ? $title . ', FY' . $fy . ' ' . $stage : '',
      '#table' => $view,
      '#caption' => $caption,
      '#sortable' => !$view['grouped'] && $view['count'] > 5,
      '#cache' => self::cache(),
    ];
  }

  /**
   * 1.8.6: Staff by agency (Tables::staff), the merged Staff summary and
   * Staff changes. Keeps Staff summary's anchor (#mbb-staffsummary). NULL
   * when the year has no Staff summary rows (the normal section shows its
   * empty note).
   */
  public function staffSection(int $fy, string $stage, int $level): ?array {
    $set = $this->store->get($fy, 'summaries');
    $summary = $set['data']['tables']['tbl_StaffSummary'] ?? [];
    if (!$summary) {
      return NULL;
    }
    $view = Tables::staff($summary, $set['data']['tables']['tbl_StaffChanges'] ?? [], $fy, $stage);
    if (!empty($view['collapse'])) {
      $view['parts'] = Tables::parts($view);
      $view['widths'] = Tables::colWidths(count($view['head']));
    }
    return [
      '#theme' => 'mbb_section',
      '#id' => 'mbb-staffsummary',
      '#level' => $level,
      '#title' => 'Staff by agency',
      '#note' => 'Full-time (FT), part-time (PT) and limited part-time (LPT) positions. Open an agency for its last four years and what changed.',
      '#table' => $view,
      '#caption' => 'Staff by agency, FY' . ($fy - 3) . ' to FY' . $fy,
      '#sortable' => FALSE,
      '#staff' => TRUE,
      '#cache' => self::cache(),
    ];
  }

  /**
   * Stat cards from the at-a-glance key figures.
   */
  public function keyCards(int $fy, string $stage, int $level, string $title = 'Budget at a glance'): ?array {
    $set = $this->store->get($fy, 'glance');
    $t = Spec::table('glance', 'tbl_KeyFigures');
    if (!$set || !$t) {
      return NULL;
    }
    $cards = [];
    foreach ($set['data']['tables']['tbl_KeyFigures'] ?? [] as $i => $r) {
      $kind = $t['rowkinds'][$i] ?? 'money';
      if (!is_numeric($r['Budget year'] ?? NULL)) {
        continue;
      }
      $cards[] = $this->card((string) $r['Figure'], $r['Budget year'], $r['Prior year'] ?? NULL, $kind, $fy, count($cards));
    }
    return $this->cards($cards, 'mbb-key-figures', $title, $level);
  }

  /**
   * One stat card with a change-from-last-year line.
   */
  public function card(string $label, mixed $value, mixed $prior, string $kind, int $fy, int $i): array {
    $card = [
      'label' => $label,
      'value' => Format::short($value, $kind),
      'value_sr' => Format::spoken($value, $kind),
      'accent' => self::cardBar($i),
      'trend' => 'none',
    ];
    // 1.8.0: a palette bar color (any visible group, 3:1 on the card) is
    // the "palette" item plus one inline --mbbsc-accent.
    if (ComponentColors::isRef($card['accent']) && ($css = ComponentColors::cssValue($card['accent'])) !== NULL) {
      $card['accent'] = 'palette';
      $card['accent_style'] = '--mbbsc-accent: ' . $css;
    }
    if (is_numeric($prior)) {
      $d = (float) $value - (float) $prior;
      $card['trend'] = $d > 0 ? 'up' : ($d < 0 ? 'down' : 'flat');
      $pc = Format::pctChange($prior, $value);
      $card['trend_text'] = $d == 0.0 ? 'Same as FY' . ($fy - 1)
        : ($d > 0 ? 'Up ' : 'Down ') . ltrim(Format::short(abs($d), $kind), '+') . ($pc !== '' ? ' (' . ltrim($pc, '+-') . ')' : '') . ' from FY' . ($fy - 1);
    }
    return $card;
  }

  /**
   * The top bar color of stat card $i: the one chosen color, or the rotation.
   */
  public static function cardBar(int $i): string {
    $chosen = \Drupal::hasContainer() ? self::barKey(\Drupal::config('meck_budget_book.settings')->get(self::CARD_BAR_KEY)) : '';
    return $chosen !== '' ? $chosen : self::ACCENTS[$i % count(self::ACCENTS)];
  }

  /**
   * The stat card bar name to save and render for a value ('' = rotation).
   *
   * Reads theme names, aliases and refs (ComponentColors::key()) and the
   * EXTRA_BARS names or refs. 1.7.5: gold and green (under 3:1 on white)
   * read as their REPLACED colors.
   */
  public static function barKey(mixed $value): string {
    if (!is_string($value) || trim($value) === '') {
      return '';
    }
    $value = trim($value);
    foreach (self::EXTRA_BARS as $name => $bar) {
      if ($value === $name || $value === $bar['ref']) {
        return $name;
      }
    }
    $key = ComponentColors::key($value, 'accent', TRUE, self::CARD_BAR_NAMES);
    return self::REPLACED[$key] ?? $key;
  }

  /**
   * The hex of a stat card bar name (theme name or EXTRA_BARS), or NULL.
   */
  public static function barHex(string $name): ?string {
    if (isset(self::EXTRA_BARS[$name])) {
      $palette = ComponentColors::palette();
      $hex = $palette ? $palette->hex(self::EXTRA_BARS[$name]['ref']) : NULL;
      return is_string($hex) && $hex !== '' ? strtolower($hex) : self::EXTRA_BARS[$name]['hex'];
    }
    return ComponentColors::hex($name);
  }

  /**
   * Wraps cards in the bundled stat-cards component.
   */
  public function cards(array $cards, string $id, string $title, int $level): ?array {
    if (!$cards) {
      return NULL;
    }
    return [
      '#type' => 'component',
      '#component' => 'meck_budget_book:stat-cards',
      '#props' => ['id' => $id, 'heading_id' => $id . '-h', 'columns' => count($cards) % 3 === 0 ? '3' : 'auto', 'cards' => $cards],
      '#slots' => ['title' => ['#type' => 'html_tag', '#tag' => 'h' . $level, '#value' => $title, '#attributes' => ['id' => $id . '-h', 'class' => ['mbb-h', 'meckco-heading-' . $level]]]],
    ];
  }

  /**
   * Builds a whole page (landing, chapters, agency list).
   *
   * @param array $o
   *   fy, compare, preview, level (section heading level), h1 (bool),
   *   picker (bool), only ('all', 'cards' or a table id), fixed_fy.
   */
  private function buildPage(string $page, array $o = []): array {
    $o += ['fy' => NULL, 'compare' => NULL, 'preview' => FALSE, 'level' => 2, 'h1' => TRUE, 'picker' => TRUE, 'only' => 'all', 'fixed_fy' => NULL, 'mode' => 'block'];
    $agencyPage = $o['mode'] === 'page' && $page === 'agencies';
    // 1.0.x blocks saved with the removed "Agency budgets" page show the
    // agency cards from Budget at a glance.
    if ($page === 'agencies' || !isset(Spec::PAGES[$page])) {
      $page = 'landing';
      $o['only'] = 'agencies';
    }
    $pageMode = $o['mode'] === 'page';
    if ($pageMode && $page === 'landing' && $o['only'] === 'all') {
      return $this->buildBook($o);
    }
    [$title, , $sections] = Spec::PAGES[$page];
    $wb = $page === 'landing' ? 'glance' : array_search($page, Spec::WB_PAGE, TRUE);
    [$fy, $cmp, $avail, $preview] = $this->years($agencyPage ? NULL : $wb, $o['fy'], $o['compare'], (bool) $o['preview'], $o['fixed_fy']);
    if (!$fy) {
      return $this->empty($agencyPage ? t('Agency budgets') : $title, $o, $agencyPage);
    }
    $year = $this->store->year($fy);
    $stage = $year['stage'] ?? '';
    $level = (int) $o['level'];
    $content = [];
    $example = (bool) ($this->store->get($fy, $wb)['example'] ?? FALSE);
    $only = $o['only'];
    if ($page === 'landing' && in_array($only, ['all', 'cards'], TRUE)) {
      $content['cards'] = $this->keyCards($fy, $stage, $level);
      if ($cmp && $only === 'all') {
        $content['cards_compare'] = $this->section('glance', 'tbl_KeyFigures', $fy, $cmp, $level + 1, $stage, 'Key figures compared');
      }
    }
    $toc = [];
    foreach ($sections as $s) {
      [$swb, $table] = explode(':', $s);
      if ($only !== 'all' && $only !== $table) {
        continue;
      }
      $sec = $this->section($swb, $table, $fy, $cmp, $level, $stage);
      if ($sec) {
        $content[$table] = $sec;
        $toc[] = ['title' => $sec['#title'], 'url' => '#' . $sec['#id']];
        $example = $example || (bool) ($this->store->get($fy, $swb)['example'] ?? FALSE);
      }
    }
    if ($page === 'landing' && $only === 'all') {
      $content['chapters'] = $this->chapterLinks($level, $fy, $o);
    }
    if ($page === 'landing' && in_array($only, ['all', 'agencies'], TRUE)) {
      $content['agencies'] = $this->agencyGrid($fy, $stage, $level, $o, TRUE);
    }
    $intro = $only === 'all' ? ($year['texts'][$page]['text'] ?? '') : '';
    $h1 = $page === 'landing' ? 'FY' . $fy . ' ' . $stage . ' Budget' : $title;
    return [
      '#theme' => 'mbb_page',
      '#mode' => $o['mode'],
      '#jump' => $pageMode && $page === 'landing' ? $this->jump($fy, NULL, $o) : NULL,
      '#title' => $o['h1'] ? $h1 : NULL,
      '#eyebrow' => ($o['h1'] || !empty($o['eyebrow'])) && $page !== 'landing' ? 'FY' . $fy . ' ' . $stage . ' Budget' : NULL,
      '#intro_title' => $page === 'landing' ? 'In plain words' : NULL,
      '#intro' => self::paragraphs($intro),
      '#level' => $level,
      '#picker' => $o['picker'] ? $this->picker($avail, $fy, $cmp, $preview, 'mbb-picker-' . $page) : NULL,
      '#banners' => $this->banners($example, $year, $preview, $o['fy'] ?? NULL),
      '#toc' => !$pageMode && $only === 'all' && count($toc) > 2 && $page !== 'landing' ? $toc : [],
      '#content' => array_filter($content),
      '#attached' => ['library' => ['meck_budget_book/public']],
      '#cache' => self::cache(),
    ];
  }

  /**
   * /budget (1.2.0): the whole budget book on one page.
   *
   * Budget at a glance (#glance: plain-words intro and key figures), then
   * each chapter as a section with its anchor (#summaries, #revenue,
   * #expenditure, #capital, #appendices) holding its tables at H3 with the
   * same ids they had on the chapter pages, then Agencies (#agencies: the
   * Departments and Non-departmental cards, linking to the agency pages).
   * Everything is in the page (nothing is lazy-rendered), so find-in-page
   * and every anchor work.
   */
  private function buildBook(array $o): array {
    $publicBook = empty($o['in_block']);
    [$fy, $cmp, $avail, $preview] = $this->years($publicBook ? NULL : 'glance', $o['fy'], $o['compare'], (bool) $o['preview'], $o['fixed_fy']);
    if (!$fy) {
      return $this->empty(t('Budget'), $o, $publicBook);
    }
    $year = $this->store->year($fy);
    $stage = $year['stage'] ?? '';
    $h1 = 'FY' . $fy . ' ' . $stage . ' Budget';
    $example = (bool) ($this->store->get($fy, 'glance')['example'] ?? FALSE);
    $content = [];
    $glance = array_filter([
      'cards' => $this->keyCards($fy, $stage, 3, 'Key figures'),
      'compare' => $cmp ? $this->section('glance', 'tbl_KeyFigures', $fy, $cmp, 3, $stage, 'Key figures compared') : NULL,
    ]);
    $content['glance'] = [
      '#theme' => 'mbb_chapter', '#id' => 'glance', '#title' => 'Budget at a glance',
      '#intro_title' => 'In plain words', '#intro' => self::paragraphs($year['texts']['landing']['text'] ?? ''),
      '#content' => $glance, '#empty' => $glance ? '' : 'No key figures have been published for this year yet.', '#top_title' => $h1,
    ];
    $shift = max(0, (int) ($o['chapter_level'] ?? 2) - 2);
    $cmeta = new BubbleableMetadata();
    // 1.9.0: the Introduction (text sections and the Budget Roadmap), right
    // after Budget at a glance; only when the year has something in it.
    $intro = $this->introChapter($year, $fy, $h1, $shift, $o, $cmeta);
    if ($intro) {
      $content['introduction'] = $intro;
    }
    // 1.7.0: Budget documents, right after (only when it has something to
    // show). 1.9.0: the timeline chapter is the Roadmap, in the Introduction.
    $extra = [];
    foreach (ComponentChapters::build($year, $h1, $shift, $cmeta, ['process']) as $k => $chap) {
      $content[$k] = $chap;
      $extra[] = ['title' => $chap['#title'], 'url' => '#' . $chap['#id']];
    }
    $tocs = [];
    foreach (self::CHAPTERS as $p) {
      [$title, , $sections] = Spec::PAGES[$p];
      $secs = [];
      $tocs[$p] = [];
      foreach ($sections as $sp) {
        [$swb, $table] = explode(':', $sp);
        // 1.8.6: Staff summary and Staff changes are one table, Staff by
        // agency (not in compare view, which keeps both tables).
        if (!$cmp && $table === 'tbl_StaffChanges' && isset($secs['tbl_StaffSummary']['#staff'])) {
          continue;
        }
        $sec = !$cmp && $table === 'tbl_StaffSummary' ? $this->staffSection($fy, $stage, 3) : NULL;
        $sec = $sec ?? $this->section($swb, $table, $fy, $cmp, 3, $stage);
        if ($sec) {
          $secs[$table] = $sec;
          $tocs[$p][] = ['title' => $sec['#title'], 'url' => '#' . $sec['#id']];
          $example = $example || (bool) ($this->store->get($fy, $swb)['example'] ?? FALSE);
        }
      }
      $content[$p] = [
        '#theme' => 'mbb_chapter', '#id' => $p, '#title' => $title,
        '#intro' => self::paragraphs($year['texts'][$p]['text'] ?? ''),
        '#content' => $secs, '#empty' => $secs ? '' : 'No figures have been published for this chapter yet.', '#top_title' => $h1,
      ];
    }
    $grid = $this->agencyGrid($fy, $stage, 2, $o, TRUE);
    if ($grid) {
      $content['agencies'] = ['#title' => 'Agencies', '#top_title' => $h1] + $grid;
    }
    $nav = $this->chapterNav('book', $tocs, $fy, $o, NULL, $this->introNav($year, $fy, $o, TRUE, NULL));
    $nav['#side']['#after_glance'] = $extra;
    $build = $nav + [
      '#theme' => 'mbb_page',
      '#mode' => 'page',
      '#jump' => $this->jump($fy, NULL, $o),
      '#title' => $o['h1'] ? $h1 : NULL,
      // 1.10.0: the year's subtitle (Text to check > Landing page), under
      // the title on /budget.
      // 1.17.0 (Mike, Dec. 7, 2026): like the standard pages, the title
      // always has a line under it; with no subtitle set, the fiscal year's
      // dates (County fiscal years run July 1 to June 30).
      '#subtitle' => $o['h1'] && $publicBook ? (trim((string) ($year['texts']['landing']['subtitle'] ?? '')) ?: sprintf("Mecklenburg County's budget for fiscal year %d, July 1, %d, to June 30, %d.", $fy, $fy - 1, $fy)) : '',
      '#title_level' => (int) ($o['title_level'] ?? 1),
      '#in_block' => !empty($o['in_block']),
      '#level' => 2,
      '#picker' => $o['picker'] ? $this->picker($avail, $fy, $cmp, $preview, 'mbb-picker-landing') : NULL,
      '#banners' => $this->banners($example, $year, $preview, $o['fy'] ?? NULL),
      '#content' => $content,
      '#attached' => ['library' => ['meck_budget_book/public']],
      '#cache' => self::cache(),
    ];
    BubbleableMetadata::createFromRenderArray($build)->merge($cmeta)->applyTo($build);
    // 1.4.1 Budget book block: chapter headings one level below the block's
    // heading (or at its level when the title is hidden). /budget used H1
    // for the title and H2 for chapters; the look does not change. (1.7.0:
    // the component chapters already have their level; the shift only sets
    // #shift on their mbb_chapter wrapper, which prints no heading.)
    if ($shift > 0) {
      self::shift($build, $shift);
    }
    return $build;
  }

  /**
   * Moves the book's headings $by levels down (1.4.1; capped at H6). The
   * templates take #shift; the key figure card heading is an html_tag.
   */
  private static function shift(array &$el, int $by): void {
    if (in_array($el['#theme'] ?? NULL, ['mbb_chapter', 'mbb_section', 'mbb_agency_grid', 'mbb_links', 'mbb_side'], TRUE)) {
      $el['#shift'] = $by;
    }
    if (($el['#type'] ?? NULL) === 'html_tag' && preg_match('/^h([1-6])$/', (string) ($el['#tag'] ?? ''), $m)) {
      $el['#tag'] = 'h' . min(6, (int) $m[1] + $by);
    }
    foreach ($el as $k => &$v) {
      if (is_array($v) && !in_array($k, ['#attached', '#cache', '#attributes', '#table', '#items', '#groups', '#years'], TRUE)) {
        self::shift($v, $by);
      }
    }
  }

  /**
   * Notice banners (example data, draft preview).
   */
  private function banners(bool $example, ?array $year, bool $preview, mixed $asked = NULL, string $name = ''): array {
    $out = [];
    if ($year && is_numeric($asked) && (int) $asked !== (int) $year['fy']) {
      $out[] = ['type' => 'missing', 'strong' => 'FY' . (int) $asked . ' is not available here.', 'text' => ($name !== '' ? $name . ' has' : 'This page has') . ' no FY' . (int) $asked . ' budget, so FY' . $year['fy'] . ' is shown. Use the year picker to choose another year.'];
    }
    if ($example) {
      $out[] = ['type' => 'example', 'strong' => 'Example data for testing.', 'text' => 'These are not official county budget figures.'];
    }
    if ($year && $year['status'] !== 'published') {
      $out[] = ['type' => 'draft', 'strong' => 'Draft preview.', 'text' => 'FY' . $year['fy'] . ' is not published. Only budget editors can see this.'];
    }
    return $out;
  }

  /**
   * Text with blank lines between paragraphs.
   */
  public static function paragraphs(string $text): array {
    $text = trim(str_replace("\r", '', $text));
    return $text === '' ? [] : array_values(array_filter(array_map('trim', preg_split('/\n\s*\n/', $text))));
  }

  /**
   * "Nothing published yet" page.
   */
  private function empty(string|\Stringable $title, array $o, bool $annual = FALSE): array {
    $message = $annual
      ? t('No annual budget has been published yet.')
      : t('No budget figures have been published for this page yet.');
    return [
      '#theme' => 'mbb_page',
      '#mode' => $o['mode'] ?? 'block',
      '#title' => $o['h1'] ? $title : NULL,
      // 1.19.0: the Budget book block's Heading level here too (it was
      // always H1, a second H1 on a page whose title shows).
      '#title_level' => (int) ($o['title_level'] ?? 1),
      '#level' => (int) $o['level'],
      '#content' => ['msg' =>['#markup' => '<p class="mbb-empty">' . $message . '</p>']],
      '#attached' => ['library' => ['meck_budget_book/public']],
      '#cache' => self::cache(),
    ];
  }

  /**
   * Links keep the chosen year when moving between pages.
   */
  private function link(string $route, array $params, int $fy, array $o): string {
    $q = [];
    if ($o['fy'] && (int) $o['fy'] === $fy) {
      $q['fy'] = $fy;
    }
    if (!empty($o['preview'])) {
      $q['fy'] = $fy;
      $q['preview'] = 1;
    }
    // toString(TRUE): no early rendering; the URL's cacheability metadata is
    // collected and added to the page or block render array (applyLinks()).
    $url = ($route === self::BOOK ? self::bookUrl(['query' => $q]) : Url::fromRoute($route, $params, ['query' => $q]))->toString(TRUE);
    $this->links = ($this->links ?? new BubbleableMetadata())->merge(BubbleableMetadata::createFromObject($url));
    return $url->getGeneratedUrl();
  }

  /**
   * Adds the cacheability metadata of generated links to a render array.
   */
  private function applyLinks(?array $build): ?array {
    if ($build !== NULL && $this->links !== NULL) {
      BubbleableMetadata::createFromRenderArray($build)->merge($this->links)->applyTo($build);
    }
    $this->links = NULL;
    return $build;
  }

  /**
   * Chapters in book order. Since 1.2.0 each is a section of /budget with
   * its key as the anchor (/budget#revenue); Agencies (#agencies) is last.
   */
  public const CHAPTERS = ['summaries', 'revenue', 'expenditure', 'capital', 'appendices'];

  /**
   * Where a chapter is (1.2.0): /budget with the chapter anchor, or /budget
   * itself for Budget at a glance. Used by the admin screens.
   */
  public static function chapterUrl(string $page, array $query = []): Url {
    $opts = ['query' => $query];
    if ($page !== 'landing') {
      $opts['fragment'] = $page;
    }
    return self::bookUrl($opts);
  }

  /**
   * The public budget book path.
   */
  public const BOOK_PATH = '/budget';

  /**
   * The public budget book route.
   */
  private const BOOK = 'meck_budget_book.book';

  /**
   * The URL of the public budget book.
   */
  public static function bookUrl(array $options = []): Url {
    return Url::fromRoute(self::BOOK, [], $options);
  }

  /**
   * "Download the data" (1.6.0): the year's all-departments file as JSON
   * and as CSV, at the bottom of the Budget book block. Only for
   * published years (the feed has no drafts).
   */
  public function downloads(int $fy, int $level): ?array {
    $year = $this->store->year($fy);
    if (!$year || $year['status'] !== 'published') {
      return NULL;
    }
    $level = max(2, min(6, $level));
    $json = Url::fromRoute('meck_budget_book.api.departments_all', ['year' => 'fy' . $fy], ['query' => ['download' => 1]])->toString(TRUE);
    $csv = Url::fromRoute('meck_budget_book.api.departments_csv', ['year' => 'fy' . $fy])->toString(TRUE);
    $this->links = ($this->links ?? new BubbleableMetadata())->merge(BubbleableMetadata::createFromObject($json))->merge(BubbleableMetadata::createFromObject($csv));
    $e = fn(string $v) => htmlspecialchars($v, ENT_QUOTES);
    $stage = strtolower((string) ($year['stage'] ?? ''));
    $build = [
      '#markup' => '<section class="mbb-downloads" id="download" aria-labelledby="mbb-downloads-h">'
        . '<h' . $level . ' id="mbb-downloads-h" class="mbb-h mbb-chap__h meckco-heading-2">Download the data</h' . $level . '>'
        . '<p>Every department’s FY' . $fy . ' ' . $e($stage) . ' budget figures from this book, in one file. The JSON file has the same data as the budget feed; the CSV file has one figure per row and opens in Excel.</p>'
        . '<ul class="meck-buttons mbb-downloads__list">'
        . '<li><a class="meck-button meck-button--white meck-button--orange mbb-btn" href="' . $e($json->getGeneratedUrl()) . '" download="' . Feed::fileName($fy, 'json') . '" type="application/json">Download FY' . $fy . ' budget data (JSON)</a></li>'
        . '<li><a class="meck-button meck-button--white meck-button--orange mbb-btn" href="' . $e($csv->getGeneratedUrl()) . '" download="' . Feed::fileName($fy, 'csv') . '" type="text/csv">Download FY' . $fy . ' budget data (CSV, opens in Excel)</a></li>'
        . '</ul></section>',
    ];
    return $this->applyLinks($build);
  }

  /**
   * The "Budget chapters" link cards (Budget book block only since 1.2.0;
   * on /budget the Contents list does this job).
   */
  private function chapterLinks(int $level, int $fy, array $o): array {
    $items = [];
    foreach (self::CHAPTERS as $p) {
      $items[] = ['title' => Spec::PAGES[$p][0], 'url' => $this->link(self::BOOK, [], $fy, $o) . '#' . $p];
    }
    // Agencies is the last chapter, as in the Contents nav (1.1.3).
    // Non-departmental is listed with the agencies.
    if ($this->agencyList($fy, $o)) {
      $items[] = ['title' => 'Agencies', 'url' => $this->link(self::BOOK, [], $fy, $o) . '#agencies'];
    }
    return ['#theme' => 'mbb_links', '#id' => 'mbb-chapters', '#title' => 'Budget chapters', '#level' => $level, '#items' => $items, '#cards' => TRUE];
  }

  /**
   * Total expense in a budget block (the first 6 line items), or NULL.
   */
  private static function expense(array $block, string $y): ?float {
    $v = NULL;
    foreach (array_slice(Spec::schema()['lists']['LineItems'], 0, 6) as $l) {
      if (is_numeric($block[$l][$y] ?? NULL)) {
        $v = ($v ?? 0) + (float) $block[$l][$y];
      }
    }
    return $v;
  }

  /**
   * Agency summaries for admin screens (Manage agencies), keyed by slug.
   */
  public function agencySummaries(int $fy): array {
    $keep = $this->links;
    $y = $this->store->year($fy);
    $list = $y ? $this->agencyList($fy, ['fy' => $fy, 'preview' => $y['status'] !== 'published']) : [];
    $this->links = $keep;
    return $list;
  }

  /**
   * Every department with an imported workbook in a year: the county
   * departments A to Z, then Non-departmental last (1.1.4).
   *
   * Each item: slug, name, total (Agency total expense, else the sum of its
   * programs), programs (count), names (program names, in page order), ft
   * (full-time positions or NULL), focus (area), nondept (bool) and url.
   */
  private function agencyList(int $fy, array $o): array {
    $key = $fy . '|' . (int) !empty($o['preview']) . '|' . (int) ($o['fy'] ?? 0);
    if (isset($this->agencyMemo[$key])) {
      return $this->agencyMemo[$key];
    }
    $year = $this->store->year($fy);
    $have = $this->store->items($fy);
    $out = [];
    foreach ($year['departments'] ?? [] as $d) {
      $slug = (string) $d['slug'];
      if (!isset($have['agency:' . $slug])) {
        continue;
      }
      $blocks = $this->store->get($fy, 'agency:' . $slug)['data']['tables']['blocks'] ?? [];
      $total = $blocks['Agency total'] ?? [];
      $progs = array_diff_key($blocks, ['Agency total' => 1]);
      $sum = self::expense($total, 'Budget year');
      $ft = is_numeric($total['FT positions']['Budget year'] ?? NULL) ? (float) $total['FT positions']['Budget year'] : NULL;
      if (!$total) {
        foreach ($progs as $b) {
          $e = self::expense($b, 'Budget year');
          $sum = $e === NULL ? $sum : ($sum ?? 0) + $e;
          if (is_numeric($b['FT positions']['Budget year'] ?? NULL)) {
            $ft = ($ft ?? 0) + (float) $b['FT positions']['Budget year'];
          }
        }
      }
      $nd = ($d['kind'] ?? '') === 'nondept';
      $name = $nd ? 'Non-departmental' : str_replace("'", '’', (string) $d['name']);
      $out[$slug] = [
        'slug' => $slug,
        'name' => $name,
        'nondept' => $nd,
        'total' => $sum,
        'programs' => count($progs),
        'names' => array_map('strval', array_keys($progs)),
        'ft' => $ft,
        'focus' => Spec::focus($d),
        'url' => $this->link('meck_budget_book.agency', ['slug' => $slug], $fy, $o),
      ];
    }
    uasort($out, fn($a, $b) => [$a['nondept'], strnatcasecmp($a['name'], $b['name'])] <=> [$b['nondept'], 0]);
    return $this->agencyMemo[$key] = $out;
  }

  /**
   * 1.14.0: the non-County agencies of a year: one per Non-departmental
   * program, in workbook order. Each: slug, name, raw (the program name in
   * the workbook), total (its expense), ft, url, n (its number on the
   * Non-departmental page). Empty when the year has no Non-departmental
   * workbook.
   */
  private function nonCountyList(int $fy, array $o): array {
    $nd = NULL;
    foreach ($this->agencyList($fy, $o) as $a) {
      if ($a['nondept']) {
        $nd = $a;
      }
    }
    if (!$nd) {
      return [];
    }
    $blocks = $this->store->get($fy, 'agency:' . $nd['slug'])['data']['tables']['blocks'] ?? [];
    $out = [];
    $n = 0;
    foreach ($blocks as $pname => $b) {
      if ($pname === 'Agency total') {
        continue;
      }
      $n++;
      $name = Spec::programName((string) $pname);
      $slug = Spec::slug($name);
      if ($slug === '' || isset($out[$slug])) {
        continue;
      }
      $out[$slug] = [
        'slug' => $slug,
        'name' => $name,
        'raw' => (string) $pname,
        'total' => self::expense($b, 'Budget year'),
        'ft' => is_numeric($b['FT positions']['Budget year'] ?? NULL) ? (float) $b['FT positions']['Budget year'] : NULL,
        'url' => $this->link('meck_budget_book.noncounty', ['slug' => $slug], $fy, $o),
        'n' => $n,
        'group' => NdpGroups::of($this->store->year($fy), $slug),
      ];
    }
    return $out;
  }

  /**
   * 1.14.0: "Jump to a Non-departmental budget" on a program's page: the
   * same bar as the agency one, over the non-County agencies (previous and
   * next wrap round), with Full approved budget.
   */
  private function nonCountyJump(int $fy, string $current, array $o): ?array {
    $list = $this->nonCountyList($fy, $o);
    if (!$list) {
      return NULL;
    }
    $items = [];
    foreach ($list as $a) {
      $items[] = ['slug' => $a['slug'], 'name' => $a['name'], 'url' => $a['url'], 'amt' => $a['total'] === NULL ? '' : Format::short($a['total'], 'money'), 'nondept' => FALSE];
    }
    $prev = $next = NULL;
    $keys = array_keys($list);
    $i = array_search($current, $keys, TRUE);
    if ($i !== FALSE && count($items) > 1) {
      $p = $items[($i - 1 + count($items)) % count($items)];
      $nx = $items[($i + 1) % count($items)];
      $prev = ['name' => $p['name'], 'url' => $p['url']];
      $next = ['name' => $nx['name'], 'url' => $nx['url']];
    }
    $hidden = [];
    if (!empty($o['preview'])) {
      $hidden = ['fy' => $fy, 'preview' => 1];
    }
    elseif ($o['fy'] && (int) $o['fy'] === $fy) {
      $hidden = ['fy' => $fy];
    }
    $action = Url::fromRoute('meck_budget_book.noncounty_jump')->toString(TRUE);
    $this->links = ($this->links ?? new BubbleableMetadata())->merge(BubbleableMetadata::createFromObject($action));
    return [
      '#theme' => 'mbb_jump',
      '#action' => $action->getGeneratedUrl(),
      '#items' => $items,
      '#departments' => count($items),
      '#has_nondept' => FALSE,
      '#current' => $current,
      '#prev' => $prev,
      '#next' => $next,
      '#hidden' => $hidden,
      '#book_url' => $this->link(self::BOOK, [], $fy, $o),
      '#kind' => 'noncounty',
    ];
  }

  /**
   * "Jump to an agency": a GET form with a select and a Go button that
   * js/mbb-jump.js turns into a combobox; previous and next agency links
   * when $current is set. Order: departments A to Z, then Non-departmental
   * last (wrapping around). Since 1.6.1 an agency page also gets a "Full
   * approved budget" button (book_url) to that year's /budget.
   */
  private function jump(int $fy, ?string $current, array $o): ?array {
    $list = $this->agencyList($fy, $o);
    if (!$list) {
      return NULL;
    }
    $items = [];
    foreach ($list as $a) {
      $items[] = ['slug' => $a['slug'], 'name' => $a['name'], 'url' => $a['url'], 'amt' => $a['total'] === NULL ? '' : Format::short($a['total'], 'money'), 'nondept' => $a['nondept']];
    }
    $ndept = count(array_filter($items, fn($i) => !$i['nondept']));
    $prev = $next = NULL;
    if ($current !== NULL && isset($list[$current]) && count($items) > 1) {
      $keys = array_keys($list);
      $i = array_search($current, $keys, TRUE);
      $p = $items[($i - 1 + count($items)) % count($items)];
      $n = $items[($i + 1) % count($items)];
      $prev = ['name' => $p['name'], 'url' => $p['url']];
      $next = ['name' => $n['name'], 'url' => $n['url']];
    }
    $hidden = [];
    if (!empty($o['preview'])) {
      $hidden = ['fy' => $fy, 'preview' => 1];
    }
    elseif ($o['fy'] && (int) $o['fy'] === $fy) {
      $hidden = ['fy' => $fy];
    }
    // 1.6.1: on an agency page, "Full approved budget" goes to that year's
    // /budget (same year rules as every book link, see link()).
    $book = $current !== NULL && isset($list[$current]) ? $this->link(self::BOOK, [], $fy, $o) : NULL;
    $action = Url::fromRoute('meck_budget_book.jump')->toString(TRUE);
    $this->links = ($this->links ?? new BubbleableMetadata())->merge(BubbleableMetadata::createFromObject($action));
    return [
      '#theme' => 'mbb_jump',
      '#action' => $action->getGeneratedUrl(),
      '#items' => $items,
      '#departments' => $ndept,
      '#has_nondept' => $ndept < count($items),
      '#current' => $current,
      '#prev' => $prev,
      '#next' => $next,
      '#hidden' => $hidden,
      '#book_url' => $book,
    ];
  }

  /**
   * The "Agency budgets" cards on Budget at a glance.
   *
   * Two parts (1.1.4): "Departments" (the county departments, with the
   * filter, sort and service-area groups) and then "Non-departmental" (one
   * card for the Non-departmental page with its total).
   *
   * On the page (not in blocks) the cards are grouped under the FY2027
   * Balanced Scorecard focus areas plus "Internal services". js/mbb.js adds
   * the filter and the sort toggle: "By service area" (this grouped view, the
   * default), "A–Z" and "Largest" (one flat list).
   */
  private function agencyGrid(int $fy, string $stage, int $level, array $o, bool $grouped): ?array {
    $all = $this->agencyList($fy, $o);
    if (!$all) {
      return NULL;
    }
    $list = array_filter($all, fn($a) => !$a['nondept']);
    $nd = array_values(array_filter($all, fn($a) => $a['nondept']));
    $max = max(1.0, ...array_map(fn($a) => (float) $a['total'], array_values($all)));
    // 1.14.0: one card per non-County agency (Non-departmental program),
    // its bar scaled among them.
    $nc = [];
    $ncl = $this->nonCountyList($fy, $o);
    // 1.15.0: cards under their Non-departmental group (NdpGroups).
    $ncg = [];
    foreach (NdpGroups::GROUPS as $gk => [$gt, $gi]) {
      $ncg[$gk] = ['key' => $gk, 'title' => $gt, 'intro' => $gi, 'id' => 'agencies-ndp-' . $gk, 'items' => []];
    }
    $ncmax = max(1.0, ...array_map(fn($a) => abs((float) $a['total']), array_values($ncl) ?: [['total' => 1]]));
    foreach ($ncl as $a) {
      $ft = $a['ft'];
      $ncg[$a['group']]['items'][] = $nc[] = [
        'name' => $a['name'],
        'url' => $a['url'],
        'amt' => $a['total'] === NULL ? 'No total' : Format::short($a['total'], 'money'),
        'total' => (float) $a['total'],
        'meta' => $ft ? Format::value($ft, 'count') . ' full-time ' . ($ft == 1 ? 'position' : 'positions') : 'No County full-time positions',
        'pct' => number_format(max(1.5, 100 * abs((float) $a['total']) / $ncmax), 1, '.', ''),
      ];
    }
    $card = function (array $a) use ($max): array {
      $ft = $a['ft'];
      return [
        'name' => $a['name'],
        'url' => $a['url'],
        'amt' => $a['total'] === NULL ? 'No total' : Format::short($a['total'], 'money'),
        'total' => (float) $a['total'],
        'meta' => $a['programs'] . ' ' . ($a['programs'] === 1 ? 'program' : 'programs') . ' · '
          . ($ft ? Format::value($ft, 'count') . ' full-time ' . ($ft == 1 ? 'position' : 'positions') : 'No County full-time positions'),
        'pct' => number_format(max(1.5, 100 * (float) $a['total'] / $max), 1, '.', ''),
      ];
    };
    $groups = [];
    if ($grouped) {
      foreach (Spec::FOCUS_AREAS as $area => $icon) {
        $groups[$area] = ['title' => $area, 'icon' => $icon, 'id' => 'mbb-ag-' . Spec::slug($area), 'items' => []];
      }
      foreach ($list as $a) {
        $groups[$a['focus']]['items'][] = $card($a);
      }
      $groups = array_values(array_filter($groups, fn($g) => $g['items']));
    }
    else {
      $groups[] = ['title' => '', 'icon' => '', 'id' => 'mbb-ag-all', 'items' => array_map($card, array_values($list))];
    }
    return [
      '#theme' => 'mbb_agency_grid',
      '#id' => 'agencies',
      '#level' => $level,
      '#title' => 'Agency budgets',
      '#intro' => 'Each card shows the agency’s FY' . $fy . ' ' . strtolower($stage) . ' budget. Choose a card for its programs, positions and funding changes. County departments come first, then the Non-departmental budgets.',
      '#groups' => $groups,
      '#grouped' => $grouped,
      '#count' => count($list),
      '#nondept' => $nd && !$nc ? $card($nd[0]) + ['intro' => 'Countywide costs budgeted outside the county departments, in ' . $nd[0]['programs'] . ' programs.'] : NULL,
      '#noncounty' => $nc,
      '#noncounty_groups' => array_values(array_filter($ncg, fn($g) => $g['items'])),
      '#noncounty_intro' => $nc && $nd ? 'Countywide costs and outside funding budgeted outside the County departments: ' . Format::short($nd[0]['total'], 'money') . ' in all, in ' . count($nc) . ' budgets. Choose a card for its budget.' : '',
    ];
  }

  /**
   * Left nav (Contents) and phone bar text on /budget and agency pages.
   *
   * Every chapter in book order, then (1.14.0) two plain links: Department
   * Budgets and (1.15.0) Non-departmental Budgets, the card groups on
   * /budget. No
   * agency or program names (the Agencies chapter and its sub-sections are
   * gone). Since 1.2.0 the chapters are sections of /budget:
   * on /budget ($page 'book', $tocs = the sections shown, by chapter) every
   * link is an in-page anchor, so the lists open and close as the reader
   * scrolls; on an agency page ($page NULL) chapter links go to
   * /budget#chapter and /budget#section, Agencies holds the page and the
   * agency has aria-current="page".
   */
  private function chapterNav(?string $page, array $tocs, int $fy, array $o, ?string $agency = NULL, ?array $intro = NULL): array {
    $book = $page === 'book';
    $glance = $this->link(self::BOOK, [], $fy, $o);
    $base = $book ? '' : $glance;
    $chapters = [];
    // 1.9.0: the Introduction comes first (mbb-side prints it before the
    // flat links that follow Budget at a glance).
    if ($intro) {
      $chapters[] = $intro;
    }
    foreach (self::CHAPTERS as $p) {
      $secs = [];
      if ($book) {
        $secs = $tocs[$p] ?? [];
      }
      else {
        foreach (Spec::PAGES[$p][2] as $sp) {
          [$swb, $table] = explode(':', $sp);
          // 1.8.6: /budget shows Staff by agency (one table) at Staff
          // summary's anchor; Staff changes has no section of its own.
          if ($table === 'tbl_StaffChanges') {
            continue;
          }
          $t = Spec::table($swb, $table);
          $title = $table === 'tbl_StaffSummary' ? 'Staff by agency' : ($t['display']['title'] ?? $table);
          $secs[] = ['title' => $title, 'url' => $base . '#mbb-' . strtolower(str_replace('tbl_', '', $table))];
        }
      }
      $chapters[] = ['key' => $p, 'title' => Spec::PAGES[$p][0], 'url' => $base . '#' . $p, 'current' => FALSE, 'sections' => $secs];
    }
    // 1.14.0: two plain in-page links in place of the Agencies chapter:
    // Department Budgets and Non-departmental Budgets (1.15.0; the card
    // groups on /budget). No department or program names in the nav.
    $agencies = $this->agencyList($fy, $o);
    if ($agencies) {
      if (array_filter($agencies, fn($a) => !$a['nondept'])) {
        $chapters[] = ['key' => 'departments', 'title' => 'Department Budgets', 'url' => $base . '#agencies-departments', 'plain' => TRUE, 'current' => FALSE, 'sections' => []];
      }
      if ($this->nonCountyList($fy, $o)) {
        $chapters[] = ['key' => 'noncounty', 'title' => 'Non-departmental Budgets', 'url' => $base . '#agencies-nondept', 'plain' => TRUE, 'current' => FALSE, 'sections' => []];
      }
    }
    $where = 'Budget at a glance';
    if (!$book) {
      $where = $agency !== NULL && isset($agencies[$agency]) ? $agencies[$agency]['name'] : ($page === 'intro' ? 'Introduction' : 'Agencies');
    }
    return [
      '#side' => ['#theme' => 'mbb_side', '#chapters' => $chapters, '#glance_url' => $book ? '#glance' : $glance],
      '#where' => $where,
    ];
  }

  /**
   * Left nav (Contents) on an agency page (1.6.1).
   *
   * A flat list of in-page links to the sections this build of the page
   * actually has, in page order: At a glance, Budget overview, Position
   * summary, Total expense over three years, Programs (one link, not each
   * program) and Major funding adjustments. Compare-year pages have no
   * Position summary or Total expense chart, so those links drop out. No
   * chapter or other-agency links: the Jump bar has "Full approved budget"
   * and previous / next for that. /budget keeps chapterNav().
   */
  private function agencyNav(array $content, string $name): array {
    $titles = [
      'cards' => ['mbb-agency-cards', 'At a glance'],
      'overview' => ['mbb-budget-overview', 'Budget overview'],
      'positions' => ['mbb-positions', 'Position summary'],
      'trend' => ['mbb-expense-trend', 'Total expense over three years'],
      'programs' => ['mbb-programs', 'Programs'],
      'adjustments' => ['mbb-adjustments', 'Major funding adjustments'],
    ];
    $items = [];
    foreach ($titles as $key => [$id, $title]) {
      if (!empty($content[$key])) {
        // Prefer the id the section really renders with.
        $real = $content[$key]['#id'] ?? $content[$key]['#props']['id'] ?? $id;
        $items[] = ['title' => $content[$key]['#title'] ?? $title, 'url' => '#' . $real];
      }
    }
    if (!$items) {
      return [];
    }
    return [
      '#side' => ['#theme' => 'mbb_side', '#items' => $items, '#label' => t('Agency contents')],
      '#where' => $name,
    ];
  }

  /**
   * An agency (or Non-departmental) page.
   *
   * 1.14.0: with $o['program'] (a Non-departmental program name) and
   * $o['program_slug'], a non-County agency page: that program's block in
   * place of the Agency total, no Programs list, its own name, the
   * non-County jump bar, and a note that it is part of the Non-departmental
   * budget.
   */
  private function buildAgency(string $slug, array $o = []): ?array {
    $o += ['fy' => NULL, 'compare' => NULL, 'preview' => FALSE, 'level' => 2, 'h1' => TRUE, 'picker' => TRUE, 'only' => 'all', 'fixed_fy' => NULL, 'mode' => 'block', 'program' => NULL, 'program_slug' => NULL];
    $prog = $o['program'] !== NULL ? (string) $o['program'] : NULL;
    $dept = $this->store->department($slug);
    if (!$dept) {
      return NULL;
    }
    $item = 'agency:' . $slug;
    [$fy, $cmp, $avail, $preview] = $this->years($item, $o['fy'], $o['compare'], (bool) $o['preview'], $o['fixed_fy']);
    $name = ($dept['kind'] ?? '') === 'nondept' ? 'Non-departmental' : $dept['name'];
    if (!$fy) {
      return $this->empty($name, $o);
    }
    // 1.4.0: the name printed in the selected year's book.
    $dept = $this->store->department($slug, (int) $fy) ?? $dept;
    $name = ($dept['kind'] ?? '') === 'nondept' ? 'Non-departmental' : $dept['name'];
    if ($prog !== NULL) {
      $name = Spec::programName($prog);
    }
    $year = $this->store->year($fy);
    $stage = $year['stage'] ?? '';
    $set = $this->store->get($fy, $item);
    $data = $set['data']['tables'];
    $level = (int) $o['level'];
    $lines = Spec::schema()['lists']['LineItems'];
    $yrs = ['Two years prior', 'Prior year', 'Budget year'];
    $total = $data['blocks']['Agency total'] ?? [];
    if ($prog !== NULL) {
      if (!isset($data['blocks'][$prog])) {
        return NULL;
      }
      $total = $data['blocks'][$prog];
    }
    $sum = function (array $block, array $which, string $y): ?float {
      $v = NULL;
      foreach ($which as $l) {
        if (is_numeric($block[$l][$y] ?? NULL)) {
          $v = ($v ?? 0) + $block[$l][$y];
        }
      }
      return $v;
    };
    $exp = array_slice($lines, 0, 6);
    $rev = array_slice($lines, 6, 4);
    $content = [];
    $te = fn($b, $y) => $sum($b, $exp, $y);
    $tr = fn($b, $y) => $sum($b, $rev, $y);
    $net = fn($b, $y) => ($te($b, $y) === NULL && $tr($b, $y) === NULL) ? NULL : (float) $te($b, $y) - (float) $tr($b, $y);
    // Cards.
    $cards = [
      $this->card('Total expense', $te($total, 'Budget year'), $te($total, 'Prior year'), 'money', $fy, 0),
      $this->card('Net county dollars', $net($total, 'Budget year'), $net($total, 'Prior year'), 'money', $fy, 1),
      $this->card('Full-time positions', $total['FT positions']['Budget year'] ?? 0, $total['FT positions']['Prior year'] ?? NULL, 'count', $fy, 2),
    ];
    if ($o['only'] === 'all' || $o['only'] === 'cards') {
      $content['cards'] = $this->cards($cards, 'mbb-agency-cards', 'At a glance', $level);
    }
    $head = [['text' => 'Line item']];
    foreach ($yrs as $y) {
      $head[] = ['text' => Spec::headerLabel($y, $fy, $stage), 'num' => TRUE];
    }
    $row = function (string $label, array $vals, string $kind = 'money', string $class = '') use ($head): array {
      $cells = [['text' => $label, 'th' => TRUE, 'label' => 'Line item']];
      foreach (array_values($vals) as $i => $v) {
        $cells[] = ['text' => Format::value($v, $kind), 'label' => $head[$i + 1]['text'], 'num' => TRUE];
      }
      return ['cells' => $cells, 'class' => $class];
    };
    $overview = function (array $b, bool $full = TRUE) use ($row, $yrs, $exp, $rev, $te, $tr, $net, $head): array {
      $body = [];
      if ($full) {
        $body[] = ['group' => 'Expenses', 'span' => 4];
        foreach ($exp as $l) {
          $body[] = $row($l, array_map(fn($y) => $b[$l][$y] ?? NULL, $yrs));
        }
      }
      $body[] = $row('Total expense', array_map(fn($y) => $te($b, $y), $yrs), 'money', 'mbb-row--total');
      if ($full) {
        $body[] = ['group' => 'Revenues', 'span' => 4];
        foreach ($rev as $l) {
          $body[] = $row($l, array_map(fn($y) => $b[$l][$y] ?? NULL, $yrs));
        }
      }
      $body[] = $row('Total revenue', array_map(fn($y) => $tr($b, $y), $yrs), 'money', 'mbb-row--total');
      $body[] = $row('Net county dollars', array_map(fn($y) => $net($b, $y), $yrs), 'money', 'mbb-row--total');
      if (!$full) {
        $body[] = $row('Full-time positions', array_map(fn($y) => $b['FT positions'][$y] ?? NULL, $yrs), 'count');
      }
      return ['head' => $head, 'body' => $body, 'foot' => [], 'grouped' => TRUE, 'count' => count($body)];
    };
    $sec = fn(string $id, string $title, array $view, string $caption, ?array $chart = NULL, string $note = '', int $lvl = 0) => [
      '#theme' => 'mbb_section', '#id' => $id, '#level' => $lvl ?: $level, '#title' => $title, '#table' => $view,
      '#caption' => $caption, '#chart' => $chart, '#chart_title' => $chart ? $caption : '', '#note' => $note, '#sortable' => FALSE,
    ];
    $want = fn(string $k) => $o['only'] === 'all' || $o['only'] === $k;
    if ($cmp && ($oset = $this->store->get($cmp, $item))) {
      $ob = $oset['data']['tables']['blocks'][$prog ?? 'Agency total'] ?? [];
      $a = min($fy, $cmp);
      $bfy = max($fy, $cmp);
      $A = $a === $fy ? $total : $ob;
      $B = $a === $fy ? $ob : $total;
      $chead = [['text' => 'Line item'], ['text' => 'FY' . $a, 'num' => TRUE], ['text' => 'FY' . $bfy, 'num' => TRUE], ['text' => 'Change', 'num' => TRUE], ['text' => '% change', 'num' => TRUE]];
      $crow = function (string $l, $x, $y, string $kind = 'money', string $class = '') use ($chead): array {
        return ['class' => $class, 'cells' => [
          ['text' => $l, 'th' => TRUE, 'label' => 'Line item'],
          ['text' => Format::value($x, $kind), 'label' => $chead[1]['text'], 'num' => TRUE],
          ['text' => Format::value($y, $kind), 'label' => $chead[2]['text'], 'num' => TRUE],
          ['text' => Format::diff($x, $y, $kind), 'label' => 'Change', 'num' => TRUE],
          ['text' => Format::pctChange($x, $y), 'label' => '% change', 'num' => TRUE],
        ]];
      };
      $body = [];
      foreach ($lines as $i => $l) {
        if ($i === 0) {
          $body[] = ['group' => 'Expenses', 'span' => 5];
        }
        if ($i === 6) {
          $body[] = $crow('Total expense', $te($A, 'Budget year'), $te($B, 'Budget year'), 'money', 'mbb-row--total');
          $body[] = ['group' => 'Revenues', 'span' => 5];
        }
        if ($i === 10) {
          $body[] = $crow('Total revenue', $tr($A, 'Budget year'), $tr($B, 'Budget year'), 'money', 'mbb-row--total');
          $body[] = $crow('Net county dollars', $net($A, 'Budget year'), $net($B, 'Budget year'), 'money', 'mbb-row--total');
          $body[] = ['group' => 'Positions', 'span' => 5];
        }
        $body[] = $crow($l, $A[$l]['Budget year'] ?? NULL, $B[$l]['Budget year'] ?? NULL, $i >= 10 ? 'count' : 'money');
      }
      if ($want('overview')) {
        $content['overview'] = $sec('mbb-budget-overview', 'Budget overview', ['head' => $chead, 'body' => $body, 'foot' => [], 'grouped' => TRUE, 'count' => 0], "Budget overview, FY$a compared with FY$bfy", NULL, 'Each column is that year\'s budget as adopted in its own budget book.');
      }
    }
    elseif ($want('overview')) {
      $content['overview'] = $sec('mbb-budget-overview', 'Budget overview', $overview($total), 'Budget overview, ' . $head[1]['text'] . ' to ' . $head[3]['text']);
      // Position summary: one row per year.
      $ph = [['text' => 'Fiscal year'], ['text' => 'Full-time', 'num' => TRUE], ['text' => 'Part-time', 'num' => TRUE], ['text' => 'Limited part-time', 'num' => TRUE]];
      $pb = [];
      foreach ($yrs as $i => $y) {
        $pb[] = ['class' => '', 'cells' => [
          ['text' => $head[$i + 1]['text'], 'th' => TRUE, 'label' => 'Fiscal year'],
          ['text' => Format::value($total['FT positions'][$y] ?? NULL, 'count'), 'label' => 'Full-time', 'num' => TRUE],
          ['text' => Format::value($total['PT positions'][$y] ?? NULL, 'count'), 'label' => 'Part-time', 'num' => TRUE],
          ['text' => Format::value($total['LPT positions'][$y] ?? NULL, 'count'), 'label' => 'Limited part-time', 'num' => TRUE],
        ]];
      }
      $content['positions'] = $sec('mbb-positions', 'Position summary', ['head' => $ph, 'body' => $pb, 'foot' => [], 'grouped' => FALSE, 'count' => 3], 'Position summary by fiscal year');
      $bars = [];
      foreach ($yrs as $i => $y) {
        if (($v = $te($total, $y)) !== NULL) {
          $bars[] = ['label' => $head[$i + 1]['text'], 'value' => $v];
        }
      }
      if ($bars) {
        $content['trend'] = [
          '#theme' => 'mbb_section', '#id' => 'mbb-expense-trend', '#level' => $level, '#title' => 'Total expense over three years',
          '#chart' => Tables::bars($bars, 'money', FALSE, FALSE), '#chart_title' => 'Total expense by fiscal year',
          '#note' => 'The same numbers are in the Total expense row of the Budget overview table above.',
        ];
      }
    }
    // Programs.
    $progs = $prog !== NULL ? [] : array_diff_key($data['blocks'] ?? [], ['Agency total' => 1]);
    if ($progs && $want('programs')) {
      $content['programs'] = ['#theme' => 'mbb_section', '#id' => 'mbb-programs', '#level' => $level, '#title' => 'Programs', '#note' => ''];
      $i = 0;
      foreach ($progs as $pname => $b) {
        if ($cmp && isset($oset)) {
          $obk = $oset['data']['tables']['blocks'][$pname] ?? [];
          $a = min($fy, $cmp);
          $A = $a === $fy ? $b : $obk;
          $B = $a === $fy ? $obk : $b;
          $view = ['head' => $chead, 'grouped' => FALSE, 'foot' => [], 'count' => 0, 'body' => [
            $crow('Total expense', $te($A, 'Budget year'), $te($B, 'Budget year')),
            $crow('Total revenue', $tr($A, 'Budget year'), $tr($B, 'Budget year')),
            $crow('Net county dollars', $net($A, 'Budget year'), $net($B, 'Budget year')),
            $crow('Full-time positions', $A['FT positions']['Budget year'] ?? NULL, $B['FT positions']['Budget year'] ?? NULL, 'count'),
          ]];
          $cap = "$pname, FY$a compared with FY" . max($fy, $cmp);
        }
        else {
          $view = $overview($b, FALSE);
          $cap = $pname . ', ' . $head[1]['text'] . ' to ' . $head[3]['text'];
        }
        $content['programs']['#children_items'][] = $sec('mbb-program-' . (++$i), $pname, $view, $cap, NULL, '', min(6, $level + 1));
      }
    }
    // Funding adjustments.
    $adj = $prog !== NULL ? [] : ($data['tbl_FundingAdjustments'] ?? []);
    if ($adj && $want('adjustments')) {
      $ah = [['text' => 'Adjustment'], ['text' => 'FT', 'num' => TRUE], ['text' => 'PT', 'num' => TRUE], ['text' => 'LPT', 'num' => TRUE], ['text' => 'County', 'num' => TRUE], ['text' => 'Total', 'num' => TRUE], ['text' => 'Description']];
      $ab = [];
      $groups = [];
      foreach ($adj as $r) {
        $groups[(string) ($r['Group'] ?? 'Other')][] = $r;
      }
      $notes = [];
      foreach ($groups as $g => $rs) {
        $ab[] = ['group' => $g, 'span' => 7];
        foreach ($rs as $r) {
          $label = (string) $r['Adjustment'];
          if (!empty($r['Footnote'])) {
            $notes[] = (string) $r['Footnote'];
            $label .= ' (note ' . count($notes) . ')';
          }
          $ab[] = ['class' => '', 'cells' => [
            ['text' => $label, 'th' => TRUE, 'label' => 'Adjustment'],
            ['text' => Format::value($r['FT'], 'count'), 'label' => 'FT', 'num' => TRUE],
            ['text' => Format::value($r['PT'], 'count'), 'label' => 'PT', 'num' => TRUE],
            ['text' => Format::value($r['LPT'], 'count'), 'label' => 'LPT', 'num' => TRUE],
            ['text' => Format::value($r['County'], 'money'), 'label' => 'County', 'num' => TRUE],
            ['text' => Format::value($r['Total'], 'money'), 'label' => 'Total', 'num' => TRUE],
            ['text' => (string) $r['Description'], 'label' => 'Description'],
          ]];
        }
      }
      $note = $cmp ? 'Funding adjustments are shown for FY' . $fy . ' only.' : '';
      $content['adjustments'] = $sec('mbb-adjustments', 'Major funding adjustments', ['head' => $ah, 'body' => $ab, 'foot' => [], 'grouped' => TRUE, 'count' => 0], 'Major funding adjustments, FY' . $fy, NULL, $note) + ['#footnotes' => $notes];
    }
    if ($prog !== NULL && $want('overview')) {
      // 1.14.0: where this budget sits in the book.
      $ndUrl = $this->link('meck_budget_book.agency', ['slug' => $slug], $fy, $o);
      $n = array_search($prog, array_keys(array_diff_key($data['blocks'] ?? [], ['Agency total' => 1])), TRUE);
      $content = ['part' => [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#attributes' => ['class' => ['mbb-part-of']],
        '#value' => t('<strong>@g.</strong> @d This budget is part of the County’s <a href=":nd">Non-departmental budget</a>.', [
          '@g' => NdpGroups::title($gk = NdpGroups::of($year, (string) $o['program_slug'])),
          '@d' => NdpGroups::GROUPS[$gk][1],
          ':nd' => $ndUrl . ($n === FALSE ? '' : '#mbb-program-' . ($n + 1)),
        ]),
      ]] + $content;
    }
    $content = array_filter($content);
    $nav = $o['mode'] === 'page' ? $this->agencyNav($content, $name) : [];
    $jump = NULL;
    if ($o['mode'] === 'page') {
      $jump = $prog !== NULL ? $this->nonCountyJump($fy, (string) $o['program_slug'], $o) : $this->jump($fy, $slug, $o);
    }
    return $nav + [
      '#theme' => 'mbb_page',
      '#mode' => $o['mode'],
      '#jump' => $jump,
      '#title' => $o['h1'] ? $name : NULL,
      '#eyebrow' => ($o['h1'] || !empty($o['eyebrow'])) ? 'FY' . $fy . ' ' . $stage . ' Budget' . ($prog !== NULL ? ' · ' . NdpGroups::title(NdpGroups::of($year, (string) $o['program_slug'])) : '') : NULL,
      '#level' => $level,
      '#picker' => $o['picker'] ? $this->picker($avail, $fy, $cmp, $preview, $o['picker_id'] ?? 'mbb-picker-agency') : NULL,
      '#block_title_level' => $o['block_title_level'] ?? NULL,
      '#banners' => $this->banners((bool) $set['example'], $year, $preview, $o['fy'] ?? NULL, $name),
      '#content' => $content,
      '#attached' => ['library' => ['meck_budget_book/public']],
      '#cache' => self::cache(),
    ];
  }

}
