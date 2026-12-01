<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book\Form;

use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_budget_book\Intro;
use Drupal\meck_budget_book\NdpGroups;
use Drupal\meck_budget_book\Spec;

/**
 * Starts a new budget year as a copy of the newest published year.
 */
final class StartForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'meck_budget_book_start';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    self::wrap($form);
    $src = $this->store->newestPublished();
    $years = array_keys($this->store->years());
    $default = $years ? max($years) + 1 : ((int) date('n') >= 7 ? (int) date('Y') + 1 : (int) date('Y'));
    $form['intro'] = ['#markup' => '<p>' . ($src
      ? $this->t('The new year starts as a draft copy of <strong>FY@src</strong>, the newest published year: its departments, page text and table list. No figures are copied; every workbook starts as Not uploaded.', ['@src' => $src])
      : $this->t('No year is published yet, so this year starts with the standard department list and empty page text.')) . '</p>'];
    $form['fy'] = [
      '#type' => 'number', '#title' => $this->t('Fiscal year'), '#required' => TRUE, '#min' => 2000, '#max' => 2100,
      '#default_value' => $default, '#field_prefix' => 'FY',
      '#description' => $this->t('Four digits, for example @d. Earlier years can be added too; the public pages still open on the newest published year.', ['@d' => $default]),
    ];
    $form['stage'] = [
      '#type' => 'radios', '#title' => $this->t('Budget stage'), '#default_value' => 'Adopted',
      '#options' => ['Recommended' => $this->t('Recommended'), 'Adopted' => $this->t('Adopted')],
      '#description' => $this->t('Shown in headings, for example "FY@d Adopted".', ['@d' => $default]),
    ];
    $form['actions'] = ['#type' => 'actions', 'submit' => self::primary((string) $this->t('Start year and go to Step 1'))];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $fy = (int) $form_state->getValue('fy');
    if ($this->store->year($fy)) {
      $form_state->setErrorByName('fy', $this->t('FY@fy already exists. Open it from Annual budget > Manage years instead.', ['@fy' => $fy]));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $fy = (int) $form_state->getValue('fy');
    $src = $this->store->newestPublished();
    $from = $src ? $this->store->year($src) : NULL;
    $texts = [];
    foreach (Spec::TEXT_PAGES as $p => $label) {
      $texts[$p] = ['text' => $from['texts'][$p]['text'] ?? '', 'checked' => FALSE];
    }
    // 1.10.0: the landing subtitle is copied to check with its text.
    if (trim((string) ($from['texts']['landing']['subtitle'] ?? '')) !== '') {
      $texts['landing']['subtitle'] = (string) $from['texts']['landing']['subtitle'];
    }
    // 1.9.0: the Introduction text sections, copied to check (not the
    // Roadmap: each year's timeline starts empty, like other component
    // chapters).
    foreach (array_keys(Intro::SECTIONS) as $s) {
      $k = Intro::textKey($s);
      if ($from && !empty($from['texts'][$k]) && is_array($from['texts'][$k])) {
        $texts[$k] = ['checked' => FALSE] + $from['texts'][$k];
        $texts[$k]['checked'] = FALSE;
      }
    }
    // 1.15.0: the Non-departmental groups carry forward as they are.
    if ($from && !empty($from['texts'][NdpGroups::TEXT_KEY]) && is_array($from['texts'][NdpGroups::TEXT_KEY])) {
      $texts[NdpGroups::TEXT_KEY] = $from['texts'][NdpGroups::TEXT_KEY];
    }
    $this->store->saveYear([
      'fy' => $fy,
      'stage' => in_array($form_state->getValue('stage'), ['Recommended', 'Adopted'], TRUE) ? $form_state->getValue('stage') : 'Adopted',
      'status' => 'draft',
      'departments' => $from ? $from['departments'] : Spec::defaultDepartments(),
      'texts' => $texts,
      'source_fy' => $src,
    ]);
    $this->messenger()->addStatus($this->t('FY@fy draft started.', ['@fy' => $fy]));
    $form_state->setRedirect('meck_budget_book.departments', ['fy' => $fy]);
  }

}
