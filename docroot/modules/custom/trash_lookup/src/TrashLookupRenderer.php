<?php

declare(strict_types=1);

namespace Drupal\trash_lookup;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;

/**
 * Builds the trash lookup component render array from block settings.
 */
final class TrashLookupRenderer {

  use HeadingSettingsTrait;

  /**
   * Query parameter holding the address.
   */
  const PARAM = 'trash_address';

  /**
   * Builds the render array.
   *
   * @param array $section
   *   Normalized settings.
   * @param string $seed
   *   Seed for the HTML ID.
   */
  public static function build(array $section, string $seed): array {
    $cacheability = new CacheableMetadata();
    $cacheability->addCacheContexts(['url.path', 'route', 'url.query_args:' . static::PARAM]);
    // Layout Builder wraps blocks in its own form; a nested form would
    // submit the layout instead, so the preview shows a form-less mock.
    $preview = str_starts_with((string) \Drupal::routeMatch()->getRouteName(), 'layout_builder.');
    $cacheability->addCacheTags(['config:trash_lookup.settings']);

    $request = \Drupal::request();
    $submitted = $request->query->has(static::PARAM);
    $raw = $request->query->all()[static::PARAM] ?? '';
    $address = is_string($raw) ? TrashLookupClient::cleanAddress($raw) : '';

    /** @var \Drupal\trash_lookup\TrashLookupClient $client */
    $client = \Drupal::service('trash_lookup.client');
    $live = $client->isLive();

    $state = 'idle';
    $error = '';
    $result = ['status' => 'idle', 'data' => [], 'demo' => !$live];
    if ($submitted && !$preview) {
      // Answers depend on the visitor's address: never store whole pages.
      \Drupal::service('page_cache_kill_switch')->trigger();
      $cacheability->setCacheMaxAge(0);
      if (mb_strlen($address) < 3) {
        $state = 'invalid';
        $error = (string) new TranslatableMarkup('Enter a street address, for example 123 Main St.');
      }
      else {
        $result = $client->lookup($address);
        $state = $result['status'];
      }
    }

    $key = substr(hash('sha256', $seed), 0, 8);
    $id = Html::getUniqueId('trl-' . $key);
    $heading = static::headingProps($section);
    $level = (int) substr($heading['level'], 1);
    $sub = $section['heading'] !== '' ? min(6, $level + 1) : $level;
    $data = $result['data'];

    $cards = [];
    if ($state === 'found') {
      foreach (['trash' => 'trash', 'recycling' => 'recycling', 'yard' => 'yard', 'holiday' => 'calendar'] as $kind => $icon) {
        if (($data["{$kind}_day"] ?? '') === '') {
          continue;
        }
        $cards[] = [
          'icon' => $icon,
          'label' => $section["{$kind}_label"],
          'value' => $data["{$kind}_day"],
          'detail' => $data["{$kind}_note"] ?? '',
        ];
      }
    }
    $links = [];
    if ($state === 'found') {
      foreach (['calendar', 'missed'] as $kind) {
        $url = $section["{$kind}_url"];
        $url = $url === '' ? NULL : TrashLookupData::safeUrl(str_replace('{address}', rawurlencode($address), $url));
        if ($url && $section["{$kind}_text"] !== '') {
          $links[] = ['text' => $section["{$kind}_text"], 'url' => $url];
        }
      }
    }

    $matched = $data['matched_address'] ?? '';
    $shown = $matched !== '' ? $matched : $address;
    $message = match ($state) {
      'not_found' => $section['not_found'],
      'error' => $section['error'],
      'busy' => (string) new TranslatableMarkup('Too many lookups from your connection. Please wait a few minutes and try again.'),
      default => '',
    };
    $announce = match ($state) {
      // Twig escapes props, so the address is put in without escaping here.
      'found' => str_replace('@address', $shown, (string) new TranslatableMarkup('Pickup days found for @address.')),
      'invalid' => $error,
      'idle' => '',
      default => $message,
    };

    $build = [
      '#type' => 'component',
      '#component' => 'trash_lookup:trash-lookup',
      '#attached' => static::headingAttached(),
      '#props' => [
        'id' => $id,
        'key' => $key,
        'preview' => $preview,
        'heading' => $section['heading'],
        'heading_level' => 'h' . $level,
        'heading_classes' => $heading['classes'],
        'sub_level' => 'h' . $sub,
        'result_level' => 'h' . min(6, $sub + 1),
        'tag' => $section['tag'],
        'summary' => static::html($section['summary'], $cacheability),
        'form_heading' => $section['form_heading'],
        'action' => Url::fromRoute('<current>')->toString() . '#' . $id . '-panel',
        'param' => static::PARAM,
        'label' => $section['label'],
        'hint' => $section['hint'],
        'button' => $section['button'],
        'value' => $submitted ? $address : '',
        'error' => $error,
        'state' => $state,
        'shown_address' => $shown,
        'demo' => !$live,
        'cards' => $cards,
        'alert_heading' => $state === 'found' ? $section['alert_heading'] : '',
        'alert' => $state === 'found' ? $section['alert'] : '',
        'service_notice' => $state === 'found' ? ($data['notice'] ?? '') : '',
        'links' => $links,
        'message' => $message,
        'announce' => $announce,
        'note' => $section['note'],
        'background' => $section['background'],
      ],
    ];
    $cacheability->applyTo($build);
    return $build;
  }

  /**
   * Renders formatted text to markup, keeping its cache metadata.
   */
  public static function html(array $text, CacheableMetadata $cacheability): string {
    if (trim(strip_tags($text['value'] ?? '', '<img>')) === '') {
      return '';
    }
    // Filtered with the format saved with the text; a missing or disabled
    // format falls back to plain text instead of rendering nothing.
    return FormattedText::render((string) $text['value'], $text['format'] ?? NULL, $cacheability, 'text in the "Trash and recycling lookup" block');
  }

}
