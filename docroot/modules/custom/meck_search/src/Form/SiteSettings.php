<?php

namespace Drupal\meck_search\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_search\SiteScope;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Class SiteSettings.
 */
class SiteSettings extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $instance = parent::create($container);
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return [
      'meck_search.site_settings',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'search_config';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('meck_search.site_settings');

    $form['enable_indexing'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable indexing'),
      '#description' => $this->t('When this is enabled content from this site will be indexed into the shared Mecklenburg County solr index.'),
      '#default_value' => $config->get('enable_indexing'),
    ];

    // The D10 "Site name" is not used in D11; listings tell sites apart by
    // the name in the index. Show that; keep the old value as it was.
    $own = SiteScope::own();
    $form['index_name'] = [
      '#type' => 'item',
      '#title' => $this->t('Name in the search index'),
      '#markup' => $own !== '' ? '<code>' . $own . '</code>' : $this->t('Unknown'),
      '#description' => $this->t('Listings on other sites choose this site by this name (Listing settings). It comes from the site\'s address. The site\'s display name is in Basic site settings.'),
    ];
    $form['site_name'] = [
      '#type' => 'value',
      '#value' => $config->get('site_name'),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    parent::submitForm($form, $form_state);

    $this->config('meck_search.site_settings')
      ->set('enable_indexing', $form_state->getValue('enable_indexing'))
      ->set('site_name', $form_state->getValue('site_name'))
      ->save();
  }

}
