<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book\Form;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\meck_budget_book\Builder;
use Drupal\meck_budget_book\Controller\AdminController;
use Drupal\meck_budget_book\Format;
use Drupal\meck_budget_book\Spec;
use Drupal\meck_budget_book\Store;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Manage agencies: every department in a year, its workbook and totals, and
 * the focus area it is listed under on Budget at a glance (with override).
 *
 * The filters (name, year, workbook, warnings) are a GET form above this
 * one, so they work without JavaScript.
 */
final class AgenciesForm extends FormBase {

  protected Builder $builder;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    $f = parent::create($container);
    $f->builder = $container->get('meck_budget_book.builder');
    return $f;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'meck_budget_book_agencies';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    self::wrap($form);
    $form['#cache'] = ['tags' => [Store::TAG], 'contexts' => ['url.query_args']];
    $req = $this->getRequest();
    $fy = AdminController::pickYear($this->store, $req);
    if (!$fy) {
      $form['none'] = ['#markup' => '<p>' . $this->t('No budget years yet. <a href=":u">Start one on Manage years</a>.', [':u' => Url::fromRoute('meck_budget_book.admin.years')->toString()]) . '</p>'];
      return $form;
    }
    $y = $this->store->year($fy);
    $label = 'FY' . $fy . ' ' . $y['stage'];
    $items = $this->store->items($fy);
    $sum = $this->builder->agencySummaries($fy);
    $q = mb_strtolower(trim((string) $req->query->get('q', '')));
    $st = (string) $req->query->get('st', '');
    $wf = (string) $req->query->get('w', '');

    $top = [];
    $top['acts'] = [
      '#type' => 'container', '#attributes' => ['class' => ['mbb-actions', 'mbb-actions--top']],
      'dept' => AdminController::button('Add or remove departments', Url::fromRoute('meck_budget_book.departments', ['fy' => $fy]), TRUE),
      'tpl' => AdminController::button('Agency template', Url::fromRoute('meck_budget_book.template', ['key' => 'agency'])),
      // 1.15.0: the groups on "Non-departmental Budgets".
      'ndp' => AdminController::button('Non-departmental groups', Url::fromRoute('meck_budget_book.ndp_groups', ['fy' => $fy]), TRUE),
    ];
    $top['acts']['dept']['#title'] = ['#allowed_tags' => \Drupal\meck_budget_book\Icon::tags(), '#markup' => \Drupal\meck_budget_book\Icon::svg('fa-pen-to-square') . ' ' . $this->t('Add or remove departments')];
    $top['acts']['tpl']['#title'] = ['#allowed_tags' => \Drupal\meck_budget_book\Icon::tags(), '#markup' => \Drupal\meck_budget_book\Icon::svg('fa-file-excel') . ' ' . $this->t('Agency template')];

    $depts = $y['departments'];
    usort($depts, fn($a, $b) => strnatcasecmp((string) $a['name'], (string) $b['name']));
    $done = 0;
    $wcount = 0;
    $wsum = 0;
    foreach ($depts as $d) {
      $have = $items['agency:' . $d['slug']] ?? NULL;
      if ($have) {
        $done++;
        if ((int) $have['warnings']) {
          $wcount++;
          $wsum += (int) $have['warnings'];
        }
      }
    }
    $msg = $this->t('<strong>@d of @n agency workbooks imported for @y.</strong>', ['@d' => $done, '@n' => count($depts), '@y' => $label]);
    if ($wcount) {
      $msg .= ' ' . $this->t('@c have warnings (@t total). The pages built; warnings are cells that were blank or not numbers.', ['@c' => $wcount, '@t' => $wsum]);
    }
    $top['msg'] = AdminController::notice($wcount ? 'warn' : 'info', (string) $msg);


