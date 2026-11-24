<?php

declare(strict_types=1);

namespace Drupal\faq_list\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\faq_list\FaqListData;
use Drupal\faq_list\FaqListRenderer;
use Drupal\faq_list\FaqListSpec;
use Drupal\meck_component_base\HowtoVideo;

/**
 * FAQ list (all answers visible) block for Layout Builder and the block layout.
 */
#[Block(
  id: 'faq_list',
  admin_label: new TranslatableMarkup('FAQ list (all answers visible)'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class FaqListBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      // The component has its own heading; hide the block title.
      'label_display' => '0',
      'data' => FaqListData::defaults(),
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    // "Watch how to update this component" (only when howto/faq_list.mp4
    // exists). A plain type="button"; it never submits the form.
    HowtoVideo::addToForm($form, 'faq_list', $this->t('FAQ List'));
    $form['data'] = [
      '#type' => 'faq_list_builder',
      '#title' => $this->t('FAQ list (all answers visible)'),
      '#default_value' => $this->configuration['data'],
      '#required' => TRUE,
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $data = FaqListData::normalize((array) $form_state->getValue('data'));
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
    return FaqListRenderer::build($section, 'block:' . hash('sha256', serialize($section)));
  }

  /**
   * Editor notes for the Layout Builder preview (never shown to visitors).
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup[]
   *   Notes.
   */
  public function editorNotes(): array {
    $notes = FaqListSpec::editorNotes(FaqListData::normalize((array) ($this->configuration['data'] ?? [])));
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
   * When the title field is empty, the block's own Title (Layout Builder fills
   * it with the block name) is used as the heading, unless "No heading" is
   * checked or the core title is displayed separately.
   *
   * @return array<string, mixed>
   *   Normalized settings; heading_from_label is TRUE when the Title is used.
   */
  protected function section(): array {
    $section = FaqListData::normalize((array) ($this->configuration['data'] ?? []));
    $section['heading_from_label'] = FALSE;
    $label = trim((string) ($this->configuration['label'] ?? ''));
    if (trim((string) $section['heading']) === '' && empty($section['heading_none']) && empty($this->configuration['label_display']) && $label !== '') {
      $section['heading'] = $label;
      $section['heading_from_label'] = TRUE;
    }
    return $section;
  }

}
