<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book\Form;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Markup;
use Drupal\Core\Url;
use Drupal\meck_budget_book\Format;
use Drupal\meck_budget_book\Importer;
use Drupal\meck_budget_book\Spec;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Imports one workbook: upload, check, preview, then save.
 */
final class ImportForm extends FormBase {

  /**
   * Largest accepted upload, in bytes.
   */
  private const MAX = 10 * 1024 * 1024;

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'meck_budget_book_import';
  }

  /**
   * The temp store for parsed previews.
   */
  private function temp() {
    return \Drupal::service('tempstore.private')->get('meck_budget_book');
  }

  /**
   * Item info: [year, expected entry].
   */
  private function info(mixed $fy, string $item): array {
    $y = $this->loadYear($fy);
    $e = $this->store->expected($y)[$item] ?? NULL;
    if (!$e) {
      throw new NotFoundHttpException();
    }
    return [$y, $e];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $fy = NULL, $item = NULL): array {
    [$y, $e] = $this->info($fy, (string) $item);
    $form_state->set('fy', $y['fy']);
    $form_state->set('item', $item);
    self::wrap($form);
    $wb = Spec::workbook($e['wb']);
    $form['#title'] = $this->t('Import @name for @y', ['@name' => $e['name'], '@y' => self::label($y)]);
    $have = $this->store->items($y['fy'])[$item] ?? NULL;
    $key = $y['fy'] . '|' . $item;
    $preview = $form_state->get('preview') ? $this->temp()->get($key) : NULL;

    if (!$preview) {
      $settings = '<li>' . $this->t('Settings sheet, Fiscal year: <strong>FY@fy</strong>', ['@fy' => $y['fy']]) . '</li><li>' . $this->t('Budget stage: <strong>@s</strong>', ['@s' => $y['stage']]) . '</li>'
        . ($e['wb'] === 'agency' ? '<li>' . $this->t('Agency: <strong>@a</strong>', ['@a' => $e['name']]) . '</li>' : '');
      $form['intro'] = ['#markup' => '<p>' . $this->t('Use the <a href=":t">@file</a> template. Before you upload, check that the file says:', [':t' => Url::fromRoute('meck_budget_book.template', ['key' => $e['wb']])->toString(), '@file' => $wb['file']]) . '</p><ul>' . $settings . '</ul>'];
      if ($have) {
        $form['current'] = ['#markup' => '<div class="mbb-note"><p>' . $this->t('This year already has data from <strong>@file</strong>, imported @date. Importing again replaces it after you confirm.', ['@file' => $have['filename'], '@date' => Format::apDate((int) $have['imported'])]) . '</p></div>'];
      }
      $form['xlsx'] = [
        '#type' => 'file', '#title' => $this->t('Excel workbook (.xlsx)'), '#required' => FALSE,
        '#attributes' => ['accept' => '.xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        '#description' => $this->t('One .xlsx file, up to 10 MB. Nothing is saved until you check the preview and choose Save.'),
      ];
      $form['actions'] = ['#type' => 'actions',
        'check' => self::primary((string) $this->t('Upload and check'), ['#submit' => ['::check'], '#validate' => ['::validateCheck']]),
        'cancel' => ['#type' => 'link', '#title' => $this->t('Cancel'), '#url' => Url::fromRoute('meck_budget_book.wizard', ['fy' => $y['fy']]), '#attributes' => ['class' => ['usa-button', 'usa-button--outline', 'button']]],
      ];
      return $form;
    }

    // Preview.
    $data = $preview['data'];
    $form['ok'] = ['#allowed_tags' => \Drupal\meck_budget_book\Icon::tags(), '#markup' => '<div class="mbb-note mbb-note--ok" role="status"><p>' . \Drupal\meck_budget_book\Icon::svg('fa-circle-check') . ' ' . $this->t('<strong>@file</strong> passed the checks. Look over the summary, then choose Save.', ['@file' => $preview['filename']]) . '</p></div>'];
    if (!empty($data['warnings'])) {
      $form['warn'] = [
        '#type' => 'details', '#open' => TRUE, '#title' => $this->formatPlural(count($data['warnings']), '1 warning (you can still save)', '@count warnings (you can still save)'),
        'list' => ['#theme' => 'item_list', '#items' => $data['warnings']],
      ];
    }
    $prior = $this->priorData($y['fy'], $item);
    $rows = [];
    foreach ($wb['tables'] as $t) {
      $set = $data['tables'][$t['table']] ?? [];
      $title = Spec::DISPLAY[$t['table']]['title'] ?? $t['title'];
      $rows[] = [$title, $this->countRows($set), $this->total($t, $set), $prior ? $this->total($t, $prior[1]['tables'][$t['table']] ?? []) : '—'];
    }
    $form['summary'] = [
      '#type' => 'table',
      '#caption' => $this->t('What was read'),
      '#header' => [$this->t('Table'), $this->t('Rows'), $this->t('Budget year total'), $prior ? $this->t('FY@p total', ['@p' => $prior[0]]) : $this->t('Other year')],
      '#rows' => $rows,
      '#attributes' => ['class' => ['mbb-admin-table']],
    ];
    if (!empty($preview['agency_check'])) {
      // 1.3.0: Settings B4 is only like this row's agency. Ask; never assume.
      $c = $preview['agency_check'];
      $form['agency'] = [
        '#type' => 'fieldset',
        '#title' => $this->t('Is this the same agency?'),
        '#attributes' => ['id' => 'mbb-agency-check', 'class' => ['mbb-match']],
        'note' => ['#markup' => '<p class="mbb-match__note">' . $this->t('The file\'s Settings sheet (cell B4) says <strong>@f</strong>, but this row is <strong>@r</strong>. They are alike (@s% match) but not the same.', ['@f' => $c['file'], '@r' => $e['name'], '@s' => $c['score']]) . '</p>'],
        'agency_same' => [
          '#type' => 'radios',
          '#title' => $this->t('Is “@f” the same agency as “@r”?', ['@f' => $c['file'], '@r' => $e['name']]),
          '#options' => [
            'yes' => (string) $this->t('Yes. Save it on this row and remember “@f” as another name for @r.', ['@f' => $c['file'], '@r' => $e['name']]),
            'no' => (string) $this->t('No. This file is for a different agency (do not save).'),
          ],
          '#default_value' => NULL,
        ],
      ];
    }
    if ($have) {
      $form['replace'] = [
        '#type' => 'checkbox', '#required' => TRUE,
        '#title' => $this->t('Replace the @y data imported on @date from @file', ['@y' => 'FY' . $y['fy'], '@date' => Format::apDate((int) $have['imported']), '@file' => $have['filename']]),
        '#description' => $this->t('The earlier data cannot be brought back, but you can import that file again.'),
      ];
    }
    $form['actions'] = ['#type' => 'actions',
      'save' => self::primary((string) ($have ? $this->t('Replace and save') : $this->t('Save')), ['#submit' => ['::save'], '#validate' => ['::validateSave']]),
      'again' => self::outline((string) $this->t('Choose a different file'), ['#submit' => ['::restart'], '#limit_validation_errors' => []]),
    ];
    return $form;
  }

  /**
   * Counts rows, or program blocks for agency tables.
   */
  private function countRows(array $set): int {
    return isset($set['blocks']) ? count($set['blocks']) : count($set);
  }

  /**
   * Total of the budget-year money column, as text.
   */
  private function total(array $t, array $set): string {
    if (isset($set['blocks'])) {
      $sum = 0.0;
      foreach ($set['blocks']['Agency total'] ?? [] as $line => $v) {
        $sum += (float) ($v['Budget year'] ?? 0);
      }
      return Format::value($sum, 'money');
    }
    foreach ($t['cols'] as [$h, $kind]) {
      if ($h === 'Budget year' && $kind === 'money' && empty($t['fixed'])) {
        return Format::value(array_sum(array_map(fn($r) => (float) ($r[$h] ?? 0), $set)), 'money');
      }
    }
    return '—';
  }

  /**
   * Nearest other year with data for this item: [fy, data] or NULL.
   */
  private function priorData(int $fy, string $item): ?array {
    foreach ($this->store->yearsWith($item, FALSE) as $other) {
      if ($other !== $fy) {
        return [$other, $this->store->get($other, $item)['data']];
      }
    }
    return NULL;
  }

  /**
   * Validates the upload and runs the importer.
   */
  public function validateCheck(array &$form, FormStateInterface $form_state): void {
    $files = $this->getRequest()->files->get('files', []);
    $file = $files['xlsx'] ?? NULL;
    if (!$file || !$file->isValid()) {
      $form_state->setErrorByName('xlsx', $this->t('Choose an .xlsx file to upload.'));
      return;
    }
    if ($file->getSize() > self::MAX) {
      $form_state->setErrorByName('xlsx', $this->t('The file is larger than 10 MB. Remove pictures or extra sheets and try again.'));
      return;
    }
    $name = $file->getClientOriginalName();
    if (strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'xlsx') {
      $form_state->setErrorByName('xlsx', $this->t('"@n" is not an .xlsx file. In Excel choose File > Save As > Excel Workbook (*.xlsx).', ['@n' => $name]));
      return;
    }
    [$y, $e] = $this->info($form_state->get('fy'), $form_state->get('item'));
    $aliases = [];
    if ($e['wb'] === 'agency') {
      $slug = substr((string) $form_state->get('item'), 7);
      foreach ($this->store->agencyIndex()[$slug]['names'] ?? [] as $n) {
        $aliases[] = $n;
      }
    }
    $res = (new Importer())->run($file->getRealPath(), $form_state->get('item'), $y['fy'], $e['wb'] === 'agency' ? $e['name'] : '', $aliases);
    if ($res['errors']) {
      $list = ['#theme' => 'item_list', '#items' => $res['errors']];
      $msg = $this->formatPlural(count($res['errors']), 'The file was not imported. Fix this problem in Excel and upload it again:', 'The file was not imported. Fix these @count problems in Excel and upload it again:');
      $form_state->setErrorByName('xlsx', Markup::create($msg . \Drupal::service('renderer')->renderInIsolation($list)));
      return;
    }
    $form_state->set('result', ['data' => $res['data'], 'filename' => $name, 'agency_check' => $res['agency_check'] ?? NULL]);
  }

  /**
   * Stores the parsed data and shows the preview.
   */
  public function check(array &$form, FormStateInterface $form_state): void {
    $this->temp()->set($form_state->get('fy') . '|' . $form_state->get('item'), $form_state->get('result'));
    $form_state->set('result', NULL);
    $form_state->set('preview', TRUE);
    $form_state->setRebuild();
  }

  /**
   * Makes sure the preview is still there.
   */
  public function validateSave(array &$form, FormStateInterface $form_state): void {
    if (!$this->temp()->get($form_state->get('fy') . '|' . $form_state->get('item'))) {
      $form_state->setErrorByName('', $this->t('The preview expired. Upload the file again.'));
      return;
    }
    if (isset($form['agency'])) {
      $v = (string) $form_state->getValue('agency_same');
      if ($v === '') {
        $form_state->setErrorByName('agency_same', $this->t('Is this the same agency? Choose Yes or No.'));
      }
      elseif ($v === 'no') {
        $form_state->setErrorByName('agency_same', $this->t('Nothing was saved. Choose a different file, or upload this one on its own agency row. If it is a new agency, add it on Step 1: Departments.'));
      }
    }
  }

  /**
   * Saves the data set.
   */
  public function save(array &$form, FormStateInterface $form_state): void {
    $key = $form_state->get('fy') . '|' . $form_state->get('item');
    $p = $this->temp()->get($key);
    $this->store->put((int) $form_state->get('fy'), $form_state->get('item'), $p['data'], $p['filename'], (int) $this->currentUser()->id());
    if (!empty($p['agency_check']) && $form_state->getValue('agency_same') === 'yes') {
      $slug = substr((string) $form_state->get('item'), 7);
      $this->store->addAlias((int) $form_state->get('fy'), $slug, $p['agency_check']['file']);
      \Drupal::logger('meck_budget_book')->notice('FY@fy import: Settings B4 "@f" confirmed as agency @s (match @sc%) by @u; name remembered.', ['@fy' => $form_state->get('fy'), '@f' => $p['agency_check']['file'], '@s' => $slug, '@sc' => $p['agency_check']['score'], '@u' => $this->currentUser()->getAccountName()]);
    }
    $this->temp()->delete($key);
    [, $e] = $this->info($form_state->get('fy'), $form_state->get('item'));
    $this->messenger()->addStatus($this->t('@name imported from @file.', ['@name' => $e['name'], '@file' => $p['filename']]));
    $form_state->setRedirect('meck_budget_book.wizard', ['fy' => $form_state->get('fy')]);
  }

  /**
   * Back to the upload step.
   */
  public function restart(array &$form, FormStateInterface $form_state): void {
    $this->temp()->delete($form_state->get('fy') . '|' . $form_state->get('item'));
    $form_state->set('preview', FALSE);
    $form_state->setRebuild();
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {}

}
