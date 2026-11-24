<?php

declare(strict_types=1);

namespace Drupal\plain_language\Plugin\Block;

use Drupal\plain_language\CardBar;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_component_base\HowtoVideo;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\plain_language\PlainLanguageData;
use Drupal\plain_language\PlainLanguageRenderer;
use Drupal\plain_language\PlainLanguageSpec;
use Drupal\meck_component_base\Heading;

/**
 * Plain language summary block for Layout Builder and the block layout.
 */
#[Block(
  id: 'plain_language_summary',
  admin_label: new TranslatableMarkup('Plain language summary'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class PlainLanguageBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      // The component has its own heading; hide the block title.
      'label_display' => '0',
      'data' => PlainLanguageData::defaults(),
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   *
   * Core adds the Title field before blockForm() and keeps its own copy, so
   * the field is relabelled here.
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
      '#type' => 'plain_language_builder',
      '#title' => $this->t('Plain language summary'),
      '#default_value' => $this->configuration['data'],
      '#required' => TRUE,
    ];
    // "Watch how to update this component", once
    // plain_language/howto/plain_language.mp4 is added.
    HowtoVideo::addToForm($form, 'plain_language', $this->t('Plain language summary'));
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $data = PlainLanguageData::normalize((array) $form_state->getValue('data'));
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
    // 1.1.5: the card top bar color is not part of the id seed, so
    // saved blocks keep their ids.
    $seed = $section;
    unset($seed[CardBar::KEY]);
    return PlainLanguageRenderer::build($section, 'block:' . hash('sha256', serialize($seed)));
  }

  /**
   * Editor notes for the Layout Builder preview (never shown to visitors).
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup[]
   *   Notes.
   */
  public function editorNotes(): array {
    $notes = PlainLanguageSpec::editorNotes(PlainLanguageData::normalize((array) ($this->configuration['data'] ?? [])));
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
    $section = PlainLanguageData::normalize((array) ($this->configuration['data'] ?? []));
    // Shared empty-title fallback and "No heading" (meck_component_base).
    $resolved = Heading::resolve($section, (string) ($this->configuration['label'] ?? ''), !empty($this->configuration['label_display']));
    $section['heading'] = $resolved['text'];
    $section['heading_from_label'] = $resolved['from_label'];
    return $section;
  }

}
