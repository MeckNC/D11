<?php

declare(strict_types=1);

namespace Drupal\responsive_photo_gallery;

use Drupal\Component\Utility\NestedArray;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\AnnounceCommand;
use Drupal\Core\Ajax\InvokeCommand;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Form\SubformStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\media\MediaInterface;
use Drupal\meck_component_base\Element\MediaPicker;
use Drupal\responsive_photo_gallery\Plugin\Block\ResponsivePhotoGalleryBlock;

/**
 * The gallery's images, picked with the shared Meck DAM image picker (1.4.5).
 *
 * One shared picker (meck_component_base MediaPicker, '#type' =>
 * 'meck_media_picker', made the DAM image picker with
 * MediaPicker::damImage()) per photo, as in the other DAM image components.
 * "Choose image" opens the Media Library dialog on the Acquia DAM image tab
 * (DAM only where the site has DAM types; every image type otherwise), and
 * focus goes back to the picker button when the dialog closes
 * (meck_component_base/media_picker).
 *
 * Each photo keeps its alt text, caption and credit fields (the same
 * fields as before, from ResponsivePhotoGalleryBlock::overrideFields()),
 * inside its picker so they refresh with it. The rows are ordered with
 * drag and drop or the "Show row weights" weight fields. "Add another image"
 * adds an empty picker. Saved values are unchanged: media UUIDs in order,
 * one override line per photo (see the block's blockSubmit()).
 *
 * Value: ['items' => [delta => ['image' => ['target_id' => 'media:ID',
 * 'overrides' => [ID => ['alt' => ..., 'caption' => ..., 'credit' =>
 * ...]]], 'weight' => N]]]. Read it with values().
 */
final class SharedPickerList {

  /**
   * The id of the element wrapping the list, replaced by "Add another image".
   */
  public const WRAPPER = 'rpg-mmp-list';

