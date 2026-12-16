<?php

declare(strict_types=1);

namespace Drupal\meck_news_page\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Plugin\Context\EntityContextDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\LinkField;
use Drupal\meck_news_page\FieldSetup;
use Drupal\node\NodeInterface;

/**
 * The news story title band (Figma "News Pg", 472:10274).
 *
 * A light band with the story title (the page's H1), its published date, the
 * story's banner buttons (up to three) and Share.
 */
#[Block(
  id: 'meck_news_header',
  admin_label: new TranslatableMarkup('Meck news title band'),
  category: new TranslatableMarkup('Mecklenburg Components'),
  context_definitions: [
    'entity' => new EntityContextDefinition('entity:node', new TranslatableMarkup('Content')),
  ],
)]
final class NewsHeaderBlock extends BlockBase {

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
    $build = [
      '#theme' => 'meck_news_header',
      '#title' => (string) $node->label(),
      '#date' => static::date($node),
      '#buttons' => static::buttons($node),
      '#attached' => ['library' => ['meck_news_page/news_page']],
    ];
    // Share: the same dialog as events (Meck Event page), when it is here.
    if (\Drupal::moduleHandler()->moduleExists('meck_event_page')) {
      $id = 'meck-news-share-' . $node->id();
      $build['#share_id'] = $id;
      $build['#share_dialog'] = [
        '#theme' => 'meck_event_share',
        '#share' => ['url' => $node->toUrl('canonical', ['absolute' => TRUE])->toString(), 'title' => (string) $node->label(), 'id' => $id],
        '#heading' => $this->t('Share this story'),
      ];
      $build['#attached']['library'][] = 'meck_event_page/event_page';
    }
    CacheableMetadata::createFromObject($node)->applyTo($build);
    return $build;
  }

  /**
   * The published date: ISO value and "Thursday, Apr 2, 2026".
   *
   * @return array{iso: string, text: string}|null
   *   The date, or NULL when the story has none.
   */
  public static function date(NodeInterface $node): ?array {
    // 1.4.4: no Published date, no date shown (an evergreen page such as
    // Inclement Weather should not show when it was first written).
    $value = $node->hasField('field_published_date') ? (string) ($node->get('field_published_date')->value ?? '') : '';
    return static::formatDate($value);
  }

  /**
   * A saved date (YYYY-MM-DD) as its ISO value and AP style text.
   *
   * @return array{iso: string, text: string}|null
   *   The date, or NULL when it is empty or not a date.
   */
  public static function formatDate(string $value): ?array {
    if ($value === '') {
      return NULL;
    }
    $timestamp = strtotime($value . (str_contains($value, 'T') ? '' : 'T12:00:00'));
    if (!$timestamp) {
      return NULL;
    }
    $formatter = \Drupal::service('date.formatter');
    return [
      'iso' => $formatter->format($timestamp, 'custom', 'Y-m-d'),
      // 1.4.5 (#587): AP style, like the news listing teasers: weekday,
      // AP month ("Sept. 28", "July 24"), no ordinal, and the year only when
      // it isn't this year ("Monday, Nov. 30"; "Monday, April 1, 2024").
      'text' => \Drupal\meck_component_base\ApDate::date(
        $timestamp,
        TRUE,
        $formatter->format($timestamp, 'custom', 'Y') !== $formatter->format(\Drupal::time()->getRequestTime(), 'custom', 'Y'),
      ),
    ];
  }

  /**
   * The story's banner buttons as label and Url pairs.
   *
   * @return array<int, array{label: string, url: \Drupal\Core\Url}>
   *   Up to three buttons; any without a label or a usable link are skipped.
   */
  public static function buttons(NodeInterface $node): array {
    $out = [];
    if (!$node->hasField(FieldSetup::BUTTONS)) {
      return $out;
    }
    foreach ($node->get(FieldSetup::BUTTONS) as $item) {
      $label = trim((string) ($item->title ?? ''));
      if ($label === '') {
        continue;
      }
      try {
        $uri = (string) $item->uri;
        $url = str_starts_with(strtolower($uri), 'tel:') ? LinkField::toUrl($uri) : $item->getUrl();
      }
      catch (\Throwable) {
        continue;
      }
      $out[] = ['label' => $label, 'url' => $url];
      if (count($out) === 3) {
        break;
      }
    }
    return $out;
  }

}
