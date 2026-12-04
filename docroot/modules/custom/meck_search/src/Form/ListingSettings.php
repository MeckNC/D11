<?php

namespace Drupal\meck_search\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_search\SiteScope;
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
      if (isset($view->getDisplay('default')['display_options']['arguments']['meck_site_hash']) && !in_array($view->id(), SiteScope::RETIRED, TRUE)) {
        $views[$view->id()] = $view;
      }
    }

    $form['views'] = [
      '#type' => 'vertical_tabs',
      '#title' => $this->t('Which county sites each listing shows'),
      '#tree' => TRUE,
    ];

    // The sites in the search index (Site Factory's site list is gone on
    // MEO), plus any name already saved here.
    $own = SiteScope::own();
    $counts = SiteScope::indexSites();
    $saved = [];
    foreach ((array) $config->get('views') as $id => $settings) {
      $saved = array_merge($saved, SiteScope::includeList($settings['include'] ?? []));
    }
    $sites = [];
    foreach (array_unique(array_merge(array_keys($counts), $saved)) as $name) {
      $sites[$name] = isset($counts[$name])
        ? $this->t('@name (@n items)', ['@name' => $name, '@n' => $counts[$name]])
        : $this->t('@name (not in the index now)', ['@name' => $name]);
    }
    // This site is always searched: listed, ticked and locked.
    if ($own !== '') {
      $sites[$own] = $this->t('@name (this site, always included)', ['@name' => $own]);
    }
    ksort($sites);

    $form['own'] = [
      '#type' => 'item',
      '#title' => $this->t('This site in the search index'),
      '#markup' => $own !== '' ? '<code>' . $own . '</code>' : $this->t('Unknown'),
      '#description' => $this->t("This site's own content is always included."),
      '#weight' => -10,
    ];
    if (!$counts) {
      $form['no_index'] = [
        '#type' => 'item',
        '#markup' => '<p>' . $this->t('The search index could not be read, so only sites already saved are listed.') . '</p>',
        '#weight' => -9,
      ];
    }

    ksort($views);
    foreach ($views as $view) {
      $id = $view->id();
      $settings = $config->get('views')[$id] ?? [];
      $form['views'][$id] = [
        '#type' => 'details',
        '#title' => $view->label(),
        '#group' => 'views',
      ];
      $form['views'][$id]['description'] = [
        '#markup' => '<p>' . $this->t('This listing shows content from the sites ticked below. This site is always included (ticked and greyed out).') . '</p>',
      ];
      $form['views'][$id]['all_sites'] = [
        '#type' => 'checkbox',
        '#title' => $this->t('Include content from all sites'),
        '#default_value' => !empty($settings['all_sites']),
      ];
      $form['views'][$id]['include'] = [
        '#type' => 'checkboxes',
        '#title' => $this->t('Include content from'),
        '#options' => $sites,
        '#default_value' => array_values(array_unique(array_merge(SiteScope::includeList($settings['include'] ?? []), $own !== '' ? [$own] : []))),
        '#states' => [
          'visible' => [
            ':input[name="views[' . $id . '][all_sites]"]' => ['checked' => FALSE],
          ],
        ],
      ];
      if ($own !== '') {
        // Ticked and greyed out, so it can't be unticked.
        $form['views'][$id]['include'][$own] = ['#disabled' => TRUE];
      }
    }

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    parent::submitForm($form, $form_state);

    $views = [];
    foreach ((array) $form_state->getValue('views') as $id => $settings) {
      if (!is_array($settings) || !isset($settings['all_sites'])) {
        // The vertical tabs' active tab value.
        continue;
      }
      $views[$id] = [
        'all_sites' => (int) !empty($settings['all_sites']),
        // This site is always included, so it is not saved in the list.
        'include' => array_values(array_diff(SiteScope::includeList(array_filter((array) ($settings['include'] ?? []))), [SiteScope::own()])),
      ];
    }
    $this->config('meck_search.listing_settings')->set('views', $views)->save();
    // Listings cache their results; show the new sites straight away.
    \Drupal\Core\Cache\Cache::invalidateTags(['config:meck_search.listing_settings', 'search_api_list:content']);
  }

}
