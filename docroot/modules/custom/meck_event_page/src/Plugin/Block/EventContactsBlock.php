<?php

declare(strict_types=1);

namespace Drupal\meck_event_page\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Plugin\Context\EntityContextDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_event_page\EventDates;
use Drupal\node\NodeInterface;

/**
 * Event Contact: each contact's name over email and phone chips.
 */
#[Block(
  id: 'meck_event_contacts',
  admin_label: new TranslatableMarkup('Meck Event: contacts'),
  category: new TranslatableMarkup('Meck Event'),
  context_definitions: [
    'entity' => new EntityContextDefinition('entity:node', new TranslatableMarkup('Event')),
  ],
)]
class EventContactsBlock extends EventBlockBase {

  /**
   * {@inheritdoc}
   */
  protected function buildEvent(NodeInterface $node, CacheableMetadata $cache): array {
    if (!$node->hasField(EventDates::CONTACTS)) {
      return [];
    }
    $contacts = [];
    foreach ($node->get(EventDates::CONTACTS) as $item) {
      if ($item->isEmpty()) {
        continue;
      }
      $phone = trim((string) $item->phone);
      $contacts[] = [
        'name' => (string) $item->name,
        'email' => trim((string) $item->email),
        'phone' => $phone,
        'tel' => preg_replace('/[^0-9+]/', '', $phone),
      ];
    }
    return $contacts ? ['#theme' => 'meck_event_contacts', '#contacts' => $contacts] : [];
  }

}
