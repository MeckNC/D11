<?php

declare(strict_types=1);

namespace Drupal\due_date_reminder;

use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\DisplayOptions;
use Drupal\meck_component_base\Heading;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Field definitions for the Due date reminder editor form and settings.
 *
 * Field types: text, textarea, select, checkbox, date, number, url, email,
 * tel, media, formatted. Lists are repeating groups of fields. A deadline's
 * Details and If you are late fields are formatted text (CKEditor 5, Full
 * HTML preferred); every other text field is plain text.
 */
final class DueDateSpec {

  /**
   * The form and settings definition.
   */
  public static function definition(): array {
    static $definition;
    return $definition ??= [
      'help' => 'Add each deadline with its due date. Visitors see the next upcoming deadline with how many days are left; passed deadlines drop off on their own. Dates use the site time zone.',
      'groups' => [
        'intro' => [
          'title' => 'Title and intro',
          'open' => TRUE,
          'weight' => -50,
        ],
        'display' => [
          'title' => 'Display',
          'open' => FALSE,
          'weight' => 50,
        ],
      ],
      // The six shared heading fields (meck_component_base 1.2.0) first.
      'section' => Heading::specFields('intro', ['maxlength' => 150]) + [
        'intro' => [
          'type' => 'textarea',
          'title' => 'Intro (optional)',
          'rows' => 2,
          'maxlength' => 600,
          'description' => 'One or two sentences under the title. Plain text: formatting pasted from Word or Outlook is dropped.',
          'group' => 'intro',
        ],
        'layout' => [
          'type' => 'select',
          'title' => 'Layout',
          'options' => [
            'card' => 'Full block (date tile, countdown and details)',
            'banner' => 'Compact banner (one line with the button)',
          ],
          'default' => 'card',
          'group' => 'display',
        ],
        // 1.1.4: MeckNC Colors palette (meck_component_base 1.4.2). Saved
        // as theme names; the 1.1.3 short names are mapped by
        // due_date_reminder_post_update_palette_colors() and on read.
        'color' => ComponentColors::specField('accent', [
          'title' => 'Accent color',
          'default' => 'primary-color-purple',
          'color_aliases' => TRUE,
          // 1.2.0: every visible palette group, kept to colors with 4.5:1
          // under white text.
          'color_text' => TRUE,
          'description' => 'The banner background, or the date tile and border of the full block. White text is easy to read on each color.',
          'group' => 'display',
        ], FALSE, DueDateRenderer::ACCENTS),
        'show_list' => [
          'type' => 'checkbox',
          'title' => 'Show the upcoming deadlines list',
          'default' => TRUE,
          'description' => 'Visitors see the deadlines after the next one, each with its days left. Full block only.',
          'group' => 'display',
        ],
        'list_max' => [
          'type' => 'number',
          'title' => 'How many upcoming deadlines to list',
          'default' => '4',
          'min' => 1,
          'max' => 12,
          'description' => 'From 1 to 12. Full block only.',
          'group' => 'display',
        ],
        'list_heading' => [
          'type' => 'text',
          'title' => 'Upcoming list heading (optional)',
          'default' => 'Coming up',
          'maxlength' => 80,
          'size' => 30,
          'description' => 'Leave empty to use "Coming up".',
          'group' => 'display',
        ],
        'late_label' => [
          'type' => 'text',
          'title' => 'Late information label (optional)',
          'default' => 'What if I\'m late?',
          'maxlength' => 80,
          'size' => 30,
          'description' => 'The name of the section that opens to show each deadline\'s "If you are late" text. Leave empty to use "What if I\'m late?".',
          'group' => 'display',
        ],
        'empty_text' => [
          'type' => 'textarea',
          'title' => 'When every deadline has passed (optional)',
          'rows' => 2,
          'maxlength' => 400,
          'default' => 'There are no upcoming deadlines right now. Check back for next year\'s dates.',
          'description' => 'Shown instead of the countdown. Leave empty to hide the block when every deadline has passed.',
          'group' => 'display',
        ],
        'button_color' => DisplayOptions::buttonColorField(['group' => 'display']),
        'background' => DisplayOptions::backgroundField(['group' => 'display']),
      ],
      'lists' => [
        'deadlines' => [
          'label' => 'Deadline',
          'plural' => 'Deadlines',
          'min' => 1,
          'max' => 24,
          'min_used' => 1,
          'fields' => [
            'label' => [
              'type' => 'text',
              'title' => 'Deadline name',
              'maxlength' => 150,
              'required' => TRUE,
              'description' => 'For example: Property tax bill. Shown as "Property tax bill is due".',
            ],
            'date' => [
              'type' => 'date',
              'title' => 'Due date',
              'required' => TRUE,
              'description' => 'Pick the date. Visitors see it written out, for example "Jan. 5, 2027".',
            ],
            'description' => [
              'type' => 'formatted',
              'title' => 'Details (optional)',
              'rows' => 4,
              // Full HTML (CKEditor 5) by default when the editor may use it,
              // otherwise the editor's first allowed format.
              'preferred_format' => 'full_html',
              // Saved before 1.1.0 as plain text: renders as before and opens
              // in the editor as the equivalent HTML.
              'legacy_plain' => TRUE,
              'description' => 'What visitors need to know, for example who gets the bill and how to pay. Link text should say where the link goes. Any heading here should be one level below the deadline name.',
            ],
            'pay_text' => [
              'type' => 'text',
              'title' => 'Primary button link text (optional)',
              'maxlength' => 60,
              'size' => 30,
              'description' => 'For example: Pay online',
            ],
            'pay_url' => [
              'type' => 'url',
              'title' => 'Primary button link (optional)',
              'maxlength' => 2048,
              'description' => 'A page on this site, or a full web address. For example: /tax-bills or https://www.mecknc.gov/.',
            ],
            'more_text' => [
              'type' => 'text',
              'title' => 'Secondary button link text (optional)',
              'maxlength' => 60,
              'size' => 30,
              'description' => 'For example: Other ways to pay',
            ],
            'more_url' => [
              'type' => 'url',
              'title' => 'Secondary button link (optional)',
              'maxlength' => 2048,
              'description' => 'A page on this site, or a full web address. On the compact banner it shows as a plain link. For example: /pay-in-person',
            ],
            'late' => [
              'type' => 'formatted',
              'title' => 'If you are late (optional)',
              'rows' => 5,
              'preferred_format' => 'full_html',
              'legacy_plain' => TRUE,
              'description' => 'Shown when visitors open the "What if I\'m late?" section. For example, the late fee and who to call. Any heading here should be one level below the deadline name.',
            ],
          ],
          'summary' => [
            'label',
            'date',
          ],
          // "Property tax bill – Jan. 5, 2027".
          'summary_join' => ' – ',
          'weight' => 0,
          'description' => 'Deadlines are sorted by date on the page, so the order here does not matter.',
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
    foreach ($section['deadlines'] ?? [] as $i => $d) {
      if (DueDateData::isEmptyItem('deadlines', $d)) {
        continue;
      }
      foreach (['pay' => 'Primary button', 'more' => 'Secondary button'] as $k => $what) {
        if ($d[$k . '_url'] !== '' && $d[$k . '_text'] === '') {
          $errors["lists.deadlines.$i.{$k}_text"] = new TranslatableMarkup('Deadline @n: @what link text: add the link text, or clear the link.', [
            '@n' => $i + 1,
            '@what' => new TranslatableMarkup($what),
          ]);
        }
        if ($d[$k . '_text'] !== '' && $d[$k . '_url'] === '') {
          $errors["lists.deadlines.$i.{$k}_url"] = new TranslatableMarkup('Deadline @n: @what link: add the link, or clear the link text.', [
            '@n' => $i + 1,
            '@what' => new TranslatableMarkup($what),
          ]);
        }
      }
    }
    $max = $section['list_max'] ?? '';
    if ($max !== '' && ((int) $max < 1 || (int) $max > 12)) {
      $errors['section.list_max'] = new TranslatableMarkup('How many upcoming deadlines to list: enter a number from 1 to 12.');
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
    $all = array_filter($section['deadlines'] ?? [], static fn (array $d): bool => !DueDateData::isEmptyItem('deadlines', $d));
    $today = DueDateRenderer::today()->format('Y-m-d');
    $left = array_filter($all, static fn (array $d): bool => $d['date'] >= $today);
    if ($all && !$left) {
      $notes[] = $section['empty_text'] !== ''
        ? new TranslatableMarkup('Editor note: every deadline has passed, so visitors see the "no upcoming deadlines" message. Add next year\'s dates. Visitors do not see this note.')
        : new TranslatableMarkup('Editor note: every deadline has passed and the "no upcoming deadlines" message is empty, so visitors see nothing. Add next year\'s dates. Visitors do not see this note.');
    }
    elseif (count($left) === 1 && count($all) > 1) {
      $notes[] = new TranslatableMarkup('Editor note: only one deadline is still ahead. Add the next dates so the reminder keeps working. Visitors do not see this note.');
    }
    foreach ($all as $i => $d) {
      foreach (['pay_text', 'more_text'] as $k) {
        if (preg_match('/^(click here|here|more|read more|learn more|link)$/i', trim($d[$k]))) {
          $notes[] = new TranslatableMarkup('Editor note: deadline @n has a link that says "@t". Say where it goes, for example "Pay your tax bill online". Visitors do not see this note.', ['@n' => $i + 1, '@t' => $d[$k]]);
        }
      }
    }
    return $notes;
  }

}
