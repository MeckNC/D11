<?php

declare(strict_types=1);

namespace Drupal\project_status_tracker;

use Drupal\meck_component_base\AltText;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\Heading;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Field definitions for the Project status tracker editor form and settings.
 *
 * Field types: text, textarea, formatted, select, checkbox, date, number,
 * url, email, tel, media (image), document (1.1.0, the document picker),
 * phase (1.1.0, a select of this block's phases), key (1.1.0, a hidden
 * phase key) and legacy (1.1.0, a hidden value kept from older versions).
 * Lists are repeating groups of fields.
 */
final class ProjectTrackerSpec {

  /**
   * The form and settings definition.
   */
  public static function definition(): array {
    static $definition;
    return $definition ??= [
      'help' => 'Fill in what you have; empty panels are left out. Everything shows without JavaScript.',
      'groups' => [
        'project' => [
          'title' => 'Project',
          'open' => TRUE,
          'weight' => -50,
        ],
        'phases_group' => [
          'title' => 'Phases',
          'open' => FALSE,
          'weight' => 10,
        ],
        'updates_group' => [
          'title' => 'Updates',
          'open' => FALSE,
          'weight' => 20,
        ],
        'documents_group' => [
          'title' => 'Documents',
          'open' => FALSE,
          'weight' => 30,
        ],
        'facts_group' => [
          'title' => 'Key facts',
          'open' => FALSE,
          'weight' => 35,
        ],
        'image' => [
          'title' => 'Map or project image',
          'open' => FALSE,
          'weight' => 40,
        ],
        'display' => [
          'title' => 'Panel headings and display',
          'open' => FALSE,
          'weight' => 50,
        ],
      ],
      'section' => [
        'heading' => [
          'type' => 'text',
          'title' => 'Project name',
          'description' => 'Shown as the heading of the tracker, for example "Sugar Creek Greenway extension". Panel headings (Project phases, Latest updates…) use the next level down.',
          'maxlength' => 150,
          'group' => 'project',
          'required' => TRUE,
        ],
        // The shared heading fields (meck_component_base), except Title and
        // "No heading": the required Project name above is the heading.
        ...array_diff_key(Heading::specFields('project'), ['heading' => TRUE, 'heading_none' => TRUE]),
        'tag' => [
          'type' => 'text',
          'title' => 'Tag next to the name (optional)',
          'description' => 'A short label such as "Example data" or "Delayed".',
          'maxlength' => 40,
          'size' => 30,
          'group' => 'project',
        ],
        'summary' => [
          'type' => 'formatted',
          'title' => 'Summary',
          'rows' => 3,
          'group' => 'project',
        ],
        'show_badge' => [
          'type' => 'checkbox',
          'title' => 'Show a "Phase: ..." badge for the current phase',
          'default' => TRUE,
          'group' => 'project',
        ],
        'last_updated' => [
          'type' => 'date',
          'title' => 'Last updated (optional)',
          'description' => 'Shown at the bottom as "Last updated: Oct. 8, 2026".',
          'group' => 'project',
        ],
        'note' => [
          'type' => 'text',
          'title' => 'Footnote (optional)',
          'maxlength' => 255,
          'group' => 'project',
        ],
        'image' => [
          'type' => 'media',
          'title' => 'Map or project image (optional)',
          'group' => 'image',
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
          'description' => 'What a screen reader says for the image. For a map, the text description link below gives the details.',
          'group' => 'image',
        ],
        'image_alt_text' => [
          'type' => 'text',
          'title' => 'Alt text for this block',
          'maxlength' => 300,
          'description' => 'Say what the image shows and why it is here, in a short sentence.',
          'group' => 'image',
        ],
        'image_caption' => [
          'type' => 'text',
          'title' => 'Caption (optional)',
          'maxlength' => 255,
          'group' => 'image',
        ],
        'image_link_text' => [
          'type' => 'text',
          'title' => 'Text description link text (optional)',
          'description' => 'For maps, link to a text version of the route or area, for example "Route description (text)".',
          'maxlength' => 150,
          'group' => 'image',
        ],
        'image_link_url' => [
          'type' => 'url',
          'maxlength' => 2048,
          'title' => 'Text description link (optional)',
          'group' => 'image',
        ],
        'phases_heading' => [
          'type' => 'text',
          'title' => 'Phases heading',
          'default' => 'Project phases',
          'maxlength' => 80,
          'group' => 'display',
        ],
        'updates_heading' => [
          'type' => 'text',
          'title' => 'Updates heading',
          'default' => 'Latest updates',
          'maxlength' => 80,
          'group' => 'display',
        ],
        'updates_limit' => [
          'type' => 'number',
          'title' => 'Number of updates to show',
          'description' => 'Newest first. Leave empty to show all.',
          'min' => 1,
          'max' => 20,
          'group' => 'display',
        ],
        'docs_heading' => [
          'type' => 'text',
          'title' => 'Documents heading',
          'default' => 'Related documents',
          'maxlength' => 80,
          'group' => 'display',
        ],
        'docs_hide_dates' => [
          'type' => 'checkbox',
          'title' => 'Hide the "Updated" date on documents',
          'description' => 'The date comes from Acquia DAM (upload date) or from the media item (last changed).',
          'group' => 'display',
        ],
        // 1.2.0: each phase's document list can start folded.
        'docs_initial' => [
          'type' => 'select',
          'widget' => 'radios',
          'title' => 'Documents at page load',
          'description' => 'Open shows every document list. Closed folds each phase\'s list behind its name and count, for example "Planning, Documents (2)". Visitors click to open one, and a phase\'s "2 documents" link opens its list. Without JavaScript, every list shows.',
          'options' => [
            'open' => 'Open',
            'closed' => 'Closed',
          ],
          'default' => 'open',
          'group' => 'display',
        ],
        'facts_heading' => [
          'type' => 'text',
          'title' => 'Facts heading',
          'default' => 'Key facts',
          'maxlength' => 80,
          'group' => 'display',
        ],
        // 1.2.6: MeckNC Colors palette (meck_component_base 1.4.2), saved as
        // theme names ('' = none, color-white, color-faded-purple). The
        // older none / white / faded-purple values are mapped by the post
        // update and on read; the markup is unchanged.
        'background' => ComponentColors::specField('background', [
          'title' => 'Background',
          'default' => '',
          'color_aliases' => TRUE,
          'group' => 'display',
        ], TRUE, ProjectTrackerRenderer::BACKGROUNDS_OFFERED),
        // 1.2.9: card top bar color (MeckNC Colors Addendum 17).
        CardBar::KEY => CardBar::field(),
      ],
      'lists' => [
        'phases' => [
          'label' => 'Phase',
          'plural' => 'Phases',
          'max' => 10,
          'min' => 1,
          'min_used' => 2,
          'summary' => ['name', 'status'],
          'weight' => 10,
          'group' => 'phases_group',
          'fields' => [
            // 1.1.0: a stable key ("p1", "p2" …) that documents point to, so
            // moving or removing a phase keeps each document with its phase.
            'id' => [
              'type' => 'key',
              'title' => 'Phase key',
              'ignore_empty' => TRUE,
            ],
            'name' => [
              'type' => 'text',
              'title' => 'Phase name',
              'required' => TRUE,
              'maxlength' => 60,
              'size' => 30,
            ],
            'status' => [
              'type' => 'select',
              'title' => 'Status',
              'options' => [
                'done' => 'Completed',
                'current' => 'Current phase',
                'upcoming' => 'Upcoming',
              ],
              'default' => 'upcoming',
            ],
            'date_text' => [
              'type' => 'text',
              'title' => 'Date text (optional)',
              'description' => 'For example "Finished March 2024", "Started June 2025" or "Est. summer 2027" (AP Style: spell out a month with no day).',
              'maxlength' => 60,
              'size' => 30,
            ],
          ],
        ],
        'updates' => [
          'label' => 'Update',
          'plural' => 'Updates',
          'max' => 30,
          'min' => 1,
          'min_used' => 0,
          'summary' => ['date', 'title'],
          'weight' => 20,
          'group' => 'updates_group',
          'fields' => [
            'date' => [
              'type' => 'date',
              'title' => 'Date',
              'required' => TRUE,
            ],
            'title' => [
              'type' => 'text',
              'title' => 'Title',
              'required' => TRUE,
              'maxlength' => 150,
            ],
            'text' => [
              'type' => 'textarea',
              'title' => 'Text',
              'rows' => 2,
              'maxlength' => 1000,
            ],
            'link_text' => [
              'type' => 'text',
              'title' => 'Link text (optional)',
              'description' => 'Say where it goes, for example "Detour map (PDF, 1.1 MB)".',
              'maxlength' => 150,
            ],
            'link_url' => [
              'type' => 'url',
              'maxlength' => 2048,
              'title' => 'Link (optional)',
            ],
          ],
        ],
        'documents' => [
          'label' => 'Document',
          'plural' => 'Documents',
          'description' => 'Choose each document from the Media Library (Acquia DAM or a local file). To list a document under a phase, choose the phase in "Show under phase"; the timeline then links to it. Up to 30 documents in all, and any number per phase.',
          'max' => 30,
          'min' => 1,
          'min_used' => 0,
          'summary' => ['text'],
          'weight' => 30,
          'group' => 'documents_group',
          'fields' => [
            'document' => [
              'type' => 'document',
              'title' => 'Document',
              'required' => TRUE,
            ],
            'text' => [
              'type' => 'text',
              'title' => 'Title',
              'description' => 'This is the link text. Say what the document is, for example "Master plan". Leave it empty to use the document\'s name.',
              'maxlength' => 150,
            ],
            'phase' => [
              'type' => 'phase',
              'title' => 'Show under phase',
              'description' => 'Choose "No phase" for documents about the whole project. They are listed under "Other documents" when other documents have a phase.',
            ],
            // Before 1.1.0 a document was a typed link. Kept (hidden) so old
            // links still show; cleared when a document is chosen.
            'url' => [
              'type' => 'legacy',
              'title' => 'URL',
              'maxlength' => 2048,
            ],
            'file_info' => [
              'type' => 'legacy',
              'title' => 'File type and size',
              'maxlength' => 40,
            ],
          ],
        ],
        'facts' => [
          'label' => 'Fact',
          'plural' => 'Key facts',
          'max' => 12,
          'min' => 1,
          'min_used' => 0,
          'summary' => ['label', 'value'],
          'weight' => 35,
          'group' => 'facts_group',
          'fields' => [
            'label' => [
              'type' => 'text',
              'title' => 'Label',
              'description' => 'For example "Estimated budget".',
              'required' => TRUE,
              'maxlength' => 60,
              'size' => 30,
            ],
            'value' => [
              'type' => 'textarea',
              'title' => 'Value',
              'description' => 'Each line shows on its own line.',
              'rows' => 2,
              'maxlength' => 400,
            ],
            'link_text' => [
              'type' => 'text',
              'title' => 'Link 1 text (optional)',
              'description' => 'For example a phone number or email address.',
              'maxlength' => 150,
            ],
            'link_url' => [
              'type' => 'url',
              'maxlength' => 2048,
              'title' => 'Link 1 (optional)',
              'description' => 'https://..., /path, tel:+17045550100 or mailto:name@example.gov',
            ],
            'link2_text' => [
              'type' => 'text',
              'title' => 'Link 2 text (optional)',
              'maxlength' => 150,
            ],
            'link2_url' => [
              'type' => 'url',
              'maxlength' => 2048,
              'title' => 'Link 2 (optional)',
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
    // 1.2.9: the card top bar needs 3:1 (a chosen color only).
    if ($bar = CardBar::error($section[CardBar::KEY] ?? '', $section['background'] ?? '')) {
      $errors['section.' . CardBar::KEY] = $bar;
    }
    // Shared "Alternative text": no alt anywhere is an error.
    if (($section['image'] ?? '') !== '' && TRUE) {
      $alt_error = AltText::error((string) ($section['image_alt'] ?? ''), (string) ($section['image_alt_text'] ?? ''), AltText::mediaAlt(AltText::loadMedia((string) $section['image'])), TRUE);
      if ($alt_error) {
        $errors['section.image_alt'] = $alt_error;
      }
    }
    $current = 0;
    foreach ($section['phases'] as $i => $p) {
      if (!ProjectTrackerData::isEmptyItem('phases', $p) && $p['status'] === 'current') {
        $current++;
        if ($current > 1) {
          $errors["lists.phases.$i.status"] = new TranslatableMarkup('Phase @n: only one phase can be the current phase.', ['@n' => $i + 1]);
        }
      }
    }
    $pairs = [
      'updates' => [['link_text', 'link_url']],
      'facts' => [['link_text', 'link_url'], ['link2_text', 'link2_url']],
    ];
    $labels = ['updates' => 'Update', 'facts' => 'Fact'];
    foreach ($pairs as $list => $fields) {
      foreach ($section[$list] as $i => $item) {
        if (ProjectTrackerData::isEmptyItem($list, $item)) {
          continue;
        }
        foreach ($fields as [$t, $u]) {
          if (($item[$t] === '') !== ($item[$u] === '')) {
            $args = ['@label' => $labels[$list], '@n' => $i + 1];
            $errors["lists.$list.$i." . ($item[$t] === '' ? $t : $u)] = ($item[$t] === ''
              ? new TranslatableMarkup('@label @n: add the link text, or clear the link.', $args)
              : new TranslatableMarkup('@label @n: add the link, or clear the link text.', $args));
          }
        }
      }
    }
    if (($section['image_link_text'] === '') !== ($section['image_link_url'] === '')) {
      $errors['section.' . ($section['image_link_text'] === '' ? 'image_link_text' : 'image_link_url')] = ($section['image_link_text'] === ''
        ? new TranslatableMarkup('Text description link: add the link text, or clear the link.')
        : new TranslatableMarkup('Text description link: add the link, or clear the link text.'));
    }
    if ($section['image'] === '' && ($section['image_caption'] !== '')) {
      $errors['section.image_caption'] = new TranslatableMarkup('A caption needs an image.');
    }
    // 1.1.0: documents come from the Media Library. A link saved before
    // 1.1.0 (URL, no document) is still accepted so old blocks can be saved.
    $phase_ids = array_column(array_filter($section['phases'], fn ($p) => !ProjectTrackerData::isEmptyItem('phases', $p)), 'id');
    foreach ($section['documents'] as $i => $d) {
      if (ProjectTrackerData::isEmptyItem('documents', $d)) {
        continue;
      }
      $n = $i + 1;
      if ($d['document'] === '' && $d['url'] === '') {
        $errors["lists.documents.$i.document"] = new TranslatableMarkup('Document @n: choose a document.', ['@n' => $n]);
      }
      elseif ($d['document'] === '' && $d['text'] === '') {
        $errors["lists.documents.$i.text"] = new TranslatableMarkup('Document @n: this older link needs a Title, or choose a document.', ['@n' => $n]);
      }
      elseif ($d['document'] === '' && ProjectTrackerData::safeUrl($d['url']) === NULL) {
        $errors["lists.documents.$i.document"] = new TranslatableMarkup('Document @n: the older link is not a valid URL. Choose a document instead.', ['@n' => $n]);
      }
      if ($d['phase'] !== '' && !in_array($d['phase'], $phase_ids, TRUE)) {
        $errors["lists.documents.$i.phase"] = new TranslatableMarkup('Document @n: that phase has no name yet. Name the phase, or choose another phase or "No phase".', ['@n' => $n]);
      }
    }
    return $errors;
  }

  /**
   * Alters the editor form.
   */
  public static function alterElement(array &$element, array $section): void {
    // Shared "Alternative text": the image's own alt in the first label.
    if (isset($element['image']['image_alt'], $element['image']['image_alt_text'])) {
      $picked = AltText::loadMedia((string) ($section['image'] ?? ''));
      AltText::decorate($element['image']['image_alt'], $element['image']['image_alt_text'], AltText::mediaAlt($picked), implode('-', $element['#parents'] ?? []) . '-image', $picked !== NULL);
    }
    // 1.1.0: "Show under phase" lists this block's phases by number and name.
    $options = ['' => (string) new TranslatableMarkup('No phase (whole project)')];
    foreach ($section['phases'] as $i => $p) {
      if ($p['id'] === '') {
        continue;
      }
      $options[$p['id']] = $p['name'] !== ''
        ? (string) new TranslatableMarkup('Phase @n: @name', ['@n' => $i + 1, '@name' => $p['name']])
        : (string) new TranslatableMarkup('Phase @n (no name yet)', ['@n' => $i + 1]);
    }
    foreach ($element['documents']['items'] ?? [] as $i => $box) {
      if (!is_int($i) || !isset($box['phase'])) {
        continue;
      }
      $element['documents']['items'][$i]['phase']['#options'] = $options;
      $value = (string) ($section['documents'][$i]['phase'] ?? '');
      $element['documents']['items'][$i]['phase']['#default_value'] = isset($options[$value]) ? $value : '';
      // A link saved before 1.1.0: say what it is and how to replace it.
      $d = $section['documents'][$i] ?? NULL;
      if (is_array($d) && $d['document'] === '' && $d['url'] !== '') {
        unset($element['documents']['items'][$i]['document']['#required']);
        $element['documents']['items'][$i]['legacy_note'] = [
          '#type' => 'html_tag',
          '#tag' => 'p',
          '#value' => new TranslatableMarkup('This document is a link saved before version 1.1.0: %url@info. It still shows on the page. Choose a document to replace it; the link is then removed.', [
            '%url' => $d['url'],
            '@info' => $d['file_info'] !== '' ? ' (' . $d['file_info'] . ')' : '',
          ]),
          '#attributes' => ['class' => ['mk-builder__hint']],
          '#weight' => -10,
        ];
      }
    }
  }

  /**
   * Editor notes for the Layout Builder preview.
   */
  public static function editorNotes(array $section): array {
    $notes = [];
    $used = array_filter($section['phases'], fn($p) => !ProjectTrackerData::isEmptyItem('phases', $p));
    if ($used && !in_array('current', array_column($used, 'status'), TRUE) && in_array('upcoming', array_column($used, 'status'), TRUE)) {
      $notes[] = new TranslatableMarkup('Editor note: no phase is marked "Current phase", so no step is highlighted. Visitors do not see this note.');
    }
    if ($section['image'] !== '' && $section['image_link_url'] === '') {
      $notes[] = new TranslatableMarkup('Editor note: if the image is a map, add a link to a text description of the route or area. Visitors do not see this note.');
    }
    foreach ($section['documents'] as $i => $d) {
      if ($d['document'] === '' && $d['url'] !== '') {
        $notes[] = new TranslatableMarkup('Editor note: document @n is a link saved before version 1.1.0. Choose it from the Media Library so its type, size and date stay current. Visitors do not see this note.', ['@n' => $i + 1]);
      }
      elseif ($d['document'] !== '' && ProjectTrackerDocument::document($d['document'], new CacheableMetadata()) === NULL) {
        $notes[] = new TranslatableMarkup('Editor note: document @n cannot be shown (the media item was deleted, is unpublished or has no file). Choose another document. Visitors do not see this note.', ['@n' => $i + 1]);
      }
    }
    if ($section['last_updated'] === '') {
      $notes[] = new TranslatableMarkup('Editor note: add a "Last updated" date so residents know how current this is. Visitors do not see this note.');
    }
    return $notes;
  }

}
