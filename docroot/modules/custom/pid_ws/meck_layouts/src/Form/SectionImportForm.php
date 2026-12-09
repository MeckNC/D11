<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\Form;

use Drupal\Component\Utility\Html;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Link;
use Drupal\Core\TempStore\PrivateTempStoreFactory;
use Drupal\layout_builder\LayoutTempstoreRepositoryInterface;
use Drupal\layout_builder\SectionStorageInterface;
use Drupal\meck_layouts\ApText;
use Drupal\meck_layouts\Exchange\JsonExchangeBase;
use Drupal\meck_layouts\Exchange\SectionExchange;
use Drupal\meck_layouts\Exchange\SectionImportReport;
use Drupal\meck_layouts\LayoutOperations;
use Drupal\meck_layouts\LbPlus\StorageLoader;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Import sections from file: upload, preview, then Apply import (feature 13).
 *
 * The uploaded JSON stays on the server (private tempstore, per editor and
 * layout) between the preview and Apply import; Apply checks it again
 * against this site. Nothing changes before Apply import, and Apply only
 * adds to the unsaved layout: the editor still chooses Save layout or
 * Discard changes.
 */
final class SectionImportForm extends FormBase {

  private const TEMPSTORE = 'meck_layouts_section_import';

  public function __construct(
    private readonly SectionExchange $sections,
    private readonly SectionImportReport $report,
    private readonly LayoutOperations $operations,
    private readonly LayoutTempstoreRepositoryInterface $layoutTempstore,
    private readonly PrivateTempStoreFactory $privateTempstore,
    private readonly StorageLoader $storages,
  ) {}

  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('meck_layouts.section_exchange'),
      $container->get('meck_layouts.section_import_report'),
      $container->get('meck_layouts.layout_operations'),
      $container->get('layout_builder.tempstore_repository'),
      $container->get('tempstore.private'),
      $container->get('meck_layouts.section_storage_loader'),
    );
  }

  public function getFormId(): string {
    return 'meck_layouts_section_import';
  }

  /**
   * The layout from the route (fresh on every request).
   */
  private function storage(): SectionStorageInterface {
    return $this->getRouteMatch()->getParameter('section_storage');
  }

  private function key(SectionStorageInterface $storage): string {
    return $storage->getStorageType() . ':' . $storage->getStorageId();
  }

  /**
   * The uploaded file kept for this editor and layout, or NULL.
   */
  private function upload(SectionStorageInterface $storage): ?array {
    $value = $this->privateTempstore->get(self::TEMPSTORE)->get($this->key($storage));
    return is_array($value) && is_string($value['raw'] ?? NULL) ? $value : NULL;
  }

  public function buildForm(array $form, FormStateInterface $form_state, ?SectionStorageInterface $section_storage = NULL): array {
    $section_storage ??= $this->storage();
    $form['#attributes']['class'][] = 'meck-lb-screen';
    $form['#attributes']['class'][] = 'meck-lb-import';
    $form['#attached']['library'][] = 'meck_layouts/editor';
    $back = Link::fromTextAndUrl($this->t('Back to the layout'), $this->storages->returnUrl($section_storage))->toRenderable();
    $back['#attributes']['class'][] = 'meck-lb-back';
    $form['back'] = $back + ['#weight' => -100];
    $upload = $form_state->get('step') === 'preview' ? $this->upload($section_storage) : NULL;
    if ($upload !== NULL) {
      return $this->buildPreview($form, $form_state, $section_storage, $upload);
    }
    if ($errors = (array) $form_state->get('errors')) {
      $items = '';
      foreach ($errors as $error) {
        $items .= '<li>' . Html::escape((string) $error) . '</li>';
      }
      $form['errors'] = [
        '#type' => 'container',
        '#weight' => -90,
        '#attributes' => [
          'id' => 'meck-lb-import-errors',
          'class' => ['messages', 'messages--error'],
          'role' => 'alert',
        ],
        'body' => ['#markup' => '<h2>' . $this->t('The file was not imported. Nothing changed.') . '</h2><ul>' . $items . '</ul>'],
      ];
    }
    $form['intro'] = [
      '#markup' => '<p>' . $this->t('Choose a JSON file made with Export page sections or Export section to file. You see a preview first; nothing changes until you choose Apply import. Files only; there is no shared library.') . '</p>',
    ];
    $form['json_file'] = [
      '#type' => 'file',
      '#title' => $this->t('Section file'),
      '#description' => $this->t('A .json file, up to 2 MB.'),
      '#attributes' => ['accept' => '.json,application/json'] + ($errors ? ['aria-describedby' => 'meck-lb-import-errors', 'aria-invalid' => 'true'] : []),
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
   * Step 2: what will be added, matched, missing or skipped.
   */
  private function buildPreview(array $form, FormStateInterface $form_state, SectionStorageInterface $storage, array $upload): array {
    try {
      $preview = $this->sections->preview($upload['raw']);
    }
    catch (\InvalidArgumentException $e) {
      // The site changed under the file (a module was turned off): start over.
      $form_state->set('step', NULL);
      $form_state->set('errors', [$e->getMessage()]);
      return $this->buildForm($form, $form_state, $storage);
    }
    $data = (array) json_decode($upload['raw'], TRUE);
    $timezone = (string) ($this->config('system.date')->get('timezone.default') ?: date_default_timezone_get());
    $kb = max(1, (int) round($upload['size'] / 1024));
    $form['file'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['meck-lb-file']],
      'icon' => ['#markup' => '<span class="meck-lb-file__icon" aria-hidden="true">JSON</span>'],
      'text' => [
        '#markup' => '<div class="meck-lb-file__text"><strong>' . Html::escape($upload['name']) . '</strong> (' . $kb . ' KB)<br><span class="meck-lb-help">' . Html::escape($this->report->fileSummary($data, $timezone)) . '</span></div>',
      ],
      'another' => [
        '#type' => 'submit',
        '#value' => $this->t('Choose another file'),
        '#submit' => ['::submitAnother'],
        '#limit_validation_errors' => [],
        '#attributes' => ['class' => ['meck-lb-file__another']],
      ],
    ];
    $form['notice'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['meck-lb-notice'], 'role' => 'status'],
      'text' => ['#markup' => $this->t('Nothing has changed yet. Choose Apply import to add these to the unsaved layout, then Save layout or Discard changes as usual. Files only; there is no shared library.')],
    ];
    $rows = [];
    foreach ($this->report->rows($preview, $data) as $row) {
      $rows[] = [
        'class' => ['meck-lb-row--' . $row['status']],
        'data' => [
          ['data' => ['#markup' => '<span class="meck-lb-pill meck-lb-pill--' . $row['status'] . '">' . Html::escape($this->report->statusLabel($row['status'], $row['blocks'])) . '</span>']],
          $row['item'],
          $row['details'],
        ],
      ];
    }
    $form['preview'] = [
      '#type' => 'table',
      '#caption' => ['#markup' => '<span class="visually-hidden">' . $this->t('Import preview') . '</span>'],
      '#attributes' => ['class' => ['meck-lb-preview']],
      '#header' => [
        ['data' => $this->t('Status'), 'scope' => 'col', 'class' => ['meck-lb-preview__status']],
        ['data' => $this->t('Item'), 'scope' => 'col'],
        ['data' => $this->t('Details'), 'scope' => 'col'],
      ],
      '#rows' => $rows,
    ];
    $form['actions'] = ['#type' => 'actions'];
    if ($preview['sections']) {
      $positions = [0 => $this->t('At the top')];
      foreach ($storage->getSections() as $delta => $section) {
        $positions[$delta + 1] = $this->t('Below @section', ['@section' => $this->operations->sectionLabel($section, $delta)]);
      }
      $form['position'] = [
        '#type' => 'select',
        '#title' => $this->t('Insert'),
        '#options' => $positions,
        // 2.0.40: "Import from file" under a section opens with that spot.
        '#default_value' => (($asked = \Drupal::request()->query->get('position')) !== NULL && isset($positions[(int) $asked])) ? (int) $asked : $storage->count(),
        '#wrapper_attributes' => ['class' => ['meck-lb-where']],
      ];
      $form['actions']['apply'] = [
        '#type' => 'submit',
        '#value' => $this->t('Apply import'),
        '#button_type' => 'primary',
        '#submit' => ['::submitApply'],
      ];
    }
    else {
      $form['none'] = ['#markup' => '<p>' . $this->t('Nothing in this file can be added to this site.') . '</p>'];
    }
    $form['actions']['cancel'] = [
      '#type' => 'submit',
      '#value' => $this->t('Cancel'),
      '#submit' => ['::submitCancel'],
      '#limit_validation_errors' => [],
    ];
    return $form;
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    // Each button has its own handler.
  }

  /**
   * Step 1: read the file, check it, keep it on the server, show the preview.
   */
  public function submitPreview(array &$form, FormStateInterface $form_state): void {
    $form_state->setRebuild();
    $form_state->set('errors', NULL);
    $files = $this->getRequest()->files->get('files', []);
    $file = is_array($files) ? ($files['json_file'] ?? NULL) : NULL;
    $error = match (TRUE) {
      !$file instanceof UploadedFile => $this->t('Choose a JSON file to import.'),
      !$file->isValid() => $this->t('The file could not be uploaded (@msg).', ['@msg' => $file->getErrorMessage()]),
      strtolower((string) pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION)) !== 'json' => $this->t('The file name must end in .json.'),
      $file->getSize() > JsonExchangeBase::MAX_BYTES => $this->t('The file is larger than 2 MB.'),
      default => NULL,
    };
    if ($error !== NULL) {
      $form_state->set('errors', [(string) $error]);
      return;
    }
    $raw = (string) file_get_contents($file->getRealPath());
    try {
      $this->sections->preview($raw);
    }
    catch (\InvalidArgumentException $e) {
      $form_state->set('errors', [$e->getMessage()]);
      return;
    }
    $storage = $this->storage();
    $this->privateTempstore->get(self::TEMPSTORE)->set($this->key($storage), [
      'raw' => $raw,
      'name' => $file->getClientOriginalName(),
      'size' => (int) $file->getSize(),
    ]);
    $form_state->set('step', 'preview');
    $form_state->setCached(TRUE);
  }

  /**
   * Apply import: check the kept file again and add it to the unsaved layout.
   */
  public function submitApply(array &$form, FormStateInterface $form_state): void {
    $storage = $this->storage();
    $upload = $this->upload($storage);
    if ($upload === NULL) {
      $form_state->set('step', NULL);
      $form_state->set('errors', [(string) $this->t('The preview expired. Choose the file again.')]);
      $form_state->setRebuild();
      return;
    }
    try {
      $preview = $this->sections->preview($upload['raw']);
    }
    catch (\InvalidArgumentException $e) {
      $form_state->set('step', NULL);
      $form_state->set('errors', [$e->getMessage()]);
      $form_state->setRebuild();
      return;
    }
    $position = (int) $form_state->getValue('position');
    $this->operations->insertSections($storage, $preview['sections'], $position);
    $this->layoutTempstore->set($storage);
    $this->privateTempstore->get(self::TEMPSTORE)->delete($this->key($storage));
    $this->messenger()->addStatus($this->t('@sections added to the unsaved layout from %name. Choose Save layout to keep them, or Discard changes.', [
      '@sections' => ApText::ucfirst(ApText::count(count($preview['sections']), $this->t('section'), $this->t('sections'))),
      '%name' => $upload['name'],
    ]));
    $this->logger('meck_layouts')->notice('Imported @n sections from %name into the unsaved layout @id.', [
      '@n' => count($preview['sections']),
      '%name' => $upload['name'],
      '@id' => $this->key($storage),
    ]);
    $form_state->setRedirectUrl($this->storages->returnUrl($storage));
  }

  /**
   * Back to step 1 for another file.
   */
  public function submitAnother(array &$form, FormStateInterface $form_state): void {
    $this->privateTempstore->get(self::TEMPSTORE)->delete($this->key($this->storage()));
    $form_state->set('step', NULL);
    $form_state->setRebuild();
  }

  /**
   * Cancel: nothing changed; back to the layout.
   */
  public function submitCancel(array &$form, FormStateInterface $form_state): void {
    $storage = $this->storage();
    $this->privateTempstore->get(self::TEMPSTORE)->delete($this->key($storage));
    $this->messenger()->addStatus($this->t('Import cancelled. Nothing changed.'));
    $form_state->setRedirectUrl($this->storages->returnUrl($storage));
  }

}
