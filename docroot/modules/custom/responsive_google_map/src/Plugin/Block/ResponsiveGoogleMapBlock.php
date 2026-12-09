<?php

declare(strict_types=1);

namespace Drupal\responsive_google_map\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\HeadingSettingsTrait;
use Drupal\responsive_google_map\MapData;
use Drupal\responsive_google_map\MapRenderer;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\HowtoVideo;
use Drupal\meck_component_base\BlockWidth;

/**
 * An accessible, responsive Google map.
 *
 * Intended for Layout Builder (fits any section column) and the regular block
 * layout. The map is stored in the block configuration.
 */
#[Block(
  id: 'responsive_google_map',
  admin_label: new TranslatableMarkup('Responsive Google Map'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
class ResponsiveGoogleMapBlock extends BlockBase {

  use HeadingSettingsTrait;

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      // The map has its own accessible title; hide the block title by default.
      'label_display' => '0',
      ...Heading::defaults(),
      'map' => [],
      // Full width unless the editor picks 75%, 67% or 50% ("Width" menu).
      'width' => 'full',
      // 1.3.0: the location text and links below the map (default) or
      // above it.
      'info_position' => 'below',
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   *
   * Core adds the Title field before blockForm(), so it is relabelled here.
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildConfigurationForm($form, $form_state);
    // "Admin label (editors only)", and no core "Display title" checkbox.
    Heading::adminLabelField($form);
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    // "Watch how to update this component", once
    // responsive_google_map/howto/responsive_google_map.mp4 is added. A plain type="button"; it never submits the form.
    HowtoVideo::addToForm($form, 'responsive_google_map', $this->t('Responsive Google Map'));
    $map = is_array($this->configuration['map'] ?? NULL) ? $this->configuration['map'] : [];
    $form['heading_settings'] = static::headingForm($this->configuration, [
      'title_description' => $this->t('Optional heading above the map, for example “Find us”. The map title below is separate and still required.'),
    ]);
    $form['map'] = [
      '#type' => 'responsive_google_map',
      '#default_value' => $map + MapData::defaults(),
      '#require_map' => TRUE,
    ];
    // 1.4.0 (Mike, Dec. 9, 2026): the shared width and placement, as on the
    // Meck Text block; "Same width as the text" is gone (read as 100%).
    $form += BlockWidth::elements($this->configuration['width'] ?? 'full', $this->configuration['place'] ?? NULL, $this->t('map'));
    $form['info_position'] = [
      '#type' => 'select',
      '#title' => $this->t('Location text and links'),
      '#options' => [
        'below' => $this->t('Below the map (default)'),
        'above' => $this->t('Above the map'),
      ],
      '#default_value' => ($this->configuration['info_position'] ?? '') === 'above' ? 'above' : 'below',
      '#description' => $this->t('Where the address, "Open in Google Maps" and "Get directions" are shown.'),
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $this->configuration = Heading::fromForm((array) $form_state->getValue('heading_settings')) + $this->configuration;
    // The heading settings are the title, so the core "Display title" option
    // would print it a second time. When it is checked, use the block Title
    // as the heading instead.
    if (!empty($this->configuration['label_display'])) {
      if ($this->configuration['heading'] === '') {
        $this->configuration['heading_none'] = FALSE;
      }
      $this->configuration['label_display'] = '0';
    }
    $value = $form_state->getValue('map');
    $this->configuration['map'] = MapData::normalize(is_array($value) ? $value : []);
    $this->configuration['width'] = BlockWidth::width($form_state->getValue('width'));
    $this->configuration['place'] = BlockWidth::place($form_state->getValue('place'));
    $this->configuration['info_position'] = $form_state->getValue('info_position') === 'above' ? 'above' : 'below';
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $map = $this->configuration['map'] ?? [];
    $map = is_array($map) ? $map : [];
    if (($this->configuration['info_position'] ?? '') === 'above') {
      $map['info_above'] = TRUE;
    }
    $build = MapRenderer::build($map, 'block:' . ($this->configuration['label'] ?? ''));
    return BlockWidth::wrap(static::wrapWithHeading($build, $this->withLabelFallback(static::normalizeHeading($this->configuration))), $this->configuration['width'] ?? 'full', $this->configuration['place'] ?? NULL);
  }

  /**
   * Uses the block Title as the heading when the heading Title is empty.
   *
   * Blocks placed before 1.1.1 often have the title only in the block's
   * own Title field (Layout Builder fills it with the block name) and an
   * empty heading Title, so no heading was shown. Now an empty heading
   * uses the block Title unless "No heading" is checked or the core title
   * is displayed separately. Read at render time: no update hook needed.
   *
   * @param array<string, mixed> $heading
   *   Normalized heading settings.
   *
   * @return array<string, mixed>
   *   The settings; from_label is TRUE when the block Title is used.
   */
  protected function withLabelFallback(array $heading): array {
    // Shared empty-title fallback and "No heading" (meck_component_base).
    $resolved = Heading::resolve($heading + ['heading_none' => !empty($this->configuration['heading_none'])], (string) ($this->configuration['label'] ?? ''), !empty($this->configuration['label_display']));
    $resolved['heading'] = mb_substr($resolved['text'], 0, 255);
    return $resolved;
  }

}
