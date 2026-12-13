<?php

declare(strict_types=1);

namespace Drupal\document_list;

use Drupal\meck_dam_collections\CollectionListing;
use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Render\Markup;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\HeadingSettingsTrait;
use Drupal\meck_fontawesome\Icon;

/**
 * Builds the document list render array.
 */
final class DocumentListRenderer {

  use HeadingSettingsTrait;

  /**
   * Font Awesome icon for each color family.
   *
   * @deprecated in document_list:1.3.0. Icons now follow the file extension;
   *   see DocumentListMedia::EXTENSIONS and DocumentListMedia::type().
   */
  public const ICONS = [
    'pdf' => 'file-pdf',
    'word' => 'file-word',
    'sheet' => 'file-excel',
    'slides' => 'file-powerpoint',
  ];

  /**
   * Builds the block.
   */
  public static function build(array $section, string $seed): array {
    $cacheability = new CacheableMetadata();
    $docs = [];
    $cats = [];
    // 1.7.0: an Acquia DAM collection fills the list from the site's copy
    // of the collection (meck_dam_collections); the block's own documents
    // are not shown.
    $collection = ($section['doc_source'] ?? 'manual') === 'dam_collection';
    if ($collection) {
      $docs = static::collectionDocs($section, $seed, $cats, $cacheability);
      $section['docs'] = [];
    }
    foreach (array_values($section['docs'] ?? []) as $i => $d) {
      if (DocumentListData::isEmptyItem('docs', $d)) {
        continue;
      }
      // 1.4.0: a web page (a node on this site or a web address).
      if (($d['kind'] ?? 'file') === 'page') {
        $page = static::page($d, $cacheability);
        if ($page === NULL) {
          continue;
        }
        $cat = trim((string) $d['category']);
        $cat_key = $cat === '' ? '' : mb_strtolower($cat);
        if ($cat !== '') {
          $cats[$cat_key] ??= $cat;
        }
        $docs[] = [
          'i' => $i,
          'id' => substr(hash('sha256', $seed . '|' . $i), 0, 8),
          'title' => $page['title'],
          'url' => $page['url'],
          // Used in the filter text and the meta line ("Web page").
          'type' => (string) new TranslatableMarkup('Web page'),
          'tile' => (string) new TranslatableMarkup('WEB'),
          'is_page' => TRUE,
          'family' => 'page',
          'size' => '',
          // No "(PDF, 77.2 MB)" style text: a web page has no file type or size.
          'link_extra' => '',
          'category' => $cat !== '' ? $cats[$cat_key] : '',
          'cat_key' => $cat_key,
          'description' => (string) $d['description'],
          // A web page is already HTML: no "Read the HTML version" link.
          'html_url' => '',
          'date' => $page['date'],
          'date_text' => $page['date'] !== '' ? DocumentListData::displayDate($page['date']) : '',
          'icon' => 'file-lines',
        ];
        continue;
      }
      $info = DocumentListMedia::document((string) $d['document'], $cacheability);
      if ($info === NULL) {
        continue;
      }
      // 1.3.0: type, size and date always come from the file or the DAM.
      // Values saved by 1.2.x in type_override, size_override and date are
      // ignored (and dropped the next time the block is saved).
      $type = $info['type'];
      $size = $info['size'];
      $title = trim((string) $d['title']) !== '' ? trim((string) $d['title']) : $info['label'];
      $cat = trim((string) $d['category']);
      $cat_key = $cat === '' ? '' : mb_strtolower($cat);
      if ($cat !== '') {
        $cats[$cat_key] ??= $cat;
      }
      $date = $info['date'];
      $docs[] = [
        'i' => $i,
        'id' => substr(hash('sha256', $seed . '|' . $i), 0, 8),
        'title' => $title,
        'url' => $info['url'],
        'type' => $type,
        'family' => $info['family'],
        'size' => $size,
        'link_extra' => implode(', ', array_filter([$type, $size])),
        'category' => $cat !== '' ? $cats[$cat_key] : '',
        'cat_key' => $cat_key,
        'description' => (string) $d['description'],
        'html_url' => DocumentListData::safeUrl((string) $d['html_url']) ?? '',
        'date' => $date,
        'date_text' => DocumentListData::displayDate($date),
        'icon' => $info['icon'] ?? DocumentListMedia::FALLBACK_ICON,
      ];
    }
    if (!$docs) {
      $build = [];
      $cacheability->applyTo($build);
      return $build;
    }
    $sort = in_array($section['sort'], ['newest', 'title', 'oldest', 'manual', 'category'], TRUE) ? $section['sort'] : 'newest';
    $docs = static::sorted($docs, $sort);
    // 1.6.0: file icons come from Meck Font Awesome. Without it (or for an
    // icon it does not have) each document keeps its file-type tile.
    $icons = static::iconsAvailable();
    foreach ($docs as $n => &$doc) {
      // Order index for "As entered", used by the Sort by list.
      $doc['order'] = $doc['i'];
      $markup = $icons ? Icon::markup($doc['icon'], 'solid', ['docl__fi-icon']) : '';
      $doc['icon_markup'] = $markup !== '' ? Markup::create($markup) : '';
    }
    unset($doc);
    $groups = [];
    if ($section['layout'] === 'grouped') {
      // Categories in the order they were first entered; no category last.
      foreach ($docs as $doc) {
        $groups[$doc['cat_key']] ??= ['key' => $doc['cat_key'], 'label' => $doc['category'] !== '' ? $doc['category'] : (string) new TranslatableMarkup('Other documents'), 'docs' => [], 'first' => PHP_INT_MAX];
        $groups[$doc['cat_key']]['docs'][] = $doc;
        $groups[$doc['cat_key']]['first'] = min($groups[$doc['cat_key']]['first'], $doc['i']);
      }
      uasort($groups, static fn (array $a, array $b): int => [$a['key'] === '' ? 1 : 0, $a['first']] <=> [$b['key'] === '' ? 1 : 0, $b['first']]);
      $groups = array_values($groups);
    }
    else {
      $groups[] = ['key' => '', 'label' => '', 'docs' => $docs];
    }
    $category_options = $cats;
    asort($category_options, SORT_NATURAL | SORT_FLAG_CASE);
    $heading = static::headingProps($section);
    $count = count($docs);
    $build = [
      '#type' => 'component',
      '#component' => 'document_list:document-list',
      '#props' => [
        // 1.4.4: '' for the default bar color (same HTML as before).
        // CardBar color plus the theme-independent root picks (palette
        // background, heading highlight); '' for defaults.
        'bar_style' => implode('; ', array_filter([
          CardBar::style($section[CardBar::KEY] ?? ''),
          static::rootStyle($section),
        ])),
        'id' => Html::getUniqueId('docl-' . substr(hash('sha256', $seed), 0, 8)),
        'title' => $section['heading'],
        'title_level' => $heading['level'],
        'heading_classes' => $heading['classes'],
        'sub_level' => $heading['sub_level'],
        'sub2_level' => $heading['sub2_level'],
        'intro' => $section['intro'],
        'background_class' => static::backgroundClass($section['background']),
        'grouped' => $section['layout'] === 'grouped',
        // 1.1.0: list (default, unchanged markup), grid or compact cards.
        'style' => in_array($section['style'] ?? 'list', ['grid', 'compact'], TRUE) ? $section['style'] : 'list',
        'groups' => $groups,
        'total' => $count,
        'page_size' => $collection ? (int) ($section['dam_page_size'] ?? 25) : 0,
        'cat_count' => count($cats),
        'show_filter' => !empty($section['show_filter']) && $count > 1,
        'filter_label' => $section['filter_label'] ?: (string) new TranslatableMarkup('Filter documents'),
        'filter_hint' => $section['filter_hint'],
        'categories' => !empty($section['show_category']) && count($category_options) > 1 ? $category_options : [],
        'show_sort' => !empty($section['show_sort']) && $count > 1,
        'sort' => $sort,
        'show_date' => !empty($section['show_date']),
        'no_match' => $section['no_match_text'] ?: (string) new TranslatableMarkup('No documents match. Try fewer letters or clear the filter.'),
      ],
      '#attached' => static::headingAttached(),
    ];
    // File icons (cards and, from 1.3.0, the list) use Meck Font Awesome
    // (1.6.0; was the old meck theme's icon-fa). Without it the type tile is
    // shown instead.
    if ($icons) {
      $build['#attached']['library'][] = Icon::LIBRARY;
    }
    if (!ButtonStyles::themeHasMeckButtons()) {
      $build['#attached']['library'][] = 'document_list/button_fallback';
    }
    $cacheability->addCacheTags(['config:system.theme']);
    $cacheability->applyTo($build);
    return $build;
  }

