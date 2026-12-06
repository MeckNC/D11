<?php

namespace Drupal\samlauth\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\RendererInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\samlauth\Controller\ExecuteInRenderContextTrait;
use Drupal\samlauth\SamlService;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a confirmation form for SAML logout.
 */
class SamlLogoutConfirmForm extends ConfirmFormBase {

  use ExecuteInRenderContextTrait;

  /**
   * The logger (for ExecuteInRenderContextTrait).
   */
  protected LoggerInterface $logger;

  /**
   * The renderer (for ExecuteInRenderContextTrait).
   */
  protected RendererInterface $renderer;

  /**
   * The SAML service.
   */
  protected SamlService $saml;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('samlauth.saml'),
      $container->get('renderer'),
      $container->get('logger.factory')->get('samlauth'),
    );
  }

  /**
   * Constructs a SamlLogoutConfirmForm object.
   */
  public function __construct(SamlService $saml, RendererInterface $renderer, LoggerInterface $logger) {
    $this->saml = $saml;
    $this->renderer = $renderer;
    $this->logger = $logger;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'samlauth_logout_confirm';
  }

  /**
   * {@inheritdoc}
   */
  public function getConfirmText(): TranslatableMarkup {
    return $this->t('Log out');
  }

  /**
   * Returns additional text to display as a description.
   *
   * Documented return type in interface is TranslatableMarkup, which cannot be
   * empty. Conflicting return type added here to silence phpunit/phpstan;
   * let's see what the future brings.
   *
   * @return string
   *   The form description.
   */
  public function getDescription() {
    return '';
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion(): TranslatableMarkup {
    return $this->t('Are you sure you want to log out?');
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl(): Url {
    return new Url('<front>');
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    // Protect against mainly hook_user_logout causing "leaked metadata".
    $function = function () {
      $relay_state_to_set = $this->saml->getRedirectUrl(TRUE, FALSE)->setAbsolute()->toString(TRUE)->getGeneratedUrl();
      return $this->saml->logout($relay_state_to_set);
    };
    $response = $this->getTrustedRedirectResponse($function, $this->t('initiating SAML logout'), '<front>');
    $form_state->setResponse($response);
  }

}
