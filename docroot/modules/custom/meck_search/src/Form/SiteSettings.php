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

    // The D10 "Site name" was not used in D11 and is removed (update 10102);
    // listings tell sites apart by the name in the index.
    $own = SiteScope::own();
    $form['index_name'] = [
      '#type' => 'item',
      '#title' => $this->t('Name in the search index'),
      '#markup' => $own !== '' ? '<code>' . $own . '</code>' : $this->t('Unknown'),
      '#description' => $this->t('Listings on other sites choose this site by this name (Listing settings). It comes from the site\'s address. The site\'s display name is in Basic site settings.'),
    ];

    // 1.8.9 (Mike, Dec. 8, 2026): the search results page's title band,
    // as on other pages: its color and the description under the title.
    $form['results_page'] = [
      '#type' => 'details',
      '#title' => $this->t('Search results page'),
      '#open' => TRUE,
    ];
    $picker = \Drupal::service('element_info')->getInfo('meck_color_picker');
    if ($picker && \Drupal::hasService('meck_page_title_color.colors')) {
      $form['results_page']['results_title_color'] = [
        '#type' => 'meck_color_picker',
        '#title' => $this->t('Title band color'),
        '#description' => $this->t("The band behind the search page's title, breadcrumb and description. Leave it empty to use the site's default page title color."),
        '#refs' => \Drupal::service('meck_page_title_color.colors')->allowedRefs(),
        '#shades' => FALSE,
        '#default_value' => (string) $config->get('results_title_color'),
      ];
    }
    else {
      // Keep the saved color when the Meck color picker is unavailable.
      $form['results_page']['results_title_color'] = [
        '#type' => 'value',
        '#value' => (string) $config->get('results_title_color'),
      ];
    }
    $description = $config->get('results_description');
    $form['results_page']['results_description'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Description'),
      '#description' => $this->t('One or two plain sentences under the title. Leave it empty for no description.'),
      '#rows' => 2,
      '#maxlength' => 300,
      '#default_value' => $description === NULL ? $this->t('Find pages, services, news and documents on this site.') : (string) $description,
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
      ->set('results_title_color', trim((string) $form_state->getValue('results_title_color')))
      ->set('results_description', trim(strip_tags((string) $form_state->getValue('results_description'))))
      ->save();
  }

}
