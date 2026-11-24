<?php

/**
 * @file
 * Meck USWDS theme settings: header seal logo and seal color.
 *
 * Appearance > Settings > Meck USWDS. The seal uses Drupal's standard logo
 * settings ("Use the logo supplied by the theme" = the shipped seal). A
 * one-color SVG upload is inlined and takes the seal color; a multi-color
 * SVG or a raster image is shown as uploaded.
 */

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Element;
use Drupal\file\FileInterface;

require_once __DIR__ . '/includes/seal.drupal.inc';

/**
 * Implements hook_form_FORM_ID_alter() for system_theme_settings.
 */
function meck_uswds_form_system_theme_settings_alter(&$form, FormStateInterface $form_state, $form_id = NULL): void {
  if (($form['config_key']['#value'] ?? NULL) !== 'meck_uswds.settings') {
    return;
  }

  if (isset($form['logo'])) {
    $form['logo']['#title'] = t('Logo image (header seal)');
    $form['logo']['default_logo']['#description'] = t('The round Mecklenburg County seal, in the seal color below.');
    if (isset($form['logo']['settings']['logo_upload'])) {
      $form['logo']['settings']['logo_upload']['#upload_validators']['FileExtension'] = [
        'extensions' => 'svg png gif jpg jpeg apng webp',
      ];
      $form['logo']['settings']['logo_upload']['#description'] = t('SVG, PNG, GIF, JPG or WebP. A one-color SVG takes the seal color. A multi-color SVG or another image type is shown as uploaded, with the text alternative "Mecklenburg County". SVG files with scripts, event handlers or external references are rejected.');
    }
    $parent = &$form['logo'];
  }
  else {
    $form['meck_seal_logo'] = [
      '#type' => 'details',
      '#title' => t('Header seal'),
      '#open' => TRUE,
    ];
    $parent = &$form['meck_seal_logo'];
  }

  $saved_ref = (string) _meck_uswds_seal_setting('meck_seal_palette');
  $saved_hex = (string) _meck_uswds_seal_setting('meck_seal_hex');
  $color = _meck_uswds_seal_color();
  $background = _meck_uswds_seal_header_bg();
  $ratio = meck_uswds_seal_contrast($color, $background);

  $parent['meck_seal'] = [
    '#type' => 'fieldset',
    '#title' => t('Seal color'),
    '#description' => t('Colors the shipped seal and any one-color SVG logo. The custom hex color overrides the palette color when filled. Default: White (#ffffff).'),
  ];

  $palette = _meck_uswds_seal_palette_service();
  $element_info = \Drupal::service('plugin.manager.element_info');
  if ($palette && $element_info->hasDefinition('meck_color_picker')) {
    $parent['meck_seal']['meck_seal_palette'] = [
      '#type' => 'meck_color_picker',
      '#title' => t('Palette color'),
      '#default_value' => ($saved_ref !== '' && _meck_uswds_seal_ref_hex($saved_ref) && !isset(MECK_USWDS_SEAL_THEME_COLORS[$saved_ref])) ? $saved_ref : '',
      '#empty_option' => t('None (White, or the custom hex color)'),
    ];
  }
  else {
    $options = [];
    foreach (MECK_USWDS_SEAL_THEME_COLORS as $key => [$label, $hex]) {
      $options[$key] = t('@label (@hex)', ['@label' => $label, '@hex' => strtoupper($hex)]);
    }
    $parent['meck_seal']['meck_seal_palette'] = [
      '#type' => 'select',
      '#title' => t('Palette color'),
      '#options' => $options,
      '#empty_option' => t('- None (White, or the custom hex color) -'),
      '#empty_value' => '',
      '#default_value' => isset($options[$saved_ref]) ? $saved_ref : '',
    ];
  }

  $parent['meck_seal']['meck_seal_hex'] = [
    '#type' => 'textfield',
    '#title' => t('Custom hex color'),
    '#description' => t('#rgb or #rrggbb, for example #fff or #ffffff. Leave empty to use the palette color.'),
    '#default_value' => $saved_hex,
    '#size' => 9,
    '#maxlength' => 7,
    '#attributes' => [
      'autocomplete' => 'off',
      'spellcheck' => 'false',
      'placeholder' => '#ffffff',
    ],
  ];

  $parent['meck_seal']['meck_seal_contrast'] = _meck_uswds_seal_contrast_note($color, $background, $ratio);

  $form['#after_build'][] = '_meck_uswds_settings_preview_markup';
  $form['#validate'][] = '_meck_uswds_seal_settings_validate';
  $form['#submit'][] = '_meck_uswds_seal_settings_submit';
}

