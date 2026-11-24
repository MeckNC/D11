<?php

declare(strict_types=1);

namespace Drupal\faq_list;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\DisplayOptions;

/**
 * Field definitions for the FAQ list (all answers visible) editor form and settings.
 *
 * Field types: text, textarea, select, checkbox, date, number, url, email,
 * tel, media, formatted. Lists are repeating groups of fields. Answers are
 * formatted text (CKEditor 5, Full HTML preferred); every other text field
 * is plain text (text or textarea), so pasted Word or Outlook formatting is
 * dropped there.
 */
final class FaqListSpec {

  /**
   * The form and settings definition.
   */
  public static function definition(): array {
    static $definition;
    return $definition ??= [
      'help' => 'Frequently asked questions with every answer visible (not an accordion): a filter box, topic jump links and Back to top links. Questions with the same topic are grouped under a topic heading, in the order the topics first appear.',
      'groups' => [
        'intro' => [
          'title' => 'Title and intro',
          'open' => TRUE,
          'weight' => -50,
        ],
        'tools' => [
          'title' => 'Filter and topic links',
          'open' => FALSE,
          'weight' => 20,
        ],
        'help' => [
          'title' => 'Help link and structured data',
          'open' => FALSE,
          'weight' => 30,
        ],
        'display' => [
          'title' => 'Colors and background',
          'open' => FALSE,
          'weight' => 50,
        ],
      ],
      'section' => [
        'heading' => [
          'type' => 'text',
          'title' => 'Title (optional)',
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
          'description' => 'For the page outline (the page title is H1). Topic headings use the next level down and questions the level below that, for example H2 title, H3 topics, H4 questions.',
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
        // 1.2.3: MeckNC Colors palette picker (meck_component_base 1.4.2);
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
          'description' => 'When checked and the title field is empty, no heading is shown, not even the block Title.',
          'default' => FALSE,
          'group' => 'intro',
        ],
        'intro' => [
          'type' => 'textarea',
          'title' => 'Intro (optional)',
          'rows' => 2,
          'maxlength' => 500,
          'description' => 'Plain text, shown under the heading. Pasted text keeps no Word or Outlook formatting.',
          'group' => 'intro',
        ],
        'reviewed' => [
          'type' => 'date',
          'title' => 'Last reviewed (optional)',
          'description' => 'Shown under the intro as "Last reviewed: DATE". Leave empty to hide.',
          'group' => 'intro',
        ],
        'show_filter' => [
          'type' => 'checkbox',
          'title' => 'Show the "Filter questions" box',
          'default' => TRUE,
          'description' => 'Shows only the questions whose question, answer or topic contains every typed word. Needs JavaScript; without it every question shows.',
          'group' => 'tools',
        ],
        'filter_label' => [
          'type' => 'text',
          'title' => 'Filter box label',
          'maxlength' => 60,
          'default' => 'Filter questions',
          'group' => 'tools',
        ],
        'filter_hint' => [
          'type' => 'text',
          'title' => 'Filter box hint',
          'maxlength' => 200,
          'default' => 'Shows only questions or answers that contain your words. Filters this list only.',
          'description' => 'Say that this is not a site search.',
          'group' => 'tools',
        ],
        'none_text' => [
          'type' => 'text',
          'title' => 'No match message',
          'maxlength' => 200,
          'default' => 'No questions match. Try a different word.',
          'description' => 'Followed by a "Clear the filter" button and the help link below, when there is one.',
          'group' => 'tools',
        ],
        'show_topics' => [
          'type' => 'checkbox',
          'title' => 'Show topic jump links',
          'default' => TRUE,
          'description' => 'A row of links to each topic with its question count. Shown when there are 2 or more topics.',
          'group' => 'tools',
        ],
        'show_top' => [
          'type' => 'checkbox',
          'title' => 'Show "Back to top" links',
          'default' => TRUE,
          'description' => 'After each topic, a link back to the top of this FAQ (the title, filter and topic links).',
          'group' => 'tools',
        ],
        'deep_links' => [
          'type' => 'checkbox',
          'title' => 'Link to each question (deep links and "Copy link" buttons)',
          'default' => TRUE,
          // Blocks saved before 1.1.0 have no value; they get the default.
          'default_if_missing' => TRUE,
          'description' => 'Each question gets a web address made from its text, for example /page#faq-how-do-i-appeal. Opening that address scrolls to the question and moves focus to it. A "Copy link" button next to each question copies the address. Changing a question\'s text changes its address.',
          'group' => 'tools',
        ],
        'help_text' => [
          'type' => 'text',
          'title' => 'Help text (optional)',
          'maxlength' => 200,
          'default' => 'Didn’t find your answer?',
          'description' => 'Shown under the last question with the help button, for example "Didn’t find your answer?".',
          'group' => 'help',
        ],
        'help_link_text' => [
          'type' => 'text',
          'title' => 'Help button text (optional)',
          'maxlength' => 60,
          'default' => 'Contact us',
          'group' => 'help',
        ],
        'help_link_url' => [
          'type' => 'url',
          'title' => 'Help button link (optional)',
          'maxlength' => 2048,
          'description' => 'For example "/contact". Leave empty for no help text or button. Starts with /, #, https://, http:// or mailto:.',
          'group' => 'help',
        ],
        'jsonld' => [
          'type' => 'checkbox',
          'title' => 'Add FAQPage structured data (JSON-LD)',
          'default' => FALSE,
          'description' => 'Adds the questions and answers to the page head as schema.org FAQPage data for search engines. Use it for at most one FAQ per page, and only when the page is mainly an FAQ.',
          'group' => 'help',
        ],
        // 1.2.3: MeckNC Colors palette picker (meck_component_base 1.4.2);
        // saved values stay the theme names.
        'button_color' => DisplayOptions::buttonColorField([
          'title' => 'Help button color',
          'default' => '',
          'description' => 'The help button uses the Secondary (outline) style. Plain poppy red is not offered: no text on it reaches 4.5:1.',
          'group' => 'display',
        ]),
        // 1.2.3: MeckNC Colors palette picker (meck_component_base 1.4.2);
        // saved values stay the theme names.
        'background' => DisplayOptions::backgroundField([
          'title' => 'Background',
          'default' => '',
          'group' => 'display',
        ]),
      ],
      'lists' => [
        'questions' => [
          'label' => 'Question',
          'plural' => 'Questions',
          'min' => 1,
          'max' => 150,
          'min_used' => 1,
          'weight' => -10,
          'description' => 'Questions with the same topic (typed the same way) are grouped together. Leave every topic empty for one list with no topic headings. Answers are rich text: use the editor toolbar for bold, links and bulleted or numbered lists.',
          'summary' => [
            'question',
            'topic',
          ],
          'fields' => [
            'topic' => [
              'type' => 'text',
              'title' => 'Topic (optional)',
              'maxlength' => 100,
              'description' => 'For example "Property taxes".',
            ],
            'question' => [
              'type' => 'text',
              'title' => 'Question',
              'maxlength' => 300,
              'required' => TRUE,
              'description' => 'Write it the way a resident would ask it, for example "When are property taxes due?".',
            ],
            'answer' => [
              'type' => 'formatted',
              'title' => 'Answer',
              'rows' => 6,
              'required' => TRUE,
              // Preferred (default) text format when the editor may use it.
              // Otherwise the editor's first allowed format is used.
              'preferred_format' => 'full_html',
              // Answers saved before 1.2.0 are plain strings. They render as
              // before and open in the editor as the equivalent HTML.
              'legacy_plain' => TRUE,
              'description' => 'Lead with the answer, in plain language. Rich text: use the toolbar for bold, links and lists. Link text should say where the link goes (not "click here"). Do not use headings inside an answer; the question is already a heading.',
            ],
          ],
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
    if (trim((string) ($section['help_link_url'] ?? '')) !== '' && trim((string) ($section['help_link_text'] ?? '')) === '') {
      $errors['section.help_link_text'] = new TranslatableMarkup('Add the help button text, or clear the help button link.');
    }
    $seen = [];
    foreach (array_values($section['questions'] ?? []) as $i => $q) {
      $text = mb_strtolower(trim((string) ($q['question'] ?? '')));
      if ($text === '') {
        continue;
      }
      if (isset($seen[$text])) {
        $errors["lists.questions.$i.question"] = new TranslatableMarkup('This question is already in the list (question @n). Remove one or reword it.', ['@n' => $seen[$text] + 1]);
      }
      else {
        $seen[$text] = $i;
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
    $topics = [];
    $untopiced = 0;
    foreach ($section['questions'] ?? [] as $q) {
      if (FaqListData::isEmptyItem('questions', $q)) {
        continue;
      }
      $t = trim((string) $q['topic']);
      if ($t === '') {
        $untopiced++;
      }
      else {
        $topics[mb_strtolower($t)][$t] = TRUE;
      }
    }
    foreach ($topics as $variants) {
      if (count($variants) > 1) {
        $notes[] = new TranslatableMarkup('Editor note: the topic is typed in different ways (@v). They are grouped together under the first one. Visitors do not see this note.', ['@v' => implode(', ', array_keys($variants))]);
      }
    }
    if ($topics && $untopiced) {
      $notes[] = new TranslatableMarkup('Editor note: @n question(s) have no topic, so they show under "Other questions". Visitors do not see this note.', ['@n' => $untopiced]);
    }
    if (count($topics) === 1 && !$untopiced) {
      $notes[] = new TranslatableMarkup('Editor note: every question has the same topic. Leave the topic empty when there is only one, or the topic heading repeats the title. Visitors do not see this note.');
    }
    if (!empty($section['jsonld'])) {
      $notes[] = new TranslatableMarkup('Editor note: FAQPage structured data is on. Use it for one FAQ per page, only when the page is mainly an FAQ. Visitors do not see this note.');
    }
    return $notes;
  }

}
