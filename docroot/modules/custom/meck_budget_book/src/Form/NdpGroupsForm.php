<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book\Form;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\meck_budget_book\Format;
use Drupal\meck_budget_book\NdpGroups;
use Drupal\meck_budget_book\Spec;

/**
 * 1.15.0: Non-departmental groups. One row per program in the year's
 * Non-departmental workbook, with the group its card is listed under on
 * /budget ("Non-departmental Budgets"). Saved in the year's texts JSON
 * (NdpGroups::TEXT_KEY); "Suggested" keeps the built-in default.
 */
final class NdpGroupsForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'meck_budget_book_ndp_groups';
  }

  /**
   * The year's programs: slug => [name, total].
   */
  private function programs(array $y): array {
    $out = [];
    foreach ($y['departments'] as $d) {
      if (($d['kind'] ?? '') !== 'nondept') {
        continue;
      }
      $blocks = $this->store->get((int) $y['fy'], 'agency:' . $d['slug'])['data']['tables']['blocks'] ?? [];
      $lines = array_slice(Spec::schema()['lists']['LineItems'], 0, 6);
      foreach ($blocks as $pname => $b) {
        if ($pname === 'Agency total') {
          continue;
        }
        $name = Spec::programName((string) $pname);
        $t = NULL;
        foreach ($lines as $l) {
          if (is_numeric($b[$l]['Budget year'] ?? NULL)) {
            $t = ($t ?? 0) + (float) $b[$l]['Budget year'];
          }
        }
        $out[Spec::slug($name)] = [$name, $t];
      }
    }
    return $out;
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $fy = NULL): array {
    $y = $this->loadYear($fy);
    $form_state->set('fy', $y['fy']);
    self::wrap($form);
    $form['#title'] = $this->t('Non-departmental groups for @y', ['@y' => self::label($y)]);
    $progs = $this->programs($y);
    if (!$progs) {
      $form['none'] = ['#markup' => '<p>' . $this->t('Import the Non-departmental workbook for this year first. Its programs are listed here once it is in.') . '</p>'];
      return $form;
    }
    $form['help'] = ['#markup' => '<p>' . $this->t('Each Non-departmental program has its own card and page under "Non-departmental Budgets" on the budget book. Choose the group each one is listed under. "Suggested" uses the built-in grouping; new programs with no suggestion go under "@o".', ['@o' => NdpGroups::title('other')]) . '</p>'];
    $opts = NdpGroups::options();
    $form['table'] = [
      '#type' => 'table',
      '#header' => [$this->t('Program'), ['data' => $this->t('FY@fy total', ['@fy' => $y['fy']]), 'class' => ['mbb-num']], $this->t('Group')],
      '#attributes' => ['class' => ['mbb-admin-table']],
    ];
    foreach ($progs as $slug => [$name, $total]) {
      $suggest = NdpGroups::DEFAULTS[$slug] ?? 'other';
      $form['table'][$slug] = [
        'name' => ['#markup' => '<strong>' . htmlspecialchars($name) . '</strong>'],
        'total' => ['#markup' => $total === NULL ? '' : Format::value($total, 'money'), '#wrapper_attributes' => ['class' => ['mbb-num']]],
        'group' => [
          '#type' => 'select',
          '#title' => $this->t('Group for @n', ['@n' => $name]),
          '#title_display' => 'invisible',
          '#options' => ['' => $this->t('Suggested: @g', ['@g' => NdpGroups::title($suggest)])] + $opts,
          '#default_value' => NdpGroups::isSet($y, $slug) ? $y['texts'][NdpGroups::TEXT_KEY][$slug] : '',
        ],
      ];
    }
    $form['actions'] = [
      '#type' => 'actions',
      'submit' => self::primary((string) $this->t('Save groups')),
      'cancel' => ['#type' => 'link', '#title' => $this->t('Back to Manage agencies'), '#url' => Url::fromRoute('meck_budget_book.admin.agencies', [], ['query' => ['fy' => $y['fy']]]), '#attributes' => ['class' => ['usa-button', 'usa-button--outline', 'button']]],
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $y = $this->loadYear($form_state->get('fy'));
    $set = [];
    foreach ((array) $form_state->getValue('table') as $slug => $row) {
      $g = (string) ($row['group'] ?? '');
      if (isset(NdpGroups::GROUPS[$g])) {
        $set[(string) $slug] = $g;
      }
    }
    $y['texts'][NdpGroups::TEXT_KEY] = $set;
    $this->store->saveYear($y);
    $this->messenger()->addStatus($this->t('Non-departmental groups saved.'));
  }

}
