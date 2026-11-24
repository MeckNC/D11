<?php

namespace Drupal\meck_style_checker\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\meck_style_checker\Toolbar;

/**
 * Settings at /admin/config/content/county-style.
 */
class SettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'meck_style_checker_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['meck_style_checker.settings'];
  }

  /**
   * AP Style groups and their labels.
   */
  public static function groups(): array {
    return [
      'dates' => t('Dates: Oct. 31, not October 31 or October 31st. Leaves out this year.'),
      'times' => t('Times: 10 a.m., not 10:00 AM. Noon and midnight.'),
      'percent' => t('Percent: 40 percent, not 40%'),
      'numbers' => t('Numbers: spell out one through nine'),
      'states' => t('States: Charlotte, North Carolina, not Charlotte, NC'),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('meck_style_checker.settings');
    $form['#attributes']['class'][] = 'meck-sc-admin';
    $form['#attached']['library'][] = 'meck_style_checker/admin';

    $form['intro'] = [
      '#markup' => '<p class="meck-sc-intro">' . $this->t('These rules run in the editor’s browser. Nothing is sent to an outside service and no API key is needed. The checker never blocks saving.') . '</p>',
    ];

    $rows = $form_state->get('rows');
    if ($rows === NULL) {
      $rows = array_values((array) $config->get('rules'));
      $form_state->set('rows', $rows);
    }

    $form['county'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Mecklenburg County rules'),
      '#description' => $this->t('Rules marked SAMPLE in Why are placeholders until we load the County style guide. Leave Find empty or check Delete to remove a rule.'),
    ];
    $form['county']['rules'] = [
      '#type' => 'table',
      '#tree' => TRUE,
      '#attributes' => ['class' => ['meck-sc-rules']],
      '#caption' => $this->t('County style rules'),
      '#header' => [
        $this->t('Find'), $this->t('Replace with'), $this->t('Why (shown to editors)'),
        $this->t('Whole word'), $this->t('Match case'), $this->t('First reference only'), $this->t('Delete'),
      ],
      '#empty' => $this->t('No County rules yet. Select Add rule or Import CSV.'),
    ];
    foreach ($rows as $i => $r) {
      $n = $i + 1;
      $form['county']['rules'][$i]['find'] = [
        '#type' => 'textfield', '#title' => $this->t('Find, rule @n', ['@n' => $n]), '#title_display' => 'invisible',
        '#default_value' => $r['find'] ?? '', '#maxlength' => 200, '#size' => 18,
      ];
      $form['county']['rules'][$i]['replace'] = [
        '#type' => 'textfield', '#title' => $this->t('Replace with, rule @n', ['@n' => $n]), '#title_display' => 'invisible',
        '#default_value' => $r['replace'] ?? '', '#maxlength' => 200, '#size' => 24,
      ];
      $form['county']['rules'][$i]['why'] = [
        '#type' => 'textfield', '#title' => $this->t('Why, rule @n', ['@n' => $n]), '#title_display' => 'invisible',
        '#default_value' => $r['why'] ?? '', '#maxlength' => 300, '#size' => 34,
      ];
      foreach (['whole_word' => $this->t('Whole word'), 'match_case' => $this->t('Match case'), 'first_reference' => $this->t('First reference only')] as $k => $label) {
        $form['county']['rules'][$i][$k] = [
          '#type' => 'checkbox', '#title' => $this->t('@l, rule @n', ['@l' => $label, '@n' => $n]), '#title_display' => 'invisible',
          '#default_value' => !empty($r[$k]) || ($k === 'whole_word' && !isset($r[$k])),
        ];
      }
      $form['county']['rules'][$i]['delete'] = [
        '#type' => 'checkbox', '#title' => $this->t('Delete rule @n', ['@n' => $n]), '#title_display' => 'invisible',
      ];
    }
    $form['county']['add'] = [
      '#type' => 'submit',
      '#value' => $this->t('Add rule'),
      '#submit' => ['::addRule'],
      '#limit_validation_errors' => [['rules']],
      '#button_type' => 'secondary',
    ];
    $form['county']['help'] = [
      '#markup' => '<p>' . $this->t('First reference only: flag the short form only when the full name has not appeared earlier on the page, for example BOCC before Board of County Commissioners.') . '</p>',
    ];

    $form['csv'] = [
      '#type' => 'details',
      '#title' => $this->t('Import or export CSV'),
      '#open' => TRUE,
    ];
    $form['csv']['export'] = [
      '#type' => 'link',
      '#title' => $this->t('Export CSV'),
      '#url' => Url::fromRoute('meck_style_checker.export'),
      '#attributes' => ['class' => ['button', 'button--small']],
    ];
    $form['csv']['csv_file'] = [
      '#type' => 'file',
      '#title' => $this->t('CSV file to import'),
      '#description' => $this->t('Columns: find, replace, why, whole_word, match_case, first_reference. The first row can be a header. Use yes or no for the last three.'),
      '#attributes' => ['accept' => '.csv,text/csv'],
    ];
    $form['csv']['csv_mode'] = [
      '#type' => 'radios',
      '#title' => $this->t('When importing'),
      '#options' => ['append' => $this->t('Add to the current rules'), 'replace' => $this->t('Replace all current rules')],
      '#default_value' => 'append',
    ];
    $form['csv']['import'] = [
      '#type' => 'submit',
      '#value' => $this->t('Import CSV'),
      '#submit' => ['::importCsv'],
      '#validate' => ['::validateCsv'],
      '#limit_validation_errors' => [['csv_mode'], ['csv_file']],
      '#button_type' => 'secondary',
    ];

    $form['ap_groups'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('AP Style rule groups'),
      '#options' => self::groups(),
      '#default_value' => array_keys(array_filter((array) $config->get('ap_groups'))),
    ];

    $options = [];
    $default = [];
    foreach (Toolbar::editors() as $id => $editor) {
      $format = $editor->getFilterFormat();
      $options[$id] = $format ? $format->label() : $id;
      if (Toolbar::has($editor)) {
        $default[] = $id;
      }
    }
    $form['formats'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Text formats that show the Check style button'),
      '#options' => $options,
      '#default_value' => $default,
      '#description' => $this->t('This adds or removes the button on that format’s CKEditor 5 toolbar. You can also drag it in the format’s toolbar settings.'),
    ];

    $form['save_reminder'] = [
      '#type' => 'radios',
      '#title' => $this->t('When an editor saves with open issues'),
      '#options' => [
        1 => $this->t('Show a reminder, then let them save (default)'),
        0 => $this->t('Do not remind. Issues stay underlined only.'),
      ],
      '#default_value' => (int) $config->get('save_reminder'),
      '#description' => $this->t('The checker never blocks saving.'),
    ];

    $form['ai'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('AI checks'),
    ];
    $form['ai']['ai_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Readability grade and vague headings (off)'),
      '#default_value' => FALSE,
      '#disabled' => TRUE,
      '#description' => $this->t('Needs IT approval. Sends only the checked text to an outside AI service.'),
      '#description_display' => 'after',
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * Rows from the submitted table, cleaned.
   */
  protected function submittedRows(FormStateInterface $form_state, bool $keep_blank = FALSE): array {
    $out = [];
    foreach ((array) $form_state->getValue('rules') as $r) {
      if (!empty($r['delete'])) {
        continue;
      }
      $clean = Toolbar::cleanRule($r);
      if ($clean) {
        $out[] = $clean;
      }
      elseif ($keep_blank && (trim((string) ($r['find'] ?? '')) !== '' || trim((string) ($r['replace'] ?? '')) !== '')) {
        $out[] = $r;
      }
    }
    return $out;
  }

  /**
   * Add rule: rebuild with one blank row.
   */
  public function addRule(array &$form, FormStateInterface $form_state) {
    $rows = $this->submittedRows($form_state, TRUE);
    $rows[] = ['find' => '', 'replace' => '', 'why' => '', 'whole_word' => TRUE, 'match_case' => FALSE, 'first_reference' => FALSE];
    $form_state->set('rows', $rows);
    $form_state->setUserInput([]);
    $form_state->setRebuild();
  }

  /**
   * Validates the uploaded CSV.
   */
  public function validateCsv(array &$form, FormStateInterface $form_state) {
    $files = $this->getRequest()->files->get('files', []);
    $file = $files['csv_file'] ?? NULL;
    if (!$file || !$file->isValid()) {
      $form_state->setErrorByName('csv_file', $this->t('Choose a CSV file to import.'));
      return;
    }
    if (strtolower($file->getClientOriginalExtension()) !== 'csv' || $file->getSize() > 200000) {
      $form_state->setErrorByName('csv_file', $this->t('The file must be a .csv file under 200 KB.'));
      return;
    }
    $rules = [];
    $fh = fopen($file->getRealPath(), 'r');
    $line = 0;
    while (($row = fgetcsv($fh, 0, ',', '"', '\\')) !== FALSE) {
      $line++;
      if ($line === 1 && isset($row[0])) {
        $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', $row[0]);
        if (strtolower(trim($row[0])) === 'find') {
          continue;
        }
      }
      $r = Toolbar::cleanRule([
        'find' => $row[0] ?? '', 'replace' => $row[1] ?? '', 'why' => $row[2] ?? '',
        'whole_word' => $row[3] ?? NULL, 'match_case' => $row[4] ?? NULL, 'first_reference' => $row[5] ?? NULL,
      ]);
      if ($r) {
        $rules[] = $r;
      }
    }
    fclose($fh);
    if (!$rules) {
      $form_state->setErrorByName('csv_file', $this->t('No rules found. Each row needs Find and Replace with.'));
      return;
    }
    $form_state->set('csv_rules', $rules);
  }

  /**
   * Saves imported rules.
   */
  /**
   * Duplicate key: exact text for match-case rules, any case otherwise.
   */
  protected static function ruleKey(array $r) {
    return !empty($r['match_case']) ? 'c:' . $r['find'] : 'i:' . mb_strtolower($r['find']);
  }

  public function importCsv(array &$form, FormStateInterface $form_state) {
    $new = $form_state->get('csv_rules') ?: [];
    $config = $this->config('meck_style_checker.settings');
    $rules = $form_state->getValue('csv_mode') === 'replace' ? [] : array_values((array) $config->get('rules'));
    $seen = [];
    foreach ($rules as $k => $r) {
      $seen[self::ruleKey($r)] = $k;
    }
    $added = 0;
    $updated = 0;
    foreach ($new as $r) {
      $key = self::ruleKey($r);
      if (isset($seen[$key])) {
        $rules[$seen[$key]] = $r;
        $updated++;
      }
      else {
        $seen[$key] = count($rules);
        $rules[] = $r;
        $added++;
      }
    }
    $config->set('rules', array_values($rules))->save();
    $form_state->set('rows', NULL);
    $form_state->setUserInput([]);
    $form_state->setRebuild();
    $this->messenger()->addStatus($this->t('Imported CSV: @a added, @u updated. @t rules in all.', ['@a' => $added, '@u' => $updated, '@t' => count($rules)]));
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $groups = [];
    foreach (array_keys(self::groups()) as $g) {
      $groups[$g] = !empty($form_state->getValue(['ap_groups', $g]));
    }
    $this->config('meck_style_checker.settings')
      ->set('rules', $this->submittedRows($form_state))
      ->set('ap_groups', $groups)
      ->set('save_reminder', (bool) $form_state->getValue('save_reminder'))
      ->save();
    $formats = array_filter((array) $form_state->getValue('formats'));
    foreach (Toolbar::editors() as $id => $editor) {
      Toolbar::set($editor, isset($formats[$id]));
    }
    $form_state->set('rows', NULL);
    parent::submitForm($form, $form_state);
  }

}
