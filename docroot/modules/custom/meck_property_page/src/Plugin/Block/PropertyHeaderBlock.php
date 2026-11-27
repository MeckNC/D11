<?php

declare(strict_types=1);

namespace Drupal\meck_property_page\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\Context\EntityContextDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_property_page\Icons;
use Drupal\meck_property_page\PropertyData;

/**
 * The property header (Figma Park Details).
 *
 * Photo, name, amenity icons, tag, summary, address with Directions, hours,
 * buttons and the alert.
 * The name is the page's H1, so this replaces the Meck page title block on
 * park and historic property pages.
 */
#[Block(
  id: 'meck_property_header',
  admin_label: new TranslatableMarkup('Meck property header'),
  category: new TranslatableMarkup('Mecklenburg Components'),
  context_definitions: [
    'entity' => new EntityContextDefinition('entity:node', new TranslatableMarkup('Content')),
  ],
)]
class PropertyHeaderBlock extends PropertyBlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return ['heading_level' => 'h1'];
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $form['heading_level'] = [
      '#type' => 'select',
      '#title' => $this->t('Name heading'),
      '#options' => ['h1' => 'H1', 'h2' => 'H2'],
      '#default_value' => $this->configuration['heading_level'] ?? 'h1',
      '#description' => $this->t('H1 unless the page already has one.'),
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $this->configuration['heading_level'] = $form_state->getValue('heading_level') === 'h2' ? 'h2' : 'h1';
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $node = $this->node();
    if (!$node) {
      return [];
    }
    $data = PropertyData::header($node);
    $image = NULL;
    $tags = [];
    if (\Drupal::hasService('meck_news_listing.card_image')) {
      $image = \Drupal::service('meck_news_listing.card_image')->forNode($node);
      $tags = (array) ($image['tags'] ?? []);
    }
    return [
      '#theme' => 'meck_property_header',
      '#title' => $data['title'],
      '#image' => $image ? ['src' => $image['src'], 'alt' => $image['alt'] ?? ''] : NULL,
      '#icons' => Icons::withMarkup($data['icons']),
      '#tag' => $data['tag'],
      '#summary' => $data['summary'],
      '#address' => $data['address'],
      '#directions' => $data['directions'],
      '#hours' => $data['hours'],
      '#buttons' => $data['buttons'],
      '#alert' => $data['alert'] !== '' ? ['#markup' => $data['alert']] : NULL,
      '#heading_level' => ($this->configuration['heading_level'] ?? 'h1') === 'h2' ? 'h2' : 'h1',
      '#attached' => ['library' => ['meck_property_page/page', ...Icons::library()]],
      '#cache' => $this->cacheFor($node, $tags),
    ];
  }

}
