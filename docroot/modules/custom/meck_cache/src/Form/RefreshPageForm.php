<?php

namespace Drupal\meck_cache\Form;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\meck_cache\Notifier;
use Drupal\node\NodeInterface;

/**
 * "Refresh page": shows visitors the current page now, not in 15 minutes.
 *
 * For anyone who may edit the page. Clears the page from Drupal's caches and
 * Varnish (the page's cache tag, through Acquia Purge), refreshes the news
 * and events listings it may show, and clears its address from Cloudflare.
 */
class RefreshPageForm extends ConfirmFormBase {

  /**
   * The page.
   */
  protected ?NodeInterface $node = NULL;

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'meck_cache_refresh_page';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?NodeInterface $node = NULL) {
    $this->node = $node;
    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion() {
    return $this->t('Refresh %title for visitors now?', ['%title' => $this->node ? $this->node->label() : '']);
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription() {
    return $this->t('Visitors normally see changes from other sites (news, events) within 15 minutes, and changes saved here right away. Use this when a page must show the latest content now. It clears this page and the news and events listings on this site from every cache, including Cloudflare.');
  }

  /**
   * {@inheritdoc}
   */
  public function getConfirmText() {
    return $this->t('Refresh page');
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl() {
    return $this->node ? $this->node->toUrl() : Url::fromRoute('<front>');
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $node = $this->node;
    Cache::invalidateTags(array_merge($node->getCacheTags(), [Notifier::tag('news'), Notifier::tag('events')]));
    $paths = [$node->toUrl()->toString()];
    $front = (string) $this->config('system.site')->get('page.front');
    if ($front === '/node/' . $node->id()) {
      $paths[] = '/';
    }
    $cloudflare = \Drupal::service('meck_cache.cloudflare');
    $done = $cloudflare->purge($cloudflare->publicUrls($paths));
    $this->messenger()->addStatus($done
      ? $this->t('%title is refreshed for visitors, including Cloudflare.', ['%title' => $node->label()])
      : $this->t('%title is refreshed for visitors.', ['%title' => $node->label()]));
    $form_state->setRedirectUrl($node->toUrl());
  }

}