    // Header buttons, summary and the GET filters render before (outside)
    // this POST form; see AdminController::agencies().
    $top['filters'] = ['#markup' => self::filters($this->store, $fy, $q, $st, $wf), '#allowed_tags' => ['form', 'div', 'label', 'input', 'select', 'option', 'button', 'span', 'a', 'strong']];
    $form['#mbb_top'] = $top;
    $areas = array_combine(array_keys(Spec::FOCUS_AREAS), array_keys(Spec::FOCUS_AREAS));
    $form['fy'] = ['#type' => 'value', '#value' => $fy];
    $form['table'] = [
      '#type' => 'table',
      '#caption' => '',
      '#header' => [
        $this->t('Agency'),
        ['data' => $this->t('FY@fy total', ['@fy' => $fy]), 'class' => ['mbb-num']],
        ['data' => $this->t('Full-time positions'), 'class' => ['mbb-num']],
        $this->t('Workbook'),
        $this->t('Warnings'),
        $this->t('Focus area'),
        ['data' => $this->t('Actions'), 'class' => ['mbb-col-actions']],
      ],
      '#attributes' => ['class' => ['mbb-admin-table', 'mbb-agencies-table']],
      // Wide table: scrolls sideways inside its box instead of the page.
      '#prefix' => '<div class="mbb-tablewrap" role="region" tabindex="0" aria-label="' . htmlspecialchars((string) $this->t('Agencies table')) . '">',
      '#suffix' => '</div>',
      '#empty' => $this->t('No agencies match these filters.'),
    ];
    $shown = 0;
    foreach ($depts as $d) {
      $slug = (string) $d['slug'];
      $name = ($d['kind'] ?? '') === 'nondept' ? 'Non-departmental' : (string) $d['name'];
      $have = $items['agency:' . $slug] ?? NULL;
      $w = $have ? (int) $have['warnings'] : 0;
      if (($q !== '' && !str_contains(mb_strtolower($name), $q))
        || ($st === 'yes' && !$have) || ($st === 'no' && $have)
        || ($wf === 'yes' && !$w) || ($wf === 'no' && $w)) {
        continue;
      }
      $shown++;
      $s = $sum[$slug] ?? NULL;
      $public = Url::fromRoute('meck_budget_book.agency', ['slug' => $slug], ['query' => $y['status'] === 'published' ? ['fy' => $fy] : ['fy' => $fy, 'preview' => 1]]);
      $auto = Spec::focusValue($d['focus'] ?? '');
      $row = [];
      $row['agency'] = ['#markup' => '<strong>' . htmlspecialchars($name) . '</strong>'];
      $row['total'] = ['#markup' => $s && $s['total'] !== NULL ? Format::value($s['total'], 'money') : '', '#wrapper_attributes' => ['class' => ['mbb-num']]];
      $row['ft'] = ['#markup' => $s ? ($s['ft'] ? Format::value($s['ft'], 'count') : (string) $this->t('None')) : '', '#wrapper_attributes' => ['class' => ['mbb-num']]];
      $row['wb'] = ['#allowed_tags' => \Drupal\meck_budget_book\Icon::tags(), '#markup' => AdminController::chipHtml((bool) $have, 'Imported', 'Not imported') . ($have ? '<div class="mbb-tables mbb-nowrap">' . htmlspecialchars(Format::apDate((int) $have['imported'])) . '</div>' : '')];
      $row['warn'] = ['#markup' => $have ? ($w ? (string) $this->formatPlural($w, '1 warning', '@count warnings') : (string) $this->t('None')) : '', '#wrapper_attributes' => ['class' => ['mbb-nowrap']]];
      $row['focus'] = [
        '#type' => 'select',
        '#title' => $this->t('Focus area for @n', ['@n' => $name]),
        '#title_display' => 'invisible',
        '#options' => ['' => $this->t('Automatic: @a', ['@a' => $auto ?: Spec::FOCUS_FALLBACK . ' (no workbook value)'])] + $areas,
        '#default_value' => Spec::focusValue($d['focus_override'] ?? ''),
        '#description' => Spec::focusValue($d['focus_override'] ?? '') !== '' ? $this->t('Override. The workbook says: @a', ['@a' => $auto ?: 'nothing']) : '',
      ];
      $row['ops'] = [
        '#type' => 'container', '#attributes' => ['class' => ['mbb-ops']], '#wrapper_attributes' => ['class' => ['mbb-col-actions']],
        'import' => ['#type' => 'link', '#title' => $this->t('Import'), '#url' => Url::fromRoute('meck_budget_book.import', ['fy' => $fy, 'item' => 'agency:' . $slug]), '#attributes' => ['class' => ['mbb-oplink'], 'aria-label' => 'Import ' . $name . ' workbook']],
        'view' => ['#type' => 'link', '#title' => $this->t('View page'), '#url' => $public, '#attributes' => ['class' => ['mbb-oplink'], 'aria-label' => 'View page for ' . $name]],
      ];
      $form['table'][$slug] = $row;
    }
    $form['table']['#caption'] = $this->t('Agencies for @y (@s of @n)', ['@y' => $label, '@s' => $shown, '@n' => count($depts)]);
    $form['focus_help'] = ['#markup' => '<p class="mbb-help">' . $this->t('<strong>Focus area</strong> is the group an agency is listed under on Budget at a glance. "Automatic" uses the agency workbook\'s Focus area row (or Internal services if it has none). An override is kept when the workbook is imported again.') . '</p>'];
    $form['actions'] = ['#type' => 'actions', 'submit' => self::primary((string) $this->t('Save focus areas'))];
    return $form;
  }

  /**
   * The GET filter form.
   */
  private static function filters(Store $store, int $fy, string $q, string $st, string $wf): string {
    $years = '';
    foreach ($store->years() as $k => $y) {
      $years .= '<option value="' . $k . '"' . ($k === $fy ? ' selected' : '') . '>FY' . $k . ' ' . htmlspecialchars($y['stage']) . '</option>';
    }
    $opt = fn(array $o, string $cur) => implode('', array_map(fn($v, $l) => '<option value="' . $v . '"' . ($v === $cur ? ' selected' : '') . '>' . $l . '</option>', array_keys($o), $o));
    $url = Url::fromRoute('meck_budget_book.admin.agencies')->toString();
    return '<div class="mbb-filters" role="search" aria-label="' . t('Filter agencies') . '"><form method="get" action="' . $url . '">'
      . '<div class="form-item"><label class="form-item__label" for="mbb-f-q">' . t('Agency name') . '</label><input class="form-text form-element" type="search" id="mbb-f-q" name="q" value="' . htmlspecialchars($q) . '"></div>'
      . '<div class="form-item"><label class="form-item__label" for="mbb-f-fy">' . t('Budget year') . '</label><select class="form-select form-element" id="mbb-f-fy" name="fy">' . $years . '</select></div>'
      . '<div class="form-item"><label class="form-item__label" for="mbb-f-st">' . t('Workbook') . '</label><select class="form-select form-element" id="mbb-f-st" name="st">' . $opt(['' => 'Any', 'yes' => 'Imported', 'no' => 'Not imported'], $st) . '</select></div>'
      . '<div class="form-item"><label class="form-item__label" for="mbb-f-w">' . t('Warnings') . '</label><select class="form-select form-element" id="mbb-f-w" name="w">' . $opt(['' => 'Any', 'yes' => 'Has warnings', 'no' => 'None'], $wf) . '</select></div>'
      . '<div class="mbb-filters__btns"><button class="usa-button button button--primary" type="submit">' . t('Filter') . '</button><a class="usa-button usa-button--outline button button--small" href="' . $url . '">' . t('Reset') . '</a></div>'
      . '</form></div>';
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $fy = (int) $form_state->getValue('fy');
    $n = 0;
    foreach ((array) $form_state->getValue('table') as $slug => $v) {
      if (is_array($v) && array_key_exists('focus', $v) && $this->store->setFocus($fy, (string) $slug, NULL, (string) $v['focus'])) {
        $n++;
      }
    }
    $this->messenger()->addStatus($this->t('Focus areas saved for FY@fy.', ['@fy' => $fy]));
  }

}
