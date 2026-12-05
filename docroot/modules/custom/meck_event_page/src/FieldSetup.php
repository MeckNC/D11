<?php

declare(strict_types=1);

namespace Drupal\meck_event_page;

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\node\Entity\NodeType;
use Drupal\node\NodeInterface;
use Drupal\taxonomy\Entity\Vocabulary;

/**
 * Adds the new fields to Meck Event and copies the old dates into them.
 *
 * Runs on install and from update hooks; safe to run again.
 */
final class FieldSetup {

  /**
   * The fields: name => [type, label, cardinality, settings, field settings, widget, widget settings, description].
   */
  protected static function fields(): array {
    return [
      EventDates::DATES => ['meck_event_date', 'Dates', -1, [], [], 'meck_event_date', [], 'Each date has its own time and location, and optional Sign up and Join online links. The page shows the next date at the top and the rest under Future Dates; past dates drop off by themselves.'],
      EventDates::SERIES => ['entity_reference', 'Series', 1, ['target_type' => 'taxonomy_term'], ['handler' => 'default:taxonomy_term', 'handler_settings' => ['target_bundles' => [EventDates::VOCABULARY => EventDates::VOCABULARY], 'auto_create' => TRUE]], 'entity_reference_autocomplete', [], 'Optional. Events with the same series (for example "Air Quality Commission Meeting") list each other\'s upcoming dates under Future Dates. Type a new name to start a series.'],
      EventDates::ONLINE => ['link', 'Join Online link', 1, [], ['link_type' => 16, 'title' => 0], 'link_default', ['placeholder_url' => 'https://'], 'Optional. Adds a Join Online button. With a location, the event shows as Hybrid; without one, as Online.'],
      EventDates::INFO => ['text_long', 'Info message', 1, [], [], 'text_textarea', ['rows' => 3], 'Optional. A highlighted note at the top of the page, for example "This committee meets on the first Thursday of each month."'],
      EventDates::CONTACTS => ['meck_event_contact', 'Event contacts', -1, [], [], 'meck_event_contact', [], 'Optional. Shown as Event Contact with email and phone.'],
    ];
  }

  /**
   * Creates what is missing. Returns a short report.
   */
  public static function ensure(): string {
    if (!NodeType::load(EventDates::BUNDLE)) {
      return 'No Meck Event content type on this site.';
    }
    if (!Vocabulary::load(EventDates::VOCABULARY)) {
      Vocabulary::create(['vid' => EventDates::VOCABULARY, 'name' => 'Event series', 'description' => 'Links separately created Meck Events that are the same recurring meeting.'])->save();
    }
    $added = [];
    $form = \Drupal::service('entity_display.repository')->getFormDisplay('node', EventDates::BUNDLE, 'default');
    $weight = 1;
    foreach (static::fields() as $name => [$type, $label, $cardinality, $storage_settings, $field_settings, $widget, $widget_settings, $description]) {
      if (!FieldStorageConfig::loadByName('node', $name)) {
        FieldStorageConfig::create([
          'field_name' => $name,
          'entity_type' => 'node',
          'type' => $type,
          'cardinality' => $cardinality,
          'settings' => $storage_settings,
        ])->save();
      }
      if (!FieldConfig::loadByName('node', EventDates::BUNDLE, $name)) {
        FieldConfig::create([
          'field_name' => $name,
          'entity_type' => 'node',
          'bundle' => EventDates::BUNDLE,
          'label' => $label,
          'description' => $description,
          'settings' => $field_settings,
        ])->save();
        $added[] = $label;
        $form->setComponent($name, ['type' => $widget, 'weight' => $weight, 'settings' => $widget_settings]);
      }
      $weight++;
    }
    // The old date and attendance fields are now filled in from Dates.
    foreach ([EventDates::SMARTDATE, 'field_dates', 'field_date_time', EventDates::ATTENDANCE] as $old) {
      if ($form->getComponent($old)) {
        $form->removeComponent($old);
      }
    }
    $form->save();
    return $added ? 'Added to Meck Event: ' . implode(', ', $added) . '.' : 'Meck Event already has the new fields.';
  }

  /**
   * Copies old dates (Event datetime, facility, address) into Dates.
   *
   * Only for events whose Dates are empty. Returns how many were filled.
   */
  public static function migrate(): int {
    $storage = \Drupal::entityTypeManager()->getStorage('node');
    $ids = $storage->getQuery()->accessCheck(FALSE)->condition('type', EventDates::BUNDLE)->execute();
    $count = 0;
    foreach (array_chunk($ids, 50) as $chunk) {
      foreach ($storage->loadMultiple($chunk) as $node) {
        /** @var \Drupal\node\NodeInterface $node */
        if (!$node->hasField(EventDates::DATES) || !$node->get(EventDates::DATES)->isEmpty()) {
          continue;
        }
        $rows = static::oldRows($node);
        if (!$rows) {
          continue;
        }
        $node->set(EventDates::DATES, $rows);
        $node->setNewRevision(TRUE);
        $node->setRevisionLogMessage('Dates copied into the new Dates field (meck_event_page).');
        $node->setSyncing(TRUE);
        $node->save();
        $count++;
      }
      $storage->resetCache($chunk);
    }
    return $count;
  }

  /**
   * The old fields as Dates rows.
   */
  public static function oldRows(NodeInterface $node): array {
    $place = '';
    $address = '';
    $facility = '';
    if ($node->hasField('field_facility') && ($ref = $node->get('field_facility')->entity)) {
      $place = (string) $ref->label();
      $facility = $ref->toUrl('canonical', ['absolute' => TRUE])->toString();
      if ($ref->hasField('field_address') && !$ref->get('field_address')->isEmpty()) {
        $address = static::addressText($ref->get('field_address')->first()->getValue());
      }
    }
    if ($node->hasField('field_event_address') && !$node->get('field_event_address')->isEmpty()) {
      $a = $node->get('field_event_address')->first()->getValue();
      $address = $address !== '' ? $address : static::addressText($a);
      $place = $place !== '' ? $place : trim((string) ($a['organization'] ?? ''));
    }
    $rows = [];
    if ($node->hasField(EventDates::SMARTDATE)) {
      foreach ($node->get(EventDates::SMARTDATE) as $item) {
        if (!is_numeric($item->value)) {
          continue;
        }
        $rows[] = [
          'start' => (int) $item->value,
          'end' => is_numeric($item->end_value) ? (int) $item->end_value : (int) $item->value + 3600,
          'facility' => $facility,
          'place' => $place,
          'address' => $address,
        ];
      }
    }
    usort($rows, static fn(array $a, array $b): int => $a['start'] <=> $b['start']);
    return $rows;
  }

  /**
   * An address field value as two lines.
   */
  public static function addressText(array $a): string {
    $line1 = trim(implode(' ', array_filter([$a['address_line1'] ?? '', $a['address_line2'] ?? ''])));
    $line2 = trim(($a['locality'] ?? '') . (($a['locality'] ?? '') !== '' ? ', ' : '') . ($a['administrative_area'] ?? '') . ' ' . ($a['postal_code'] ?? ''));
    return trim($line1 . "\n" . $line2);
  }

}
