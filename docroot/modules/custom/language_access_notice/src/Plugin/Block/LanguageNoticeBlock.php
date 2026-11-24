<?php

declare(strict_types=1);

namespace Drupal\language_access_notice\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_component_base\HowtoVideo;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\language_access_notice\LanguageNoticeData;
use Drupal\language_access_notice\LanguageNoticeRenderer;
use Drupal\language_access_notice\LanguageNoticeSpec;
use Drupal\meck_component_base\Heading;

/**
 * Language access notice block for Layout Builder and the block layout.
 */
#[Block(
  id: 'language_access_notice',
  admin_label: new TranslatableMarkup('Language access notice'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class LanguageNoticeBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      // The component has its own heading; hide the block title.
      'label_display' => '0',
      'data' => LanguageNoticeData::defaults(),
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
    $form['data'] = [
      '#type' => 'language_access_notice_builder',
      '#title' => $this->t('Language access notice'),
      '#default_value' => static::withSamples((array) $this->configuration['data']),
      '#required' => TRUE,
    ];
    // "Watch how to update this component", once
    // language_access_notice/howto/language_access_notice.mp4 is added.
    HowtoVideo::addToForm($form, 'language_access_notice', $this->t('Language access notice'));
    return $form;
  }

  /**
   * A new block starts with the sample languages (sample text: a qualified
   * translator must review it). Saved blocks always have at least one
   * language, so their own list is never changed.
   */
  protected static function withSamples(array $data): array {
    $has = FALSE;
    foreach ($data['languages'] ?? [] as $item) {
      if (is_array($item) && !LanguageNoticeData::isEmptyItem('languages', $item + LanguageNoticeData::emptyItem('languages'))) {
        $has = TRUE;
      }
    }
    if (!$has) {
      $data['languages'] = LanguageNoticeSpec::SAMPLES;
    }
    return $data;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $data = LanguageNoticeData::normalize((array) $form_state->getValue('data'));
    // The component renders the title itself (with the heading level and
    // style settings), so the core "Display title" option would print it a
    // second time. When it is checked, use the Admin label as the heading.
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
    return LanguageNoticeRenderer::build($section, 'block:' . hash('sha256', serialize($section)));
  }

  /**
   * Editor notes for the Layout Builder preview (never shown to visitors).
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup[]
   *   Notes.
   */
  public function editorNotes(): array {
    $notes = LanguageNoticeSpec::editorNotes(LanguageNoticeData::normalize((array) ($this->configuration['data'] ?? [])));
    $section = $this->section();
    if (!empty($section['heading_from_label'])) {
      $notes[] = $this->t('Editor note: the Title in "Title and intro" is empty, so the Admin label "@title" is shown as the H@level heading. Visitors do not see this note.', [
        '@title' => $section['heading'],
        '@level' => ltrim((string) $section['heading_level'], 'h'),
      ]);
    }
    return $notes;
  }

  /**
   * Normalized settings, with the Admin label as the fallback heading.
   *
   * Layout Builder fills the block's own Title field with the block name.
   * An empty title setting uses that Title (H2 by default) unless "No
   * heading" is checked or the core title is displayed separately.
   *
   * @return array<string, mixed>
   *   Normalized settings; heading_from_label is TRUE when the Title is used.
   */
  protected function section(): array {
    $section = LanguageNoticeData::normalize((array) ($this->configuration['data'] ?? []));
    // Shared empty-title fallback and "No heading" (meck_component_base).
    $resolved = Heading::resolve($section, (string) ($this->configuration['label'] ?? ''), !empty($this->configuration['label_display']));
    $section['heading'] = $resolved['text'];
    $section['heading_from_label'] = $resolved['from_label'];
    return $section;
  }

}
