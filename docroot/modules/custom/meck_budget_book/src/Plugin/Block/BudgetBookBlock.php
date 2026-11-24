<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Form\SubformStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_budget_book\Builder;
use Drupal\meck_budget_book\Spec;
use Drupal\meck_budget_book\Store;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\HowtoVideo;

/**
 * Places one budget book chapter, table or agency page anywhere.
 * Use BudgetBookPageBlock to embed the full book.
 */
#[Block(
  id: 'meck_budget_book',
  admin_label: new TranslatableMarkup('Budget book part (one chapter, table or agency)'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class BudgetBookBlock extends BlockBase implements ContainerFactoryPluginInterface {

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
    return [
      'page' => 'landing',
      'part' => 'all',
      'heading' => '',
      'heading_level' => '2',
      'heading_display' => '',
      'heading_highlight' => '',
      'heading_center' => FALSE,
      'heading_none' => TRUE,
      'year' => '',
      'picker' => TRUE,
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
    HowtoVideo::addToForm($form, 'meck_budget_book', $this->t('Budget book part (one chapter, table or agency)'));
    $c = $this->configuration;
    // 1.0.x "All agency budgets" page (removed in 1.1.0): now the agency
    // budget cards on Budget at a glance.
    if ($c['page'] === 'agencies') {
      $c['page'] = 'landing';
      $c['part'] = 'agencies';
    }
    $pages = [];
    foreach (Spec::PAGES as $k => [$title]) {
      $pages[$k] = $title;
    }
    $agencies = [];
    $seen = [];
    foreach (array_merge(...array_values(array_map(fn($y) => $y['departments'], $this->store->years())) ?: [Spec::defaultDepartments()]) as $d) {
      if (!isset($seen[$d['slug']])) {
        $seen[$d['slug']] = TRUE;
        $agencies['agency:' . $d['slug']] = $d['name'];
      }
    }
    asort($agencies);
    $form['page'] = [
      '#type' => 'select', '#title' => $this->t('Page'), '#required' => TRUE, '#default_value' => $c['page'],
      '#options' => [(string) $this->t('Chapters') => $pages, (string) $this->t('Agency pages') => $agencies],
    ];
    // "Show" lists only what is on the chosen Page, refreshed with AJAX
    // when the Page changes (without JavaScript: every option, and
    // blockValidate() still checks the pair).
    // Read the complete form state: the subform has no #parents yet while
    // blockForm() runs.
    $complete = $form_state instanceof SubformStateInterface ? $form_state->getCompleteFormState() : $form_state;
    $chosen = (string) ($complete->getValue(['settings', 'page']) ?? $c['page']);
    $form['page']['#ajax'] = [
      'callback' => [static::class, 'partAjax'],
      'wrapper' => 'mbb-part-wrapper',
      'event' => 'change',
    ];
    $parts = static::partOptions($chosen);
    if (!isset($parts[$c['part']])) {
      $c['part'] = 'all';
    }
    $form['part'] = [
      '#type' => 'select', '#title' => $this->t('Show'), '#default_value' => $c['part'], '#options' => $parts,
      '#description' => $this->t('Only what is on the chosen page is listed. Agency pages always show the whole page.'),
      '#prefix' => '<div id="mbb-part-wrapper">',
      '#suffix' => '</div>',
    ];
    // The shared "Title and intro" fields (meck_component_base).
    $form['title_intro'] = Heading::formElements($c, [
      'group' => TRUE,
      'title_help' => (string) $this->t('Headings inside the block go one level lower.'),
    ]);
    $years = ['' => $this->t('Newest published year (recommended)')];
    foreach ($this->store->years('published') as $fy => $y) {
      $years[(string) $fy] = 'FY' . $fy . ' ' . $y['stage'];
    }
    $form['year'] = ['#type' => 'select', '#title' => $this->t('Year'), '#default_value' => $c['year'], '#options' => $years];
    $form['picker'] = ['#type' => 'checkbox', '#title' => $this->t('Show the year picker and compare option'), '#default_value' => $c['picker']];
    return $form;
  }

  /**
   * The "Show" options for one Page.
   *
   * @param string $page
   *   A Spec::PAGES key or "agency:SLUG".
   *
   * @return array<string, string|\Drupal\Core\StringTranslation\TranslatableMarkup>
   *   Options.
   */
  public static function partOptions(string $page): array {
    $parts = ['all' => t('The whole page')];
    if (str_starts_with($page, 'agency:')) {
      return $parts;
    }
    if ($page === 'landing') {
      $parts['cards'] = t('Key figure cards only (Budget at a glance)');
      $parts['agencies'] = t('Budget at a glance: Agency budget cards');
    }
    foreach (Spec::PAGES[$page][2] ?? [] as $s) {
      [, $table] = explode(':', $s);
      $parts[$table] = Spec::PAGES[$page][0] . ': ' . (Spec::DISPLAY[$table]['title'] ?? $table);
    }
    return $parts;
  }

  /**
   * AJAX callback: the "Show" select for the chosen Page.
   */
  public static function partAjax(array $form, FormStateInterface $form_state): array {
    return $form['settings']['part'] ?? [];
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state): void {
    $page = $form_state->getValue('page');
    $part = $form_state->getValue('part');
    if (!in_array($part, ['all', 'cards', 'agencies'], TRUE) && !str_starts_with($page, 'agency:')) {
      $ok = array_filter(Spec::PAGES[$page][2] ?? [], fn($s) => str_ends_with($s, ':' . $part));
      if (!$ok) {
        $form_state->setErrorByName('part', $this->t('That table is not on the page you chose.'));
      }
    }
    if ($part === 'cards' && $page !== 'landing') {
      $form_state->setErrorByName('part', $this->t('Key figure cards are on the Budget at a glance page.'));
    }
    if ($part === 'agencies' && $page !== 'landing') {
      $form_state->setErrorByName('part', $this->t('Agency budget cards are on the Budget at a glance page.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    foreach (['page', 'part', 'year', 'picker'] as $k) {
      $this->configuration[$k] = $form_state->getValue($k);
    }
    $this->configuration['picker'] = (bool) $this->configuration['picker'];
    $this->configuration = Heading::fromForm((array) $form_state->getValue('title_intro')) + $this->configuration;
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $c = $this->configuration + $this->defaultConfiguration();
    $req = \Drupal::request();
    $level = max(1, min(6, (int) $c['heading_level'] ?: 2));
    // Blocks saved before 1.7.1 have no "No heading": empty meant none.
    if (!array_key_exists('heading_none', $this->configuration)) {
      $c['heading_none'] = trim((string) $c['heading']) === '';
    }
    // Shared empty-title fallback and "No heading" (meck_component_base).
    $resolved = Heading::resolve($c, (string) ($this->configuration['label'] ?? ''), !empty($this->configuration['label_display']));
    $heading = $resolved['text'];
    $o = [
      'fy' => $req->query->get('fy'),
      'compare' => $req->query->get('compare'),
      'preview' => (bool) $req->query->get('preview'),
      'level' => $heading !== '' ? min(6, $level + 1) : $level,
      'h1' => FALSE,
      'picker' => (bool) $c['picker'],
      'only' => $c['part'] ?: 'all',
      'fixed_fy' => $c['year'] !== '' ? (int) $c['year'] : NULL,
    ];
    $page = (string) $c['page'];
    $body = str_starts_with($page, 'agency:')
      ? $this->builder->agency(substr($page, 7), ['only' => 'all'] + $o)
      : (isset(Spec::PAGES[$page]) || $page === 'agencies' ? $this->builder->page($page, $o) : NULL);
    $build = ['#cache' => Builder::cache()];
    if ($body === NULL) {
      return $build;
    }
    if ($heading !== '') {
      // Same look as before: styled as its own level unless a Display
      // heading style is chosen.
      $build['heading'] = Heading::build($resolved, [
        'classes' => $resolved['heading_display'] === '' ? ['mbb-block-title', 'meckco-heading-' . $level] : ['mbb-block-title'],
      ]);
    }
    $build['body'] = $body;
    return $build;
  }

}
