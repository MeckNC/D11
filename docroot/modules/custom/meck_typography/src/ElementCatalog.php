<?php

declare(strict_types=1);

namespace Drupal\meck_typography;

/**
 * Catalog of standard text elements the typography admin can manage.
 *
 * No Drupal dependencies. IDs are also the default config entity IDs.
 */
final class ElementCatalog {

  /**
   * The fox sentence used on every specimen card.
   */
  public const FOX = 'The quick brown fox jumps over the lazy dog';

  /**
   * Element definitions, in display order.
   *
   * Each item: label, group, tag, heading_level?, is_body?, specimen
   * (fox|list-ul|list-ol|list-dl|blockquote|table|form|links|code|mark|button|
   * component-heading).
   */
  public const ELEMENTS = [
    'h1' => ['label' => 'H1', 'group' => 'headings', 'tag' => 'h1', 'heading_level' => 1, 'is_body' => FALSE, 'specimen' => 'fox'],
    'h2' => ['label' => 'H2', 'group' => 'headings', 'tag' => 'h2', 'heading_level' => 2, 'is_body' => FALSE, 'specimen' => 'fox'],
    'h3' => ['label' => 'H3', 'group' => 'headings', 'tag' => 'h3', 'is_body' => FALSE, 'specimen' => 'fox'],
    'h4' => ['label' => 'H4', 'group' => 'headings', 'tag' => 'h4', 'heading_level' => 4, 'is_body' => FALSE, 'specimen' => 'fox'],
    'h5' => ['label' => 'H5', 'group' => 'headings', 'tag' => 'h5', 'heading_level' => 5, 'is_body' => FALSE, 'specimen' => 'fox'],
    'h6' => ['label' => 'H6', 'group' => 'headings', 'tag' => 'h6', 'heading_level' => 6, 'is_body' => FALSE, 'specimen' => 'fox'],
    'paragraph' => ['label' => 'Paragraph / normal', 'group' => 'body', 'tag' => 'p', 'is_body' => TRUE, 'specimen' => 'fox'],
    'paragraph_semibold' => ['label' => 'Paragraph SemiBold', 'group' => 'body', 'tag' => 'p', 'is_body' => TRUE, 'specimen' => 'fox'],
    'lead' => ['label' => 'Lead / intro paragraph', 'group' => 'body', 'tag' => 'p', 'is_body' => TRUE, 'specimen' => 'fox'],
    'small' => ['label' => 'Small', 'group' => 'body', 'tag' => 'small', 'is_body' => TRUE, 'specimen' => 'fox'],
    'bold' => ['label' => 'Bold / strong', 'group' => 'inline', 'tag' => 'strong', 'is_body' => FALSE, 'specimen' => 'fox'],
    'italic' => ['label' => 'Italic / em', 'group' => 'inline', 'tag' => 'em', 'is_body' => FALSE, 'specimen' => 'fox'],
    'underline' => ['label' => 'Underline', 'group' => 'inline', 'tag' => 'u', 'is_body' => FALSE, 'specimen' => 'fox'],
    'link' => ['label' => 'Link (default)', 'group' => 'links', 'tag' => 'a', 'is_body' => FALSE, 'specimen' => 'links'],
    'link_hover' => ['label' => 'Link (hover)', 'group' => 'links', 'tag' => 'a', 'is_body' => FALSE, 'specimen' => 'links'],
    'link_visited' => ['label' => 'Link (visited)', 'group' => 'links', 'tag' => 'a', 'is_body' => FALSE, 'specimen' => 'links'],
    'link_focus' => ['label' => 'Link (focus)', 'group' => 'links', 'tag' => 'a', 'is_body' => FALSE, 'specimen' => 'links'],
    'blockquote' => ['label' => 'Blockquote', 'group' => 'block', 'tag' => 'blockquote', 'is_body' => TRUE, 'specimen' => 'blockquote'],
    'citation' => ['label' => 'Citation', 'group' => 'block', 'tag' => 'cite', 'is_body' => FALSE, 'specimen' => 'blockquote'],
    'ul' => ['label' => 'Unordered list', 'group' => 'lists', 'tag' => 'ul', 'is_body' => TRUE, 'specimen' => 'list-ul'],
    'ol' => ['label' => 'Ordered list', 'group' => 'lists', 'tag' => 'ol', 'is_body' => TRUE, 'specimen' => 'list-ol'],
    'dl' => ['label' => 'Description list', 'group' => 'lists', 'tag' => 'dl', 'is_body' => TRUE, 'specimen' => 'list-dl'],
    'code' => ['label' => 'Inline code', 'group' => 'code', 'tag' => 'code', 'is_body' => FALSE, 'specimen' => 'code'],
    'pre' => ['label' => 'Preformatted', 'group' => 'code', 'tag' => 'pre', 'is_body' => FALSE, 'specimen' => 'code'],
    'mark' => ['label' => 'Mark / highlight', 'group' => 'inline', 'tag' => 'mark', 'is_body' => FALSE, 'specimen' => 'mark'],
    'caption' => ['label' => 'Table caption', 'group' => 'table', 'tag' => 'caption', 'is_body' => TRUE, 'specimen' => 'table'],
    'figcaption' => ['label' => 'Figcaption', 'group' => 'table', 'tag' => 'figcaption', 'is_body' => TRUE, 'specimen' => 'fox'],
    'table_header' => ['label' => 'Table header', 'group' => 'table', 'tag' => 'th', 'is_body' => FALSE, 'specimen' => 'table'],
    'table_cell' => ['label' => 'Table cell', 'group' => 'table', 'tag' => 'td', 'is_body' => TRUE, 'specimen' => 'table'],
    'button' => ['label' => 'Button text', 'group' => 'form', 'tag' => 'button', 'is_body' => FALSE, 'specimen' => 'button'],
    'form_label' => ['label' => 'Form label', 'group' => 'form', 'tag' => 'label', 'is_body' => TRUE, 'specimen' => 'form'],
    'form_input' => ['label' => 'Form input', 'group' => 'form', 'tag' => 'input', 'is_body' => TRUE, 'specimen' => 'form'],
    'form_help' => ['label' => 'Form help text', 'group' => 'form', 'tag' => 'p', 'is_body' => TRUE, 'specimen' => 'form'],
    // 1.0.14: the shared component styles (Meck Heading, section headings of
    // the Meck components, card titles), as on the County homepage.
    'component_heading' => ['label' => 'Component heading (with accent bar)', 'group' => 'components', 'tag' => 'h2', 'is_body' => FALSE, 'specimen' => 'component-heading'],
    'card_title' => ['label' => 'Card title', 'group' => 'components', 'tag' => 'h3', 'is_body' => FALSE, 'specimen' => 'fox'],
  ];

