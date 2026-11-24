<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book\Form;

use Drupal\Component\Utility\Html;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\meck_budget_book\AgencyMatcher;
use Drupal\meck_budget_book\Spec;

/**
 * Step 1: new or defunct departments.
 *
 * 1.3.0: a new department name that is not exactly an agency from an
 * earlier year, but is like one (AgencyMatcher), goes to a confirmation
 * screen before anything is saved. Each such name must be linked to an
 * existing agency (keeping its slug, so its page, past years and the year
 * compare stay together) or created as a new agency. Fuzzy matches are
 * never linked without that choice.
 */
final class DepartmentsForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'meck_budget_book_departments';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $fy = NULL): array {
    $y = $this->loadYear($form_state->get('fy') ?? $fy);
    $form_state->set('fy', $y['fy']);
    self::wrap($form);
    if ($form_state->get('pending')) {
      return $this->buildConfirm($form, $form_state, $y);
    }
    $back = $form_state->get('values') ?? [];
    $form['#title'] = $this->t('Step 1: Departments for @y', ['@y' => self::label($y)]);
    $form['steps'] = self::steps();
    $form['intro'] = ['#markup' => '<p>' . $this->t('Are there new or defunct departments this year? Uncheck any department that no longer exists, and add new ones below. Each department gets its own Agency page workbook on the next screen. Past years keep their own department lists.') . '</p>'];
    $opts = [];
    $items = $this->store->items($y['fy']);
    foreach ($y['departments'] as $d) {
      if (($d['kind'] ?? '') === 'nondept') {
        continue;
      }
      $opts[$d['slug']] = $d['name'] . (isset($items['agency:' . $d['slug']]) ? ' ' . $this->t('(workbook uploaded)') : '');
    }
    $form['keep'] = [
      '#type' => 'checkboxes', '#title' => $this->t('Keep these departments'), '#options' => $opts,
      '#default_value' => isset($back['keep']) ? array_keys(array_filter($back['keep'])) : array_keys($opts),
      '#description' => $this->t('Non-Departmental is always kept.'),
    ];
    $form['new'] = [
      '#type' => 'textarea', '#title' => $this->t('New departments'), '#rows' => 3,
      '#default_value' => $back['new'] ?? '',
      '#description' => $this->t('One name per line, spelled exactly as in the Agency workbook Settings sheet. If a name looks like an agency from an earlier year (for example a new name or a different spelling), the next screen asks whether it is the same agency.'),
    ];
    $form['confirm'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Yes, delete the uploaded workbooks of departments I unchecked'),
      '#default_value' => $back['confirm'] ?? 0,
      '#description' => $this->t('Only needed when an unchecked department already has a workbook uploaded for this year.'),
    ];
    $form['actions'] = ['#type' => 'actions', 'submit' => self::primary((string) $this->t('Save and continue'))];
    return $form;
  }

  /**
   * The step list.
   */
  private static function steps(): array {
    return ['#markup' => '<ol class="mbb-steps"><li class="is-current" aria-current="step">' . t('Departments') . '</li><li>' . t('Text and workbooks') . '</li><li>' . t('Review and publish') . '</li></ol>'];
  }

  /**
   * The new names typed on Step 1, trimmed, blanks dropped.
   */
  private static function newNames(string $text): array {
    return array_values(array_filter(array_map('trim', preg_split('/\R/', $text)), 'strlen'));
  }

  /**
   * Slugs being removed.
   */
  private function removed(array $y, array $keep): array {
    $keep = array_filter($keep);
    $keep['non-departmental'] = 'non-departmental';
    return array_values(array_diff(array_column($y['departments'], 'slug'), array_keys($keep)));
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    if ($form_state->get('pending')) {
      return;
    }
    $y = $this->loadYear($form_state->get('fy'));
    $items = $this->store->items($y['fy']);
    $with = array_filter($this->removed($y, (array) $form_state->getValue('keep')), fn($s) => isset($items['agency:' . $s]));
    if ($with && !$form_state->getValue('confirm')) {
      $form_state->setErrorByName('confirm', $this->t('Some unchecked departments already have workbooks uploaded. Check the box to delete them, or keep those departments.'));
    }
    // Departments staying on the list (an unchecked one may be added back).
    $have = array_values(array_diff(array_column($y['departments'], 'slug'), $this->removed($y, (array) $form_state->getValue('keep'))));
    $names = array_column($y['departments'], 'name', 'slug');
    $index = $this->store->agencyIndex();
    foreach (self::newNames((string) $form_state->getValue('new')) as $n) {
      $s = Spec::slug($n);
      $plan = AgencyMatcher::plan([$n], $index)[0];
      if ($s === '' || in_array($s, $have, TRUE)) {
        $form_state->setErrorByName('new', $this->t('"@n" is already on the list or is not a valid name.', ['@n' => $n]));
      }
      elseif ($plan['status'] === 'exact' && in_array($plan['slug'], $have, TRUE)) {
        // A former name of an agency that is already on this year's list.
        $form_state->setErrorByName('new', $this->t('"@n" is a name already recorded for @a, which is on the list.', ['@n' => $n, '@a' => $names[$plan['slug']] ?? $plan['slug']]));
      }
      $have[] = $plan['status'] === 'exact' ? $plan['slug'] : $s;
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $y = $this->loadYear($form_state->get('fy'));
    $values = [
      'keep' => (array) $form_state->getValue('keep'),
      'new' => (string) $form_state->getValue('new'),
      'confirm' => (int) $form_state->getValue('confirm'),
    ];
    $plan = AgencyMatcher::plan(self::newNames($values['new']), $this->store->agencyIndex());
    // Any name that is only like an existing agency needs a person's choice.
    if (array_filter($plan, fn($p) => $p['status'] === 'fuzzy')) {
      $form_state->set('values', $values);
      $form_state->set('pending', $plan);
      $form_state->setRebuild();
      return;
    }
    $res = [];
    foreach ($plan as $p) {
      $res[] = $p['status'] === 'exact'
        ? ['name' => $p['name'], 'action' => 'exact', 'slug' => $p['slug'], 'rename' => FALSE, 'score' => 100]
        : ['name' => $p['name'], 'action' => 'new', 'slug' => Spec::slug($p['name']), 'rename' => TRUE, 'score' => NULL];
    }
    $this->apply($y, $values, $res, $form_state);
  }

  /**
   * The confirmation screen (1.3.0).
   */
  private function buildConfirm(array $form, FormStateInterface $form_state, array $y): array {
    $plan = $form_state->get('pending');
    $index = $this->store->agencyIndex();
    $form['#title'] = $this->t('Step 1: Confirm agency names for @y', ['@y' => self::label($y)]);
    $form['steps'] = self::steps();
    $form['errors_summary'] = ['#markup' => '', '#weight' => -5];
    $ask = array_filter($plan, fn($p) => $p['status'] !== 'exact');
    $form['intro'] = [
      '#markup' => '<p>' . $this->formatPlural(count($ask),
        'Nothing has been saved yet. The new department below is not spelled exactly like an agency from an earlier year. Tell us whether it is one of them.',
        'Nothing has been saved yet. The @count new departments below are not spelled exactly like an agency from an earlier year. Tell us, for each one, whether it is one of them.') . '</p>'
      . '<p>' . $this->t('<strong>Linking</strong> keeps one agency page, its past years and the year compare together; the name you typed is remembered, so next year it matches by itself. <strong>Create as a new agency</strong> starts a separate page with no past years. You must choose for every name.') . '</p>',
    ];
    $exact = array_filter($plan, fn($p) => $p['status'] === 'exact');
    if ($exact) {
      $li = [];
      foreach ($exact as $p) {
        $li[] = $this->t('“@n” is @a (@yrs).', ['@n' => $p['name'], '@a' => $index[$p['slug']]['name'] ?? $p['slug'], '@yrs' => self::years($index[$p['slug']]['years'] ?? [])]);
      }
      $form['exact'] = [
        '#type' => 'details', '#open' => FALSE,
        '#title' => $this->formatPlural(count($exact), '1 name matched exactly and will be linked', '@count names matched exactly and will be linked'),
        'list' => ['#theme' => 'item_list', '#items' => $li],
      ];
    }
    $all = [];
    foreach ($index as $slug => $a) {
      if (($a['kind'] ?? '') !== 'nondept') {
        $all[$slug] = $a['name'] . ' (' . self::years($a['years']) . ')';
      }
    }
    natcasesort($all);
    $form['rows'] = ['#tree' => TRUE];
    $n = 0;
    foreach ($plan as $i => $p) {
      if ($p['status'] === 'exact') {
        continue;
      }
      $n++;
      $opts = [];
      foreach ($p['suggestions'] as $s) {
        $label = '<strong>' . Html::escape($s['name']) . '</strong> — '
          . ($s['score'] >= AgencyMatcher::STRONG ? $this->t('strong match, @s%', ['@s' => $s['score']]) : $this->t('possible match, @s%', ['@s' => $s['score']]))
          . ' · ' . $this->t('in @yrs', ['@yrs' => self::years($s['years'])]);
        if (AgencyMatcher::key($s['via']) !== AgencyMatcher::key($s['name'])) {
          $label .= ' · ' . $this->t('matched its earlier name “@v”', ['@v' => $s['via']]);
        }
        $opts['link:' . $s['slug']] = $label;
      }
      $opts['other'] = (string) $this->t('Another existing agency (choose below)');
      $opts['new'] = (string) $this->t('Create as a new agency: “@n”', ['@n' => $p['name']]);
      $id = 'mbb-match-' . $i;
      $form['rows'][$i] = [
        '#type' => 'fieldset',
        '#title' => $this->t('@k. “@n”', ['@k' => $n, '@n' => $p['name']]),
        '#attributes' => ['id' => $id, 'class' => ['mbb-match']],
        'note' => ['#markup' => '<p class="mbb-match__note">' . ($p['suggestions']
          ? $this->formatPlural(count($p['suggestions']), 'Looks like 1 agency from an earlier year.', 'Looks like @count agencies from earlier years, best match first.')
          : $this->t('Not like any agency from an earlier year.')) . '</p>'],
        'choice' => [
          '#type' => 'radios',
          '#title' => $this->t('Is “@n” the same agency as one of these?', ['@n' => $p['name']]),
          '#options' => $opts,
          // Fuzzy rows have no default: a person must choose. A name with
          // no likely match starts on Create as a new agency.
          '#default_value' => $p['suggestions'] ? NULL : 'new',
          '#attributes' => ['class' => ['mbb-match__choice']],
        ],
        'other' => [
          '#type' => 'select',
          '#title' => $this->t('Existing agency for “@n”', ['@n' => $p['name']]),
          '#options' => $all,
          '#empty_option' => $this->t('- Choose an agency -'),
          '#description' => $this->t('Only used with Another existing agency. Every agency from every year is listed, with the years it has.'),
          '#states' => ['visible' => [':input[name="rows[' . $i . '][choice]"]' => ['value' => 'other']]],
        ],
        'rename' => [
          '#type' => 'checkbox',
          '#title' => $this->t('Show the agency as “@n” from @fy on (it was renamed)', ['@n' => $p['name'], '@fy' => 'FY' . $y['fy']]),
          '#description' => $this->t('Only used when you link. Leave unchecked to keep the existing name (for example when “@n” is a misspelling). Either way the page address stays the same and both names are remembered.', ['@n' => $p['name']]),
          '#states' => ['invisible' => [':input[name="rows[' . $i . '][choice]"]' => ['value' => 'new']]],
        ],
      ];
    }
    $form['actions'] = ['#type' => 'actions',
      'save' => self::primary((string) $this->t('Confirm and save'), ['#submit' => ['::confirmSubmit'], '#validate' => ['::confirmValidate']]),
      'back' => self::outline((string) $this->t('Back to Step 1'), ['#submit' => ['::back'], '#limit_validation_errors' => []]),
      'cancel' => ['#type' => 'link', '#title' => $this->t('Cancel'), '#url' => Url::fromRoute('meck_budget_book.wizard', ['fy' => $y['fy']]), '#attributes' => ['class' => ['usa-button', 'usa-button--outline', 'button']]],
    ];
    return $form;
  }

  /**
   * "FY2026–FY2027" style year list.
   */
  private static function years(array $fys): string {
    sort($fys);
    return $fys ? implode(', ', array_map(fn($f) => 'FY' . $f, $fys)) : '';
  }

  /**
   * Every row must be resolved before anything is saved.
   */
  public function confirmValidate(array &$form, FormStateInterface $form_state): void {
    $plan = $form_state->get('pending');
    $index = $this->store->agencyIndex();
    $rows = (array) $form_state->getValue('rows');
    $errs = [];
    $taken = [];
    foreach ($plan as $i => $p) {
      if ($p['status'] === 'exact') {
        $taken[$p['slug']] = $p['name'];
        continue;
      }
      $c = (string) ($rows[$i]['choice'] ?? '');
      $slug = NULL;
      if ($c === '') {
        $errs["rows][$i][choice"] = $this->t('“@n”: choose an agency, or Create as a new agency.', ['@n' => $p['name']]);
      }
      elseif ($c === 'other') {
        $slug = (string) ($rows[$i]['other'] ?? '');
        if ($slug === '' || !isset($index[$slug])) {
          $errs["rows][$i][other"] = $this->t('“@n”: choose the existing agency from the list, or pick another answer.', ['@n' => $p['name']]);
          $slug = NULL;
        }
      }
      elseif (str_starts_with($c, 'link:')) {
        $slug = substr($c, 5);
        if (!isset($index[$slug])) {
          $errs["rows][$i][choice"] = $this->t('“@n”: that agency no longer exists. Choose again.', ['@n' => $p['name']]);
          $slug = NULL;
        }
      }
      elseif ($c === 'new') {
        $s = Spec::slug($p['name']);
        if (isset($index[$s])) {
          $errs["rows][$i][choice"] = $this->t('“@n”: an agency with this address already exists. Link to it instead.', ['@n' => $p['name']]);
        }
      }
      if ($slug !== NULL) {
        if (isset($taken[$slug])) {
          $errs["rows][$i][choice"] = $this->t('“@n” and “@o” are both linked to @a. Each agency can be linked once.', ['@n' => $p['name'], '@o' => $taken[$slug], '@a' => $index[$slug]['name']]);
        }
        $taken[$slug] = $p['name'];
      }
    }
    if (!$errs) {
      return;
    }
    $links = [];
    foreach ($errs as $name => $msg) {
      $form_state->setErrorByName($name, $msg);
      preg_match('/^rows\]\[(\d+)\]/', $name, $m);
      $links[] = '<li><a href="#mbb-match-' . (int) ($m[1] ?? 0) . '">' . Html::escape((string) $msg) . '</a></li>';
    }
    // Error summary at the top, with links to each question.
    $form['errors_summary']['#markup'] = '<div class="mbb-errsum" role="alert" tabindex="-1"><h2>' . $this->formatPlural(count($errs), 'There is 1 problem', 'There are @count problems') . '</h2><ul>' . implode('', $links) . '</ul></div>';
  }

  /**
   * Saves the choices.
   */
  public function confirmSubmit(array &$form, FormStateInterface $form_state): void {
    $y = $this->loadYear($form_state->get('fy'));
    $plan = $form_state->get('pending');
    $index = $this->store->agencyIndex();
    $rows = (array) $form_state->getValue('rows');
    $res = [];
    foreach ($plan as $i => $p) {
      if ($p['status'] === 'exact') {
        $res[] = ['name' => $p['name'], 'action' => 'exact', 'slug' => $p['slug'], 'rename' => FALSE, 'score' => 100];
        continue;
      }
      $c = (string) $rows[$i]['choice'];
      if ($c === 'new') {
        $res[] = ['name' => $p['name'], 'action' => 'new', 'slug' => Spec::slug($p['name']), 'rename' => TRUE, 'score' => NULL];
        continue;
      }
      $slug = $c === 'other' ? (string) $rows[$i]['other'] : substr($c, 5);
      $score = NULL;
      foreach ($p['suggestions'] as $s) {
        if ($s['slug'] === $slug) {
          $score = $s['score'];
        }
      }
      $res[] = ['name' => $p['name'], 'action' => 'link', 'slug' => $slug, 'rename' => !empty($rows[$i]['rename']), 'score' => $score ?? AgencyMatcher::score($p['name'], $index[$slug]['name'])];
    }
    $this->apply($y, $form_state->get('values'), $res, $form_state);
    $form_state->set('pending', NULL);
  }

  /**
   * Back to Step 1 with what was typed.
   */
  public function back(array &$form, FormStateInterface $form_state): void {
    $form_state->set('pending', NULL);
    $form_state->setRebuild();
  }

  /**
   * Saves the department list.
   *
   * @param array $res
   *   Per new name: ['name', 'action' => exact|link|new, 'slug', 'rename'
   *   (show the typed name from this year on), 'score'].
   */
  private function apply(array $y, array $values, array $res, FormStateInterface $form_state): void {
    $index = $this->store->agencyIndex();
    $linked = array_column(array_filter($res, fn($r) => $r['action'] !== 'new'), 'slug');
    // Linking to a department unchecked on Step 1 keeps it.
    $removed = array_values(array_diff($this->removed($y, $values['keep']), $linked));
    foreach ($removed as $s) {
      $this->store->remove($y['fy'], 'agency:' . $s);
    }
    $deps = [];
    foreach ($y['departments'] as $d) {
      if (!in_array($d['slug'], $removed, TRUE)) {
        $deps[$d['slug']] = $d;
      }
    }
    $log = \Drupal::logger('meck_budget_book');
    $who = $this->currentUser()->getAccountName();
    foreach ($res as $r) {
      $slug = $r['slug'];
      if ($r['action'] === 'new') {
        $deps[$slug] = ['slug' => $slug, 'name' => $r['name'], 'kind' => 'agency', 'focus' => Spec::FOCUS_DEFAULTS[$slug] ?? '', 'focus_override' => ''];
        $log->notice('FY@fy departments: "@n" created as a new agency (@s) by @u.', ['@fy' => $y['fy'], '@n' => $r['name'], '@s' => $slug, '@u' => $who]);
        continue;
      }
      $d = $deps[$slug] ?? $index[$slug]['record'] ?? ['slug' => $slug, 'name' => $r['name'], 'kind' => 'agency', 'focus' => '', 'focus_override' => ''];
      $old = $d['name'];
      $names = array_merge($index[$slug]['names'] ?? [], [$old, $r['name']]);
      $d['name'] = $r['rename'] ? $r['name'] : $old;
      $aliases = [];
      foreach ($names as $nm) {
        if (AgencyMatcher::key($nm) !== AgencyMatcher::key($d['name']) && !in_array(AgencyMatcher::key($nm), array_map([AgencyMatcher::class, 'key'], $aliases), TRUE)) {
          $aliases[] = $nm;
        }
      }
      $d['aliases'] = $aliases;
      if (!$aliases) {
        unset($d['aliases']);
      }
      $deps[$slug] = $d;
      if ($r['action'] === 'link') {
        $log->notice('FY@fy departments: "@n" linked to existing agency @a (@s, match @sc%) by @u; shown as "@shown".', ['@fy' => $y['fy'], '@n' => $r['name'], '@a' => $old, '@s' => $slug, '@sc' => $r['score'], '@u' => $who, '@shown' => $d['name']]);
        $this->messenger()->addStatus($this->t('“@n” is linked to @a. Its page and past years stay together.', ['@n' => $r['name'], '@a' => $old]));
      }
      else {
        $log->notice('FY@fy departments: "@n" matched existing agency @s exactly.', ['@fy' => $y['fy'], '@n' => $r['name'], '@s' => $slug]);
      }
    }
    $deps = array_values($deps);
    // Alphabetical, Non-Departmental last.
    usort($deps, function ($a, $b) {
      $na = ($a['kind'] ?? '') === 'nondept';
      $nb = ($b['kind'] ?? '') === 'nondept';
      return $na === $nb ? strcasecmp($a['name'], $b['name']) : ($na ? 1 : -1);
    });
    $y['departments'] = $deps;
    $this->store->saveYear($y);
    $this->messenger()->addStatus($this->formatPlural(count($deps), '1 department saved.', '@count departments saved.'));
    $form_state->setRedirect('meck_budget_book.wizard', ['fy' => $y['fy']]);
  }

}
