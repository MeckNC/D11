<?php

declare(strict_types=1);

namespace Drupal\interactive_timeline;

use Drupal\meck_component_base\AltText;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\Heading;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Field definitions for the Interactive timeline editor form and settings.
 *
 * Field types: text, textarea, formatted, select, checkbox, date, number,
 * url, email, tel, media. Lists are repeating groups of fields.
 */
final class TimelineSpec {

  /**
   * The form and settings definition.
   */
  public static function definition(): array {
    static $definition;
    return $definition ??= [
      'help' => 'Each entry is one point in time. Entries show in the order listed here (oldest first is usual). Without JavaScript every entry shows as a plain ordered list.',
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
      // The six shared heading fields (meck_component_base), then this
      // component's own fields.
      'section' => Heading::specFields('intro', ['maxlength' => 150]) + [
        'intro' => [
          'type' => 'formatted',
          'title' => 'Intro (optional)',
          'rows' => 3,
          'group' => 'intro',
        ],
        'layout' => [
          'type' => 'select',
          'title' => 'Layout',
          'options' => [
            'vertical' => 'Vertical: entries alternate along a line that fills as you scroll',
            'horizontal' => 'Horizontal: pick a year; one entry shows at a time (stacked list on phones)',
          ],
          'default' => 'vertical',
          'group' => 'display',
        ],
        'collapse_more' => [
          'type' => 'checkbox',
          'title' => 'Vertical layout: hide "More detail" behind a Read more button',
          'description' => 'The text stays on the page; it is only collapsed once JavaScript runs.',
          'default' => TRUE,
          'group' => 'display',
        ],
        'animate' => [
          'type' => 'checkbox',
          'title' => 'Use motion (scroll reveal, line fill, dot pulse, slide fade)',
          'description' => 'Always off for visitors who ask their device for reduced motion.',
          'default' => TRUE,
          'group' => 'display',
        ],
        // 1.0.18: MeckNC Colors palette (meck_component_base 1.4.2), saved as
        // theme names ('' = none, color-white, color-faded-purple). The
        // older none / white / faded-purple values are mapped by the post
        // update and on read; the markup is unchanged.
        'background' => ComponentColors::specField('background', [
          'title' => 'Background',
          'default' => '',
          'color_aliases' => TRUE,
          'group' => 'display',
        ], TRUE, TimelineRenderer::BACKGROUNDS_OFFERED),
        // 1.0.13: the entry the horizontal layout opens on.
        'start' => [
          'type' => 'number',
          'title' => 'Horizontal layout: open on entry',
          'description' => 'The entry shown first. On phones every entry is listed, so this has no effect there.',
          'min' => 1,
          'max' => 30,
          'group' => 'display',
        ],
      ],
      'lists' => [
        'entries' => [
          'label' => 'Entry',
          'plural' => 'Timeline entries',
          'max' => 30,
          'min' => 1,
          'min_used' => 2,
          'summary' => ['date_label', 'title'],
          'weight' => 10,
          'fields' => [
            'date_label' => [
              'type' => 'text',
              'title' => 'Date shown',
              'description' => 'Short, for example "1927", "Spring 2025" or "March 2026". Up to 12 characters fit the dot.',
              'required' => TRUE,
              'maxlength' => 24,
              'size' => 20,
            ],
            'datetime' => [
              'type' => 'text',
              'title' => 'Exact date for screen readers and search (optional)',
              'description' => 'For the HTML time element: 1927, 2025-03 or 2025-03-14. Filled from "Date shown" when that is a plain year.',
              'maxlength' => 10,
              'size' => 12,
            ],
            'title' => [
              'type' => 'text',
              'title' => 'Entry title',
              'required' => TRUE,
              'maxlength' => 150,
            ],
            'summary' => [
              'type' => 'formatted',
              'title' => 'Summary',
              'description' => 'One or two sentences. Always visible.',
              'rows' => 3,
              // Saved before 1.0.6 as a plain string: converted on read.
              'legacy_plain' => TRUE,
            ],
            'more' => [
              'type' => 'formatted',
              'title' => 'More detail (optional)',
              'rows' => 3,
            ],
            'image' => [
              'type' => 'media',
              'title' => 'Image (optional)',
            ],
            // The shared "Alternative text" choice (meck_component_base AltText).
            'image_alt' => [
              'type' => 'radios',
              'title' => 'Alternative text',
              'options' => [
                'media' => "Use the image's own alt text",
                'decorative' => 'Decorative: the text next to it already says it',
                'custom' => 'Write alt text for this block only',
              ],
              'default' => 'media',
              'description' => 'What a screen reader says for the image.',
            ],
            'image_alt_text' => [
              'type' => 'text',
              'title' => 'Alt text for this block',
              'maxlength' => 300,
              'description' => 'Say what the image shows and why it is here, in a short sentence.',
            ],
            'caption' => [
              'type' => 'text',
              'title' => 'Image caption (optional)',
              'maxlength' => 255,
            ],
            'link_text' => [
              'type' => 'text',
              'title' => 'Link text (optional)',
              'description' => 'Say where it goes, for example "Greenway master plan, 1992 (PDF, 3.4 MB)".',
              'maxlength' => 150,
            ],
            'link_url' => [
              'type' => 'url',
              'title' => 'Link URL',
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
    foreach ($section['entries'] as $i => $e) {
      if (TimelineData::isEmptyItem('entries', $e)) {
        continue;
      }
      if ($e['image'] !== '') {
        $alt_error = AltText::error((string) ($e['image_alt'] ?? ''), (string) ($e['image_alt_text'] ?? ''), AltText::mediaAlt(AltText::loadMedia((string) $e['image'])), TRUE);
        if ($alt_error) {
          $errors["lists.entries.$i.image_alt"] = new TranslatableMarkup('Entry @n: @message', [
            '@n' => $i + 1,
            '@message' => $alt_error,
          ]);
        }
      }
      if (($e['link_text'] === '') !== ($e['link_url'] === '')) {
        $errors["lists.entries.$i." . ($e['link_text'] === '' ? 'link_text' : 'link_url')] = new TranslatableMarkup('Entry @n: give the link both text and a URL, or neither.', ['@n' => $i + 1]);
      }
      if ($e['datetime'] !== '' && !preg_match('/^\d{4}(-\d{2}(-\d{2})?)?$/', $e['datetime'])) {
        $errors["lists.entries.$i.datetime"] = new TranslatableMarkup('Entry @n: the machine-readable date must look like 1927, 2025-03 or 2025-03-14.', ['@n' => $i + 1]);
      }
      if ($e['caption'] !== '' && $e['image'] === '') {
        $errors["lists.entries.$i.caption"] = new TranslatableMarkup('Entry @n: a caption needs an image.', ['@n' => $i + 1]);
      }
    }
    return $errors;
  }

  /**
   * Alters the editor form.
   */
  public static function alterElement(array &$element, array $section): void {
    // 1.0.15: the shared "Alternative text" radios under each image.
    $group = static::definition()['lists']['entries']['group'] ?? NULL;
    foreach ($section['entries'] ?? [] as $i => $e) {
      $box = &$element;
      if ($group) {
        $box = &$element[$group];
      }
      if (isset($box['entries']['items'][$i]['image_alt'], $box['entries']['items'][$i]['image_alt_text'])) {
        $picked = AltText::loadMedia((string) ($e['image'] ?? ''));
        AltText::decorate($box['entries']['items'][$i]['image_alt'], $box['entries']['items'][$i]['image_alt_text'], AltText::mediaAlt($picked), implode('-', $element['#parents'] ?? []) . '-entry-' . $i, $picked !== NULL);
      }
      unset($box);
    }
    // "Open on entry": pick from the entry titles, not a number.
    if (isset($element['display']['start'])) {
      $options = ['' => (string) new TranslatableMarkup('- The first entry -')];
      foreach ($section['entries'] ?? [] as $i => $e) {
        $name = trim(((string) ($e['date_label'] ?? '')) . ' ' . ((string) ($e['title'] ?? '')));
        if ($name !== '') {
          $options[(string) ($i + 1)] = (string) new TranslatableMarkup('@n. @name', [
            '@n' => $i + 1,
            '@name' => mb_strimwidth($name, 0, 60, '…'),
          ]);
        }
      }
      $start = $element['display']['start'];
      $element['display']['start'] = [
        '#type' => 'select',
        '#title' => $start['#title'],
        '#description' => $start['#description'] ?? NULL,
        '#options' => $options,
        '#default_value' => isset($options[(string) ($section['start'] ?? '')]) ? (string) $section['start'] : '',
        '#weight' => $start['#weight'] ?? 0,
      ];
    }
  }

  /**
   * Editor notes for the Layout Builder preview.
   */
  public static function editorNotes(array $section): array {
    $notes = [];
    if (!empty($section['heading_none'])) {
      $notes[] = new TranslatableMarkup('Editor note: "No heading" is checked, so screen readers hear the timeline as "Timeline". To name it, add a Title such as "Park system history" and choose "Hidden (screen readers only)" as the display style. Visitors do not see this note.');
    }
    if (count($section['entries']) < 2) {
      $notes[] = new TranslatableMarkup('Editor note: a timeline needs at least two entries. Visitors do not see this note.');
    }
    foreach ($section['entries'] as $i => $e) {
      if (mb_strlen($e['date_label']) > 12) {
        $notes[] = new TranslatableMarkup('Editor note: entry @n date "@d" is long and may wrap in the dot. Visitors do not see this note.', ['@n' => $i + 1, '@d' => $e['date_label']]);
      }
    }
    return $notes;
  }

}