  /**
   * Group labels, in display order.
   */
  public const GROUPS = [
    'headings' => 'Headings',
    'body' => 'Body text',
    'inline' => 'Inline text',
    'links' => 'Links',
    'block' => 'Quotes',
    'lists' => 'Lists',
    'code' => 'Code',
    'table' => 'Tables and captions',
    'form' => 'Buttons and forms',
    'components' => 'Components',
    'custom' => 'Custom',
  ];

  /**
   * One element definition, or a generic custom one.
   */
  public static function get(string $id): array {
    if (isset(self::ELEMENTS[$id])) {
      return self::ELEMENTS[$id] + ['id' => $id];
    }
    return [
      'id' => $id,
      'label' => $id,
      'group' => 'custom',
      'tag' => 'p',
      'is_body' => FALSE,
      'specimen' => 'fox',
    ];
  }

  /**
   * Semantic token suffix for a style id and property.
   *
   * Paragraph also publishes --meck-type-body-* aliases.
   */
  public static function token(string $id, string $prop): string {
    return '--meck-type-' . self::slug($id) . '-' . self::slug($prop);
  }

  /**
   * Body aliases for the paragraph style (spec names --meck-type-body-size).
   */
  public static function bodyAlias(string $prop): string {
    return '--meck-type-body-' . self::slug($prop);
  }

  /**
   * "paragraph_semibold" -> "paragraph-semibold".
   */
  public static function slug(string $id): string {
    return trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($id)), '-');
  }

}
