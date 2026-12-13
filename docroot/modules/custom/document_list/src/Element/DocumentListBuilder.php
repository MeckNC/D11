<?php

declare(strict_types=1);

namespace Drupal\document_list\Element;

use Drupal\meck_dam_collections\CollectionValue;
use Drupal\Component\Utility\Html;
use Drupal\Component\Utility\NestedArray;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\AnnounceCommand;
use Drupal\Core\Ajax\FocusFirstCommand;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_component_base\LinkField;
use Drupal\meck_component_base\ApDate;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\Element\MediaPicker;
use Drupal\Core\Render\Attribute\FormElement;
use Drupal\Core\Render\Element\FormElementBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\document_list\FormattedText;
use Drupal\document_list\DocumentListData;
use Drupal\document_list\DocumentListSpec;
use Drupal\filter\Entity\FilterFormat;

/**
 * Editor form for one Document list block.
 *
 * Built from DocumentListSpec::definition(). Every control is a real, labelled
 * form element. "Add", "Remove N" and "Move N up/down" are ordinary submit
 * buttons (they work without JavaScript) enhanced with AJAX. After an AJAX
 * change, focus moves to a sensible control and the change is announced.
 */
#[FormElement('document_list_builder')]
class DocumentListBuilder extends FormElementBase {

