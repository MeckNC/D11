<?php

declare(strict_types=1);

namespace Drupal\responsive_table_builder\Form;

use Drupal\Component\Serialization\Exception\InvalidDataTypeException;
use Drupal\Component\Serialization\Yaml;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\filter\Entity\FilterFormat;
use Drupal\meck_component_base\ComponentColors;
use Drupal\responsive_table_builder\TableSettings;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Site-wide settings: allowed text formats and header color styles.
 */
class SettingsForm extends ConfigFormBase {

  /**
   * Session key for the one-time "saved" confirmation (1.5.4).
   */
  protected const SAVED_FLAG = 'responsive_table_builder.settings_saved';

  /**
   * The entity type manager.
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $instance = parent::create($container);
    $instance->entityTypeManager = $container->get('entity_type.manager');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'responsive_table_builder_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return [TableSettings::CONFIG];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config(TableSettings::CONFIG);
    // 1.5.4: the "saved" confirmation is a role="status" message at the top
    // of the form, shown once after a save (not a core status message).
    $form['#cache']['max-age'] = 0;
    $form['#attached']['library'][] = 'responsive_table_builder/settings';
    $session = $this->getRequest()->hasSession() ? $this->getRequest()->getSession() : NULL;
    if ($session && $session->remove(self::SAVED_FLAG)) {
      $form['saved'] = [
        '#type' => 'html_tag',
        '#tag' => 'div',
        '#attributes' => ['role' => 'status', 'class' => ['rtb-settings-saved']],
        '#value' => $this->t('The configuration options have been saved.'),
        '#weight' => -100,
      ];
    }
    $options = [];
    $formats = $this->entityTypeManager->getStorage('filter_format')->loadByProperties(['status' => TRUE]);
    uasort($formats, [FilterFormat::class, 'sort']);
    foreach ($formats as $id => $format) {
      $options[$id] = $format->label();
    }
    $form['allowed_formats'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Text formats allowed in table cells'),
      '#description' => $this->t('Leave all unchecked to allow every text format an editor has permission to use. Editors only see the allowed formats they have permission to use. The first allowed format an editor can use (in the order listed) is the default for new cells. If an editor can use none of the checked formats, they get the formats they may use.'),
      '#options' => $options,
      '#default_value' => TableSettings::allowedFormats(),
    ];

    $styles = $config->get('header_styles');
    $styles = is_array($styles) ? $styles : TableSettings::DEFAULT_HEADER_STYLES;
    if (ComponentColors::available()) {
      // 1.5.3: palette pairs instead of typing hex codes.
      $this->pairElements($form, $styles);
    }
    else {
      $this->yamlElement($form, $styles);
    }

    $rows = [];
    foreach (TableSettings::headerStyles() as $key => $style) {
      $rows[] = [
        $style['label'],
        $key,
        $style['classes'],
        $style['background'],
        $style['text'],
        $this->t('@ratio:1', ['@ratio' => number_format($style['ratio'], 2)]),
      ];
    }
    $form['current'] = [
      '#type' => 'table',
      '#caption' => $this->t('Header styles currently offered to editors'),
      '#header' => [
        $this->t('Label'),
        $this->t('Key'),
        $this->t('Theme classes'),
        $this->t('Background'),
        $this->t('Text'),
        $this->t('Text contrast'),
      ],
      '#rows' => $rows,
      '#empty' => $this->t('No valid header styles: editors only get the default header colors.'),
    ];
    return parent::buildForm($form, $form_state);
  }

  /**
   * The free-hex YAML box (used when MeckNC Colors is not enabled).
   */
  protected function yamlElement(array &$form, array $styles): void {
    $form['header_styles'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Header color styles (YAML)'),
      '#description' => $this->t('One entry per style: <code>machine_name: { label, classes, background, text }</code>. <em>classes</em> are theme classes printed on each styled header cell; <em>background</em> and <em>text</em> are hex colors the module applies so the style also works on other themes. Styles with less than 4.5:1 text contrast are rejected. Removing a style makes tables that used it fall back to the default header colors.'),
      '#default_value' => Yaml::encode($styles),
      '#rows' => 20,
      '#attributes' => ['spellcheck' => 'false', 'class' => ['rtb-settings__yaml']],
    ];
  }

