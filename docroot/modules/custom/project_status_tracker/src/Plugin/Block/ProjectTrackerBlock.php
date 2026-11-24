<?php

declare(strict_types=1);

namespace Drupal\project_status_tracker\Plugin\Block;

use Drupal\project_status_tracker\CardBar;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_component_base\HowtoVideo;
use Drupal\meck_component_base\Heading;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\project_status_tracker\ProjectTrackerData;
use Drupal\project_status_tracker\ProjectTrackerRenderer;
use Drupal\project_status_tracker\ProjectTrackerSpec;

/**
 * Project status tracker block for Layout Builder and the block layout.
 */
#[Block(
  id: 'project_status_tracker',
  admin_label: new TranslatableMarkup('Project status tracker'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class ProjectTrackerBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      // The component has its own heading; hide the block title.
      'label_display' => '0',
      'data' => ProjectTrackerData::defaults(),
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
      '#type' => 'project_status_tracker_builder',
      '#title' => $this->t('Project status tracker'),
      '#default_value' => $this->configuration['data'],
      '#required' => TRUE,
    ];
    // "Watch how to update this component", once
    // project_status_tracker/howto/project_status_tracker.mp4 is added.
    HowtoVideo::addToForm($form, 'project_status_tracker', $this->t('Project status tracker'));
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $this->configuration['data'] = ProjectTrackerData::normalize((array) $form_state->getValue('data'));
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $section = ProjectTrackerData::normalize((array) ($this->configuration['data'] ?? []));
    // 1.2.9: the card top bar color is not part of the id seed, so
    // saved blocks keep their ids.
    $seed = $section;
    unset($seed[CardBar::KEY]);
    return ProjectTrackerRenderer::build($section, 'block:' . hash('sha256', serialize($seed)));
  }

  /**
   * Editor notes for the Layout Builder preview (never shown to visitors).
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup[]
   *   Notes.
   */
  public function editorNotes(): array {
    return ProjectTrackerSpec::editorNotes(ProjectTrackerData::normalize((array) ($this->configuration['data'] ?? [])));
  }

}
