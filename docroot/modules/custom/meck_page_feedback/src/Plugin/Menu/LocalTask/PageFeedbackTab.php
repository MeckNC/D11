<?php

declare(strict_types=1);

namespace Drupal\meck_page_feedback\Plugin\Menu\LocalTask;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Menu\LocalTaskDefault;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Render\Markup;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\meck_page_feedback\Controller\NodeFeedbackController;
use Drupal\meck_page_feedback\FeedbackStorage;
use Drupal\node\NodeInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * "Page feedback" tab with a badge: "72% helpful" or "No feedback".
 *
 * The badge uses the last 90 days. It is cached with the page's feedback tag
 * (meck_page_feedback:node:NID), which every new response invalidates, and
 * for at most a day because the 90-day window moves.
 */
class PageFeedbackTab extends LocalTaskDefault implements ContainerFactoryPluginInterface {

  use StringTranslationTrait;

  /**
   * Node ID of the last title, for cache tags.
   */
  protected ?int $nid = NULL;

  public function __construct(array $configuration, $plugin_id, $plugin_definition, protected FeedbackStorage $storage) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static($configuration, $plugin_id, $plugin_definition, $container->get('meck_page_feedback.storage'));
  }

  /**
   * {@inheritdoc}
   */
  public function getTitle(?Request $request = NULL) {
    $label = Html::escape((string) $this->t('Page feedback'));
    $node = $request?->attributes->get('node');
    if (is_numeric($node)) {
      $node = \Drupal::entityTypeManager()->getStorage('node')->load($node);
    }
    if (!$node instanceof NodeInterface) {
      return $this->t('Page feedback');
    }
    $this->nid = (int) $node->id();
    $now = \Drupal::time()->getRequestTime();
    $totals = $this->storage->totals([
      'page' => (string) $this->nid,
      'from' => $now - NodeFeedbackController::TAB_DAYS * 86400,
    ]);
    $percent = FeedbackStorage::percent($totals['yes'], $totals['responses']);
    if ($percent === NULL) {
      $badge = '<span class="mpf-tbadge mpf-tbadge--none">' . Html::escape((string) $this->t('No feedback')) . '</span>';
    }
    else {
      $badge = '<span class="mpf-tbadge"><svg class="mpf-tbadge__ico" width="14" height="14" viewBox="0 0 24 24" aria-hidden="true" focusable="false" style="width:14px;height:14px;flex:none"><path d="M2 21h4V9H2v12zm20-11a2 2 0 0 0-2-2h-6.3l1-4.6v-.3c0-.4-.2-.8-.4-1.1L13.2 1 6.6 7.6C6.2 8 6 8.5 6 9v10c0 1.1.9 2 2 2h9c.8 0 1.5-.5 1.8-1.2l3-7.1c.1-.2.2-.5.2-.7v-2z"/></svg>'
        . Html::escape((string) $this->t('@percent% helpful', ['@percent' => $percent])) . '</span>';
    }
    return Markup::create($label . '<span class="visually-hidden"> – </span>' . $badge);
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheTags() {
    $tags = ['meck_page_feedback:node', 'config:meck_page_feedback.settings'];
    $nid = $this->nid ?? $this->routeNid();
    if ($nid) {
      $tags[] = FeedbackStorage::nodeTag($nid);
    }
    return Cache::mergeTags(parent::getCacheTags(), $tags);
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheContexts() {
    return Cache::mergeContexts(parent::getCacheContexts(), ['route']);
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheMaxAge() {
    return 86400;
  }

  /**
   * {@inheritdoc}
   */
  public function getOptions(RouteMatchInterface $route_match) {
    $options = parent::getOptions($route_match);
    $options['attributes']['class'][] = 'mpf-tab';
    return $options;
  }

  /**
   * Node ID from the current route.
   */
  protected function routeNid(): ?int {
    $node = \Drupal::routeMatch()->getRawParameter('node');
    return is_numeric($node) ? (int) $node : NULL;
  }

}
