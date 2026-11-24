<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book\Form;

use Drupal\Component\Utility\Html;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\meck_budget_book\AgencyMatcher;
use Drupal\meck_budget_book\Spec;
use Drupal\meck_budget_book\Store;

/**
 * Add department, inline on the year page (1.4.0).
 *
 * The name goes through the 1.3.0 AgencyMatcher first. An exact match (a
 * slug, name or alias already recorded) is linked to that agency. A name
 * that is only like an existing agency shows "Is this an existing agency?"
 * and nothing is saved until someone chooses an agency or "Create as a new
 * agency". Fuzzy matches are never merged on their own.
 */
final class DepartmentAddForm extends FormBase {

  private const IDS = ['name' => 'mbb-add-name', 'kind' => 'mbb-add-kind', 'area' => 'mbb-add-area', 'match' => 'mbb-add-match'];

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'meck_budget_book_department_add';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $fy = NULL): array {
    $y = $this->loadYear($form_state->get('fy') ?? $fy);
    $form_state->set('fy', $y['fy']);
    self::wrap($form);
    // Server-side validation with an error summary, not browser bubbles.
    $form['#attributes']['novalidate'] = 'novalidate';
    $form['#action'] = Url::fromRoute('meck_budget_book.wizard', ['fy' => $y['fy']], ['query' => ['op' => 'add'], 'fragment' => 'mbb-add'])->toString();
    $form['#prefix'] = '<section class="mbb-panel" id="mbb-add" aria-labelledby="mbb-add-h">';
    $form['#suffix'] = '</section>';
    $form['errsum'] = ['#markup' => '', '#weight' => -100];
    $form['h'] = ['#markup' => '<h3 id="mbb-add-h" tabindex="-1">' . $this->t('Add a department to @y', ['@y' => 'FY' . $y['fy']]) . '</h3>'];
    if ($y['status'] === 'published') {
      $form['pub'] = \Drupal\meck_budget_book\Controller\AdminController::notice('warn', (string) $this->t('<strong>FY@fy is published.</strong> The new department goes on the live budget book as soon as its workbook is imported.', ['@fy' => $y['fy']]));
    }
    $form['grid'] = ['#type' => 'container', '#attributes' => ['class' => ['mbb-panel__grid']]];
    $form['grid']['name'] = [
      '#type' => 'textfield', '#title' => $this->t('Name'), '#required' => TRUE, '#maxlength' => 128, '#id' => self::IDS['name'],
      '#description' => $this->t('The name as printed in the FY@fy budget book.', ['@fy' => $y['fy']]),
      '#parents' => ['name'],
    ];
    $has_nd = (bool) array_filter($y['departments'], fn($d) => ($d['kind'] ?? '') === 'nondept');
    $form['grid']['kind'] = [
      '#type' => 'radios', '#title' => $this->t('Kind'), '#id' => self::IDS['kind'], '#parents' => ['kind'],
      '#options' => ['agency' => $this->t('Department'), 'nondept' => $this->t('Non-departmental')],
      '#default_value' => 'agency',
      '#description' => $has_nd ? $this->t('FY@fy already has its Non-departmental page.', ['@fy' => $y['fy']]) : '',
    ];
    if ($has_nd) {
      $form['grid']['kind']['nondept']['#disabled'] = TRUE;
    }
    $form['grid']['area'] = [
      '#type' => 'select', '#title' => $this->t('Service area'), '#required' => TRUE, '#id' => self::IDS['area'], '#parents' => ['area'],
      '#options' => array_combine(array_keys(Spec::FOCUS_AREAS), array_keys(Spec::FOCUS_AREAS)),
      '#empty_option' => $this->t('- Choose -'),
      '#description' => $this->t('Where the agency card goes on /budget. A workbook\'s Focus area or Manage agencies can change it later.'),
    ];
    if ($plan = $form_state->get('plan')) {
      $form['match'] = $this->matchFieldset($plan, $y);
    }
    $form['actions'] = ['#type' => 'actions', '#attributes' => ['class' => ['mbb-row-actions']],
      'submit' => self::primary((string) $this->t('Add department')),
      'cancel' => ['#type' => 'link', '#title' => $this->t('Cancel'), '#url' => Url::fromRoute('meck_budget_book.wizard', ['fy' => $y['fy']]), '#attributes' => ['class' => ['usa-button', 'usa-button--outline']]],
    ];
    return $form;
  }

  /**
   * "Is “NAME” an existing agency?" (the 1.3.0 choices).
   */
  private function matchFieldset(array $plan, array $y): array {
    $on = array_column($y['departments'], 'name', 'slug');
    $opts = [];
    foreach ($plan['suggestions'] as $s) {
      $label = '<strong>' . Html::escape($s['name']) . '</strong> — '
        . ($s['score'] >= AgencyMatcher::STRONG ? $this->t('strong match, @s%', ['@s' => $s['score']]) : $this->t('possible match, @s%', ['@s' => $s['score']]))
        . ($s['years'] ? ' · ' . $this->t('in @yrs', ['@yrs' => self::fyList($s['years'])]) : ' · ' . $this->t('removed earlier, name remembered'))
        . (isset($on[$s['slug']]) ? ' · ' . $this->t('already on the FY@fy list', ['@fy' => $y['fy']]) : '')
        . ' · <span class="mbb-key">' . Html::escape($s['slug']) . '</span>';
      if (AgencyMatcher::key($s['via']) !== AgencyMatcher::key($s['name'])) {
        $label .= ' · ' . $this->t('matched its earlier name “@v”', ['@v' => $s['via']]);
      }
      $opts['link:' . $s['slug']] = $label;
    }
    $opts['new'] = '<strong>' . $this->t('Create as a new agency') . '</strong> — ' . $this->t('new key') . ' <span class="mbb-key">' . Html::escape(Spec::slug($plan['name'])) . '</span>, ' . $this->t('no link to earlier years');
    return [
      '#type' => 'radios',
      '#id' => self::IDS['match'],
      '#title' => $this->t('Is “@n” an existing agency?', ['@n' => $plan['name']]),
      '#options' => $opts,
      '#attributes' => ['class' => ['mbb-match-opts']],
      '#wrapper_attributes' => ['class' => ['mbb-match']],
      '#description' => $this->t('This name is close to agencies from earlier years. Linking keeps one agency key, so its data connects across years; “@n” becomes its FY@fy name and its earlier name is kept as an old name. Nothing is linked unless you choose it.', ['@n' => $plan['name'], '@fy' => $y['fy']]),
      '#description_display' => 'before',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $y = $this->loadYear($form_state->get('fy'));
    $name = trim((string) $form_state->getValue('name'));
    if ($name !== '') {
      $form_state->set('result', NULL);
      $on = array_column($y['departments'], 'name', 'slug');
      $plan = AgencyMatcher::plan([$name], $this->store->agencyIndex(TRUE))[0];
      $asked = $form_state->get('plan');
      if (Spec::slug($name) === '') {
        $form_state->setErrorByName('name', $this->t('Enter a name with letters or numbers.'));
      }
      elseif ($plan['status'] === 'exact') {
        if (isset($on[$plan['slug']])) {
          $form_state->setErrorByName('name', $this->t('“@n” is already on the FY@fy list as @a.', ['@n' => $name, '@fy' => $y['fy'], '@a' => $on[$plan['slug']]]));
        }
        else {
          $form_state->set('result', ['action' => 'exact', 'slug' => $plan['slug']]);
        }
      }
      elseif ($plan['status'] === 'none') {
        $form_state->set('result', ['action' => 'new', 'slug' => Spec::slug($name)]);
      }
      elseif (!$asked || $asked['name'] !== $name) {
        // First time this name is checked: show the question, save nothing.
        $form_state->set('result', ['action' => 'ask', 'plan' => $plan]);
      }
      else {
        $c = (string) $form_state->getValue('match');
        if ($c === '') {
          $form_state->setErrorByName('match', $this->t('Choose the existing agency this name belongs to, or choose Create as a new agency.'));
        }
        elseif ($c === 'new') {
          if (isset($this->store->agencyIndex(TRUE)[Spec::slug($name)])) {
            $form_state->setErrorByName('match', $this->t('An agency with the key @s already exists. Link to it instead.', ['@s' => Spec::slug($name)]));
          }
          else {
            $form_state->set('result', ['action' => 'new', 'slug' => Spec::slug($name)]);
          }
        }
        elseif (str_starts_with($c, 'link:') && in_array(substr($c, 5), array_column($asked['suggestions'], 'slug'), TRUE)) {
          $slug = substr($c, 5);
          if (isset($on[$slug])) {
            $form_state->setErrorByName('match', $this->t('@a is already on the FY@fy list. To use this name, cancel and rename that row instead.', ['@a' => $on[$slug], '@fy' => $y['fy']]));
          }
          else {
            $form_state->set('result', ['action' => 'link', 'slug' => $slug, 'score' => array_column($asked['suggestions'], 'score', 'slug')[$slug] ?? NULL]);
          }
        }
        else {
          $form_state->setErrorByName('match', $this->t('Choose one of the answers.'));
        }
      }
    }
    if ($form_state->getValue('kind') === 'nondept' && array_filter($y['departments'], fn($d) => ($d['kind'] ?? '') === 'nondept')) {
      $form_state->setErrorByName('kind', $this->t('FY@fy already has its Non-departmental page. Choose Department.', ['@fy' => $y['fy']]));
    }
    self::errorSummary($form, $form_state, self::IDS);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $y = $this->loadYear($form_state->get('fy'));
    $r = $form_state->get('result');
    if (($r['action'] ?? '') === 'ask') {
      $form_state->set('plan', $r['plan']);
      $form_state->setRebuild();
      return;
    }
    $name = trim((string) $form_state->getValue('name'));
    $area = Spec::focusValue((string) $form_state->getValue('area'));
    $slug = $r['slug'];
    $who = $this->currentUser()->getAccountName();
    $log = $this->logger('meck_budget_book');
    if ($r['action'] === 'new') {
      $kind = $form_state->getValue('kind') === 'nondept' ? 'nondept' : 'agency';
      $d = ['slug' => $slug, 'name' => $name, 'kind' => $kind, 'focus' => $area, 'focus_override' => ''];
      $ok = $this->store->addDepartment($y['fy'], $d);
      $log->notice('FY@fy year page: added department "@n" as a new agency (@s, @k, @a) by @u.', ['@fy' => $y['fy'], '@n' => $name, '@s' => $slug, '@k' => $kind, '@a' => $area, '@u' => $who]);
      $msg = $this->t('@n added to FY@fy as a new agency.', ['@n' => $name, '@fy' => $y['fy']]);
    }
    else {
      $a = $this->store->agencyIndex(TRUE)[$slug];
      $d = $a['record'];
      $d['name'] = $name;
      $d['aliases'] = Store::aliasesFor($name, array_merge($a['names'], [$a['name']]));
      $d['focus'] = $area;
      $d += ['focus_override' => ''];
      $ok = $this->store->addDepartment($y['fy'], $d);
      $log->notice('FY@fy year page: added department "@n", linked to existing agency @o (@s, @how) by @u.', ['@fy' => $y['fy'], '@n' => $name, '@o' => $a['name'], '@s' => $slug, '@how' => $r['action'] === 'exact' ? 'exact match' : 'chosen, match ' . ($r['score'] ?? '?') . '%', '@u' => $who]);
      $msg = $this->t('@n added to FY@fy and linked to @o. Its page and earlier years stay together.', ['@n' => $name, '@fy' => $y['fy'], '@o' => $a['name']]);
    }
    if ($ok) {
      $this->messenger()->addStatus($msg);
    }
    else {
      $this->messenger()->addError($this->t('Nothing was added: that agency is already on the FY@fy list.', ['@fy' => $y['fy']]));
    }
    $form_state->setRedirect('meck_budget_book.wizard', ['fy' => $y['fy']], ['fragment' => 'mbb-departments']);
  }

}