  /**
   * Builds the picker list.
   *
   * @param \Drupal\media\MediaInterface[] $media
   *   The saved photos, in order.
   * @param string[] $bundles
   *   The media types galleries accept.
   * @param array<string, array{alt?: string, caption?: string, credit?: string}> $overrides
   *   Saved overrides keyed by media id.
   * @param array{credit_field?: string} $credit_settings
   *   Settings for the automatic credit (see
   *   ResponsivePhotoGalleryBlock::pickerInfo()).
   * @param mixed $input
   *   The submitted list ($input['media']), on a rebuild; NULL otherwise.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup|string $description
   *   The help text.
   *
   * @return array<string, mixed>
   *   A form element.
   */
  public static function element(array $media, array $bundles, array $overrides, array $credit_settings, mixed $input, TranslatableMarkup|string $description): array {
    // Rows keyed by delta: [media id or '', weight]. On a rebuild (a pick,
    // Remove or "Add another image") the deltas stay as submitted, because
    // each picker reads its own input; only the display order follows the
    // weights.
    $rows = [];
    if (is_array($input) && is_array($input['items'] ?? NULL)) {
      $position = 0;
      foreach ($input['items'] as $delta => $row) {
        if (!is_array($row) || !is_numeric($delta)) {
          continue;
        }
        $rows[(int) $delta] = [
          static::mediaId($row['image']['target_id'] ?? ''),
          is_numeric($row['weight'] ?? NULL) ? (int) $row['weight'] : $position,
          $position++,
        ];
      }
      uasort($rows, fn ($a, $b) => [$a[1], $a[2]] <=> [$b[1], $b[2]]);
    }
    else {
      foreach (array_values($media) as $delta => $item) {
        $rows[$delta] = [(string) $item->id(), $delta, $delta];
      }
    }
    if (!$rows) {
      $rows[0] = ['', 0, 0];
    }
    $ids = array_column($rows, 0);
    $loaded = \Drupal::entityTypeManager()->getStorage('media')->loadMultiple(array_filter($ids));

    $element = [
      '#type' => 'fieldset',
      '#title' => new TranslatableMarkup('Images'),
      '#description' => $description,
      '#required' => TRUE,
      '#tree' => TRUE,
      // Marks the element for the block's validate and submit handlers.
      '#rpg_mmp' => TRUE,
      '#prefix' => '<div id="' . self::WRAPPER . '">',
      '#suffix' => '</div>',
      '#attributes' => ['class' => ['rpg-mmp']],
    ];
    $element['#attached']['library'][] = 'responsive_photo_gallery/block_form';
    $element['#attached']['library'][] = 'responsive_photo_gallery/dam_picker';
    $missing = static::missingAltWarning($ids, $loaded, $overrides, $input);
    if ($missing) {
      $element['rpg_missing_alt'] = $missing;
    }
    $element['items'] = [
      '#type' => 'table',
      '#header' => [
        new TranslatableMarkup('Image'),
        new TranslatableMarkup('Order'),
      ],
      '#tabledrag' => [
        [
          'action' => 'order',
          'relationship' => 'sibling',
          'group' => 'rpg-mmp-weight',
        ],
      ],
      '#attributes' => ['class' => ['dam-picker__table', 'rpg-mmp__table']],
    ];
    $delta_max = max(10, count($rows), ...array_map(fn ($row) => abs($row[1]), array_values($rows)));
    $n = 0;
    foreach ($rows as $delta => [$id, $weight]) {
      $n++;
      $entity = $id !== '' ? ($loaded[$id] ?? NULL) : NULL;
      $row_bundles = array_values($bundles);
      // A saved photo of any media type is still shown and kept (the block's
      // validation reports a type galleries no longer accept, as before).
      if ($entity instanceof MediaInterface && !in_array($entity->bundle(), $row_bundles, TRUE)) {
        $row_bundles[] = $entity->bundle();
      }
      $element['items'][$delta] = [
        '#attributes' => ['class' => ['draggable']],
        '#weight' => $weight,
        'image' => MediaPicker::damImage([
          '#type' => 'meck_media_picker',
          '#title' => new TranslatableMarkup('Image @n', ['@n' => $n]),
          '#description' => MediaPicker::chooseHelp($bundles, TRUE),
          '#allowed_bundles' => $row_bundles,
          '#default_value' => $entity instanceof MediaInterface ? (int) $entity->id() : NULL,
          // The shared picker first, then this photo's alt, caption and
          // credit fields inside it, so a pick refreshes them too.
          '#process' => [
            [MediaPicker::class, 'processPicker'],
            [self::class, 'processRow'],
          ],
          '#rpg_overrides' => $overrides,
          '#rpg_credit_settings' => $credit_settings,
        ]),
        'weight' => [
          '#type' => 'weight',
          '#title' => new TranslatableMarkup('Order of image @n', ['@n' => $n]),
          '#title_display' => 'invisible',
          '#default_value' => $weight,
          '#delta' => $delta_max,
          '#attributes' => ['class' => ['rpg-mmp-weight']],
        ],
      ];
    }
    $element['add'] = [
      '#type' => 'submit',
      '#value' => new TranslatableMarkup('Add another image'),
      '#name' => 'rpg_mmp_add',
      '#limit_validation_errors' => [],
      '#submit' => [[self::class, 'addSubmit']],
      '#ajax' => [
        'callback' => [self::class, 'addAjax'],
        'progress' => ['type' => 'throbber', 'message' => new TranslatableMarkup('Adding an image')],
      ],
      '#attributes' => [
        'class' => ['rpg-mmp__add'],
        // addAjax() moves focus to the new row's "Choose image".
        'data-disable-refocus' => 'true',
      ],
    ];
    return $element;
  }

