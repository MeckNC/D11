<?php

declare(strict_types=1);

namespace Drupal\acquia_dam\Hook;

use Drupal\acquia_dam\AcquiadamAuthService;
use Drupal\acquia_dam\Client\AcquiaDamClientFactory;
use Drupal\acquia_dam\Cron\Cron;
use Drupal\acquia_dam\FormatAllowedHtmlModifier;
use Drupal\acquia_dam\Plugin\media\Source\Asset;
use Drupal\ckeditor5\Plugin\CKEditor5PluginDefinition;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\DependencyInjection\ClassResolverInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\filter\FilterFormatInterface;
use Drupal\media\Entity\MediaType;
use Drupal\media\MediaTypeInterface;

/**
 * System-level hook implementations for the Acquia DAM module.
 */
class AcquiaDamSystemHooks {

  use StringTranslationTrait;

  /**
   * Constructs an AcquiaDamSystemHooks object.
   *
   * @param \Drupal\acquia_dam\Cron\Cron $cronService
   *   The Acquia DAM cron service.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory.
   * @param \Drupal\Core\DependencyInjection\ClassResolverInterface $classResolver
   *   The class resolver.
   * @param \Drupal\acquia_dam\AcquiadamAuthService $authService
   *   The authentication service.
   * @param \Drupal\acquia_dam\Client\AcquiaDamClientFactory $damClientFactory
   *   The DAM client factory.
   */
  public function __construct(
    private readonly Cron $cronService,
    private readonly ConfigFactoryInterface $configFactory,
    private readonly ClassResolverInterface $classResolver,
    private readonly AcquiadamAuthService $authService,
    private readonly AcquiaDamClientFactory $damClientFactory,
  ) {}

  /**
   * Implement hook_requirements()
   */
  #[Hook('runtime_requirements')]
  public function requirements(): array {
    $requirements = [
      'acquia_dam' => [
        'title' => $this->t('Acquia DAM'),
        'value' => $this->t('Checking...'),
        'description' => $this->t('Acquia DAM integration status and configuration details.'),
        'severity' => REQUIREMENT_INFO,
      ],
    ];

    // Check if the site has been authenticated to the DAM.
    $has_dam_token = $this->authService->isSiteAuthenticated();

    // Get the authenticated DAM user information.
    $dam_user = NULL;
    if ($has_dam_token) {
      try {
        $dam_user = $this->damClientFactory->getSiteClient()->getUser();
      }
      catch (\Exception $e) {
        // Silently handle any exceptions when retrieving user info.
      }
    }

    if (!$has_dam_token) {
      $requirements['acquia_dam']['value'] = $this->t('Not configured');
      $requirements['acquia_dam']['description'] = $this->t('No DAM authentication available. <a href=":configuration_path">Connect this site</a>.',
        [':configuration_path' => Url::fromRoute('acquia_dam.config')->toString()]);
      $requirements['acquia_dam']['severity'] = REQUIREMENT_WARNING;
    }
    elseif ($dam_user) {
      $requirements['acquia_dam']['value'] = $this->t('Connected');
      $requirements['acquia_dam']['description'] = $this->t('Site is successfully authenticated as DAM user: %user.', ['%user' => $dam_user]);
      $requirements['acquia_dam']['severity'] = REQUIREMENT_OK;
    }
    else {
      $requirements['acquia_dam']['value'] = $this->t('Authentication failed');
      $requirements['acquia_dam']['description'] = $this->t('DAM authentication is configured, but authentication failed. Visit the <a href=":configuration_path">Acquia DAM configuration</a> to re-connect this site.',
        [':configuration_path' => Url::fromRoute('acquia_dam.config')->toString()]);
      $requirements['acquia_dam']['severity'] = REQUIREMENT_ERROR;
    }

    return $requirements;
  }

  /**
   * Implements hook_cron().
   *
   * Refresh acquia_dam versions.
   */
  #[Hook('cron')]
  public function refreshAssets(): void {
    // Execute cron only if DAM is authenticated.
    if ($this->authService->isSiteAuthenticated()) {
      $this->cronService->run();
    }
  }

  /**
   * Implements hook_menu_links_discovered_alter().
   */
  #[Hook('menu_links_discovered_alter')]
  public function menuLinksDiscoveredAlter(array &$links): void {
    if (isset($links['media_acquiadam.config'])) {
      $links['media_acquiadam.config']['title'] = $this->t('Acquia DAM Entity Browser');
      $links['media_acquiadam.config']['description'] = $this->t('Configure Acquia DAM for the Entity Browser module.');
      $links['media_acquiadam.config']['weight'] = 0;
      $links['acquia_dam.config']['weight'] = -1;
    }
  }

