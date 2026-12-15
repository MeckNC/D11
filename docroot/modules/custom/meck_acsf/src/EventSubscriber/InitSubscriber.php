<?php

namespace Drupal\meck_acsf\EventSubscriber;

use Drupal\Core\State\StateInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Class InitSubscriber.
 *
 * Keeps the Solr site hash at the Site Factory site id, on Site Factory only.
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
   * Sets the Solr site hash to the Site Factory site id.
   *
   * @param \Symfony\Component\HttpKernel\Event\RequestEvent $event
   *   Event.
   */
  public function onKernelRequest(RequestEvent $event) {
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
