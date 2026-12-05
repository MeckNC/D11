<?php

declare(strict_types=1);

namespace Drupal\meck_event_page;

use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;

/**
 * The Meck Event default layout (Figma "Events").
 *
 * Banner (full width); then the main column (info message and locations,
 * the details, contacts; editors add Members as Compact Commissioner cards)
 * beside Future Dates; then Related Events.
 */
final class DefaultLayout {

  /**
   * Replaces the Meck Event default layout. Returns a short report.
   */
  public static function apply(): string {
    $display = \Drupal::service('entity_display.repository')->getViewDisplay('node', EventDates::BUNDLE, 'default');
    if ($display->isNew()) {
      return 'No Meck Event display.';
    }
    $context = ['entity' => 'layout_builder.entity'];
    $block = static fn(string $id, string $label, string $region, array $extra = []): SectionComponent => new SectionComponent(
      \Drupal::service('uuid')->generate(),
      $region,
      ['id' => $id, 'label' => $label, 'label_display' => '0', 'provider' => str_starts_with($id, 'field_block:') ? 'layout_builder' : 'meck_event_page', 'context_mapping' => $context] + $extra,
    );
    $top = new Section('meck_full_width', ['label' => 'Event banner', 'bg_color' => '', 'spacing_outer' => 'remove', 'spacing_inner' => 'remove']);
    $top->appendComponent($block('meck_event_banner', 'Event banner', 'column_one'));
    $main = new Section('meck_two_column', ['label' => 'Event details', 'bg_color' => '', 'spacing_outer' => 'md', 'spacing_inner' => 'remove', 'columns' => '67/33', 'gap' => 'lg']);
    $main->appendComponent($block('meck_event_info', 'Info message and locations', 'column_one'));
    $main->appendComponent($block('field_block:node:meck_event:field_details', 'Details', 'column_one', [
      'context_mapping' => $context + ['view_mode' => 'view_mode'],
      'formatter' => ['label' => 'hidden', 'type' => 'text_default', 'settings' => [], 'third_party_settings' => []],
    ]));
    $main->appendComponent($block('meck_event_contacts', 'Event contacts', 'column_one'));
    $main->appendComponent($block('meck_event_future_dates', 'Future dates', 'column_two'));
    $bottom = new Section('meck_full_width', ['label' => 'Related events', 'bg_color' => '', 'spacing_outer' => 'remove', 'spacing_inner' => 'remove']);
    $bottom->appendComponent($block('meck_event_related', 'Related events', 'column_one'));
    $display->setThirdPartySetting('layout_builder', 'enabled', TRUE);
    $display->setThirdPartySetting('layout_builder', 'allow_custom', TRUE);
    $display->setThirdPartySetting('layout_builder', 'sections', [$top, $main, $bottom]);
    $display->save();
    return 'Meck Event default layout set (banner, details with future dates, related events).';
  }

}
