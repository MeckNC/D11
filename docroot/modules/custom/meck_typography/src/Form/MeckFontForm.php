<?php

declare(strict_types=1);

namespace Drupal\meck_typography\Form;

use Drupal\Core\Entity\EntityForm;
use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_typography\GoogleFonts;

/**
 * Add / edit a font family.
 */
class MeckFontForm extends EntityForm {

  /**
   * {@inheritdoc}
   */
  public function form(array $form, FormStateInterface $form_state) {
    $form = parent::form($form, $form_state);
    /** @var \Drupal\meck_typography\Entity\MeckFontInterface $entity */
    $entity = $this->entity;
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
        'exists' => '\Drupal\meck_typography\Entity\MeckFont::load',
        'source' => ['label'],
      ],
      '#disabled' => !$entity->isNew(),
    ];
    $form['family'] = [
      '#type' => 'textfield',
      '#title' => $this->t('CSS font-family name'),
      '#default_value' => $entity->getFamily(),
      '#required' => TRUE,
      '#description' => $this->t('The name used in CSS, for example Roboto or Merriweather Web.'),
    ];
    $form['stack'] = [
      '#type' => 'textfield',
      '#title' => $this->t('CSS stack'),
      '#default_value' => $entity->isNew() ? '' : $entity->getStack(),
      '#description' => $this->t('Full font-family list, including fallbacks. Leave empty to use the family name alone.'),
      '#maxlength' => 512,
    ];
    $form['source'] = [
      '#type' => 'select',
      '#title' => $this->t('Source'),
      '#options' => [
        'figma' => $this->t('Figma'),
        'theme' => $this->t('Theme'),
        'google' => $this->t('Google Fonts'),
        'custom' => $this->t('Custom'),
      ],
      '#default_value' => $entity->getSource() ?: 'custom',
    ];
    $form['google_family'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Google Fonts family'),
      '#default_value' => $entity->get('google_family'),
      '#description' => $this->t('Only needed when it differs from the CSS name (for example Merriweather vs Merriweather Web).'),
    ];
    $form['font_weights'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Weights'),
      '#default_value' => implode(', ', $entity->getFontWeights()),
      '#description' => $this->t('Comma-separated numeric weights, for example 400, 600, 700.'),
    ];
    $form['font_styles'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Styles'),
      '#options' => ['normal' => $this->t('Normal'), 'italic' => $this->t('Italic')],
      '#default_value' => $entity->getFontStyles(),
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
      '#description' => $this->t('Hidden fonts are not offered on style forms; their tokens still work.'),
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
    $weights = $this->parseWeights((string) $form_state->getValue('font_weights'));
    if (!$weights) {
      $form_state->setErrorByName('font_weights', $this->t('Enter at least one numeric weight, such as 400.'));
    }
    $google = trim((string) $form_state->getValue('google_family'));
    if ($google === '' && $form_state->getValue('source') === 'google') {
      $google = trim((string) $form_state->getValue('family'));
    }
    if ($google !== '' && !GoogleFonts::isValidFamily($google)) {
      $form_state->setErrorByName($form_state->getValue('google_family') !== '' ? 'google_family' : 'family', $this->t('A Google Fonts family name may use only letters, digits and single spaces, such as Roboto Mono.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state) {
    /** @var \Drupal\meck_typography\Entity\MeckFontInterface $entity */
    $entity = $this->entity;
    $entity->set('font_weights', $this->parseWeights((string) $form_state->getValue('font_weights')));
    $styles = array_values(array_filter((array) $form_state->getValue('font_styles')));
    $entity->set('font_styles', $styles ?: ['normal']);
    $status = $entity->save();
    \Drupal::service('meck_typography.typography')->invalidate();
    $this->messenger()->addStatus($status === SAVED_NEW
      ? $this->t('Added font %label.', ['%label' => $entity->label()])
      : $this->t('Saved font %label.', ['%label' => $entity->label()]));
    $form_state->setRedirect('meck_typography.overview');
    return $status;
  }

  /**
   * Parses "400, 600, 700" into unique integer weights.
   *
   * @return list<int>
   */
  protected function parseWeights(string $raw): array {
    $out = [];
    foreach (preg_split('/[,\s]+/', $raw) ?: [] as $bit) {
      if ($bit !== '' && ctype_digit($bit)) {
        $out[] = (int) $bit;
      }
    }
    $out = array_values(array_unique($out));
    sort($out);
    return $out;
  }

}
