<?php

declare(strict_types=1);

namespace Drupal\meck_colors\Form;

use Drupal\Component\Utility\Html;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_colors\SemanticRoles;

/**
 * Per-site overrides of single semantic roles (token layer 3).
 */
class SettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'meck_colors_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['meck_colors.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $palette = \Drupal::service('meck_colors.palette');
    $default = $palette->defaultGroupId();
    $group_map = $default ? $palette->builder()->semanticMap($default) : [];
    $overrides = (array) ($this->config('meck_colors.settings')->get('semantic_overrides') ?? []);
    $form['intro'] = [
      '#markup' => '<p>' . $this->t('This site uses the semantic map of its default group, @g. Fill in a role here only to change it on this site. Leave empty to use the group value.', ['@g' => $default ?? '-']) . '</p>',
    ];
    $form['overrides'] = [
      '#type' => 'table',
      '#header' => [$this->t('Role'), $this->t('Token'), $this->t('Group value'), $this->t('Site override')],
      '#tree' => TRUE,
    ];
    foreach (SemanticRoles::ROLES as $role => [$label]) {
      $form['overrides'][$role] = [
        'role' => ['#markup' => Html::escape($label)],
        'token' => ['#markup' => '<code>' . SemanticRoles::token($role) . '</code>'],
        'group' => ['#markup' => isset($group_map[$role]) ? '<code>' . Html::escape($group_map[$role]['ref']) . '</code> ' . $group_map[$role]['hex'] : '-'],
        'ref' => [
          '#type' => 'textfield',
          '#title' => $this->t('Site override for @role', ['@role' => $label]),
          '#title_display' => 'invisible',
          '#default_value' => $overrides[$role] ?? '',
          '#size' => 26,
          '#maxlength' => 64,
          '#placeholder' => $group_map[$role]['ref'] ?? '',
        ],
      ];
    }
    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    parent::validateForm($form, $form_state);
    $palette = \Drupal::service('meck_colors.palette');
    $default = $palette->defaultGroupId();
    if (!$default) {
      return;
    }
    $errors = $palette->builder()->semanticErrors($default, $this->values($form_state));
    foreach ($errors as $role => $message) {
      if (isset($this->values($form_state)[$role])) {
        $form_state->setErrorByName('overrides][' . $role . '][ref', $this->t('@role: @msg', ['@role' => $role, '@msg' => $message]));
      }
    }
  }

  /**
   * Non-empty overrides.
   */
  protected function values(FormStateInterface $form_state): array {
    $out = [];
    foreach ((array) $form_state->getValue('overrides', []) as $role => $row) {
      $ref = trim((string) ($row['ref'] ?? ''));
      if ($ref !== '' && isset(SemanticRoles::ROLES[$role])) {
        $out[$role] = $ref;
      }
    }
    return $out;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $this->config('meck_colors.settings')->set('semantic_overrides', $this->values($form_state))->save();
    parent::submitForm($form, $form_state);
  }

}
