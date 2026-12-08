<?php

declare(strict_types=1);

namespace Drupal\preparedness_checklist;

use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\DisplayOptions;
use Drupal\meck_component_base\Heading;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Field definitions for the Preparedness checklist editor form and settings.
 *
 * Field types: text, textarea, select, checkbox, date, number, url, email,
 * tel, media. Lists are repeating groups of fields. Every text field is
 * plain text (text or textarea), so pasted Word or Outlook formatting is
 * dropped.
 */
final class PreparednessSpec {

  /**
   * The form and settings definition.
   */
  public static function definition(): array {
    static $definition;
    return $definition ??= [
      'help' => 'Each group is a set of checkboxes with a heading. The block starts with a basic emergency kit you can edit, reorder or remove. Visitors\' checks stay in their own browser.',
      'groups' => [
        'intro' => [
          'title' => 'Title and intro',
          'open' => TRUE,
          'weight' => -50,
        ],
        'display' => [
          'title' => 'Saving, buttons and display',
          'open' => FALSE,
          'weight' => 50,
        ],
      ],
      // The six shared heading fields (meck_component_base), then this
      // component's own fields.
      'section' => Heading::specFields('intro', ['maxlength' => 150]) + [
        'intro' => [
          'type' => 'textarea',
          'title' => 'Intro (optional)',
          'rows' => 2,
          'maxlength' => 600,
          'description' => 'Plain text. Pasted text keeps no Word or Outlook formatting.',
          'group' => 'intro',
        ],
        'remember' => [
          'type' => 'checkbox',
          'title' => 'Remember checks in the visitor\'s browser',
          'default' => TRUE,
          'description' => 'Checks are kept in this browser on this device only (localStorage). Nothing is sent to the county. Editing an item\'s wording clears its check.',
          'group' => 'display',
        ],
        'privacy_note' => [
          'type' => 'textarea',
          'title' => 'Note under the checklist',
          'rows' => 2,
          'maxlength' => 400,
          'default' => 'Your checks are saved only in this browser on this device. Nothing is sent to the county. Clearing your browser data removes them.',
          'description' => 'Shown only when checks are remembered. Leave empty to hide it.',
          'group' => 'display',
        ],
        'show_progress' => [
          'type' => 'checkbox',
          'title' => 'Show the progress count and bar',
          'default' => TRUE,
          'description' => 'For example "8 of 23 items checked". Screen readers hear the new count politely after each check.',
          'group' => 'display',
        ],
        'show_print' => [
          'type' => 'checkbox',
          'title' => 'Show the Print button',
          'default' => TRUE,
          'description' => 'Prints only this checklist, without the site header, menus or buttons.',
          'group' => 'display',
        ],
        'print_text' => [
          'type' => 'text',
          'title' => 'Print button link text',
          'maxlength' => 80,
          'size' => 30,
          'default' => 'Print checklist',
          'group' => 'display',
        ],
        'show_clear' => [
          'type' => 'checkbox',
          'title' => 'Show the Clear all button',
          'default' => TRUE,
          'description' => 'Asks the visitor to confirm before clearing.',
          'group' => 'display',
        ],
        'clear_text' => [
          'type' => 'text',
          'title' => 'Clear button link text',
          'maxlength' => 80,
          'size' => 30,
          'default' => 'Clear all',
          'group' => 'display',
        ],
        'columns' => [
          'type' => 'select',
          'title' => 'Groups per row on wide screens',
          'options' => [
            '3' => '3',
            '2' => '2',
            '1' => '1',
          ],
          'default' => '3',
          'description' => 'Groups stack to one per row on phones.',
          'group' => 'display',
        ],
        // 1.0.7: MeckNC Colors palette picker (meck_component_base 1.4.2);
        // saved values stay the theme names.
        'group_color' => ComponentColors::specField('accent', [
          'title' => 'Group heading color',
          'default' => 'primary-color-purple',
          // 1.1.0: every visible palette group, kept to colors with 4.5:1
          // on white (the color is heading text).
          'color_text' => TRUE,
          'description' => 'Only colors that keep the text easy to read are listed.',
          'group' => 'display',
        ], FALSE, [
          'primary-color-purple',
          'primary-color-teal',
          'secondary-color-logo-blue',
          'text-color-black',
        ]),
        // 1.0.7: MeckNC Colors palette picker (meck_component_base 1.4.2);
        // saved values stay the theme names.
        'button_color' => DisplayOptions::buttonColorField([
          'title' => 'Button color',
          'default' => '',
          'description' => 'Print uses the Primary button; Clear all uses the Secondary (outline) button. Only colors that keep the text easy to read are listed.',
          'group' => 'display',
        ]),
        // 1.0.7: MeckNC Colors palette picker (meck_component_base 1.4.2);
        // saved values stay the theme names.
        'background' => DisplayOptions::backgroundField([
          'title' => 'Background',
          'default' => '',
          'group' => 'display',
        ]),
      ],
      'lists' => [
        'groups' => [
          'label' => 'Group',
          'plural' => 'Groups',
          'min' => 1,
          'max' => 20,
          'min_used' => 1,
          'defaults' => [
            [
              'name' => 'Water',
              'items' => '1 gallon per person per day, for 3 days
Water for pets
Water purification tablets',
            ],
            [
              'name' => 'Food',
              'items' => '3-day supply of food that won’t spoil
Manual can opener
Baby food or formula, if needed
Pet food',
            ],
            [
              'name' => 'Documents',
              'items' => 'Copies of IDs and insurance papers
Emergency contact list
Cash in small bills
Copies stored on a USB drive or cloud',
            ],
            [
              'name' => 'First aid and medicine',
              'items' => 'First aid kit
7-day supply of prescription medicines
Glasses or contact lenses
Hearing aid or mobility device batteries',
            ],
            [
              'name' => 'Tools and supplies',
              'items' => 'Flashlight and extra batteries
Battery or hand-crank radio
Phone charger and power bank
Whistle to signal for help',
            ],
            [
              'name' => 'Comfort and hygiene',
              'items' => 'Change of clothes and sturdy shoes
Blankets or sleeping bags
Soap, hand sanitizer and wipes
Masks',
            ],
          ],
          'fields' => [
            'name' => [
              'type' => 'text',
              'title' => 'Group heading',
              'maxlength' => 100,
              'required' => TRUE,
              'description' => 'For example "Water".',
            ],
            'items' => [
              'type' => 'textarea',
              'title' => 'Checklist items, one per line',
              'rows' => 5,
              'maxlength' => 4000,
              'required' => TRUE,
              'description' => 'Plain text, one item per line (up to 30). Bullets such as "-" or "*" at the start of a line are removed.',
            ],
          ],
          'summary' => [
            'name',
          ],
          'weight' => 0,
          'description' => 'Up to 20 groups. The default kit is example content; change it to match your guidance.',
        ],
      ],
    ];
  }

