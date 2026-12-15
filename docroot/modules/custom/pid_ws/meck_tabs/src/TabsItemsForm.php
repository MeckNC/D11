<?php

declare(strict_types=1);

namespace Drupal\meck_tabs;

use Drupal\Component\Utility\NestedArray;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\AnnounceCommand;
use Drupal\Core\Ajax\InvokeCommand;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * The "content" rows of one tab in the Meck Tabbed block form (1.2.0).
 *
 * Each row: the existing picker (a select of existing components), then
 * real controls with full names: "Edit <item> in tab <tab>" (opens the
 * component's own edit form in a modal dialog; only when the user may edit
 * it), "Move <item> up/down in tab <tab>" and "Remove <item> from tab
 * <tab>" (with Undo). No dragging is needed. The controls only change the
 * form: nothing is saved until the editor saves the block, and saved data
 * keeps its shape (a list of references per tab).
 *
 * Up/Down/Remove/Undo are submit buttons: with JavaScript they rebuild the
 * rows over AJAX, then focus the moved item's button (or Undo) and announce
 * the change; without JavaScript the form reloads with the same result.
 *
 * 1.3.0: the picker offers only components whose type is allowed (Meck Tabs
 * settings). A saved item whose type is no longer allowed stays in its
 * picker as "<item> (saved, not on the allowed list)" with a plain note
 * (the select's description, so screen readers read it with the picker),
 * keeps its Edit, Up, Down and Remove controls, and still shows to
 * visitors. It is never removed automatically.
 */
final class TabsItemsForm {

  /**
   * The rows of tab $i.
   *
   * @param string[] $refs
   *   Current references by slot (0..MAX_ITEMS-1, '' = empty).
   * @param string $tab
   *   The tab's name for control names ("News", or "Tab 2").
   * @param int $i
   *   The tab position.
   * @param array $options
   *   Grouped select options (TabsContent::options()).
   * @param \Drupal\meck_tabs\TabsContent $content
   *   The content service (labels, edit links).
   * @param array|null $undo
   *   The last removed item of this tab ['ref' => ..., 'slot' => ...].
   * @param array $all
   *   Every item the picker could offer, allowed or not (1.3.0)
   *   (TabsContent::options(TRUE)); [] = the same as $options.
   */
  public static function rows(array $refs, string $tab, int $i, array $options, TabsContent $content, ?array $undo, array $all = []): array {
    $offered = [];
    foreach ($options as $group) {
      $offered += $group;
    }
    $labels = $offered;
    foreach ($all as $group) {
      $labels += $group;
    }
    $n = $i + 1;
    $rows = [
      '#type' => 'container',
      '#attributes' => [
        'class' => ['meck-tabs-form__items'],
        'id' => 'meck-tabs-form-items-' . $i,
        'data-meck-tabs-items' => (string) $i,
        'data-meck-tabs-tab' => $tab,
      ],
      // Remembers the current picks (and the tab name) on every submit, so
      // a rebuild shows controls for what is picked now.
      '#element_validate' => [[static::class, 'remember']],
      '#meck_tabs_tab' => $i,
    ];
    for ($k = 0; $k < TabsData::MAX_ITEMS; $k++) {
      $ref = (string) ($refs[$k] ?? '');
      $item = $ref !== '' ? static::itemName($ref, $labels) : '';
      $args = ['@item' => $item, '@tab' => $tab];
      $row = [
        '#type' => 'container',
        '#attributes' => ['class' => ['meck-tabs-form__row'], 'data-meck-tabs-row' => (string) $k],
      ];
      $row['ref'] = [
        '#type' => 'select',
        '#title' => $k === 0
          ? new TranslatableMarkup('Tab @n content @k', ['@n' => $n, '@k' => $k + 1])
          : new TranslatableMarkup('Tab @n content @k (optional)', ['@n' => $n, '@k' => $k + 1]),
        '#options' => $options,
        '#empty_option' => new TranslatableMarkup('- None -'),
        '#empty_value' => '',
        '#default_value' => $ref,
        '#attributes' => ['data-meck-tabs-op' => 'ref-' . $i . '-' . $k],
        // A new pick refreshes this tab's controls (not the select itself,
        // so focus and the screen reader stay on the select).
        '#limit_validation_errors' => [],
        '#ajax' => [
          'callback' => [static::class, 'ajaxRefresh'],
          'event' => 'change',
          'progress' => ['type' => 'none'],
        ],
      ];
      // Keep a saved reference that is no longer offered (never lost).
      if ($ref !== '' && !isset($labels[$ref])) {
        $row['ref']['#options'] = [$ref => $item] + $options;
      }
      // 1.3.0: a saved item whose type is no longer allowed.
      elseif ($ref !== '' && !isset($offered[$ref])) {
        $row['ref']['#options'] = [$ref => (string) new TranslatableMarkup('@item (saved, not on the allowed list)', ['@item' => $item])] + $options;
        $row['ref']['#description'] = new TranslatableMarkup('@item is no longer on the allowed list. It still shows on the page. Use Remove to take it out.', ['@item' => $item]);
      }
      $ops = [
        '#type' => 'container',
        '#attributes' => [
          'class' => ['meck-tabs-form__ops'],
          'id' => 'meck-tabs-form-ops-' . $i . '-' . $k,
        ],
      ];
      if ($ref !== '') {
        $target = $content->editTarget($ref);
        if ($target !== NULL) {
          $name = $target['dialog']
            ? new TranslatableMarkup('Edit @item in tab @tab', ['@item' => $item, '@tab' => $tab])
            : new TranslatableMarkup('Edit @item in tab @tab (opens in a new tab)', ['@item' => $item, '@tab' => $tab]);
          $attributes = [
            'class' => ['button', 'button--small', 'meck-tabs-form__edit'],
            'aria-label' => (string) $name,
            'data-meck-tabs-op' => 'edit-' . $i . '-' . $k,
          ];
          if ($target['dialog']) {
            $attributes['class'][] = 'use-ajax';
            $attributes['data-dialog-type'] = 'modal';
            $attributes['data-dialog-options'] = json_encode([
              'width' => 'min(860px, 96vw)',
              'classes' => ['ui-dialog' => 'meck-tabs-edit-dialog'],
            ]);
          }
          else {
            $attributes['target'] = '_blank';
            $attributes['rel'] = 'noopener';
          }
          $ops['edit'] = [
            '#type' => 'link',
            '#title' => new TranslatableMarkup('Edit'),
            '#url' => $target['url'],
            '#attributes' => $attributes,
          ];
        }
        else {
          $ops['edit_note'] = [
            '#markup' => '<span class="meck-tabs-form__note">' . (str_starts_with($ref, 'views:')
              ? new TranslatableMarkup('Listing: edit it in Views.')
              : new TranslatableMarkup('You cannot edit this item.')) . '</span>',
          ];
        }
        $button = static fn(string $op, TranslatableMarkup $text, TranslatableMarkup $label): array => [
          '#type' => 'submit',
          '#value' => $text,
          '#name' => 'meck_tabs_' . $op . '_' . $i . '_' . $k,
          '#submit' => [[static::class, 'submitOp']],
          '#limit_validation_errors' => [],
          '#ajax' => [
            'callback' => [static::class, 'ajaxOp'],
            'wrapper' => 'meck-tabs-form-items-' . $i,
            'disable-refocus' => TRUE,
          ],
          '#attributes' => [
            'class' => ['button--small', 'meck-tabs-form__op'],
            'aria-label' => (string) $label,
            'data-meck-tabs-op' => $op . '-' . $i . '-' . $k,
          ],
          '#meck_tabs_op' => [$op, $i, $k],
        ];
        if ($k > 0) {
          $ops['up'] = $button('up', new TranslatableMarkup('Up'), new TranslatableMarkup('Move @item up in tab @tab', $args));
        }
        if ($k < TabsData::MAX_ITEMS - 1 && trim((string) ($refs[$k + 1] ?? '')) !== '') {
          $ops['down'] = $button('down', new TranslatableMarkup('Down'), new TranslatableMarkup('Move @item down in tab @tab', $args));
        }
        $ops['remove'] = $button('remove', new TranslatableMarkup('Remove'), new TranslatableMarkup('Remove @item from tab @tab', $args));
      }
      // 1.7.0: a shared News or Events listing can't be filtered for this
      // tab; say so here and offer the tab's own listing (builder.js).
      $shared = TabsListing::sharedType($ref);
      if ($shared !== '' && $content->hasListing($shared)) {
        $news = $shared === 'news';
        $ops['shared'] = [
          '#type' => 'container',
          '#attributes' => ['class' => ['meck-tabs-form__shared']],
          'text' => [
            '#markup' => '<p>' . ($news
              ? new TranslatableMarkup('This shared listing cannot be filtered for this tab. To choose categories or departments, pick News under "What should tab @n show?" and remove this one.', ['@n' => $n])
              : new TranslatableMarkup('This shared listing cannot be filtered for this tab. To choose categories or departments, pick Events under "What should tab @n show?" and remove this one.', ['@n' => $n])) . '</p>',
          ],
          'switch' => [
            '#type' => 'html_tag',
            '#tag' => 'button',
            '#value' => $news ? new TranslatableMarkup('Use filtered News instead') : new TranslatableMarkup('Use filtered Events instead'),
            '#attributes' => [
              'type' => 'button',
              'class' => ['button', 'button--small', 'meck-tabs-form__switch'],
              'data-meck-tabs-switch' => $shared,
              'hidden' => 'hidden',
            ],
          ],
        ];
      }
      $row['ops'] = $ops;
      $rows[$k] = $row;
    }
    if ($undo !== NULL && ($undo['ref'] ?? '') !== '') {
      $item = static::itemName($undo['ref'], $labels);
      $args = ['@item' => $item, '@tab' => $tab];
      $rows['undo'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['meck-tabs-form__undo']],
        'text' => [
          '#markup' => '<p class="meck-tabs-form__removed">' . new TranslatableMarkup('Removed @item from tab @tab. Nothing is saved until you save this block.', $args) . '</p>',
        ],
        'button' => [
          '#type' => 'submit',
          '#value' => new TranslatableMarkup('Undo remove'),
          '#name' => 'meck_tabs_undo_' . $i,
          '#submit' => [[static::class, 'submitOp']],
          '#limit_validation_errors' => [],
          '#ajax' => [
            'callback' => [static::class, 'ajaxOp'],
            'wrapper' => 'meck-tabs-form-items-' . $i,
            'disable-refocus' => TRUE,
          ],
          '#attributes' => [
            'class' => ['button--small', 'meck-tabs-form__op'],
            'aria-label' => (string) new TranslatableMarkup('Undo remove: put @item back in tab @tab', $args),
            'data-meck-tabs-op' => 'undo-' . $i,
          ],
          '#meck_tabs_op' => ['undo', $i, (int) ($undo['slot'] ?? 0)],
        ],
      ];
    }
    return $rows;
  }

  /**
   * A readable item name ("News (test listing)").
   */
  public static function itemName(string $ref, array $labels): string {
    if (isset($labels[$ref])) {
      return (string) $labels[$ref];
    }
    return (string) new TranslatableMarkup('@ref (not available)', ['@ref' => $ref]);
  }

  /**
   * The rows' current references, from the request (rebuilds) or saved.
   *
   * @return string[]
   *   By slot.
   */
  public static function current(FormStateInterface $form_state, int $i, array $saved): array {
    $stored = $form_state->get(['meck_tabs_items', $i]);
    $refs = is_array($stored) ? $stored : $saved;
    return array_pad(array_map('strval', array_values($refs)), TabsData::MAX_ITEMS, '');
  }

  /**
   * Submit handler for Up, Down, Remove and Undo (form only, no save).
   */
  public static function submitOp(array &$form, FormStateInterface $form_state): void {
    $trigger = $form_state->getTriggeringElement();
    [$op, $i, $k] = $trigger['#meck_tabs_op'];
    // #parents: [..., 'tabs', i, 'items', k, 'ops', op] or
    // [..., 'tabs', i, 'items', 'undo', 'button'].
    $items_parents = $op === 'undo' ? array_slice($trigger['#parents'], 0, -2) : array_slice($trigger['#parents'], 0, -3);
    $tab_parents = array_slice($items_parents, 0, -1);
    $input = &$form_state->getUserInput();
    $rows = (array) NestedArray::getValue($input, $items_parents);
    $refs = [];
    for ($s = 0; $s < TabsData::MAX_ITEMS; $s++) {
      $refs[$s] = trim((string) ($rows[$s]['ref'] ?? ''));
    }
    $undo = NULL;
    $focus = '';
    $item = '';
    $labels = [];
    // 1.3.0: names of items whose type is no longer allowed, too.
    foreach (\Drupal::service('meck_tabs.content')->options(TRUE) as $group) {
      $labels += $group;
    }
    switch ($op) {
      case 'up':
      case 'down':
        $to = $op === 'up' ? $k - 1 : $k + 1;
        if ($to >= 0 && $to < TabsData::MAX_ITEMS) {
          [$refs[$to], $refs[$k]] = [$refs[$k], $refs[$to]];
          $item = static::itemName($refs[$to], $labels);
          // Keep focus on the same control of the moved item if it still
          // exists, else the other direction.
          $same = $op . '-' . $i . '-' . $to;
          $other = ($op === 'up' ? 'down' : 'up') . '-' . $i . '-' . $to;
          $has_same = $op === 'up' ? $to > 0 : ($to < TabsData::MAX_ITEMS - 1 && ($refs[$to + 1] ?? '') !== '');
          $focus = $has_same ? $same : $other;
          $message = new TranslatableMarkup('Moved @item to position @p of @c in this tab. Save the block to keep it.', [
            '@item' => $item,
            '@p' => $to + 1,
            '@c' => count(array_filter($refs, 'strlen')),
          ]);
        }
        break;

      case 'remove':
        $removed = $refs[$k];
        array_splice($refs, $k, 1);
        $refs[] = '';
        $undo = ['ref' => $removed, 'slot' => $k];
        $focus = 'undo-' . $i;
        $message = new TranslatableMarkup('Removed @item. Undo remove is the next button. Nothing is saved until you save this block.', ['@item' => static::itemName($removed, $labels)]);
        break;

      case 'undo':
        $back = (array) $form_state->get(['meck_tabs_undo', $i]);
        if (($back['ref'] ?? '') !== '') {
          $slot = min((int) $back['slot'], TabsData::MAX_ITEMS - 1);
          array_splice($refs, $slot, 0, [$back['ref']]);
          $refs = array_slice($refs, 0, TabsData::MAX_ITEMS);
          $focus = 'remove-' . $i . '-' . $slot;
          $message = new TranslatableMarkup('Put @item back.', ['@item' => static::itemName($back['ref'], $labels)]);
        }
        break;
    }
    foreach ($refs as $s => $ref) {
      NestedArray::setValue($input, array_merge($items_parents, [$s, 'ref']), $ref);
      $form_state->setValue(array_merge($items_parents, [$s, 'ref']), $ref);
    }
    $form_state->set(['meck_tabs_items', $i], $refs);
    $form_state->set(['meck_tabs_labels', $i], trim((string) NestedArray::getValue($input, array_merge($tab_parents, ['label']))));
    $form_state->set(['meck_tabs_undo', $i], $undo);
    $form_state->set('meck_tabs_focus', $focus);
    $form_state->set('meck_tabs_message', isset($message) ? (string) $message : '');
    $form_state->setRebuild();
  }

  /**
   * AJAX: the rebuilt rows, focus on the moved item's control, a message.
   */
  public static function ajaxOp(array &$form, FormStateInterface $form_state): AjaxResponse {
    $trigger = $form_state->getTriggeringElement();
    $op = $trigger['#meck_tabs_op'][0];
    $items_parents = $op === 'undo' ? array_slice($trigger['#array_parents'], 0, -2) : array_slice($trigger['#array_parents'], 0, -3);
    $rows = NestedArray::getValue($form, $items_parents);
    $i = (int) $trigger['#meck_tabs_op'][1];
    $response = new AjaxResponse();
    $response->addCommand(new ReplaceCommand('#meck-tabs-form-items-' . $i, $rows));
    $focus = (string) $form_state->get('meck_tabs_focus');
    if ($focus !== '') {
      $response->addCommand(new InvokeCommand('[data-meck-tabs-op="' . $focus . '"]', 'trigger', ['focus']));
    }
    $message = (string) $form_state->get('meck_tabs_message');
    if ($message !== '') {
      $response->addCommand(new AnnounceCommand($message));
    }
    return $response;
  }

  /**
   * Element validate: stores the current picks and tab name (form only).
   */
  public static function remember(array &$element, FormStateInterface $form_state, array &$complete_form): void {
    $i = (int) $element['#meck_tabs_tab'];
    $refs = [];
    for ($k = 0; $k < TabsData::MAX_ITEMS; $k++) {
      $refs[$k] = trim((string) ($element[$k]['ref']['#value'] ?? ''));
    }
    $form_state->set(['meck_tabs_items', $i], $refs);
    $label = NestedArray::getValue($form_state->getUserInput(), array_merge(array_slice($element['#parents'], 0, -1), ['label']));
    $form_state->set(['meck_tabs_labels', $i], trim((string) $label));
  }

  /**
   * AJAX after a new pick: replaces every row's controls of that tab.
   */
  public static function ajaxRefresh(array &$form, FormStateInterface $form_state): AjaxResponse {
    $trigger = $form_state->getTriggeringElement();
    // #array_parents: [..., 'items', k, 'ref'].
    $items_parents = array_slice($trigger['#array_parents'], 0, -2);
    $rows = NestedArray::getValue($form, $items_parents);
    $i = (int) $rows['#meck_tabs_tab'];
    $response = new AjaxResponse();
    for ($k = 0; $k < TabsData::MAX_ITEMS; $k++) {
      $response->addCommand(new ReplaceCommand('#meck-tabs-form-ops-' . $i . '-' . $k, $rows[$k]['ops']));
    }
    return $response;
  }

}
