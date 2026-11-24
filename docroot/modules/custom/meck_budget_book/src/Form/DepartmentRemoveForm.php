<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book\Form;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\meck_budget_book\Format;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Remove a department from one year: the confirm screen (1.4.0).
 *
 * Deletes only that year's agency:SLUG data set and its row on that year's
 * list. Other years are not touched. The slug and its names are kept (in
 * state when no other year lists it), so adding it back links up again.
 * Non-departmental cannot be removed.
 */
final class DepartmentRemoveForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'meck_budget_book_department_remove';
  }

  /**
   * The removable department, or 404.
   */
  private function dept(array $y, string $slug): array {
    foreach ($y['departments'] as $d) {
      if ($d['slug'] === $slug && ($d['kind'] ?? '') !== 'nondept') {
        return $d;
      }
    }
    throw new NotFoundHttpException();
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $fy = NULL, $slug = NULL): array {
    $y = $this->loadYear($form_state->get('fy') ?? $fy);
    $slug = (string) ($form_state->get('slug') ?? $slug);
    $d = $this->dept($y, $slug);
    $form_state->set('fy', $y['fy']);
    $form_state->set('slug', $slug);
    self::wrap($form);
    // Server-side validation with an error summary, not browser bubbles.
    $form['#attributes']['novalidate'] = 'novalidate';
    $have = $this->store->items($y['fy'])['agency:' . $slug] ?? NULL;
    $others = array_values(array_diff($this->store->yearsWith('agency:' . $slug, FALSE), [$y['fy']]));
    $listed = [];
    foreach ($this->store->years() as $k => $yy) {
      if ($k !== $y['fy'] && in_array($slug, array_column($yy['departments'], 'slug'), TRUE)) {
        $listed[] = $k;
      }
    }
    $other_years = array_values(array_unique(array_merge($others, $listed)));
    $fyl = 'FY' . $y['fy'];
    $li = [];
    if ($have) {
      $li[] = $this->t('Workbook @f, imported @d', ['@f' => $have['filename'], '@d' => Format::apDate((int) $have['imported'])]);
      $li[] = (int) $have['warnings']
        ? $this->formatPlural((int) $have['warnings'], 'Its budget tables, 1 import warning and its row on the @y list', 'Its budget tables, @count import warnings and its row on the @y list', ['@y' => $fyl])
        : $this->t('Its budget tables and its row on the @y list', ['@y' => $fyl]);
    }
    else {
      $li[] = $this->t('Its row on the @y list (no workbook has been imported for @y)', ['@y' => $fyl]);
    }
    $form['errsum'] = ['#markup' => '', '#weight' => -100];
    $form['box'] = ['#allowed_tags' => \Drupal\meck_budget_book\Icon::tags(), '#markup' => '<div class="mbb-danger-box" role="region" aria-labelledby="mbb-rm-h"><h2 id="mbb-rm-h">' . \Drupal\meck_budget_book\Icon::svg('fa-triangle-exclamation') . $this->t('Remove @n from @y?', ['@n' => $d['name'], '@y' => $fyl]) . '</h2>'
      . '<p>' . $this->t('This deletes the @y data imported for @n, and only that:', ['@n' => $d['name'], '@y' => $fyl]) . '</p><ul><li>' . implode('</li><li>', array_map('strval', $li)) . '</li></ul>'
      . '<p><strong>' . $this->t('Other years are not touched.') . '</strong> '
      . ($other_years ? $this->formatPlural(count($other_years), '@list keeps its data, pages and printed name.', '@list keep their data, pages and printed names.', ['@list' => self::fyList($other_years)]) . ' ' : '')
      . $this->t('The agency key <span class="mbb-key">@s</span> and its old names are kept, so you can add it back to @y later and it links up again.', ['@s' => $slug, '@y' => $fyl]) . '</p>'
      . ($y['status'] === 'published' ? '<p><strong>' . $this->t('@y is published.', ['@y' => $fyl]) . '</strong> ' . $this->t('The @y figures for @n leave the live budget book right away.', ['@n' => $d['name'], '@y' => $fyl]) . '</p>' : '')
      . '<p>' . $this->t('This can’t be undone. To get the @y data back, add the department again and import its workbook.', ['@y' => $fyl]) . '</p></div>'];
    $form['ok'] = [
      '#type' => 'checkbox', '#id' => 'mbb-remove-ok',
      '#title' => '<strong>' . $this->t('Yes, remove @n and delete its @y data', ['@n' => $d['name'], '@y' => $fyl]) . '</strong>',
      '#attributes' => ['aria-required' => 'true'],
    ];
    $form['actions'] = ['#type' => 'actions', '#attributes' => ['class' => ['mbb-row-actions']],
      'submit' => ['#type' => 'submit', '#value' => $this->t('Remove department'), '#attributes' => ['class' => ['usa-button']]],
      'cancel' => ['#type' => 'link', '#title' => $this->t('Cancel'), '#url' => Url::fromRoute('meck_budget_book.wizard', ['fy' => $y['fy']], ['fragment' => 'mbb-departments']), '#attributes' => ['class' => ['usa-button', 'usa-button--outline']]],
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    if (!$form_state->getValue('ok')) {
      $form_state->setErrorByName('ok', $this->t('Check the box to confirm, or choose Cancel.'));
    }
    self::errorSummary($form, $form_state, ['ok' => 'mbb-remove-ok']);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $y = $this->loadYear($form_state->get('fy'));
    $slug = (string) $form_state->get('slug');
    $had = $this->store->items($y['fy'])['agency:' . $slug] ?? NULL;
    $d = $this->store->removeDepartment($y['fy'], $slug);
    if ($d) {
      $this->logger('meck_budget_book')->notice('FY@fy year page: removed department "@n" (@s) from FY@fy by @u. Deleted FY@fy data: @data. Other years untouched; slug and names kept.', [
        '@fy' => $y['fy'], '@n' => $d['name'], '@s' => $slug, '@u' => $this->currentUser()->getAccountName(),
        '@data' => $had ? $had['filename'] : 'none',
      ]);
      $this->messenger()->addStatus($this->t('@n removed from FY@fy. Other years are not changed.', ['@n' => $d['name'], '@fy' => $y['fy']]));
    }
    $form_state->setRedirect('meck_budget_book.wizard', ['fy' => $y['fy']], ['fragment' => 'mbb-departments']);
  }

}
