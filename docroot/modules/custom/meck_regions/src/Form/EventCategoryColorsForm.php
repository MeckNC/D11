<?php

namespace Drupal\meck_regions\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_regions\CountySite;
use Drupal\meck_regions\EventCategoryColors;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Assigns Meck palette colors to existing Event categories on the county site.
 */
final class EventCategoryColorsForm extends ConfigFormBase {

  public function getFormId(): string {
    return 'meck_regions_event_category_colors';
  }

  protected function getEditableConfigNames(): array {
    return [EventCategoryColors::CONFIG];
  }

  public function buildForm(array $form, FormStateInterface $form_state): array {
    $colors = $this->config(EventCategoryColors::CONFIG)->get('colors') ?? [];
    $form['colors'] = ['#tree' => TRUE];
    foreach (EventCategoryColors::terms() as $term) {
      $uuid = $term->uuid();
      $form['colors'][$uuid] = [
        '#type' => 'meck_color_picker',
        '#title' => $term->label(),
        '#default_value' => $colors[$uuid] ?? '',
        '#empty_option' => $this->t('Use neutral color'),
      ];
    }
    if (count($form['colors']) === 1) {
      $form['empty'] = ['#markup' => $this->t('There are no Event categories to configure.')];
      return $form;
    }
    return parent::buildForm($form, $form_state);
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    if (!CountySite::isCounty()) {
      throw new AccessDeniedHttpException();
    }
    $colors = [];
    foreach (EventCategoryColors::terms() as $term) {
      $uuid = $term->uuid();
      if ($ref = $form_state->getValue(['colors', $uuid])) {
        $colors[$uuid] = $ref;
      }
    }
    $this->config(EventCategoryColors::CONFIG)->set('colors', $colors)->save();
    parent::submitForm($form, $form_state);
  }

}
