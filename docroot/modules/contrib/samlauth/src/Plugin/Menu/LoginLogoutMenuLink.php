<?php

namespace Drupal\samlauth\Plugin\Menu;

use Drupal\Core\Menu\StaticMenuLinkOverridesInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\user\Plugin\Menu\LoginLogoutMenuLink as DrupalLoginLogoutMenuLink;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * A menu link that shows "Log in" or "Log out" as appropriate.
 */
class LoginLogoutMenuLink extends DrupalLoginLogoutMenuLink {

  /**
   * A configuration object containing samlauth settings.
   *
   * @var \Drupal\Core\Config\ImmutableConfig
   */
  protected $config;

  /**
   * Constructs a new LoginLogoutMenuLink.
   *
   * @param array $configuration
   *   A configuration array containing information about the plugin instance.
   * @param string $plugin_id
   *   The plugin_id for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param \Drupal\Core\Menu\StaticMenuLinkOverridesInterface $static_override
   *   The static override storage.
   * @param \Drupal\Core\Session\AccountInterface $current_user
   *   The current user.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, StaticMenuLinkOverridesInterface $static_override, AccountInterface $current_user, ConfigFactoryInterface $config_factory) {
    parent::__construct($configuration, $plugin_id, $plugin_definition, $static_override, $current_user);

    $this->config = $config_factory->get('samlauth.authentication');
  }

  /**
   * {@inheritdoc}
   *
   * @return static
   *   A new instance. (Remove this and add return type in v4.)
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('menu_link.static.overrides'),
      $container->get('current_user'),
      $container->get('config.factory')
    );
  }

  /**
   * {@inheritdoc}
   *
   * @return string
   *   The link title. (Remove this and add return type in v4.)
   */
  public function getTitle() {
    if ($this->currentUser->isAuthenticated()) {
      $setting = 'logout_menu_item_title';
    }
    else {
      $setting = 'login_menu_item_title';
    }
    $title = $this->config->get($setting);

    return $title ?: parent::getTitle();
  }

  /**
   * {@inheritdoc}
   *
   * @return string
   *   The route name. (Remove this and add return type in v4.)
   */
  public function getRouteName() {
    if ($this->currentUser->isAuthenticated()) {
      return 'samlauth.saml_controller_logout';
    }
    else {
      return 'samlauth.saml_controller_login';
    }
  }

  /**
   * Needed by samlauth_uninstall().
   */
  public function isDeletable(): bool {
    // This is needed for removing our row from the menu_tree table (by
    // MenuLinkManager::removeDefinition()), because that isn't done
    // automatically IF the link was ever re-saved by MenuTreeStorage::save(),
    // e.g. after it was enabled in the menu UI.
    // @todo remove this + code in LoginLogoutMenuLink when the minimum
    //   supported Core version has https://drupal.org/i/3324291 fixed.
    return TRUE;
  }

  /**
   * Do nothing. Method override needed because isDeletable() returns TRUE.
   */
  public function deleteLink(): void {
  }

}
