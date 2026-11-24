<?php

declare(strict_types=1);

namespace Drupal\pdf_alternative\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\pdf_alternative\PdfAlternativeData;
use Drupal\pdf_alternative\PdfAlternativeRenderer;
use Drupal\pdf_alternative\PdfAlternativeSpec;

/**
 * Accessible PDF alternative block for Layout Builder and the block layout.
 */
#[Block(
  id: 'pdf_alternative',
  admin_label: new TranslatableMarkup('Accessible PDF alternative'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class PdfAlternativeBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      // The component has its own heading; hide the block title.
      'label_display' => '0',
      'data' => PdfAlternativeData::defaults(),
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $form['data'] = [
      '#type' => 'pdf_alternative_builder',
      '#title' => $this->t('Accessible PDF alternative'),
      '#default_value' => $this->configuration['data'],
      '#required' => TRUE,
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $this->configuration['data'] = PdfAlternativeData::normalize((array) $form_state->getValue('data'));
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $section = PdfAlternativeData::normalize((array) ($this->configuration['data'] ?? []));
    return PdfAlternativeRenderer::build($section, 'block:' . hash('sha256', serialize($section)));
  }

  /**
   * Editor notes for the Layout Builder preview (never shown to visitors).
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup[]
   *   Notes.
   */
  public function editorNotes(): array {
    return PdfAlternativeSpec::editorNotes(PdfAlternativeData::normalize((array) ($this->configuration['data'] ?? [])));
  }

}
