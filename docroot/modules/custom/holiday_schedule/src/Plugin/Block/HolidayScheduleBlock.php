<?php

declare(strict_types=1);

namespace Drupal\holiday_schedule\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\holiday_schedule\HolidayScheduleData;
use Drupal\holiday_schedule\HolidayScheduleRenderer;
use Drupal\holiday_schedule\HolidayScheduleSpec;

/**
 * Holiday and closure schedule block for Layout Builder and the block layout.
 */
#[Block(
  id: 'holiday_schedule',
  admin_label: new TranslatableMarkup('Holiday and closure schedule'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class HolidayScheduleBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      // The component has its own heading; hide the block title.
      'label_display' => '0',
      'data' => HolidayScheduleData::defaults(),
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $form['data'] = [
      '#type' => 'holiday_schedule_builder',
      '#title' => $this->t('Holiday and closure schedule'),
      '#default_value' => $this->configuration['data'],
      '#required' => TRUE,
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $data = HolidayScheduleData::normalize((array) $form_state->getValue('data'));
    // The component renders the title itself (with the heading level and
    // style settings), so the core "Display title" option would print it a
    // second time. When it is checked, use the block Title as the heading.
    if (!empty($this->configuration['label_display'])) {
      if (trim((string) $data['heading']) === '') {
        $data['heading_none'] = FALSE;
      }
      $this->configuration['label_display'] = '0';
    }
    $this->configuration['data'] = $data;
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $section = $this->section();
    return HolidayScheduleRenderer::build($section, 'block:' . hash('sha256', serialize($section)));
  }

  /**
   * Editor notes for the Layout Builder preview (never shown to visitors).
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup[]
   *   Notes.
   */
  public function editorNotes(): array {
    $notes = HolidayScheduleSpec::editorNotes(HolidayScheduleData::normalize((array) ($this->configuration['data'] ?? [])));
    $section = $this->section();
    if (!empty($section['heading_from_label'])) {
      $notes[] = $this->t('Editor note: the heading field is empty, so the block Title "@title" is shown as the H@level heading. Visitors do not see this note.', [
        '@title' => $section['heading'],
        '@level' => ltrim((string) $section['heading_level'], 'h'),
      ]);
    }
    return $notes;
  }

  /**
   * Normalized settings, with the block Title as the fallback heading.
   *
   * Blocks placed before 1.0.3 often have the title only in the block's
   * own Title field (Layout Builder fills it with the block name) and an
   * empty heading field, so no heading was shown. Now an empty
   * heading uses the block Title unless "No heading" is checked or the
   * core title is displayed separately.
   *
   * @return array<string, mixed>
   *   Normalized settings; heading_from_label is TRUE when the Title is used.
   */
  protected function section(): array {
    $section = HolidayScheduleData::normalize((array) ($this->configuration['data'] ?? []));
    $section['heading_from_label'] = FALSE;
    $label = trim((string) ($this->configuration['label'] ?? ''));
    if (trim((string) $section['heading']) === '' && empty($section['heading_none']) && empty($this->configuration['label_display']) && $label !== '') {
      $section['heading'] = $label;
      $section['heading_from_label'] = TRUE;
    }
    return $section;
  }

}
