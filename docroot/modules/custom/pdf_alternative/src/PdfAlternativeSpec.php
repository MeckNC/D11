<?php

declare(strict_types=1);

namespace Drupal\pdf_alternative;

use Drupal\meck_component_base\ComponentColors;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Field definitions for the Accessible PDF alternative editor form and settings.
 *
 * Field types: text, textarea, formatted, select, checkbox, date, number,
 * url, email, tel, media. Lists are repeating groups of fields.
 */
final class PdfAlternativeSpec {

  /**
   * The form and settings definition.
   */
  public static function definition(): array {
    static $definition;
    return $definition ??= [
      'help' => 'Paste the PDF text into "Document text" and use Heading 2 for each main section. The "On this page" list is built from those headings.',
      'groups' => [
        'doc' => [
          'title' => 'Document',
          'open' => TRUE,
          'weight' => -50,
        ],
        'formats' => [
          'title' => 'Other formats panel',
          'open' => TRUE,
          'weight' => 10,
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
          'title' => 'Document title',
          'description' => 'For example "Stormwater fee credit guide".',
          'maxlength' => 200,
          'group' => 'doc',
          'required' => TRUE,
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
          'description' => 'For the page outline (the page title is H1). Headings in the document text are moved down to sit under the title (Heading 2 becomes Heading 3 when the title is H2).',
          'group' => 'doc',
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
          'group' => 'doc',
        ],
        // Meck color picker (meck_component_base ComponentColors), not a plain
        // select of colors (CLAUDE.md).
        'heading_highlight' => ComponentColors::specField('highlight', [
          'title' => 'Highlight',
          'default' => '',
          'group' => 'doc',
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
          'group' => 'doc',
        ],
        'tag' => [
          'type' => 'text',
          'title' => 'Tag next to the title (optional)',
          'maxlength' => 40,
          'size' => 30,
          'group' => 'doc',
        ],
        'summary' => [
          'type' => 'textarea',
          'title' => 'Summary (optional)',
          'rows' => 2,
          'maxlength' => 600,
          'group' => 'doc',
        ],
        'badge' => [
          'type' => 'text',
          'title' => 'Badge',
          'default' => 'Web version of the PDF',
          'description' => 'Leave empty to hide.',
          'maxlength' => 60,
          'group' => 'doc',
        ],
        'published' => [
          'type' => 'date',
          'title' => 'Published (optional)',
          'group' => 'doc',
        ],
        'updated' => [
          'type' => 'date',
          'title' => 'Updated (optional)',
          'group' => 'doc',
        ],
        'department' => [
          'type' => 'text',
          'title' => 'Department (optional)',
          'maxlength' => 150,
          'group' => 'doc',
        ],
        'body' => [
          'type' => 'formatted',
          'title' => 'Document text',
          'description' => 'Use Heading 2 for main sections and Heading 3 below them. Use real lists and tables, not typed dashes or spaces.',
          'rows' => 14,
          'required' => TRUE,
          'group' => 'doc',
        ],
        'toc' => [
          'type' => 'checkbox',
          'title' => 'Show "On this page" links to each Heading 2',
          'description' => 'Shown when there are at least 2 Heading 2s.',
          'default' => TRUE,
          'group' => 'doc',
        ],
        'toc_heading' => [
          'type' => 'text',
          'title' => '"On this page" heading',
          'default' => 'On this page',
          'maxlength' => 60,
          'group' => 'doc',
        ],
        'formats_heading' => [
          'type' => 'text',
          'title' => 'Panel heading',
          'default' => 'Other formats',
          'maxlength' => 60,
          'group' => 'formats',
        ],
        'formats_intro' => [
          'type' => 'text',
          'title' => 'Panel text',
          'default' => 'You are reading the web version. The original file has the same content.',
          'maxlength' => 255,
          'group' => 'formats',
        ],
        'file_text' => [
          'type' => 'text',
          'title' => 'Download link text',
          'default' => 'Download the original',
          'maxlength' => 100,
          'group' => 'formats',
        ],
        'file_url' => [
          'type' => 'url',
          'maxlength' => 2048,
          'title' => 'Original file URL',
          'description' => 'The PDF in the file system or DAM, for example /sites/default/files/guide.pdf.',
          'group' => 'formats',
        ],
        'file_info' => [
          'type' => 'text',
          'title' => 'File type and size',
          'description' => 'For example "PDF, 2.3 MB". Shown in brackets after the link text.',
          'maxlength' => 40,
          'size' => 20,
          'group' => 'formats',
        ],
        'request_text' => [
          'type' => 'text',
          'title' => 'Request link text',
          'default' => 'Request another format',
          'maxlength' => 100,
          'group' => 'formats',
        ],
        'request_url' => [
          'type' => 'url',
          'maxlength' => 2048,
          'title' => 'Request link URL',
          'description' => 'A request form (/path or https://...) or mailto:address.',
          'group' => 'formats',
        ],
        'request_note' => [
          'type' => 'text',
          'title' => 'Note under the request link',
          'default' => 'Large print, Braille, audio or another language.',
          'maxlength' => 255,
          'group' => 'formats',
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
      'lists' => [],
    ];
  }

  /**
   * Extra validation.
   */
  public static function validate(array $section): array {
    $errors = [];
    if ($section['file_url'] !== '' && $section['file_text'] === '') {
      $errors['section.file_text'] = new TranslatableMarkup('Give the download link some text.');
    }
    if ($section['request_url'] !== '' && $section['request_text'] === '') {
      $errors['section.request_text'] = new TranslatableMarkup('Give the request link some text.');
    }
    if ($section['published'] !== '' && $section['updated'] !== '' && $section['updated'] < $section['published']) {
      $errors['section.updated'] = new TranslatableMarkup('The updated date cannot be before the published date.');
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
    if ($section['file_url'] === '') {
      $notes[] = new TranslatableMarkup('Editor note: no original file URL, so there is no download link. Visitors do not see this note.');
    }
    if ($section['request_url'] === '') {
      $notes[] = new TranslatableMarkup('Editor note: add a "Request another format" link so people can ask for large print, Braille or audio. Visitors do not see this note.');
    }
    $body = (string) ($section['body']['value'] ?? '');
    if ($body !== '' && !preg_match('/<h2[\s>]/i', $body)) {
      $notes[] = new TranslatableMarkup('Editor note: the document text has no Heading 2s. Use headings for each section so people can skim and jump. Visitors do not see this note.');
    }
    if (preg_match('/<(h[1-6])[^>]*>\s*<\/\1>/i', $body)) {
      $notes[] = new TranslatableMarkup('Editor note: the document text has an empty heading. Visitors do not see this note.');
    }
    if (preg_match('/<p[^>]*>\s*(?:[-*•]|\d+[.)])\s/u', $body)) {
      $notes[] = new TranslatableMarkup('Editor note: some paragraphs start with a typed bullet or number. Use the list buttons instead. Visitors do not see this note.');
    }
    return $notes;
  }

}
