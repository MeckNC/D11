<?php

declare(strict_types=1);

namespace Drupal\meck_department_listing\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\Heading;
use Drupal\meck_department_listing\DepartmentCards;
use Drupal\meck_department_listing\DepartmentIcon;
use Drupal\meck_icon_card\IconCardColors;
use Drupal\meck_icon_card\IconCardData;
use Drupal\meck_icon_card\IconCardRenderer;

/**
 * Lists the Department taxonomy as Icon Cards.
 *
 * Each published Department term with a site link becomes a card: its icon
 * (Icon field), its name linked to its site, and "A division of …" when it
 * has a parent term. Adding, renaming or moving a department in Taxonomy >
 * Department updates every listing.
 */
#[Block(
  id: 'meck_department_listing',
  admin_label: new TranslatableMarkup('Meck Department Listing'),
  category: new TranslatableMarkup('MeckNC Components'),
)]
final class DepartmentListingBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return DepartmentCards::DEFAULTS + ['label_display' => '0'] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $c = DepartmentCards::settings($this->configuration);
    $form['heading'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Heading'),
      '#default_value' => $c['heading'],
      '#maxlength' => 120,
      '#description' => $this->t('Optional. Shown above the cards.'),
    ];
    $form['heading_level'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading level'),
      '#options' => array_combine(range(2, 6), array_map(static fn($n) => "H$n", range(2, 6))),
      '#default_value' => $c['heading_level'],
    ];
    $form['heading_display'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading style'),
      '#options' => Heading::displayOptions(),
      '#default_value' => $c['heading_display'],
      '#description' => $this->t('How big the heading looks. It does not change the heading level.'),
    ];
    $form['card_level'] = [
      '#type' => 'select',
      '#title' => $this->t('Card title level'),
      '#options' => ['auto' => $this->t('Automatic: one below the heading, or H2 with no heading')] + array_combine(range(2, 6), array_map(static fn($n) => "H$n", range(2, 6))),
      '#default_value' => $c['card_level'],
      '#description' => $this->t('The heading level of each department name. Pick the level that fits the page outline.'),
    ];
    $form['card_display'] = [
      '#type' => 'select',
      '#title' => $this->t('Card title style'),
      '#options' => array_diff_key(Heading::displayOptions(), [Heading::HIDDEN => TRUE]),
      '#default_value' => $c['card_display'],
      '#description' => $this->t('How big the department names look. It does not change their heading level.'),
    ];
    $form['intro'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Introduction'),
      '#default_value' => $c['intro'],
      '#maxlength' => 300,
    ];
    $form['columns'] = [
      '#type' => 'select',
      '#title' => $this->t('Columns on wide screens'),
      '#options' => ['auto' => $this->t('Automatic')] + array_combine(range(1, 6), range(1, 6)),
      '#default_value' => $c['columns'],
    ];
    $form['sort'] = [
      '#type' => 'radios',
      '#title' => $this->t('Order'),
      '#options' => ['name' => $this->t('A to Z'), 'weight' => $this->t('As ordered in Taxonomy > Department')],
      '#default_value' => $c['sort'],
    ];
    $form['show_divisions'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Include divisions'),
      '#description' => $this->t('Departments with a parent department, shown with "A division of …".'),
      '#default_value' => $c['show_divisions'],
    ];
    $options = [];
    foreach ($this->terms() as $row) {
      $options[$row['uuid']] = $row['name'];
    }
    asort($options);
    $form['exclude'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Leave out'),
      '#options' => $options,
      '#default_value' => array_values(array_intersect($c['exclude'], array_keys($options))),
      '#description' => $this->t('Departments not to show in this listing.'),
    ];
    $form['help'] = [
      '#markup' => '<p>' . $this->t('Cards come from Structure > Taxonomy > Department: each department\'s name, site link, Icon and parent. Departments without a site link are not shown.') . '</p>',
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $values = DepartmentCards::settings([
      'heading' => $form_state->getValue('heading'),
      'heading_level' => $form_state->getValue('heading_level'),
      'card_level' => $form_state->getValue('card_level'),
      'heading_display' => $form_state->getValue('heading_display'),
      'card_display' => $form_state->getValue('card_display'),
      'intro' => $form_state->getValue('intro'),
      'columns' => $form_state->getValue('columns'),
      'sort' => $form_state->getValue('sort'),
      'show_divisions' => $form_state->getValue('show_divisions'),
      'exclude' => array_keys(array_filter((array) $form_state->getValue('exclude'))),
    ]);
    foreach ($values as $key => $value) {
      $this->configuration[$key] = $value;
    }
  }

  /**
   * Department term rows for DepartmentCards::cards().
   */
  protected function terms(): array {
    $storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
    if (!\Drupal::entityTypeManager()->getStorage('taxonomy_vocabulary')->load(DepartmentIcon::VOCABULARY)) {
      return [];
    }
    $tree = $storage->loadTree(DepartmentIcon::VOCABULARY, 0, NULL, TRUE);
    $names = [];
    foreach ($tree as $term) {
      $names[$term->id()] = $term->label();
    }
    $rows = [];
    foreach ($tree as $term) {
      $parent = '';
      foreach ((array) $term->parents as $pid) {
        if ($pid && isset($names[$pid])) {
          $parent = $names[$pid];
          break;
        }
      }
      $rows[] = [
        'uuid' => $term->uuid(),
        'name' => $term->label(),
        'url' => $term->hasField('field_department_url') ? (string) ($term->get('field_department_url')->uri ?? '') : '',
        'parent' => $parent,
        'icon' => $term->hasField(DepartmentIcon::FIELD) ? (string) ($term->get(DepartmentIcon::FIELD)->value ?? '') : '',
        'color' => $term->hasField('field_meck_color') ? (string) ($term->get('field_meck_color')->value ?? '') : '',
        'weight' => (int) $term->getWeight(),
        'published' => $term->isPublished(),
      ];
    }
    return $rows;
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $c = DepartmentCards::settings($this->configuration);
    $data = IconCardData::normalize([
      'heading' => $c['heading'],
      'heading_level' => $c['heading_level'],
      'intro' => $c['intro'],
      'all_text' => '',
      'all_link' => '',
      'columns' => $c['columns'],
      'cards' => [],
      'also_links' => [],
    ]);
    // Every department, not the Icon Card's 12-card limit; cards without a
    // color take the Icon Card's alternating default.
    $cards = DepartmentCards::cards($this->terms(), $c);
    foreach ($cards as $i => &$card) {
      if ($card['color'] === '') {
        $card['color'] = IconCardColors::defaultFor($i);
      }
    }
    unset($card);
    $data['cards'] = $cards;
    // 1.3.0: the heading and card title styles ('' adds no class), for
    // IconCardRenderer.
    $data['heading_display'] = $c['heading_display'];
    $data['card_display'] = $c['card_display'];
    $build = IconCardRenderer::build($data, 'department-listing:' . hash('sha256', serialize($c)));
    $build['#props']['card_level'] = 'h' . DepartmentCards::cardLevel($c);
    $build['#attached']['library'][] = 'meck_component_base/heading';
    $build['#cache']['tags'] = Cache::mergeTags($build['#cache']['tags'] ?? [], ['taxonomy_term_list:' . DepartmentIcon::VOCABULARY]);
    return $build;
  }

}
