<?php

declare(strict_types=1);

namespace Drupal\project_status_tracker\Element;

use Drupal\Component\Utility\Html;
use Drupal\Component\Utility\NestedArray;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\AnnounceCommand;
use Drupal\Core\Ajax\InvokeCommand;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Attribute\FormElement;
use Drupal\Core\Render\Element\FormElementBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\project_status_tracker\ProjectTrackerData;
use Drupal\project_status_tracker\ProjectTrackerDocument;
use Drupal\media\MediaInterface;
use Drupal\media_library\MediaLibraryState;
use Drupal\meck_component_base\DamDocumentDialog;
use Drupal\meck_component_base\Element\MediaPicker;

/**
 * One-document Media Library picker for the block form.
 *
 * Uses core Media Library only (no media_library_form_element contrib
 * module): "Choose document" opens the Media Library dialog limited to
 * #allowed_bundles; the opener service writes "media:ID" into a hidden field
 * and presses a hidden "Update" button, which refreshes this fieldset.
 * 1.1.0: the fieldset shows the file icon, type, size and Updated date read
 * from the file or the DAM, and a pick fills in an empty sibling Title
 * (#pst_title_target, set by ProjectTrackerBuilder) from the document name.
 *
 * Value: ['target_id' => 'media:ID' or ''].
 *
 * DAM document picker (1.3.5, Mike's ask Nov. 19, 2026; the DAM image
 * picker's lock applies): '#dam_default' => TRUE makes the dialog open on the
 * Acquia DAM document tab. The tabs come from the shared
 * MediaPicker::dialogBundles() (meck_component_base 1.5.7): on a site that
 * has Acquia DAM document media types among #allowed_bundles the dialog
 * offers only those (no upload tab); a site without them keeps every allowed
 * type. A saved document of any allowed type is still shown and kept. When
 * the dialog closes, focus returns to the button that opened it (the shared
 * meck_component_base/media_picker library, data-mmp-dialog-return).
 *
 * Usage:
 * @code
 * $element['document'] = [
 *   '#type' => 'project_status_tracker_document_picker',
 *   '#title' => t('Document'),
 *   '#allowed_bundles' => ['document'],
 *   '#default_value' => 12,
 *   // 1.3.5: the DAM document picker.
 *   '#dam_default' => TRUE,
 * ];
 * @endcode
 */
#[FormElement('project_status_tracker_document_picker')]
final class ProjectTrackerDocumentPicker extends FormElementBase {

  /**
   * The Media Library opener service.
   */
  const OPENER = 'project_status_tracker.media_library_opener';

  /**
   * Whether the Media Library dialog can be used on this site.
   */
  public static function available(): bool {
    return \Drupal::moduleHandler()->moduleExists('media_library')
      && class_exists(MediaLibraryState::class)
      && \Drupal::getContainer()->has(self::OPENER)
      && \Drupal::getContainer()->has('media_library.ui_builder');
  }

