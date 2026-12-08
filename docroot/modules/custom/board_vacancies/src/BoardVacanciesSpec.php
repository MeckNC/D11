<?php

declare(strict_types=1);

namespace Drupal\board_vacancies;

use Drupal\meck_component_base\ComponentColors;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Field definitions for the Board and commission vacancies editor form and settings.
 *
 * Field types: text, textarea, formatted, select, checkbox, date, number,
 * url, email, tel, media. Lists are repeating groups of fields.
 */
final class BoardVacanciesSpec {

  /**
   * The form and settings definition.
   */
  public static function definition(): array {
    static $definition;
    return $definition ??= [
      'help' => 'Add each board with open seats. Boards are listed by deadline, soonest first, unless you choose the order you entered. The link text always includes the board name for screen readers.',
      'groups' => [
        'intro' => [
          'title' => 'Title and intro',
          'open' => TRUE,
          'weight' => -50,
        ],
        'contact' => [
          'title' => 'Contact (optional)',
          'open' => FALSE,
          'weight' => 30,
        ],
        'display' => [
          'title' => 'Order and display',
          'open' => FALSE,
          'weight' => 50,
        ],
      ],
      'section' => [
        'heading' => [
          'type' => 'text',
          'title' => 'Title',
          'description' => 'Leave empty to use the Admin label (the first field in this form) as the heading. To show no heading, check "No heading" below.',
          'maxlength' => 150,
          'group' => 'intro',
        ],
        'heading_level' => [
          'type' => 'select',
          'title' => 'Heading level',
          'options' => [
            '1' => 'H1',
            '2' => 'H2',
            '3' => 'H3',
            '4' => 'H4',
            '5' => 'H5',
            '6' => 'H6',
          ],
          'default' => '2',
          'description' => 'For the page outline: one level below the heading above this block (the page title is H1). Headings inside the block use the next level down.',
          'group' => 'intro',
        ],
        'heading_display' => [
          'type' => 'select',
          'title' => 'Display heading style',
          'options' => [
            '' => '- Same as the heading level -',
            '1' => 'H1',
            '2' => 'H2',
            '3' => 'H3',
            '4' => 'H4',
            '5' => 'H5',
            '6' => 'H6',
          ],
          'default' => '',
          'description' => 'Select a heading type if you want to display this heading with a different style from the current heading type',
          'group' => 'intro',
        ],
        // Meck color picker (meck_component_base ComponentColors), not a plain
        // select of colors (CLAUDE.md).
        'heading_highlight' => ComponentColors::specField('highlight', [
          'title' => 'Highlight',
          'default' => '',
          'group' => 'intro',
          // Older saved names (for example "faded-purple") map on read.
          'color_aliases' => TRUE,
          // Only these colors, so saved blocks render as before.
          'color_open' => FALSE,
          'color_empty_label' => 'None',
        ], TRUE, ['primary-color-teal', 'primary-color-poppy-red', 'primary-color-poppy-red-adjusted', 'primary-color-purple', 'text-color-black', 'text-color-adjusted-cool-gray', 'text-color-white', 'secondary-color-cool-gray', 'secondary-color-gold', 'secondary-color-blue', 'secondary-color-green', 'secondary-color-logo-blue']),
        'heading_center' => [
          'type' => 'checkbox',
          'title' => 'Text align center',
          'default' => FALSE,
          'group' => 'intro',
        ],
        'heading_none' => [
          'type' => 'checkbox',
          'title' => 'No heading',
          'description' => 'Use when the page title already says it. When checked and the heading field is empty, no heading is shown, not even the Admin label.',
          'default' => FALSE,
          'group' => 'intro',
        ],
        'tag' => [
          'type' => 'text',
          'title' => 'Tag next to the heading (optional)',
          'maxlength' => 40,
          'size' => 30,
          'group' => 'intro',
        ],
        'summary' => [
          'type' => 'formatted',
          'title' => 'Intro (optional)',
          'rows' => 4,
          'compact' => TRUE,
          'group' => 'intro',
        ],
        'contact_text' => [
          'type' => 'text',
          'title' => 'Contact lead-in',
          'default' => 'Questions:',
          'maxlength' => 80,
          'size' => 30,
          'group' => 'contact',
        ],
        'contact_email' => [
          'type' => 'email',
          'title' => 'Contact email (optional)',
          'maxlength' => 254,
          'group' => 'contact',
        ],
        'contact_phone' => [
          'type' => 'tel',
          'title' => 'Contact phone (optional)',
          'description' => 'For example 980-314-3164.',
          'maxlength' => 25,
          'size' => 20,
          'group' => 'contact',
        ],
        'sort' => [
          'type' => 'select',
          'title' => 'Order',
          'options' => [
            'deadline' => 'By deadline, soonest first',
            'manual' => 'The order entered below',
          ],
          'default' => 'deadline',
          'group' => 'display',
        ],
        'past' => [
          'type' => 'select',
          'title' => 'After the deadline passes',
          'options' => [
            'hide' => 'Hide the board',
            'closed' => 'Show it as "Applications closed" with no Apply link',
          ],
          'default' => 'hide',
          'description' => 'A deadline passes at the end of its day.',
          'group' => 'display',
        ],
        'empty_text' => [
          'type' => 'text',
          'title' => 'Text when no seats are open',
          'default' => 'No seats are open right now. Please check back later.',
          'required' => TRUE,
          'maxlength' => 200,
          'group' => 'display',
        ],
        'note' => [
          'type' => 'text',
          'title' => 'Footnote (optional)',
          'maxlength' => 255,
          'group' => 'display',
        ],
        // Meck color picker (meck_component_base ComponentColors), not a plain
        // select of colors (CLAUDE.md).
        'background' => ComponentColors::specField('background', [
          'title' => 'Background color',
          'default' => 'color-faded-purple',
          'group' => 'display',
          // Older saved names (for example "faded-purple") map on read.
          'color_aliases' => TRUE,
          // Only these colors, so saved blocks render as before.
          'color_open' => FALSE,
          'color_empty_label' => 'None (use the section background)',
        ], TRUE, ['color-faded-purple', 'color-overlay-gray', 'color-white']),
        // Meck color picker (meck_component_base ComponentColors), not a plain
        // select of colors (CLAUDE.md).
        'accent' => ComponentColors::specField('accent', [
          'title' => 'Accent color',
          'default' => 'primary-color-purple',
          'description' => 'Color of the bars and borders.',
          'group' => 'display',
          // Older saved names (for example "faded-purple") map on read.
          'color_aliases' => TRUE,
          // Only these colors, so saved blocks render as before.
          'color_open' => FALSE,
        ], FALSE, ['primary-color-purple', 'primary-color-teal', 'primary-color-poppy-red', 'primary-color-poppy-red-adjusted']),
      ],
      'lists' => [
        'boards' => [
          'label' => 'Board',
          'plural' => 'Boards',
          'max' => 40,
          'min' => 1,
          'min_used' => 0,
          'summary' => ['name', 'deadline'],
          'weight' => 10,
          'fields' => [
            'name' => [
              'type' => 'text',
              'title' => 'Board name',
              'required' => TRUE,
              'maxlength' => 120,
            ],
            'seats' => [
              'type' => 'number',
              'title' => 'Seats open (optional)',
              'min' => 0,
              'max' => 99,
            ],
            'description' => [
              'type' => 'textarea',
              'title' => 'What the board does (optional)',
              'rows' => 2,
              'maxlength' => 400,
            ],
            'requirements' => [
              'type' => 'textarea',
              'title' => 'Requirements (optional)',
              'description' => 'One per line, for example "County resident".',
              'rows' => 3,
              'maxlength' => 800,
            ],
            'term' => [
              'type' => 'text',
              'title' => 'Term (optional)',
              'description' => 'For example "3 years".',
              'maxlength' => 80,
              'size' => 30,
            ],
            'meets' => [
              'type' => 'text',
              'title' => 'Meets (optional)',
              'description' => 'For example "Monthly, evenings".',
              'maxlength' => 120,
            ],
            'deadline' => [
              'type' => 'date',
              'title' => 'Apply by (optional)',
              'description' => 'Leave empty for "Open until filled".',
            ],
            'apply_url' => [
              'type' => 'url',
              'title' => 'Apply link URL (optional)',
              'maxlength' => 2048,
            ],
            'apply_text' => [
              'type' => 'text',
              'title' => 'Apply link text',
              'default' => 'Apply',
              'maxlength' => 80,
              'size' => 20,
              'ignore_empty' => TRUE,
            ],
            'learn_url' => [
              'type' => 'url',
              'title' => 'Learn more URL (optional)',
              'maxlength' => 2048,
            ],
            'learn_text' => [
              'type' => 'text',
              'title' => 'Learn more text',
              'default' => 'Learn more',
              'maxlength' => 80,
              'size' => 20,
              'ignore_empty' => TRUE,
            ],
          ],
        ],
      ],
    ];
  }

