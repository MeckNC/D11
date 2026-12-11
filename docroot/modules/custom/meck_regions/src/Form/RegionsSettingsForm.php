<?php

namespace Drupal\meck_regions\Form;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_regions\CountySource;
use Drupal\meck_regions\SiteDepartment;

/**
 * Configures the county origin and shared element inheritance.
 */
final class RegionsSettingsForm extends ConfigFormBase {

  public function getFormId(): string {
    return 'meck_regions_settings';
  }

  protected function getEditableConfigNames(): array {
    return [CountySource::CONFIG];
  }

  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->configFactory()->get(CountySource::CONFIG);
    $source = \Drupal::service('meck_regions.county_source');
    $origin = $source->source();
    $form['howto'] = $this->buildHowto();
    $departments = \Drupal::service('meck_regions.site_department');
    $options = [SiteDepartment::COUNTY => $this->t('Mecklenburg County (www)')];
    $terms = $departments->options();
    if ($terms) {
      $options[(string) $this->t('Departments')] = $terms;
    }
    $saved = $departments->value();
    $form['site_department'] = [
      '#type' => 'select',
      '#title' => $this->t('This site is'),
      '#options' => $options,
      '#empty_option' => $this->t('- Not set -'),
      '#empty_value' => '',
      '#default_value' => ($saved === SiteDepartment::COUNTY || isset($terms[$saved])) ? $saved : '',
      '#description' => $terms
        ? $this->t('Mecklenburg County makes this the www site that other sites inherit from. Choosing a department makes this a department site and puts that department’s name in the header. Departments come from the parent site’s Department list (this site’s own terms only when the parent cannot be reached).')
        : $this->t('No departments are available: the parent site’s Department list could not be read and this site has no Department terms.'),
    ];
    if ($saved !== '' && $saved !== SiteDepartment::COUNTY && !isset($terms[$saved])) {
      $form['site_department']['#description'] .= ' ' . $this->t('The saved department is no longer in the Department vocabulary. Choose it again.');
    }
    $form['site_role'] = [
      '#type' => 'item',
      '#title' => $this->t('Site role'),
      '#plain_text' => $source->role() === 'county' ? $this->t('www (county)') : $this->t('Department'),
      '#description' => $config->hasOverrides('site_role')
        ? $this->t('A settings.php override sets the role on this environment, so "This site is" does not change it here.')
        : $this->t('Follows "This site is". When that is not set, the site_county config split decides.'),
    ];
    $form['county_title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Header title'),
      '#description' => $this->t('Shown next to the county seal in the header of the parent site.'),
      '#default_value' => $departments->countyTitle(),
      '#maxlength' => 80,
      '#states' => [
        'visible' => [':input[name="site_department"]' => ['value' => SiteDepartment::COUNTY]],
      ],
    ];
    // 1.0.15 (Mike, Dec. 6, 2026): the breadcrumb's first crumb is the home
    // icon and this abbreviation, for example BOCC.
    $form['site_abbreviation'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Department abbreviation'),
      '#description' => $this->t('Shown after the home icon at the start of the breadcrumb, for example BOCC. Leave blank to use the initials of the department name.'),
      '#default_value' => (string) ($config->get('site_abbreviation') ?? ''),
      '#maxlength' => 16,
      '#size' => 16,
      '#states' => [
        'invisible' => [':input[name="site_department"]' => ['value' => SiteDepartment::COUNTY]],
      ],
    ];
    // 1.0.16 (Mike, Dec. 11, 2026): the breadcrumb can use the abbreviation
    // instead of the department name: "AFM", and "About AFM" for a page
    // titled "About Asset and Facility Management".
    $form['breadcrumb_abbreviation'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Use the abbreviation in the breadcrumb'),
      '#description' => $this->t('The first crumb shows the abbreviation instead of the department name, and the department name in other crumbs is shortened to it, for example "About Asset and Facility Management" shows as "About AFM". Page titles do not change.'),
      '#default_value' => (bool) $config->get('breadcrumb_abbreviation'),
      '#states' => [
        'invisible' => [':input[name="site_department"]' => ['value' => SiteDepartment::COUNTY]],
      ],
    ];
    $form['www_note'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['messages', 'messages--status']],
      '#states' => [
        'visible' => [':input[name="site_department"]' => ['value' => SiteDepartment::COUNTY]],
      ],
      'text' => ['#markup' => $this->t('This is the parent site. Other sites inherit from it, so the settings below do not apply here.')],
    ];
    $form['county_source'] = [
      '#type' => 'details',
      '#states' => [
        'disabled' => [':input[name="site_department"]' => ['value' => SiteDepartment::COUNTY]],
      ],
      '#title' => $this->t('Advanced: county source'),
      '#open' => FALSE,
      '#description' => $this->t('Where department sites read the shared header, menus, footer, Meck Colors, Typography, Tabs and section spacing. The default is right for each environment; change it only to test against another site.'),
    ];
    $form['county_source']['effective_county_source'] = [
      '#type' => 'item',
      '#title' => $this->t('Effective county source'),
      '#plain_text' => $origin['url'],
    ];
    $form['county_source']['source_override'] = [
      '#type' => 'item',
      '#title' => $this->t('Source override'),
      '#plain_text' => $origin['override'],
    ];
    $form['county_source']['county_base_url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('County source URL'),
      '#description' => $this->t('Leave empty to use the environment default (dev, staging, or www). A settings.php override, if set, takes precedence.'),
      '#default_value' => $this->config(CountySource::CONFIG)->get('county_base_url') ?? '',
    ];
    $form['menu_mode'] = [
      '#type' => 'radios',
      '#title' => $this->t('Main menu'),
      '#description' => $this->t("When Inherit from the county source is selected, the main menu and banner links come from the county source. If that source cannot be read, this site uses its own Main navigation and Banner links menus instead. Use this site's own menu uses those same two local menus; edit them at Structure > Menus > Main navigation and Structure > Menus > Banner links."),
      '#options' => [
        'inherit' => $this->t('Inherit from the county source'),
        'local' => $this->t("Use this site's own menu"),
      ],
      '#default_value' => $source->elementMode('menu'),
      '#states' => [
        'disabled' => [':input[name="site_department"]' => ['value' => SiteDepartment::COUNTY]],
      ],
    ];
    $elements = [
      'footer' => [
        $this->t('Footer'),
        $this->t("Use this site's own footer menu"),
        $this->t('The county footer menu falls back to the local footer menu when unavailable. Choosing the local footer skips the county About, Right, and Secondary footer regions.'),
      ],
      'social' => [
        $this->t('Social links'),
        $this->t("Use this site's own social links"),
        $this->t('The county social links fall back to this site’s Social links configuration when unavailable.'),
      ],
      'utility' => [
        $this->t('Utility links'),
        $this->t("Use this site's own utility links"),
        $this->t('Choosing local hides the shared county utility links.'),
      ],
    ];
    foreach ($elements as $element => [$title, $local_label, $description]) {
      $form[$element . '_mode'] = [
        '#type' => 'radios',
        '#title' => $title,
        '#description' => $description,
        '#options' => [
          'inherit' => $this->t('Inherit from the county source'),
          'local' => $local_label,
        ],
        '#default_value' => $source->elementMode($element),
        '#states' => [
          'disabled' => [':input[name="site_department"]' => ['value' => SiteDepartment::COUNTY]],
        ],
      ];
    }
    $form['#cache']['tags'] = Cache::mergeTags($form['#cache']['tags'] ?? [], [...CountySource::ROLE_TAGS, SiteDepartment::LIST_TAG]);
    return parent::buildForm($form, $form_state);
  }

  private function buildHowto(): array {
    $path = 'public://meck-regions/how-to';
    $panel = [
      '#type' => 'details',
      '#title' => $this->t('Watch how-to video'),
      '#open' => FALSE,
      '#weight' => -1000,
      '#attributes' => ['class' => ['meck-howto-tab']],
      '#attached' => ['library' => ['meck_colors/howto_tab', 'meck_component_base/howto']],
      '#cache' => ['max-age' => 0],
      'directions' => [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => $this->t("This page sets the county source for shared menus and whether this site inherits them. Choose Inherit from the county source to use the county main menu and banner links, or Use this site's own menu to use the menus at Structure > Menus > Main navigation and Structure > Menus > Banner links. Footer, social links, and utility links each have their own inheritance setting. A settings.php county source override, if set, takes precedence over the County source URL on this form."),
      ],
    ];
    if (!is_file($path . '.mp4')) {
      $panel['missing'] = [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => $this->t('The how-to video is not on this site yet. Once the file is at sites/default/files/meck-regions/how-to.mp4, it will play in this panel.'),
      ];
      return $panel;
    }

    $generator = \Drupal::service('file_url_generator');
    $url = static fn(string $uri): string => $generator->generateString($uri) . '?v=' . filemtime($uri);
    $video = $url($path . '.mp4');
    $paragraphs = [];
    if (is_file($path . '.txt')) {
      $text = trim((string) file_get_contents($path . '.txt'));
      $parts = preg_split('/\R\s*\R/', $text) ?: [];
      $paragraphs = array_values(array_filter(array_map('trim', $parts), 'strlen'));
    }
    $panel['player'] = [
      '#theme' => 'meck_howto_video',
      '#id' => Html::getUniqueId('meck-howto-meck_regions'),
      '#module' => 'meck_regions',
      '#component' => (string) $this->t('Regions settings'),
      '#video' => $video,
      '#captions' => is_file($path . '.vtt') ? $url($path . '.vtt') : NULL,
      '#transcript' => $paragraphs,
    ];
    $panel['window'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      'link' => [
        '#type' => 'html_tag',
        '#tag' => 'a',
        '#value' => $this->t('Open video in a new window'),
        '#attributes' => [
          'href' => $video,
          'target' => '_blank',
          'rel' => 'noopener',
        ],
      ],
    ];
    return $panel;
  }

  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);
    $value = (string) $form_state->getValue('county_base_url');
    if ($value !== '') {
      $origin = \Drupal::service('meck_regions.county_source')->validateOrigin($value);
      if ($origin === NULL) {
        $form_state->setErrorByName('county_base_url', $this->t('Enter an allowed county origin, including its scheme and optional port.'));
      }
      else {
        $form_state->setValue('county_base_url', $origin);
      }
    }
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    // Greyed-out fields are not posted; keep their saved values.
    $saved = $this->config(CountySource::CONFIG);
    foreach (['county_base_url', 'menu_mode', 'footer_mode', 'social_mode', 'utility_mode'] as $key) {
      $value = $form_state->getValue($key);
      if ($value === NULL || ($key !== 'county_base_url' && !in_array($value, ['inherit', 'local'], TRUE))) {
        $form_state->setValue($key, $saved->get($key) ?? ($key === 'county_base_url' ? '' : 'inherit'));
      }
    }
    $this->config(CountySource::CONFIG)
      ->set('site_department', (string) $form_state->getValue('site_department'))
      ->set('county_title', trim((string) $form_state->getValue('county_title')))
      ->set('site_abbreviation', trim((string) $form_state->getValue('site_abbreviation')))
      ->set('breadcrumb_abbreviation', (bool) $form_state->getValue('breadcrumb_abbreviation'))
      ->set('county_base_url', $form_state->getValue('county_base_url'))
      ->set('menu_mode', $form_state->getValue('menu_mode'))
      ->set('footer_mode', $form_state->getValue('footer_mode'))
      ->set('social_mode', $form_state->getValue('social_mode'))
      ->set('utility_mode', $form_state->getValue('utility_mode'))
      ->save();
    parent::submitForm($form, $form_state);
  }

}
