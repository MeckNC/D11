<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\meck_budget_book\Builder;
use Drupal\meck_budget_book\RemoteClient;
use Drupal\meck_budget_book\SnapshotStore;
use Drupal\meck_budget_book\Spec;
use Drupal\meck_budget_book\Store;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\HowtoVideo;

/**
 * One department's budget for its own homepage (1.5.0).
 *
 * Shows the same data and layout as that department's agency page in the
 * budget book (/budget/agency/{slug}): FY eyebrow, year picker, At a glance
 * cards, Budget overview, Position summary, Total expense chart, Programs and
 * Major funding adjustments. It leaves out the book's Contents nav and the
 * Jump to an agency bar, so it fits a normal page column. Tables use the
 * same fit check as the book (stacked cards when a table does not fit).
 *
 * The only setting is Department. Always: the newest published fiscal year
 * (the reader's year picker still works, as on the agency page), the
 * department name as an H2 with section headings at H3, and a "View full
 * budget book" outline button to the agency page (keeps ?fy=).
 *
 * 1.6.0: with Budget data source set to Remote budget site (Configuration >
 * Content authoring > Budget data source), the Department list and the
 * figures come from that site's feed (/budget/api), rendered by the same
 * Builder, so the block looks the same. It shows the budget site's newest
 * published year and the button goes to {budget site}/budget?fy=YEAR.
 */