  /**
   * Extra validation.
   */
  public static function validate(array $section): array {
    $errors = [];
    foreach ($section['boards'] as $i => $b) {
      if (BoardVacanciesData::isEmptyItem('boards', $b)) {
        continue;
      }
      if ($b['apply_url'] !== '' && $b['apply_text'] === '') {
        $errors["lists.boards.$i.apply_text"] = new TranslatableMarkup('Board @n: give the Apply link some text.', ['@n' => $i + 1]);
      }
      if ($b['learn_url'] !== '' && $b['learn_text'] === '') {
        $errors["lists.boards.$i.learn_text"] = new TranslatableMarkup('Board @n: give the Learn more link some text.', ['@n' => $i + 1]);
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
   */
  public static function editorNotes(array $section): array {
    $notes = [];
    $today = (new \DateTimeImmutable('now', new \DateTimeZone(date_default_timezone_get())))->format('Y-m-d');
    $past = [];
    $no_link = [];
    foreach ($section['boards'] as $b) {
      if (BoardVacanciesData::isEmptyItem('boards', $b) || $b['name'] === '') {
        continue;
      }
      if ($b['deadline'] !== '' && $b['deadline'] < $today) {
        $past[] = $b['name'];
      }
      if ($b['apply_url'] === '' && $b['learn_url'] === '') {
        $no_link[] = $b['name'];
      }
    }
    if ($past) {
      $notes[] = $section['past'] === 'hide'
        ? new TranslatableMarkup('Editor note: the deadline has passed for @list, so visitors do not see it. Visitors do not see this note.', ['@list' => implode(', ', $past)])
        : new TranslatableMarkup('Editor note: the deadline has passed for @list. Visitors see "Applications closed". Visitors do not see this note.', ['@list' => implode(', ', $past)]);
    }
    if ($no_link) {
      $notes[] = new TranslatableMarkup('Editor note: @list has no Apply or Learn more link. Visitors do not see this note.', ['@list' => implode(', ', $no_link)]);
    }
    return $notes;
  }

}