  /**
   * Process callback, after MediaPicker::processPicker(): the photo's fields.
   */
  public static function processRow(array &$element, FormStateInterface $form_state, array &$complete_form): array {
    $id = static::mediaId($element['target_id']['#value'] ?? '');
    $media = $id !== '' ? \Drupal::entityTypeManager()->getStorage('media')->load($id) : NULL;
    if (!$media instanceof MediaInterface) {
      return $element;
    }
    // Typed values win over the saved ones (an AJAX rebuild keeps them);
    // they are keyed by media id, so a replaced photo starts empty.
    $complete = $form_state instanceof SubformStateInterface ? $form_state->getCompleteFormState() : $form_state;
    $typed = NestedArray::getValue($complete->getUserInput(), array_merge($element['#parents'], ['overrides', $id]));
    $saved = (array) (($element['#rpg_overrides'] ?? [])[$id] ?? []);
    $values = is_array($typed) ? array_map(fn ($v) => is_scalar($v) ? (string) $v : '', $typed) + $saved : $saved;
    // The list's parents (…, media), as the block's alt-text error links use.
    $list_parents = array_slice($element['#parents'], 0, -3);
    $element['overrides'] = [
      '#type' => 'container',
      '#tree' => TRUE,
      '#weight' => 10,
      '#attributes' => ['class' => ['rpg-override-row']],
      $id => ResponsivePhotoGalleryBlock::overrideFields($media, $values, $list_parents, (array) ($element['#rpg_credit_settings'] ?? [])),
    ];
    return $element;
  }

  /**
   * The picked photos with their overrides, in the chosen order.
   *
   * Empty rows are skipped; a photo picked twice is kept once (first row).
   *
   * @return array<int, array{id: string, delta: int, alt: string, caption: string, credit: string}>
   *   One row per photo.
   */
  public static function values(mixed $value): array {
    if (!is_array($value) || !is_array($value['items'] ?? NULL)) {
      return [];
    }
    $rows = [];
    $position = 0;
    foreach ($value['items'] as $delta => $row) {
      if (!is_array($row)) {
        continue;
      }
      $id = static::mediaId($row['image']['target_id'] ?? '');
      $weight = is_numeric($row['weight'] ?? NULL) ? (float) $row['weight'] : (float) $position;
      $position++;
      if ($id === '') {
        continue;
      }
      $details = (array) ($row['image']['overrides'][$id] ?? []);
      $rows[] = [
        'sort' => [$weight, $position],
        'item' => [
          'id' => $id,
          'delta' => (int) $delta,
          'alt' => trim((string) ($details['alt'] ?? '')),
          'caption' => trim((string) ($details['caption'] ?? '')),
          'credit' => trim((string) ($details['credit'] ?? '')),
        ],
      ];
    }
    usort($rows, fn ($a, $b) => $a['sort'] <=> $b['sort']);
    $items = [];
    foreach ($rows as $row) {
      $items[$row['item']['id']] ??= $row['item'];
    }
    return array_values($items);
  }

  /**
   * The media id in a picker value ("media:ID" or an id), or ''.
   */
  public static function mediaId(mixed $value): string {
    return is_scalar($value) && preg_match('/(?:^|\s|:)(\d+)$/', trim((string) $value), $m) ? $m[1] : '';
  }

  /**
   * Adds an empty picker row.
   */
  public static function addSubmit(array &$form, FormStateInterface $form_state): void {
    $trigger = $form_state->getTriggeringElement();
    $parents = array_merge(array_slice($trigger['#parents'], 0, -1), ['items']);
    $input = &$form_state->getUserInput();
    $items = NestedArray::getValue($input, $parents);
    $items = is_array($items) ? $items : [];
    $weights = [];
    $keys = [];
    foreach ($items as $key => $row) {
      if (is_numeric($key)) {
        $keys[] = (int) $key;
      }
      if (is_array($row) && is_numeric($row['weight'] ?? NULL)) {
        $weights[] = (int) $row['weight'];
      }
    }
    $items[$keys ? max($keys) + 1 : 0] = [
      'image' => ['target_id' => ''],
      'weight' => (string) ($weights ? max($weights) + 1 : count($items)),
    ];
    NestedArray::setValue($input, $parents, $items);
    $form_state->setRebuild();
  }

