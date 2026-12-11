<?php

declare(strict_types=1);

namespace Drupal\fee_schedule\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\fee_schedule\FeeScheduleCsv;
use Drupal\fee_schedule\FeeScheduleSpec;
use Drupal\media\MediaInterface;

/**
 * Edit rows (1.5.0): change, add or delete fees in a fee CSV file.
 *
 * The rows editor is built by js/rows-editor.js from the rows in
 * drupalSettings; inputs have no names, so a long schedule never runs into
 * PHP's max_input_vars. On Save new version the script puts the rows in one
 * hidden field as JSON. The server cleans every cell, writes a new CSV file
 * and saves it on a new revision of the media item; the earlier file stays
 * on the earlier revision.
 */
final class FeeScheduleRowsForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'fee_schedule_rows';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?MediaInterface $media = NULL): array {
    $read = FeeScheduleCsv::read($media);
    $form_state->set('media_id', $media?->id());
    $form['#attributes']['class'][] = 'fee-rows';
    $form['#cache']['tags'] = $media ? $media->getCacheTags() : [];
    $form['intro'] = [
      '#markup' => '<p class="fee-rows__intro">' . $this->t('Change a cost or any other cell, add a row, or delete one. Nothing changes on the site until you choose <strong>Save new version</strong>. Saving writes a new version of %file; earlier versions stay in the media item\'s Revisions. Pages show the new fees after their cache clears; close this tab to go back to the block settings.', ['%file' => $read['file'] ? $read['file']->getFilename() : $media?->label()]) . '</p>',
    ];
    if ($read['error'] !== '') {
      $this->messenger()->addError($read['error']);
      return $form;
    }
    $form['check'] = FeeScheduleSpec::checkList(FeeScheduleCsv::check($read['rows'], $read['lines']), $read['over']) + ['#weight' => 5];
    $form['editor'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['fee-rows__editor'], 'data-fee-rows' => 'true'],
      '#weight' => 10,
      'noscript' => [
        '#markup' => '<noscript><p>' . $this->t('Edit rows needs JavaScript. Without it, use Download current CSV in the block settings, edit the file in Excel and replace the document.') . '</p></noscript>',
      ],
    ];
    $form['rows_json'] = [
      '#type' => 'hidden',
      '#default_value' => '',
      '#attributes' => ['data-fee-rows-json' => 'true'],
    ];
    $form['summary'] = [
      '#type' => 'hidden',
      '#default_value' => '',
      '#attributes' => ['data-fee-rows-summary' => 'true'],
    ];
    // The file the editor started from, so a save made meanwhile in another
    // tab is not overwritten.
    $form['base_file'] = [
      '#type' => 'hidden',
      '#value' => (string) $read['file']->id(),
    ];
    $form['actions'] = [
      '#type' => 'actions',
      '#weight' => 20,
      '#attributes' => ['class' => ['fee-rows__actions'], 'data-fee-rows-actions' => 'true'],
      'submit' => [
        '#type' => 'submit',
        '#value' => $this->t('Save new version'),
        '#button_type' => 'primary',
        '#attributes' => ['class' => ['meck-button', 'meck-button--solid', 'meck-button--blue'], 'data-fee-rows-save' => 'true'],
      ],
    ];
    $form['#attached']['library'][] = 'fee_schedule/rows_editor';
    $form['#attached']['library'][] = 'fee_schedule/builder';
    $form['#attached']['drupalSettings']['feeScheduleRows'] = [
      'rows' => $read['rows'],
      'columns' => array_map(static fn (string $k): array => ['key' => $k, 'label' => FeeScheduleCsv::columns()[$k]['label'], 'max' => FeeScheduleCsv::columns()[$k]['maxlength']], ['code', 'service', 'fee', 'program', 'category']),
      'extra' => (bool) array_filter($read['rows'], static fn (array $r): bool => ($r['unit'] ?? '') !== '' || ($r['notes'] ?? '') !== ''),
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $media = $this->media($form_state);
    $file = FeeScheduleCsv::file($media);
    if ($file === NULL || (string) $file->id() !== (string) $form_state->getUserInput()['base_file']) {
      $form_state->setErrorByName('rows_json', $this->t('Someone saved a newer version of this file while you were editing. Copy your changes somewhere, reload this page, and make them again.'));
      return;
    }
    $json = (string) $form_state->getValue('rows_json');
    $rows = $json === '' ? NULL : json_decode($json, TRUE);
    if (!is_array($rows)) {
      $form_state->setErrorByName('rows_json', $this->t('The changes could not be read. Reload the page and try again.'));
      return;
    }
    $columns = FeeScheduleCsv::columns();
    $clean = [];
    foreach ($rows as $row) {
      if (!is_array($row)) {
        continue;
      }
      $out = [];
      foreach ($columns as $key => $def) {
        $value = $row[$key] ?? '';
        $out[$key] = FeeScheduleCsv::cleanCell(is_scalar($value) ? (string) $value : '', $def['maxlength']);
      }
      if (implode('', $out) !== '') {
        $clean[] = $out;
      }
    }
    if (!$clean) {
      $form_state->setErrorByName('rows_json', $this->t('A fee file needs at least one row.'));
      return;
    }
    if (count($clean) > FeeScheduleCsv::MAX_ROWS) {
      $form_state->setErrorByName('rows_json', $this->t('A fee file holds up to @max rows.', ['@max' => FeeScheduleCsv::MAX_ROWS]));
      return;
    }
    foreach ($clean as $i => $r) {
      if ($r['service'] === '' || $r['fee'] === '') {
        $form_state->setErrorByName('rows_json', $this->t('Every row needs a description and a cost (row @n: @row).', ['@n' => $i + 1, '@row' => $r['code'] ?: ($r['service'] ?: $this->t('new row'))]));
        return;
      }
    }
    $form_state->set('clean_rows', $clean);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $media = $this->media($form_state);
    $rows = (array) $form_state->get('clean_rows');
    $summary = FeeScheduleCsv::cleanCell((string) $form_state->getValue('summary'), 240);
    $log = (string) $this->t('Fee rows edited@summary', ['@summary' => $summary !== '' ? ': ' . $summary : '']);
    $file = FeeScheduleCsv::save($media, $rows, $log);
    $this->messenger()->addStatus($this->t('Saved a new version of the fee file (%file, @count fees).', ['%file' => $file->getFilename(), '@count' => count($rows)]));
    $form_state->setRedirectUrl(Url::fromRoute('fee_schedule.rows', ['media' => $media->id()]));
  }

  /**
   * The media item being edited.
   */
  private function media(FormStateInterface $form_state): MediaInterface {
    $media = \Drupal::entityTypeManager()->getStorage('media')->load($form_state->get('media_id'));
    if (!$media instanceof MediaInterface) {
      throw new \RuntimeException('The fee file media item no longer exists.');
    }
    return $media;
  }

}
