<?php

declare(strict_types=1);

namespace Drupal\document_list;

use Drupal\meck_component_base\DisplayOptions;
use Drupal\meck_component_base\Heading;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Field definitions for the Document list editor form and settings.
 *
 * Field types: text, textarea, select (optionally 'widget' => 'radios'), checkbox, date, number, url, email,
 * tel, media. Lists are repeating groups of fields. Every text field is
 * plain text (text or textarea), so pasted Word or Outlook formatting is
 * dropped.
 */
final class DocumentListSpec {

  /**
   * The form and settings definition.
   */
  public static function definition(): array {
    static $definition;
    return $definition ??= [
      'help' => 'Pick each document from the Media Library (Acquia DAM / Widen or the site\'s Document media). The file type, size and Updated date are read from the file or from Acquia DAM, and the type and size are put in the link text, for example "Annual report (PDF, 2.4 MB)". The filter box only filters the documents in this block.',
      'groups' => [
        'intro' => [
          'title' => 'Title and intro',
          'open' => TRUE,
          'weight' => -50,
        ],
        // 1.7.0: documents picked one by one, or an Acquia DAM collection.
        'source' => [
          'title' => 'Where the documents come from',
          'open' => TRUE,
          'weight' => -40,
        ],
        'tools' => [
          'title' => 'Filter, category and sort',
          'open' => FALSE,
          'weight' => 40,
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
          'type' => 'textarea',
          'title' => 'Intro (optional)',
          'rows' => 2,
          'maxlength' => 600,
          'description' => 'Plain text. Pasted text keeps no Word or Outlook formatting.',
          'group' => 'intro',
        ],
        // 1.7.0 (Mike, Dec. 12, 2026): an Acquia DAM (Widen) collection.
        // Blocks saved before 1.7.0 have no source, so normalize() gives them
        // "manual" and they work as before.
        'doc_source' => [
          'type' => 'select',
          'widget' => 'radios',
          'title' => 'Documents',
          'options' => [
            'manual' => 'Pick documents one by one (below)',
            'dam_collection' => 'An Acquia DAM collection: the list follows the collection',
          ],
          'default' => 'manual',
          'description' => 'With a collection, add, remove or replace files in Widen and this list follows within a few minutes. Nobody needs to edit this block again.',
          'group' => 'source',
        ],
        'dam_collection' => [
          'type' => 'dam_collection',
          'title' => 'Acquia DAM collection',
          'description' => 'Start typing the collection name and pick it from the list. The block remembers the collection itself, so renaming it in Widen does not break the list. Only files that are released and not expired are shown, titled with their file name.',
          'group' => 'source',
          'source' => 'dam_collection',
        ],
        'dam_category' => [
          'type' => 'select',
          'title' => 'Category from',
          'options' => [
            'documentType' => 'DAM field: Document Type',
            'categories' => 'DAM field: Categories',
            'department' => 'DAM field: Department',
            'none' => 'No category',
          ],
          'default' => 'documentType',
          'description' => 'Which DAM field fills the Category (for the Category list and "Grouped by category").',
          'group' => 'source',
          'source' => 'dam_collection',
        ],
        'dam_page_size' => [
          'type' => 'select',
          'title' => 'Show at first',
          'options' => [
            '10' => '10 documents',
            '25' => '25 documents',
            '50' => '50 documents',
            '0' => 'All documents',
          ],
          'default' => '25',
          'description' => 'A large collection shows this many first, then a "Show more" button. The filter, category list and sort always cover the whole collection.',
          'group' => 'source',
          'source' => 'dam_collection',
        ],
        'show_filter' => [
          'type' => 'checkbox',
          'title' => 'Show the "Filter documents" box',
          'default' => TRUE,
          'description' => 'A box that filters the documents in this block as you type and suggests matching titles. It does not search the website. Shown when there are 2 or more documents.',
          'group' => 'tools',
        ],
        'filter_label' => [
          'type' => 'text',
          'title' => 'Filter box label',
          'maxlength' => 80,
          'size' => 30,
          'default' => 'Filter documents',
          'group' => 'tools',
        ],
        'filter_hint' => [
          'type' => 'text',
          'title' => 'Filter box hint',
          'maxlength' => 200,
          'default' => 'Type part of a title, category or description. Matching titles are suggested.',
          'group' => 'tools',
        ],
        'show_category' => [
          'type' => 'checkbox',
          'title' => 'Show the Category list',
          'default' => TRUE,
          'description' => 'Shown when 2 or more categories are used.',
          'group' => 'tools',
        ],
        'show_sort' => [
          'type' => 'checkbox',
          'title' => 'Show the "Sort by" list',
          'default' => TRUE,
          'group' => 'tools',
        ],
        'sort' => [
          'type' => 'select',
          'title' => 'Order',
          'options' => [
            'newest' => 'Newest first',
            'title' => 'Title A to Z',
            'oldest' => 'Oldest first',
            'manual' => 'As entered',
            'category' => 'Category A to Z (then title)',
          ],
          'default' => 'newest',
          'description' => 'Newest and oldest use each document\'s Updated date: when the file was uploaded to Acquia DAM, or when the media item was last changed.',
          'group' => 'display',
        ],
        // 1.1.0: "Style" is new. Blocks saved before 1.1.0 have no style,
        // so normalize() gives them the default (List) and they render as
        // before. The old "Layout" setting keeps its key (layout) and values
        // and is now labelled "Arrange".
        'style' => [
          'type' => 'select',
          'widget' => 'radios',
          'title' => 'Style',
          'options' => [
            'list' => 'List (rows)',
            'grid' => 'Grid cards (3 across on wide screens, with the short description)',
            'compact' => 'Compact cards (2 across, title and one line of details)',
          ],
          'default' => 'list',
          'description' => 'Cards work best with 3 to 30 documents. Phones show one card per row. Cards do not show the "Accessible HTML version" link.',
          'group' => 'display',
        ],
        'layout' => [
          'type' => 'select',
          'widget' => 'radios',
          'title' => 'Arrange',
          'options' => [
            'list' => 'One list',
            'grouped' => 'Grouped by category (a heading per category)',
          ],
          'default' => 'list',
          'description' => 'Works with every style. Grouped cards show the cards under each category heading.',
          'group' => 'display',
        ],
        'show_date' => [
          'type' => 'checkbox',
          'title' => 'Show the Updated date',
          'default' => TRUE,
          'group' => 'display',
        ],
        'no_match_text' => [
          'type' => 'text',
          'title' => 'When nothing matches the filter',
          'maxlength' => 200,
          'default' => 'No documents match. Try fewer letters or clear the filter.',
          'group' => 'display',
        ],
        // 1.4.3: MeckNC Colors palette picker (meck_component_base 1.4.2);
        // saved values stay the theme names.
        'background' => DisplayOptions::backgroundField([
          'title' => 'Background',
          'default' => '',
          'group' => 'display',
        ]),
        // 1.4.4: card top bar color (MeckNC Colors Addendum 17).
        CardBar::KEY => CardBar::field(),
      ],
      'lists' => [
        'docs' => [
          'label' => 'Document',
          'plural' => 'Documents',
          'min' => 1,
          'max' => 60,
          'min_used' => 1,
          'fields' => [
            // 1.4.0: an item is a file (default, as before) or a web page.
            'kind' => [
              'type' => 'select',
              'widget' => 'radios',
              'title' => 'Type',
              'options' => [
                'file' => 'Document (a file)',
                'page' => 'Web page',
              ],
              'default' => 'file',
              'description' => 'A web page links to a page on this site or to a web address. It shows a page icon and "Web page" instead of a file type and size.',
            ],
            'document' => [
              'type' => 'media',
              'title' => 'Document',
              // Required for a file (see validate()); not for a web page.
              'required' => TRUE,
              'required_kind' => 'file',
              'description' => 'The file (PDF, Word, Excel, PowerPoint and others).',
            ],
            'page' => [
              'type' => 'page',
              'title' => 'Web page',
              'required' => TRUE,
              'required_kind' => 'page',
              'maxlength' => 2048,
              'description' => 'Start typing the title of a page on this site and pick it, or paste a web address (https://…) or a path that starts with /.',
            ],
            'page_date' => [
              'type' => 'date',
              'title' => 'Updated date (web page, optional)',
              'description' => 'For a page on this site, leave it empty to use the date the page was last changed. For a web address, the Updated date shows only if you set it.',
            ],
            'title' => [
              'type' => 'text',
              'title' => 'Title (optional)',
              'maxlength' => 200,
              'description' => 'This is the link text. Say what the document is, not the file name. If left empty, the document\'s name (or the page\'s title) is used. Required for a web address.',
            ],
            'category' => [
              'type' => 'text',
              'title' => 'Category (optional)',
              'maxlength' => 60,
              'size' => 30,
              'description' => 'For the Category list and grouped layout. Type it the same way each time, for example "Forms".',
            ],
            'description' => [
              'type' => 'textarea',
              'title' => 'Short description (optional)',
              'rows' => 2,
              'maxlength' => 400,
              'description' => 'Plain text. One or two sentences.',
            ],
            'html_url' => [
              'type' => 'url',
              'title' => 'Accessible HTML version (optional)',
              'maxlength' => 2048,
              'description' => 'A web page with the same content. Shows "Accessible version available" and a "Read the HTML version" link in the List style only; cards do not show it.',
            ],
            // 1.3.0: "Updated date", "File type label" and "File size" were
            // removed from the form. Type, size and date always come from the
            // file or from Acquia DAM. The keys stay in the config schema
            // (deprecated) so 1.2.x blocks still validate; their values are
            // ignored and dropped the next time the block is saved.
          ],
          'summary' => [
            'title',
            'category',
          ],
          'weight' => 0,
          'description' => 'Up to 60 documents.',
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
    // 1.4.4: the card top bar needs 3:1 (a chosen color only).
    if ($bar = CardBar::error($section[CardBar::KEY] ?? '', $section['background'] ?? '')) {
      $errors['section.' . CardBar::KEY] = $bar;
    }
    // 1.7.0: a collection block needs a collection, and lists nothing else.
    if (($section['doc_source'] ?? 'manual') === 'dam_collection') {
      if (($section['dam_collection'] ?? '') === '') {
        $errors['section.dam_collection'] = new TranslatableMarkup('Pick an Acquia DAM collection from the suggestions.');
      }
      return $errors;
    }
    $seen = [];
    foreach ($section['docs'] ?? [] as $i => $d) {
      if (DocumentListData::isEmptyItem('docs', $d)) {
        continue;
      }
      $n = ['@n' => $i + 1];
      // 1.4.0: a web page needs a page or address, a file needs a document.
      if (($d['kind'] ?? 'file') === 'page') {
        // An empty Web page is reported by DocumentListData::validate().
        if ($d['page'] === '') {
          continue;
        }
        if (DocumentListData::pageTarget($d['page']) === NULL) {
          $errors["lists.docs.$i.page"] = new TranslatableMarkup('Document @n: pick a page on this site from the suggestions, or enter a web address that starts with https://, http:// or /.', $n);
        }
        elseif (!str_starts_with($d['page'], 'entity:') && trim((string) $d['title']) === '') {
          $errors["lists.docs.$i.title"] = new TranslatableMarkup('Document @n: a web address needs a Title (the link text).', $n);
        }
        continue;
      }
      if ($d['document'] !== '') {
        if (isset($seen[$d['document']])) {
          $errors["lists.docs.$i.document"] = new TranslatableMarkup('Document @n is the same file as document @m. Remove one.', $n + ['@m' => $seen[$d['document']] + 1]);
        }
        $seen[$d['document']] ??= $i;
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
    // 1.7.0: a DAM collection block.
    if (($section['doc_source'] ?? 'manual') === 'dam_collection') {
      $id = (string) ($section['dam_collection'] ?? '');
      $store = \Drupal::hasService('meck_dam_collections.store') ? \Drupal::service('meck_dam_collections.store') : NULL;
      $snap = $store && $id !== '' ? $store->snapshot($id) : NULL;
      $status = $store && $id !== '' ? $store->status($id) : [];
      if ($id === '') {
        $notes[] = new TranslatableMarkup('Editor note: pick an Acquia DAM collection. Visitors do not see this note.');
      }
      elseif ($snap === NULL) {
        $notes[] = new TranslatableMarkup('Editor note: the collection has not been read from the DAM yet. Its documents appear within a few minutes. Visitors do not see this note.');
      }
      elseif (!empty($snap['missing'])) {
        $notes[] = new TranslatableMarkup('Editor note: this collection is no longer in Acquia DAM (deleted, or not shared with the website), so the list is empty. Pick another collection. Visitors do not see this note.');
      }
      else {
        $shown = count(array_filter($snap['items'], static fn(array $i): bool => !empty($i['released']) && $i['url'] !== ''));
        $notes[] = new TranslatableMarkup('Editor note: "@title" has @all files; @shown are released and shown. The list was last read from the DAM @when and follows the collection by itself. Visitors do not see this note.', [
          '@title' => $snap['title'],
          '@all' => count($snap['items']),
          '@shown' => $shown,
          '@when' => \Drupal::service('date.formatter')->format((int) $snap['fetched'], 'short'),
        ]);
        if (!empty($status['error'])) {
          $notes[] = new TranslatableMarkup('Editor note: the last read from the DAM failed, so visitors see the list as it was at the last good read. It is tried again automatically. Visitors do not see this note.');
        }
      }
      return $notes;
    }
    $cats = [];
    foreach ($section['docs'] ?? [] as $i => $d) {
      if (DocumentListData::isEmptyItem('docs', $d)) {
        continue;
      }
      // 1.4.0: web pages.
      if (($d['kind'] ?? 'file') === 'page') {
        $t = DocumentListData::pageTarget((string) ($d['page'] ?? ''));
        if ($t === NULL) {
          $notes[] = new TranslatableMarkup('Editor note: web page @n has no page or web address yet, so it is not shown. Pick a page or enter an address. Visitors do not see this note.', ['@n' => $i + 1]);
        }
        elseif ($t['nid'] !== NULL && \Drupal::entityTypeManager()->getStorage('node')->load($t['nid']) === NULL) {
          $notes[] = new TranslatableMarkup('Editor note: the page linked from web page @n no longer exists, so it is not shown. Pick another page or remove it. Visitors do not see this note.', ['@n' => $i + 1]);
        }
        continue;
      }
      $media = DocumentListData::loadMedia($d['document']);
      if ($media === NULL) {
        $notes[] = new TranslatableMarkup('Editor note: document @n no longer exists, so it is not shown. Pick another file or remove it. Visitors do not see this note.', ['@n' => $i + 1]);
        continue;
      }
      $info = DocumentListMedia::document($d['document'], new \Drupal\Core\Cache\CacheableMetadata());
      $title = trim($d['title']) !== '' ? trim($d['title']) : (string) $media->label();
      if ($info === NULL) {
        $notes[] = new TranslatableMarkup('Editor note: "@t" has no file to link to, so it is not shown. Visitors do not see this note.', ['@t' => $title]);
        continue;
      }
      if ($info['size'] === '') {
        $notes[] = ($info['date_source'] ?? '') === 'dam'
          ? new TranslatableMarkup('Editor note: the file size of "@t" could not be read from Acquia DAM right now (the site may not be connected to the DAM, or the DAM did not answer). The card shows the file type only. This fixes itself when the DAM answers; the site checks again within 15 minutes. Visitors do not see this note.', ['@t' => $title])
          : new TranslatableMarkup('Editor note: the file size of "@t" could not be read from Acquia DAM right now (the site may not be connected to the DAM, or the DAM did not answer). The card shows the file type only, and the Updated date is the date the media item last changed. This fixes itself when the DAM answers; the site checks again within 15 minutes. Visitors do not see this note.', ['@t' => $title]);
      }
      if (trim($d['title']) === '' && preg_match('/\.[a-z0-9]{2,5}$|[_]|^[A-Z0-9_-]+$/i', $title)) {
        $notes[] = new TranslatableMarkup('Editor note: "@t" looks like a file name. Give it a title that says what the document is. Visitors do not see this note.', ['@t' => $title]);
      }
      if (trim($d['category']) !== '') {
        $cats[mb_strtolower(trim($d['category']))][] = trim($d['category']);
      }
    }
    if (in_array($section['style'] ?? 'list', ['grid', 'compact'], TRUE)) {
      foreach ($section['docs'] ?? [] as $d) {
        if (!DocumentListData::isEmptyItem('docs', $d) && trim((string) $d['html_url']) !== '') {
          $notes[] = new TranslatableMarkup('Editor note: cards do not show the "Accessible HTML version" links. Every posted document must already be accessible. The links are kept and show again if you switch back to the List style. Visitors do not see this note.');
          break;
        }
      }
    }
    foreach ($cats as $variants) {
      if (count(array_unique($variants)) > 1) {
        $notes[] = new TranslatableMarkup('Editor note: the category is typed in different ways (@list). They are shown as one category. Visitors do not see this note.', ['@list' => implode(', ', array_unique($variants))]);
      }
    }
    return $notes;
  }

}
