<?php

declare(strict_types=1);

namespace Drupal\faq_list;

use Drupal\Component\Serialization\Json;
use Drupal\Component\Utility\Html;
use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\Core\Render\BubbleableMetadata;
use Drupal\Core\Render\Markup;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\ComponentColors;

/**
 * Builds the FAQ list render array.
 */
final class FaqListRenderer {

  use HeadingSettingsTrait;

  /**
   * Background setting => hex, for button contrast.
   */
  public const BACKGROUNDS = [
    '' => '#ffffff',
    'color-white' => '#ffffff',
    'color-faded-purple' => '#f5f5fa',
    'color-overlay-gray' => '#f5f5f6',
  ];

  /**
   * Builds the block.
   */
  public static function build(array $section, string $seed): array {
    // Bubbleable, so the answers' text format cache tags and any assets
    // their filters attach reach the block.
    $cacheability = new BubbleableMetadata();
    $cacheability->addCacheTags(['config:system.theme']);
    $items = array_values(array_filter($section['questions'] ?? [], static fn (array $q): bool => !FaqListData::isEmptyItem('questions', $q) && trim((string) $q['question']) !== ''));
    if (!$items) {
      $build = [];
      $cacheability->applyTo($build);
      return $build;
    }
    $heading = static::headingProps($section);
    $id = Html::getUniqueId('faq-' . substr(hash('sha256', $seed), 0, 8));

    // Group by topic (case-insensitive), in the order topics first appear.
    $groups = [];
    $has_topics = FALSE;
    foreach ($items as $q) {
      $topic = trim((string) $q['topic']);
      $has_topics = $has_topics || $topic !== '';
      $key = $topic === '' ? "\0other" : mb_strtolower($topic);
      $groups[$key] ??= ['title' => $topic, 'items' => []];
      $groups[$key]['items'][] = $q;
    }
    // Questions with no topic go last, under "Other questions".
    if (isset($groups["\0other"])) {
      $other = $groups["\0other"];
      unset($groups["\0other"]);
      if ($has_topics) {
        $other['title'] = (string) new TranslatableMarkup('Other questions');
      }
      $groups["\0other"] = $other;
    }
    $out = [];
    $n = 0;
    $ld = [];
    $deep = !empty($section['deep_links']);
    $used = [];
    foreach (array_values($groups) as $gi => $g) {
      $qs = [];
      foreach ($g['items'] as $q) {
        $n++;
        $answer = $q['answer'];
        if (is_string($answer)) {
          // Saved before 1.2.0: plain text, rendered exactly as before.
          $html = NULL;
          $blocks = static::answerBlocks($answer);
          $plain = $answer;
        }
        else {
          // Rich text, filtered through the format saved with it.
          $html = static::answerHtml((string) ($answer['value'] ?? ''), $answer['format'] ?? NULL, $cacheability);
          $blocks = [];
          $plain = FormattedText::toPlainText((string) $html);
        }
        $qs[] = [
          'id' => $deep ? static::anchor(trim((string) $q['question']), $used) : $id . '-q' . $n,
          'question' => trim((string) $q['question']),
          'html' => $html,
          'blocks' => $blocks,
        ];
        $ld[] = [
          '@type' => 'Question',
          'name' => trim((string) $q['question']),
          'acceptedAnswer' => ['@type' => 'Answer', 'text' => trim((string) preg_replace('/\s+/u', ' ', $plain))],
        ];
      }
      $out[] = [
        'id' => $id . '-topic-' . ($gi + 1),
        'title' => $has_topics ? $g['title'] : '',
        'questions' => $qs,
      ];
    }
    // 1.3.3: the "Copy link" buttons are theme-red outline buttons on the
    // block background; on a tint they get the shared dark Poppy outline.
    $copy = ['classes' => [], 'style' => ''];
    if ($deep) {
      $copy_bg = static::BACKGROUNDS[$section['background']] ?? ComponentColors::hex((string) $section['background']) ?? '#ffffff';
      $copy = ButtonStyles::build('secondary', '', 'faq', $copy_bg);
    }
    $help_url = FaqListData::safeUrl((string) $section['help_link_url']);
    $help = NULL;
    if ($help_url !== NULL && trim((string) $section['help_link_text']) !== '') {
      $bg = static::BACKGROUNDS[$section['background']] ?? ComponentColors::hex((string) $section['background']) ?? '#ffffff';
      $style = ButtonStyles::build('secondary', $section['button_color'], 'faq', $bg);
      $help = [
        'text' => trim((string) $section['help_text']),
        'link_text' => trim((string) $section['help_link_text']),
        'url' => $help_url,
        'classes' => implode(' ', $style['classes']),
        'style' => $style['style'],
      ];
    }
    $reviewed = NULL;
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $section['reviewed'])) {
      $date = DrupalDateTime::createFromFormat('Y-m-d', $section['reviewed'], 'America/New_York');
      $reviewed = ['iso' => $section['reviewed'], 'text' => ApDate::date($section['reviewed'])];
    }
    $build = [
      '#type' => 'component',
      '#component' => 'faq_list:faq-list',
      '#props' => [
        'id' => $id,
        'title' => $section['heading'],
        'title_level' => $heading['level'],
        'heading_classes' => $heading['classes'],
        'topic_level' => $heading['sub_level'],
        'question_level' => $has_topics ? $heading['sub2_level'] : $heading['sub_level'],
        'intro' => $section['intro'],
        'reviewed' => $reviewed,
        'background_class' => static::backgroundClass($section['background']),
        // Theme-independent roles (1.3.0): non-default palette picks only.
        'block_style' => static::rootStyle($section),
        'groups' => $out,
        'total' => $n,
        'show_filter' => !empty($section['show_filter']),
        'filter_label' => $section['filter_label'] ?: (string) new TranslatableMarkup('Filter questions'),
        'filter_hint' => $section['filter_hint'],
        'none_text' => $section['none_text'] ?: (string) new TranslatableMarkup('No questions match. Try a different word.'),
        'show_topics' => !empty($section['show_topics']) && $has_topics && count($out) > 1,
        'show_top' => !empty($section['show_top']),
        'help' => $help,
        'deep_links' => $deep,
        'copy_classes' => $copy['classes'] ? implode(' ', array_merge($copy['classes'], ['faq__copy'])) : '',
        'copy_style' => $copy['style'],
        'icons' => $deep ? ['link' => Icons::markup('link', 'faq__copy-ico'), 'check' => Icons::markup('check', 'faq__copied-ico')] : [],
      ],
      '#attached' => static::headingAttached(),
    ];
    if ($deep) {
      foreach (Icons::libraries() as $library) {
        $build['#attached']['library'][] = $library;
      }
    }
    if ($help && !ButtonStyles::themeHasMeckButtons()) {
      $build['#attached']['library'][] = 'faq_list/button_fallback';
    }
    if (!empty($section['jsonld'])) {
      $json = Json::encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $ld]);
      $build['#attached']['html_head'][] = [[
        '#type' => 'html_tag',
        '#tag' => 'script',
        '#attributes' => ['type' => 'application/ld+json'],
        // Json::encode() escapes <, >, ', " and &, so this cannot end the tag.
        '#value' => Markup::create($json),
      ], 'faq_list_' . $id];
    }
    // applyTo() replaces #attached, so keep the block's own attachments.
    $cacheability->addAttachments($build['#attached']);
    $cacheability->applyTo($build);
    return $build;
  }

  /**
   * A stable anchor (HTML id) for a question, made from its text.
   *
   * "How do I appeal my value?" becomes "faq-how-do-i-appeal-my-value".
   * Repeated questions in one block get "-2", "-3"; Html::getUniqueId()
   * keeps ids unique when several FAQ blocks are on one page (the script
   * also fixes duplicates left by render caching).
   *
   * @param string $question
   *   The question text.
   * @param array $used
   *   Slugs already used in this block (updated).
   */
  public static function anchor(string $question, array &$used): string {
    $slug = static::slug($question);
    $base = $slug;
    $i = 1;
    while (isset($used[$slug])) {
      $slug = $base . '-' . (++$i);
    }
    $used[$slug] = TRUE;
    return Html::getUniqueId($slug);
  }

  /**
   * The slug part of an anchor: "faq-" and up to 60 lowercase ASCII
   * letters, digits and hyphens, cut at a word boundary.
   */
  public static function slug(string $text): string {
    if (\Drupal::hasService('transliteration')) {
      $text = \Drupal::service('transliteration')->transliterate($text, 'en', '');
    }
    $text = strtolower((string) preg_replace('/[^A-Za-z0-9]+/', '-', $text));
    $text = trim($text, '-');
    if (strlen($text) > 60) {
      $cut = substr($text, 0, 61);
      $pos = strrpos($cut, '-');
      $text = $pos !== FALSE && $pos > 20 ? substr($cut, 0, $pos) : substr($text, 0, 60);
      $text = rtrim($text, '-');
    }
    return 'faq-' . ($text === '' ? 'question' : $text);
  }

  /**
   * Filters a rich text answer with its saved format.
   *
   * Uses a processed_text element (FormattedText::build()), rendered here so
   * the same filtered HTML feeds the page and the FAQPage structured data.
   * Cache tags and attachments are kept in $metadata. A filter error shows the
   * answer as escaped plain text instead of blanking the block.
   */
  public static function answerHtml(string $text, mixed $format, BubbleableMetadata $metadata): Markup {
    $element = FormattedText::build($text, $format, 'an FAQ answer');
    try {
      $html = (string) \Drupal::service('renderer')->renderInIsolation($element);
      $metadata->addCacheableDependency(BubbleableMetadata::createFromRenderArray($element));
      $metadata->addAttachments($element['#attached'] ?? []);
    }
    catch (\Throwable $e) {
      \Drupal::logger('faq_list')->error('Could not filter an FAQ answer: @message', ['@message' => $e->getMessage()]);
      $html = '<p>' . nl2br(Html::escape(FormattedText::toPlainText($text))) . '</p>';
    }
    return Markup::create($html);
  }

  /**
   * HTML for answer blocks, the same markup the template prints for them.
   *
   * Used to open a plain text answer saved before 1.2.0 in the rich text
   * editor without losing its paragraphs, line breaks, lists or links.
   */
  public static function blocksToHtml(array $blocks): string {
    $parts = static function (array $ps): string {
      $out = '';
      foreach ($ps as $p) {
        $text = Html::escape((string) $p['text']);
        $out .= isset($p['url']) ? '<a href="' . Html::escape((string) $p['url']) . '">' . $text . '</a>' : $text;
      }
      return $out;
    };
    $html = [];
    foreach ($blocks as $b) {
      if ($b['type'] === 'ul') {
        $html[] = '<ul>' . implode('', array_map(static fn (array $it): string => '<li>' . $parts($it) . '</li>', $b['items'])) . '</ul>';
      }
      else {
        $html[] = '<p>' . implode('<br>', array_map($parts, $b['lines'])) . '</p>';
      }
    }
    return implode("\n", $html);
  }

  /**
   * Splits a plain text answer into paragraphs and bulleted lists.
   *
   * A blank line starts a new paragraph; lines that start with "- ", "* " or
   * "• " are list items. Each text run is split into parts so that web and
   * email addresses and phone numbers become links. Everything is printed
   * by Twig with auto-escaping; no HTML is accepted.
   *
   * @return array<int, array{type: string, parts?: array, items?: array}>
   *   Blocks: ['type' => 'p', 'lines' => [parts, ...]] or
   *   ['type' => 'ul', 'items' => [parts, ...]].
   */
  public static function answerBlocks(string $text): array {
    $text = str_replace(["\r\n", "\r"], "\n", trim($text));
    $blocks = [];
    foreach (preg_split('/\n[ \t]*\n/', $text) ?: [] as $chunk) {
      $lines = [];
      $list = [];
      foreach (explode("\n", $chunk) as $line) {
        if (preg_match('/^\s*(?:[-*]|\x{2022})\s+(.+)$/u', $line, $m)) {
          if ($lines) {
            $blocks[] = ['type' => 'p', 'lines' => $lines];
            $lines = [];
          }
          $list[] = static::parts(trim($m[1]));
        }
        elseif (trim($line) !== '') {
          if ($list) {
            $blocks[] = ['type' => 'ul', 'items' => $list];
            $list = [];
          }
          $lines[] = static::parts(trim($line));
        }
      }
      if ($lines) {
        $blocks[] = ['type' => 'p', 'lines' => $lines];
      }
      if ($list) {
        $blocks[] = ['type' => 'ul', 'items' => $list];
      }
    }
    return $blocks;
  }

  /**
   * Splits text into plain and linked parts.
   *
   * @return array<int, array{text: string, url?: string}>
   *   Parts.
   */
  public static function parts(string $text): array {
    $re = '~(?<url>https?://[^\s<>"]*[^\s<>".,;:!?\)\]\x{201d}\x{2019}])|(?<email>[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,})|(?<tel>(?<![\d\-])(?:\(\d{3}\)\s?|\d{3}[\-.\s])\d{3}[\-.]\d{4}(?![\d\-]))~u';
    $parts = [];
    $pos = 0;
    if (preg_match_all($re, $text, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
      foreach ($matches as $m) {
        [$found, $offset] = $m[0];
        if ($offset > $pos) {
          $parts[] = ['text' => substr($text, $pos, $offset - $pos)];
        }
        if (!empty($m['url'][0]) && $m['url'][1] >= 0) {
          $parts[] = ['text' => $found, 'url' => $found];
        }
        elseif (!empty($m['email'][0]) && $m['email'][1] >= 0) {
          $parts[] = ['text' => $found, 'url' => 'mailto:' . $found];
        }
        else {
          $digits = preg_replace('/\D/', '', $found);
          $parts[] = ['text' => $found, 'url' => 'tel:+1' . $digits];
        }
        $pos = $offset + strlen($found);
      }
    }
    if ($pos < strlen($text)) {
      $parts[] = ['text' => substr($text, $pos)];
    }
    return $parts;
  }

}
