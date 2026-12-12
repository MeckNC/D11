<?php

declare(strict_types=1);

namespace Drupal\meck_global_alerts\Form;

use Drupal\Core\Entity\ContentEntityForm;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_global_alerts\AlertData;
use Drupal\meck_global_alerts\Entity\GlobalAlert;

/**
 * Add or edit a global alert.
 */
class AlertForm extends ContentEntityForm {

  /**
   * {@inheritdoc}
   */
  public function form(array $form, FormStateInterface $form_state): array {
    $form = parent::form($form, $form_state);
    $alert = $this->entity;
    assert($alert instanceof GlobalAlert);
    if (isset($form['text']['widget'][0])) {
      // Bold, italic and links only.
      $form['text']['widget'][0]['#allowed_formats'] = ['meck_alert'];
      $form['text']['widget'][0]['#format'] = 'meck_alert';
    }
    [$style, $name] = AlertData::splitIcon($alert->icon());
    if (\Drupal::service('element_info')->getInfo('meck_fa_icon_picker')) {
      $form['icon_picker'] = [
        '#type' => 'meck_fa_icon_picker',
        '#title' => $this->t('Icon'),
        '#default_value' => ['icon' => $name, 'style' => $style],
        '#empty_option' => FALSE,
        '#description' => $this->t('Shown in the white square at the left. Each color starts with its usual icon.'),
        '#weight' => -4,
        '#tree' => TRUE,
      ];
    }
    $form['#entity_builders'][] = [static::class, 'buildIcon'];
    return $form;
  }

  /**
   * Entity builder: the picked icon, saved as "style:name".
   */
  public static function buildIcon(string $entity_type, EntityInterface $alert, array &$form, FormStateInterface $form_state): void {
    $picked = $form_state->getValue('icon_picker');
    if (is_array($picked) && ($picked['icon'] ?? '') !== '') {
      $alert->set('icon', AlertData::joinIcon((string) $picked['icon'], (string) ($picked['style'] ?? 'solid')));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): mixed {
    $entity = parent::validateForm($form, $form_state);
    $start = (int) ($entity->get('start')->value ?? 0);
    $end = (int) ($entity->get('end')->value ?? 0);
    if ($start && $end && $end <= $start) {
      $form_state->setErrorByName('end', $this->t('End must be after Start.'));
    }
    return $entity;
  }

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state): int {
    $result = parent::save($form, $form_state);
    $alert = $this->entity;
    assert($alert instanceof GlobalAlert);
    $showing = $alert->isShowing(\Drupal::time()->getCurrentTime());
    $this->messenger()->addStatus($showing
      ? (\Drupal::service('meck_global_alerts.data')->isSource()
        ? $this->t('Saved. %name is showing on every county site within about a minute.', ['%name' => $alert->label()])
        : $this->t('Saved. %name is showing on this site only.', ['%name' => $alert->label()]))
      : $this->t('Saved. %name is not showing (switched off or outside its times).', ['%name' => $alert->label()]));
    $form_state->setRedirectUrl($alert->toUrl('collection'));
    return $result;
  }

}
