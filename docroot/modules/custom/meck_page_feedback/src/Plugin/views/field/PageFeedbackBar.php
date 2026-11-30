<?php

declare(strict_types=1);

namespace Drupal\meck_page_feedback\Plugin\views\field;

use Drupal\views\Plugin\DependentWithRemovalPluginInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Url;
use Drupal\meck_colors\Palette;
use Drupal\meck_page_feedback\FeedbackStorage;
use Drupal\views\Attribute\ViewsField;
use Drupal\views\Plugin\views\field\FieldPluginBase;
use Drupal\views\ResultRow;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * The "Page feedback" column: a bar for the page's helpful or not-helpful share.
 *
 * Green when at least half of the "Was this page helpful?" answers are Yes,
 * red otherwise; the bar's length is that share (80% helpful fills 80%,
 * 30% helpful shows a red bar at 70% not helpful). The text beside it says
 * the same in words, so color is never the only cue. Pages without answers
 * show "No feedback". Each bar links to the page's Page feedback tab. Only
 * shown to users with "View page feedback". Sorting orders pages by
 * helpful %, pages without answers last.
 */
#[ViewsField('meck_page_feedback_bar')]
class PageFeedbackBar extends FieldPluginBase implements DependentWithRemovalPluginInterface {

  /**
   * Palette ref for the bar when most answers are Yes.
   */
  public const GREEN = 'county_2027/green';

  /**
   * Palette ref for the bar when most answers are No.
   */
  public const RED = 'county_2020/poppy_red_adjusted';

  /**
   * Responses and Yes answers by node ID for the current result page.
   *
   * @var array<int, array{responses: int, yes: int}>
   */
  protected array $stats = [];

  /**
   * The feedback storage.
   */
  protected FeedbackStorage $storage;

  /**
   * The MeckNC Colors palette, if available.
   */
  protected ?Palette $palette = NULL;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $instance = parent::create($container, $configuration, $plugin_id, $plugin_definition);
    $instance->storage = $container->get('meck_page_feedback.storage');
    $instance->palette = $container->has('meck_colors.palette') ? $container->get('meck_colors.palette') : NULL;
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function usesGroupBy() {
    return FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public function access(AccountInterface $account) {
    return $account->hasPermission('view page feedback');
  }

  /**
   * {@inheritdoc}
   */
  public function query() {
    // Nothing to add: the numbers come from one query in preRender().
    $this->ensureMyTable();
  }

  /**
   * {@inheritdoc}
   */
  public function clickSort($order) {
    $this->ensureMyTable();
    $nid = $this->tableAlias . '.nid';
    $pct = "(SELECT SUM(mpf.helpful) * 100.0 / COUNT(*) FROM {" . FeedbackStorage::TABLE . "} mpf"
      . " WHERE mpf.entity_type = 'node' AND mpf.entity_id = $nid)";
    // Pages without answers last in either direction, then by helpful %.
    $this->query->addOrderBy(NULL, "CASE WHEN $pct IS NULL THEN 1 ELSE 0 END", 'ASC', $this->tableAlias . '_mpf_none');
    $this->query->addOrderBy(NULL, $pct, $order, $this->tableAlias . '_mpf_pct');
  }

  /**
   * {@inheritdoc}
   */
  public function preRender(&$values) {
    $nids = [];
    foreach ($values as $row) {
      $entity = $this->getEntity($row);
      if ($entity && $entity->getEntityTypeId() === 'node') {
        $nids[] = (int) $entity->id();
      }
    }
    $this->stats = $this->storage->nodeStats($nids);
  }

  /**
   * {@inheritdoc}
   */
  public function render(ResultRow $values) {
    $build = [
      '#cache' => ['tags' => [FeedbackStorage::LIST_TAG]],
      '#attached' => ['library' => ['meck_page_feedback/admin']],
    ];
    $entity = $this->getEntity($values);
    if (!$entity || $entity->getEntityTypeId() !== 'node') {
      return $build;
    }
    $nid = (int) $entity->id();
    $s = $this->stats[$nid] ?? ['responses' => 0, 'yes' => 0];
    if ($s['responses'] < 1) {
      return $build + [
        '#type' => 'html_tag',
        '#tag' => 'span',
        '#value' => $this->t('No feedback'),
        '#attributes' => ['class' => ['mpf-col', 'mpf-col--none']],
      ];
    }
    $helpful = (int) FeedbackStorage::percent($s['yes'], $s['responses']);
    $positive = $helpful >= 50;
    $share = $positive ? $helpful : 100 - $helpful;
    $ref = $positive ? self::GREEN : self::RED;
    $color = $this->palette?->cssVar($ref) ?? ($positive ? 'var(--meck-county-2027-green, #357320)' : 'var(--meck-county-2020-poppy-red-adjusted, #d93838)');
    $url = Url::fromRoute('meck_page_feedback.node', ['node' => $nid]);
    return $build + [
      '#type' => 'inline_template',
      '#template' => '<a class="mpf-col mpf-col--{{ tone }}" href="{{ url }}"><span class="mpf-col__bar" aria-hidden="true"><span style="width: {{ share }}%; background-color: {{ color }};"></span></span><span class="mpf-col__text"><span class="mpf-col__label">{{ label }}</span> <span class="mpf-col__n">{{ count }}</span></span></a>',
      '#context' => [
        'tone' => $positive ? 'yes' : 'no',
        'url' => $url->toString(),
        'share' => $share,
        'color' => $color,
        'label' => $positive
          ? $this->t('@pct% helpful', ['@pct' => $helpful])
          : $this->t('@pct% not helpful', ['@pct' => $share]),
        'count' => $this->formatPlural($s['responses'], '1 response', '@count responses'),
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function calculateDependencies() {
    $dependencies = parent::calculateDependencies();
    $dependencies['module'][] = 'meck_page_feedback';
    return $dependencies;
  }

  /**
   * {@inheritdoc}
   *
   * When this module is uninstalled, the column is dropped from the view
   * instead of the view being disabled (hook_module_preuninstall() removes
   * it first; this is the fallback).
   */
  public function onDependencyRemoval(array $dependencies) {
    return in_array('meck_page_feedback', $dependencies['module'] ?? [], TRUE);
  }

}
