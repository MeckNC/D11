<?php

declare(strict_types=1);

namespace Drupal\meck_colors\Element;

use Drupal\Component\Utility\Html;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Attribute\FormElement;
use Drupal\Core\Render\Element\FormElementBase;
use Drupal\Core\Render\Markup;
use Drupal\meck_colors\ColorMath;
use Drupal\meck_colors\Palette;
use Drupal\meck_colors\TokenBuilder;

/**
 * The swatch color picker: #type meck_color_picker.
 *
 * Built from real radio buttons, so it works with the keyboard (Tab into the
 * group, arrow keys between colors) and screen readers announce each color
 * by name, hex and contrast. Groups are nested fieldsets. Picking a color in
 * a group that offers shades opens an optional row of its 6 darker and 6
 * lighter shades below that group. County 2020 is solid colors only.
 *
 * 1.1.2: the dialog is the shared picker dialog (meck_colors/picker_dialog,
 * also used by the Font Awesome icon picker): the field shows the current
 * color and a "Choose..." button; the dialog has X, Save and Cancel, Esc and
 * the backdrop cancel, focus is trapped and returns to the button, and it
 * fits the visible screen (iPhone Safari: X and Save always reachable).
 *
 * 1.1.0: with JavaScript the swatches sit in a dialog. The field shows one
 * button with the current swatch, name and hex (aria-haspopup="dialog",
 * aria-expanded). It opens a modal dialog with the swatches; Save keeps the
 * pick, Cancel, Close and Esc put back the value the field had when the
 * dialog opened. Focus moves to the picked swatch and back to the button.
 * Without JavaScript the button stays hidden and the swatches show inline,
 * as before. The value, the radios and validation are unchanged.
 *
 * The value is a palette ref, such as "county_2027/teal" or
 * "county_2027/teal:dark-2". Read the hex or CSS variable with the
 * meck_colors.palette service.
 *
 * Properties:
 * - #title: Legend. Required for accessibility.
 * - #default_value: A ref, or '' for none.
 * - #groups: Group ids to offer (default: every visible group, the site
 *   default group first).
 * - #shades: FALSE to never offer shades (default TRUE).
 * - #empty_option: Label of a "no color" choice, or FALSE (default) for none.
 * - #preview: Text of a sample button that shows the chosen color, or FALSE.
 * - #refs: Only offer these refs (a list), or NULL (default) for every
 *   color. The current value is still shown if it is a real color, so a
 *   saved choice is never lost. Groups with no offered color are skipped.
 * - #extra: (1.1.0) A component's own choices that are not one palette
 *   color, value => ['label' => ..., 'hex' => '#rrggbb', 'edge' =>
 *   '#rrggbb' (optional), 'pattern' => '#rrggbb' (optional), 'text' =>
 *   '#rrggbb' (optional, the sample text color)]. They are
 *   saved as their value and shown first, in a "Styles" group
 *   (#extra_title). #groups => [] offers only these.
 *
 * Usage:
 * @code
 * $form['button_color'] = [
 *   '#type' => 'meck_color_picker',
 *   '#title' => $this->t('Button color'),
 *   '#default_value' => $config['button_color'] ?? 'county_2027/teal',
 *   '#preview' => $this->t('Apply now'),
 * ];
 * @endcode
 */
#[FormElement('meck_color_picker')]
class ColorPicker extends FormElementBase {

