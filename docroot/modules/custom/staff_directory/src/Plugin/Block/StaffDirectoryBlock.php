<?php

declare(strict_types=1);

namespace Drupal\staff_directory\Plugin\Block;

use Drupal\staff_directory\CardBar;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_component_base\HowtoVideo;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\staff_directory\StaffDirectoryData;
use Drupal\staff_directory\StaffDirectoryRenderer;
use Drupal\staff_directory\StaffDirectorySpec;
use Drupal\meck_component_base\Heading;

/**
 * Staff directory block for Layout Builder and the block layout.
 */
#[Block(
  id: 'staff_directory',
  admin_label: new TranslatableMarkup('Staff directory'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class StaffDirectoryBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      // The component has its own heading; hide the block title.
      'label_display' => '0',
      'data' => StaffDirectoryData::defaults(),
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
      '#type' => 'staff_directory_builder',
      '#title' => $this->t('Staff directory'),
      '#default_value' => $this->configuration['data'],
      '#required' => TRUE,
    ];
    // "Watch how to update this component", once
    // staff_directory/howto/staff_directory.mp4 is added.
    HowtoVideo::addToForm($form, 'staff_directory', $this->t('Staff directory'));
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $data = StaffDirectoryData::normalize((array) $form_state->getValue('data'));
    // People still in the paste box are added on save (the form already
    // checked the pasted lines).
    if (trim((string) ($data['bulk'] ?? '')) !== '') {
      $result = StaffDirectorySpec::importRows($data, 'people');
      $data['people'] = $result['items'];
      $data['bulk'] = '';
      $data['bulk_replace'] = FALSE;
      $data = StaffDirectoryData::normalize($data);
      $this->messenger()->addStatus(StaffDirectorySpec::importMessage($result));
    }
    // The component renders the title itself (with the heading level and
    // style settings), so the core "Display title" option would print it a
    // second time. When it is checked, use the Admin label as the heading.
    if (!empty($this->configuration['label_display'])) {
      if (trim((string) $data['heading']) === '') {
        $data['heading_none'] = FALSE;
      }
      $this->configuration['label_display'] = '0';
    }
    // 1.6.0: a long people list is saved compressed (people_z).
    $this->configuration['data'] = StaffDirectoryData::pack($data);
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $section = $this->section();
    // 1.2.0: the photo focus is left out of the id seed, so the element ids
    // (and links to them) stay the same as in 1.1.10.
    $seed = $section;
    foreach ($seed['people'] ?? [] as $i => $person) {
      if (is_array($person)) {
        unset($seed['people'][$i]['photo_focus_x'], $seed['people'][$i]['photo_focus_y'], $seed['people'][$i]['photo_focus_mode']);
      }
    }
    // 1.4.5: the card top bar color is not part of the ids either.
    unset($seed[CardBar::KEY]);
    return StaffDirectoryRenderer::build($section, 'block:' . hash('sha256', serialize($seed)));
  }

  /**
   * Editor notes for the Layout Builder preview (never shown to visitors).
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup[]
   *   Notes.
   */
  public function editorNotes(): array {
    $notes = StaffDirectorySpec::editorNotes(StaffDirectoryData::normalize((array) ($this->configuration['data'] ?? [])));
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
    $section = StaffDirectoryData::normalize((array) ($this->configuration['data'] ?? []));
    // Shared empty-title fallback and "No heading" (meck_component_base).
    $resolved = Heading::resolve($section, (string) ($this->configuration['label'] ?? ''), !empty($this->configuration['label_display']));
    $section['heading'] = $resolved['text'];
    $section['heading_from_label'] = $resolved['from_label'];
    return $section;
  }

}
