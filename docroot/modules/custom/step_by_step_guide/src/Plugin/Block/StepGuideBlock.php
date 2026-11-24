<?php

declare(strict_types=1);

namespace Drupal\step_by_step_guide\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_component_base\HowtoVideo;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\step_by_step_guide\StepGuideData;
use Drupal\step_by_step_guide\StepGuideRenderer;
use Drupal\step_by_step_guide\StepGuideSpec;
use Drupal\meck_component_base\Heading;

/**
 * Step-by-step guide block for Layout Builder and the block layout.
 */
#[Block(
  id: 'step_by_step_guide',
  admin_label: new TranslatableMarkup('Step-by-step guide'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class StepGuideBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      // The component has its own heading; hide the block title.
      'label_display' => '0',
      'data' => StepGuideData::defaults(),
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
      '#type' => 'step_by_step_guide_builder',
      '#title' => $this->t('Step-by-step guide'),
      '#default_value' => $this->configuration['data'],
      '#required' => TRUE,
    ];
    // "Watch how to update this component", once
    // step_by_step_guide/howto/step_by_step_guide.mp4 is added.
    HowtoVideo::addToForm($form, 'step_by_step_guide', $this->t('Step-by-step guide'));
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $data = StepGuideData::normalize((array) $form_state->getValue('data'));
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
    return StepGuideRenderer::build($section, 'block:' . hash('sha256', serialize($section)));
  }

  /**
   * Editor notes for the Layout Builder preview (never shown to visitors).
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup[]
   *   Notes.
   */
  public function editorNotes(): array {
    $notes = StepGuideSpec::editorNotes(StepGuideData::normalize((array) ($this->configuration['data'] ?? [])));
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
    $section = StepGuideData::normalize((array) ($this->configuration['data'] ?? []));
    // Shared empty-title fallback and "No heading" (meck_component_base).
    $resolved = Heading::resolve($section, (string) ($this->configuration['label'] ?? ''), !empty($this->configuration['label_display']));
    $section['heading'] = $resolved['text'];
    $section['heading_from_label'] = $resolved['from_label'];
    return $section;
  }

}
