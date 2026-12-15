<?php

namespace Drupal\meck_acsf\EventSubscriber;

use Acquia\Drupal\RecommendedSettings\Helpers\EnvironmentDetector;
use Drupal\Core\State\StateInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Class InitSubscriber.
 *
 * Init (i.e., hook_init()) subscriber that displays a message asking you to
 * connect to Acquia if you haven't already.
 */
class InitSubscriber implements EventSubscriberInterface {

  /**
   * The state factory.
   *
   * @var \Drupal\Core\State\StateInterface
   */
  protected $state;

  /**
   * InitSubscriber constructor.
   *
   * @param \Drupal\Core\State\StateInterface $state
   *   State.
   */
  public function __construct(StateInterface $state) {
    $this->state = $state;
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents() {
    $events[KernelEvents::REQUEST][] = ['onKernelRequest'];
    return $events;
  }

  /**
   * Display a message asking the user to connect to Acquia.
   *
   * @param \Symfony\Component\HttpKernel\Event\RequestEvent $event
   *   Event.
   */
  public function onKernelRequest(RequestEvent $event) {
    if (EnvironmentDetector::isLocalEnv() || EnvironmentDetector::isAhIdeEnv()) {

      // Set the required credentials for our locals to connect to the Dev
      // solr core.
      if (!$this->state->get('acquia_search.identifier', FALSE)) {
        $this->state->set('acquia_search.identifier', 'GJKR-205052');
      }
      if (!$this->state->get('acquia_connector.identifier', FALSE)) {
        $this->state->set('acquia_connector.identifier', 'GJKR-205052');
      }

      if (!$this->state->get('acquia_search.api_key', FALSE)) {
        $this->state->set('acquia_search.api_key', '4f31a185b93ea470eea3950b63bce9fd');
      }
      if (!$this->state->get('acquia_connector.api_key', FALSE)) {
        $this->state->set('acquia_connector.api_key', '4f31a185b93ea470eea3950b63bce9fd');
      }

      if (!$this->state->get('acquia_search.uuid', FALSE) ) {
        $this->state->set('acquia_search.uuid', '2324bfaf-624a-420f-8e6d-b2ac9372b5d4');
      }
      if (!$this->state->get('acquia_connector.uuid', FALSE) ) {
        $this->state->set('acquia_connector.uuid', '2324bfaf-624a-420f-8e6d-b2ac9372b5d4');
      }

      if (!$this->state->get('acquia_subscription_data', FALSE)) {
        $this->state->set('acquia_subscription_data', ['uuid' => '2324bfaf-624a-420f-8e6d-b2ac9372b5d4']);
      }
    }
    else {
      // Only Site Factory sets this. Elsewhere (MEO) leave the Solr site hash
      // alone: meck_search sets it to the site's index name, and writing an
      // empty value here would erase that on every request.
      $site_id = $GLOBALS['gardens_site_settings']['conf']['acsf_site_id'] ?? NULL;
      if (empty($site_id)) {
        return;
      }

      // Force the solr site hash for all ACSF sites to be the site id set
      // by ACSF.
      if ($site_id !== $this->state->get('search_api_solr.site_hash')) {
        $this->state->set('search_api_solr.site_hash', $site_id);
      }
    }
  }

}
