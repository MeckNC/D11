<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book\Form;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\meck_budget_book\Builder;
use Drupal\meck_budget_book\Intro;
use Drupal\meck_budget_book\Spec;

/**
 * Step 3: review the checklist, preview, and publish.
 */
final class ReviewForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'meck_budget_book_review';
  }

  /**
   * Checklist gaps: [missing workbooks, unchecked texts].
   */
  private function gaps(array $y): array {
    $items = $this->store->items($y['fy']);
    $missing = [];
    foreach ($this->store->expected($y) as $item => $e) {
      if (!isset($items[$item])) {
        $missing[] = $e['name'];
      }
    }
    $texts = [];
    foreach (Spec::TEXT_PAGES as $p => $label) {
      if (empty($y['texts'][$p]['checked'])) {
        $texts[] = $label;
      }
    }
    // 1.9.0: Introduction sections that show but are not checked.
    foreach (array_keys(Intro::SECTIONS) as $s) {
      if (Intro::filled($y, $s) && !Intro::get($y, $s)['checked']) {
        $texts[] = 'Introduction: ' . Intro::title($y, $s);
      }
    }
    return [$missing, $texts];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $fy = NULL): array {
    $y = $this->loadYear($fy);
    $form_state->set('fy', $y['fy']);
    self::wrap($form);
    $form['#title'] = $this->t('Review and publish @y', ['@y' => self::label($y)]);
    $form['steps'] = ['#markup' => '<ol class="mbb-steps"><li class="is-done"><a href="' . Url::fromRoute('meck_budget_book.departments', ['fy' => $y['fy']])->toString() . '">' . $this->t('Departments') . '</a></li><li class="is-done"><a href="' . Url::fromRoute('meck_budget_book.wizard', ['fy' => $y['fy']])->toString() . '">' . $this->t('Text and workbooks') . '</a></li><li class="is-current" aria-current="step">' . $this->t('Review and publish') . '</li></ol>'];
    [$missing, $texts] = $this->gaps($y);
    $items = $this->store->items($y['fy']);
    $warn = array_sum(array_map(fn($i) => (int) $i['warnings'], $items));
    $example = array_filter($items, fn($i) => (int) $i['example'] === 1);
    $check = function (bool $ok, string $text) {
      return ['#allowed_tags' => \Drupal\meck_budget_book\Icon::tags(), '#markup' => \Drupal\meck_budget_book\Icon::svg($ok ? 'check-circle' : 'alert-circle', $ok ? 'mbb-ok' : 'mbb-warn') . ' <span class="visually-hidden">' . ($ok ? 'Done: ' : 'To do: ') . '</span>' . $text];
    };
    $list = [
      $check(!$missing, $missing ? (string) $this->formatPlural(count($missing), '1 workbook not uploaded: @list', '@count workbooks not uploaded: @list', ['@list' => implode(', ', $missing)]) : (string) $this->t('Every workbook is uploaded.')),
      $check(!$texts, $texts ? (string) $this->t('Text not checked yet: @list', ['@list' => implode(', ', $texts)]) : (string) $this->t('All page text is checked.')),
      $check(!$warn, $warn ? (string) $this->formatPlural($warn, '1 import warning to look over.', '@count import warnings to look over.') : (string) $this->t('No import warnings.')),
      $check(!$example, $example ? (string) $this->formatPlural(count($example), '1 workbook is EXAMPLE data. Pages will show an "Example data" notice.', '@count workbooks are EXAMPLE data. Pages will show an "Example data" notice.') : (string) $this->t('No example data.')),
    ];
    $form['check_h'] = ['#markup' => '<h2>' . $this->t('Checklist') . '</h2>'];
    $form['checklist'] = ['#theme' => 'item_list', '#items' => $list, '#attributes' => ['class' => ['mbb-checklist']]];
    $links = [];
    foreach (Spec::PAGES as $k => [$title]) {
      $links[] = ['#type' => 'link', '#title' => $title, '#url' => Builder::chapterUrl($k, ['fy' => $y['fy'], 'preview' => 1])];
    }
    foreach (array_slice($y['departments'], 0, 3) as $d) {
      $links[] = ['#type' => 'link', '#title' => $d['name'], '#url' => Url::fromRoute('meck_budget_book.agency', ['slug' => $d['slug']], ['query' => ['fy' => $y['fy'], 'preview' => 1]])];
    }
    $form['prev_h'] = ['#markup' => '<h2>' . $this->t('Preview') . '</h2><p>' . $this->t('Preview links show this year as visitors will see it. Only budget editors can preview a draft.') . '</p>'];
    $form['prev'] = ['#theme' => 'item_list', '#items' => $links];
    $form['pub_h'] = ['#markup' => '<h2>' . $this->t('Publish') . '</h2>'];
    if ($y['status'] === 'published') {
      $form['state'] = ['#markup' => '<p>' . $this->t('This year is published.') . '</p>'];
      $form['actions'] = ['#type' => 'actions', 'unpublish' => self::outline((string) $this->t('Unpublish'), ['#submit' => ['::unpublish']])];
    }
    else {
      $newest = $this->store->newestPublished();
      $form['state'] = ['#markup' => '<p>' . ($newest && $newest > $y['fy']
        ? $this->t('FY@n stays the default public year because it is newer. Visitors can pick FY@fy from the year picker.', ['@n' => $newest, '@fy' => $y['fy']])
        : $this->t('When published, FY@fy becomes the default year on every budget page.', ['@fy' => $y['fy']])) . '</p>'];
      if ($missing || $texts) {
        $form['confirm'] = ['#type' => 'checkbox', '#title' => $this->t('Publish anyway. Pages without a workbook for this year will say the data is not available.')];
      }
      $form['actions'] = ['#type' => 'actions', 'publish' => self::primary((string) $this->t('Publish @y', ['@y' => self::label($y)]))];
    }
    $form['actions']['back'] = ['#type' => 'link', '#title' => $this->t('Back to workbooks'), '#url' => Url::fromRoute('meck_budget_book.wizard', ['fy' => $y['fy']]), '#attributes' => ['class' => ['usa-button', 'usa-button--outline', 'button']]];
    $form['actions']['delete'] = ['#type' => 'link', '#title' => $this->t('Delete this year'), '#url' => Url::fromRoute('meck_budget_book.delete', ['fy' => $y['fy']]), '#attributes' => ['class' => ['mbb-oplink', 'mbb-danger']]];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $y = $this->loadYear($form_state->get('fy'));
    if ($y['status'] !== 'published' && $form_state->getTriggeringElement()['#parents'] === ['publish']) {
      [$missing, $texts] = $this->gaps($y);
      if (($missing || $texts) && !$form_state->getValue('confirm')) {
        $form_state->setErrorByName('confirm', $this->t('Some items are not done. Finish them, or check "Publish anyway".'));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $y = $this->loadYear($form_state->get('fy'));
    $y['status'] = 'published';
    $y['published'] = \Drupal::time()->getRequestTime();
    $this->store->saveYear($y);
    $this->messenger()->addStatus($this->t('@y is published.', ['@y' => self::label($y)]));
    $form_state->setRedirect('meck_budget_book.admin.years');
  }

  /**
   * Back to draft.
   */
  public function unpublish(array &$form, FormStateInterface $form_state): void {
    $y = $this->loadYear($form_state->get('fy'));
    $y['status'] = 'draft';
    $y['published'] = NULL;
    $this->store->saveYear($y);
    $this->messenger()->addStatus($this->t('@y is a draft again and no longer public.', ['@y' => self::label($y)]));
  }

}