  /**
   * {@inheritdoc}
   */
  public function getInfo() {
    return [
      '#input' => TRUE,
      '#tree' => TRUE,
      '#default_value' => [],
      '#process' => [
        [static::class, 'processBuilder'],
      ],
      '#element_validate' => [
        [static::class, 'validateBuilder'],
      ],
      '#attached' => [
        'library' => ['document_list/builder'],
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public static function valueCallback(&$element, $input, FormStateInterface $form_state) {
    if ($input === FALSE) {
      return $element['#default_value'] ?? [];
    }
    return is_array($input) ? $input : [];
  }

  /**
   * Returns the form state storage key for one builder instance.
   *
   * @return string[]
   *   The key.
   */
  protected static function storageKey(array $parents): array {
    return ['document_list', implode('][', $parents)];
  }

  /**
   * Builds the child elements.
   */
  public static function processBuilder(array &$element, FormStateInterface $form_state, array &$complete_form): array {
    $spec = DocumentListSpec::definition();
    $key = static::storageKey($element['#parents']);
    $state = $form_state->get($key);
    if (!is_array($state) || !isset($state['section'])) {
      $default = $element['#default_value'] ?? [];
      $state = [
        'section' => DocumentListData::normalize(DocumentListData::withListDefaults(is_array($default) && $default ? $default : DocumentListData::defaults()), TRUE),
        'message' => '',
        'focus' => '',
      ];
      $form_state->set($key, $state);
    }
    $section = $state['section'];
    $element['#mk_message'] = (string) ($state['message'] ?? '');
    $element['#mk_focus'] = (string) ($state['focus'] ?? '');
    if ($element['#mk_message'] !== '' || $element['#mk_focus'] !== '') {
      $form_state->set($key, ['message' => '', 'focus' => ''] + $state);
    }
    $wrapper_id = 'docl-builder-' . substr(hash('sha256', implode('-', $element['#array_parents'])), 0, 12);
    $name = 'docl_' . substr(hash('sha256', implode('-', $element['#parents'])), 0, 8);
    $element['#mk_wrapper_id'] = $wrapper_id;
    $element['#prefix'] = '<div id="' . $wrapper_id . '" class="mk-builder docl-builder">';
    $element['#suffix'] = '</div>';

    $button = static function (string $list, string $op, int $index, TranslatableMarkup $label, string $focus, array $classes = [], ?TranslatableMarkup $aria = NULL) use ($element, $wrapper_id, $name): array {
      $b = [
        '#type' => 'submit',
        '#value' => $label,
        '#name' => $name . '_' . $list . '_' . $op . '_' . $index,
        '#submit' => [[static::class, 'submitOperation']],
        '#limit_validation_errors' => [$element['#parents']],
        '#ajax' => [
          'callback' => [static::class, 'ajaxRefresh'],
          'wrapper' => $wrapper_id,
          'progress' => ['type' => 'throbber', 'message' => NULL],
        ],
        '#mk_list' => $list,
        '#mk_op' => $op,
        '#mk_index' => $index,
        '#mk_parents' => $element['#parents'],
        '#mk_array_parents' => $element['#array_parents'],
        '#attributes' => [
          'class' => array_merge(['button--small', 'mk-builder__op'], $classes),
          'data-mk-focus' => $focus,
        ],
      ];
      // Visible "Move up"; screen readers also hear which item (the name
      // starts with the visible text, WCAG 2.5.3).
      if ($aria !== NULL) {
        $b['#attributes']['aria-label'] = Html::decodeEntities((string) $aria);
      }
      return $b;
    };

    if ($element['#mk_message'] !== '') {
      $element['status'] = [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#plain_text' => $element['#mk_message'],
        '#attributes' => ['class' => ['mk-builder__status']],
        '#weight' => -1000,
      ];
    }
    if (!empty($spec['help'])) {
      $element['help'] = [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => new TranslatableMarkup($spec['help']),
        '#attributes' => ['class' => ['mk-builder__help']],
        '#weight' => -999,
      ];
    }

    // Section fields, optionally grouped in details elements.
    $weight = -900;
    foreach ($spec['groups'] ?? [] as $group => $info) {
      $element[$group] = [
        '#type' => 'details',
        '#title' => new TranslatableMarkup($info['title']),
        '#open' => !empty($info['open']),
        '#weight' => $info['weight'] ?? 0,
      ];
      if (!empty($info['description'])) {
        $element[$group]['#description'] = new TranslatableMarkup($info['description']);
      }
    }
    foreach ($spec['section'] as $field => $def) {
      $el = static::fieldElement($def, $section[$field] ?? NULL, "section-$field");
      $el['#weight'] = $def['weight'] ?? $weight++;
      // 1.7.0: collection settings show only for "An Acquia DAM collection".
      if (isset($def['source'])) {
        $el['#states'] = ['visible' => [':input[name$="[doc_source]"]' => ['value' => $def['source']]]];
      }
      if (!empty($def['group'])) {
        $element[$def['group']][$field] = $el;
      }
      else {
        $element[$field] = $el;
      }
    }

    // Repeating lists.
    foreach ($spec['lists'] as $list => $info) {
      $items = $section[$list];
      $count = count($items);
      $max = (int) $info['max'];
      $label = (string) $info['label'];
      $fieldset = [
        '#type' => 'fieldset',
        '#title' => new TranslatableMarkup('@plural (@count of up to @max)', [
          '@plural' => new TranslatableMarkup($info['plural']),
          '@count' => $count,
          '@max' => $max,
        ]),
        '#attributes' => ['class' => ['mk-builder__list']],
        '#weight' => $info['weight'] ?? 0,
        // 1.7.0: a collection block has no documents of its own.
        '#states' => ['visible' => [':input[name$="[doc_source]"]' => ['value' => 'manual']]],
      ];
      if (!empty($info['description'])) {
        $fieldset['#description'] = new TranslatableMarkup($info['description']);
      }
      $fieldset['items'] = ['#type' => 'container'];
      $first = array_key_first($info['fields']);
      foreach ($items as $i => $item) {
        $n = $i + 1;
        $summary = [];
        foreach ($info['summary'] ?? [$first] as $sf) {
          $v = $item[$sf] ?? '';
          // A date reads as on the page: "Jan. 5, 2027".
          if (($info['fields'][$sf]['type'] ?? '') === 'date' && is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
            $v = ApDate::date($v);
          }
          if (is_string($v) && trim($v) !== '') {
            $summary[] = mb_strimwidth(trim($v), 0, 60, '…');
          }
        }
        $box = [
          '#type' => 'details',
          '#title' => static::itemTitle($label, $n, $summary, (string) ($info['summary_join'] ?? ' – ')),
          // Collapsed, except a new or empty item, the item the last add,
          // move or remove action points to, and one with an error.
          '#open' => static::itemOpen($list, $i, $item, (string) ($element['#mk_focus'] ?? '')),
          '#attributes' => ['class' => ['mk-builder__item']],
        ];
        // The item name for the Move and Remove buttons' accessible names.
        $item_name = $summary ? $summary[0] : (string) new TranslatableMarkup('@label @n', [
          '@label' => new TranslatableMarkup($label),
          '@n' => $n,
        ]);
        $aria_args = ['@label' => mb_strtolower($label), '@n' => $n, '@name' => $item_name];
        foreach ($info['fields'] as $field => $def) {
          $box[$field] = static::fieldElement($def, $item[$field] ?? NULL, $field === $first ? "$list-first-$i" : '');
        }
        // 1.4.0: show the Document picker for a file and the Web page fields
        // for a web page (all fields show without JavaScript).
        if (isset($box['kind'], $box['page'])) {
          $kparents = array_merge($element['#parents'], [$list, 'items', $i, 'kind']);
          $kname = array_shift($kparents) . ($kparents ? '[' . implode('][', $kparents) . ']' : '');
          $sel = ':input[name="' . $kname . '"]';
          foreach (['document' => 'file', 'page' => 'page', 'page_date' => 'page'] as $f => $kind) {
            if (isset($box[$f])) {
              $box[$f]['#states'] = ['visible' => [$sel => ['value' => $kind]]];
            }
          }
        }
        // 1.3.0: picking a document fills in an empty Title next to it.
        if (($box['document']['#type'] ?? '') === 'document_list_media_picker' && ($box['title']['#type'] ?? '') === 'textfield') {
          $target = Html::cleanCssIdentifier("docl-title-$list-$i");
          $box['document']['#docl_title_target'] = $target;
          $box['title']['#attributes']['data-docl-title'] = $target;
        }
        $box['ops'] = [
          '#type' => 'container',
          '#attributes' => ['class' => ['mk-builder__ops']],
        ];
        $args = ['@label' => mb_strtolower($label), '@n' => $n];
        if ($i > 0) {
          $box['ops']['up'] = $button($list, 'up', $i, new TranslatableMarkup('Move up'), "$list-up-$i", [], new TranslatableMarkup('Move up: @label @n, @name', $aria_args));
        }
        if ($i < $count - 1) {
          $box['ops']['down'] = $button($list, 'down', $i, new TranslatableMarkup('Move down'), "$list-down-$i", [], new TranslatableMarkup('Move down: @label @n, @name', $aria_args));
        }
        if ($count > (int) ($info['min'] ?? 1)) {
          $box['ops']['remove'] = $button($list, 'remove', $i, new TranslatableMarkup('Remove'), "$list-remove-$i", ['mk-builder__op--remove'], new TranslatableMarkup('Remove: @label @n, @name', $aria_args));
        }
        $fieldset['items'][$i] = $box;
      }
      if ($count < $max) {
        $fieldset['add'] = $button($list, 'add', 0, new TranslatableMarkup('Add another @label', ['@label' => mb_strtolower($label)]), "$list-add", ['mk-builder__op--add']);
      }
      else {
        $fieldset['full'] = [
          '#type' => 'html_tag',
          '#tag' => 'p',
          '#value' => new TranslatableMarkup('This block has the maximum of @max. Use a second block for more.', ['@max' => $max]),
          '#attributes' => ['class' => ['mk-builder__help'], 'tabindex' => '-1', 'data-mk-focus' => "$list-add"],
        ];
      }
      if (!empty($info['group'])) {
        $element[$info['group']][$list] = $fieldset;
      }
      else {
        $element[$list] = $fieldset;
      }
    }
    DocumentListSpec::alterElement($element, $section);
    return $element;
  }

  /**
   * After-build: marks the formatted text textarea as required for AT.
   */
  public static function formattedRequired(array $element): array {
    if (isset($element['value'])) {
      $element['value']['#attributes']['aria-required'] = 'true';
    }
    return $element;
  }

  /**
   * Title of one repeating item: "1. Name – Jan. 5, 2027".
   *
   * While the item is empty: "Label 1".
   */
  protected static function itemTitle(string $label, int $n, array $summary, string $join): TranslatableMarkup {
    if ($summary) {
      return new TranslatableMarkup('@n. @summary', ['@n' => $n, '@summary' => implode($join, $summary)]);
    }
    return new TranslatableMarkup('@label @n', [
      '@label' => new TranslatableMarkup($label !== '' ? $label : 'Item'),
      '@n' => $n,
    ]);
  }

  /**
   * Whether one repeating item starts open.
   *
   * Open when it is empty (new), or when the last add, move or remove
   * button put focus on it, so focus never lands in a closed item.
   */
  protected static function itemOpen(string $list, int $i, array $item, string $focus): bool {
    if (DocumentListData::isEmptyItem($list, $item)) {
      return TRUE;
    }
    if ($focus !== '' && preg_match('/^' . preg_quote($list, '/') . '-(?:first|up|down|remove)-(\d+)$/', $focus, $m)) {
      return (int) $m[1] === $i;
    }
    return FALSE;
  }

  /**
   * Opens the groups and items that hold validation errors.
   *
   * @param array $element
   *   The builder element.
   * @param string[] $paths
   *   Error paths: section.FIELD, lists.LIST or lists.LIST.INDEX.FIELD.
   */
  protected static function revealErrors(array &$element, array $paths): void {
    $spec = DocumentListSpec::definition();
    foreach ($paths as $path) {
      $parts = explode('.', (string) $path);
      if ($parts[0] === 'section' && isset($parts[1])) {
        $group = $spec['section'][$parts[1]]['group'] ?? NULL;
        if ($group !== NULL && isset($element[$group])) {
          $element[$group]['#open'] = TRUE;
        }
      }
      elseif ($parts[0] === 'lists' && isset($parts[1], $parts[2]) && is_numeric($parts[2])) {
        $group = $spec['lists'][$parts[1]]['group'] ?? NULL;
        if ($group !== NULL && isset($element[$group])) {
          $element[$group]['#open'] = TRUE;
          $items = &$element[$group][$parts[1]]['items'];
        }
        else {
          $items = &$element[$parts[1]]['items'];
        }
        if (isset($items[(int) $parts[2]])) {
          $items[(int) $parts[2]]['#open'] = TRUE;
        }
        unset($items);
      }
    }
  }

  /**
   * After-build: the "About text formats" help link opens in a new tab.
   *
   * It leaves the Layout Builder form, which would lose unsaved changes.
   */
  public static function formatHelpNewTab(array $element): array {
    if (isset($element['format']['help']['about'])) {
      $about = &$element['format']['help']['about'];
      $about['#attributes']['target'] = '_blank';
      $about['#attributes']['rel'] = 'noopener';
      $about['#title'] = new TranslatableMarkup('@title (opens in a new tab)', ['@title' => $about['#title'] ?? new TranslatableMarkup('About text formats')]);
    }
    return $element;
  }

  /**
   * Builds one form element from a field definition.
   */
  public static function fieldElement(array $def, mixed $value, string $focus = ''): array {
    $title = new TranslatableMarkup($def['title']);
    $el = [
      '#title' => $title,
      '#description' => !empty($def['description']) ? new TranslatableMarkup($def['description']) : NULL,
    ];
    $required = !empty($def['required']);
    if ($required) {
      // Required only when the item is used: marked, checked in validation.
      $el['#label_attributes'] = ['class' => ['js-form-required', 'form-required']];
      $el['#attributes']['aria-required'] = 'true';
    }
    if ($focus !== '') {
      $el['#attributes']['data-mk-focus'] = $focus;
    }
    switch ($def['type']) {
      case 'textarea':
        $el += ['#type' => 'textarea', '#rows' => $def['rows'] ?? 3, '#default_value' => (string) $value];
        break;

      case 'formatted':
        $value = is_array($value) ? $value : ['value' => '', 'format' => NULL];
        // A saved format that no longer exists or is disabled gives NULL, so
        // Drupal selects the editor's first allowed format.
        $el += [
          '#type' => 'text_format',
          '#rows' => $def['rows'] ?? 4,
          '#default_value' => (string) ($value['value'] ?? ''),
          '#format' => FormattedText::formFormat($value['format'] ?? NULL),
        ];
        // Only a field that lists formats in the spec is limited to them.
        $formats = (array) ($def['formats'] ?? []);
        $formats = array_values(array_filter($formats, fn ($f) => FilterFormat::load($f) !== NULL));
        if ($formats) {
          $el['#allowed_formats'] = $formats;
        }
        // The text_format wrapper div also gets #attributes, where
        // aria-required is not allowed. Put it on the textarea only.
        unset($el['#attributes']['aria-required']);
        if ($required) {
          $el['#after_build'][] = [static::class, 'formattedRequired'];
        }
        $el['#after_build'][] = [static::class, 'formatHelpNewTab'];
        break;

      case 'select':
        // 1.4.2: color fields use the MeckNC Colors swatch picker (it falls
        // back to this select when meck_colors is not enabled).
        if (!empty($def['color_role']) && ($picker = ComponentColors::specElement($def, $value))) {
          $attributes = $el['#attributes'] ?? [];
          unset($el['#label_attributes'], $el['#attributes']);
          $el = $picker + $el;
          $el['#attributes'] = array_merge_recursive($picker['#attributes'] ?? [], $attributes);
          break;
        }
        $options = [];
        foreach ($def['options'] as $k => $v) {
          $options[$k] = new TranslatableMarkup($v);
        }
        $el += [
          '#type' => ($def['widget'] ?? '') === 'radios' ? 'radios' : 'select',
          '#options' => $options,
          '#default_value' => (string) ($value ?? $def['default'] ?? array_key_first($options)),
        ];
        unset($el['#label_attributes']['class']);
        break;

      case 'checkbox':
        $el += ['#type' => 'checkbox', '#default_value' => (bool) $value];
        break;

      case 'date':
        $el += ['#type' => 'date', '#default_value' => (string) $value];
        break;

      case 'number':
        $el += [
          '#type' => 'number',
          '#min' => $def['min'] ?? 0,
          '#max' => $def['max'] ?? 9999,
          '#step' => 1,
          '#default_value' => $value === '' || $value === NULL ? '' : (int) $value,
        ];
        break;

      case 'page':
        // 1.4.0: a page on this site (node autocomplete, like the core Link
        // field) or a web address. Saved as "entity:node/ID" or the URL.
        $shown = (string) $value;
        if (preg_match('#^entity:node/(\d+)$#', $shown, $m)) {
          $node = \Drupal::entityTypeManager()->getStorage('node')->load($m[1]);
          $shown = $node ? $node->label() . ' (' . $m[1] . ')' : '';
        }
        $el += [
          '#type' => 'entity_autocomplete',
          '#target_type' => 'node',
          '#process_default_value' => FALSE,
          '#default_value' => $shown,
          '#maxlength' => $def['maxlength'] ?? 2048,
          // Web addresses are allowed too: checked in DocumentListSpec.
          '#element_validate' => [[static::class, 'validatePage']],
          '#attributes' => ($el['#attributes'] ?? []) + ['data-autocomplete-first-character-blacklist' => '/#?', 'spellcheck' => 'false'],
        ];
        break;

      // 1.7.0: an Acquia DAM collection picker (meck_dam_collections).
      case 'dam_collection':
        if (class_exists(CollectionValue::class) && \Drupal::moduleHandler()->moduleExists('meck_dam_collections')) {
          $el = CollectionValue::element($el, (string) $value);
        }
        else {
          $el += [
            '#type' => 'item',
            '#markup' => new TranslatableMarkup('DAM collections need the Meck DAM Collections module, which is not turned on for this site.'),
          ];
        }
        break;

      case 'media':
        $media_element = static::mediaElement($def, (string) $value);
        if (!empty($media_element['#docl_picker'])) {
          // A fieldset: its own legend, description and required marker.
          if ($focus !== '') {
            $media_element['#attributes']['data-mk-focus'] = $focus;
          }
          $el = $media_element;
          break;
        }
        // The autocomplete fallback: its description carries the editor note.
        $el = $media_element + $el;
        break;

      default:
        $el += [
          '#type' => 'textfield',
          '#default_value' => (string) $value,
          '#maxlength' => $def['maxlength'] ?? 255,
        ];
        if (!empty($def['size'])) {
          $el['#size'] = $def['size'];
        }
        if (in_array($def['type'], ['url', 'email', 'tel'], TRUE)) {
          $el['#attributes']['inputmode'] = $def['type'] === 'tel' ? 'tel' : ($def['type'] === 'email' ? 'email' : 'url');
          $el['#attributes']['spellcheck'] = 'false';
        }
        if ($def['type'] === 'url') {
          // Shared link field: a page autocomplete that also takes addresses.
          unset($el['#attributes']['inputmode']);
          $el = LinkField::element($el, (string) $value);
        }
    }
    return $el;
  }

  /**
   * Element validate for a web page field (1.4.0): no entity check here.
   *
   * The value may be a node picked from the suggestions or a web address;
   * DocumentListData::pageValue() and DocumentListSpec::validate() handle
   * both when the block is saved.
   */
  public static function validatePage(array &$element, FormStateInterface $form_state, array &$complete_form): void {
  }

  /**
   * A single-document picker.
   *
   * The Media Library dialog (core media_library) with the site's document
   * media types, detected at runtime. A media name autocomplete with an editor
   * note only when Media Library is not enabled or no document type exists.
   */
  protected static function mediaElement(array $def, string $uuid): array {
    $bundles = DocumentListData::documentMediaTypes();
    $id = $uuid !== '' ? DocumentListData::mediaIdFromUuid($uuid) : NULL;
    $title = !empty($def['title']) ? new TranslatableMarkup($def['title']) : new TranslatableMarkup('Document');
    $help = !empty($def['description']) ? (string) new TranslatableMarkup($def['description']) : '';
    if ($bundles && DocumentListMediaPicker::available()) {
      // 1.5.3: the DAM document picker. Where the dialog offers Acquia DAM
      // documents only, the help says so; otherwise it is unchanged.
      $how = MediaPicker::damBundles($bundles)
        ? new TranslatableMarkup('@d Use "Choose document" to pick an Acquia DAM (Widen) document in the Media Library. The file type, size and Updated date are read from the file or from Acquia DAM, so you do not type them. An empty Title is filled in from the document\'s name. Picking another document replaces this one.', ['@d' => $help])
        : new TranslatableMarkup('@d Use "Choose document" to pick a document in the Media Library (Acquia DAM / Widen documents and PDFs, or the site\'s Document media). The file type, size and Updated date are read from the file or from Acquia DAM, so you do not type them. An empty Title is filled in from the document\'s name. Picking another document replaces this one.', ['@d' => $help]);
      return [
        '#type' => 'document_list_media_picker',
        '#title' => $title,
        '#description' => $how,
        '#required' => !empty($def['required']),
        '#allowed_bundles' => $bundles,
        '#default_value' => $id,
        '#docl_picker' => TRUE,
        // 1.5.3: open on the Acquia DAM document tab.
        '#dam_default' => TRUE,
      ];
    }
    $note = $bundles
      ? new TranslatableMarkup('Editor note: the Media Library module is not enabled on this site, so the document picker cannot open. Type the media name instead, or ask a site builder to enable Media Library.')
      : new TranslatableMarkup('Editor note: this site has no document media type (a media type with a File source, or an Acquia DAM PDF, office document, spreadsheet, presentation or generic file source), so the Media Library picker cannot be offered. Type the media name instead, and ask a site builder to add a document media type.');
    $media = $id !== NULL ? \Drupal::entityTypeManager()->getStorage('media')->load($id) : NULL;
    $element = [
      '#type' => 'entity_autocomplete',
      '#title' => $title,
      '#target_type' => 'media',
      '#selection_handler' => 'default:media',
      '#default_value' => $media,
      '#description' => new TranslatableMarkup('@d @note', ['@d' => $help, '@note' => $note]),
    ];
    if ($bundles) {
      $element['#selection_settings'] = ['target_bundles' => array_combine($bundles, $bundles)];
    }
    return $element;
  }

  /**
   * Validates and normalizes the builder value.
   */
  public static function validateBuilder(array &$element, FormStateInterface $form_state, array &$complete_form): void {
    $spec = DocumentListSpec::definition();
    $raw = DocumentListData::flatten((array) $form_state->getValue($element['#parents']));
    $trigger = $form_state->getTriggeringElement();
    // The builder's own buttons and the document picker's buttons refresh the
    // form; validate only when the block is submitted.
    if (isset($trigger['#mk_op']) || isset($trigger['#docl_picker_depth'])) {
      $form_state->setValueForElement($element, DocumentListData::normalize($raw, TRUE));
      return;
    }
    // A full submit (Update): the last Add, Move or Remove status message
    // came from the cached form state; do not show or announce it again.
    unset($element['status']);
    $key = static::storageKey($element['#parents']);
    $state = $form_state->get($key);
    if (is_array($state)) {
      $form_state->set($key, ['message' => '', 'focus' => ''] + $state);
    }
    $section = DocumentListData::normalize($raw, TRUE);
    $find = static function (string $path) use (&$element, $spec): ?array {
      $parts = explode('.', $path);
      if ($parts[0] === 'section') {
        $group = $spec['section'][$parts[1]]['group'] ?? NULL;
        $el = $group ? ($element[$group][$parts[1]] ?? NULL) : ($element[$parts[1]] ?? NULL);
      }
      else {
        [, $list, $i, $field] = $parts + [NULL, NULL, NULL, NULL];
        $group = $spec['lists'][$list]['group'] ?? NULL;
        $box = $group ? ($element[$group][$list] ?? NULL) : ($element[$list] ?? NULL);
        $el = $box['items'][$i][$field] ?? NULL;
        if ($el === NULL && $field === NULL) {
          $el = $box;
        }
      }
      return is_array($el) ? $el : NULL;
    };
    $errors = DocumentListData::validate($section, !empty($element['#required']));
    static::revealErrors($element, array_keys($errors));
    foreach ($errors as $path => $message) {
      $target = $find($path) ?? $element;
      if (($target['#type'] ?? '') === 'text_format' && isset($target['value'])) {
        $target = $target['value'];
      }
      $form_state->setError($target, $message);
    }
    $form_state->setValueForElement($element, DocumentListData::normalize($raw));
  }

  /**
   * Submit handler for the add, remove and move buttons.
   */
  public static function submitOperation(array &$form, FormStateInterface $form_state): void {
    $spec = DocumentListSpec::definition();
    $trigger = $form_state->getTriggeringElement();
    $parents = $trigger['#mk_parents'];
    $key = static::storageKey($parents);
    $section = $form_state->getValue($parents);
    if (!is_array($section)) {
      $section = $form_state->get($key)['section'] ?? DocumentListData::defaults();
    }
    $section = DocumentListData::normalize($section, TRUE);
    $list = (string) $trigger['#mk_list'];
    $info = $spec['lists'][$list];
    $label = (string) new TranslatableMarkup($info['label']);
    $items = $section[$list];
    $count = count($items);
    $i = (int) $trigger['#mk_index'];
    $message = '';
    $focus = '';
    switch ($trigger['#mk_op']) {
      case 'add':
        if ($count < (int) $info['max']) {
          $items[] = DocumentListData::emptyItem($list);
          $message = new TranslatableMarkup('@label @n added.', ['@label' => $label, '@n' => count($items)]);
          $focus = "$list-first-" . (count($items) - 1);
        }
        break;

      case 'remove':
        if (isset($items[$i])) {
          array_splice($items, $i, 1);
          $message = new TranslatableMarkup('@label @n removed. @count left.', [
            '@label' => $label,
            '@n' => $i + 1,
            '@count' => count($items),
          ]);
          $focus = $items ? "$list-first-" . min($i, count($items) - 1) : "$list-add";
        }
        break;

      case 'up':
      case 'down':
        $to = $trigger['#mk_op'] === 'up' ? $i - 1 : $i + 1;
        if ($to >= 0 && $to < $count) {
          [$items[$i], $items[$to]] = [$items[$to], $items[$i]];
          $message = new TranslatableMarkup('@label @from moved to position @to.', [
            '@label' => $label,
            '@from' => $i + 1,
            '@to' => $to + 1,
          ]);
          $op = $trigger['#mk_op'];
          $edge = $op === 'up' ? $to === 0 : $to === $count - 1;
          $focus = $edge ? "$list-" . ($op === 'up' ? 'down' : 'up') . "-$to" : "$list-$op-$to";
        }
        break;
    }
    $section[$list] = $items;
    $form_state->set($key, [
      'section' => $section,
      'message' => (string) $message,
      'focus' => $focus,
    ]);
    // Clear the submitted input so the rebuilt form shows the new order.
    $input = $form_state->getUserInput();
    NestedArray::unsetValue($input, $parents);
    $form_state->setUserInput($input);
    $form_state->setRebuild();
  }

  /**
   * AJAX callback: re-renders the builder, moves focus, announces the change.
   */
  public static function ajaxRefresh(array &$form, FormStateInterface $form_state): AjaxResponse {
    $trigger = $form_state->getTriggeringElement();
    $element = NestedArray::getValue($form, $trigger['#mk_array_parents']);
    $wrapper = '#' . $element['#mk_wrapper_id'];
    $response = new AjaxResponse();
    $response->addCommand(new ReplaceCommand($wrapper, $element));
    if (!empty($element['#mk_message'])) {
      $response->addCommand(new AnnounceCommand($element['#mk_message']));
    }
    if (!empty($element['#mk_focus'])) {
      $response->addCommand(new FocusFirstCommand($wrapper . ' [data-mk-focus="' . $element['#mk_focus'] . '"]'));
    }
    return $response;
  }

}
