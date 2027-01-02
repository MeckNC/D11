<?php

declare(strict_types=1);

namespace Drupal\meck_component_base;

use Drupal\Core\Render\Markup;
use Drupal\Core\Security\TrustedCallbackInterface;

/**
 * Street addresses in AP style: "600 E. Fourth St., Charlotte, NC 28202".
 *
 * Mike's rule, Jan. 2, 2027, for every site. With a number: Ave., Blvd. and
 * St., and N., S., E. and W.; Road, Drive and the others are spelled out, and
 * so are First to Ninth. A comma before the city, and no "United States".
 */
final class Address implements TrustedCallbackInterface {

  private const ENDS = [
    'avenue' => 'Ave.',
    'ave' => 'Ave.',
    'boulevard' => 'Blvd.',
    'blvd' => 'Blvd.',
    'street' => 'St.',
    'st' => 'St.',
    'road' => 'Road',
    'rd' => 'Road',
    'drive' => 'Drive',
    'dr' => 'Drive',
    'lane' => 'Lane',
    'ln' => 'Lane',
    'court' => 'Court',
    'ct' => 'Court',
    'place' => 'Place',
    'pl' => 'Place',
    'circle' => 'Circle',
    'cir' => 'Circle',
    'parkway' => 'Parkway',
    'pkwy' => 'Parkway',
    'terrace' => 'Terrace',
    'ter' => 'Terrace',
    'trail' => 'Trail',
    'trl' => 'Trail',
  ];

  private const ORDINALS = [1 => 'First', 'Second', 'Third', 'Fourth', 'Fifth', 'Sixth', 'Seventh', 'Eighth', 'Ninth'];

  /**
   * Places that can follow a street with no comma.
   */
  private const CITIES = 'Charlotte|Cornelius|Davidson|Huntersville|Matthews|Mint Hill|Pineville|Stallings|Concord|Gastonia|Monroe|Raleigh';

  /**
   * A space in HTML.
   */
  private const S = '(?:\s|&nbsp;|\x{00A0})';

  public static function trustedCallbacks(): array {
    return ['page'];
  }

  /**
   * The addresses in a text or HTML, each in AP style.
   *
   * Only words that people read: never tags, links' targets, scripts or form
   * fields.
   */
  public static function format(string $html): string {
    if (!preg_match('/\d/', $html)) {
      return $html;
    }
    $parts = preg_split('~(<(script|style|textarea|code|pre|svg)\b.*?</\2\s*>|<!--.*?-->|<[a-z/!][^>]*>)~is', $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_OFFSET_CAPTURE);
    if ($parts === FALSE) {
      return $html;
    }
    $out = '';
    $at = 0;
    foreach ($parts as [$part, $offset]) {
      if ($offset < $at) {
        // The name of a tag that was caught with it.
        continue;
      }
      $out .= str_starts_with($part, '<') ? $part : self::text($part, count($parts) === 1);
      $at = $offset + strlen($part);
    }
    // The country, also on a line of its own.
    $space = '(?:' . self::S . '|,|<br\s*/?>)*';
    return preg_replace('~(\bNC' . self::S . '+\d{5}(?:-\d{4})?(?:</span>)?)' . $space . '(?:<span class="country">)?(?:United States(?: of America)?|U\.S\.A\.|USA)(?![\w-])(?:(?<=States|America|USA|A\.)</span>)?~u', '$1', $out) ?? $out;
  }

  /**
   * An address that stands alone: the street and the city on their own lines.
   *
   * @param string $text
   *   Plain text, such as the place under a map.
   */
  public static function lines(string $text): string {
    $s = self::S;
    return preg_replace("/,$s*(?=(?:" . self::CITIES . "), NC$s\\d{5}(?:-\\d{4})?$s*$)/u", "\n", self::format($text)) ?? $text;
  }

