<?php

declare(strict_types=1);

namespace Drupal\staff_directory\Element;

use Drupal\Component\Utility\Html;
use Drupal\Component\Utility\NestedArray;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\AnnounceCommand;
use Drupal\Core\Ajax\InvokeCommand;
use Drupal\Core\Ajax\OpenModalDialogCommand;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\image\Entity\ImageStyle;
use Drupal\file\FileInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Attribute\FormElement;
use Drupal\Core\Render\Element\FormElementBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\media\MediaInterface;
use Drupal\media_library\MediaLibraryState;
use Drupal\media_library\MediaLibraryUiBuilder;
use Drupal\meck_component_base\Element\MediaPicker;
use Drupal\staff_directory\StaffDirectoryFocus;

/**
 * One-image Media Library picker for the block form (a staff photo).
 *
 * Uses core Media Library only (no media_library_form_element contrib
 * module): "Choose image" opens the Media Library dialog limited to
 * #allowed_bundles; the opener service writes "media:ID" into a hidden field
 * and presses a hidden "Update" button, which refreshes this fieldset.
 *
 * Value: ['target_id' => 'media:ID' or ''].
 *
 * Usage:
 * @code
 * $element['photo'] = [
 *   '#type' => 'staff_directory_media_picker',
 *   '#title' => t('Photo'),
 *   '#allowed_bundles' => ['image'],
 *   '#default_value' => 12,
 * ];
 * @endcode
 */
#[FormElement('staff_directory_media_picker')]
final class StaffDirectoryMediaPicker extends FormElementBase {

