<?php

declare(strict_types=1);

namespace Drupal\office_hours_card\Plugin\Block;

use Drupal\office_hours_card\CardBar;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_component_base\HowtoVideo;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\office_hours_card\OfficeHoursCardData;
use Drupal\office_hours_card\OfficeHoursCardRenderer;
use Drupal\office_hours_card\OfficeHoursCardSpec;
use Drupal\meck_component_base\Heading;

/**
 * Office hours and contact card block for Layout Builder and the block layout.
 */
#[Block(
  id: 'office_hours_card',
  admin_label: new TranslatableMarkup('Office hours and contact card'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class OfficeHoursCardBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      // The component has its own heading; hide the block title.
      'label_display' => '0',
      'data' => OfficeHoursCardData::defaults(),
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
      '#type' => 'office_hours_card_builder',
      '#title' => $this->t('Office hours and contact card'),
      '#default_value' => $this->configuration['data'],
      '#required' => TRUE,
    ];
    // "Watch how to update this component", once
    // office_hours_card/howto/office_hours_card.mp4 is added.
    HowtoVideo::addToForm($form, 'office_hours_card', $this->t('Office hours and contact card'));
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $data = OfficeHoursCardData::normalize((array) $form_state->getValue('data'));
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
    // 1.3.6: the card top bar color is not part of the id seed, so
    // saved blocks keep their ids.
    $seed = $section;
    unset($seed[CardBar::KEY]);
    return OfficeHoursCardRenderer::build($section, 'block:' . hash('sha256', serialize($seed)));
  }

  /**
   * Editor notes for the Layout Builder preview (never shown to visitors).
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup[]
   *   Notes.
   */
  public function editorNotes(): array {
    $notes = OfficeHoursCardSpec::editorNotes(OfficeHoursCardData::normalize((array) ($this->configuration['data'] ?? [])));
    $section = $this->section();
    // 1.2.0 removed the two optional buttons ("Make an appointment" and
    // "Services offered"). Older blocks may still have them stored; they are
    // ignored and dropped the next time the block is saved.
    $raw = (array) ($this->configuration['data'] ?? []);
    $old = array_filter([trim((string) ($raw['primary_text'] ?? '')), trim((string) ($raw['secondary_text'] ?? ''))], 'strlen');
    if ($old) {
      $notes[] = $this->t('Editor note: this card had @n button(s) (@names) that version 1.2.0 no longer shows. Add those links to the page another way if they are still needed. Visitors do not see this note.', [
        '@n' => count($old),
        '@names' => implode(', ', $old),
      ]);
    }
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
    $section = OfficeHoursCardData::normalize((array) ($this->configuration['data'] ?? []));
    // Shared empty-title fallback and "No heading" (meck_component_base).
    $resolved = Heading::resolve($section, (string) ($this->configuration['label'] ?? ''), !empty($this->configuration['label_display']));
    $section['heading'] = $resolved['text'];
    $section['heading_from_label'] = $resolved['from_label'];
    return $section;
  }

}
