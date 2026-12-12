<?php

declare(strict_types=1);

namespace Drupal\property_map\Form;

use Drupal\Core\Batch\BatchBuilder;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\media\MediaInterface;
use Drupal\property_map\DirectoryCsv;

/**
 * Edit rows (1.4.0): change, add or delete locations in a location file.
 *
 * Works like the Fee Schedule's Edit rows. js/rows-editor.js builds the table
 * from drupalSettings; its inputs have no names, so a long list never runs
 * into PHP's max_input_vars. Saving sends the rows as one JSON field, writes
 * a new CSV file on a new media revision and looks up the new addresses.
 */
final class LocationRowsForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'property_map_rows';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?MediaInterface $media = NULL): array {
    $read = DirectoryCsv::read($media);
    $form_state->set('media_id', $media?->id());
    $form['#attributes']['class'][] = 'pm-rows';
    $form['#attached']['library'][] = 'property_map/rows_editor';
    if ($read['error'] !== '') {
      $this->messenger()->addError($read['error']);
      return $form;
    }
    $form['intro'] = [
      '#markup' => '<p class="pm-rows__intro">' . $this->t('Change any cell, add a location, or delete one. Nothing changes until you choose <strong>Save new version</strong>. Then every page that uses %file shows the new locations right away. Earlier versions stay in the media item\'s Revisions.', ['%file' => $read['file']->getFilename()]) . '</p>',
    ];
    $form['check'] = DirectoryCsv::checkList(DirectoryCsv::check($read['rows'], $read['lines']), $read['over']);
    $missing = count(DirectoryCsv::missingPins($read['rows']));
    if ($missing) {
      $form['pins'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['pm-rows__pins']],
        'text' => ['#markup' => '<p>' . $this->formatPlural($missing, '1 address has no map pin.', '@count addresses have no map pin.') . ' ' . $this->t('Save your changes first, then look them up.') . '</p>'],
        'find' => [
          '#type' => 'submit',
          '#value' => $this->t('Find missing pins'),
          '#name' => 'find_pins',
          '#submit' => ['::findPins'],
          '#limit_validation_errors' => [],
          '#attributes' => ['class' => ['meck-button', 'meck-button--white', 'meck-button--blue']],
        ],
      ];
    }
    $form['editor'] = [
      '#type' => 'container',
      '#attributes' => ['data-pm-rows' => 'true'],
      'noscript' => [
        '#type' => 'html_tag',
        '#tag' => 'noscript',
        '#value' => $this->t('Edit rows needs JavaScript. Without it, use Download current CSV in the block settings, edit the file in Excel and replace the document.'),
      ],
    ];
    $form['rows_json'] = ['#type' => 'hidden', '#default_value' => '', '#attributes' => ['data-pm-rows-json' => 'true']];
    $form['summary'] = ['#type' => 'hidden', '#default_value' => '', '#attributes' => ['data-pm-rows-summary' => 'true']];
    // The file the editor started from, so a save made meanwhile in another
    // tab is not overwritten.
    $form['base_file'] = ['#type' => 'hidden', '#value' => (string) $read['file']->id()];
    $form['actions'] = [
      '#type' => 'actions',
      '#attributes' => ['data-pm-rows-actions' => 'true'],
      'submit' => [
        '#type' => 'submit',
        '#value' => $this->t('Save new version'),
        '#button_type' => 'primary',
        '#attributes' => ['class' => ['meck-button', 'meck-button--solid', 'meck-button--blue']],
      ],
    ];
    $columns = DirectoryCsv::columns();
    $form['#attached']['drupalSettings']['propertyMapRows'] = [
      'rows' => $read['rows'],
      'columns' => array_map(static fn(string $key): array => [
        'key' => $key,
        'label' => (string) $columns[$key]['label'],
        'max' => $columns[$key]['maxlength'],
        'required' => !empty($columns[$key]['required']),
      ], DirectoryCsv::WRITE_ORDER),
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    if (($form_state->getTriggeringElement()['#name'] ?? '') === 'find_pins') {
      return;
    }
    $file = DirectoryCsv::file($this->media($form_state));
    if ($file === NULL || (string) $file->id() !== (string) ($form_state->getUserInput()['base_file'] ?? '')) {
      $form_state->setErrorByName('rows_json', $this->t('Someone saved a newer version of this file while you were editing. Copy your changes somewhere, reload this page, and make them again.'));
      return;
    }
    $rows = json_decode((string) $form_state->getValue('rows_json'), TRUE);
    if (!is_array($rows)) {
      $form_state->setErrorByName('rows_json', $this->t('The changes could not be read. Reload the page and try again.'));
      return;
    }
    $columns = DirectoryCsv::columns();
    $clean = [];
    foreach ($rows as $row) {
      $out = [];
      foreach (DirectoryCsv::WRITE_ORDER as $key) {
        $value = is_array($row) ? ($row[$key] ?? '') : '';
        $out[$key] = DirectoryCsv::cleanCell(is_scalar($value) ? (string) $value : '', $columns[$key]['maxlength']);
      }
      if (implode('', $out) === '') {
        continue;
      }
      if ($out['name'] === '' || $out['address'] === '') {
        $form_state->setErrorByName('rows_json', $this->t('Every location needs a name and an address (check "@row").', ['@row' => $out['name'] ?: $out['address'] ?: $out['phone']]));
        return;
      }
      $clean[] = $out;
    }
    if (!$clean || count($clean) > DirectoryCsv::MAX_ROWS) {
      $form_state->setErrorByName('rows_json', $this->t('A location file holds 1 to @max locations.', ['@max' => DirectoryCsv::MAX_ROWS]));
      return;
    }
    $form_state->set('clean_rows', $clean);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $rows = (array) $form_state->get('clean_rows');
    $summary = DirectoryCsv::cleanCell((string) $form_state->getValue('summary'), 240);
    $file = DirectoryCsv::save($this->media($form_state), $rows, (string) $this->t('Location rows edited. @summary', ['@summary' => $summary]));
    $this->messenger()->addStatus($this->t('Saved a new version of the location file (%file, @count locations).', [
      '%file' => $file->getFilename(),
      '@count' => count($rows),
    ]));
    $this->lookUp($rows);
  }

  /**
   * "Find missing pins": looks up the saved file's addresses.
   */
  public function findPins(array &$form, FormStateInterface $form_state): void {
    $this->lookUp(DirectoryCsv::read($this->media($form_state))['rows']);
  }

  /**
   * Looks up missing pins in a batch, so a long list does not time out.
   */
  private function lookUp(array $rows): void {
    $missing = DirectoryCsv::missingPins($rows);
    if (!$missing) {
      return;
    }
    if (!\Drupal::service('property_map.geocoder')->enabled()) {
      $this->messenger()->addWarning($this->t('Map pins could not be looked up: this site has no Google geocoding key. Add latitude and longitude columns, or ask site staff to add the key.'));
      return;
    }
    $batch = (new BatchBuilder())
      ->setTitle($this->t('Finding map pins'))
      ->setFinishCallback([self::class, 'pinsFinished']);
    foreach (array_chunk($missing, 10) as $addresses) {
      $batch->addOperation([self::class, 'pinsStep'], [$addresses]);
    }
    batch_set($batch->toArray());
  }

  /**
   * Batch step: looks up a few addresses.
   */
  public static function pinsStep(array $addresses, &$context): void {
    foreach ($addresses as $address) {
      if (!\Drupal::service('property_map.geocoder')->saveAddress($address)) {
        $context['results'][] = $address;
      }
    }
  }

  /**
   * Batch end: names the addresses that were not found.
   */
  public static function pinsFinished(bool $success, array $results): void {
    if ($success && !$results) {
      \Drupal::messenger()->addStatus(t('Every location has a map pin.'));
      return;
    }
    \Drupal::messenger()->addWarning(t('Some map pins were not found (@count). Check these addresses: @list', [
      '@count' => count($results),
      '@list' => implode('; ', array_slice($results, 0, 10)),
    ]));
  }

  /**
   * The media item being edited.
   */
  private function media(FormStateInterface $form_state): MediaInterface {
    $media = \Drupal::entityTypeManager()->getStorage('media')->load($form_state->get('media_id'));
    if (!$media instanceof MediaInterface) {
      throw new \RuntimeException('The location file no longer exists.');
    }
    return $media;
  }

}