  /**
   * {@inheritdoc}
   */
  public function getInfo(): array {
    return [
      '#input' => TRUE,
      '#groups' => NULL,
      '#shades' => TRUE,
      '#empty_option' => FALSE,
      '#preview' => FALSE,
      '#refs' => NULL,
      '#extra' => [],
      '#process' => [
        [static::class, 'processPicker'],
      ],
      '#element_validate' => [
        [static::class, 'validatePicker'],
      ],
      '#theme_wrappers' => ['fieldset'],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public static function valueCallback(&$element, $input, FormStateInterface $form_state) {
    if ($input === FALSE) {
      return (string) ($element['#default_value'] ?? '');
    }
    return is_string($input) ? $input : '';
  }

  /**
   * The groups to show, the site default first.
   *
   * @return \Drupal\meck_colors\Entity\MeckColorGroupInterface[]
   */
  protected static function pickerGroups(array $element): array {
    /** @var \Drupal\meck_colors\Palette $palette */
    $palette = \Drupal::service('meck_colors.palette');
    $groups = $palette->groups();
    if (is_array($element['#groups'])) {
      $groups = array_intersect_key($groups, array_flip($element['#groups']));
    }
    $default = $palette->defaultGroupId();
    if ($default && isset($groups[$default])) {
      $groups = [$default => $groups[$default]] + $groups;
    }
    return $groups;
  }

  /**
   * Every ref the picker offers (plus the current value if it is hidden).
   */
  public static function allowedRefs(array $element): array {
    $palette = \Drupal::service('meck_colors.palette');
    $refs = [];
    foreach (static::pickerGroups($element) as $gid => $g) {
      foreach ($palette->colors($gid, TRUE) as $key => $c) {
        $base = $gid . '/' . $key;
        if ($c->isHidden() && explode(':', (string) ($element['#default_value'] ?? ''))[0] !== $base) {
          continue;
        }
        $refs[] = $base;
        if ($g->hasShades() && $element['#shades']) {
          foreach (TokenBuilder::variants() as $v) {
            $refs[] = $base . ':' . $v;
          }
        }
      }
    }
    if (is_array($element['#refs'] ?? NULL)) {
      $keep = array_map('strval', $element['#refs']);
      $current = (string) ($element['#default_value'] ?? '');
      if ($current !== '' && in_array($current, $refs, TRUE)) {
        $keep[] = $current;
      }
      $refs = array_values(array_intersect($refs, $keep));
    }
    // 1.1.0: component choices that are not palette colors (#extra).
    return array_merge($refs, array_map('strval', array_keys((array) ($element['#extra'] ?? []))));
  }

  /**
   * Whether a ref is offered under #refs (always TRUE without #refs).
   */
  protected static function offered(array $element, string $ref): bool {
    if (!is_array($element['#refs'] ?? NULL)) {
      return TRUE;
    }
    return in_array($ref, $element['#refs'], TRUE) || $ref === (string) ($element['#default_value'] ?? '');
  }

  /**
   * Builds the groups, swatches and shade rows.
   */
  public static function processPicker(array &$element, FormStateInterface $form_state, array &$complete_form): array {
    /** @var \Drupal\meck_colors\Palette $palette */
    $palette = \Drupal::service('meck_colors.palette');
    $value = (string) ($element['#value'] ?? '');
    $selected_base = explode(':', $value)[0];
    $default_group = $palette->defaultGroupId();
    $id = $element['#id'] ?? Html::getUniqueId('edit-' . implode('-', $element['#parents']));
    $element['#id'] = $id;
    $element['#tree'] = TRUE;
    // One radio group across all color groups (all radios share a name).
    // Core adds aria-required for #required, which needs this role.
    $element['#attributes']['role'] = 'radiogroup';
    $element['#attributes']['class'][] = 'meck-color-picker';
    $element['#attributes']['data-meck-color-picker'] = '';
    $element['#attached']['library'][] = 'meck_colors/picker';
    $element['#cache']['tags'] = array_merge($element['#cache']['tags'] ?? [], Palette::TAGS);

    $radio = static function (string $ref, string $hex, string $name, string $label_html, array $classes, string $gradient = '') use ($element, $value, $id): array {
      return [
        '#type' => 'radio',
        // 1.1.2: one inline-flex tile inside the label, so admin themes that
        // force labels inline (Gin Layout Builder) cannot stack the name on
        // top of the swatch.
        '#title' => Markup::create('<span class="mcp__tile">' . $label_html . '</span>'),
        '#return_value' => $ref,
        '#default_value' => $value,
        '#value' => $value,
        '#parents' => $element['#parents'],
        '#id' => Html::getUniqueId($id . '-' . str_replace(['/', ':', '_'], '-', $ref)),
        '#error_no_message' => TRUE,
        '#required' => FALSE,
        '#attributes' => ['class' => ['meck-color-picker__input'], 'data-ref' => $ref, 'data-hex' => $hex, 'data-name' => $name] + ($gradient !== '' ? ['data-gradient' => $gradient] : []),
        '#wrapper_attributes' => ['class' => $classes],
      ];
    };

    // 1.1.0: the button that opens the swatch dialog. 1.1.2: the field
    // shows the current color (swatch, name, hex) and a "Choose..." button,
    // the same pattern as the icon picker (meck_colors/picker_dialog).
    // Hidden until the picker script runs (it fills the preview and builds
    // the dialog), so without JavaScript the swatches show inline as before.
    $title = trim(strip_tags((string) ($element['#title'] ?? t('Color'))));
    $element['field'] = [
      '#type' => 'container',
      '#weight' => -100,
      '#attributes' => ['class' => ['mpd-field', 'mcp__field'], 'hidden' => 'hidden'],
      'current' => [
        '#markup' => Markup::create('<span class="mpd-field__preview mcp__current" id="' . $id . '-current">'
          . '<span class="visually-hidden">' . t('Current @title:', ['@title' => $title]) . ' </span>'
          . '<span class="mcp__chip mcp__chip--mini mcp__trigger-chip" aria-hidden="true"></span>'
          . '<span class="mpd-field__name mcp__trigger-name"></span> <span class="mpd-field__meta mcp__trigger-hex"></span></span>'),
      ],
      'trigger' => [
        '#type' => 'html_tag',
        '#tag' => 'button',
        '#attributes' => [
          'type' => 'button',
          'class' => ['mcp__trigger'],
          'id' => $id . '-trigger',
          'aria-haspopup' => 'dialog',
          'aria-expanded' => 'false',
          'aria-controls' => $id . '-dialog',
          'aria-describedby' => $id . '-current',
          'data-title' => $title,
          'data-empty' => ($element['#empty_option'] ?? FALSE) !== FALSE ? (string) $element['#empty_option'] : (string) t('No color chosen'),
        ],
        'content' => [
          '#markup' => Markup::create(t('Choose…') . '<span class="visually-hidden"> ' . Html::escape($title) . '</span>'),
        ],
      ],
    ];

    $weight = 0;
    if (($element['#empty_option'] ?? FALSE) !== FALSE) {
      $label = Html::escape((string) $element['#empty_option']);
      $element['none'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['meck-color-picker__none']],
        '#weight' => $weight++,
        'radio' => $radio('', '', $label, '<span class="mcp__chip mcp__chip--none" aria-hidden="true">Aa</span><span class="mcp__name">' . $label . '</span>', ['mcp__item', 'mcp__item--none']),
      ];
    }

    // 1.1.0: '#extra' => [value => ['label' => ..., 'hex' => '#rrggbb',
    // 'edge' => '#rrggbb' (optional)]] are a component's own choices that
    // are not single palette colors (a style with an edge, a chart color).
    // They keep their saved values and show first, in their own group.
    $extra = (array) ($element['#extra'] ?? []);
    if ($extra) {
      $fs = [
        '#type' => 'fieldset',
        '#title' => (string) ($element['#extra_title'] ?? t('Styles')),
        '#attributes' => ['class' => ['mcp__group', 'mcp__group--extra'], 'data-group' => '_extra'],
        '#weight' => $weight++,
        'swatches' => ['#type' => 'container', '#attributes' => ['class' => ['mcp__swatches']]],
      ];
      foreach ($extra as $key => $info) {
        $hex = strtoupper((string) ($info['hex'] ?? '#FFFFFF'));
        $aa = ColorMath::bestText($hex);
        $name = (string) ($info['label'] ?? $key);
        $edge = (string) ($info['edge'] ?? '');
        $chip_text = (string) ($info['text'] ?? $aa['text']);
        $chip_style = 'background-color:' . $hex . ';color:' . $chip_text . ($edge !== '' ? ';box-shadow:inset .3rem 0 0 ' . $edge : '');
        if (!empty($info['pattern'])) {
          $chip_style .= ';background-image:repeating-linear-gradient(45deg,' . $info['pattern'] . ' 0 2px,transparent 2px 6px)';
        }
        // 1.1.6: a gradient choice (the Gradient Hero): its swatch shows the
        // gradient over its solid color.
        $gradient = (string) ($info['gradient'] ?? '');
        if ($gradient !== '' && !\Drupal\meck_colors\Gradients::isSafe($gradient)) {
          $gradient = '';
        }
        if ($gradient !== '') {
          $chip_style .= ';background-image:' . $gradient;
        }
        $html = '<span class="mcp__chip" aria-hidden="true" style="' . Html::escape($chip_style) . '">Aa</span>'
          . '<span class="mcp__name">' . Html::escape($name) . '</span>'
          . '<span class="visually-hidden">, </span><span class="mcp__hex">' . $hex . '</span>'
          . ($edge !== '' ? '<span class="visually-hidden">, ' . t('edge @hex', ['@hex' => strtoupper($edge)]) . '</span>' : '');
        $fs['swatches'][preg_replace('/[^a-z0-9_]+/', '_', strtolower((string) $key))] = $radio((string) $key, $hex, $name, $html, ['mcp__item'] + ($gradient !== '' ? ['mcp__item--gradient'] : []), $gradient);
      }
      $element['group__extra'] = $fs;
    }

    foreach (static::pickerGroups($element) as $gid => $g) {
      $colors = $palette->colors($gid, TRUE);
      $colors = array_filter($colors, static fn($c) => !$c->isHidden() || $selected_base === $gid . '/' . $c->getColorKey());
      // Under #refs a color shows when it, or one of its shades, is offered.
      $colors = array_filter($colors, static function ($c) use ($element, $gid, $g): bool {
        $base = $gid . '/' . $c->getColorKey();
        if (static::offered($element, $base)) {
          return TRUE;
        }
        if ($g->hasShades() && $element['#shades']) {
          foreach (TokenBuilder::variants() as $v) {
            if (static::offered($element, $base . ':' . $v)) {
              return TRUE;
            }
          }
        }
        return FALSE;
      });
      if (!$colors) {
        continue;
      }
      $group_label = (string) $g->label() . ($gid === $default_group ? ' ' . t('(site default)') : '');
      $shades_on = $g->hasShades() && $element['#shades'];
      $fs = [
        '#type' => 'fieldset',
        '#title' => $group_label,
        '#description' => $g->hasShades() ? NULL : t('Solid colors only.'),
        '#attributes' => ['class' => ['mcp__group'], 'data-group' => $gid],
        '#weight' => $weight++,
        'swatches' => ['#type' => 'container', '#attributes' => ['class' => ['mcp__swatches']]],
      ];
      foreach ($colors as $key => $c) {
        $ref = $gid . '/' . $key;
        $hex = $c->getHex();
        $aa = ColorMath::bestText($hex);
        $name = (string) $c->label() . ($c->isHidden() ? ' ' . t('(hidden)') : '');
        $html = '<span class="mcp__chip" aria-hidden="true" style="background-color:' . $hex . ';color:' . $aa['text'] . '">Aa</span>'
          . '<span class="mcp__name">' . Html::escape($name) . '</span>'
          // 1.1.0: commas for screen readers between name, hex and contrast.
          . '<span class="visually-hidden">, </span><span class="mcp__hex">' . $hex . '</span>'
          . '<span class="visually-hidden">, </span><span class="mcp__ratio">' . $aa['label'] . '</span>';
        if (!static::offered($element, $ref)) {
          continue;
        }
        $fs['swatches'][$key] = $radio($ref, $hex, $name, $html, ['mcp__item']);
      }
      if ($shades_on) {
        $fs['shades'] = ['#type' => 'container', '#attributes' => ['class' => ['mcp__shades-list']]];
        foreach ($colors as $key => $c) {
          $base = $gid . '/' . $key;
          $open = $selected_base === $base;
          $panel = [
            '#type' => 'fieldset',
            '#title' => t('Shades of @name @hex (optional)', ['@name' => $c->label(), '@hex' => $c->getHex()]),
            '#attributes' => [
              'class' => array_merge(['mcp__shades'], $open ? ['is-open'] : []),
              'data-base' => $base,
            ],
          ];
          foreach (['dark' => t('Darker'), 'light' => t('Lighter')] as $dir => $dir_label) {
            $row_id = Html::getUniqueId($id . '-' . $gid . '-' . $key . '-' . $dir);
            $panel[$dir] = [
              '#type' => 'container',
              '#attributes' => ['class' => ['mcp__shade-row'], 'role' => 'group', 'aria-labelledby' => $row_id],
              'label' => ['#markup' => '<span class="mcp__shade-label" id="' . $row_id . '">' . $dir_label . '</span>'],
            ];
            $seen = [$c->getHex()];
            for ($i = 1; $i <= ColorMath::STEPS; $i++) {
              $v = $dir . '-' . $i;
              $hex = $palette->builder()->hex($gid, $key, $v);
              // Black has no darker and White no lighter shades: every step
              // equals the base (Figma lists them once). Skip repeats.
              if (in_array($hex, $seen, TRUE) || !static::offered($element, $base . ':' . $v)) {
                continue;
              }
              $seen[] = $hex;
              $aa = ColorMath::bestText($hex);
              $sname = (string) $c->label() . ' ' . $palette->variantLabel($v);
              $html = '<span class="mcp__chip mcp__chip--shade" aria-hidden="true" style="background-color:' . $hex . ';color:' . $aa['text'] . '">Aa</span>'
                . '<span class="visually-hidden">' . Html::escape($sname) . ', </span>'
                . '<span class="mcp__hex">' . $hex . '</span>'
                . '<span class="visually-hidden">, ' . $aa['label'] . '</span>';
              $panel[$dir][$v] = $radio($base . ':' . $v, $hex, $sname, $html, ['mcp__item', 'mcp__item--shade']);
            }
            if (count($panel[$dir]) === 2) {
              unset($panel[$dir]);
            }
          }
          if (isset($panel['dark']) || isset($panel['light'])) {
            $fs['shades'][$key] = $panel;
          }
        }
      }
      $element['group_' . $gid] = $fs;
    }

    if (($element['#preview'] ?? FALSE) !== FALSE) {
      $resolved = $value !== '' ? $palette->resolve($value) : NULL;
      $hex = $resolved['hex'] ?? '#FFFFFF';
      $aa = ColorMath::bestText($hex);
      $element['preview'] = [
        '#type' => 'container',
        '#weight' => 1000,
        '#attributes' => ['class' => ['mcp__preview']],
        'label' => ['#markup' => '<span class="mcp__preview-label">' . t('Preview:') . '</span>'],
        'sample' => ['#markup' => '<span class="mcp__preview-sample" style="background-color:' . $hex . ';color:' . $aa['text'] . '">' . Html::escape((string) $element['#preview']) . '</span>'],
        'text' => [
          '#markup' => '<span class="mcp__preview-text" aria-live="polite">' . ($resolved ? t('@text text on @hex, contrast @ratio.', ['@text' => ucfirst($aa['name']), '@hex' => $hex, '@ratio' => ColorMath::formatRatio($aa['ratio'])]) : t('No color chosen.')) . '</span>',
        ],
      ];
    }
    return $element;
  }

  /**
   * Checks the value is one of the offered refs.
   */
  public static function validatePicker(array &$element, FormStateInterface $form_state, array &$complete_form): void {
    $value = (string) ($element['#value'] ?? '');
    if ($value === '') {
      if (!empty($element['#required'])) {
        $form_state->setError($element, t('Choose a color for @title.', ['@title' => $element['#title'] ?? t('this field')]));
      }
      $form_state->setValueForElement($element, '');
      return;
    }
    if (!in_array($value, static::allowedRefs($element), TRUE)) {
      $form_state->setError($element, t('@title: choose one of the colors shown.', ['@title' => $element['#title'] ?? t('Color')]));
      return;
    }
    $form_state->setValueForElement($element, $value);
  }

}
