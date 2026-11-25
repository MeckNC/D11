<?php

declare(strict_types=1);

namespace Drupal\meck_component_base\Element;

use Drupal\Component\Utility\Html;
use Drupal\Component\Utility\NestedArray;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\AnnounceCommand;
use Drupal\Core\Ajax\InvokeCommand;
use Drupal\Core\Ajax\OpenModalDialogCommand;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\image\Entity\ImageStyle;
use Drupal\meck_component_base\Ajax\AltPickedCommand;
use Drupal\meck_component_base\AltText;
use Drupal\file\FileInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Attribute\FormElement;
use Drupal\Core\Render\Element\FormElementBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\media\MediaInterface;
use Drupal\media\MediaTypeInterface;
use Drupal\media_library\MediaLibraryState;
use Drupal\media_library\MediaLibraryUiBuilder;

/**
 * The shared one-item picker for component forms (1.4.0; DAM default 1.5.7).
 *
 * "Choose image" (or "Choose document") opens the core Media Library
 * dialog; the form then shows a thumbnail, "Selected image: NAME", and
 * "Replace image" and "Remove image" buttons. Same look in every component.
 * Put the shared \Drupal\meck_component_base\AltText radios directly under
 * it for images.
 *
 * Uses core Media Library only (no media_library_form_element contrib
 * module): "Choose image" opens the Media Library dialog limited to
 * #allowed_bundles; the opener service writes "media:ID" into a hidden field
 * and presses a hidden "Update" button, which refreshes this fieldset.
 *
 * Value: ['target_id' => 'media:ID' or ''].
 *
 * DAM picker as the default (1.5.7, Mike's feature lock Nov. 19, 2026):
 * '#dam_default' => TRUE (or MediaPicker::damImage($element)) makes the
 * dialog open on the Acquia DAM image tab. On a site that has Acquia DAM
 * image media types among #allowed_bundles, the dialog offers only those
 * (no upload tab); a site without them keeps every allowed type, including
 * the site's own Image media. A saved image of any allowed type is still
 * shown and kept, so saved blocks do not change. The DAM tab lists the
 * DAM images already in the site's Media Library.
 *
 * Usage:
 * @code
 * $element['map_image'] = [
 *   '#type' => 'meck_media_picker',
 *   '#title' => t('Image'),
 *   '#allowed_bundles' => ['image'],
 *   '#default_value' => 12,
 *   // 1.5.7: the DAM image picker (one line).
 *   '#dam_default' => TRUE,
 * ];
 * @endcode
 */
#[FormElement('meck_media_picker')]
class MediaPicker extends FormElementBase {

  /**
   * The Media Library opener service.
   */
  const OPENER = 'meck_component_base.media_library_opener';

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
      // 'image' or 'document': the button and status wording.
      '#media_kind' => 'image',
      // 1.5.7: open on the Acquia DAM image tab; DAM only where DAM exists.
      '#dam_default' => FALSE,
      // 1.5.11: optional controls shown under a picked image (for example
      // Meck Hero's photo focus): a static callable string, called with
      // ($media, $element, $form_state, $key), returning a render array.
      '#mmp_extra' => NULL,
      // 1.5.11: a static callable string, called with ($form_state,
      // $element_parents, 'pick'|'remove') after a pick or Remove.
      '#mmp_changed' => NULL,
      '#process' => [[static::class, 'processPicker']],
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
    $key = Html::cleanCssIdentifier('mmp-picker-' . implode('-', $element['#parents']));
    $wrapper = $key . '-wrapper';
    $element['#mmp_wrapper'] = $wrapper;
    $element['#prefix'] = '<div id="' . $wrapper . '" class="mmp-picker">';
    $element['#suffix'] = '</div>';
    $element['#attributes']['class'][] = 'mmp-picker__fieldset';
    $element['#attached']['library'][] = 'core/drupal.dialog.ajax';
    $element['#attached']['library'][] = 'meck_component_base/media_picker';
    // 1.5.6: handles the meckAltPicked command sent by ajaxRefresh().
    $element['#attached']['library'][] = 'meck_component_base/alt_text';
    $bundles = array_values(array_map('strval', (array) $element['#allowed_bundles']));
    // 1.5.7: the media types the dialog offers. A saved or picked item is
    // still checked against all of #allowed_bundles below.
    $offered = static::dialogBundles($bundles, !empty($element['#dam_default']) && ($element['#media_kind'] ?? 'image') === 'image');

