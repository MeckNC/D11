<?php

declare(strict_types=1);

namespace Drupal\job_listings;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\ComponentColors;

/**
 * Field definitions for the Job openings editor form and settings.
 *
 * Field types: text, textarea, formatted, select, checkbox, date, number,
 * url, email, tel, media. Lists are repeating groups of fields.
 */
final class JobListingsSpec {

  /**
   * The form and settings definition.
   */
  public static function definition(): array {
    static $definition;
    return $definition ??= [
      'help' => 'Shows job openings with department and keyword filters. Choose the jobs feed (set by a site administrator at Configuration > Web services > Job listings feed) or type jobs in below. Never publish made-up jobs.',
      'groups' => [
        'intro' => [
          'title' => 'Heading and intro',
          'open' => TRUE,
          'weight' => -50,
        ],
        'origin' => [
          'title' => 'Where the jobs come from',
          'open' => TRUE,
          'weight' => -40,
        ],
        'filters' => [
          'title' => 'Filters',
          'open' => FALSE,
          'weight' => 20,
        ],
        'messages' => [
          'title' => 'Messages and links',
          'open' => FALSE,
          'weight' => 30,
        ],
        'display' => [
          'title' => 'Display',
          'open' => FALSE,
          'weight' => 50,
        ],
      ],
      'section' => [
        'heading' => [
          'type' => 'text',
          'title' => 'Title',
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
        // 1.0.9: MeckNC Colors palette picker (meck_component_base 1.4.2);
        // saved values stay the theme names.
        'heading_highlight' => ComponentColors::specField('highlight', [
          'title' => 'Highlight',
          'default' => '',
          'group' => 'intro',
        ]),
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
        'source' => [
          'type' => 'select',
          'title' => 'Jobs',
          'options' => [
            'feed' => 'From the jobs feed',
            'manual' => 'Typed in below',
          ],
          'default' => 'feed',
          'group' => 'origin',
        ],
        'department_only' => [
          'type' => 'text',
          'title' => 'Only this department (optional)',
          'description' => 'For a department page. Must match the department name in the feed exactly. The department filter is then hidden.',
          'maxlength' => 120,
          'group' => 'origin',
        ],
        'limit' => [
          'type' => 'number',
          'title' => 'Most jobs to show',
          'min' => 1,
          'max' => 200,
          'default' => '100',
          'group' => 'origin',
        ],
        'sort' => [
          'type' => 'select',
          'title' => 'Order',
          'options' => [
            'closes' => 'Closing soonest first',
            'title' => 'Job title A to Z',
            'source' => 'Feed or entered order',
          ],
          'default' => 'closes',
          'group' => 'origin',
        ],
        'hide_closed' => [
          'type' => 'checkbox',
          'title' => 'Hide jobs whose closing date has passed',
          'default' => TRUE,
          'group' => 'origin',
        ],
        'show_filters' => [
          'type' => 'checkbox',
          'title' => 'Show the filters',
          'default' => TRUE,
          'group' => 'filters',
        ],
        'filter_heading' => [
          'type' => 'text',
          'title' => 'Filter heading',
          'default' => 'Filter jobs',
          'required' => TRUE,
          'maxlength' => 60,
          'size' => 30,
          'group' => 'filters',
        ],
        'dept_label' => [
          'type' => 'text',
          'title' => 'Department label',
          'default' => 'Department',
          'required' => TRUE,
          'maxlength' => 40,
          'size' => 30,
          'group' => 'filters',
        ],
        'all_label' => [
          'type' => 'text',
          'title' => 'All departments option',
          'default' => 'All departments',
          'required' => TRUE,
          'maxlength' => 40,
          'size' => 30,
          'group' => 'filters',
        ],
        'keyword_label' => [
          'type' => 'text',
          'title' => 'Keyword label',
          'default' => 'Keyword',
          'required' => TRUE,
          'maxlength' => 40,
          'size' => 30,
          'group' => 'filters',
        ],
        'keyword_hint' => [
          'type' => 'text',
          'title' => 'Keyword hint (optional)',
          'default' => 'For example: analyst, nurse',
          'maxlength' => 100,
          'group' => 'filters',
        ],
        'button' => [
          'type' => 'text',
          'title' => 'Button text',
          'default' => 'Show jobs',
          'required' => TRUE,
          'maxlength' => 30,
          'size' => 20,
          'group' => 'filters',
        ],
        'view_text' => [
          'type' => 'text',
          'title' => 'Job link text',
          'default' => 'View job',
          'required' => TRUE,
          'maxlength' => 30,
          'size' => 20,
          'description' => 'Screen readers also hear the job title.',
          'group' => 'messages',
        ],
        'no_match' => [
          'type' => 'text',
          'title' => 'No matching jobs message',
          'default' => 'No jobs match your filters. Try another department or keyword.',
          'required' => TRUE,
          'maxlength' => 200,
          'group' => 'messages',
        ],
        'empty_text' => [
          'type' => 'text',
          'title' => 'No openings message',
          'default' => 'There are no job openings right now. Please check back soon.',
          'required' => TRUE,
          'maxlength' => 200,
          'group' => 'messages',
        ],
        'error' => [
          'type' => 'text',
          'title' => 'Feed unavailable message',
          'default' => 'Job openings cannot be shown right now. Please try again later.',
          'required' => TRUE,
          'maxlength' => 200,
          'group' => 'messages',
        ],
        'all_text' => [
          'type' => 'text',
          'title' => 'Jobs site link text',
          'default' => 'See all openings on the jobs site',
          'maxlength' => 100,
          'group' => 'messages',
        ],
        'all_url' => [
          'type' => 'url',
          'title' => 'Jobs site link URL (optional)',
          'description' => 'Also shown with the feed unavailable message.',
          'maxlength' => 2048,
          'group' => 'messages',
        ],
        'note' => [
          'type' => 'text',
          'title' => 'Footnote (optional)',
          'maxlength' => 255,
          'group' => 'display',
        ],
        // 1.0.9: MeckNC Colors palette picker (meck_component_base 1.4.2);
        // saved values stay the theme names.
        'background' => ComponentColors::specField('background', [
          'title' => 'Background color',
          'default' => 'color-faded-purple',
          'group' => 'display',
        ], TRUE, [
          'color-faded-purple',
          'color-overlay-gray',
          'color-white',
        ]),
        // 1.0.9: MeckNC Colors palette picker (meck_component_base 1.4.2);
        // saved values stay the theme names.
        'accent' => ComponentColors::specField('accent', [
          'title' => 'Accent color',
          'default' => 'primary-color-purple',
          'description' => 'Color of the bars and borders.',
          'group' => 'display',
        ], FALSE, [
          'primary-color-purple',
          'primary-color-teal',
          'primary-color-poppy-red',
          'primary-color-poppy-red-adjusted',
        ]),
      ],
      'lists' => [
        'jobs' => [
          'label' => 'Job',
          'plural' => 'Jobs typed in (used only when "Typed in below" is chosen)',
          'max' => 100,
          'min' => 1,
          'min_used' => 0,
          'summary' => ['title', 'department'],
          'weight' => 10,
          'fields' => [
            'title' => [
              'type' => 'text',
              'title' => 'Job title',
              'required' => TRUE,
              'maxlength' => 150,
            ],
            'department' => [
              'type' => 'text',
              'title' => 'Department (optional)',
              'maxlength' => 120,
            ],
            'job_type' => [
              'type' => 'select',
              'title' => 'Job type (optional)',
              'options' => [
                '' => '- None -',
                'Full time' => 'Full time',
                'Part time' => 'Part time',
                'Temporary' => 'Temporary',
                'Seasonal' => 'Seasonal',
                'Internship' => 'Internship',
              ],
              'default' => '',
            ],
            'salary' => [
              'type' => 'text',
              'title' => 'Salary (optional)',
              'description' => 'For example "$68,000 – $85,000 a year".',
              'maxlength' => 100,
            ],
            'closes' => [
              'type' => 'date',
              'title' => 'Closing date (optional)',
              'description' => 'Leave empty for "Open until filled".',
            ],
            'description' => [
              'type' => 'textarea',
              'title' => 'Short description (optional)',
              'description' => 'Plain text, up to 300 characters. Shown on the card under the closing date.',
              'maxlength' => 300,
              'rows' => 3,
              'counter' => TRUE,
            ],
            'url' => [
              'type' => 'url',
              'title' => 'Job posting URL',
              'required' => TRUE,
              'maxlength' => 2048,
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
    if ($section['source'] === 'manual') {
      $used = array_filter($section['jobs'], fn($j) => !JobListingsData::isEmptyItem('jobs', $j));
      if (!$used) {
        $errors['lists.jobs.0.title'] = new TranslatableMarkup('Add at least one job, or choose "From the jobs feed".');
      }
    }
    if ($section['all_url'] !== '' && $section['all_text'] === '') {
      $errors['section.all_text'] = new TranslatableMarkup('Give the jobs site link some text.');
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
    if ($section['source'] === 'feed') {
      $url = trim((string) \Drupal::config('job_listings.settings')->get('feed_url'));
      if ($url === '') {
        $notes[] = new TranslatableMarkup('Editor note: no jobs feed is set yet, so visitors see the "feed unavailable" message. A site administrator sets it at Configuration > Web services > Job listings feed, or choose "Typed in below". Visitors do not see this note.');
      }
    }
    elseif ($section['department_only'] !== '') {
      $notes[] = new TranslatableMarkup('Editor note: only jobs in "@dept" are shown. Visitors do not see this note.', ['@dept' => $section['department_only']]);
    }
    return $notes;
  }

}
