<?php

declare(strict_types=1);

namespace Drupal\meck_news_page\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Plugin\Context\EntityContextDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\meck_news_page\FieldSetup;
use Drupal\node\NodeInterface;

/**
 * The news story body (Figma "News Pg", 472:10274).
 *
 * A "News" breadcrumb, the story text with the featured image on the right
 * (its title and caption under it), and an optional photo gallery below.
 */
#[Block(
  id: 'meck_news_story',
  admin_label: new TranslatableMarkup('Meck news story'),
  category: new TranslatableMarkup('Mecklenburg Components'),
  context_definitions: [
    'entity' => new EntityContextDefinition('entity:node', new TranslatableMarkup('Content')),
  ],
)]
final class NewsStoryBlock extends BlockBase {

  /**
   * Paths tried, in order, for the breadcrumb's "News" link.
   */
  public const NEWS_PATHS = ['/news', '/county-news', '/newsroom'];

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return ['label_display' => '0'] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $node = $this->getContextValue('entity');
    if (!$node instanceof NodeInterface) {
      return [];
    }
    $cache = CacheableMetadata::createFromObject($node);
    $cache->addCacheTags(['path_alias_list', 'node_list:meck_page']);

    $body = [];
    if ($node->hasField('field_details') && !$node->get('field_details')->isEmpty()) {
      $item = $node->get('field_details')->first();
      $body = static::bodyParts((string) $item->value, (string) $item->format, $node->language()->getId(), (string) $node->label(), 'news:' . $node->id());
    }

    $image = [];
    if ($node->hasField('field_image') && !$node->get('field_image')->isEmpty()) {
      $image = $node->get('field_image')->view([
        'label' => 'hidden',
        'type' => 'entity_reference_entity_view',
        'settings' => ['view_mode' => 'default'],
      ]);
    }
    $image_title = $node->hasField(FieldSetup::IMAGE_TITLE) ? trim((string) ($node->get(FieldSetup::IMAGE_TITLE)->value ?? '')) : '';
    $image_caption = $node->hasField(FieldSetup::IMAGE_CAPTION) ? trim((string) ($node->get(FieldSetup::IMAGE_CAPTION)->value ?? '')) : '';

    $gallery = static::gallery($node);

