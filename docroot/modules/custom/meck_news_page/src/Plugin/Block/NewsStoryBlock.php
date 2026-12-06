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
      $body = $node->get('field_details')->view(['label' => 'hidden']);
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

    $gallery = [];
    if ($node->hasField(FieldSetup::GALLERY) && !$node->get(FieldSetup::GALLERY)->isEmpty()
      && \Drupal::service('plugin.manager.field.formatter')->hasDefinition('responsive_photo_gallery_media')) {
      $gallery = $node->get(FieldSetup::GALLERY)->view(['label' => 'hidden', 'type' => 'responsive_photo_gallery_media']);
    }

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

}