    $raw = (string) ($element['#value']['target_id'] ?? '');
    $media = NULL;
    $warning = '';
    if (preg_match('/(?:^|\s|:)(\d+)$/', $raw, $m)) {
      $entity = \Drupal::entityTypeManager()->getStorage('media')->load($m[1]);
      if ($entity instanceof MediaInterface && (!$bundles || in_array($entity->bundle(), $bundles, TRUE))) {
        $media = $entity;
      }
      elseif ($entity instanceof MediaInterface) {
        $warning = (string) static::words($element, (string) $entity->label())['wrong_type'];
      }
    }
    $limit = [$element['#parents']];

    $element['target_id'] = [
      '#type' => 'hidden',
      '#value' => $media ? 'media:' . $media->id() : '',
      '#attributes' => ['data-mmp-picker-value' => $key],
    ];

    if ($media) {
      $status = static::words($element, (string) $media->label())['selected'];
      $element['preview'] = static::preview($media);
    }
    else {
      $status = static::words($element)['none'];
    }
    $element['status'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#value' => trim($warning . ' ' . $status),
      '#attributes' => [
        'class' => $warning !== '' ? ['mmp-picker__status', 'mmp-picker__warning'] : ['mmp-picker__status'],
      ],
    ];
    $element['#mmp_status'] = strip_tags(trim($warning . ' ' . $status));

