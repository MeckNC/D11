<?php

declare(strict_types=1);

namespace Drupal\meck_component_base;

use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Entity\Element\EntityAutocomplete;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;

/**
 * The one shared link field: "Link text" then "Link".
 *
 * "Link" is a page autocomplete (type a page title, pick it) that also
 * accepts /paths, #anchors, https:// and http:// addresses, mailto: and tel:.
 * A picked page is saved as its internal path ("/node/12"), so links keep
 * working when the page title or alias changes. Values stay plain strings,
 * so components that saved typed URLs need no update.
 *
 * At render, outside links open in a new tab and their text gets
 * "(opens in a new tab)" for screen readers (see attributes()).
 */
class LinkField {

  /**
   * Standard help for the Link field.
   */
  public const HELP = 'Start typing a page title and pick it, or paste a full web address. For example: Property tax bills, or https://www.mecknc.gov/.';

  /**
   * The pair error.
   */
  public const PAIR_ERROR = 'Add the link text, or clear the link.';

  /**
   * Turns a form element array into the shared page autocomplete.
   *
   * Keeps #title, #description, #attributes and #weight from $element.
   *
   * @param array $element
   *   The element (any #type is replaced).
   * @param string $value
   *   The saved link.
   *
   * @return array
   *   The element.
   */
  public static function element(array $element, string $value): array {
    $element['#type'] = 'entity_autocomplete';
    $element['#target_type'] = 'node';
    // Show the saved string as is; do not load it as an entity.
    $element['#process_default_value'] = FALSE;
    $element['#default_value'] = static::display($value);
    $element['#maxlength'] = 2048;
    // Replaces core's "must match a page" check: typed addresses are fine.
    $element['#element_validate'] = [[static::class, 'validateElement']];
    // Do not start the autocomplete for /paths, #anchors or ?queries.
    $element['#attributes']['data-autocomplete-first-character-blacklist'] = '/#?';
    $element['#description'] ??= new TranslatableMarkup(static::HELP);
    return $element;
  }

  /**
   * What the field shows for a saved value ("/node/12" shows as is).
   */
  public static function display(string $value): string {
    return trim($value);
  }

  /**
   * Element validate: "Page title (12)" becomes "/node/12".
   */
  public static function validateElement(array &$element, FormStateInterface $form_state, array &$complete_form): void {
    $input = trim((string) ($element['#value'] ?? ''));
    $form_state->setValueForElement($element, static::fromInput($input));
  }

  /**
   * Converts what the editor typed or picked to the saved string.
   */
  public static function fromInput(string $input): string {
    $input = trim($input);
    if ($input === '') {
      return '';
    }
    $id = EntityAutocomplete::extractEntityIdFromAutocompleteInput($input);
    if ($id !== NULL && preg_match('/\(\d+\)\s*$/', $input)) {
      return '/node/' . $id;
    }
    return $input;
  }

  /**
   * A safe link string, or NULL.
   *
   * Allows /path, #anchor, https://, http://, mailto: and tel:.
   */
  public static function safe(string $value): ?string {
    $value = trim($value);
    if ($value === '') {
      return NULL;
    }
    if (preg_match('@^(/(?!/)|#)@', $value)) {
      return $value;
    }
    if (preg_match('@^(https?://|mailto:|tel:)@i', $value) && UrlHelper::isValid($value, (bool) preg_match('@^https?://@i', $value))) {
      return $value;
    }
    return NULL;
  }

  /**
   * TRUE for an outside web address (another host).
   */
  public static function isExternal(string $value): bool {
    if (!preg_match('@^https?://@i', $value)) {
      return FALSE;
    }
    return UrlHelper::isExternal($value) && !UrlHelper::externalIsLocal($value, \Drupal::request()->getSchemeAndHttpHost());
  }

  /**
   * Attributes for a rendered link: outside links open in a new tab.
   *
   * @return array{attributes: array<string, string>, suffix: string}
   *   'attributes' for the <a>, 'suffix' visually hidden text to append.
   */
  public static function attributes(string $value): array {
    if (static::isExternal($value)) {
      return [
        'attributes' => ['target' => '_blank', 'rel' => 'noopener'],
        'suffix' => (string) new TranslatableMarkup('(opens in a new tab)'),
      ];
    }
    return ['attributes' => [], 'suffix' => ''];
  }

  /**
   * Pair check: returns 'text', 'link' or NULL (the field that needs input).
   */
  public static function pairMissing(string $text, string $link): ?string {
    if (trim($link) !== '' && trim($text) === '') {
      return 'text';
    }
    if (trim($text) !== '' && trim($link) === '') {
      return 'link';
    }
    return NULL;
  }

  /**
   * A Url for a safe link string (from safe()): /path, #anchor, https://,
   * http://, mailto: or tel:.
   *
   * 1.6.5: short phone numbers. PHP reads "tel:911" as host "tel", port 911,
   * so Url::fromUri() threw and the whole page returned HTTP 500 (Health,
   * Parks, Tax and Recycling pages linking to 911 or 311). An all-digit
   * number of up to 5 digits gets RFC 3966 visual separators (tel:9-1-1),
   * which phones ignore when dialling.
   */
  public static function toUrl(string $link): Url {
    if (preg_match('~^tel:(.*)$~is', $link, $m)) {
      $number = trim($m[1]);
      if (preg_match('/^\d{1,5}$/', $number)) {
        $number = implode('-', str_split($number));
      }
      return Url::fromUri('tel:' . $number);
    }
    if (preg_match('~^(https?:|mailto:)~i', $link)) {
      return Url::fromUri($link);
    }
    return Url::fromUserInput($link);
  }

}
