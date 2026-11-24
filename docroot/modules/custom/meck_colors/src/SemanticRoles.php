<?php

declare(strict_types=1);

namespace Drupal\meck_colors;

/**
 * The semantic token layer: role names, help text and contrast pairs.
 *
 * Each role becomes --meck-color-{role}. A group's semantic map points each
 * role at one of its own core tokens ("teal", "teal:dark-2"), at another
 * group's token ("county_2027/amber"), at a literal hex ("#EFEEED") or at
 * "auto:{role}", which is white or black text, whichever passes on that role.
 */
final class SemanticRoles {

  /**
   * Role => [label, description]. Order is the CSS output order.
   */
  public const ROLES = [
    'primary' => ['Primary', 'Main brand color.'],
    'primary-dark' => ['Primary, dark', 'Hover and pressed states of the primary color.'],
    'primary-light' => ['Primary, light', 'Light tint of the primary color for backgrounds.'],
    'on-primary' => ['Text on primary', 'Text and icons on the primary color.'],
    'secondary' => ['Secondary', 'Second brand color.'],
    'on-secondary' => ['Text on secondary', 'Text and icons on the secondary color.'],
    'accent' => ['Accent', 'Small highlights and decoration.'],
    'on-accent' => ['Text on accent', 'Text and icons on the accent color.'],
    'text' => ['Text', 'Body text on the page background.'],
    'text-muted' => ['Muted text', 'Secondary text, captions and hints.'],
    'text-inverse' => ['Inverse text', 'Text on the dark surface.'],
    'heading' => ['Heading', 'Heading text.'],
    'heading-highlight' => ['Heading highlight', 'Heading bar or highlight background.'],
    'heading-highlight-text' => ['Heading highlight text', 'Text on the heading highlight.'],
    'link' => ['Link', 'Link text.'],
    'link-hover' => ['Link hover', 'Link text on hover and focus.'],
    'focus' => ['Focus', 'Keyboard focus outline.'],
    'border' => ['Border', 'Decorative borders and dividers.'],
    'border-strong' => ['Strong border', 'Form field and control borders (3:1).'],
    'surface' => ['Surface', 'Page and card background.'],
    'surface-alt' => ['Alternate surface', 'Shaded section background.'],
    'surface-dark' => ['Dark surface', 'Dark section background.'],
    'button-bg' => ['Button', 'Main button background.'],
    'button-bg-hover' => ['Button hover', 'Main button background on hover.'],
    'button-text' => ['Button text', 'Main button text.'],
    'button-alt-bg' => ['Second button', 'Second button background.'],
    'button-alt-text' => ['Second button text', 'Second button text.'],
    'header-bg' => ['Header', 'Site header background.'],
    'header-text' => ['Header text', 'Site header text.'],
    'footer-bg' => ['Footer', 'Site footer background.'],
    'footer-text' => ['Footer text', 'Site footer text.'],
    'success' => ['Success', 'Success messages and badges.'],
    'on-success' => ['Text on success', 'Text on the success color.'],
    'warning' => ['Warning', 'Warning messages and badges.'],
    'on-warning' => ['Text on warning', 'Text on the warning color.'],
    'error' => ['Error', 'Error messages and badges.'],
    'on-error' => ['Text on error', 'Text on the error color.'],
    'info' => ['Info', 'Information messages and badges.'],
    'on-info' => ['Text on info', 'Text on the info color.'],
  ];

  /**
   * Contrast checks: [foreground role, background role, minimum ratio].
   */
  public const PAIRS = [
    ['text', 'surface', 4.5],
    ['text', 'surface-alt', 4.5],
    ['text-muted', 'surface', 4.5],
    ['heading', 'surface', 4.5],
    ['link', 'surface', 4.5],
    ['link-hover', 'surface', 4.5],
    ['text-inverse', 'surface-dark', 4.5],
    ['on-primary', 'primary', 4.5],
    ['on-secondary', 'secondary', 4.5],
    ['on-accent', 'accent', 4.5],
    ['heading-highlight-text', 'heading-highlight', 4.5],
    ['button-text', 'button-bg', 4.5],
    ['button-text', 'button-bg-hover', 4.5],
    ['button-alt-text', 'button-alt-bg', 4.5],
    ['header-text', 'header-bg', 4.5],
    ['footer-text', 'footer-bg', 4.5],
    ['on-success', 'success', 4.5],
    ['on-warning', 'warning', 4.5],
    ['on-error', 'error', 4.5],
    ['on-info', 'info', 4.5],
    ['focus', 'surface', 3.0],
    ['border-strong', 'surface', 3.0],
  ];

  /**
   * The CSS custom property for a role.
   */
  public static function token(string $role): string {
    return '--meck-color-' . $role;
  }

}
