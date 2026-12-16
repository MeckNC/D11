<?php

declare(strict_types=1);

namespace Drupal\meck_property_page\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\Context\EntityContextDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\ImageSizes;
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
    // 1.5.0: heading_display: '' (as before), '1' to '6' or 'hidden'.
    return ['heading_level' => 'h1', 'heading_display' => ''];
  }

  /**
   * Heading level options, 'h1' => 'H1' ... 'h6' => 'H6' (1.5.0: H1 to H6).
   */
  public static function levels(): array {
    $levels = [];
    foreach (Heading::levelOptions() as $n => $label) {
      $levels['h' . $n] = $label;
    }
    return $levels;
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $level = (string) ($this->configuration['heading_level'] ?? 'h1');
    $form['heading_level'] = [
      '#type' => 'select',
      '#title' => $this->t('Name heading'),
      '#options' => static::levels(),
      '#default_value' => isset(static::levels()[$level]) ? $level : 'h1',
      '#description' => $this->t('Pick the level that fits where the block sits on the page: one H1 per page; H2 for a main section; H3 inside an H2 section. H1 unless the page already has one.'),
    ];
    $form['heading_display'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading style'),
      '#options' => Heading::displayOptions(),
      '#default_value' => $this->configuration['heading_display'] ?? '',
      '#description' => $this->t('How big the heading looks. It does not change the heading level.'),
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $level = (string) $form_state->getValue('heading_level');
    $this->configuration['heading_level'] = isset(static::levels()[$level]) ? $level : 'h1';
    $display = (string) $form_state->getValue('heading_display');
    $this->configuration['heading_display'] = isset(Heading::displayOptions()[$display]) ? $display : '';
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
    $level = (string) ($this->configuration['heading_level'] ?? 'h1');
    $display = (string) ($this->configuration['heading_display'] ?? '');
    $image = NULL;
    $tags = [];
    if (\Drupal::hasService('meck_news_listing.card_image')) {
      $image = \Drupal::service('meck_news_listing.card_image')->forNode($node);
      $tags = (array) ($image['tags'] ?? []);
    }
    return [
      '#theme' => 'meck_property_header',
      '#title' => $data['title'],
      '#image' => $image ? ['src' => $image['src'], 'srcset' => ImageSizes::widen((string) $image['src'], ImageSizes::WIDE) ?: (string) ($image['srcset'] ?? ''), 'alt' => $image['alt'] ?? ''] : NULL,
      '#icons' => Icons::withMarkup($data['icons']),
      '#tag' => $data['tag'],
      '#summary' => $data['summary'],
      '#address' => $data['address'],
      '#directions' => $data['directions'],
      '#hours' => $data['hours'],
      '#buttons' => $data['buttons'],
      '#alert' => $data['alert'] !== '' ? ['#markup' => $data['alert']] : NULL,
      '#heading_level' => isset(static::levels()[$level]) ? $level : 'h1',
      '#heading_display' => isset(Heading::displayOptions()[$display]) ? $display : '',
      '#attached' => ['library' => ['meck_property_page/page', 'meck_component_base/heading', ...Icons::library()]],
      '#cache' => $this->cacheFor($node, $tags),
    ];
  }

}
