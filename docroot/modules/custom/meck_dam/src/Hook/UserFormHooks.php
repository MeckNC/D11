<?php

declare(strict_types=1);

namespace Drupal\meck_dam\Hook;

use Drupal\acquia_dam\AcquiadamAuthService;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;

/**
 * Acquia DAM connection on the Edit account form.
 *
 * Acquia DAM keeps the per-user connection on its own "Acquia DAM" tab
 * (/user/{user}/acquia-dam), which Gin tucks away. This shows the same
 * status and the same Authorize / Log out links on Edit account, for the
 * person's own account only (a connection is personal).
 */
final class UserFormHooks {

  use StringTranslationTrait;

  public function __construct(
    private readonly AcquiadamAuthService $auth,
    private readonly AccountInterface $currentUser,
  ) {}

  /**
   * Implements hook_form_FORM_ID_alter() for user_form.
   */
  #[Hook('form_user_form_alter')]
  public function userFormAlter(array &$form, FormStateInterface $form_state): void {
    $account = $form_state->getFormObject()->getEntity();
    if ($account->isNew() || (int) $account->id() !== (int) $this->currentUser->id()) {
      return;
    }
    $admin = $this->currentUser->hasPermission('administer acquia_dam');
    if (!$admin && !$this->currentUser->hasPermission('authorize with acquia dam')) {
      return;
    }
    $form['meck_dam'] = $this->build((int) $account->id(), $admin);
  }

  /**
   * The Acquia DAM section for one account.
   */
  public function build(int $uid, bool $admin): array {
    $element = [
      '#type' => 'details',
      '#title' => $this->t('Acquia DAM'),
      '#open' => TRUE,
      '#weight' => 5,
      '#attributes' => ['class' => ['meck-dam-account']],
      '#cache' => ['contexts' => ['user'], 'max-age' => 0],
    ];
    $config_link = $admin ? [
      '#type' => 'link',
      '#title' => $this->t('Acquia DAM configuration'),
      '#url' => Url::fromRoute('acquia_dam.config'),
      '#attributes' => ['class' => ['button']],
    ] : [];

    if (!$this->auth->getDomain()) {
      $element['status'] = $this->status($this->t('Acquia DAM is not set up on this site yet.'), FALSE);
      $element['link'] = $config_link;
      return $element;
    }
    if (!$this->auth->isSiteAuthenticated()) {
      $element['status'] = $this->status($this->t('This site is not connected to Acquia DAM, so accounts cannot connect yet.'), FALSE);
      $element['link'] = $config_link;
      return $element;
    }

    // Single site authentication covers this account (own account only, so
    // the current user's roles are this account's roles).
    if ($this->auth->canUseSingleSiteAuth() && !$this->auth->isAuthenticated($uid)) {
      $element['status'] = $this->status($this->t('<strong>Connected through the site.</strong> Your role uses the site\'s Acquia DAM connection, so there is nothing to authorize.'), TRUE);
      $element['link'] = $config_link;
      return $element;
    }
    if ($this->auth->isAuthenticated($uid)) {
      $element['status'] = $this->status($this->t('<strong>Connected.</strong> Your account can browse and add Acquia DAM assets.'), TRUE);
      $element['link'] = [
        '#type' => 'link',
        '#title' => $this->t('Log out of Acquia DAM'),
        '#url' => Url::fromRoute('acquia_dam.logout'),
        '#attributes' => ['class' => ['button']],
      ];
      $element['help'] = $this->help($this->t('Log out to disconnect, or to reconnect as a different Acquia DAM user: log out, then Authorize again.'));
      return $element;
    }

    // As Acquia DAM's own tab builds it (AuthenticationPage::authPage()).
    $return = Url::fromRoute('acquia_dam.user_auth')->setAbsolute()->toString() . '?uid=' . $uid;
    $auth_url = $this->auth->generateAuthUrl($return);
    $element['status'] = $this->status($this->t('<strong>Not connected.</strong> Connect your account to browse and add Acquia DAM assets.'), FALSE);
    if ($auth_url !== '') {
      $element['link'] = [
        '#type' => 'link',
        '#title' => $this->t('Authorize with Acquia DAM'),
        '#url' => Url::fromUri($auth_url),
        '#attributes' => ['class' => ['button', 'button--primary']],
      ];
      $element['help'] = $this->help($this->t('Opens Acquia DAM to sign in, then brings you back to your Acquia DAM tab. Save any changes on this page first.'));
    }
    return $element;
  }

  /**
   * A status line.
   */
  private function status($text, bool $ok): array {
    return [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#value' => $text,
      '#attributes' => ['class' => ['meck-dam-account__status', $ok ? 'meck-dam-account__status--ok' : 'meck-dam-account__status--off']],
    ];
  }

  /**
   * A help line under the link.
   */
  private function help($text): array {
    return [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#value' => $text,
      '#attributes' => ['class' => ['description']],
      '#weight' => 10,
    ];
  }

}
