<?php

declare(strict_types=1);

namespace Drupal\plain_language;

use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\Heading;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Field definitions for the Plain language summary editor form and settings.
 *
 * Field types: text, textarea, formatted, select, checkbox, date, number,
 * url, email, tel, media. Lists are repeating groups of fields.
 */
final class PlainLanguageSpec {

  /**
   * The form and settings definition.
   */
  public static function definition(): array {
    static $definition;
    return $definition ??= [
      'help' => 'Write the summary as a short bulleted list in everyday words. Keep the official wording in "Full text".',
      'groups' => [
        'doc' => [
          'title' => 'Title and intro',
          'open' => TRUE,
          'weight' => -50,
        ],
        'plain' => [
          'title' => 'Plain language summary',
          'open' => TRUE,
          'weight' => -40,
        ],
        'full' => [
          'title' => 'Full text',
          'open' => TRUE,
          'weight' => 10,
        ],
        'display' => [
          'title' => 'Display',
          'open' => FALSE,
          'weight' => 50,
        ],
      ],
      // The six shared heading fields (meck_component_base), then this
      // component's own fields.
      'section' => Heading::specFields('doc', [
        'title_help' => 'Usually the document title.',
        'maxlength' => 200,
      ]) + [
        'tag' => [
          'type' => 'text',
          'title' => 'Tag next to the title (optional)',
          'maxlength' => 40,
          'size' => 30,
          'group' => 'doc',
        ],
        'intro' => [
          'type' => 'textarea',
          'title' => 'Intro under the title (optional)',
          'rows' => 4,
          'maxlength' => 600,
          'group' => 'doc',
        ],
        'plain_heading' => [
          'type' => 'text',
          'title' => 'Summary heading',
          'default' => 'In plain words',
          'required' => TRUE,
          'maxlength' => 80,
          'group' => 'plain',
        ],
        'plain_body' => [
          'type' => 'formatted',
          'title' => 'Summary',
          'description' => 'Aim for 3 to 6 short bullet points, under 20 words each. Bold the key times, dates and amounts.',
          'rows' => 4,
          'compact' => TRUE,
          'required' => TRUE,
          'group' => 'plain',
        ],
        'link_text' => [
          'type' => 'text',
          'title' => 'Full text link text',
          'default' => 'Read the full text',
          'maxlength' => 100,
          'group' => 'plain',
        ],
        'link_url' => [
          'type' => 'url',
          'title' => 'Full text link URL (optional)',
          'description' => 'Leave empty to link to the full text below. Use a URL for an official copy somewhere else (for example the code of ordinances).',
          'maxlength' => 2048,
          'group' => 'plain',
        ],
        'disclaimer' => [
          'type' => 'text',
          'title' => 'Disclaimer',
          'default' => 'This summary is for help only. The full text is the official version.',
          'maxlength' => 255,
          'group' => 'plain',
        ],
        'full_heading' => [
          'type' => 'text',
          'title' => 'Full text heading',
          'default' => 'Full text',
          'maxlength' => 200,
          'group' => 'full',
        ],
        'full_body' => [
          'type' => 'formatted',
          'title' => 'Full text (optional)',
          'description' => 'The official wording. Use Heading 3 or lower inside it; headings are moved down to fit under the full text heading.',
          'rows' => 12,
          'group' => 'full',
        ],
        'full_collapsed' => [
          'type' => 'checkbox',
          'title' => 'Put the full text in an expandable section (closed at first)',
          'description' => 'Uses a native expandable section, so it works without JavaScript and with search in page.',
          'default' => FALSE,
          'group' => 'full',
        ],
        'full_style' => [
          'type' => 'select',
          'title' => 'Full text font',
          'options' => [
            'serif' => 'Serif (looks like a legal document)',
            'sans' => 'Same as the site',
          ],
          'default' => 'serif',
          'group' => 'full',
        ],
        'note' => [
          'type' => 'text',
          'title' => 'Footnote (optional)',
          'maxlength' => 255,
          'group' => 'display',
        ],
        // 1.1.3: MeckNC Colors palette (meck_component_base 1.4.2), saved as
        // theme names ('' = none, color-white, color-faded-purple). The
        // older none / white / faded-purple values are mapped by the post
        // update and on read; the markup is unchanged.
        'background' => ComponentColors::specField('background', [
          'title' => 'Background',
          'default' => 'color-faded-purple',
          'color_aliases' => TRUE,
          'group' => 'display',
        ], TRUE, PlainLanguageRenderer::BACKGROUNDS_OFFERED),
        // 1.1.5: card top bar color (MeckNC Colors Addendum 17).
        CardBar::KEY => CardBar::field(),
      ],
      'lists' => [],
    ];
  }

