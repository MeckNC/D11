<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Plugin\Context\EntityContextDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * The page's H1 inside a Meck section (replaces Datum's "Page Title").
 *
 * The meck theme turns its own Page title block off on these content types
 * (Datum's page title block printed the H1 inside the layout), and core's
 * Page title block prints nothing inside Layout Builder. This block prints
 * the node title as the one H1, in the Typography H1 tokens (with
 * fallbacks) and the section's text color.
 */
#[Block(
  id: 'meck_layouts_page_title',
  admin_label: new TranslatableMarkup('Meck page title (H1)'),
  category: new TranslatableMarkup('Mecklenburg Components'),
  context_definitions: [
    'entity' => new EntityContextDefinition('entity:node', new TranslatableMarkup('Content')),
  ],
)]
final class PageTitleBlock extends BlockBase {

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
    // Keep the component as a child so Layout Builder leaves its heading
    // attributes on the h1 instead of merging them into the block wrapper.
    $build = [
      'title' => [
        '#type' => 'component',
        '#component' => 'meck_layouts:meck_page_title',
        '#props' => ['title' => (string) $node?->label()],
      ],
    ];
    if ($node) {
      CacheableMetadata::createFromObject($node)->applyTo($build);
    }
    return $build;
  }

}