    $build = [
      '#theme' => 'meck_news_story',
      '#news_url' => static::newsUrl(),
      '#title' => (string) $node->label(),
      '#body' => $body,
      '#image' => $image ?: NULL,
      '#image_title' => $image ? $image_title : '',
      '#image_caption' => $image ? $image_caption : '',
      '#gallery' => $gallery ?: NULL,
      '#attached' => ['library' => ['meck_news_page/news_page']],
    ];
    $cache->applyTo($build);
    return $build;
  }

  /**
   * The story's photo gallery, or [] without one.
   */
  public static function gallery(NodeInterface $node): array {
    if (!$node->hasField(FieldSetup::GALLERY) || $node->get(FieldSetup::GALLERY)->isEmpty()
      || !\Drupal::service('plugin.manager.field.formatter')->hasDefinition('responsive_photo_gallery_media')) {
      return [];
    }
    return $node->get(FieldSetup::GALLERY)->view(['label' => 'hidden', 'type' => 'responsive_photo_gallery_media']);
  }

  /**
   * The site's news listing for the breadcrumb, or the home page.
   */
  public static function newsUrl(): string {
    $validator = \Drupal::service('path.validator');
    foreach (self::NEWS_PATHS as $path) {
      $url = $validator->getUrlIfValid($path);
      if ($url instanceof Url && $url->isRouted() && $url->getRouteName() !== '<front>') {
        return $url->toString();
      }
    }
    return Url::fromRoute('<front>')->toString();
  }

  /**
   * Gives each embedded player a title and a full-width 16:9 size (#399).
   *
   * Videos pasted into story text had no iframe title and showed at the
   * browser's 300 by 150 default. A player without a title gets
   * "Video: <story title>"; width and height attributes are dropped so CSS
   * sizes it.
   */
  public static function titleFrames(string $html, string $story): string {
    if (stripos($html, '<iframe') === FALSE) {
      return $html;
    }
    $dom = \Drupal\Component\Utility\Html::load($html);
    $n = 0;
    foreach ($dom->getElementsByTagName('iframe') as $frame) {
      $n++;
      if (trim($frame->getAttribute('title')) === '') {
        // Plain text: the DOM escapes it once on output.
        $frame->setAttribute('title', (string) new TranslatableMarkup('Video:') . ' ' . $story . ($n > 1 ? " ($n)" : ''));
      }
      $frame->removeAttribute('width');
      $frame->removeAttribute('height');
      if (!$frame->hasAttribute('loading')) {
        $frame->setAttribute('loading', 'lazy');
      }
      $class = trim($frame->getAttribute('class') . ' meck-news-story__frame');
      $frame->setAttribute('class', $class);
    }
    return \Drupal\Component\Utility\Html::serialize($dom);
  }

  /**
   * The story text, with YouTube players shown as the YouTube component.
   *
   * Mike, Dec. 6, 2026: iframes in story text are replaced with the
   * Responsive YouTube component when they are YouTube. The text is split
   * at each YouTube player (at the top-level element holding it); the text
   * pieces keep their text format and the players use the component's
   * renderer (facade, captions, privacy-enhanced). Other iframes keep a
   * title and a 16:9 size (titleFrames()).
   *
   * @return array<int|string, mixed>
   *   A render array.
   */
  public static function bodyParts(string $html, string $format, string $langcode, string $story, string $seed): array {
    $text = fn(string $h) => ['#type' => 'processed_text', '#text' => static::titleFrames($h, $story), '#format' => $format, '#langcode' => $langcode];
    return static::splitVideos($html, $text, $story, $seed);
  }

  /**
   * Splits story HTML at its YouTube players (see bodyParts()).
   *
   * @param string $html
   *   The story HTML.
   * @param callable $text
   *   Turns a piece of HTML into a render array.
   * @param string $story
   *   The story title, for player titles.
   * @param string $seed
   *   A value that is unique to the story, for player IDs.
   *
   * @return array<int|string, mixed>
   *   A render array.
   */
  public static function splitVideos(string $html, callable $text, string $story, string $seed): array {
    if (!preg_match('~<iframe[^>]+youtu(?:\.be|be\.com|be-nocookie\.com)~i', $html) || !\Drupal::hasService('responsive_youtube.renderer')) {
      return $text($html);
    }
    $renderer = \Drupal::service('responsive_youtube.renderer');
    $dom = \Drupal\Component\Utility\Html::load($html);
    $body = $dom->getElementsByTagName('body')->item(0);
    $parts = [];
    $buffer = '';
    $count = 0;
    foreach (iterator_to_array($body->childNodes) as $node) {
      $frames = [];
      if ($node instanceof \DOMElement) {
        $list = $node->tagName === 'iframe' ? [$node] : iterator_to_array($node->getElementsByTagName('iframe'));
        foreach ($list as $frame) {
          if (preg_match('~youtu(?:\.be|be\.com|be-nocookie\.com)~i', $frame->getAttribute('src'))) {
            $frames[] = $frame;
          }
        }
      }
      if (!$frames) {
        $buffer .= $dom->saveHTML($node);
        continue;
      }
      $videos = [];
      foreach ($frames as $frame) {
        $title = trim($frame->getAttribute('title'));
        if ($title === '' || preg_match('/^youtube( video)?( player)?$/i', $title)) {
          $title = (string) new TranslatableMarkup('Video:') . ' ' . $story;
        }
        $video = $renderer->build(['url' => $frame->getAttribute('src'), 'title' => $title], [], $seed . ':' . (++$count));
        if ($video) {
          $videos[] = $video;
          $frame->parentNode->removeChild($frame);
        }
      }
      // What is left of the element (text around the player), if anything.
      $rest = $node instanceof \DOMElement && $node->tagName === 'iframe' ? '' : $dom->saveHTML($node);
      if (trim(strip_tags($rest, '<img><a><video><audio>')) !== '') {
        $buffer .= $rest;
      }
      if ($buffer !== '') {
        $parts[] = $text($buffer);
        $buffer = '';
      }
      foreach ($videos as $video) {
        $parts[] = ['#type' => 'container', '#attributes' => ['class' => ['meck-news-story__video']], 'video' => $video];
      }
    }
    if ($buffer !== '') {
      $parts[] = $text($buffer);
    }
    return $parts;
  }

}
