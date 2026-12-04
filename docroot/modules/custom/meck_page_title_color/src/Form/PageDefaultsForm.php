<?php

declare(strict_types=1);

namespace Drupal\meck_page_title_color\Form;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_page_title_color\FieldSetup;
use Drupal\meck_page_title_color\SiteDefaults;

/**
 * Appearance > Meck page defaults: the colors new pages and heroes start with.
 */
final class PageDefaultsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'meck_page_title_color_defaults';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return [SiteDefaults::CONFIG];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['intro'] = [
      '#markup' => '<p>' . $this->t('The colors new pages and new hero blocks start with on this site. Editors can still choose another color on each page or block. Pages already saved keep their color.') . '</p>',
    ];
    $refs = \Drupal::service('meck_page_title_color.colors')->allowedRefs();
    $form['title_color'] = [
      '#type' => 'meck_color_picker',
      '#title' => $this->t('Default page title color'),
      '#description' => $this->t('The title band color for new pages, services and historic properties, and for pages that have no color saved.'),
      '#refs' => $refs,
      '#shades' => FALSE,
      '#default_value' => SiteDefaults::titleColor(),
      '#required' => TRUE,
    ];

    if (\Drupal::moduleHandler()->moduleExists('meck_gradient_hero') && \Drupal::hasService('meck_colors.gradients')) {
      $gradients = \Drupal::service('meck_colors.gradients');
      $options = class_exists('Drupal\\meck_gradient_hero\\GradientHeroGradients')
        ? \Drupal\meck_gradient_hero\GradientHeroGradients::options(SiteDefaults::heroGradient())
        : [];
      $extra = [];
      foreach ($options as $gid => $label) {
        $extra[$gid] = [
          'label' => (string) $label,
          'hex' => (string) ($gradients->solid($gid) ?? '#213F7D'),
          'gradient' => (string) ($gradients->css($gid, 'left') ?? ''),
          'text' => '#FFFFFF',
        ];
      }
      if ($extra) {
        $form['hero_gradient'] = [
          '#type' => 'meck_color_picker',
          '#title' => $this->t('Default hero gradient'),
          '#description' => $this->t('The gradient new Gradient Hero blocks start with.'),
          '#groups' => [],
          '#extra' => $extra,
          '#extra_title' => $this->t('Gradients'),
          '#shades' => FALSE,
          '#default_value' => SiteDefaults::heroGradient(),
          '#required' => TRUE,
        ];
      }
    }
    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $config = $this->config(SiteDefaults::CONFIG)
      ->set('title_color', (string) $form_state->getValue('title_color'));
    if (isset($form['hero_gradient'])) {
      $config->set('hero_gradient', (string) $form_state->getValue('hero_gradient'));
    }
    $config->save();
    // Pages with no saved color render the new default.
    Cache::invalidateTags(['node_list', 'config:' . SiteDefaults::CONFIG]);
    parent::submitForm($form, $form_state);
  }

}
