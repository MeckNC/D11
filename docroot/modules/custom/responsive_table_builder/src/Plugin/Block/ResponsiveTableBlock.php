<?php

declare(strict_types=1);

namespace Drupal\responsive_table_builder\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\HeadingSettingsTrait;
use Drupal\responsive_table_builder\TableData;
use Drupal\responsive_table_builder\TableRenderer;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\HowtoVideo;
use Drupal\responsive_table_builder\BlockWidth;

/**
 * A responsive, accessible data table built in the block form.
 *
 * Intended for Layout Builder (works in any section/column) and the regular
 * block layout. The table is stored in the block configuration.
 */
#[Block(
  id: 'responsive_table_builder',
  admin_label: new TranslatableMarkup('Responsive Table Builder (table)'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
class ResponsiveTableBlock extends BlockBase {

  use HeadingSettingsTrait;

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      // The table caption already names the table; hide the block title.
      'label_display' => '0',
      ...Heading::defaults(),
      // Empty on purpose: BlockPluginTrait::setConfiguration() deep-merges
      // defaults with the saved configuration, which would append default
      // rows (numeric keys) to the saved ones. Defaults are applied in the
      // form instead.
      'table' => [],
      // Full width unless the editor picks 75%, 67% or 50% ("Width" menu).
      'width' => 'full',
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
    // responsive_table_builder/howto/responsive_table_builder.mp4 is added. A plain type="button"; it never submits the form.
    HowtoVideo::addToForm($form, 'responsive_table_builder', $this->t('Responsive Table Builder'));
    $form['heading_settings'] = static::headingForm($this->configuration, [
      'title_description' => $this->t('Optional heading above the table, for example “Fees and charges”. The table caption is separate and still names the table.'),
    ]);
    $form['table'] = [
      '#type' => 'responsive_table_builder',
      '#default_value' => !empty($this->configuration['table']['rows']) || !empty($this->configuration['table']['rows_z']) ? TableData::normalize($this->configuration['table']) : TableData::defaults(),
      '#require_content' => TRUE,
    ];
    $form['width'] = BlockWidth::element($this->configuration['width'] ?? 'full');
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
    // 1.7.1: stored compact (see TableData::compact()); readers normalize.
    $this->configuration['table'] = TableData::compact(TableData::normalize($form_state->getValue('table')));
    $this->configuration['width'] = BlockWidth::normalize($form_state->getValue('width'));
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $table = $this->configuration['table'] ?? [];
    $build = TableRenderer::build(is_array($table) ? $table : [], 'block:' . ($this->configuration['label'] ?? ''));
    return BlockWidth::wrap(static::wrapWithHeading($build, $this->withLabelFallback(static::normalizeHeading($this->configuration))), $this->configuration['width'] ?? 'full');
  }

  /**
   * Uses the block Title as the heading when the heading Title is empty.
   *
   * Blocks placed before 1.3.1 often have the title only in the block's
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