  /**
   * Implements hook_library_info_alter().
   */
  #[Hook('library_info_alter')]
  public function libraryInfoAlter(array &$libraries, string $extension): void {
    if ($extension === 'acquia_dam') {
      $admin_theme = $this->configFactory->get('system.theme')->get('admin');
      if ($admin_theme === 'acquia_claro') {
        $libraries['media_library.style']['css']['theme']['css/media-library-acquia-claro.css'] = [];
      }
      elseif ($admin_theme === 'gin') {
        $libraries['media_library.style']['css']['theme']['css/media-library-gin.css'] = [];
      }
    }
  }

  /**
   * Implements hook_filter_info_alter().
   */
  #[Hook('filter_info_alter')]
  public function filterInfoAlter(array &$info): void {
    if (isset($info['media_embed'])) {
      $info['media_embed']['class'] = '\Drupal\acquia_dam\Plugin\Filter\DamMediaEmbed';
    }
  }

  /**
   * Implements hook_editor_js_settings_alter().
   */
  #[Hook('editor_js_settings_alter')]
  public function editorJsSettingsAlter(array &$settings): void {
    // CKEditor always sorts plugins and does not have a mechanism for altering
    // dependencies. This makes it impossible for our `mediarevisions` plugin
    // to add its hooks before `drupalmedia` is loaded.
    if (isset($settings['editor']['formats']) && !is_array($settings['editor']['formats'])) {
      return;
    }
    foreach ($settings['editor']['formats'] as $editor => $setting) {
      if (!is_array($setting) || !isset($setting['editor'])) {
        continue;
      }
      if (!isset($setting['editorSettings']) || !is_array($setting['editorSettings'])) {
        continue;
      }
      $editor_settings = $setting['editorSettings'];
      // Remove asset media types from the viewMode dropdown.
      // @note the button isn't completely hidden
      // @see https://www.drupal.org/project/drupal/issues/3300568
      $media_types = MediaType::loadMultiple();
      $asset_media_types = array_filter($media_types, static function (MediaTypeInterface $media_type) {
        return $media_type->getSource() instanceof Asset;
      });
      if (!isset($editor_settings['config']['drupalElementStyles']['viewMode']) || !is_array($editor_settings['config']['drupalElementStyles']['viewMode'])) {
        continue;
      }
      $view_mode_items = $editor_settings['config']['drupalElementStyles']['viewMode'];
      foreach ($view_mode_items as $key => $view_mode_item) {
        $view_mode_items[$key]['modelAttributes']['drupalMediaType'] = array_values(array_diff(
          $view_mode_item['modelAttributes']['drupalMediaType'],
          array_keys($asset_media_types)
        ));
      }
      $settings['editor']['formats'][$editor]['editorSettings']['config']['drupalElementStyles']['viewMode'] = $view_mode_items;
    }
  }

  /**
   * Implements hook_field_formatter_info_alter().
   */
  #[Hook('field_formatter_info_alter')]
  public function fieldFormatterInfoAlter(array &$formatters): void {
    // Alter definition of media_thumbnail formatter and
    // use the one provided by this module.
    if (isset($formatters['media_thumbnail'])) {
      $formatters['media_thumbnail']['class'] = 'Drupal\acquia_dam\Plugin\Field\FieldFormatter\AcquiaDamMediaThumbnailFormatter';
    }
  }

  /**
   * Implements hook_ckeditor5_plugin_info_alter().
   *
   * This alteration ensures that the media library widget modal is styled
   * correctly by adding a custom dialog class. For more information,
   *
   * @see https://www.drupal.org/project/drupal/issues/3474018
   *
   * @todo Once https://www.drupal.org/project/drupal/issues/3474018 is fixed,
   *   remove this hook.
   */
  #[Hook('ckeditor5_plugin_info_alter')]
  public function ckeditor5PluginInfoAlter(array &$plugin_definitions): void {
    $media_library__plugin_definition = $plugin_definitions['media_library_mediaLibrary']->toArray();
    $media_library__plugin_definition['ckeditor5']['config']['drupalMedia']['dialogSettings']['dialogClass'] = 'media-library-widget-modal';
    $plugin_definitions['media_library_mediaLibrary'] = new CKEditor5PluginDefinition($media_library__plugin_definition);
  }

  /**
   * Implements hook_ENTITY_TYPE_presave() for filter_format entities.
   *
   * Ensures `data-embed-code-id` is present for filter_html and drupal-media.
   *
   * We use hook_presave due to ConfigEntityBase::preSave crashing on re-save
   * during the hook_insert hook.
   */
  #[Hook('filter_format_presave')]
  public function filterFormatPresave(FilterFormatInterface $filter_format): void {
    $this->classResolver
      ->getInstanceFromDefinition(FormatAllowedHtmlModifier::class)
      ->process($filter_format);
  }

}