  /**
   * The addresses in words with no tags.
   *
   * In plain text a new line is a line of the address, and it stays.
   */
  private static function text(string $text, bool $plain = FALSE): string {
    if (!preg_match('/\d/', $text)) {
      return $text;
    }
    $s = self::S;
    $gap = $plain ? '(?:(?!\\n)' . $s . ')' : $s;
    $ends = implode('|', array_keys(self::ENDS));
    $text = preg_replace_callback(
      "/(?<![\\w.\\/#\$-])(\\d{1,5}(?:-\\d{1,5})?[A-Z]?)$s+"
      // The name: one to five words with a capital, or "4th".
      . "((?:(?:\\p{Lu}[\\p{L}'’.-]*|\\d{1,3}(?:st|nd|rd|th))$s+){1,5}?)"
      . "($ends)\\b(\\.?)"
      // And then the end, a mark, a small word or what belongs to an address.
      . "(?=$s*(?:\$|[,;:)(|·\\n]|[.?!](?:$s|\$)|(?:Suite|Ste|Unit|Room|Floor|Building|Bldg|Apt|NC|N\\.C\\.|North Carolina|N|S|E|W|NE|NW|SE|SW|" . self::CITIES . ")\\b|\\p{Ll}))/iu",
      self::street(...),
      $text,
    ) ?? $text;
    $text = preg_replace_callback("/((?:Ave\\.|Blvd\\.|St\\.|Road|Drive|Lane|Court|Place|Circle|Parkway|Terrace|Trail|NC$s\\d{5}),$s*)([1-9])(?:st|nd|rd|th)$s+floor\\b/ui", static fn(array $m): string => $m[1] . strtolower(self::ORDINALS[(int) $m[2]]) . ' floor', $text) ?? $text;
    $text = preg_replace_callback("/((?:Ave\\.|Blvd\\.|St\\.|Road|Drive|Lane|Court|Place|Circle|Parkway|Terrace|Trail),{$s}[^|<>\\n]{0,60}?)\\b(" . implode('|', self::ORDINALS) . ")$s+Floor\\b/u", static fn(array $m): string => $m[1] . strtolower($m[2]) . ' floor', $text) ?? $text;
    // "Ave. Charlotte" and "Suite 300 Charlotte": a comma before the city.
    $text = preg_replace("/((?<=\\s|;|^)(?:\\p{Lu}[\\p{L}'’.-]*$s+)(?:Ave\\.|Blvd\\.|St\\.|Road|Drive|Lane|Court|Place|Circle|Parkway|Terrace|Trail)|\\bSuite$s+[\\w-]+)$gap+(?=(?:" . self::CITIES . ")$s*,?$s*(?:NC|N\\.C\\.|North Carolina)\\b)/u", '$1, ', $text) ?? $text;
    // The state before a ZIP code.
    $text = preg_replace("/\\b(" . self::CITIES . ")(?:$s*,$s*|$s+)(?:NC|N\\.C\\.|North Carolina),?$s+(\\d{5}(?:-\\d{4})?)\\b/u", '$1, NC $2', $text) ?? $text;
    // The city twice: "Suttle Ave., Charlotte, NC 28208, Room 2, Charlotte, NC 28208".
    return preg_replace("/\\b((?:" . self::CITIES . "), NC$s\\d{5}),$s*([^,;]{2,60}),$s*\\1/u", '$2, $1', $text) ?? $text;
  }

  /**
   * One street with its number.
   */
  private static function street(array $m): string {
    [$all, $number, $name, $end, $dot] = $m;
    // The search takes any case for the endings. The name must have capitals,
    // and so must the ending.
    if (!preg_match('/^\p{Lu}/u', $end)) {
      return $all;
    }
    $words = preg_split('/' . self::S . '+/u', $name, -1, PREG_SPLIT_NO_EMPTY);
    foreach ($words as $word) {
      if (!preg_match('/^(?:\p{Lu}|\d)/u', $word) || preg_match('/[.]$/', $word) && mb_strlen($word) > 4) {
        return $all;
      }
    }
    // "1130 EASTWAY DRIVE".
    $loud = $end === mb_strtoupper($end) && mb_strlen($end) > 2;
    foreach ($words as $i => $word) {
      if ($loud && mb_strlen($word) > 1 && $word === mb_strtoupper($word) && !preg_match('/\d|^(?:NC|MLK|WT|JW)$/', $word)) {
        $word = mb_convert_case($word, MB_CASE_TITLE);
      }
      if ($i === 0 && count($words) > 1 && preg_match('/^(?:([NSEW])\.?|(North|South|East|West))$/', $word, $d)) {
        $word = ($d[1] ?: $d[2][0]) . '.';
      }
      elseif (preg_match('/^([1-9])(?:st|nd|rd|th)$/i', $word, $d)) {
        $word = self::ORDINALS[(int) $d[1]];
      }
      $words[$i] = $word;
    }
    $new = self::ENDS[strtolower($end)];
    // A period that ends the sentence stays after Road and the others. It
    // can't be told from the one of "Rd.", so only a full word keeps it.
    $keep = $dot !== '' && !str_ends_with($new, '.') && strcasecmp($end, $new) === 0 ? '.' : '';
    return $number . ' ' . implode(' ', $words) . ' ' . $new . $keep;
  }

  /**
   * Formats the addresses on a page as it is shown to visitors.
   *
   * Ordinances and policies are official text and stay letter for letter.
   */
  public static function page(mixed $markup, array $element): mixed {
    $node = \Drupal::routeMatch()->getParameter('node');
    if (is_object($node) && method_exists($node, 'bundle') && in_array($node->bundle(), ['ordinance', 'policy'], TRUE)) {
      return $markup;
    }
    if (\Drupal::service('router.admin_context')->isAdminRoute()) {
      return $markup;
    }
    $html = (string) $markup;
    $new = self::format($html);
    return $new === $html ? $markup : Markup::create($new);
  }

}
