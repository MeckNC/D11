<?php

declare(strict_types=1);

namespace Drupal\meck_typography\Form;

use Drupal\Core\Entity\EntityForm;
use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_typography\Accessibility;
use Drupal\meck_typography\ElementCatalog;
use Drupal\meck_typography\Entity\MeckTypeStyle;
use Drupal\meck_typography\PaletteColor;

/**
 * Add / edit a typography style.
 */
class MeckTypeStyleForm extends EntityForm {

  /**
   * {@inheritdoc}
   */
  public function form(array $form, FormStateInterface $form_state) {
    $form = parent::form($form, $form_state);
    /** @var \Drupal\meck_typography\Entity\MeckTypeStyleInterface $entity */
    $entity = $this->entity;
    $typography = \Drupal::service('meck_typography.typography');
    $form['#attached']['library'][] = 'meck_typography/admin';

    $form['label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Name'),
      '#default_value' => $entity->label(),
      '#required' => TRUE,
    ];
    $form['id'] = [
      '#type' => 'machine_name',
      '#default_value' => $entity->id(),
      '#machine_name' => [
        'exists' => [MeckTypeStyle::class, 'load'],
        'source' => ['label'],
      ],
      '#disabled' => !$entity->isNew(),
    ];
    $elements = [];
    foreach (ElementCatalog::ELEMENTS as $eid => $info) {
      $elements[$eid] = $info['label'];
    }
    $elements['custom'] = $this->t('Custom');
    $form['element'] = [
      '#type' => 'select',
      '#title' => $this->t('Element'),
      '#options' => $elements,
      '#default_value' => $entity->getElement() ?: 'paragraph',
    ];
    $form['font'] = [
      '#type' => 'select',
      '#title' => $this->t('Font family'),
      '#options' => ['' => $this->t('- None -')] + $typography->fontOptions(),
      '#default_value' => $entity->getFontId(),
    ];
    $form['font_weight'] = [
      '#type' => 'number',
      '#title' => $this->t('Weight'),
      '#default_value' => $entity->getFontWeight(),
      '#min' => 100,
      '#max' => 900,
      '#step' => 100,
    ];
    $form['font_style'] = [
      '#type' => 'select',
      '#title' => $this->t('Style'),
      '#options' => ['normal' => $this->t('Normal'), 'italic' => $this->t('Italic')],
      '#default_value' => $entity->getFontStyle(),
    ];
    $form['size_desktop'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Desktop size'),
      '#default_value' => $entity->getSizeDesktop(),
      '#description' => $this->t('Must be in rem, for example 1.125rem.'),
      '#required' => TRUE,
    ];
    $form['size_mobile'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Mobile size'),
      '#default_value' => $entity->getSizeMobile(),
      '#required' => TRUE,
    ];
    $form['line_height_desktop'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Desktop line height'),
      '#default_value' => $entity->getLineHeightDesktop(),
      '#description' => $this->t('Unitless (preferred) or rem.'),
    ];
    $form['line_height_mobile'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Mobile line height'),
      '#default_value' => $entity->getLineHeightMobile(),
    ];
    $form['letter_spacing'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Letter spacing'),
      '#default_value' => $entity->get('letter_spacing'),
    ];
    $form['text_transform'] = [
      '#type' => 'select',
      '#title' => $this->t('Transform'),
      '#options' => [
        'none' => $this->t('None'),
        'uppercase' => $this->t('Uppercase'),
        'lowercase' => $this->t('Lowercase'),
        'capitalize' => $this->t('Capitalize'),
      ],
      '#default_value' => $entity->get('text_transform') ?: 'none',
    ];
    $form['text_decoration'] = [
      '#type' => 'select',
      '#title' => $this->t('Decoration'),
      '#options' => [
        'none' => $this->t('None'),
        'underline' => $this->t('Underline'),
      ],
      '#default_value' => $entity->get('text_decoration') ?: 'none',
    ];
    // 1.0.9: the MeckNC Colors button + dialog picker (palette colors and
    // their shades), still saved as the hex (see PaletteColor).
    $form['color'] = PaletteColor::available()
      ? PaletteColor::element((string) $entity->get('color'), (string) ($entity->label() ?? ''), TRUE) + [
        '#description' => $this->t('A MeckNC Colors palette color, or None to inherit. Saved as its hex and checked against the background on save.'),
      ]
      : [
        '#type' => 'textfield',
        '#title' => $this->t('Color'),
        '#default_value' => $entity->get('color'),
        '#description' => $this->t('A #RRGGBB value, or empty to inherit. Checked against the background on save.'),
      ];
    $form['color_token'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Color token name'),
      '#default_value' => $entity->get('color_token'),
      '#description' => $this->t('Optional MeckNC Colors palette color of the stored Color, as group/color (for example county_2027/county_dark_blue), for a later hook-up to MeckNC Colors. Not applied now.'),
    ];
    $form['spacing_before'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Spacing above'),
      '#default_value' => $entity->get('spacing_before'),
    ];
    $form['spacing_after'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Spacing below'),
      '#default_value' => $entity->get('spacing_after'),
    ];
    $form['max_width'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Max width'),
      '#default_value' => $entity->get('max_width'),
      '#description' => $this->t('For example 70ch, or none.'),
    ];
    $form['list_indent'] = [
      '#type' => 'textfield',
      '#title' => $this->t('List indent'),
      '#default_value' => $entity->get('list_indent'),
    ];
    $form['list_marker'] = [
      '#type' => 'textfield',
      '#title' => $this->t('List marker'),
      '#default_value' => $entity->get('list_marker'),
    ];
    $form['border'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Border'),
      '#default_value' => $entity->get('border'),
    ];
    $form['padding'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Padding'),
      '#default_value' => $entity->get('padding'),
    ];
    $form['focus_outline'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Focus outline'),
      '#default_value' => $entity->get('focus_outline'),
    ];
    $form['background'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Background'),
      '#default_value' => $entity->get('background'),
    ];
    $form['text_align'] = [
      '#type' => 'select',
      '#title' => $this->t('Alignment'),
      '#options' => [
        'start' => $this->t('Start'),
        'left' => $this->t('Left'),
        'center' => $this->t('Center'),
        'right' => $this->t('Right'),
        'justify' => $this->t('Justify (not recommended)'),
      ],
      '#default_value' => $entity->get('text_align') ?: 'start',
    ];
    $form['weight'] = [
      '#type' => 'number',
      '#title' => $this->t('Sort order'),
      '#default_value' => $entity->getWeight(),
    ];
    $form['hidden'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Hidden'),
      '#default_value' => $entity->isHidden(),
    ];
    $form['note'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Source note'),
      '#default_value' => $entity->getNote(),
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    parent::validateForm($form, $form_state);
    foreach (['size_desktop', 'size_mobile'] as $key) {
      $v = trim((string) $form_state->getValue($key));
      if ($v !== '' && !Accessibility::isRem($v)) {
        $form_state->setErrorByName($key, $this->t('Size must be a rem value such as 1.125rem.'));
      }
    }
    $color = trim((string) $form_state->getValue('color'));
    if (PaletteColor::available() && isset($form['color']['#meck_typography_saved'])) {
      // 1.0.9: the picker submits a palette ref; the style keeps its hex.
      $hex = PaletteColor::hexForValue($color, (string) $form['color']['#meck_typography_saved']);
      if ($hex === NULL) {
        $form_state->setErrorByName('color', $this->t('Color: choose one of the colors shown.'));
        return;
      }
      $form_state->setValue('color', $hex);
      $color = $hex;
    }
    if ($color !== '' && !Accessibility::normalizeHex($color)) {
      $form_state->setErrorByName('color', $this->t('Color must be empty or a hex value such as #211746.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state) {
    /** @var \Drupal\meck_typography\Entity\MeckTypeStyleInterface $entity */
    $entity = $this->entity;
    $status = $entity->save();
    \Drupal::service('meck_typography.typography')->invalidate();
    $warnings = Accessibility::warnings($entity->toBuilderArray());
    $this->messenger()->addStatus($status === SAVED_NEW
      ? $this->t('Added style %label.', ['%label' => $entity->label()])
      : $this->t('Saved style %label.', ['%label' => $entity->label()]));
    if ($warnings) {
      $this->messenger()->addWarning($this->t('WCAG 2.2 notes (saved anyway): @list', [
        '@list' => implode(' ', $warnings),
      ]));
    }
    $form_state->setRedirect('meck_typography.overview');
    return $status;
  }

}