  /**
   * The Media Library opener service.
   */
  const OPENER = 'staff_directory.media_library_opener';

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
      // 1.5.5: the DAM image picker (meck_component_base 1.5.7).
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
   * Builds the current image, the buttons and the hidden value.
   */
  public static function processPicker(array &$element, FormStateInterface $form_state, array &$complete_form): array {
    $key = Html::cleanCssIdentifier('sdir-picker-' . implode('-', $element['#parents']));
    $wrapper = $key . '-wrapper';
    $element['#sdir_wrapper'] = $wrapper;
    $element['#prefix'] = '<div id="' . $wrapper . '" class="sdir-picker">';
    $element['#suffix'] = '</div>';
    $element['#attributes']['class'][] = 'sdir-picker__fieldset';
    $element['#attached']['library'][] = 'core/drupal.dialog.ajax';
    $element['#attached']['library'][] = 'staff_directory/picker';
    $element['#attached']['library'][] = 'meck_component_base/media_picker';
    $bundles = array_values(array_map('strval', (array) $element['#allowed_bundles']));
    // 1.5.5: the media types the dialog offers (Acquia DAM image types only
    // on a site that has them); saved photos of any allowed type are kept.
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
        $warning = (string) new TranslatableMarkup('%label was not added: it is not an image.', ['%label' => $entity->label()]);
      }
    }
    $limit = [$element['#parents']];
    // 1.2.0: "Photo focus" (see StaffDirectoryFocus), for staff photos.
    $focus = $media && is_array($element['#sdir_focus'] ?? NULL) ? $element['#sdir_focus'] : NULL;

    $element['target_id'] = [
      '#type' => 'hidden',
      '#value' => $media ? 'media:' . $media->id() : '',
      '#attributes' => ['data-sdir-picker-value' => $key],
    ];

    if ($media) {
      $status = new TranslatableMarkup('Selected image: %label.', ['%label' => $media->label()]);
      $element['preview'] = static::preview($media);
    }
    else {
      $status = new TranslatableMarkup('No image selected yet.');
    }
    $element['status'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#value' => trim($warning . ' ' . $status),
      '#attributes' => ['class' => $warning !== '' ? ['sdir-picker__status', 'sdir-picker__warning'] : ['sdir-picker__status']],
    ];
    $element['#sdir_status'] = strip_tags(trim($warning . ' ' . $status));

    $element['actions'] = ['#type' => 'container', '#attributes' => ['class' => ['sdir-picker__actions']]];
    $element['actions']['open'] = [
      '#type' => 'button',
      '#value' => $media ? new TranslatableMarkup('Replace image') : new TranslatableMarkup('Choose image'),
      '#name' => $key . '-open',
      '#attributes' => [
        'class' => ['sdir-picker__open', 'usa-button', 'usa-button--secondary'],
        'data-sdir-picker-open' => $key,
        // 1.5.5: focus returns here when the dialog closes
        // (meck_component_base/media_picker).
        'data-mmp-dialog-return' => $key,
        // The dialog moves focus into itself.
        'data-disable-refocus' => 'true',
      ],
      '#sdir_state' => $offered ? MediaLibraryState::create(self::OPENER, $offered, $offered[0], 1, ['widget' => $key]) : NULL,
      '#ajax' => [
        'callback' => [self::class, 'openLibrary'],
        'progress' => ['type' => 'throbber', 'message' => new TranslatableMarkup('Opening the Media Library')],
      ],
      '#limit_validation_errors' => [],
      '#sdir_picker_depth' => 2,
    ];
    if ($media) {
      $element['actions']['remove'] = [
        '#type' => 'submit',
        '#value' => new TranslatableMarkup('Remove image'),
        '#name' => $key . '-remove',
        '#attributes' => ['class' => ['sdir-picker__remove', 'usa-button', 'usa-button--outline']],
        '#submit' => [[self::class, 'removeSubmit']],
        '#ajax' => [
          'callback' => [self::class, 'ajaxRefresh'],
          'progress' => ['type' => 'throbber', 'message' => new TranslatableMarkup('Removing the image')],
        ],
        '#limit_validation_errors' => $limit,
        '#sdir_picker_depth' => 2,
      ];
    }
    if ($focus !== NULL) {
      $item_parents = array_slice($element['#parents'], 0, -1);
      $submitted = NestedArray::getValue($form_state->getUserInput(), $item_parents);
      $input = [];
      foreach (['x', 'y', 'mode'] as $part) {
        if (is_array($submitted) && array_key_exists('photo_focus_' . $part, $submitted)) {
          $input[$part] = $submitted['photo_focus_' . $part];
        }
      }
      $element['focus'] = StaffDirectoryFocus::element($media, $focus, $item_parents, $key, $input);
    }
    // Pressed by the opener after a pick (hidden; Layout Builder needs
    // JavaScript, so there is no no-JS path to keep).
    $element['update'] = [
      '#type' => 'submit',
      '#value' => new TranslatableMarkup('Update the selected image'),
      '#name' => $key . '-update',
      '#attributes' => [
        'class' => ['js-hide', 'sdir-picker__update'],
        'data-sdir-picker-update' => $key,
        'tabindex' => '-1',
        // ajaxRefresh() moves focus to the Choose/Replace button.
        'data-disable-refocus' => 'true',
      ],
      '#submit' => [[self::class, 'rebuildSubmit']],
      '#ajax' => [
        'callback' => [self::class, 'ajaxRefresh'],
        'progress' => ['type' => 'throbber', 'message' => new TranslatableMarkup('Adding the selected image')],
      ],
      '#limit_validation_errors' => $limit,
      '#sdir_picker_depth' => 1,
    ];
    return $element;
  }

  /**
   * A small decorative thumbnail of the picked image (its name is in the text).
   *
   * Only for local files; DAM embed thumbnails are left out rather than
   * fetched from the DAM in the form.
   */
  protected static function preview(MediaInterface $media): array {
    $file = $media->hasField('thumbnail') ? $media->get('thumbnail')->entity : NULL;
    if (!$file instanceof FileInterface) {
      return [];
    }
    $uri = (string) $file->getFileUri();
    $scheme = \Drupal::service('stream_wrapper_manager')->getScheme($uri);
    if (!in_array($scheme, ['public', 'private'], TRUE)) {
      return [];
    }
    $style = ImageStyle::load('thumbnail');
    $src = $style ? $style->buildUrl($uri) : \Drupal::service('file_url_generator')->generateString($uri);
    return [
      '#type' => 'html_tag',
      '#tag' => 'img',
      '#attributes' => ['src' => $src, 'alt' => '', 'class' => ['sdir-picker__thumb'], 'loading' => 'lazy'],
    ];
  }

  /**
   * Opens the Media Library dialog.
   */
  public static function openLibrary(array &$form, FormStateInterface $form_state): AjaxResponse {
    $trigger = $form_state->getTriggeringElement();
    $response = new AjaxResponse();
    if (!($trigger['#sdir_state'] ?? NULL) instanceof MediaLibraryState) {
      return $response->addCommand(new AnnounceCommand((string) new TranslatableMarkup('No image media type is available.')));
    }
    $ui = \Drupal::service('media_library.ui_builder')->buildUi($trigger['#sdir_state']);
    $options = MediaLibraryUiBuilder::dialogOptions();
    return $response->addCommand(new OpenModalDialogCommand($options['title'], $ui, $options));
  }

  /**
   * Rebuilds the form with the picked image.
   */
  public static function rebuildSubmit(array &$form, FormStateInterface $form_state): void {
    // 1.2.0: a new photo gets a new focus point: face detection runs in the
    // browser when the picker comes back ("detect").
    $trigger = $form_state->getTriggeringElement();
    static::resetFocus($form_state, array_slice($trigger['#parents'], 0, -2), 'detect');
    $form_state->setRebuild();
  }

  /**
   * Clears the image.
   */
  public static function removeSubmit(array &$form, FormStateInterface $form_state): void {
    $trigger = $form_state->getTriggeringElement();
    $parents = array_slice($trigger['#parents'], 0, -2);
    $input = &$form_state->getUserInput();
    NestedArray::setValue($input, array_merge($parents, ['target_id']), '');
    $form_state->setValue(array_merge($parents, ['target_id']), '');
    // 1.2.0: no photo, no focus point.
    static::resetFocus($form_state, array_slice($parents, 0, -1), '');
    $form_state->setRebuild();
  }

  /**
   * 1.2.0: clears a person's photo focus (submitted values and input).
   */
  protected static function resetFocus(FormStateInterface $form_state, array $item_parents, string $mode): void {
    $input = &$form_state->getUserInput();
    foreach (['x' => '', 'y' => '', 'mode' => $mode] as $part => $value) {
      NestedArray::setValue($input, array_merge($item_parents, ['photo_focus_' . $part]), $value);
    }
  }

  /**
   * Replaces the picker, announces the result and focuses its main button.
   */
  public static function ajaxRefresh(array &$form, FormStateInterface $form_state): AjaxResponse {
    $trigger = $form_state->getTriggeringElement();
    $element = NestedArray::getValue($form, array_slice($trigger['#array_parents'], 0, -1 * (int) $trigger['#sdir_picker_depth']));
    $response = new AjaxResponse();
    if (!is_array($element) || empty($element['#sdir_wrapper'])) {
      return $response;
    }
    $key = (string) $element['actions']['open']['#attributes']['data-sdir-picker-open'];
    return $response
      ->addCommand(new ReplaceCommand('#' . $element['#sdir_wrapper'], $element))
      ->addCommand(new InvokeCommand('[data-sdir-picker-open="' . $key . '"]', 'trigger', ['focus']))
      ->addCommand(new AnnounceCommand((string) ($element['#sdir_status'] ?? '')));
  }

}
