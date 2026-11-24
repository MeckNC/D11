<?php

declare(strict_types=1);

namespace Drupal\interactive_timeline\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\HowtoVideo;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\interactive_timeline\TimelineData;
use Drupal\interactive_timeline\TimelineRenderer;
use Drupal\interactive_timeline\TimelineSpec;

/**
 * Interactive timeline block for Layout Builder and the block layout.
 */
#[Block(
  id: 'interactive_timeline',
  admin_label: new TranslatableMarkup('Interactive timeline'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class TimelineBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      // The component has its own heading; hide the block title.
      'label_display' => '0',
      'data' => TimelineData::defaults(),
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
      '#type' => 'interactive_timeline_builder',
      '#title' => $this->t('Interactive timeline'),
      '#default_value' => $this->configuration['data'],
      '#required' => TRUE,
    ];
    // "Watch how to update this component", once
    // interactive_timeline/howto/interactive_timeline.mp4 is added.
    HowtoVideo::addToForm($form, 'interactive_timeline', $this->t('Interactive timeline'));
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $this->configuration['data'] = TimelineData::normalize((array) $form_state->getValue('data'));
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $section = $this->section();
    return TimelineRenderer::build($section, 'block:' . hash('sha256', serialize($section)));
  }

  /**
   * Editor notes for the Layout Builder preview (never shown to visitors).
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup[]
   *   Notes.
   */
  public function editorNotes(): array {
    $notes = TimelineSpec::editorNotes(TimelineData::normalize((array) ($this->configuration['data'] ?? [])));
    $section = $this->section();
    if (!empty($section['heading_from_label'])) {
      $notes[] = $this->t('Editor note: the Title in "Title and intro" is empty, so the Admin label "@title" is shown as the H@level heading. Visitors do not see this note.', [
        '@title' => $section['heading'],
        '@level' => $section['heading_level'],
      ]);
    }
    return $notes;
  }

  /**
   * Normalized settings, with the Admin label as the fallback heading.
   *
   * @return array<string, mixed>
   *   Settings; heading_from_label is TRUE when the Admin label is used.
   */
  protected function section(): array {
    $section = TimelineData::normalize((array) ($this->configuration['data'] ?? []));
    $resolved = Heading::resolve($section, (string) ($this->configuration['label'] ?? ''), !empty($this->configuration['label_display']));
    $section['heading'] = $resolved['text'];
    $section['heading_from_label'] = $resolved['from_label'];
    return $section;
  }

}
