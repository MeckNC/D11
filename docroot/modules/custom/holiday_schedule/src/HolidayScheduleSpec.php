<?php

declare(strict_types=1);

namespace Drupal\holiday_schedule;

use Drupal\meck_component_base\ComponentColors;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Field definitions for the Holiday and closure schedule editor form and settings.
 *
 * Field types: text, textarea, formatted, select, checkbox, date, number,
 * url, email, tel, media. Lists are repeating groups of fields.
 */
final class HolidayScheduleSpec {

  /**
   * The form and settings definition.
   */
  public static function definition(): array {
    static $definition;
    return $definition ??= [
      'help' => 'Name the services first, then add each holiday with a status for each service. Holidays are sorted by date. Status words are always shown as text, not just color.',
      'groups' => [
        'intro' => [
          'title' => 'Heading and intro',
          'open' => TRUE,
          'weight' => -50,
        ],
        'services' => [
          'title' => 'Services (table columns)',
          'open' => TRUE,
          'weight' => -40,
        ],
        'callout' => [
          'title' => 'Callout (optional)',
          'open' => FALSE,
          'weight' => 30,
        ],
        'display' => [
          'title' => 'Calendar link and display',
          'open' => FALSE,
          'weight' => 50,
        ],
      ],
      'section' => [
        'heading' => [
          'type' => 'text',
          'title' => 'Heading (optional)',
          'description' => 'Leave empty to use the block Title (the Title field at the top of this form) as the heading. To show no heading, check "No heading" below.',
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
          'description' => 'For the page outline (the page title is H1). The callout heading and the holiday names on small screens use the next level down (or this level when there is no heading).',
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
          'title' => 'No heading (the page title already says it)',
          'description' => 'When checked and the heading field is empty, no heading is shown, not even the block Title.',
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
          'rows' => 3,
          'group' => 'intro',
        ],
        'caption' => [
          'type' => 'text',
          'title' => 'Table caption',
          'default' => 'Holidays and service status',
          'required' => TRUE,
          'maxlength' => 120,
          'group' => 'services',
        ],
        'first_column' => [
          'type' => 'text',
          'title' => 'First column heading',
          'default' => 'Holiday',
          'required' => TRUE,
          'maxlength' => 40,
          'size' => 30,
          'group' => 'services',
        ],
        'service_1' => [
          'type' => 'text',
          'title' => 'Service 1',
          'default' => 'County offices',
          'required' => TRUE,
          'maxlength' => 50,
          'size' => 40,
          'group' => 'services',
        ],
        'service_2' => [
          'type' => 'text',
          'title' => 'Service 2 (optional)',
          'maxlength' => 50,
          'size' => 40,
          'group' => 'services',
        ],
        'service_3' => [
          'type' => 'text',
          'title' => 'Service 3 (optional)',
          'maxlength' => 50,
          'size' => 40,
          'group' => 'services',
        ],
        'service_4' => [
          'type' => 'text',
          'title' => 'Service 4 (optional)',
          'maxlength' => 50,
          'size' => 40,
          'group' => 'services',
        ],
        'service_5' => [
          'type' => 'text',
          'title' => 'Service 5 (optional)',
          'maxlength' => 50,
          'size' => 40,
          'group' => 'services',
        ],
        'service_6' => [
          'type' => 'text',
          'title' => 'Service 6 (optional)',
          'description' => 'Up to 6 services. More than 4 can be crowded on a laptop screen.',
          'maxlength' => 50,
          'size' => 40,
          'group' => 'services',
        ],
        'callout_heading' => [
          'type' => 'text',
          'title' => 'Callout heading',
          'description' => 'For example "Trash and recycling holiday shift".',
          'maxlength' => 120,
          'group' => 'callout',
        ],
        'callout_body' => [
          'type' => 'formatted',
          'title' => 'Callout text',
          'rows' => 3,
          'group' => 'callout',
        ],
        'callout_icon' => [
          'type' => 'select',
          'title' => 'Callout icon',
          'options' => [
            'none' => 'None',
            'trash' => 'Trash can',
            'info' => 'Information',
            'calendar' => 'Calendar',
          ],
          'default' => 'info',
          'group' => 'callout',
        ],
        'calendar_text' => [
          'type' => 'text',
          'title' => 'Calendar link text',
          'default' => 'Download calendar',
          'maxlength' => 100,
          'group' => 'display',
        ],
        'calendar_url' => [
          'type' => 'url',
          'title' => 'Calendar file URL (optional)',
          'description' => 'An .ics file or a calendar page.',
          'maxlength' => 2048,
          'group' => 'display',
        ],
        'calendar_info' => [
          'type' => 'text',
          'title' => 'Calendar file type and size (optional)',
          'description' => 'For example "ICS, 4 KB". Shown in brackets after the link text.',
          'maxlength' => 40,
          'size' => 20,
          'group' => 'display',
        ],
        'hide_past' => [
          'type' => 'checkbox',
          'title' => 'Hide holidays that have passed',
          'description' => 'A holiday is hidden the day after its last day.',
          'default' => FALSE,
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
          'title' => 'Background',
          'default' => 'color-faded-purple',
          'group' => 'display',
          // Older saved names (for example "faded-purple") map on read.
          'color_aliases' => TRUE,
          // Only these colors, so saved blocks render as before.
          'color_open' => FALSE,
          'color_empty_label' => 'None (use the section background)',
        ], TRUE, ['color-faded-purple', 'color-white']),
      ],
      'lists' => [
        'holidays' => [
          'label' => 'Holiday',
          'plural' => 'Holidays',
          'max' => 30,
          'min' => 1,
          'min_used' => 1,
          'summary' => ['name', 'date'],
          'weight' => 10,
          'fields' => [
            'name' => [
              'type' => 'text',
              'title' => 'Holiday name',
              'required' => TRUE,
              'maxlength' => 80,
              'size' => 40,
            ],
            'date' => [
              'type' => 'date',
              'title' => 'Date',
              'required' => TRUE,
            ],
            'end_date' => [
              'type' => 'date',
              'title' => 'Last day (optional)',
              'description' => 'For closures longer than one day.',
            ],
            's1' => [
              'type' => 'select',
              'title' => 'Service 1 status',
              'options' => [
                '' => '- Not listed -',
                'open' => 'Open',
                'closed' => 'Closed',
                'delayed' => 'Delayed one day',
                'limited' => 'Limited hours',
                'changed' => 'Changed (explain in the text)',
              ],
              'default' => '',
            ],
            's1_text' => [
              'type' => 'text',
              'title' => 'Service 1 text (optional)',
              'description' => 'Replaces the status words, for example "Open, normal pickup" or "Closes at noon".',
              'maxlength' => 60,
              'size' => 30,
            ],
            's2' => [
              'type' => 'select',
              'title' => 'Service 2 status',
              'options' => [
                '' => '- Not listed -',
                'open' => 'Open',
                'closed' => 'Closed',
                'delayed' => 'Delayed one day',
                'limited' => 'Limited hours',
                'changed' => 'Changed (explain in the text)',
              ],
              'default' => '',
            ],
            's2_text' => [
              'type' => 'text',
              'title' => 'Service 2 text (optional)',
              'description' => 'Replaces the status words, for example "Open, normal pickup" or "Closes at noon".',
              'maxlength' => 60,
              'size' => 30,
            ],
            's3' => [
              'type' => 'select',
              'title' => 'Service 3 status',
              'options' => [
                '' => '- Not listed -',
                'open' => 'Open',
                'closed' => 'Closed',
                'delayed' => 'Delayed one day',
                'limited' => 'Limited hours',
                'changed' => 'Changed (explain in the text)',
              ],
              'default' => '',
            ],
            's3_text' => [
              'type' => 'text',
              'title' => 'Service 3 text (optional)',
              'description' => 'Replaces the status words, for example "Open, normal pickup" or "Closes at noon".',
              'maxlength' => 60,
              'size' => 30,
            ],
            's4' => [
              'type' => 'select',
              'title' => 'Service 4 status',
              'options' => [
                '' => '- Not listed -',
                'open' => 'Open',
                'closed' => 'Closed',
                'delayed' => 'Delayed one day',
                'limited' => 'Limited hours',
                'changed' => 'Changed (explain in the text)',
              ],
              'default' => '',
            ],
            's4_text' => [
              'type' => 'text',
              'title' => 'Service 4 text (optional)',
              'description' => 'Replaces the status words, for example "Open, normal pickup" or "Closes at noon".',
              'maxlength' => 60,
              'size' => 30,
            ],
            's5' => [
              'type' => 'select',
              'title' => 'Service 5 status',
              'options' => [
                '' => '- Not listed -',
                'open' => 'Open',
                'closed' => 'Closed',
                'delayed' => 'Delayed one day',
                'limited' => 'Limited hours',
                'changed' => 'Changed (explain in the text)',
              ],
              'default' => '',
            ],
            's5_text' => [
              'type' => 'text',
              'title' => 'Service 5 text (optional)',
              'description' => 'Replaces the status words, for example "Open, normal pickup" or "Closes at noon".',
              'maxlength' => 60,
              'size' => 30,
            ],
            's6' => [
              'type' => 'select',
              'title' => 'Service 6 status',
              'options' => [
                '' => '- Not listed -',
                'open' => 'Open',
                'closed' => 'Closed',
                'delayed' => 'Delayed one day',
                'limited' => 'Limited hours',
                'changed' => 'Changed (explain in the text)',
              ],
              'default' => '',
            ],
            's6_text' => [
              'type' => 'text',
              'title' => 'Service 6 text (optional)',
              'description' => 'Replaces the status words, for example "Open, normal pickup" or "Closes at noon".',
              'maxlength' => 60,
              'size' => 30,
            ],
            'note' => [
              'type' => 'text',
              'title' => 'Note (optional)',
              'description' => 'Shown under the holiday name, for example "Observed".',
              'maxlength' => 120,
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
    foreach ($section['holidays'] as $i => $h) {
      if (HolidayScheduleData::isEmptyItem('holidays', $h)) {
        continue;
      }
      if ($h['end_date'] !== '' && $h['date'] !== '' && $h['end_date'] < $h['date']) {
        $errors["lists.holidays.$i.end_date"] = new TranslatableMarkup('Holiday @n: the last day cannot be before the date.', ['@n' => $i + 1]);
      }
      for ($s = 1; $s <= 6; $s++) {
        if ($h["s$s"] === 'changed' && $h["s{$s}_text"] === '') {
          $errors["lists.holidays.$i.s{$s}_text"] = new TranslatableMarkup('Holiday @n: explain the change for service @s in its text box.', ['@n' => $i + 1, '@s' => $s]);
        }
      }
    }
    if ($section['calendar_url'] !== '' && $section['calendar_text'] === '') {
      $errors['section.calendar_text'] = new TranslatableMarkup('Give the calendar link some text.');
    }
    $callout = trim(strip_tags((string) ($section['callout_body']['value'] ?? ''))) !== '';
    if ($callout && $section['callout_heading'] === '') {
      $errors['section.callout_heading'] = new TranslatableMarkup('Give the callout a heading.');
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
    $orphans = [];
    foreach ($section['holidays'] as $h) {
      if (HolidayScheduleData::isEmptyItem('holidays', $h)) {
        continue;
      }
      for ($s = 1; $s <= 6; $s++) {
        if (($h["s$s"] !== '' || $h["s{$s}_text"] !== '') && $section["service_$s"] === '') {
          $orphans[$s] = $s;
        }
      }
    }
    if ($orphans) {
      $notes[] = new TranslatableMarkup('Editor note: some holidays have a status for service @list, which has no name, so it is not shown. Visitors do not see this note.', ['@list' => implode(', ', $orphans)]);
    }
    $named = count(array_filter(array_map(fn($s) => $section["service_$s"], range(1, 6))));
    if ($named > 4) {
      $notes[] = new TranslatableMarkup('Editor note: more than 4 services can make the table crowded on laptops. Check the preview at different widths. Visitors do not see this note.');
    }
    if (!empty($section['hide_past'])) {
      $notes[] = new TranslatableMarkup('Editor note: past holidays are hidden. Remember to add next year\'s dates. Visitors do not see this note.');
    }
    return $notes;
  }

}