  /**
   * Documents of an Acquia DAM collection (1.7.0).
   *
   * From the site's last complete copy of the collection: released, not
   * expired files only, titled with their file name, the category from the
   * DAM field the block names, the description from the DAM Description,
   * the Updated date from the DAM file upload date, the link to the current
   * version of the original file. Nothing is copied into the block, so the
   * list follows every change in the DAM.
   *
   * @param array<string, string> $cats
   *   Categories found, keyed by lower-case key (filled here).
   */
  public static function collectionDocs(array $section, string $seed, array &$cats, CacheableMetadata $cacheability): array {
    if (!class_exists(CollectionListing::class)) {
      return [];
    }
    $listing = CollectionListing::load((string) ($section['dam_collection'] ?? ''), $cacheability);
    $field = (string) ($section['dam_category'] ?? 'documentType');
    $docs = [];
    $i = 0;
    foreach ($listing['items'] as $item) {
      $type = DocumentListMedia::type($item['filename']);
      if ($type['type'] === '' && $item['format'] !== '') {
        $type = DocumentListMedia::typeFromFormat($item['format']) ?? $type;
      }
      $size = $item['bytes'] > 0 ? DocumentListMedia::formatSize($item['bytes']) : '';
      $cat = $field !== 'none' ? trim((string) (($item['meta'][$field] ?? [])[0] ?? '')) : '';
      $cat_key = $cat === '' ? '' : mb_strtolower($cat);
      if ($cat !== '') {
        $cats[$cat_key] ??= $cat;
      }
      $date = DocumentListMedia::ymd($item['uploaded']);
      $docs[] = [
        'i' => $i++,
        'id' => substr(hash('sha256', $seed . '|dam|' . $item['asset_id']), 0, 8),
        'title' => $item['title'],
        'url' => $item['url'],
        'type' => $type['type'],
        'family' => $type['family'],
        'size' => $size,
        'link_extra' => implode(', ', array_filter([$type['type'], $size])),
        'category' => $cat !== '' ? $cats[$cat_key] : '',
        'cat_key' => $cat_key,
        'description' => CollectionListing::meta($item, 'description'),
        'html_url' => '',
        'date' => $date,
        'date_text' => $date !== '' ? DocumentListData::displayDate($date) : '',
        'icon' => $type['icon'] ?? DocumentListMedia::FALLBACK_ICON,
      ];
    }
    return $docs;
  }

