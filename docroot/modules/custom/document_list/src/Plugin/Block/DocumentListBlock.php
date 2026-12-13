<?php

declare(strict_types=1);

namespace Drupal\document_list\Plugin\Block;

use Drupal\document_list\CardBar;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_component_base\HowtoVideo;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\document_list\DocumentListData;
use Drupal\document_list\DocumentListRenderer;
use Drupal\document_list\DocumentListSpec;
use Drupal\meck_component_base\Heading;

/**
 * Document list block for Layout Builder and the block layout.
 */
#[Block(
  id: 'document_list',
  admin_label: new TranslatableMarkup('Document list'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class DocumentListBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      // The component has its own heading; hide the block title.
      'label_display' => '0',
      'data' => DocumentListData::defaults(),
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
      '#type' => 'document_list_builder',
      '#title' => $this->t('Document list'),
      '#default_value' => $this->configuration['data'],
      '#required' => TRUE,
    ];
    // "Watch how to update this component", once
    // document_list/howto/document_list.mp4 is added.
    HowtoVideo::addToForm($form, 'document_list', $this->t('Document list'));
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $data = DocumentListData::normalize((array) $form_state->getValue('data'));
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
    // 1.7.0: read a newly picked DAM collection now, so the list shows at
    // once (later changes come from the scheduled sync and webhooks).
    if ($data['doc_source'] === 'dam_collection' && $data['dam_collection'] !== '' && \Drupal::hasService('meck_dam_collections.sync')) {
      \Drupal::service('meck_dam_collections.store')->touch($data['dam_collection']);
      if (\Drupal::service('meck_dam_collections.store')->snapshot($data['dam_collection']) === NULL) {
        \Drupal::service('meck_dam_collections.sync')->sync($data['dam_collection']);
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $section = $this->section();
    // The element ids (page anchors) do not depend on the Style (1.1.0), so
    // blocks saved before 1.1.0 keep the same ids, and so does a style change.
    $seed = $section;
    unset($seed['style']);
    // 1.4.4: the card top bar color is not part of the ids either.
    unset($seed[CardBar::KEY]);
    return DocumentListRenderer::build($section, 'block:' . hash('sha256', serialize($seed)));
  }

  /**
   * Editor notes for the Layout Builder preview (never shown to visitors).
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup[]
   *   Notes.
   */
  public function editorNotes(): array {
    $notes = DocumentListSpec::editorNotes(DocumentListData::normalize((array) ($this->configuration['data'] ?? [])));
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
   * Blocks placed before 1.0.2 often have the title only in the block's
   * own Title field (Layout Builder fills it with the block name) and an
   * empty title field, so no heading was shown. Now an empty
   * title uses the block Title unless "No heading" is checked or the
   * core title is displayed separately.
   *
   * @return array<string, mixed>
   *   Normalized settings; heading_from_label is TRUE when the Title is used.
   */
  protected function section(): array {
    $section = DocumentListData::normalize((array) ($this->configuration['data'] ?? []));
    // Shared empty-title fallback and "No heading" (meck_component_base).
    $resolved = Heading::resolve($section, (string) ($this->configuration['label'] ?? ''), !empty($this->configuration['label_display']));
    $section['heading'] = $resolved['text'];
    $section['heading_from_label'] = $resolved['from_label'];
    return $section;
  }

}
