<?php

declare(strict_types=1);

namespace Drupal\meck_colors\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * A test form that uses #type meck_color_picker (nothing is saved).
 */
class PickerPreviewForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'meck_colors_picker_preview';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form['intro'] = [
      '#markup' => '<p>' . $this->t('This is how components will offer colors. Nothing here is saved.') . '</p>',
    ];
    $form['button_color'] = [
      '#type' => 'meck_color_picker',
      '#title' => $this->t('Button color'),
      '#description' => $this->t('"Aa" shows white or black text, whichever passes. Picking a County 2027 or Park and Rec color opens its optional shades.'),
      '#default_value' => $form_state->get('picked') ?? 'county_2027/teal',
      '#preview' => $this->t('Apply now'),
      '#required' => TRUE,
    ];
    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Try it'),
      '#button_type' => 'primary',
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $ref = (string) $form_state->getValue('button_color');
    $r = \Drupal::service('meck_colors.palette')->resolve($ref);
    if ($r) {
      $this->messenger()->addStatus($this->t('Picked @label @hex. Value "@ref", CSS @css.', [
        '@label' => $r['label'],
        '@hex' => $r['hex'],
        '@ref' => $ref,
        '@css' => $r['css'],
      ]));
    }
    $form_state->set('picked', $ref);
    $form_state->setRebuild();
  }

}