  /**
   * Extra validation.
   *
   * @return array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>
   *   Messages keyed by path (section.FIELD or lists.LIST.INDEX.FIELD).
   */
  public static function validate(array $section): array {
    $errors = [];
    foreach ($section['groups'] ?? [] as $i => $d) {
      if (PreparednessData::isEmptyItem('groups', $d)) {
        continue;
      }
      $lines = PreparednessRenderer::lines((string) $d['items']);
      if (count($lines) > 30) {
        $errors["lists.groups.$i.items"] = new TranslatableMarkup('Group @n: @count items is more than 30. Split it into two groups.', ['@n' => $i + 1, '@count' => count($lines)]);
        continue;
      }
      $seen = [];
      foreach ($lines as $line) {
        $k = mb_strtolower($line);
        if (isset($seen[$k])) {
          $errors["lists.groups.$i.items"] = new TranslatableMarkup('Group @n lists "@item" twice. Remove one.', ['@n' => $i + 1, '@item' => $line]);
          break;
        }
        $seen[$k] = TRUE;
      }
    }
    return $errors;
  }

  /**
   * Alters the editor form.
   */
  public static function alterElement(array &$element, array $section): void {

  }

  /**
   * Editor notes for the Layout Builder preview.
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup[]
   *   Notes; visitors do not see them.
   */
  public static function editorNotes(array $section): array {
    $notes = [];
    $vague = '/^(click here|here|more|go|ok|button)$/i';
    foreach (['print_text', 'clear_text'] as $key) {
      if (preg_match($vague, trim($section[$key] ?? ''))) {
        $notes[] = new TranslatableMarkup('Editor note: a button says "@t". Say what it does, for example "Print checklist". Visitors do not see this note.', ['@t' => $section[$key]]);
      }
    }
    $total = 0;
    foreach ($section['groups'] ?? [] as $d) {
      $total += count(PreparednessRenderer::lines((string) ($d['items'] ?? '')));
    }
    if ($total > 80) {
      $notes[] = new TranslatableMarkup('Editor note: @n items is a long checklist. Think about splitting it across pages. Visitors do not see this note.', ['@n' => $total]);
    }
    return $notes;
  }

}
