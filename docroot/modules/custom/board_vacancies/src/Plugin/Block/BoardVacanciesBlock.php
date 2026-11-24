<?php

declare(strict_types=1);

namespace Drupal\board_vacancies\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\board_vacancies\BoardVacanciesData;
use Drupal\board_vacancies\BoardVacanciesRenderer;
use Drupal\board_vacancies\BoardVacanciesSpec;

/**
 * Board and commission vacancies block for Layout Builder and the block layout.
 */
#[Block(
  id: 'board_vacancies',
  admin_label: new TranslatableMarkup('Board and commission vacancies'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class BoardVacanciesBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      // The component has its own heading; hide the block title.
      'label_display' => '0',
      'data' => BoardVacanciesData::defaults(),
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
    // Core's block Title only names the block for editors.
    if (isset($form['label'])) {
      $form['label']['#title'] = $this->t('Admin label (editors only)');
      $form['label']['#description'] = $this->t('Names this block in Layout Builder. Visitors see it only when the Title in "Title and intro" is empty and "No heading" is not checked.');
    }
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $form['data'] = [
      '#type' => 'board_vacancies_builder',
      '#title' => $this->t('Board and commission vacancies'),
      '#default_value' => $this->configuration['data'],
      '#required' => TRUE,
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $data = BoardVacanciesData::normalize((array) $form_state->getValue('data'));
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
    return BoardVacanciesRenderer::build($section, 'block:' . hash('sha256', serialize($section)));
  }

  /**
   * Editor notes for the Layout Builder preview (never shown to visitors).
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup[]
   *   Notes.
   */
  public function editorNotes(): array {
    $notes = BoardVacanciesSpec::editorNotes(BoardVacanciesData::normalize((array) ($this->configuration['data'] ?? [])));
    $section = $this->section();
    if (!empty($section['heading_from_label'])) {
      $notes[] = $this->t('Editor note: the heading field is empty, so the Admin label "@title" is shown as the H@level heading. Visitors do not see this note.', [
        '@title' => $section['heading'],
        '@level' => ltrim((string) $section['heading_level'], 'h'),
      ]);
    }
    return $notes;
  }

  /**
   * Normalized settings, with the block Title as the fallback heading.
   *
   * Blocks placed before 1.0.2 often have the title only in the block's
   * own Title field (Layout Builder fills it with the block name) and an
   * empty heading field, so no heading was shown. Now an empty
   * heading uses the block Title unless "No heading" is checked or the
   * core title is displayed separately.
   *
   * @return array<string, mixed>
   *   Normalized settings; heading_from_label is TRUE when the Title is used.
   */
  protected function section(): array {
    $section = BoardVacanciesData::normalize((array) ($this->configuration['data'] ?? []));
    $section['heading_from_label'] = FALSE;
    $label = trim((string) ($this->configuration['label'] ?? ''));
    if (trim((string) $section['heading']) === '' && empty($section['heading_none']) && empty($this->configuration['label_display']) && $label !== '') {
      $section['heading'] = $label;
      $section['heading_from_label'] = TRUE;
    }
    return $section;
  }

}
