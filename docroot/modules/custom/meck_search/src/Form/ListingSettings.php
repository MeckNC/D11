<?php

namespace Drupal\meck_search\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Class ListingSettings.
 */
class ListingSettings extends ConfigFormBase {

  /**
   * Drupal\Core\Entity\EntityTypeManagerInterface definition.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $instance = parent::create($container);
    $instance->entityTypeManager = $container->get('entity_type.manager');

    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return [
      'meck_search.listing_settings',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'listing_settings';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('meck_search.listing_settings');

    /** @var \Drupal\views\ViewEntityInterface[] $allViews */
    $allViews = $this->entityTypeManager->getStorage('view')->loadMultiple();

    $views = [];
    foreach ($allViews as $view) {
      if (isset($view->getDisplay('default')['display_options']['arguments']['meck_site_hash'])) {
        $views[$view->id()] = $view;
      }
    }

    $form['views'] = [
      '#type' => 'vertical_tabs',
      '#title' => 'Listings that show content from the solr index',
      '#description' => 'Only views that use the \'Meck site hash\' contextual filter will appear as a tab above',
      '#tree' => TRUE,
    ];

    $sites = [];
    if (function_exists('gardens_site_data_load_file')) {
      $sitesData = gardens_site_data_load_file();

      foreach ($sitesData['sites'] as $site => $data) {
        $sites[$data['conf']['acsf_site_id']] = $site;
      }
    }

    asort($sites);

    $checkboxes = [
      '#type' => 'checkboxes',
      '#multiple' => TRUE,
      '#title' => $this->t('Include content from'),
    ];

    asort($views);
    foreach ($views as $view) {
      $form['views'][$view->id()] = [
        '#type' => 'details',
        '#title' => $view->label(),
        '#group' => 'views',
      ];

      if (!$sites) {
        $sites = isset($config->get('views')[$view->id()]['include']) ? array_keys($config->get('views')[$view->id()]['include']) : [];
      }

      $form['views'][$view->id()]['title'] = [
        '#markup' => '<h3>' . $view->label() . '</h3>',
      ];

      $form['views'][$view->id()]['description'] = [
        '#markup' => '<p>Content from the sites enabled below will display in the results for this view, content from the current site is always included. If no sites are enabled only content from this site will display</p>',
      ];

      $form['views'][$view->id()]['all_sites'] = [
        '#type' => 'checkbox',
        '#title' => t('Include content from all sites'),
        '#default_value' => $config->get('views')[$view->id()]['all_sites'] ?? FALSE,
      ];

      $form['views'][$view->id()]['include'] = $checkboxes;
      $form['views'][$view->id()]['include']['#group'] = $view->id();
      $form['views'][$view->id()]['include']['#options'] = $sites;
      $form['views'][$view->id()]['include']['#default_value'] = $config->get('views')[$view->id()]['include'] ?? [];
      $form['views'][$view->id()]['include']['#states'] = [
        'visible' => [
          ':input[name="views[' . $view->id() .'][all_sites]"]' => ['checked' => FALSE],
        ],
      ];
    }

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    parent::submitForm($form, $form_state);

    $this->config('meck_search.listing_settings')
      ->set('views', $form_state->getValue('views'))
      ->save();
  }

}
