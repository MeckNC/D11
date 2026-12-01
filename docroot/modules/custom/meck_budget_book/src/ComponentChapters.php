<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book;

use Drupal\Core\Render\BubbleableMetadata;
use Drupal\document_list\DocumentListData;
use Drupal\document_list\DocumentListRenderer;
use Drupal\interactive_timeline\TimelineData;
use Drupal\interactive_timeline\TimelineRenderer;

/**
 * The /budget chapters built from other components (1.7.0).
 *
 * After Budget at a glance, the book can show "Budget documents" (the
 * Document list component, Compact cards) and "How this budget was made"
 * (the Interactive timeline component, horizontal, white). Each is edited
 * per budget year, like the chapter intro texts (Text and workbooks >
 * Chapters from components), and stored in the year's texts JSON under
 * chapter_documents and chapter_process, so no table or config changes.
 * A chapter with nothing in it is not shown and has no Contents link.
 *
 * The book sets the chapter title, heading level, layout, style and
 * background, so every year looks the same; editors pick the documents and
 * write the entries (and pick the entry the timeline opens on).
 */
final class ComponentChapters {

  /**
   * Chapter key => [anchor id, title, component module].
   */
  public const CHAPTERS = [
    'documents' => ['budget-documents', 'Budget documents', 'document_list'],
    // 1.9.0: the Budget Roadmap, shown inside the Introduction chapter.
    'process' => ['budget-process', 'Budget Roadmap', 'interactive_timeline'],
  ];

  /**
   * The key in the year's texts JSON.
   */
  public static function textKey(string $chapter): string {
    return 'chapter_' . $chapter;
  }

  /**
   * Whether the component module of a chapter is there.
   */
  public static function available(string $chapter): bool {
    return isset(self::CHAPTERS[$chapter]) && \Drupal::moduleHandler()->moduleExists(self::CHAPTERS[$chapter][2]);
  }

  /**
   * Saved settings (raw, as the component's builder element saved them).
   */
  public static function saved(array $year, string $chapter): array {
    $v = $year['texts'][self::textKey($chapter)]['data'] ?? [];
    return is_array($v) ? $v : [];
  }

  /**
   * The settings for the editor form: saved ones, or this chapter's
   * starting values (the approved look: Compact cards without the filter
   * and sort tools; horizontal white timeline).
   */
  public static function formDefaults(array $year, string $chapter): array {
    $saved = self::saved($year, $chapter);
    if ($chapter === 'documents') {
      return $saved ? DocumentListData::normalize($saved) : self::fixed('documents', ['sort' => 'manual', 'show_filter' => FALSE, 'show_sort' => FALSE, 'show_category' => FALSE, 'show_date' => TRUE] + DocumentListData::defaults(), 2);
    }
    return $saved ? TimelineData::normalize($saved) : self::fixed('process', TimelineData::defaults(), 2);
  }

  /**
   * The settings the book always sets for a chapter.
   */
  public static function fixed(string $chapter, array $d, int $level): array {
    $level = (string) max(2, min(6, $level));
    $d['heading'] = self::CHAPTERS[$chapter][1];
    $d['heading_level'] = $level;
    // Looks like the other chapter headings (meckco-heading-2) at any level.
    $d['heading_display'] = '2';
    $d['heading_highlight'] = '';
    $d['heading_center'] = FALSE;
    if ($chapter === 'documents') {
      $d['heading_none'] = FALSE;
      $d['style'] = 'compact';
      $d['layout'] = 'list';
      $d['background'] = '';
    }
    else {
      $d['show_heading'] = TRUE;
      $d['layout'] = 'horizontal';
      $d['background'] = 'white';
    }
    return $d;
  }

  /**
   * Render arrays for the chapters of a year, keyed by chapter, in order.
   *
   * @param array $year
   *   The year row (Store::year()).
   * @param string $top_title
   *   The book title, for the Back to top label.
   * @param int $shift
   *   Heading shift of the book (Builder::shift(); 0 on /budget with H1).
   * @param \Drupal\Core\Render\BubbleableMetadata $meta
   *   Collects the cache metadata of chapters that render nothing.
   *
   * @return array
   *   mbb_chapter render arrays (with #component_heading).
   */
  public static function build(array $year, string $top_title, int $shift, BubbleableMetadata $meta, array $skip = []): array {
    $out = [];
    $fy = (int) $year['fy'];
    foreach (self::CHAPTERS as $chapter => [$id, $title]) {
      if (in_array($chapter, $skip, TRUE)) {
        continue;
      }
      $saved = self::saved($year, $chapter);
      if (!$saved || !self::available($chapter)) {
        continue;
      }
      $level = 2 + $shift;
      if ($chapter === 'documents') {
        $d = self::fixed('documents', DocumentListData::normalize($saved), $level);
        $el = DocumentListRenderer::build($d, 'meck_budget_book:documents:' . $fy);
        $hid = isset($el['#props']['id']) ? $el['#props']['id'] . '-t' : NULL;
      }
      else {
        $d = self::fixed('process', TimelineData::normalize($saved), $level);
        $el = TimelineRenderer::build($d, 'meck_budget_book:process:' . $fy);
        $hid = isset($el['#props']['id']) ? $el['#props']['id'] . '-h' : NULL;
      }
      if (empty($el['#type'])) {
        // Nothing to show (no documents the visitor can see, or no
        // entries); keep the cache metadata so it shows once there are.
        $meta->merge(BubbleableMetadata::createFromRenderArray($el));
        continue;
      }
      $out[$chapter] = [
        '#theme' => 'mbb_chapter',
        '#id' => $id,
        '#title' => $title,
        '#component_heading' => $hid,
        '#modifier' => ['component', $chapter],
        '#content' => ['component' => $el],
        '#top_title' => $top_title,
      ];
    }
    return $out;
  }

  /**
   * 1.9.0: the Budget Roadmap timeline at a heading level, for the
   * Introduction chapter. NULL when the year has none (its cache metadata
   * goes to $meta).
   */
  public static function roadmap(array $year, int $level, BubbleableMetadata $meta): ?array {
    $saved = self::saved($year, 'process');
    if (!$saved || !self::available('process')) {
      return NULL;
    }
    $d = self::fixed('process', TimelineData::normalize($saved), $level);
    // A sub-section of the Introduction: its heading looks like an H3.
    $d['heading_display'] = (string) max(3, min(6, $level));
    $el = TimelineRenderer::build($d, 'meck_budget_book:process:' . (int) $year['fy']);
    if (empty($el['#type'])) {
      $meta->merge(BubbleableMetadata::createFromRenderArray($el));
      return NULL;
    }
    return $el;
  }

}
