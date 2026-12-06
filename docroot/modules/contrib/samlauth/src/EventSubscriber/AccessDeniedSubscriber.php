<?php

namespace Drupal\samlauth\EventSubscriber;

use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Routing\RouteMatch;
use Drupal\Core\Url;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Exception subscriber intercepting various "access denied" situations.
 *
 * @todo Refactor to extend HttpExceptionSubscriberBase when supporting >= D11.
 * @todo move more exception handling into here from SamlController, in 4.x.
 *
 * @see \Drupal\Core\EventSubscriber\HttpExceptionSubscriberBase
 * @see \Drupal\samlauth\Controller\SamlController::handleExceptionInRenderContext()
 */
class AccessDeniedSubscriber implements EventSubscriberInterface {

  /**
   * Routes which can throw TooManyRequestsHttpException.
   *
   * @var array
   */
  const FLOOD_CONTROL_ROUTES = [
    'samlauth.saml_controller_acs',
    'samlauth.saml_controller_sls',
  ];

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountInterface
   */
  protected $account;

  /**
   * Constructs a new redirect subscriber.
   *
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The current user.
   */
  public function __construct(AccountInterface $account) {
    $this->account = $account;
  }

  /**
   * Redirects users when access is denied.
   *
   * @param \Symfony\Component\HttpKernel\Event\ExceptionEvent $event
   *   The event to process.
   */
  public function onException(ExceptionEvent $event) {
    $exception = $event->getThrowable();
    // If our own routes threw a TooManyRequestsHttpException, don't spend time
    // redirecting to another page and rendering that. (Rendering would need to
    // be done from scratch because the page needs to include the error
    // message). Just a simple text string should do.
    if ($exception instanceof TooManyRequestsHttpException) {
      $route_name = RouteMatch::createFromRequest($event->getRequest())->getRouteName();
      if (in_array($route_name, self::FLOOD_CONTROL_ROUTES)) {
        $event->setResponse(new Response($exception->getMessage(), $exception->getStatusCode()));
      }
    }
    if ($exception instanceof AccessDeniedHttpException) {
      $routeMatch = RouteMatch::createFromRequest($event->getRequest());
      // @todo in v4: change 'is logged into Drupal' to 'has SAML session'.
      //   (Except / needs some work for login route.)
      switch (($this->account->isAuthenticated() ?: '0') . $routeMatch->getRouteName()) {
        case '1samlauth.saml_controller_login':
          // Authenticated SAML login request redirects to profile, like Core.
          $redirect_url = Url::fromRoute('entity.user.canonical', ['user' => $this->account->id()], ['absolute' => TRUE]);
          $event->setResponse(new RedirectResponse($redirect_url->toString()));
          break;

        case '1samlauth.saml_controller_logout':
          // Authenticated logout request (assuming 403 exception thrown in
          // SamlController::logoutAccess()): redirect to CSRF protection form.
          $event->setResponse(new RedirectResponse(Url::fromRoute('samlauth.saml_controller_logout.confirm')->toString()));
          break;

        case '0samlauth.saml_controller_logout.confirm':
          // Unauthenticated request for logout confirm form redirects to front
          // page, like Core.
          $redirect_url = Url::fromRoute('<front>', [], ['absolute' => TRUE]);
          $event->setResponse(new RedirectResponse($redirect_url->toString()));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    // Prio > ExceptionLoggingSubscriber, because no need to log the exception
    // if we can redirect.
    // Prio > CsrfExceptionSubscriber, to preempt it for SAML logout.
    $events[KernelEvents::EXCEPTION][] = ['onException', 75];
    return $events;
  }

}