  /**
   * Extra validation.
   */
  public static function validate(array $section): array {
    $errors = [];
    // 1.1.5: the card top bar needs 3:1 (a chosen color only).
    if ($bar = CardBar::error($section[CardBar::KEY] ?? '', $section['background'] ?? '')) {
      $errors['section.' . CardBar::KEY] = $bar;
    }
    if ($section['link_url'] !== '' && $section['link_text'] === '') {
      $errors['section.link_text'] = new TranslatableMarkup('Full text link text: add the link text, or clear the link.');
    }
    $full = trim(strip_tags((string) ($section['full_body']['value'] ?? ''))) !== '';
    if ($full && $section['full_heading'] === '') {
      $errors['section.full_heading'] = new TranslatableMarkup('Give the full text a heading.');
    }
    return $errors;
  }

  /**
   * Alters the editor form.
   */
  public static function alterElement(array &$element, array $section): void {
  }

  /**
   * Approximate Flesch-Kincaid grade of some HTML, or NULL if too short.
   */
  public static function readingGrade(string $html): ?float {
    $text = html_entity_decode(strip_tags(preg_replace('/<\/(li|p|h\d)>/i', '.</$1>', $html)), ENT_QUOTES | ENT_HTML5);
    preg_match_all("/[A-Za-z][A-Za-z']*/", $text, $m);
    $words = $m[0];
    if (count($words) < 12) {
      return NULL;
    }
    $sentences = max(1, preg_match_all('/[.!?]+(\s|$)/', $text));
    $syllables = 0;
    foreach ($words as $w) {
      $w = strtolower($w);
      $w = preg_replace('/(?:[^laeiouy]es|ed|[^laeiouy]e)$/', '', $w);
      $w = preg_replace('/^y/', '', $w);
      $syllables += max(1, preg_match_all('/[aeiouy]{1,2}/', $w));
    }
    $grade = 0.39 * (count($words) / $sentences) + 11.8 * ($syllables / count($words)) - 15.59;
    return round(max(0, $grade), 1);
  }

  /**
   * Editor notes for the Layout Builder preview.
   */
  public static function editorNotes(array $section): array {
    $notes = [];
    $plain = (string) ($section['plain_body']['value'] ?? '');
    $grade = static::readingGrade($plain);
    if ($grade !== NULL) {
      $grade = $grade > 16 ? '16+' : $grade;
      $notes[] = $grade === '16+' || $grade > 8
        ? new TranslatableMarkup('Editor note: the summary reads at about grade @g. Aim for grade 8 or lower: shorter sentences and everyday words. Visitors do not see this note.', ['@g' => $grade])
        : new TranslatableMarkup('Editor note: the summary reads at about grade @g. Good. Visitors do not see this note.', ['@g' => $grade]);
    }
    if ($plain !== '' && !preg_match('/<li[\s>]/i', $plain)) {
      $notes[] = new TranslatableMarkup('Editor note: the summary has no bullet list. Short bullet points are easier to scan. Visitors do not see this note.');
    }
    $full = trim(strip_tags((string) ($section['full_body']['value'] ?? ''))) !== '';
    if (!$full && $section['link_url'] === '') {
      $notes[] = new TranslatableMarkup('Editor note: there is no full text and no link to it. People need a way to read the official version. Visitors do not see this note.');
    }
    return $notes;
  }

}
