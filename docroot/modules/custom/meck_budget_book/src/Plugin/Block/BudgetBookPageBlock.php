<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_budget_book\Builder;
use Drupal\meck_budget_book\Store;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\HowtoVideo;

/**
 * The whole one-page budget book (1.4.1), like the ordinance pages.
 *
 * Place it on a page with Layout Builder. It renders the year picker, Jump to an
 * agency, the Contents nav, every chapter with its anchors, smooth scroll,
 * Back to top and the agency cards. Readers still pick a year with ?fy=.
 */
#[Block(
  id: 'meck_budget_book_page',
  admin_label: new TranslatableMarkup('Budget book'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class BudgetBookPageBlock extends BlockBase implements ContainerFactoryPluginInterface {

  private Builder $builder;
  private Store $store;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    $b = new static($configuration, $plugin_id, $plugin_definition);
    $b->builder = $container->get('meck_budget_book.builder');
    $b->store = $container->get('meck_budget_book.store');
    return $b;
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    // The book prints its own title ("FY2027 Adopted Budget"); the block
    // label is hidden.
    // 1.19.0: heading_display: '' (the automatic class of the level), '1'
    // to '6' or 'hidden'.
    return [
      'label_display' => '0',
      'year' => '',
      'show_title' => TRUE,
      'heading_level' => '2',
      'heading_display' => '',
      'downloads' => TRUE,
    ];
  }

  /**
   * {@inheritdoc}
   *
   * Core adds the Title field before blockForm(), so it is relabelled here.
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildConfigurationForm($form, $form_state);
    // "Admin label (editors only)", and no core "Display title" checkbox.
    Heading::adminLabelField($form);
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    // "Watch how to update this component", once
    // meck_budget_book/howto/meck_budget_book.mp4 is added. A plain type="button"; it never submits the form.
    HowtoVideo::addToForm($form, 'meck_budget_book', $this->t('Budget book'));
    $c = $this->configuration + $this->defaultConfiguration();
    $years = ['' => $this->t('Newest published year (recommended)')];
    foreach ($this->store->years('published') as $fy => $y) {
      $years[(string) $fy] = 'FY' . $fy . ' ' . $y['stage'];
    }
    $form['year'] = [
      '#type' => 'select', '#title' => $this->t('Fiscal year'), '#options' => $years, '#default_value' => (string) $c['year'],
      '#description' => $this->t('Newest published year changes by itself when you publish a new year, and readers can pick other published years with the year picker. A fixed year always shows that year and hides the year picker.'),
    ];
    $form['show_title'] = [
      '#type' => 'checkbox', '#title' => $this->t('Show the book title (for example "FY2027 Adopted Budget")'), '#default_value' => (bool) $c['show_title'],
    ];
    $form['heading_level'] = [
      '#type' => 'select', '#title' => $this->t('Heading level'), '#default_value' => (string) $c['heading_level'],
      '#options' => array_combine(['1', '2', '3', '4', '5', '6'], ['H1', 'H2', 'H3', 'H4', 'H5', 'H6']),
      '#description' => $this->t('The level of the book title. Chapter headings go one level lower. Default H2 (recommended): the page title stays the one H1. Choose H1 to make the book title the page title: the theme\'s page title (block or Page title component) is then hidden on this page, so there is one H1. With the title hidden, chapters use this level.'),
    ];
    $form['heading_display'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading style'),
      '#default_value' => (string) $c['heading_display'],
      '#options' => Heading::displayOptions(),
      '#description' => $this->t('How big the heading looks. It does not change the heading level.'),
    ];
    $form['downloads'] = [
      '#type' => 'checkbox', '#title' => $this->t('Show data download links'), '#default_value' => (bool) $c['downloads'],
      '#description' => $this->t('A "Download the data" section at the bottom of the book with the year\'s figures for every department as JSON and as CSV (opens in Excel), for example /budget/api/fy2027/departments/all.csv. On by default (1.6.0).'),
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $this->configuration['year'] = (string) $form_state->getValue('year');
    $this->configuration['show_title'] = (bool) $form_state->getValue('show_title');
    $this->configuration['heading_level'] = (string) max(1, min(6, (int) $form_state->getValue('heading_level')));
    $display = (string) $form_state->getValue('heading_display');
    $this->configuration['heading_display'] = isset(Heading::displayOptions()[$display]) ? $display : '';
    $this->configuration['downloads'] = (bool) $form_state->getValue('downloads');
  }

  /**
   * {@inheritdoc}
   *
   * The book varies by ?fy=, ?compare=, ?preview= and permissions.
   */
  public function getCacheContexts(): array {
    return Cache::mergeContexts(parent::getCacheContexts(), Builder::cache()['contexts']);
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheTags(): array {
    return Cache::mergeTags(parent::getCacheTags(), Builder::cache()['tags']);
  }

  /**
   * Whether this configuration prints the page's H1.
   */
  public static function printsH1(array $c): bool {
    return !empty($c['show_title']) && (int) ($c['heading_level'] ?? 2) === 1;
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $c = $this->configuration + $this->defaultConfiguration();
    $req = \Drupal::request();
    $level = max(1, min(6, (int) $c['heading_level'] ?: 2));
    $title = (bool) $c['show_title'];
    $body = $this->builder->page('landing', [
      'fy' => $req->query->get('fy'),
      'compare' => $req->query->get('compare'),
      'preview' => (bool) $req->query->get('preview'),
      'h1' => $title,
      'title_level' => $level,
      'chapter_level' => $title ? min(6, $level + 1) : $level,
      'eyebrow' => TRUE,
      'mode' => 'page',
      'in_block' => TRUE,
      'picker' => $c['year'] === '',
      'fixed_fy' => $c['year'] !== '' ? (int) $c['year'] : NULL,
    ]);
    // 1.19.0: the book title's style ('' keeps the level's automatic class).
    $display = (string) $c['heading_display'];
    if (($body['#theme'] ?? '') === 'mbb_page' && isset(Heading::displayOptions()[$display])) {
      $body['#title_display'] = $display;
      $body['#attached']['library'][] = 'meck_component_base/heading';
    }
    // 1.6.0: "Download the data" for the year shown (published years only).
    if (!empty($c['downloads']) && isset($body['#content']) && is_array($body['#content'])) {
      [$fy] = $this->builder->years('glance', $req->query->get('fy'), NULL, (bool) $req->query->get('preview'), $c['year'] !== '' ? (int) $c['year'] : NULL);
      if ($fy && ($dl = $this->builder->downloads((int) $fy, $title ? min(6, $level + 1) : $level))) {
        $body['#content']['downloads'] = $dl;
      }
    }
    return $body;
  }

}