    $element['actions'] = ['#type' => 'container', '#attributes' => ['class' => ['mmp-picker__actions']]];
    $element['actions']['open'] = [
      '#type' => 'button',
      '#value' => $media ? static::words($element)['replace'] : static::words($element)['choose'],
      '#name' => $key . '-open',
      '#attributes' => [
        'class' => ['mmp-picker__open', 'usa-button', 'usa-button--secondary'],
        'data-mmp-picker-open' => $key,
        // The dialog moves focus into itself.
        'data-disable-refocus' => 'true',
      ],
      '#mmp_state' => $offered ? MediaLibraryState::create(self::OPENER, $offered, $offered[0], 1, ['widget' => $key]) : NULL,
      '#ajax' => [
        'callback' => [static::class, 'openLibrary'],
        'progress' => ['type' => 'throbber', 'message' => new TranslatableMarkup('Opening the Media Library')],
      ],
      '#limit_validation_errors' => [],
      '#mmp_picker_depth' => 2,
    ];
    if ($media) {
      $element['actions']['remove'] = [
        '#type' => 'submit',
        '#value' => static::words($element)['remove'],
        '#name' => $key . '-remove',
        '#attributes' => ['class' => ['mmp-picker__remove', 'usa-button', 'usa-button--outline']],
        '#submit' => [[static::class, 'removeSubmit']],
        '#ajax' => [
          'callback' => [static::class, 'ajaxRefresh'],
          'progress' => ['type' => 'throbber', 'message' => static::words($element)['removing']],
        ],
        '#limit_validation_errors' => $limit,
        '#mmp_picker_depth' => 2,
      ];
    }
    if ($media && is_string($element['#mmp_extra'] ?? NULL) && is_callable($element['#mmp_extra'])) {
      $element['extra'] = call_user_func($element['#mmp_extra'], $media, $element, $form_state, $key);
    }
    // Pressed by the opener after a pick (hidden; Layout Builder needs
    // JavaScript, so there is no no-JS path to keep).
    $element['update'] = [
      '#type' => 'submit',
      '#value' => static::words($element)['update'],
      '#name' => $key . '-update',
      '#attributes' => [
        'class' => ['js-hide', 'mmp-picker__update'],
        'data-mmp-picker-update' => $key,
        'tabindex' => '-1',
        // ajaxRefresh() moves focus to the Choose/Replace button.
        'data-disable-refocus' => 'true',
      ],
      '#submit' => [[static::class, 'rebuildSubmit']],
      '#ajax' => [
        'callback' => [static::class, 'ajaxRefresh'],
        'progress' => ['type' => 'throbber', 'message' => static::words($element)['adding']],
      ],
      '#limit_validation_errors' => $limit,
      '#mmp_picker_depth' => 1,
    ];
    return $element;
  }

  /**
   * Button and status wording for the picker's kind.
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup[]
   *   Keyed by use.
   */
  public static function words(array $element, string $label = ''): array {
    if (($element['#media_kind'] ?? 'image') === 'document') {
      return [
        'choose' => new TranslatableMarkup('Choose document'),
        'replace' => new TranslatableMarkup('Replace document'),
        'remove' => new TranslatableMarkup('Remove document'),
        'none' => new TranslatableMarkup('No document selected yet.'),
        'selected' => new TranslatableMarkup('Selected document: %label.', ['%label' => $label]),
        'wrong_type' => new TranslatableMarkup('%label was not added: it is not a document.', ['%label' => $label]),
        'removing' => new TranslatableMarkup('Removing the document'),
        'adding' => new TranslatableMarkup('Adding the selected document'),
        'update' => new TranslatableMarkup('Update the selected document'),
      ];
    }
    return [
      'choose' => new TranslatableMarkup('Choose image'),
      'replace' => new TranslatableMarkup('Replace image'),
      'remove' => new TranslatableMarkup('Remove image'),
      'none' => new TranslatableMarkup('No image selected yet.'),
      'selected' => new TranslatableMarkup('Selected image: %label.', ['%label' => $label]),
      'wrong_type' => new TranslatableMarkup('%label was not added: it is not an image.', ['%label' => $label]),
      'removing' => new TranslatableMarkup('Removing the image'),
      'adding' => new TranslatableMarkup('Adding the selected image'),
      'update' => new TranslatableMarkup('Update the selected image'),
    ];
  }

  /**
   * The picker for a spec-builder "media" field.
   *
   * @param array $def
   *   The field definition from the component spec.
   * @param string[] $bundles
   *   Allowed media types.
   * @param int|string|null $id
   *   The saved media ID.
   * @param string $kind
   *   Either image or document, which changes the button labels.
   * @param bool $dam_default
   *   1.5.7: the DAM image picker (see '#dam_default').
   */
  public static function specElement(array $def, array $bundles, int|string|null $id, string $kind = 'image', bool $dam_default = FALSE): array {
    $help = !empty($def['description']) ? (string) new TranslatableMarkup($def['description']) : '';
    $dam_default = $dam_default && $kind === 'image';
    $how = $kind === 'document'
      ? new TranslatableMarkup('Use "Choose document" to pick a file in the Media Library. Picking another one replaces it.')
      : static::chooseHelp($bundles, $dam_default);
    return [
      '#type' => 'meck_media_picker',
      '#title' => new TranslatableMarkup($def['title'] ?? ($kind === 'document' ? 'Document' : 'Image')),
      '#description' => trim($help . ' ' . $how),
      '#required' => !empty($def['required']),
      '#allowed_bundles' => array_values($bundles),
      '#media_kind' => $kind,
      '#default_value' => $id,
      '#meck_media_picker' => TRUE,
      '#dam_default' => $dam_default,
    ];
  }

  /**
   * Turns an image picker element into the DAM image picker (1.5.7).
   *
   * One line in a component: $form['image'] = MediaPicker::damImage([...]).
   */
  public static function damImage(array $element): array {
    $element['#dam_default'] = TRUE;
    return $element;
  }

  /**
   * The media types the dialog offers (1.5.7).
   *
   * With $dam_default: the Acquia DAM image types among $bundles (in their
   * order), when there are any; otherwise all of $bundles unchanged (a site
   * without Acquia DAM keeps its upload tab).
   *
   * @param string[] $bundles
   *   The allowed media type IDs.
   * @param bool $dam_default
   *   Whether the DAM image picker is on.
   *
   * @return string[]
   *   Media type IDs; the first one is the tab the dialog opens on.
   */
  public static function dialogBundles(array $bundles, bool $dam_default): array {
    $bundles = array_values(array_map('strval', $bundles));
    if (!$dam_default) {
      return $bundles;
    }
    $dam = static::damBundles($bundles);
    return $dam ?: $bundles;
  }

  /**
   * The Acquia DAM media types among $bundles, in their order (1.5.7).
   *
   * The same rule as AltText::isDam(), for a media type: an Acquia DAM
   * media source, or a type with the DAM description or DAM Alt Text field.
   *
   * @param string[] $bundles
   *   Media type IDs.
   *
   * @return string[]
   *   The DAM ones.
   */
  public static function damBundles(array $bundles): array {
    $etm = \Drupal::entityTypeManager();
    if (!$etm->hasDefinition('media_type')) {
      return [];
    }
    $types = $etm->getStorage('media_type')->loadMultiple($bundles);
    $out = [];
    foreach ($bundles as $bundle) {
      $type = $types[$bundle] ?? NULL;
      if ($type instanceof MediaTypeInterface && static::isDamType($type)) {
        $out[] = (string) $bundle;
      }
    }
    return $out;
  }

  /**
   * Whether a media type holds Acquia DAM assets (1.5.7).
   */
  public static function isDamType(MediaTypeInterface $type): bool {
    try {
      $plugin = (string) $type->getSource()->getPluginId();
    }
    catch (\Throwable) {
      $plugin = '';
    }
    if (str_starts_with($plugin, 'acquia_dam') || str_starts_with($plugin, 'acquiadam') || str_starts_with($plugin, 'media_acquiadam')) {
      return TRUE;
    }
    $fields = \Drupal::service('entity_field.manager')->getFieldDefinitions('media', (string) $type->id());
    return isset($fields[AltText::DESCRIPTION_FIELD]) || isset($fields['acquia_dam_alt_text']);
  }

  /**
   * The "how to pick" help sentence for an image picker (1.5.7).
   *
   * @param string[] $bundles
   *   The allowed media type IDs.
   * @param bool $dam_default
   *   Whether the DAM image picker is on.
   */
  public static function chooseHelp(array $bundles, bool $dam_default): TranslatableMarkup {
    if ($dam_default && static::damBundles($bundles)) {
      return new TranslatableMarkup('Use "Choose image" to pick an Acquia DAM (Widen) image in the Media Library. Picking another one replaces it.');
    }
    return new TranslatableMarkup('Use "Choose image" to pick an image in the Media Library (Acquia DAM / Widen images, or the site\'s Image media). Picking another one replaces it.');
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
      '#attributes' => ['src' => $src, 'alt' => '', 'class' => ['mmp-picker__thumb'], 'loading' => 'lazy'],
    ];
  }

  /**
   * Opens the Media Library dialog.
   */
  public static function openLibrary(array &$form, FormStateInterface $form_state): AjaxResponse {
    $trigger = $form_state->getTriggeringElement();
    $response = new AjaxResponse();
    if (!($trigger['#mmp_state'] ?? NULL) instanceof MediaLibraryState) {
      return $response->addCommand(new AnnounceCommand((string) new TranslatableMarkup('No media type for this picker is available.')));
    }
    $ui = \Drupal::service('media_library.ui_builder')->buildUi($trigger['#mmp_state']);
    $options = MediaLibraryUiBuilder::dialogOptions();
    return $response->addCommand(new OpenModalDialogCommand($options['title'], $ui, $options));
  }

  /**
   * Rebuilds the form with the picked image.
   */
  public static function rebuildSubmit(array &$form, FormStateInterface $form_state): void {
    static::changed($form, $form_state, 'pick');
    $form_state->setRebuild();
  }

  /**
   * Calls the element's #mmp_changed callback (1.5.11).
   */
  protected static function changed(array $form, FormStateInterface $form_state, string $event): void {
    $trigger = $form_state->getTriggeringElement();
    $depth = (int) ($trigger['#mmp_picker_depth'] ?? 0);
    if ($depth < 1 || empty($trigger['#array_parents'])) {
      return;
    }
    $element = NestedArray::getValue($form, array_slice($trigger['#array_parents'], 0, -1 * $depth));
    $callback = $element['#mmp_changed'] ?? NULL;
    if (is_string($callback) && is_callable($callback)) {
      call_user_func($callback, $form_state, (array) $element['#parents'], $event);
    }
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
    static::changed($form, $form_state, 'remove');
    $form_state->setRebuild();
  }

  /**
   * Replaces the picker, announces the result and focuses its main button.
   */
  public static function ajaxRefresh(array &$form, FormStateInterface $form_state): AjaxResponse {
    $trigger = $form_state->getTriggeringElement();
    $element = NestedArray::getValue($form, array_slice($trigger['#array_parents'], 0, -1 * (int) $trigger['#mmp_picker_depth']));
    $response = new AjaxResponse();
    if (!is_array($element) || empty($element['#mmp_wrapper'])) {
      return $response;
    }
    $key = (string) $element['actions']['open']['#attributes']['data-mmp-picker-open'];
    $response
      ->addCommand(new ReplaceCommand('#' . $element['#mmp_wrapper'], $element))
      ->addCommand(new InvokeCommand('[data-mmp-picker-open="' . $key . '"]', 'trigger', ['focus']));
    $announce = (string) ($element['#mmp_status'] ?? '');
    if (($element['#media_kind'] ?? 'image') !== 'document') {
      // 1.5.6: the alt-text radios are outside the replaced picker, so tell
      // them about the picked image (a DAM image: its DAM description only).
      $media = AltText::loadMedia((string) ($element['target_id']['#value'] ?? ''));
      $alt = AltText::mediaAlt($media);
      $options = AltText::options($alt, [AltText::MEDIA], $media !== NULL);
      $response->addCommand(new AltPickedCommand('#' . $element['#mmp_wrapper'], $alt, (string) $options[AltText::MEDIA], $media !== NULL));
      if ($media !== NULL) {
        $announce = trim($announce . ' ' . ($alt !== ''
          ? new TranslatableMarkup('Alt text from the image: @alt', ['@alt' => $alt])
          : new TranslatableMarkup('This image has no alt text of its own.')));
      }
    }
    return $response->addCommand(new AnnounceCommand($announce));
  }

}