  /**
   * Header color pairs picked from the MeckNC Colors palette (1.5.3).
   *
   * One row per style: label, background (palette swatch picker) and text
   * color. A style whose colors are not in the palette (a custom hex saved
   * before 1.5.3) is kept as it is until a pair is picked for it; the
   * nearest pair is shown as a suggestion.
   */
  protected function pairElements(array &$form, array $styles): void {
    $form['pairs'] = [
      '#type' => 'details',
      '#title' => $this->t('Header color pairs'),
      '#open' => TRUE,
      '#tree' => TRUE,
      '#description' => $this->t('Pick each header style from the MeckNC Colors palette: a background and a text color. Pairs with less than 4.5:1 text contrast are rejected. Removing a style makes tables that used it fall back to the default header colors.'),
    ];
    // Same keys as TableSettings::TEXT_CHOICES.
    $text_options = [
      'county_2020/white' => $this->t('White'),
      'county_2020/black' => $this->t('Black (#333333)'),
      'county_2020/purple' => $this->t('Purple'),
      'county_2020/logo_blue' => $this->t('Logo blue'),
    ];
    $rows = $styles + ['_new' => ['label' => '', 'background' => '', 'text' => '']];
    foreach ($rows as $key => $style) {
      $key = (string) $key;
      $new = $key === '_new';
      $style = is_array($style) ? $style : [];
      // 1.5.4: "ink" text (#1b1b1b) is shown as palette Black (#333333).
      $style = TableSettings::inkToBlack($style) ?? TableSettings::keepInk($style);
      $bg_ref = (string) ($style['background_ref'] ?? '') ?: TableSettings::exactRef((string) ($style['background'] ?? ''));
      $text_ref = (string) ($style['text_ref'] ?? '') ?: TableSettings::exactRef((string) ($style['text'] ?? ''), TRUE);
      $custom = !$new && ($bg_ref === '' || $text_ref === '' || !isset(TableSettings::TEXT_CHOICES[$text_ref]));
      $row = [
        '#type' => 'fieldset',
        '#title' => $new ? $this->t('Add a header style') : $this->t('Style "@key"', ['@key' => $key]),
      ];
      if ($new) {
        $row['key'] = [
          '#type' => 'textfield',
          '#title' => $this->t('Machine name'),
          '#description' => $this->t('Lowercase letters, numbers, hyphens and underscores. Leave empty to add nothing.'),
          '#maxlength' => 64,
          '#size' => 32,
        ];
      }
      $row['label'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Label shown to editors'),
        '#default_value' => (string) ($style['label'] ?? ''),
        '#maxlength' => 128,
      ];
      if ($custom) {
        $near_bg = TableSettings::nearestRef((string) ($style['background'] ?? ''));
        $near_text = TableSettings::nearestRef((string) ($style['text'] ?? ''), TRUE);
        $row['custom'] = [
          '#type' => 'item',
          '#markup' => $this->t('Custom colors, kept as they are: background @bg, text @text. They are not in the palette. Nearest pair: @nbg with @ntext. Pick a background and text color below to replace them.', [
            '@bg' => (string) ($style['background'] ?? ''),
            '@text' => (string) ($style['text'] ?? ''),
            '@nbg' => $near_bg['ref'] . ' ' . $near_bg['hex'],
            '@ntext' => $near_text['ref'] . ' ' . $near_text['hex'],
          ]),
        ];
      }
      $row['background_ref'] = ComponentColors::element('background', $custom ? '' : $bg_ref, [
        '#title' => $this->t('Background'),
        '#refs' => array_keys(TableSettings::paletteHexes()),
        '#default_value' => $custom ? '' : $bg_ref,
        '#empty_option' => $new ? $this->t('None') : ($custom ? $this->t('Keep the custom colors') : FALSE),
      ]);
      $row['text_ref'] = [
        '#type' => 'select',
        '#title' => $this->t('Text color'),
        '#options' => $text_options,
        '#default_value' => isset(TableSettings::TEXT_CHOICES[$text_ref]) ? $text_ref : 'county_2020/white',
      ];
      // 1.6.0: the text color uses the MeckNC Colors picker too (the same
      // four refs; the select stays without meck_colors).
      $row['text_ref'] = ComponentColors::element('background', $row['text_ref']['#default_value'], [
        '#title' => $row['text_ref']['#title'],
        '#default_value' => $row['text_ref']['#default_value'],
        '#refs' => array_keys(TableSettings::TEXT_CHOICES),
        '#empty_option' => FALSE,
        '#required' => TRUE,
      ]) ?? $row['text_ref'];
      if (!$new) {
        $row['remove'] = [
          '#type' => 'checkbox',
          '#title' => $this->t('Remove this style'),
        ];
      }
      $form['pairs'][$new ? '_new' : $key] = $row;
    }
  }

