<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\Exchange;

use Drupal\Component\Utility\Html;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Import tab: upload, check, preview, then apply only on confirm.
 *
 * Step 1 takes the file and the opt-in "remove" checkbox. Step 2 shows what
 * would be added, changed, kept or removed, with nothing written yet. Only
 * "Apply import" writes. A file with errors lists them at the top (linked to
 * the file field) and changes nothing.
 *
 * Shared code (see JsonExchangeBase): a copy of the meck_colors 1.1.3 class
 * with only the namespace changed.
 */
abstract class ImportFormBase extends FormBase {

  /**
   * The exchange service id; set in the subclass.
   */
  const EXCHANGE_SERVICE = '';

  /**
   * The exchange service.
   */
  protected JsonExchangeBase $exchangeService;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $form = new static();
    $form->exchangeService = $container->get(static::EXCHANGE_SERVICE);
    return $form;
  }

  /**
   * The exchange service.
   */
  protected function exchange(): JsonExchangeBase {
    return $this->exchangeService;
  }

  /**
   * Plain words for the items, such as "groups, colors or settings".
   */
  abstract protected function itemWords(): string;

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form['#attributes']['class'][] = 'meck-exchange-import';
    if ($form_state->get('step') === 'preview') {
      return $this->buildPreview($form, $form_state);
    }
    $exchange = $this->exchange();
    $errors = (array) $form_state->get('errors');
    if ($errors) {
      $items = '';
      foreach ($errors as $error) {
        $items .= '<li>' . Html::escape($error) . '</li>';
      }
      $form['errors'] = [
        '#type' => 'container',
        '#attributes' => [
          'id' => 'meck-exchange-errors',
          'class' => ['messages', 'messages--error'],
          'role' => 'alert',
          'tabindex' => '-1',
        ],
        '#weight' => -100,
        'body' => [
          '#markup' => '<h2 class="meck-exchange__error-title">' . $this->t('The file was not imported. Nothing on this site changed.') . '</h2><ul>' . $items . '</ul>',
        ],
      ];
    }
    $form['intro'] = [
      '#markup' => '<p>' . $this->t('Bring in a JSON file made by the Export tab of @title. You see a preview first; nothing changes until you choose Apply import.', ['@title' => $exchange->title()]) . '</p>',
    ];
    $form['json_file'] = [
      '#type' => 'file',
      '#title' => $this->t('JSON file'),
      '#description' => $this->t('A .json file with schema @schema, up to 2 MB.', ['@schema' => $exchange->schemaId()]),
      '#attributes' => ['accept' => '.json,application/json'],
      '#required' => FALSE,
      '#meck_exchange_errors' => (bool) $errors,
      '#after_build' => [[static::class, 'describeErrors']],
    ];
    $form['remove'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Also remove @items that are on this site but not in the file', ['@items' => $this->itemWords()]),
      '#description' => $this->t('Off (the default): they are kept. On: the preview lists them as "Remove" and they are deleted when you apply.'),
      '#default_value' => (bool) $form_state->get('remove'),
    ];
    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['preview'] = [
      '#type' => 'submit',
      '#value' => $this->t('Preview import'),
      '#button_type' => 'primary',
      '#submit' => ['::submitPreview'],
    ];
    return $form;
  }

  /**
   * Links the error list to the file field and marks it invalid.
   */
  public static function describeErrors(array $element, FormStateInterface $form_state): array {
    if (!empty($element['#meck_exchange_errors'])) {
      $ids = array_filter([
        'meck-exchange-errors',
        $element['#attributes']['aria-describedby'] ?? '',
      ]);
      $element['#attributes']['aria-describedby'] = implode(' ', $ids);
      $element['#attributes']['aria-invalid'] = 'true';
    }
    return $element;
  }

  /**
   * Step 2: the preview.
   */
  protected function buildPreview(array $form, FormStateInterface $form_state): array {
    $exchange = $this->exchange();
    $data = (array) $form_state->get('data');
    $remove = (bool) $form_state->get('remove');
    $diff = $exchange->diff($data, $remove);
    $c = $diff['counts'];
    $sections = $exchange->sections();
    $form['status'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['messages', 'messages--warning'], 'role' => 'status'],
      'body' => [
        '#markup' => '<h2>' . $this->t('Preview: nothing has changed yet') . '</h2><p>' . $this->t('File %name: @module @version, exported @date.', [
          '%name' => (string) $form_state->get('file_name'),
          '@module' => $exchange->title(),
          '@version' => (string) ($data['module_version'] ?? '-'),
          '@date' => (string) ($data['exported'] ?? '-'),
        ]) . '</p><p>' . $this->t('@add to add, @change to change, @same unchanged, @keep kept (not in the file), @remove to remove.', [
          '@add' => $c[JsonExchangeBase::ADD],
          '@change' => $c[JsonExchangeBase::CHANGE],
          '@same' => $c[JsonExchangeBase::SAME],
          '@keep' => $c[JsonExchangeBase::KEEP],
          '@remove' => $c[JsonExchangeBase::REMOVE],
        ]) . '</p><p>' . ($remove
          ? $this->t('<strong>Remove is on:</strong> items on this site that are not in the file will be deleted.')
          : $this->t('Remove is off: items on this site that are not in the file are kept.')) . '</p>',
      ],
    ];
    foreach ($diff['sections'] as $key => $rows) {
      $counts = array_count_values(array_column($rows, 'status'));
      // Removals first (1.0.4), then the other rows that do something,
      // unchanged rows last.
      $order = array_flip([
        JsonExchangeBase::REMOVE,
        JsonExchangeBase::CHANGE,
        JsonExchangeBase::ADD,
        JsonExchangeBase::KEEP,
        JsonExchangeBase::SAME,
      ]);
      $rows = array_values($rows);
      $position = array_flip(array_keys($rows));
      $sort = static fn($i) => [$order[$rows[$i]['status']], $position[$i]];
      uksort($rows, static fn($a, $b) => $sort($a) <=> $sort($b));
      $table_rows = [];
      foreach ($rows as $row) {
        $table_rows[] = [
          'class' => ['meck-exchange__row--' . $row['status']],
          'data' => [
            ['data' => $row['label'], 'header' => TRUE, 'scope' => 'row'],
            ['data' => ['#markup' => '<code>' . Html::escape($row['id']) . '</code>']],
            [
              'data' => [
                '#markup' => $row['status'] === JsonExchangeBase::SAME
                  ? $exchange->statusLabel($row['status'])
                  : '<strong>' . $exchange->statusLabel($row['status']) . '</strong>',
              ],
            ],
            implode(', ', $row['fields']),
          ],
        ];
      }
      $form['section_' . $key] = [
        '#type' => 'table',
        '#caption' => $this->t('@label: @add to add, @change to change, @same unchanged, @other not in the file', [
          '@label' => (string) $sections[$key]['label'],
          '@add' => $counts[JsonExchangeBase::ADD] ?? 0,
          '@change' => $counts[JsonExchangeBase::CHANGE] ?? 0,
          '@same' => $counts[JsonExchangeBase::SAME] ?? 0,
          '@other' => ($counts[JsonExchangeBase::KEEP] ?? 0) + ($counts[JsonExchangeBase::REMOVE] ?? 0),
        ]),
        '#header' => [
          ['data' => $this->t('Name'), 'scope' => 'col'],
          ['data' => $this->t('Machine name'), 'scope' => 'col'],
          ['data' => $this->t('Result'), 'scope' => 'col'],
          ['data' => $this->t('Fields that change'), 'scope' => 'col'],
        ],
        '#rows' => $table_rows,
        '#empty' => $this->t('None in the file or on this site.'),
      ];
    }
    $settings = $diff['settings'];
    $form['section_settings'] = [
      '#type' => 'table',
      '#caption' => $this->t('Settings'),
      '#header' => [
        ['data' => $this->t('Part'), 'scope' => 'col'],
        ['data' => $this->t('Result'), 'scope' => 'col'],
        ['data' => $this->t('Fields that change'), 'scope' => 'col'],
      ],
      '#rows' => [[
        ['data' => $this->t('Settings'), 'header' => TRUE, 'scope' => 'row'],
        isset($data['settings']) ? $exchange->statusLabel($settings['status']) : $this->t('Not in the file (kept)'),
        implode(', ', $settings['fields']),
      ],
      ],
    ];
    $form['actions'] = ['#type' => 'actions'];
    if ($exchange->hasChanges($diff)) {
      $form['actions']['apply'] = [
        '#type' => 'submit',
        '#value' => $this->t('Apply import'),
        '#button_type' => 'primary',
        '#submit' => ['::submitApply'],
      ];
    }
    else {
      $form['same'] = [
        '#markup' => '<p>' . $this->t('The file matches this site. There is nothing to apply.') . '</p>',
        '#weight' => -50,
      ];
    }
    $form['actions']['cancel'] = [
      '#type' => 'submit',
      '#value' => $this->t('Cancel'),
      '#submit' => ['::submitCancel'],
      '#limit_validation_errors' => [],
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Each button has its own handler.
  }

  /**
   * Step 1 submit: read and check the file, then show the preview.
   */
  public function submitPreview(array &$form, FormStateInterface $form_state): void {
    $exchange = $this->exchange();
    $remove = (bool) $form_state->getValue('remove');
    $form_state->set('remove', $remove);
    $form_state->set('errors', NULL);
    $form_state->setRebuild();
    $files = $this->getRequest()->files->get('files', []);
    $upload = is_array($files) ? ($files['json_file'] ?? NULL) : NULL;
    if (!$upload instanceof UploadedFile) {
      $form_state->set('errors', [(string) $this->t('Choose a JSON file to import.')]);
      return;
    }
    if (!$upload->isValid()) {
      $form_state->set('errors', [(string) $this->t('The file could not be uploaded (@msg).', ['@msg' => $upload->getErrorMessage()])]);
      return;
    }
    if (strtolower((string) pathinfo($upload->getClientOriginalName(), PATHINFO_EXTENSION)) !== 'json') {
      $form_state->set('errors', [(string) $this->t('The file name must end in .json.')]);
      return;
    }
    if ($upload->getSize() > JsonExchangeBase::MAX_BYTES) {
      $form_state->set('errors', [(string) $this->t('The file is larger than 2 MB.')]);
      return;
    }
    [$data, $errors] = $exchange->parse((string) file_get_contents($upload->getRealPath()));
    if (!$errors) {
      $errors = $exchange->validate($data, $remove);
    }
    if ($errors) {
      $form_state->set('errors', $errors);
      return;
    }
    $form_state->set('data', $data);
    $form_state->set('file_name', $upload->getClientOriginalName());
    $form_state->set('step', 'preview');
    $form_state->setCached(TRUE);
  }

  /**
   * Step 2 submit: write the import.
   */
  public function submitApply(array &$form, FormStateInterface $form_state): void {
    $exchange = $this->exchange();
    $data = (array) $form_state->get('data');
    $remove = (bool) $form_state->get('remove');
    $errors = $exchange->validate($data, $remove);
    if ($errors) {
      // The site changed since the preview; show why and start over.
      $form_state->set('step', NULL);
      $form_state->set('data', NULL);
      $form_state->set('errors', $errors);
      $form_state->setRebuild();
      return;
    }
    $diff = $exchange->apply($data, $remove);
    $c = $diff['counts'];
    $this->messenger()->addStatus($this->t('Import applied from %name: @add added, @change changed, @remove removed, @keep kept.', [
      '%name' => (string) $form_state->get('file_name'),
      '@add' => $c[JsonExchangeBase::ADD],
      '@change' => $c[JsonExchangeBase::CHANGE],
      '@remove' => $c[JsonExchangeBase::REMOVE],
      '@keep' => $c[JsonExchangeBase::KEEP],
    ]));
    $this->logger($exchange->module())->notice('JSON import applied from %name: @add added, @change changed, @remove removed.', [
      '%name' => (string) $form_state->get('file_name'),
      '@add' => $c[JsonExchangeBase::ADD],
      '@change' => $c[JsonExchangeBase::CHANGE],
      '@remove' => $c[JsonExchangeBase::REMOVE],
    ]);
    $form_state->setRedirect($exchange->overviewRoute());
  }

  /**
   * Step 2 cancel: back to step 1, nothing written.
   */
  public function submitCancel(array &$form, FormStateInterface $form_state): void {
    $this->messenger()->addStatus($this->t('Import cancelled. Nothing on this site changed.'));
    $form_state->setRedirect($this->getRouteMatch()->getRouteName());
  }

}
