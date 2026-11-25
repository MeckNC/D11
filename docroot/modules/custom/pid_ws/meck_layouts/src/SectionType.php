<?php

declare(strict_types=1);

namespace Drupal\meck_layouts;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\layout_builder\Form\ConfigureSectionForm;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;

/**
 * Changes an existing Meck section to another Meck section type.
 *
 * Components keep their order. Columns map by position; when the new type
 * has fewer columns, the extra columns' blocks join the last one. A Card
 * container's cards can only live in its Cards row, so a Card container
 * with cards cannot become a column section. Blocks from a column section
 * go into a Card container's header row.
 */
final class SectionType {

  public const FIELD = 'meck_section_type';

  /**
   * The Meck layout ID of a kind.
   */
  public static function layoutId(string $kind): string {
    return 'meck_' . $kind;
  }

  /**
   * The Meck kind of a layout ID, or NULL for another layout.
   */
  public static function kind(string $layout_id): ?string {
    $kind = DatumSectionSettings::ALIASES[$layout_id]
      ?? (str_starts_with($layout_id, 'meck_') ? substr($layout_id, 5) : '');
    return isset(SectionSettings::KINDS[$kind]) ? $kind : NULL;
  }

  /**
   * Why the section cannot become $to, or NULL when it can.
   */
  public static function blocker(Section $section, string $to): ?TranslatableMarkup {
    $from = self::kind($section->getLayoutId());
    if ($from === NULL || $from === $to) {
      return NULL;
    }
    if ($from === 'card_container' && $to !== 'card_container' && $section->getComponentsByRegion('row_two')) {
      return new TranslatableMarkup('Has cards, which only fit a Card container');
    }
    return NULL;
  }

  /**
   * Options for the select: kind => label, with the reason when not allowed.
   *
   * @return array{0: array<string, string>, 1: array<string, string>}
   *   The allowed options, and the disallowed kinds with their reasons.
   */
  public static function options(Section $section): array {
    $allowed = [];
    $blocked = [];
    foreach (SectionSettings::KINDS as $kind => $info) {
      $label = (string) new TranslatableMarkup(preg_replace('/^Meck: /', '', $info['label']));
      $reason = self::blocker($section, $kind);
      if ($reason === NULL) {
        $allowed[$kind] = $label;
      }
      else {
        $blocked[$kind] = $label . ': ' . $reason;
      }
    }
    return [$allowed, $blocked];
  }

  /**
   * A copy of the section as $to, or NULL when it cannot change.
   */
  public static function convert(Section $section, string $to): ?Section {
    $from = self::kind($section->getLayoutId());
    if ($from === NULL || !isset(SectionSettings::KINDS[$to]) || self::blocker($section, $to) !== NULL) {
      return NULL;
    }
    if ($from === $to) {
      return $section;
    }
    $old_regions = SectionSettings::regions($from);
    $new_regions = SectionSettings::regions($to);

    // Region per old region.
    $map = [];
    foreach ($old_regions as $i => $region) {
      if ($to === 'card_container') {
        $map[$region] = $from === 'card_container' ? $region : 'row_one';
      }
      elseif ($from === 'card_container') {
        $map[$region] = $new_regions[0];
      }
      else {
        $map[$region] = $new_regions[min($i, count($new_regions) - 1)];
      }
    }

    // Shared settings carry over; the rest take the new type's defaults.
    $old_settings = $section->getLayoutSettings();
    $settings = SectionSettings::normalize($to, $old_settings);
    foreach (['label', 'context_mapping'] as $key) {
      if (array_key_exists($key, $old_settings)) {
        $settings[$key] = $old_settings[$key];
      }
    }

    $components = [];
    $weights = [];
    foreach ($old_regions as $region) {
      $target = $map[$region];
      $items = $section->getComponentsByRegion($region);
      uasort($items, static fn(SectionComponent $a, SectionComponent $b): int => $a->getWeight() <=> $b->getWeight());
      foreach ($items as $uuid => $component) {
        $weights[$target] = ($weights[$target] ?? -1) + 1;
        $copy = SectionComponent::fromArray($component->toArray());
        $copy->setRegion($target)->setWeight($weights[$target]);
        $components[$uuid] = $copy;
      }
    }
    // Components in regions this type does not list keep their place in the
    // first region rather than vanishing.
    foreach ($section->getComponents() as $uuid => $component) {
      if (!isset($components[$uuid])) {
        $target = $new_regions[0];
        $weights[$target] = ($weights[$target] ?? -1) + 1;
        $copy = SectionComponent::fromArray($component->toArray());
        $copy->setRegion($target)->setWeight($weights[$target]);
        $components[$uuid] = $copy;
      }
    }
    $third_party = $section->toArray()['third_party_settings'] ?? [];
    return new Section(self::layoutId($to), $settings, $components, $third_party);
  }

  /**
   * Adds "Section type" to Configure section for an existing Meck section.
   */
  public static function alterForm(array &$form, FormStateInterface $form_state): void {
    $object = $form_state->getFormObject();
    if (!$object instanceof ConfigureSectionForm) {
      return;
    }
    $args = $form_state->getBuildInfo()['args'] ?? [];
    $delta = $args[1] ?? NULL;
    // Only when updating a section (no plugin ID in the route).
    if ($delta === NULL || !empty($args[2])) {
      return;
    }
    try {
      $section = $object->getSectionStorage()->getSection((int) $delta);
    }
    catch (\Throwable) {
      return;
    }
    $kind = self::kind($section->getLayoutId());
    if ($kind === NULL) {
      return;
    }
    [$allowed, $blocked] = self::options($section);
    $description = (string) new TranslatableMarkup('Blocks keep their order. With fewer columns, blocks from the extra columns move into the last column.');
    if ($blocked) {
      $description .= ' ' . new TranslatableMarkup('Not available: @list.', ['@list' => implode('; ', $blocked)]);
    }
    $form[self::FIELD] = [
      '#type' => 'select',
      '#title' => new TranslatableMarkup('Section type'),
      '#options' => $allowed,
      '#default_value' => $kind,
      '#description' => $description,
      '#weight' => -100,
    ];
    if (empty($form['#submit'])) {
      $form['#submit'] = ['::submitForm'];
    }
    $form['#submit'][] = [self::class, 'submit'];
  }

  /**
   * Swaps the section after core saved its settings.
   */
  public static function submit(array &$form, FormStateInterface $form_state): void {
    $to = (string) $form_state->getValue(self::FIELD);
    $object = $form_state->getFormObject();
    $delta = (int) ($form_state->getBuildInfo()['args'][1] ?? -1);
    if ($to === '' || !$object instanceof ConfigureSectionForm || $delta < 0) {
      return;
    }
    $storage = $object->getSectionStorage();
    $section = $storage->getSection($delta);
    if (self::kind($section->getLayoutId()) === $to) {
      return;
    }
    $converted = self::convert($section, $to);
    if ($converted === NULL) {
      return;
    }
    $storage->removeSection($delta);
    $storage->insertSection($delta, $converted);
    \Drupal::service('layout_builder.tempstore_repository')->set($storage);
  }

}
