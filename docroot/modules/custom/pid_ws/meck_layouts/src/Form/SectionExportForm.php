<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Link;
use Drupal\layout_builder\SectionStorageInterface;
use Drupal\meck_layouts\Exchange\SectionExchange;
use Drupal\meck_layouts\LayoutOperations;
use Drupal\meck_layouts\LbPlus\SectionActionsController;
use Drupal\meck_layouts\LbPlus\StorageLoader;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Export page sections: one, several or all, to a JSON file (feature 13).
 *
 * Files only. The file is the unsaved layout as the editor sees it now;
 * downloading changes nothing.
 */
final class SectionExportForm extends FormBase {

  public function __construct(
    private readonly SectionExchange $sections,
    private readonly LayoutOperations $operations,
    private readonly StorageLoader $storages,
  ) {}

  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('meck_layouts.section_exchange'),
      $container->get('meck_layouts.layout_operations'),
      $container->get('meck_layouts.section_storage_loader'),
    );
  }

  public function getFormId(): string {
    return 'meck_layouts_section_export';
  }

  public function buildForm(array $form, FormStateInterface $form_state, ?SectionStorageInterface $section_storage = NULL): array {
    $form_state->set('section_storage', $section_storage);
    $form['#attributes']['class'][] = 'meck-lb-screen';
    $form['#attached']['library'][] = 'meck_layouts/editor';
    $back = Link::fromTextAndUrl($this->t('Back to the layout'), $this->storages->returnUrl($section_storage))->toRenderable();
    $back['#attributes']['class'][] = 'meck-lb-back';
    $form['back'] = $back + ['#weight' => -100];
    $form['intro'] = [
      '#markup' => '<p>' . $this->t('Choose the sections to put in the file. The file holds the layout as you see it in the editor now, including unsaved changes. Bring it into another site with Import sections from file. Files only; there is no shared library.') . '</p>',
    ];
    $options = [];
    foreach ($section_storage->getSections() as $delta => $section) {
      $options[$delta] = (string) $this->operations->sectionLabel($section, $delta);
    }
    if (!$options) {
      $form['empty'] = ['#markup' => '<p>' . $this->t('This layout has no sections yet.') . '</p>'];
      return $form;
    }
    $form['deltas'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Sections'),
      '#options' => $options,
      '#default_value' => array_keys($options),
      '#description' => $this->t('All sections are checked. Uncheck the ones to leave out.'),
      '#required' => TRUE,
    ];
    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['download'] = [
      '#type' => 'submit',
      '#value' => $this->t('Download JSON file'),
      '#button_type' => 'primary',
    ];
    return $form;
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    /** @var \Drupal\layout_builder\SectionStorageInterface $storage */
    $storage = $form_state->get('section_storage');
    $deltas = array_values(array_map('intval', array_keys(array_filter((array) $form_state->getValue('deltas')))));
    sort($deltas);
    try {
      $json = $this->sections->export($storage, $deltas);
    }
    catch (\InvalidArgumentException) {
      $this->messenger()->addError($this->t('The file could not be made: the sections changed or are larger than 2 MB. Choose fewer sections and try again.'));
      return;
    }
    $form_state->setResponse(SectionActionsController::download($json, SectionActionsController::fileName($storage, $deltas, $storage->count())));
  }

}