  /**
   * Replaces the list and moves focus to the new row's "Choose image".
   */
  public static function addAjax(array &$form, FormStateInterface $form_state): AjaxResponse {
    $trigger = $form_state->getTriggeringElement();
    $list = NestedArray::getValue($form, array_slice($trigger['#array_parents'], 0, -1));
    $response = new AjaxResponse();
    if (!is_array($list)) {
      return $response;
    }
    $response->addCommand(new ReplaceCommand('#' . self::WRAPPER, $list));
    // The new row has the highest delta and weight, so it is the last one.
    $deltas = array_filter(array_keys($list['items'] ?? []), 'is_int');
    $last = $deltas ? max($deltas) : NULL;
    $key = $last !== NULL ? ($list['items'][$last]['image']['actions']['open']['#attributes']['data-mmp-picker-open'] ?? NULL) : NULL;
    if (is_string($key)) {
      $response->addCommand(new InvokeCommand('[data-mmp-picker-open="' . $key . '"]', 'trigger', ['focus']));
      $response->addCommand(new AnnounceCommand((string) new TranslatableMarkup('Image @n added. Use "Choose image" to pick it.', ['@n' => count($deltas)])));
    }
    return $response;
  }

  /**
   * The "photos without alt text" warning above the list, or [].
   *
   * @param string[] $rows
   *   Media ids per row, in display order ('' for an empty row).
   * @param \Drupal\media\MediaInterface[] $loaded
   *   The loaded media, keyed by id.
   * @param array<string, array{alt?: string}> $overrides
   *   Saved overrides keyed by media id.
   * @param mixed $input
   *   The submitted list, on a rebuild.
   */
  private static function missingAltWarning(array $rows, array $loaded, array $overrides, mixed $input): array {
    $typed = [];
    if (is_array($input) && is_array($input['items'] ?? NULL)) {
      foreach ($input['items'] as $row) {
        foreach ((array) (is_array($row) ? ($row['image']['overrides'] ?? []) : []) as $id => $details) {
          if (is_array($details) && is_scalar($details['alt'] ?? NULL)) {
            $typed[(string) $id] = (string) $details['alt'];
          }
        }
      }
    }
    /** @var \Drupal\responsive_photo_gallery\GalleryBuilder $builder */
    $builder = \Drupal::service(GalleryBuilder::class);
    $names = [];
    $n = 0;
    foreach ($rows as $id) {
      $media = $id !== '' ? ($loaded[$id] ?? NULL) : NULL;
      if (!$media instanceof MediaInterface) {
        continue;
      }
      $n++;
      $alt = trim($typed[$id] ?? (string) ($overrides[$id]['alt'] ?? ''));
      if ($alt === '' && $builder->mediaAltOrNull($media) === NULL) {
        $names[] = (string) new TranslatableMarkup('@n. @label', ['@n' => $n, '@label' => $media->label()]);
      }
    }
    if (!$names) {
      return [];
    }
    return [
      '#theme' => 'status_messages',
      '#message_list' => [
        'warning' => [
          \Drupal::translation()->formatPlural(count($names), '1 photo has no alt text: %names. Alt text is required, so the gallery can’t be saved until it has some. Screen reader users won’t know what it shows. Add it in that photo’s alt text box, or fix it at the source (the media item, or Widen) so every page that uses the photo gets it.', '@count photos have no alt text: %names. Alt text is required, so the gallery can’t be saved until they have some. Screen reader users won’t know what these show. Add it in each photo’s alt text box, or fix it at the source (the media item, or Widen) so every page that uses the photo gets it.', ['%names' => implode(', ', $names)]),
        ],
      ],
      '#status_headings' => ['warning' => new TranslatableMarkup('Warning message')],
      '#weight' => -2,
    ];
  }

}
