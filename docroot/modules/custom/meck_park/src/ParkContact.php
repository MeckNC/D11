<?php

declare(strict_types=1);

namespace Drupal\meck_park;

use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\Core\State\StateInterface;

/**
 * The Contact Us section shown on every park page.
 *
 * One set of contacts for all parks, edited by park admins (Content > Park
 * contact). Kept in State, not configuration, so a config import or deploy
 * never overwrites what editors wrote.
 */
class ParkContact {

  public const STATE = 'meck_park.contact';
  public const CACHE_TAG = 'meck_park:contact';
  public const MAX_ENTRIES = 6;

  /**
   * The starting contacts, from the Figma Park Details design.
   */
  public const DEFAULT = [
    'heading' => 'Contact Us',
    'entries' => [
      [
        'title' => 'General Inquiries or Concerns',
        'text' => 'Call us weekdays, 8 a.m. to 5 p.m.',
        'phone' => '980-314-1000',
        'link_label' => '',
        'link_url' => '',
      ],
      [
        'title' => 'After-Hours Safety Concerns',
        'text' => 'Call 911 for emergencies.',
        'phone' => '',
        'link_label' => '',
        'link_url' => '',
      ],
      [
        'title' => 'To Reserve a Shelter or Pavilion',
        'text' => 'Call us weekdays, 8 a.m. to 5 p.m.',
        'phone' => '980-314-1000',
        'link_label' => '',
        'link_url' => '',
      ],
      [
        'title' => 'Maintenance Requests',
        'text' => '',
        'phone' => '',
        'link_label' => 'Submit a service request',
        'link_url' => '',
      ],
    ],
  ];

  public function __construct(
    protected StateInterface $state,
    protected CacheTagsInvalidatorInterface $invalidator,
  ) {}

  /**
   * The contact section: heading and entries.
   *
   * @return array{heading: string, entries: array}
   *   Saved values, or the starting ones when nothing is saved yet.
   */
  public function get(): array {
    $saved = $this->state->get(self::STATE);
    return is_array($saved) ? static::clean($saved) : static::clean(self::DEFAULT);
  }

  /**
   * Saves the contact section and refreshes every park page.
   */
  public function save(array $values): void {
    $this->state->set(self::STATE, static::clean($values));
    $this->invalidator->invalidateTags([self::CACHE_TAG]);
  }

  /**
   * Clean values: plain text, safe links, empty entries dropped.
   */
  public static function clean(array $values): array {
    $text = static fn(mixed $v, int $max): string => mb_substr(trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) $v))), 0, $max);
    $entries = [];
    foreach (array_values((array) ($values['entries'] ?? [])) as $entry) {
      if (!is_array($entry)) {
        continue;
      }
      $url = trim((string) ($entry['link_url'] ?? ''));
      if ($url !== '' && !preg_match('#^(https://|/)[^\s<>"]*$#i', $url)) {
        $url = '';
      }
      $clean = [
        'title' => $text($entry['title'] ?? '', 120),
        'text' => $text($entry['text'] ?? '', 300),
        'phone' => preg_replace('/[^0-9+().\-\s]/', '', $text($entry['phone'] ?? '', 30)) ?? '',
        'link_label' => $text($entry['link_label'] ?? '', 60),
        'link_url' => $url,
      ];
      if ($clean['title'] === '' && $clean['text'] === '' && $clean['phone'] === '' && $clean['link_label'] === '') {
        continue;
      }
      $entries[] = $clean;
      if (count($entries) >= self::MAX_ENTRIES) {
        break;
      }
    }
    return [
      'heading' => $text($values['heading'] ?? 'Contact Us', 80),
      'entries' => $entries,
    ];
  }

  /**
   * A tel: address for a phone number, or ''.
   */
  public static function tel(string $phone): string {
    $digits = preg_replace('/[^0-9+]/', '', $phone) ?? '';
    return strlen(ltrim($digits, '+')) >= 7 ? 'tel:' . $digits : '';
  }

}
