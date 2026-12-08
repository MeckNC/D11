<?php

declare(strict_types=1);

namespace Drupal\volunteer_opportunities;

use Drupal\meck_component_base\ComponentColors;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Field definitions for the Volunteer opportunities editor form and settings.
 *
 * Field types: text, textarea, select, checkbox, date, number, url, email,
 * tel, media. Lists are repeating groups of fields. Every text field is
 * plain text (text or textarea), so pasted Word or Outlook formatting is
 * dropped.
 */
final class VolunteerSpec {

  /**
   * The form and settings definition.
   */
  public static function definition(): array {
    static $definition;
    return $definition ??= [
      'help' => 'Add each opportunity as a card. Category filter buttons are made from the categories you type. When spots fill up, the card says "Full" and offers the waitlist.',
      'groups' => [
        'intro' => [
          'title' => 'Title and intro',
          'open' => TRUE,
          'weight' => -50,
        ],
        'display' => [
          'title' => 'Filter, buttons and display',
          'open' => FALSE,
          'weight' => 50,
        ],
      ],
      'section' => [
        'heading' => [
          'type' => 'text',
          'title' => 'Title (optional)',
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
          'description' => 'For the page outline (the page title is H1). Each opportunity title uses the next level down.',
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
          'description' => 'Use when the page title already says it. When checked and the title field is empty, no heading is shown, not even the Admin label.',
          'default' => FALSE,
          'group' => 'intro',
        ],
        'intro' => [
          'type' => 'textarea',
          'title' => 'Intro (optional)',
          'rows' => 2,
          'maxlength' => 600,
          'description' => 'Plain text. Pasted text keeps no Word or Outlook formatting.',
          'group' => 'intro',
        ],
        'show_filter' => [
          'type' => 'checkbox',
          'title' => 'Show category filter buttons',
          'default' => TRUE,
          'description' => 'One button per category used below, plus "All". Shown only when there are 2 or more categories. The number of opportunities shown is announced to screen readers when a filter is chosen.',
          'group' => 'display',
        ],
        'filter_label' => [
          'type' => 'text',
          'title' => 'Filter label',
          'maxlength' => 80,
          'size' => 30,
          'default' => 'Filter by category',
          'group' => 'display',
        ],
        'columns' => [
          'type' => 'select',
          'title' => 'Cards per row on wide screens',
          'options' => [
            '3' => '3',
            '2' => '2',
            '1' => '1',
          ],
          'default' => '3',
          'description' => 'Cards stack to one per row on phones.',
          'group' => 'display',
        ],
        'when_full' => [
          'type' => 'select',
          'title' => 'When an opportunity is full',
          'options' => [
            'waitlist' => 'Show "Full" and a "Join waitlist" button',
            'full' => 'Show "Full" with no button',
            'hide' => 'Hide the card',
          ],
          'default' => 'waitlist',
          'group' => 'display',
        ],
        'signup_text' => [
          'type' => 'text',
          'title' => 'Sign-up button text',
          'maxlength' => 80,
          'size' => 30,
          'default' => 'Sign up',
          'description' => 'Screen readers also hear the opportunity name, for example "Sign up for Park cleanup day".',
          'group' => 'display',
        ],
        'waitlist_text' => [
          'type' => 'text',
          'title' => 'Waitlist button text',
          'maxlength' => 80,
          'size' => 30,
          'default' => 'Join waitlist',
          'group' => 'display',
        ],
        'hide_past' => [
          'type' => 'checkbox',
          'title' => 'Hide opportunities after their "Last day" date',
          'default' => TRUE,
          'description' => 'Each card with a "Last day" drops off the day after it (site time zone), without editing the page.',
          'group' => 'display',
        ],
        'empty_text' => [
          'type' => 'textarea',
          'title' => 'When there are no opportunities',
          'rows' => 2,
          'maxlength' => 400,
          'default' => 'There are no volunteer opportunities right now. Check back soon.',
          'description' => 'Leave empty to hide the block.',
          'group' => 'display',
        ],
        // Meck color picker (meck_component_base ComponentColors), not a plain
        // select of colors (CLAUDE.md).
        'accent' => ComponentColors::specField('accent', [
          'title' => 'Card accent color',
          'default' => 'primary-color-purple',
          'description' => 'The top border of each card and the spots bar. Decoration only; every fact is also in text.',
          'group' => 'display',
          // Older saved names (for example "faded-purple") map on read.
          'color_aliases' => TRUE,
          // Only these colors, so saved blocks render as before.
          'color_open' => FALSE,
        ], FALSE, ['primary-color-purple', 'primary-color-teal', 'secondary-color-logo-blue', 'secondary-color-green', 'secondary-color-gold', 'primary-color-poppy-red-adjusted']),
        // Meck color picker (meck_component_base ComponentColors), not a plain
        // select of colors (CLAUDE.md).
        'button_color' => ComponentColors::specField('button', [
          'title' => 'Button color',
          'default' => '',
          'description' => 'Sign up uses the Primary button; Join waitlist uses the Secondary (outline) button. Plain poppy red is not offered: no text on it reaches 4.5:1.',
          'group' => 'display',
          // Older saved names (for example "faded-purple") map on read.
          'color_aliases' => TRUE,
          // Only these colors, so saved blocks render as before.
          'color_open' => FALSE,
          'color_empty_label' => 'Theme color (no override)',
        ], TRUE, ['primary-color-purple', 'primary-color-teal', 'primary-color-poppy-red-adjusted', 'secondary-color-logo-blue', 'secondary-color-blue', 'secondary-color-gold', 'secondary-color-green', 'secondary-color-cool-gray', 'text-color-black', 'text-color-adjusted-cool-gray']),
        // Meck color picker (meck_component_base ComponentColors), not a plain
        // select of colors (CLAUDE.md).
        'background' => ComponentColors::specField('background', [
          'title' => 'Background',
          'default' => '',
          'group' => 'display',
          // Older saved names (for example "faded-purple") map on read.
          'color_aliases' => TRUE,
          // Only these colors, so saved blocks render as before.
          'color_open' => FALSE,
          'color_empty_label' => 'None (use the section background)',
        ], TRUE, ['color-white', 'color-faded-purple', 'color-overlay-gray']),
      ],
      'lists' => [
        'items' => [
          'label' => 'Opportunity',
          'plural' => 'Opportunities',
          'min' => 1,
          'max' => 40,
          'min_used' => 1,
          'fields' => [
            'title' => [
              'type' => 'text',
              'title' => 'Opportunity',
              'maxlength' => 150,
              'required' => TRUE,
              'description' => 'The card heading, for example "Park cleanup day".',
            ],
            'category' => [
              'type' => 'text',
              'title' => 'Category (optional)',
              'maxlength' => 60,
              'size' => 30,
              'description' => 'For the filter buttons. Type it the same way on every card, for example "Parks". Cards without a category show only under "All".',
            ],
            'department' => [
              'type' => 'text',
              'title' => 'Department (optional)',
              'maxlength' => 150,
            ],
            'summary' => [
              'type' => 'textarea',
              'title' => 'Short description (optional)',
              'rows' => 2,
              'maxlength' => 400,
              'description' => 'Plain text. One or two sentences.',
            ],
            'when' => [
              'type' => 'text',
              'title' => 'When (optional)',
              'maxlength' => 150,
              'description' => 'For example "Saturday, Nov. 7, 2026, 9 a.m. to noon" or "Tuesdays, 4 to 5 p.m." (AP Style).',
            ],
            'last_day' => [
              'type' => 'date',
              'title' => 'Last day (optional)',
              'description' => 'With "Hide opportunities after their Last day" on, the card is hidden the day after.',
            ],
            'commitment' => [
              'type' => 'text',
              'title' => 'Time commitment (optional)',
              'maxlength' => 150,
              'description' => 'For example "3 hours, one time".',
            ],
            'where' => [
              'type' => 'text',
              'title' => 'Where (optional)',
              'maxlength' => 200,
            ],
            'spots_total' => [
              'type' => 'number',
              'title' => 'Spots in total (optional)',
              'min' => 0,
              'max' => 9999,
              'description' => 'Leave empty to not show spots.',
            ],
            'spots_taken' => [
              'type' => 'number',
              'title' => 'Spots filled (optional)',
              'min' => 0,
              'max' => 9999,
              'description' => 'When filled equals the total, the card shows "Full".',
            ],
            'signup_url' => [
              'type' => 'url',
              'title' => 'Sign-up link',
              'maxlength' => 2048,
              'required' => TRUE,
              'description' => 'Required because the card\'s main button goes here, and a full card uses it for "Join waitlist" when there is no waitlist link. The sign-up form or page. Starts with /, #, https://, http://, mailto:.',
            ],
            'waitlist_url' => [
              'type' => 'url',
              'title' => 'Waitlist link (optional)',
              'maxlength' => 2048,
              'description' => 'Used when the opportunity is full. Leave empty to use the sign-up link.',
            ],
          ],
          'summary' => [
            'title',
            'category',
          ],
          'weight' => 0,
          'description' => 'Up to 40 opportunities.',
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
    foreach ($section['items'] ?? [] as $i => $d) {
      if (VolunteerData::isEmptyItem('items', $d)) {
        continue;
      }
      $total = $d['spots_total'];
      $taken = $d['spots_taken'];
      if ($taken !== '' && $total === '') {
        $errors["lists.items.$i.spots_total"] = new TranslatableMarkup('Opportunity @n: add the spots in total, or clear "Spots filled".', ['@n' => $i + 1]);
      }
      elseif ($taken !== '' && (int) $taken > (int) $total) {
        $errors["lists.items.$i.spots_taken"] = new TranslatableMarkup('Opportunity @n: spots filled (@taken) cannot be more than the spots in total (@total).', ['@n' => $i + 1, '@taken' => $taken, '@total' => $total]);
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
    $vague = '/^(click here|here|more|read more|learn more|link|go)$/i';
    foreach (['signup_text', 'waitlist_text'] as $key) {
      if (preg_match($vague, trim($section[$key] ?? ''))) {
        $notes[] = new TranslatableMarkup('Editor note: a button says "@t". Say what it does, for example "Sign up". Visitors do not see this note.', ['@t' => $section[$key]]);
      }
    }
    $cats = [];
    foreach ($section['items'] ?? [] as $d) {
      if (!VolunteerData::isEmptyItem('items', $d) && trim($d['category']) !== '') {
        $cats[mb_strtolower(trim($d['category']))][] = trim($d['category']);
      }
    }
    foreach ($cats as $variants) {
      if (count(array_unique($variants)) > 1) {
        $notes[] = new TranslatableMarkup('Editor note: the category is typed in different ways (@list). They are shown as one filter button. Visitors do not see this note.', ['@list' => implode(', ', array_unique($variants))]);
      }
    }
    if (count($cats) > 8 && !empty($section['show_filter'])) {
      $notes[] = new TranslatableMarkup('Editor note: @n categories make a long row of filter buttons. Think about fewer, broader categories. Visitors do not see this note.', ['@n' => count($cats)]);
    }
    return $notes;
  }

}