#[Block(
  id: 'meck_budget_book_department',
  admin_label: new TranslatableMarkup('Department budget'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class DepartmentBudgetBlock extends BlockBase implements ContainerFactoryPluginInterface {

  private Builder $builder;
  private Store $store;
  private RemoteClient $remote;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    $b = new static($configuration, $plugin_id, $plugin_definition);
    $b->builder = $container->get('meck_budget_book.builder');
    $b->store = $container->get('meck_budget_book.store');
    $b->remote = $container->get('meck_budget_book.remote');
    return $b;
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return ['label_display' => '0', 'department' => ''];
  }

  /**
   * Every agency in any year, by slug: the newest name (published first).
   */
  private function agencies(): array {
    $out = [];
    foreach ($this->store->years() as $y) {
      foreach ($y['departments'] ?? [] as $d) {
        if (!isset($out[$d['slug']]) || ($y['status'] ?? '') === 'published' && empty($out[$d['slug']]['pub'])) {
          $out[$d['slug']] = [
            'name' => ($d['kind'] ?? '') === 'nondept' ? 'Non-departmental' : (string) $d['name'],
            'pub' => ($y['status'] ?? '') === 'published',
          ];
        }
      }
    }
    if (!$out) {
      foreach (Spec::defaultDepartments() as $d) {
        $out[$d['slug']] = ['name' => ($d['kind'] ?? '') === 'nondept' ? 'Non-departmental' : (string) $d['name'], 'pub' => FALSE];
      }
    }
    $names = array_map(fn($a) => $a['name'], $out);
    asort($names, SORT_NATURAL | SORT_FLAG_CASE);
    return $names;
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
    HowtoVideo::addToForm($form, 'meck_budget_book', $this->t('Department budget'));
    $c = $this->configuration + $this->defaultConfiguration();
    $form['department'] = [
      '#type' => 'select', '#title' => $this->t('Department'), '#required' => TRUE,
      '#options' => $this->agencies(), '#default_value' => $c['department'], '#empty_option' => $this->t('- Choose a department -'),
      '#description' => $this->t('Pick an agency from Annual budget > Manage agencies. The block shows that agency\'s latest published budget, with a button to the full book.'),
    ];
    if ($this->remote->isRemote()) {
      $list = $this->remote->departments();
      $options = $list ?? [];
      if ($c['department'] !== '' && !isset($options[$c['department']])) {
        // Keep a department the budget site no longer lists selectable.
        $options[$c['department']] = $c['department'];
      }
      $form['department']['#options'] = $options;
      $form['department']['#description'] = $list === NULL
        ? $this->t('The budget site (@site) could not be read, so its departments cannot be listed. Check Configuration > Content authoring > Budget data source.', ['@site' => $this->remote->base()])
        : $this->t('Pick a department from the newest published budget on @site. The block shows that year, with a button to the full book.', ['@site' => $this->remote->base()]);
    }
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state): void {
    $slug = (string) $form_state->getValue('department');
    if ($slug === '' || !preg_match('/^[a-z0-9-]+$/', $slug)) {
      $form_state->setErrorByName('department', $this->t('Choose a department.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $this->configuration['department'] = (string) $form_state->getValue('department');
    if ($this->remote->isRemote()) {
      // 1.6.0: makes sure every year's file is cached before visitors come.
      $this->remote->snapshot($this->configuration['department']);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheContexts(): array {
    return Cache::mergeContexts(parent::getCacheContexts(), Builder::cache()['contexts']);
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheTags(): array {
    return Cache::mergeTags(parent::getCacheTags(), Builder::cache()['tags'], self::remoteCache()['tags']);
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheMaxAge(): int {
    // 1.6.0: remote figures are refreshed every 6 hours at most.
    return $this->remote->isRemote() ? RemoteClient::TTL : parent::getCacheMaxAge();
  }

  /**
   * 1.6.0: cache metadata that every Department budget block carries, so
   * changing the data source or a remote refresh rebuilds it.
   */
  private static function remoteCache(): array {
    return ['tags' => ['config:meck_budget_book.settings', RemoteClient::TAG]];
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $c = $this->configuration + $this->defaultConfiguration();
    $slug = (string) $c['department'];
    $cache = Builder::cache();
    $cache['tags'] = Cache::mergeTags($cache['tags'], self::remoteCache()['tags']);
    $remote = $this->remote->isRemote();
    if ($remote) {
      $cache['max-age'] = RemoteClient::TTL;
    }
    $build = ['#cache' => $cache];
    if ($slug === '') {
      return $build;
    }
    $req = \Drupal::request();
    $builder = $this->builder;
    if ($remote) {
      // 1.6.0: the department picked out of the budget site's cached
      // all-departments file (one per year, shared by every block), in the
      // same Builder. Nothing is shown when the budget site was never read.
      $snap = $this->remote->snapshot($slug);
      if ($snap === NULL) {
        return $build;
      }
      $builder = new Builder($snap, \Drupal::currentUser());
    }
    // 1.5.0: fixed settings (only Department is configurable): newest
    // published year, department name as H2, sections H3, link always on.
    $level = 2;
    $title = TRUE;
    $fixed = NULL;
    $body = $builder->agency($slug, [
      'fy' => $req->query->get('fy'),
      'compare' => $req->query->get('compare'),
      'preview' => !$remote && (bool) $req->query->get('preview'),
      'h1' => $title,
      'eyebrow' => TRUE,
      'block_title_level' => $level,
      'level' => $title ? min(6, $level + 1) : $level,
      'picker' => $fixed === NULL,
      'picker_id' => 'mbb-picker-dept-' . $slug,
      'fixed_fy' => $fixed,
      'mode' => 'block',
      'only' => 'all',
    ]);
    if ($body === NULL) {
      return $build;
    }
    $build['body'] = $body;
    // 1.5.2: the button opens the full budget book (/budget) for the fiscal
    // year the block shows, for example /budget?fy=2027, instead of the
    // agency page. Same year resolution as the block body.
    [$shown, , , $preview] = $builder->years('agency:' . $slug, $req->query->get('fy'), NULL, !$remote && (bool) $req->query->get('preview'), $fixed);
    $q = $shown ? ['fy' => (int) $shown] : [];
    if ($shown && $preview) {
      $q['preview'] = 1;
    }
    $build['link'] = [
      '#type' => 'link',
      '#title' => $this->t('View full budget book'),
      // 1.6.0: remote mode links to the budget site's book for that year.
      '#url' => $remote ? Url::fromUri($this->remote->base() . Builder::BOOK_PATH, ['query' => $q]) : Builder::bookUrl(['query' => $q]),
      '#attributes' => ['class' => ['usa-button', 'usa-button--outline', 'mbb-btn', 'mbb-dept__link']],
      '#prefix' => '<p class="mbb-dept__more">',
      '#suffix' => '</p>',
    ];
    // 1.5.1: the theme's own container markup, the same as the meck theme's
    // Datum components (Text and others), so the theme's max width and
    // gutters apply and the block lines up with the blocks around it. The
    // module CSS has a fallback for themes without the USWDS grid, and adds
    // no padding when an ancestor .grid-container already has it.
    $build['#prefix'] = '<div class="mbb-container mbb-dept-wrap grid-container usa-section meckco-layout--column meckco-section--spacing-outer-remove meckco-section--spacing-inner-remove"><div class="grid-row grid-gap"><div class="grid-col inner-children"><div class="mbb-dept">';
    $build['#suffix'] = '</div></div></div></div>';
    return $build;
  }

}