/**
 * Renders settings previews without block metadata as plain render arrays.
 */
function _meck_uswds_settings_preview_markup(array $element): array {
  $hook = $element['#theme'] ?? '';
  if (is_string($hook) && ($hook === 'block' || str_starts_with($hook, 'block__'))
    && !array_key_exists('#plugin_id', $element) && !array_key_exists('#configuration', $element)) {
    unset($element['#theme']);
  }
  foreach (Element::children($element) as $key) {
    $element[$key] = _meck_uswds_settings_preview_markup($element[$key]);
  }
  return $element;
}

/**
 * The contrast line under the seal color fields (a warning under 3:1).
 */
function _meck_uswds_seal_contrast_note(string $color, string $background, float $ratio): array {
  $args = [
    '@color' => strtoupper($color),
    '@background' => strtoupper($background),
    '@ratio' => number_format(floor($ratio * 100) / 100, 2),
  ];
  if ($ratio < 3) {
    return [
      '#type' => 'container',
      '#attributes' => ['class' => ['messages', 'messages--warning']],
      'text' => [
        '#markup' => t('Warning: the current seal color @color has a contrast ratio of @ratio:1 against the header background @background. Use a color with at least 3:1 so the seal stays visible. You can still save it.', $args),
      ],
    ];
  }
  return [
    '#type' => 'item',
    '#markup' => t('Current seal color @color: contrast ratio @ratio:1 against the header background @background.', $args),
  ];
}

/**
 * Validates the seal color and the logo upload.
 */
function _meck_uswds_seal_settings_validate(array &$form, FormStateInterface $form_state): void {
  $raw = trim((string) $form_state->getValue('meck_seal_hex'));
  $hex = '';
  if ($raw !== '') {
    $hex = meck_uswds_seal_hex($raw);
    if ($hex === NULL) {
      $form_state->setErrorByName('meck_seal_hex', t('Enter the custom seal color as #rgb or #rrggbb, for example #fff or #ffffff.'));
      return;
    }
  }
  $form_state->setValue('meck_seal_hex', $hex);

  $ref = (string) $form_state->getValue('meck_seal_palette');
  if ($ref !== '' && _meck_uswds_seal_ref_hex($ref) === NULL) {
    $form_state->setErrorByName('meck_seal_palette', t('Choose a color from the palette.'));
    return;
  }
  $form_state->setValue('meck_seal_palette', $ref);
  $form_state->setValue('meck_seal_color', _meck_uswds_seal_resolve($hex, $ref, MECK_USWDS_SEAL_DEFAULT));

  // Core's validateForm() already turned the upload into a temporary file.
  $file = $form_state->getValue('logo_upload');
  if ($file instanceof FileInterface && strtolower(pathinfo($file->getFilename(), PATHINFO_EXTENSION)) === 'svg') {
    $issues = meck_uswds_seal_svg_issues((string) @file_get_contents($file->getFileUri()));
    if ($issues) {
      $form_state->setErrorByName('logo_upload', t('The SVG logo was not saved because it contains @issues. Remove them and upload it again.', [
        '@issues' => implode(', ', $issues),
      ]));
    }
  }
}

/**
 * Warns after saving when the seal color is under 3:1 on the header.
 */
function _meck_uswds_seal_settings_submit(array &$form, FormStateInterface $form_state): void {
  $color = meck_uswds_seal_hex((string) $form_state->getValue('meck_seal_color')) ?? MECK_USWDS_SEAL_DEFAULT;
  $background = _meck_uswds_seal_header_bg();
  $ratio = meck_uswds_seal_contrast($color, $background);
  if ($ratio < 3) {
    \Drupal::messenger()->addWarning(t('The seal color @color has a contrast ratio of @ratio:1 against the header background @background, under the 3:1 minimum. The seal may be hard to see.', [
      '@color' => strtoupper($color),
      '@background' => strtoupper($background),
      '@ratio' => number_format(floor($ratio * 100) / 100, 2),
    ]));
  }
}
