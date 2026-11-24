<?php

declare(strict_types=1);

namespace Drupal\navigation_plus\Controller;

use Drupal\user\Entity\User;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Controller\ControllerBase;
use Drupal\navigation_plus\EditorSettings;
use Drupal\navigation_plus\ToolPluginManager;
use Drupal\navigation_plus\Ajax\EditModeMessageCommand;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Settings sidebar end points.
 */
final class Settings extends ControllerBase {

  use StringTranslationTrait;

  public function __construct(
    protected ToolPluginManager $toolManager,
    protected EditorSettings $editorSettings,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('plugin.manager.tools'),
      $container->get('navigation_plus.editor_settings'),
    );
  }

  /**
   * Saves a namespaced editor preference for the current user.
   *
   * Generic endpoint for server-readable editor preferences; callers reach it
   * through the Drupal.NavigationPlus.saveSetting() JS helper.
   */
  public function saveSetting(string $namespace, string $key, string $value): AjaxResponse {
    $this->editorSettings->set($namespace, $key, $value);

    $response = new AjaxResponse();
    $response->addCommand(new EditModeMessageCommand(
      (string) $this->t('Set @key to @value.', ['@key' => $key, '@value' => $value]),
      'status',
      NULL,
      1250,
    ));
    return $response;
  }

  /**
   * Save hotkey.
   */
  public function saveHotkey(string $tool_id, string $hotkey) {
    if (!preg_match('/^[a-z0-9]+$/', $hotkey)) {
      throw new BadRequestHttpException('Invalid hotkey.');
    }

    $is_show_all = $tool_id === 'show_all';
    if (!$is_show_all && !$this->toolManager->hasDefinition($tool_id)) {
      throw new NotFoundHttpException();
    }

    $account = $this->currentUser();
    if ($account->isAuthenticated()) {
      $user = User::load($account->id());
      $settings = $user->navigation_plus_settings->getValue();
      $settings[0]['hotkeys'][$tool_id] = $hotkey;
      $user->set('navigation_plus_settings', $settings[0]);

      navigation_plus_save_outside_workspace($user);
    }

    $label = $is_show_all
      ? $this->t('Show All')
      : $this->toolManager->createInstance($tool_id)->label();

    $response = new AjaxResponse();
    $this->messenger()->addStatus($this->t('Set the %tool hotkey to %hotkey.', [
      '%tool' => $label,
      '%hotkey' => strtoupper($hotkey),
    ]));
    return $response;
  }

  /**
   * Remove media file association.
   */
  public function removeMediaFileAssociation(string $file_extension)  {
    $account = $this->currentUser();
    if ($account->isAuthenticated()) {
      $user = User::load($account->id());
      $settings = $user->navigation_plus_settings->getValue();

      $save = FALSE;
      if (!empty($settings[0]['file_associations'][strtolower($file_extension)])) {
        unset($settings[0]['file_associations'][strtolower($file_extension)]);
        $save = TRUE;
      }
      if (!empty($settings[0]['file_associations'][strtoupper($file_extension)])) {
        unset($settings[0]['file_associations'][strtoupper($file_extension)]);
        $save = TRUE;
      }

      if ($save) {
        $user->set('navigation_plus_settings', $settings[0]);
        navigation_plus_save_outside_workspace($user);
      }
    }

    $response = new AjaxResponse();
    $this->messenger()->addStatus($this->t('Removed @extension media file association.', ['@extension' => $file_extension]));
    return $response;
  }

}