  /**
   * Builds the header styles from the pair rows (1.5.3).
   *
   * @return array{0: array, 1: string[]}
   *   The styles and the error messages.
   */
  protected function stylesFromPairs(array $pairs, array $old): array {
    $styles = [];
    $errors = [];
    foreach ($pairs as $key => $row) {
      $key = (string) $key;
      if ($key === '_new') {
        $key = trim((string) ($row['key'] ?? ''));
        if ($key === '' || (string) ($row['background_ref'] ?? '') === '') {
          continue;
        }
        if (isset($old[$key])) {
          $errors[] = sprintf('"%s": a style with this machine name already exists.', $key);
          continue;
        }
      }
      elseif (!empty($row['remove'])) {
        continue;
      }
      $bg_ref = (string) ($row['background_ref'] ?? '');
      $text_ref = (string) ($row['text_ref'] ?? '');
      if ($bg_ref === '' && isset($old[$key])) {
        // Custom colors kept as they are ("ink" text becomes Black, 1.5.4).
        $style = TableSettings::inkToBlack($old[$key]) ?? TableSettings::keepInk($old[$key]);
        $style['label'] = trim((string) ($row['label'] ?? $style['label'] ?? ''));
      }
      else {
        $style = [
          'label' => trim((string) ($row['label'] ?? '')),
          'classes' => TableSettings::refClasses($bg_ref),
          'background' => TableSettings::refHex($bg_ref),
          'text' => TableSettings::refHex($text_ref),
          'background_ref' => $bg_ref,
          'text_ref' => $text_ref,
        ];
        // Keep the theme classes of a style whose background did not change.
        if (isset($old[$key]['classes']) && ($old[$key]['background_ref'] ?? '') === $bg_ref) {
          $style['classes'] = (string) $old[$key]['classes'];
        }
      }
      $style_errors = TableSettings::validateStyle($key, $style);
      if ($style_errors) {
        $errors = array_merge($errors, $style_errors);
        continue;
      }
      $clean = TableSettings::cleanStyle($style);
      unset($clean['ratio']);
      if ($clean['background_ref'] === '') {
        unset($clean['background_ref'], $clean['text_ref']);
      }
      $styles[$key] = $clean;
    }
    return [$styles, $errors];
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);
    if (isset($form['pairs'])) {
      $old = $this->config(TableSettings::CONFIG)->get('header_styles');
      [$clean, $errors] = $this->stylesFromPairs((array) $form_state->getValue('pairs'), is_array($old) ? $old : TableSettings::DEFAULT_HEADER_STYLES);
      if ($errors) {
        // The messages are built from the submitted keys and colors.
        $form_state->setErrorByName('pairs', $this->t('Fix the header styles: @errors', ['@errors' => implode(' ', $errors)]));
        return;
      }
      $form_state->setValue('header_styles_clean', $clean);
      return;
    }
    $raw = trim((string) $form_state->getValue('header_styles'));
    try {
      $styles = $raw === '' ? [] : Yaml::decode($raw);
    }
    catch (InvalidDataTypeException $e) {
      $form_state->setErrorByName('header_styles', $this->t('The header styles are not valid YAML: @message', ['@message' => $e->getMessage()]));
      return;
    }
    if (!is_array($styles)) {
      $form_state->setErrorByName('header_styles', $this->t('The header styles must be a YAML map of styles.'));
      return;
    }
    $errors = [];
    $clean = [];
    foreach ($styles as $key => $style) {
      $style = is_array($style) ? $style : [];
      $style_errors = TableSettings::validateStyle((string) $key, $style);
      if ($style_errors) {
        $errors = array_merge($errors, $style_errors);
        continue;
      }
      $style = TableSettings::cleanStyle($style);
      unset($style['ratio']);
      if ($style['background_ref'] === '') {
        unset($style['background_ref'], $style['text_ref']);
      }
      $clean[(string) $key] = $style;
    }
    if ($errors) {
      // The messages are built from the submitted YAML keys and values.
      $form_state->setErrorByName('header_styles', $this->t('Fix the header styles: @errors', ['@errors' => implode(' ', $errors)]));
      return;
    }
    $form_state->setValue('header_styles_clean', $clean);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $formats = array_values(array_filter((array) $form_state->getValue('allowed_formats')));
    // Keep the existing order of preference, then append new formats.
    $ordered = array_values(array_intersect(TableSettings::allowedFormats(), $formats));
    $ordered = array_values(array_unique(array_merge($ordered, $formats)));
    $this->config(TableSettings::CONFIG)
      ->set('allowed_formats', array_map('strval', $ordered))
      ->set('header_styles', $form_state->getValue('header_styles_clean') ?? [])
      ->save();
    // 1.5.4: the confirmation is shown in the form (see buildForm()) instead
    // of the core status message, whose admin theme markup is a contentinfo
    // landmark inside main (axe landmark-contentinfo-is-top-level). Nothing
    // else in ConfigFormBase::submitForm() applies: this form has no
    // #config_target elements.
    $session = $this->getRequest()->hasSession() ? $this->getRequest()->getSession() : NULL;
    if ($session) {
      $session->set(self::SAVED_FLAG, TRUE);
    }
    else {
      $this->messenger()->addStatus($this->t('The configuration options have been saved.'));
    }
  }

}
