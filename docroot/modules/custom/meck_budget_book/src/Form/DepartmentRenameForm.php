<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book\Form;

use Drupal\Component\Utility\Html;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\meck_budget_book\AgencyMatcher;
use Drupal\meck_budget_book\Controller\AdminController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Rename a department, inline on the year page (1.4.0).
 *
 * The agency slug (its page address and the agency:SLUG data key) never
 * changes, so data stays linked across years. The old name is saved in the
 * year's "aliases" list, so AgencyMatcher and workbook imports still find
 * it. Earlier years keep their own printed name unless "Show new name in
 * earlier years too" is checked.
 */
final class DepartmentRenameForm extends FormBase {

  private const IDS = ['name' => 'mbb-rename-name', 'earlier' => 'mbb-rename-earlier'];

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'meck_budget_book_department_rename';
  }

  /**
   * The department record on this year's list, or 404.
   */
  private function dept(array $y, string $slug): array {
    foreach ($y['departments'] as $d) {
      if ($d['slug'] === $slug) {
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
    $form['#action'] = Url::fromRoute('meck_budget_book.wizard', ['fy' => $y['fy']], ['query' => ['op' => 'rename', 'agency' => $slug], 'fragment' => 'mbb-rename'])->toString();
    $form['#attributes']['id'] = 'mbb-rename';
    $form['#attributes']['aria-labelledby'] = 'mbb-rename-h';
    $form['errsum'] = ['#markup' => '', '#weight' => -100];
    $form['h'] = ['#markup' => '<h3 id="mbb-rename-h" tabindex="-1">' . $this->t('Rename @n', ['@n' => $d['name']]) . '</h3>'];
    $addr = Url::fromRoute('meck_budget_book.agency', ['slug' => $slug])->toString();
    $form['note'] = ['#allowed_tags' => \Drupal\meck_budget_book\Icon::tags(), '#markup' => '<div class="mbb-note">' . \Drupal\meck_budget_book\Icon::svg('fa-link') . '<p>' . $this->t('The agency key <span class="mbb-key">@s</span>, its page address (@a) and its data links stay the same. The current name is saved as an old name, so earlier years stay linked and workbook imports that use the old name still find this department.', ['@s' => $slug, '@a' => $addr]) . '</p></div>'];
    if ($y['status'] === 'published') {
      $form['pub'] = AdminController::notice('warn', (string) $this->t('<strong>FY@fy is published.</strong> The new name shows on the live budget book as soon as you save.', ['@fy' => $y['fy']]));
    }
    $form['name'] = [
      '#type' => 'textfield', '#title' => $this->t('New name'), '#required' => TRUE, '#maxlength' => 128, '#id' => self::IDS['name'],
      '#default_value' => $d['name'],
      '#description' => $this->t('Use the name printed in the FY@fy budget book. It is checked against other agencies before saving.', ['@fy' => $y['fy']]),
    ];
    $form['old'] = ['#markup' => $this->oldNames($slug, $d)];
    $form['earlier'] = [
      '#type' => 'checkbox', '#id' => self::IDS['earlier'], '#default_value' => 0,
      '#title' => $this->t('Show new name in earlier years too'),
      '#description' => $this->t('Leave unchecked so FY@p and earlier keep the name printed in their own budget book. The data stays linked either way.', ['@p' => $y['fy'] - 1]),
    ];
    $form['actions'] = ['#type' => 'actions', '#attributes' => ['class' => ['mbb-row-actions']],
      'submit' => self::primary((string) $this->t('Save new name')),
      'cancel' => ['#type' => 'link', '#title' => $this->t('Cancel'), '#url' => Url::fromRoute('meck_budget_book.wizard', ['fy' => $y['fy']], ['fragment' => 'mbb-departments']), '#attributes' => ['class' => ['usa-button', 'usa-button--outline']]],
    ];
    return $form;
  }

  /**
   * The read-only "Old names remembered" list.
   */
  private function oldNames(string $slug, array $d): string {
    $printed = [];
    $saved = [];
    foreach ($this->store->years() as $fy => $y) {
      foreach ($y['departments'] as $r) {
        if ($r['slug'] === $slug) {
          $printed[$r['name']][] = $fy;
          foreach ((array) ($r['aliases'] ?? []) as $a) {
            $saved[$a] = TRUE;
          }
        }
      }
    }
    foreach ($this->store->retired()[$slug]['aliases'] ?? [] as $a) {
      $saved[$a] = TRUE;
    }
    $li = [];
    $cur = $printed[$d['name']] ?? [];
    $li[] = '<li><span>' . Html::escape($d['name']) . '</span><small>' . $this->t('Current name. Printed in @y. Saved as an old name when you rename.', ['@y' => self::fyList($cur)]) . '</small></li>';
    $seen = [AgencyMatcher::key($d['name'])];
    foreach ($printed as $n => $fys) {
      if (!in_array(AgencyMatcher::key((string) $n), $seen, TRUE)) {
        $seen[] = AgencyMatcher::key((string) $n);
        $li[] = '<li><span>' . Html::escape((string) $n) . '</span><small>' . $this->t('Printed in @y', ['@y' => self::fyList($fys)]) . '</small></li>';
      }
    }
    foreach (array_keys($saved) as $n) {
      if (!in_array(AgencyMatcher::key((string) $n), $seen, TRUE)) {
        $seen[] = AgencyMatcher::key((string) $n);
        $li[] = '<li><span>' . Html::escape((string) $n) . '</span><small>' . $this->t('Saved name (workbook spelling or earlier rename)') . '</small></li>';
      }
    }
    return '<div class="form-item"><h4 class="form-item__label" id="mbb-rename-old">' . $this->t('Old names remembered') . '</h4><div class="mbb-ro"><ul class="mbb-oldnames" aria-labelledby="mbb-rename-old">' . implode('', $li) . '</ul></div><div class="form-item__description">' . $this->t('Read only. Old names are kept so data links across years and the name match on import still work.') . '</div></div>';
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $y = $this->loadYear($form_state->get('fy'));
    $slug = (string) $form_state->get('slug');
    $d = $this->dept($y, $slug);
    $name = trim((string) $form_state->getValue('name'));
    if ($name !== '') {
      $plan = AgencyMatcher::plan([$name], $this->store->agencyIndex(TRUE))[0];
      if (AgencyMatcher::key($name) === '') {
        $form_state->setErrorByName('name', $this->t('Enter a name with letters or numbers.'));
      }
      elseif ($name === $d['name']) {
        $form_state->setErrorByName('name', $this->t('That is already its name. Type the new name.'));
      }
      elseif ($plan['status'] === 'exact' && $plan['slug'] !== $slug) {
        $other = $this->store->agencyIndex(TRUE)[$plan['slug']]['name'] ?? $plan['slug'];
        $form_state->setErrorByName('name', $this->t('“@n” is a name of another agency, @o. Choose a different name.', ['@n' => $name, '@o' => $other]));
      }
    }
    self::errorSummary($form, $form_state, self::IDS);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $y = $this->loadYear($form_state->get('fy'));
    $slug = (string) $form_state->get('slug');
    $old = $this->dept($y, $slug)['name'];
    $name = trim((string) $form_state->getValue('name'));
    $earlier = (bool) $form_state->getValue('earlier');
    $changed = $this->store->renameDepartment($y['fy'], $slug, $name, $earlier);
    $this->logger('meck_budget_book')->notice('FY@fy year page: renamed department "@o" to "@n" (@s, slug unchanged, old name saved as alias) by @u. Earlier years too: @e. Years changed: @y.', [
      '@fy' => $y['fy'], '@o' => $old, '@n' => $name, '@s' => $slug, '@u' => $this->currentUser()->getAccountName(),
      '@e' => $earlier ? 'yes' : 'no', '@y' => self::fyList($changed) ?: 'none',
    ]);
    $this->messenger()->addStatus($earlier && count($changed) > 1
      ? $this->t('@o is now @n in @y. “@o” is remembered as an old name.', ['@o' => $old, '@n' => $name, '@y' => self::fyList($changed)])
      : $this->t('@o is now @n in FY@fy. Earlier years keep their printed name, and “@o” is remembered as an old name.', ['@o' => $old, '@n' => $name, '@fy' => $y['fy']]));
    $form_state->setRedirect('meck_budget_book.wizard', ['fy' => $y['fy']], ['fragment' => 'mbb-departments']);
  }

}
