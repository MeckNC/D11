<?php

declare(strict_types=1);

namespace Drupal\meck_text;

use Drupal\Component\Utility\Html;
use Drupal\Core\Security\TrustedCallbackInterface;

/**
 * Wide tables scroll inside a labelled, keyboard-focusable region.
 *
 * Each table in a Meck Text block is wrapped in
 * <div class="meck-text__table" role="region" tabindex="0"
 * aria-labelledby="(caption id)">, named by its caption (or "Table N" when
 * it has none), so the page reflows at 320 px and 200% zoom while the table
 * scrolls sideways inside its own box (WCAG 1.4.10, 2.1.1). js/meck-text.js
 * drops the tab stop and the region role again while a table fits.
 */
final class TableRegions implements TrustedCallbackInterface {

  /**
   * The wrapper class.
   */
  public const CLASS_NAME = 'meck-text__table';

  /**
   * {@inheritdoc}
   */
  public static function trustedCallbacks() {
    return ['postRender'];
  }

  /**
   * Post-render callback: wraps the tables of the rendered block.
   */
  public static function postRender($markup, array $element) {
    $html = (string) $markup;
    return stripos($html, '<table') === FALSE ? $markup : static::wrap($html);
  }

  /**
   * Wraps every table not wrapped yet. Plain function of the HTML.
   */
  public static function wrap(string $html): string {
    if (stripos($html, '<table') === FALSE) {
      return $html;
    }
    $dom = Html::load($html);
    $xpath = new \DOMXPath($dom);
    $tables = [];
    foreach ($xpath->query('//table') as $table) {
      $tables[] = $table;
    }
    $seed = substr(hash('sha256', $html), 0, 8);
    foreach ($tables as $i => $table) {
      /** @var \DOMElement $table */
      $parent = $table->parentNode;
      if ($parent instanceof \DOMElement && preg_match('/(^|\s)' . self::CLASS_NAME . '(\s|$)/', $parent->getAttribute('class'))) {
        continue;
      }
      $region = $dom->createElement('div');
      $region->setAttribute('class', self::CLASS_NAME);
      $region->setAttribute('role', 'region');
      $region->setAttribute('tabindex', '0');
      $caption = NULL;
      foreach ($table->childNodes as $child) {
        if ($child instanceof \DOMElement && strtolower($child->nodeName) === 'caption') {
          $caption = $child;
          break;
        }
      }
      if ($caption && trim($caption->textContent) !== '') {
        $id = $caption->getAttribute('id');
        if ($id === '') {
          $id = 'meck-text-caption-' . $seed . '-' . ($i + 1);
          $caption->setAttribute('id', $id);
        }
        $region->setAttribute('aria-labelledby', $id);
      }
      else {
        $region->setAttribute('aria-label', static::label($i + 1));
      }
      $parent->insertBefore($region, $table);
      $region->appendChild($table);
    }
    return Html::serialize($dom);
  }

  /**
   * The name "Table N", translated when Drupal is running.
   */
  protected static function label(int $n): string {
    if (class_exists('\Drupal') && \Drupal::hasContainer() && \Drupal::getContainer()->has('string_translation')) {
      return (string) \Drupal::translation()->translate('Table @n', ['@n' => $n]);
    }
    return 'Table ' . $n;
  }

}