  /**
   * {@inheritdoc}
   */
  public function getInfo(): array {
    return [
      '#input' => TRUE,
      '#tree' => TRUE,
      '#allowed_bundles' => [],
      // 1.3.5: open on the Acquia DAM document tab; DAM only where DAM exists.
      '#dam_default' => FALSE,
      '#process' => [[self::class, 'processPicker']],
      '#theme_wrappers' => ['fieldset'],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public static function valueCallback(&$element, $input, FormStateInterface $form_state): array {
    if (is_array($input)) {
      return ['target_id' => is_scalar($input['target_id'] ?? NULL) ? trim((string) $input['target_id']) : ''];
    }
    $id = $element['#default_value'] ?? NULL;
    return ['target_id' => is_scalar($id) && (string) $id !== '' ? 'media:' . $id : ''];
  }

  /**
   * Builds the current document, the buttons and the hidden value.
   */
  public static function processPicker(array &$element, FormStateInterface $form_state, array &$complete_form): array {
    $key = Html::cleanCssIdentifier('pst-picker-' . implode('-', $element['#parents']));
    $wrapper = $key . '-wrapper';
    $element['#pst_wrapper'] = $wrapper;
    $element['#prefix'] = '<div id="' . $wrapper . '" class="pst-picker">';
    $element['#suffix'] = '</div>';
    $element['#attributes']['class'][] = 'pst-picker__fieldset';
    $element['#attached']['library'][] = 'core/drupal.dialog.ajax';
    $element['#attached']['library'][] = 'project_status_tracker/picker';
    // 1.3.5: focus returns to the picker button when the dialog closes.
    $element['#attached']['library'][] = 'meck_component_base/media_picker';
    $bundles = array_values(array_map('strval', (array) $element['#allowed_bundles']));
    // 1.3.5: the media types the dialog offers. A saved or picked document is
    // still checked against all of #allowed_bundles below.
    $offered = MediaPicker::dialogBundles($bundles, !empty($element['#dam_default']));

    $raw = (string) ($element['#value']['target_id'] ?? '');
    $media = NULL;
    $warning = '';
    if (preg_match('/(?:^|\s|:)(\d+)$/', $raw, $m)) {
      $entity = \Drupal::entityTypeManager()->getStorage('media')->load($m[1]);
      if ($entity instanceof MediaInterface && (!$bundles || in_array($entity->bundle(), $bundles, TRUE))) {
        $media = $entity;
      }
      elseif ($entity instanceof MediaInterface) {
        $warning = (string) new TranslatableMarkup('%label was not added: it is not a document.', ['%label' => $entity->label()]);
      }
    }
    $limit = [$element['#parents']];

    $element['target_id'] = [
      '#type' => 'hidden',
      '#value' => $media ? 'media:' . $media->id() : '',
      '#attributes' => ['data-pst-picker-value' => $key],
    ];

    $facts = [];
    if ($media) {
      $info = ProjectTrackerDocument::document((string) $media->uuid(), new CacheableMetadata());
      $is_dam = ProjectTrackerDocument::isDam($media);
      // 1.1.0: what is read from the file or the DAM, shown as facts.
      $facts = array_values(array_filter([(string) ($info['type'] ?? ''), (string) ($info['size'] ?? '')]));
      if (!empty($info['date'])) {
        $facts[] = (string) (($info['date_source'] ?? '') === 'dam'
          ? new TranslatableMarkup('Updated in DAM @date', ['@date' => ProjectTrackerData::displayDate($info['date'])])
          : new TranslatableMarkup('Updated @date', ['@date' => ProjectTrackerData::displayDate($info['date'])]));
      }
      $status = new TranslatableMarkup('Selected document: %label', ['%label' => $media->label()]);
      $say = $facts
        ? new TranslatableMarkup('Selected document: @label (@meta).', ['@label' => $media->label(), '@meta' => implode(', ', $facts)])
        : new TranslatableMarkup('Selected document: @label.', ['@label' => $media->label()]);
      // 1.1.0: a Title suggestion from the document's name. ajaxRefresh()
      // sends it after a pick; the browser fills it in only when Title is
      // empty (or still holds the last suggestion).
      if (!empty($element['#pst_title_target'])) {
        $suggestion = ProjectTrackerDocument::suggestedTitle($media);
        if ($suggestion !== '') {
          $element['#pst_autofill'] = [
            'target' => (string) $element['#pst_title_target'],
            'value' => $suggestion,
            'note' => (string) ($is_dam
              ? new TranslatableMarkup('Filled in from the DAM. You can change it.')
              : new TranslatableMarkup('Filled in from the media name. You can change it.')),
            'say' => (string) ($is_dam
              ? new TranslatableMarkup('Title filled in from the DAM: @t. You can change it.', ['@t' => $suggestion])
              : new TranslatableMarkup('Title filled in from the media name: @t. You can change it.', ['@t' => $suggestion])),
          ];
        }
      }
      $element['#attached']['library'][] = 'project_status_tracker/fontawesome';
      $element['file'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['pst-picker__file']],
        // The span carries core's CKEditor style-fence attribute, which the
        // off-canvas reset skips, so Font Awesome still styles the icon in
        // the Layout Builder tray.
        'icon' => [
          '#type' => 'html_tag',
          '#tag' => 'span',
          '#attributes' => [
            'class' => ['pst-picker__fence'],
            'data-drupal-ck-style-fence' => '',
            'aria-hidden' => 'true',
          ],
          'i' => [
            '#type' => 'html_tag',
            '#tag' => 'i',
            '#value' => '',
            '#attributes' => [
              'class' => ['meckco-fa-icon', 'fa-solid', 'fa-' . ($info['icon'] ?? ProjectTrackerDocument::FALLBACK_ICON), 'pst-picker__icon', 'pst-picker__icon--' . ($info['family'] ?? 'other')],
              'aria-hidden' => 'true',
            ],
          ],
        ],
        'text' => [
          '#type' => 'container',
          '#attributes' => ['class' => ['pst-picker__text']],
          'status' => [
            '#type' => 'html_tag',
            '#tag' => 'p',
            '#value' => trim($warning . ' ' . $status),
            '#attributes' => ['class' => $warning !== '' ? ['pst-picker__status', 'pst-picker__warning'] : ['pst-picker__status']],
          ],
        ],
      ];
      if ($facts) {
        $element['file']['text']['facts'] = [
          '#theme' => 'item_list',
          '#items' => $facts,
          '#attributes' => [
            'class' => ['pst-picker__facts'],
            'aria-label' => $is_dam ? new TranslatableMarkup('Read from Acquia DAM') : new TranslatableMarkup('Read from the file'),
          ],
        ];
      }
    }
    else {
      $status = $say = new TranslatableMarkup('No document selected yet.');
      $element['status'] = [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => trim($warning . ' ' . $status),
        '#attributes' => ['class' => $warning !== '' ? ['pst-picker__status', 'pst-picker__warning'] : ['pst-picker__status']],
      ];
    }
    $element['#pst_status'] = strip_tags(trim($warning . ' ' . $say));

    $element['actions'] = ['#type' => 'container', '#attributes' => ['class' => ['pst-picker__actions']]];
    $element['actions']['open'] = [
      '#type' => 'button',
      '#value' => $media ? new TranslatableMarkup('Replace document') : new TranslatableMarkup('Choose document'),
      '#name' => $key . '-open',
      '#attributes' => [
        'class' => ['pst-picker__open', 'usa-button', 'usa-button--secondary'],
        'data-pst-picker-open' => $key,
        // The dialog moves focus into itself.
        'data-disable-refocus' => 'true',
        // 1.3.5: focus comes back here when the dialog closes
        // (meck_component_base/media_picker).
        'data-mmp-dialog-return' => $key,
      ],
      '#pst_dam_only' => !empty($element['#dam_default']) && (bool) MediaPicker::damBundles($offered),
      '#pst_state' => $offered ? MediaLibraryState::create(self::OPENER, $offered, $offered[0], 1, ['widget' => $key]) : NULL,
      '#ajax' => [
        'callback' => [self::class, 'openLibrary'],
        'progress' => ['type' => 'throbber', 'message' => new TranslatableMarkup('Opening the Media Library')],
      ],
      '#limit_validation_errors' => [],
      '#pst_picker_depth' => 2,
    ];
    if ($media) {
      $element['actions']['remove'] = [
        '#type' => 'submit',
        '#value' => new TranslatableMarkup('Remove document'),
        '#name' => $key . '-remove',
        '#attributes' => ['class' => ['pst-picker__remove', 'usa-button', 'usa-button--outline']],
        '#submit' => [[self::class, 'removeSubmit']],
        '#ajax' => [
          'callback' => [self::class, 'ajaxRefresh'],
          'progress' => ['type' => 'throbber', 'message' => new TranslatableMarkup('Removing the document')],
        ],
        '#limit_validation_errors' => $limit,
        '#pst_picker_depth' => 2,
      ];
    }
    // Pressed by the opener after a pick (hidden; Layout Builder needs
    // JavaScript, so there is no no-JS path to keep).
    $element['update'] = [
      '#type' => 'submit',
      '#value' => new TranslatableMarkup('Update the selected document'),
      '#name' => $key . '-update',
      '#attributes' => [
        'class' => ['js-hide', 'pst-picker__update'],
        'data-pst-picker-update' => $key,
        'tabindex' => '-1',
        // ajaxRefresh() moves focus to the Choose/Replace button.
        'data-disable-refocus' => 'true',
      ],
      '#submit' => [[self::class, 'rebuildSubmit']],
      '#ajax' => [
        'callback' => [self::class, 'ajaxRefresh'],
        'progress' => ['type' => 'throbber', 'message' => new TranslatableMarkup('Adding the selected document')],
      ],
      '#limit_validation_errors' => $limit,
      '#pst_picker_depth' => 1,
    ];
    return $element;
  }

  /**
   * Opens the Media Library dialog.
   */
  public static function openLibrary(array &$form, FormStateInterface $form_state): AjaxResponse {
    $trigger = $form_state->getTriggeringElement();
    $response = new AjaxResponse();
    if (!($trigger['#pst_state'] ?? NULL) instanceof MediaLibraryState) {
      return $response->addCommand(new AnnounceCommand((string) new TranslatableMarkup('No document media type is available.')));
    }
    return DamDocumentDialog::open($trigger['#pst_state'], $trigger['#pst_dam_only'], 'pst');
  }

  /**
   * Rebuilds the form with the picked document.
   */
  public static function rebuildSubmit(array &$form, FormStateInterface $form_state): void {
    $form_state->setRebuild();
  }

  /**
   * Clears the document.
   */
  public static function removeSubmit(array &$form, FormStateInterface $form_state): void {
    $trigger = $form_state->getTriggeringElement();
    $parents = array_slice($trigger['#parents'], 0, -2);
    $input = &$form_state->getUserInput();
    NestedArray::setValue($input, array_merge($parents, ['target_id']), '');
    $form_state->setValue(array_merge($parents, ['target_id']), '');
    $form_state->setRebuild();
  }

  /**
   * Replaces the picker, announces the result and focuses its main button.
   */
  public static function ajaxRefresh(array &$form, FormStateInterface $form_state): AjaxResponse {
    $trigger = $form_state->getTriggeringElement();
    $element = NestedArray::getValue($form, array_slice($trigger['#array_parents'], 0, -1 * (int) $trigger['#pst_picker_depth']));
    $response = new AjaxResponse();
    if (!is_array($element) || empty($element['#pst_wrapper'])) {
      return $response;
    }
    $key = (string) $element['actions']['open']['#attributes']['data-pst-picker-open'];
    $response
      ->addCommand(new ReplaceCommand('#' . $element['#pst_wrapper'], $element))
      ->addCommand(new InvokeCommand('[data-pst-picker-open="' . $key . '"]', 'trigger', ['focus']))
      ->addCommand(new AnnounceCommand((string) ($element['#pst_status'] ?? '')));
    // 1.1.0: after a pick (not after Remove), fill in an empty Title. The
    // Title field is not replaced, so what the editor typed is kept; see
    // js/picker.js for the "only when empty" rule and the announcement.
    $fill = $element['#pst_autofill'] ?? NULL;
    if ((int) $trigger['#pst_picker_depth'] === 1 && is_array($fill) && preg_match('/^[a-z0-9_-]+$/i', $fill['target'])) {
      $response->addCommand(new InvokeCommand('[data-pst-title="' . $fill['target'] . '"]', 'pstAutofill', [$fill['value'], $fill['note'], $fill['say']]));
    }
    // After Remove, an auto-filled Title that the editor did not change is
    // cleared too, so an empty row can be saved (it is dropped).
    $target = (string) ($element['#pst_title_target'] ?? '');
    if (str_ends_with((string) ($trigger['#name'] ?? ''), '-remove') && preg_match('/^[a-z0-9_-]+$/i', $target)) {
      $response->addCommand(new InvokeCommand('[data-pst-title="' . $target . '"]', 'pstAutofillClear', [(string) new TranslatableMarkup('The Title that was filled in from the document is cleared too.')]));
    }
    return $response;
  }

}
