<?php

declare(strict_types=1);

namespace Drupal\data_stat_cards\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\data_stat_cards\FontAwesome;
use Drupal\meck_component_base\HeadingSettingsTrait;
use Drupal\data_stat_cards\StatCardsData;
use Drupal\data_stat_cards\StatCardsRenderer;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\HowtoVideo;

/**
 * Data stat cards for Layout Builder and the block layout.
 */
#[Block(
  id: 'data_stat_cards',
  admin_label: new TranslatableMarkup('Data stat cards'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class StatCardsBlock extends BlockBase {

  use HeadingSettingsTrait;

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      // The section has its own heading; hide the block title.
      'label_display' => '0',
      ...Heading::defaults(),
      'stat_cards' => StatCardsData::defaults(),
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
    // "Watch how to update this component", once
    // data_stat_cards/howto/data_stat_cards.mp4 is added. A plain type="button"; it never submits the form.
    HowtoVideo::addToForm($form, 'data_stat_cards', $this->t('Data stat cards'));
    $form['heading_settings'] = static::headingForm($this->heading(), [
      'title_description' => $this->t('Optional but recommended, for example "Budget at a glance". It names the group of cards for screen readers.'),
      'open' => TRUE,
    ]);
    $form['stat_cards'] = [
      '#type' => 'data_stat_cards_builder',
      '#title' => $this->t('Stat cards'),
      '#default_value' => $this->configuration['stat_cards'],
      '#required' => TRUE,
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $this->configuration = Heading::fromForm((array) $form_state->getValue('heading_settings')) + $this->configuration;
    $this->configuration['stat_cards'] = StatCardsData::normalize((array) $form_state->getValue('stat_cards'));
    // The heading settings are the title, so the core "Display title" option
    // would print it a second time. When it is checked, use the block Title
    // as the heading instead.
    if (!empty($this->configuration['label_display'])) {
      if ($this->configuration['heading'] === '') {
        $this->configuration['heading_none'] = FALSE;
      }
      $this->configuration['label_display'] = '0';
    }
  }

  /**
   * The heading settings, including a heading saved by 1.0.x.
   *
   * @return array<string, mixed>
   *   Normalized heading settings.
   */
  protected function heading(): array {
    $heading = static::normalizeHeading($this->configuration);
    if ($heading['heading'] === '') {
      $legacy = StatCardsData::legacyHeading((array) ($this->configuration['stat_cards'] ?? []));
      if ($legacy) {
        $heading = $legacy;
      }
    }
    return $heading;
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $section = (array) ($this->configuration['stat_cards'] ?? []);
    return StatCardsRenderer::build($section, 'block:' . hash('sha256', serialize($section)), $this->withLabelFallback($this->heading()));
  }

  /**
   * Editor notes for the Layout Builder preview.
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup[]
   *   Notes (empty when there is nothing to flag).
   */
  public function editorNotes(): array {
    $section = StatCardsData::normalize((array) ($this->configuration['stat_cards'] ?? []));
    $notes = [];
    $display_heading = $this->withLabelFallback($this->heading());
    if (!empty($display_heading['from_label'])) {
      $notes[] = $this->t('Editor note: the heading Title is empty, so the block Title "@title" is shown as the H@level heading. Visitors do not see this note.', [
        '@title' => $display_heading['heading'],
        '@level' => $display_heading['heading_level'],
      ]);
    }
    if ($display_heading['heading'] === '') {
      $notes[] = $this->t('Editor note: these stat cards have no section heading. Add one so screen reader users know what the numbers are about. Visitors do not see this note.');
    }
    $icons = array_filter($section['cards'], static fn (array $card): bool => $card['icon'] !== '');
    if ($icons && !FontAwesome::themeLibraryExists()) {
      $notes[] = $this->t('Editor note: Font Awesome is not available on this site (the meck theme is not installed), so card icons are hidden and the built-in trend arrows are used. Visitors do not see this note.');
    }
    foreach ($section['cards'] as $i => $card) {
      if (StatCardsData::isLegacyTrend($card)) {
        $notes[] = $this->t('Editor note: card @n still uses the trend text from version 1.2.0 (“@text”). It is shown as written; fill in Change and Compared with to use the new trend label. Visitors do not see this note.', [
          '@n' => $i + 1,
          '@text' => $card['trend_text'],
        ]);
      }
      if ($card['value_sr'] === '' && StatCardsData::looksAbbreviated($card['value'])) {
        $notes[] = $this->t('Editor note: card @n value “@value” looks abbreviated. Add a spoken value such as "2.4 billion dollars". Visitors do not see this note.', [
          '@n' => $i + 1,
          '@value' => $card['value'],
        ]);
      }
    }
    return $notes;
  }

  /**
   * Uses the block Title as the heading when the heading Title is empty.
   *
   * Blocks placed before 1.1.2 often have the title only in the block's
   * own Title field (Layout Builder fills it with the block name) and an
   * empty heading Title, so no heading was shown. Now an empty heading
   * uses the block Title unless "No heading" is checked or the core title
   * is displayed separately. Read at render time: no update hook needed.
   *
   * @param array<string, mixed> $heading
   *   Normalized heading settings.
   *
   * @return array<string, mixed>
   *   The settings; from_label is TRUE when the block Title is used.
   */
  protected function withLabelFallback(array $heading): array {
    // Shared empty-title fallback and "No heading" (meck_component_base).
    $resolved = Heading::resolve($heading + ['heading_none' => !empty($this->configuration['heading_none'])], (string) ($this->configuration['label'] ?? ''), !empty($this->configuration['label_display']));
    $resolved['heading'] = mb_substr($resolved['text'], 0, 255);
    return $resolved;
  }

}
