<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Drupal\meck_budget_book\Format;
use Drupal\meck_budget_book\Builder;
use Drupal\meck_budget_book\Intro;
use Drupal\meck_budget_book\ComponentChapters;
use Drupal\meck_budget_book\Spec;
use Drupal\meck_budget_book\Store;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Routing\LocalRedirectResponse;
use Drupal\meck_budget_book\Form\AgenciesForm;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Annual budget admin screens: Manage years, Manage chapters, Manage
 * agencies, the year wizard and downloads.
 */
final class AdminController extends ControllerBase {

  public function __construct(private readonly Store $store) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static($container->get('meck_budget_book.store'));
  }

  /**
   * A link styled as a USWDS button.
   */
  public static function button(string $text, Url $url, bool $outline = FALSE, ?string $aria = NULL): array {
    // Plain usa-button is purple in the meck theme (and in
    // css/button-fallback.css); never usa-button--secondary (poppy red).
    $attrs = ['class' => $outline ? ['usa-button', 'usa-button--outline', 'button', 'button--small'] : ['usa-button', 'button', 'button--primary']];
    if ($aria) {
      $attrs['aria-label'] = $aria;
    }
    return ['#type' => 'link', '#title' => $text, '#url' => $url, '#attributes' => $attrs];
  }

  /**
   * A status chip: text plus icon, never color alone.
   */
  public static function chip(bool $ok, string $yes = 'Uploaded', string $no = 'Not uploaded'): array {
    return ['#allowed_tags' => \Drupal\meck_budget_book\Icon::tags(), '#markup' => '<span class="mbb-chip mbb-chip--' . ($ok ? 'yes' : 'no') . '">' . \Drupal\meck_budget_book\Icon::svg($ok ? 'check-circle' : 'minus-circle') . ' ' . ($ok ? $yes : $no) . '</span>'];
  }

  /**
   * /admin/budget ("Annual budget" in the toolbar): Manage years.
   */
  public function home(): LocalRedirectResponse {
    return new LocalRedirectResponse(Url::fromRoute('meck_budget_book.admin.years')->toString(), 302);
  }

  /**
   * /admin/content/budget-book (the 1.0.x dashboard): 301 to Manage years.
   */
  public function legacyDashboard(): LocalRedirectResponse {
    return new LocalRedirectResponse(Url::fromRoute('meck_budget_book.admin.years')->toString(), 301);
  }

  /**
   * The year an admin list shows: ?fy=, else the newest draft, else the
   * default (newest published) year, else the newest year.
   */
  public static function pickYear(Store $store, Request $request): ?int {
    $years = $store->years();
    $fy = (int) $request->query->get('fy');
    if (isset($years[$fy])) {
      return $fy;
    }
    $drafts = array_keys(array_filter($years, fn($y) => $y['status'] !== 'published'));
    if ($drafts) {
      return max($drafts);
    }
    return $store->newestPublished() ?? ($years ? max(array_keys($years)) : NULL);
  }

  /**
   * A GET "Budget year" picker for Manage chapters.
   */
  public static function yearPicker(Store $store, int $fy, string $route): array {
    $opts = [];
    $default = $store->newestPublished();
    foreach ($store->years() as $k => $y) {
      $opts[$k] = 'FY' . $k . ' ' . $y['stage'] . ' (' . ($y['status'] === 'published' ? ($k === $default ? 'published, default' : 'published') : 'draft') . ')';
    }
    krsort($opts);
    $o = '';
    foreach ($opts as $k => $label) {
      $o .= '<option value="' . $k . '"' . ($k === $fy ? ' selected' : '') . '>' . htmlspecialchars($label) . '</option>';
    }
    return ['#markup' => '<form class="mbb-yearpick" method="get" action="' . Url::fromRoute($route)->toString() . '"><div class="form-item"><label class="form-item__label" for="mbb-admin-fy">Budget year</label><select class="form-select form-element form-element--type-select" id="mbb-admin-fy" name="fy">' . $o . '</select></div><button class="usa-button usa-button--outline button button--small" type="submit">Show</button></form>', '#allowed_tags' => ['form', 'div', 'label', 'select', 'option', 'button']];
  }

  /**
   * A notice box (text plus icon).
   */
  public static function notice(string $type, string $html): array {
    $icon = ['info' => 'fa-circle-info', 'warn' => 'fa-triangle-exclamation', 'ok' => 'fa-circle-check'][$type] ?? 'fa-circle-info';
    return ['#allowed_tags' => \Drupal\meck_budget_book\Icon::tags(), '#markup' => '<div class="mbb-note mbb-note--' . $type . '">' . \Drupal\meck_budget_book\Icon::svg($icon) . '<p>' . $html . '</p></div>'];
  }

  /**
   * Manage chapters: chapter text and workbooks for one year.
   */
  public function chapters(Request $request): array {
    $build = ['#type' => 'container', '#attributes' => ['class' => ['mbb-admin']], '#attached' => ['library' => ['meck_budget_book/admin']], '#cache' => ['tags' => [Store::TAG], 'contexts' => ['url.query_args']]];
    $fy = self::pickYear($this->store, $request);
    if (!$fy) {
      $build['none'] = ['#markup' => '<p>' . $this->t('No budget years yet. <a href=":u">Start one on Manage years</a>.', [':u' => Url::fromRoute('meck_budget_book.admin.years')->toString()]) . '</p>'];
      return $build;
    }
    $y = $this->store->year($fy);
    $items = $this->store->items($fy);
    $label = 'FY' . $fy . ' ' . $y['stage'];
    $build['pick'] = self::yearPicker($this->store, $fy, 'meck_budget_book.admin.chapters');
    $wbs = ['landing' => 'glance'] + array_flip(Spec::WB_PAGE);
    $rows = [];
    $warn = [];
    foreach (array_keys(Spec::TEXT_PAGES) as $p) {
      $name = Spec::PAGES[$p][0];
      $wb = $wbs[$p] ?? NULL;
      $have = $wb ? ($items[$wb] ?? NULL) : NULL;
      $t = $y['texts'][$p] ?? ['text' => '', 'checked' => FALSE];
      $tstate = !empty($t['checked']) ? 'Checked' : (trim((string) $t['text']) === '' ? 'Empty' : 'Not checked');
      $w = $have ? (int) $have['warnings'] : 0;
      if ($w) {
        $warn[] = $name . ' (' . $w . ')';
      }
      $public = Builder::chapterUrl($p, $y['status'] === 'published' ? ['fy' => $fy] : ['fy' => $fy, 'preview' => 1]);
      $ops = [
        'text' => ['#type' => 'link', '#title' => $this->t('Edit text'), '#url' => Url::fromRoute('meck_budget_book.text', ['fy' => $fy, 'page' => $p]), '#attributes' => ['class' => ['mbb-oplink'], 'aria-label' => 'Edit text for ' . $name]],
      ];
      if ($wb) {
        $ops['import'] = ['#type' => 'link', '#title' => $this->t('Import'), '#url' => Url::fromRoute('meck_budget_book.import', ['fy' => $fy, 'item' => $wb]), '#attributes' => ['class' => ['mbb-oplink'], 'aria-label' => 'Import ' . $name . ' workbook']];
        $ops['tpl'] = ['#type' => 'link', '#title' => $this->t('Download template'), '#url' => Url::fromRoute('meck_budget_book.template', ['key' => $wb]), '#attributes' => ['class' => ['mbb-oplink'], 'aria-label' => 'Download template for ' . $name]];
      }
      $ops['view'] = ['#type' => 'link', '#title' => $this->t('View'), '#url' => $public, '#attributes' => ['class' => ['mbb-oplink'], 'aria-label' => 'View ' . $name]];
      $rows[] = [
        ['data' => ['#markup' => '<strong>' . htmlspecialchars($name) . '</strong><div class="mbb-tables">' . htmlspecialchars(Builder::chapterUrl($p)->toString()) . '</div>']],
        ['data' => self::chip($tstate === 'Checked', 'Checked', $tstate)],
        ['data' => $wb ? ['#allowed_tags' => \Drupal\meck_budget_book\Icon::tags(), '#markup' => self::chipHtml((bool) $have, 'Imported', 'Not imported') . ($have ? '<div class="mbb-tables">' . htmlspecialchars($have['filename']) . '</div>' : '')] : ['#markup' => '']],
        $have ? Format::apDate((int) $have['imported']) : '',
        $have ? ($w ? $this->formatPlural($w, '1 warning', '@count warnings') : $this->t('None')) : '',
        ['data' => ['#type' => 'container', '#attributes' => ['class' => ['mbb-ops']], 'ops' => $ops], 'class' => ['mbb-col-actions']],
      ];
    }
    if ($warn) {
      $build['warn'] = self::notice('warn', '<strong>' . $this->t('Imported with warnings:') . '</strong> ' . htmlspecialchars(implode(', ', $warn)) . '. ' . $this->t('The pages built, but some cells were blank or not numbers. Open Import for the list.'));
    }
    $build['table'] = [
      '#type' => 'table',
      '#caption' => $this->t('Chapters for @y (@n)', ['@y' => $label, '@n' => count($rows)]),
      '#header' => [$this->t('Page'), $this->t('Text'), $this->t('Workbook'), $this->t('Last import'), $this->t('Warnings'), ['data' => $this->t('Actions'), 'class' => ['mbb-col-actions']]],
      '#rows' => $rows,
      '#attributes' => ['class' => ['mbb-admin-table']],
    ];
    $build['back'] = ['#type' => 'container', '#attributes' => ['class' => ['mbb-actions']],
      'wiz' => self::button('Open the ' . $label . ' setup steps', Url::fromRoute('meck_budget_book.wizard', ['fy' => $fy]), TRUE),
    ];
    return $build;
  }

  /**
   * Manage agencies (a form: focus area overrides, GET filters).
   */
  public function agencies(): array {
    $form = $this->formBuilder()->getForm(AgenciesForm::class);
    $top = $form['#mbb_top'] ?? [];
    unset($form['#mbb_top']);
    return [
      '#type' => 'container',
      '#attributes' => ['class' => ['mbb-admin']],
      '#attached' => ['library' => ['meck_budget_book/admin']],
      '#cache' => ['tags' => [Store::TAG], 'contexts' => ['url.query_args']],
      'top' => $top,
      'form' => $form,
    ];
  }

  /**
   * A status chip as HTML.
   */
  public static function chipHtml(bool $ok, string $yes, string $no): string {
    return '<span class="mbb-chip mbb-chip--' . ($ok ? 'yes' : 'no') . '">' . \Drupal\meck_budget_book\Icon::svg($ok ? 'check-circle' : 'minus-circle') . ' ' . ($ok ? $yes : $no) . '</span>';
  }

  /**
   * Manage years: every budget year, start a new one, templates, examples.
   */
  public function years(): array {
    $years = $this->store->years();
    $default = $this->store->newestPublished();
    $rows = [];
    foreach ($years as $fy => $y) {
      $items = $this->store->items($fy);
      $expected = $this->store->expected($y);
      $done = count(array_intersect_key($items, $expected));
      $example = (bool) array_filter($items, fn($i) => (int) $i['example'] === 1);
      $status = $y['status'] === 'published' ? 'Published' : 'Draft';
      $label = 'FY' . $fy . ' ' . $y['stage'];
      $ops = [
        'open' => self::button('Continue setup', Url::fromRoute('meck_budget_book.wizard', ['fy' => $fy]), TRUE, 'Continue setup for ' . $label),
        'dept' => ['#type' => 'link', '#title' => $this->t('Departments'), '#url' => Url::fromRoute('meck_budget_book.departments', ['fy' => $fy]), '#attributes' => ['class' => ['mbb-oplink'], 'aria-label' => 'Departments for ' . $label]],
        'review' => ['#type' => 'link', '#title' => $this->t('Review and publish'), '#url' => Url::fromRoute('meck_budget_book.review', ['fy' => $fy]), '#attributes' => ['class' => ['mbb-oplink'], 'aria-label' => 'Review and publish ' . $label]],
        'view' => ['#type' => 'link', '#title' => $this->t('View pages'), '#url' => Builder::bookUrl(['query' => $y['status'] === 'published' ? ['fy' => $fy] : ['fy' => $fy, 'preview' => 1]]), '#attributes' => ['class' => ['mbb-oplink'], 'aria-label' => 'View pages for ' . $label]],
        'delete' => ['#type' => 'link', '#title' => $this->t('Delete'), '#url' => Url::fromRoute('meck_budget_book.delete', ['fy' => $fy]), '#attributes' => ['class' => ['mbb-oplink', 'mbb-oplink--muted'], 'aria-label' => 'Delete ' . $label]],
      ];
      $rows[] = [
        ['data' => ['#allowed_tags' => \Drupal\meck_budget_book\Icon::tags(), '#markup' => '<strong>' . $label . '</strong>' . ($fy === $default ? '<br><span class="mbb-chip mbb-chip--default">' . \Drupal\meck_budget_book\Icon::svg('fa-star') . ' Default public year</span>' : '') . ($example ? ' <span class="mbb-chip mbb-chip--example">Example data</span>' : '')]],
        ['data' => self::chip($status === 'Published', 'Published', 'Draft')],
        $done . ' of ' . count($expected),
        Format::apDate((int) $y['changed']),
        ['data' => ['#type' => 'container', '#attributes' => ['class' => ['mbb-ops']], 'ops' => $ops]],
      ];
    }
    $build['#attached']['library'][] = 'meck_budget_book/admin';
    $build['#attributes']['class'][] = 'mbb-admin';
    $build['wrap'] = ['#type' => 'container', '#attributes' => ['class' => ['mbb-admin']]];
    $w = &$build['wrap'];
    $src = $this->store->newestPublished();
    $w['start'] = [
      '#type' => 'container', '#attributes' => ['class' => ['mbb-start']],
      'btn' => self::button('Start new budget year', Url::fromRoute('meck_budget_book.start')),
      'help' => ['#markup' => '<p>' . ($src ? $this->t('Copies FY@fy (the newest published year): departments, page text and the table list. No figures are copied.', ['@fy' => $src]) : $this->t('No year is published yet, so the first year starts from the standard department list.')) . '</p>'],
    ];
    $w['years_h'] = ['#markup' => '<h2>' . $this->t('Budget years') . '</h2><p>' . $this->t('Sorted by fiscal year. The public pages show the newest published year unless a visitor picks another one.') . '</p>'];
    $w['years'] = [
      '#type' => 'table',
      '#header' => [$this->t('Year'), $this->t('Status'), $this->t('Workbooks uploaded'), $this->t('Last change'), ['data' => $this->t('Actions'), 'class' => ['mbb-col-actions']]],
      '#rows' => $rows,
      '#empty' => $this->t('No budget years yet. Choose Start new budget year.'),
      '#attributes' => ['class' => ['mbb-admin-table']],
    ];
    $pages = [];
    foreach (Spec::PAGES as $k => [$title]) {
      $pages[] = Link::fromTextAndUrl($title, Builder::chapterUrl($k))->toRenderable();
    }
    $pages[] = Link::createFromRoute('Non-departmental', 'meck_budget_book.nondept')->toRenderable();
    $w['pages_h'] = ['#markup' => '<h2>' . $this->t('Permanent pages') . '</h2><p>' . $this->t('These addresses never change. Since 1.2.0 the chapters are sections of the one budget page (/budget#revenue and so on). The agency list also has its own page at /budget/agencies. Each agency page is at /budget/agency/NAME.') . '</p>'];
    $w['pages'] = ['#theme' => 'item_list', '#items' => $pages, '#attributes' => ['class' => ['mbb-pagelist']]];
    $tpl = [];
    foreach (Spec::schema()['workbooks'] as $k => $wb) {
      $tpl[] = ['#type' => 'link', '#title' => Spec::NAMES[$k] . ' template (' . $wb['file'] . ')', '#url' => Url::fromRoute('meck_budget_book.template', ['key' => $k])];
    }
    $w['tpl_h'] = ['#markup' => '<h2>' . $this->t('Excel templates') . '</h2><p>' . $this->t('Blank templates, template version @v, for Budget book @m. Workbooks made from template version @old still import. One Agency page file is filled in for each department, including Non-Departmental.', [
      '@v' => Spec::schema()['version'],
      '@m' => \Drupal::service('extension.list.module')->getExtensionInfo('meck_budget_book')['version'] ?? '',
      '@old' => implode(', ', array_diff(Spec::schema()['accepts'] ?? [], [Spec::schema()['version']])) ?: Spec::schema()['version'],
    ]) . '</p>'];
    $w['tpl'] = ['#theme' => 'item_list', '#items' => $tpl];
    $ex = [];
    foreach (['FY2026', 'FY2027', 'broken'] as $set) {
      $ex[] = ['#type' => 'link', '#title' => $set === 'broken' ? $this->t('A broken file, to see the error messages (.zip)') : $this->t('EXAMPLE @set workbook set (.zip)', ['@set' => $set]), '#url' => Url::fromRoute('meck_budget_book.examples', ['set' => $set])];
    }
    $w['ex_h'] = ['#markup' => '<h2>' . $this->t('Example workbooks for testing') . '</h2><p>' . $this->t('Made-up numbers, marked EXAMPLE. Pages built from them show an "Example data" notice. Replace them with real workbooks before going live.') . '</p>'];
    $w['ex'] = ['#theme' => 'item_list', '#items' => $ex];
    $w['how'] = ['#markup' => '<h2>' . $this->t('How years work') . '</h2><ul><li>' . $this->t('Every chapter and agency has one permanent page. Each year adds a data set to it.') . '</li><li>' . $this->t('Years can be imported in any order. FY2026 imported after FY2027 does not change the default year.') . '</li><li>' . $this->t('Importing over data that is already there asks you to confirm first.') . '</li></ul>'];
    $build['#cache']['tags'] = [Store::TAG];
    return $build;
  }

  /**
   * Wizard title.
   */
  public function wizardTitle(int $fy): string {
    $y = $this->store->year($fy);
    return $y ? 'FY' . $fy . ' ' . $y['stage'] . ' budget' : 'Budget year';
  }

  /**
   * Step 2: the department and table list, one Import button per row.
   */
  public function wizard(int $fy, Request $request): array {
    $y = $this->store->year($fy);
    if (!$y) {
      throw new NotFoundHttpException();
    }
    $items = $this->store->items($fy);
    $expected = $this->store->expected($y);
    $done = count(array_intersect_key($items, $expected));
    $build = ['#type' => 'container', '#attributes' => ['class' => ['mbb-admin']], '#attached' => ['library' => ['meck_budget_book/admin']], '#cache' => ['tags' => [Store::TAG]]];
    $status = $y['status'] === 'published' ? 'Published' : 'Draft';
    $build['steps'] = ['#markup' => '<ol class="mbb-steps"><li class="is-done"><a href="' . Url::fromRoute('meck_budget_book.departments', ['fy' => $fy])->toString() . '">' . $this->t('Departments') . '</a></li><li class="is-current" aria-current="step">' . $this->t('Text and workbooks') . '</li><li><a href="' . Url::fromRoute('meck_budget_book.review', ['fy' => $fy])->toString() . '">' . $this->t('Review and publish') . '</a></li></ol>'];
    $build['status'] = ['#markup' => '<p class="mbb-summary">' . ($y['source_fy'] ? $this->t('Copied from FY@src.', ['@src' => $y['source_fy']]) . ' ' : '') . $this->t('Status: <strong>@s</strong>. <strong>@d of @n</strong> workbooks uploaded.', ['@s' => $status, '@d' => $done, '@n' => count($expected)]) . '</p><progress class="mbb-progress" max="' . count($expected) . '" value="' . $done . '" aria-label="' . $this->t('Workbooks uploaded') . '">' . $done . '</progress>'];
    // Text to check.
    $trows = [];
    foreach (Spec::TEXT_PAGES as $p => $label) {
      $t = $y['texts'][$p] ?? ['text' => '', 'checked' => FALSE];
      $state = !empty($t['checked']) ? 'Checked' : (trim((string) $t['text']) === '' ? 'Empty' : 'Copied, check it');
      $trows[] = [
        ['data' => self::chip(!empty($t['checked']), 'Checked', $state)],
        $label,
        ['data' => self::button('Edit text', Url::fromRoute('meck_budget_book.text', ['fy' => $fy, 'page' => $p]), TRUE, 'Edit text: ' . $label), 'class' => ['mbb-col-actions']],
      ];
    }
    $build['text_h'] = ['#markup' => '<h2>' . $this->t('Text to check') . '</h2><p>' . $this->t('Page text is copied from the year before. Read it, update numbers and dates, and save it to mark it checked.') . '</p>'];
    $build['text'] = ['#type' => 'table', '#header' => [$this->t('Status'), $this->t('Page'), ['data' => $this->t('Action'), 'class' => ['mbb-col-actions']]], '#rows' => $trows, '#attributes' => ['class' => ['mbb-admin-table']]];
    // 1.9.0: the Introduction (optional; OMB writes it; empty = not shown).
    $irows = [];
    foreach (Intro::ORDER as $s) {
      if ($s === 'roadmap') {
        $set = Intro::hasRoadmap($y);
        $irows[] = [
          ['data' => self::chip($set, 'Shown', 'Empty, not shown')],
          Intro::title($y, 'roadmap'),
          ['data' => ComponentChapters::available('process')
            ? self::button('Edit roadmap', Url::fromRoute('meck_budget_book.chapter', ['fy' => $fy, 'chapter' => 'process']), TRUE, 'Edit the Budget Roadmap')
            : ['#markup' => $this->t('Needs the @m module', ['@m' => 'interactive_timeline'])], 'class' => ['mbb-col-actions']],
        ];
        continue;
      }
      $v = Intro::get($y, $s);
      $filled = Intro::filled($y, $s);
      $state = !$filled ? 'Empty, not shown' : ($v['checked'] ? 'Checked' : 'Copied, check it');
      $irows[] = [
        ['data' => self::chip($filled && $v['checked'], 'Checked', $state)],
        Intro::title($y, $s),
        ['data' => self::button('Edit section', Url::fromRoute('meck_budget_book.intro_edit', ['fy' => $fy, 'section' => $s]), TRUE, 'Edit section: ' . Intro::title($y, $s)), 'class' => ['mbb-col-actions']],
      ];
    }
    $build['intro_h'] = ['#markup' => '<h2>' . $this->t('Introduction') . '</h2><p>' . $this->t('Optional, written by OMB for the web. It shows right after Budget at a glance on /budget, with a page for each text section and the Budget Roadmap (an Interactive timeline). Text is copied from the year before; empty sections are not shown.') . '</p>'];
    $build['intro'] = ['#type' => 'table', '#header' => [$this->t('Status'), $this->t('Section'), ['data' => $this->t('Action'), 'class' => ['mbb-col-actions']]], '#rows' => $irows, '#attributes' => ['class' => ['mbb-admin-table']]];
    // 1.7.0: chapters built from components (optional; empty = not shown).
    // 1.9.0: the timeline chapter is the Budget Roadmap, listed above.
    $crows = [];
    foreach (ComponentChapters::CHAPTERS as $c => [, $ctitle, $cmod]) {
      if ($c === 'process') {
        continue;
      }
      $set = (bool) ComponentChapters::saved($y, $c);
      $crows[] = [
        ['data' => self::chip($set, 'Shown', 'Empty, not shown')],
        $ctitle,
        ['data' => ComponentChapters::available($c)
          ? self::button('Edit chapter', Url::fromRoute('meck_budget_book.chapter', ['fy' => $fy, 'chapter' => $c]), TRUE, 'Edit chapter: ' . $ctitle)
          : ['#markup' => $this->t('Needs the @m module', ['@m' => $cmod])], 'class' => ['mbb-col-actions']],
      ];
    }
    $build['cchap_h'] = ['#markup' => '<h2>' . $this->t('Chapters from components') . '</h2><p>' . $this->t('Optional. It shows after the Introduction on /budget, with its own Contents link: the year\'s budget documents. Each year starts empty.') . '</p>'];
    $build['cchap'] = ['#type' => 'table', '#header' => [$this->t('Status'), $this->t('Chapter'), ['data' => $this->t('Action'), 'class' => ['mbb-col-actions']]], '#rows' => $crows, '#attributes' => ['class' => ['mbb-admin-table']]];
    foreach (['chapters' => 'Chapter workbooks'] as $sec => $title) {
      $rows = [];
      foreach ($expected as $item => $e) {
        if (($sec === 'chapters') !== ($e['wb'] !== 'agency')) {
          continue;
        }
        $have = $items[$item] ?? NULL;
        $tables = array_map(fn($t) => Spec::DISPLAY[$t['table']]['title'] ?? $t['title'], array_filter(Spec::workbook($e['wb'])['tables'], fn($t) => $t['table'] !== 'tbl_Programs'));
        $name = '<strong>' . htmlspecialchars($e['name']) . '</strong>' . ($e['wb'] === 'agency' ? '' : '<div class="mbb-tables">' . htmlspecialchars(implode(', ', $tables)) . '</div>');
        $last = $have ? $this->t('@file<br>Imported @date', ['@file' => $have['filename'], '@date' => Format::apDate((int) $have['imported'])]) . ((int) $have['warnings'] ? '<br>' . $this->formatPlural((int) $have['warnings'], '1 warning', '@count warnings') : '') : '';
        $rows[] = [
          'data' => [
            ['data' => self::chip((bool) $have), 'data-label' => $this->t('Status')],
            ['data' => ['#markup' => $name], 'data-label' => $this->t('Workbook and tables')],
            ['data' => ['#markup' => $last], 'data-label' => $this->t('Last import')],
            ['data' => [
              'import' => self::button('Import', Url::fromRoute('meck_budget_book.import', ['fy' => $fy, 'item' => $item]), FALSE, 'Import ' . $e['name']),
              'tpl' => ['#type' => 'link', '#title' => $this->t('Download template'), '#url' => Url::fromRoute('meck_budget_book.template', ['key' => $e['wb']]), '#attributes' => ['class' => ['mbb-oplink'], 'aria-label' => 'Download template for ' . $e['name']]],
            ], 'class' => ['mbb-col-actions'], 'data-label' => $this->t('Actions')],
          ],
          'class' => [$have ? 'mbb-row-done' : 'mbb-row-todo'],
        ];
      }
      $build[$sec . '_h'] = ['#markup' => '<h2>' . $title . '</h2>'];
      $build[$sec] = [
        '#type' => 'table',
        '#header' => [$this->t('Status'), $sec === 'chapters' ? $this->t('Workbook and tables') : $this->t('Department'), $this->t('Last import'), ['data' => $this->t('Actions'), 'class' => ['mbb-col-actions']]],
        '#rows' => $rows,
        '#attributes' => ['class' => ['mbb-admin-table', 'mbb-wizard-table']],
      ];
    }
    $this->departmentsSection($build, $y, $items, $expected, $request);
    $build['#cache']['contexts'] = ['url.query_args'];
    $build['next'] = ['#type' => 'container', '#attributes' => ['class' => ['mbb-actions']],
      'review' => self::button('Next: Review and publish', Url::fromRoute('meck_budget_book.review', ['fy' => $fy])),
      'back' => self::button('Back to Manage years', Url::fromRoute('meck_budget_book.admin.years'), TRUE),
    ];
    return $build;
  }

  /**
   * The Departments table on the year page (1.4.0): Add department, and per
   * row Import, Download template and an Edit (pencil) disclosure with
   * Rename and Remove. Add and Rename open inline (?op=add,
   * ?op=rename&agency=SLUG); Remove has its own confirm screen.
   */
  private function departmentsSection(array &$build, array $y, array $items, array $expected, Request $request): void {
    $fy = $y['fy'];
    $op = (string) $request->query->get('op');
    $open = (string) $request->query->get('agency');
    $slugs = array_column($y['departments'], 'slug');
    if ($op === 'rename' && !in_array($open, $slugs, TRUE)) {
      $op = '';
    }
    $help = $this->t('Add, rename or remove a department here. Changes apply to FY@fy only. Renaming keeps the agency key and remembers the old name.', ['@fy' => $fy]);
    $addurl = Url::fromRoute('meck_budget_book.wizard', ['fy' => $fy], ['query' => ['op' => 'add'], 'fragment' => 'mbb-add']);
    $build['departments_h'] = ['#markup' => '<h2 id="mbb-departments">' . $this->t('Departments') . '</h2>'];
    $build['departments_tools'] = ['#type' => 'container', '#attributes' => ['class' => ['mbb-tools']],
      'help' => ['#markup' => '<p class="mbb-help">' . $help . ' ' . $this->t('One Agency page workbook per department.') . '</p>'],
      'add' => ['#type' => 'link', '#title' => ['#allowed_tags' => \Drupal\meck_budget_book\Icon::tags(), '#markup' => \Drupal\meck_budget_book\Icon::svg('fa-plus') . $this->t('Add department')], '#url' => $addurl,
        '#attributes' => ['class' => ['usa-button', 'usa-button--outline', 'button', 'mbb-add-btn']]],
    ];
    if ($y['status'] === 'published') {
      $build['departments_pub'] = self::notice('warn', (string) $this->t('<strong>FY@fy is published.</strong> Adding or removing a department changes the live budget book. Renames show right away too.', ['@fy' => $fy]));
    }
    if ($op === 'add') {
      $build['departments_add'] = $this->formBuilder()->getForm(\Drupal\meck_budget_book\Form\DepartmentAddForm::class, $fy);
    }
    $rows = [];
    $icon = fn(string $i) => \Drupal\meck_budget_book\Icon::svg($i);
    $slim = ['usa-button', 'usa-button--outline', 'usa-button--slim', 'button', 'button--small'];
    foreach ($expected as $item => $e) {
      if ($e['wb'] !== 'agency') {
        continue;
      }
      $slug = substr($item, 7);
      $nd = ($e['kind'] ?? '') === 'nondept';
      $have = $items[$item] ?? NULL;
      $name = htmlspecialchars($e['name']);
      $last = $have
        ? htmlspecialchars($have['filename']) . '<div class="mbb-tables">' . $this->t('Imported @date', ['@date' => Format::apDate((int) $have['imported'])])
          . ((int) $have['warnings'] ? ' · <span class="mbb-warn">' . $icon('fa-triangle-exclamation') . ' ' . $this->formatPlural((int) $have['warnings'], '1 warning', '@count warnings') . '</span>' : '') . '</div>'
        : '<span class="mbb-tables">' . $this->t('No workbook yet') . '</span>';
      $menu_id = 'mbb-edit-' . $slug;
      $menu = '<a class="mbb-edit-item" href="' . Url::fromRoute('meck_budget_book.wizard', ['fy' => $fy], ['query' => ['op' => 'rename', 'agency' => $slug], 'fragment' => 'mbb-rename'])->toString() . '" aria-label="' . $this->t('Rename @n', ['@n' => $e['name']]) . '">' . $icon('fa-pen') . $this->t('Rename') . '</a>'
        . ($nd
          ? '<span class="mbb-edit-note">' . $this->t('Non-departmental can’t be removed.') . '</span>'
          : '<a class="mbb-edit-item mbb-danger" href="' . Url::fromRoute('meck_budget_book.department_remove', ['fy' => $fy, 'slug' => $slug])->toString() . '" aria-label="' . $this->t('Remove @n', ['@n' => $e['name']]) . '">' . $icon('fa-trash-can') . $this->t('Remove') . '</a>');
      $edit = '<div class="mbb-edit" data-mbb-edit><button type="button" class="usa-button usa-button--outline usa-button--slim button button--small mbb-edit-btn" aria-expanded="false" aria-controls="' . $menu_id . '" hidden>' . $icon('fa-pen') . '<span class="mbb-sr">' . $this->t('Edit @n', ['@n' => $e['name']]) . '</span></button>'
        . '<div class="mbb-edit-menu" id="' . $menu_id . '" role="group" aria-label="' . $this->t('Edit @n', ['@n' => $e['name']]) . '">' . $menu . '</div></div>';
      $rows[] = [
        'data' => [
          ['data' => self::chip((bool) $have), 'data-label' => $this->t('Status')],
          ['data' => ['#markup' => '<strong>' . $name . '</strong>' . ($nd ? ' <span class="mbb-tag">' . $this->t('Non-departmental') . '</span>' : '')], 'data-label' => $this->t('Department')],
          ['data' => ['#allowed_tags' => \Drupal\meck_budget_book\Icon::tags(), '#markup' => $last], 'data-label' => $this->t('Workbook')],
          ['data' => ['#type' => 'container', '#attributes' => ['class' => ['mbb-ops']],
            'import' => ['#type' => 'link', '#title' => ['#allowed_tags' => \Drupal\meck_budget_book\Icon::tags(), '#markup' => $icon('fa-file-arrow-up') . $this->t('Import')], '#url' => Url::fromRoute('meck_budget_book.import', ['fy' => $fy, 'item' => $item]), '#attributes' => ['class' => $slim, 'aria-label' => 'Import ' . $e['name']]],
            'tpl' => ['#type' => 'link', '#title' => ['#allowed_tags' => \Drupal\meck_budget_book\Icon::tags(), '#markup' => $icon('fa-file-excel') . $this->t('Download template')], '#url' => Url::fromRoute('meck_budget_book.template', ['key' => 'agency']), '#attributes' => ['class' => $slim, 'aria-label' => 'Download template for ' . $e['name']]],
            'edit' => ['#markup' => \Drupal\Core\Render\Markup::create($edit)],
          ], 'class' => ['mbb-col-actions'], 'data-label' => $this->t('Actions')],
        ],
        'class' => [$have ? 'mbb-row-done' : 'mbb-row-todo'],
      ];
      if ($op === 'rename' && $open === $slug) {
        $rows[] = ['data' => [['data' => $this->formBuilder()->getForm(\Drupal\meck_budget_book\Form\DepartmentRenameForm::class, $fy, $slug), 'colspan' => 4]], 'class' => ['mbb-inline']];
      }
    }
    $build['departments'] = [
      '#type' => 'table',
      '#caption' => $this->t('Departments in FY@fy (@n)', ['@fy' => $fy, '@n' => count($y['departments'])]),
      '#header' => [$this->t('Status'), $this->t('Department'), $this->t('Workbook'), ['data' => $this->t('Actions'), 'class' => ['mbb-col-actions']]],
      '#rows' => $rows,
      '#attributes' => ['class' => ['mbb-admin-table', 'mbb-wizard-table', 'mbb-dept']],
    ];
  }

  /**
   * Downloads a blank template.
   */
  public function template(string $key): BinaryFileResponse {
    $wb = Spec::workbook($key);
    if (!$wb) {
      throw new NotFoundHttpException();
    }
    $path = dirname(__DIR__, 2) . '/templates/excel/' . $wb['file'];
    return $this->download($path, $wb['file'], 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
  }

  /**
   * Downloads an example set as a zip.
   */
  public function examples(string $set): BinaryFileResponse {
    $dir = dirname(__DIR__, 2) . '/examples/' . $set;
    if (!is_dir($dir) || !class_exists(\ZipArchive::class)) {
      throw new NotFoundHttpException();
    }
    $tmp = \Drupal::service('file_system')->tempnam('temporary://', 'mbb') ?: throw new NotFoundHttpException();
    $real = \Drupal::service('file_system')->realpath($tmp);
    $zip = new \ZipArchive();
    $zip->open($real, \ZipArchive::OVERWRITE);
    $name = 'meckbb-examples-' . $set;
    foreach (glob($dir . '/*.xlsx') as $f) {
      $zip->addFile($f, $name . '/' . basename($f));
    }
    $zip->close();
    $r = $this->download($real, $name . '.zip', 'application/zip');
    $r->deleteFileAfterSend(TRUE);
    return $r;
  }

  /**
   * A file download response.
   */
  private function download(string $path, string $name, string $type): BinaryFileResponse {
    if (!is_file($path)) {
      throw new NotFoundHttpException();
    }
    $r = new BinaryFileResponse($path, 200, ['Content-Type' => $type]);
    $r->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $name);
    $r->setPrivate();
    return $r;
  }

}