  /**
   * A web page item (1.4.0): ['title', 'url', 'date'], or NULL.
   *
   * A page on this site shows only when the visitor may view it; its title
   * is the node title unless the item has one, and its Updated date is the
   * item's date or else the date the node last changed. A web address needs
   * a title; its date is the item's date (or none).
   */
  public static function page(array $d, CacheableMetadata $cacheability): ?array {
    $target = DocumentListData::pageTarget((string) ($d['page'] ?? ''));
    if ($target === NULL) {
      return NULL;
    }
    $title = trim((string) ($d['title'] ?? ''));
    $date = (string) ($d['page_date'] ?? '');
    $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : '';
    if ($target['nid'] !== NULL) {
      $node = \Drupal::entityTypeManager()->getStorage('node')->load($target['nid']);
      // A deleted page shows again if a page with this ID comes back.
      $cacheability->addCacheTags(['node:' . $target['nid']]);
      if ($node === NULL) {
        return NULL;
      }
      $access = $node->access('view', NULL, TRUE);
      $cacheability->addCacheableDependency($access);
      $cacheability->addCacheableDependency($node);
      if (!$access->isAllowed()) {
        return NULL;
      }
      $url = $node->toUrl()->toString(TRUE);
      $cacheability->addCacheableDependency($url);
      if ($date === '' && method_exists($node, 'getChangedTime')) {
        $date = \Drupal::service('date.formatter')->format((int) $node->getChangedTime(), 'custom', 'Y-m-d');
      }
      return ['title' => $title !== '' ? $title : (string) $node->label(), 'url' => $url->getGeneratedUrl(), 'date' => $date];
    }
    if ($title === '') {
      return NULL;
    }
    return ['title' => $title, 'url' => $target['url'], 'date' => $date];
  }

  /**
   * Sorts documents.
   */
  public static function sorted(array $docs, string $sort): array {
    usort($docs, static function (array $a, array $b) use ($sort): int {
      return match ($sort) {
        'title' => strnatcasecmp($a['title'], $b['title']) ?: $a['i'] <=> $b['i'],
        // 1.1.0: category A to Z, then title A to Z; no category last.
        'category' => (($a['cat_key'] === '') <=> ($b['cat_key'] === '')) ?: (strnatcasecmp($a['cat_key'], $b['cat_key']) ?: (strnatcasecmp($a['title'], $b['title']) ?: $a['i'] <=> $b['i'])),
        'newest' => strcmp($b['date'], $a['date']) ?: (strnatcasecmp($a['title'], $b['title']) ?: $a['i'] <=> $b['i']),
        'oldest' => strcmp($a['date'], $b['date']) ?: (strnatcasecmp($a['title'], $b['title']) ?: $a['i'] <=> $b['i']),
        default => $a['i'] <=> $b['i'],
      };
    });
    return $docs;
  }


  /**
   * Whether Meck Font Awesome is installed (1.6.0).
   */
  public static function iconsAvailable(): bool {
    return \Drupal::moduleHandler()->moduleExists('meck_fontawesome');
  }

}
