<?php

declare(strict_types=1);

namespace Drupal\acquia_dam\Form;

use Drupal\acquia_dam\AcquiadamAuthService;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Provides a form to confirm the cancellation of Acquia DAM authentication.
 */
class SiteDisconnectConfirm extends ConfirmFormBase {

  /**
   * The request stack factory service.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack
   */
  protected $requestStack;

  /**
   * DAM auth service.
   *
   * @var \Drupal\acquia_dam\AcquiadamAuthService
   */
  protected $authService;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * SiteDisconnectConfirm constructor.
   *
   * @param \Symfony\Component\HttpFoundation\RequestStack $request_stack
   *   The request stack.
   * @param \Drupal\acquia_dam\AcquiadamAuthService $auth_service
   *   DAM Authentication service.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   */
  public function __construct(RequestStack $request_stack, AcquiadamAuthService $auth_service, ConfigFactoryInterface $config_factory) {
    $this->requestStack = $request_stack;
    $this->authService = $auth_service;
    $this->configFactory = $config_factory;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('request_stack'),
      $container->get('acquia_dam.authentication_service'),
      $container->get('config.factory')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'acquia_dam_site_disconnect_confirm';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildForm($form, $form_state);
    $form['#attached']['library'][] = 'acquia_dam/acquia_dam.button';

    $form['actions']['cancel']['#attributes']['class'][] = 'acquia-dam-button';
    $form['actions']['cancel']['#attributes']['class'][] = 'acquia-dam-button--cancel';
    $form['actions']['cancel']['#attributes']['role'] = 'button';

    $form['actions']['submit']['#attributes']['class'][] = 'acquia-dam-button';
    $form['actions']['submit']['#attributes']['class'][] = 'acquia-dam-button--primary';

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion() {
    return $this->t('Are you sure you want to disconnect this site from Acquia DAM?');
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl() {
    return new Url('acquia_dam.config');
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription() {
    return $this->t('Disconnecting this website from Acquia DAM will prevent its all users from using DAM assets in content. This action cannot be undone.');
  }

  /**
   * {@inheritdoc}
   */
  public function getConfirmText() {
    return $this->t('Disconnect');
  }

  /**
   * Disconnects site from Acquia DAM.
   *
   * @return \Symfony\Component\HttpFoundation\RedirectResponse
   *   Redirects to configuration page.
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $acquia_dam_token = $this->authService->getSiteToken();
    $auth_type = $this->authService->getAuthType();
    try {
      $this->authService->cancelSiteRegistration($acquia_dam_token);
    }
    catch (\Exception $exception) {
      $this->messenger()->addMessage('Something went wrong during site disconnect process. Please contact the site administrator for more information.');

      $this->logger('acquia_dam')->error('Error during site logout request: ' . $exception->getMessage());
      return $this->redirect('acquia_dam.config');
    }

    // Reset offline selection and single site auth settings on disconnect.
    $config = $this->configFactory->getEditable('acquia_dam.settings');
    $config->set('enable_offline_selection', FALSE);
    $config->set('single_site_auth_enabled', FALSE);
    $config->save();

    $this->messenger()->addMessage($this->t('Site successfully disconnected from Acquia DAM.'));
    $this->logger('acquia_dam')->info('The site was disconnected from Acquia DAM by user: <strong>@user</strong> using authentication method: <strong>@auth_type</strong>.', [
      '@user' => $this->currentUser()->getAccountName(),
      '@auth_type' => $auth_type,
    ]);
    $form_state->setRedirectUrl(Url::fromRoute('acquia_dam.config'));

    return $this->redirect('acquia_dam.config');
  }

}
