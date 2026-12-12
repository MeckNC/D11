<?php

declare(strict_types=1);

namespace Drupal\meck_hero_search\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_hero_search\HeroSearchData;
use Drupal\meck_hero_search\HeroSearchRenderer;
use Drupal\meck_component_base\LinkField;

/**
 * Department home hero: Hero search's photo design without the search box.
 *
 * Mike's mockup (Dec. 6, 2026): on department home pages this hero takes the
 * place of Hero search. The heading (H1 by default), intro, background photo
 * (Meck media picker), Meck color tint, wave and accent bar (above the
 * heading) work as in Hero search; there is no search box, pills or card.
 */
#[Block(
  id: 'meck_hero_dept',
  admin_label: new TranslatableMarkup('Hero, department home'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
class HeroDeptBlock extends HeroSearchBlock {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    $config = parent::defaultConfiguration();
    $config['data'] = static::deptData($config['data']);
    return $config;
  }

  /**
   * The department-hero values: no search, pills or card; photo design.
   */
  public static function deptData(array $data): array {
    $data['show_search'] = FALSE;
    $data['pills_site'] = FALSE;
    $data['pills'] = [];
    $data['card_enabled'] = FALSE;
    $data['design'] = 'photo';
    if (($data['heading'] ?? '') === HeroSearchData::defaults()['heading']) {
      $data['heading'] = '';
    }
    if (($data['intro'] ?? '') === HeroSearchData::defaults()['intro']) {
      $data['intro'] = '';
    }
    return $data;
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $form = parent::blockForm($form, $form_state);
    foreach (['search', 'popular', 'card'] as $key) {
      if (isset($form[$key])) {
        $form[$key]['#access'] = FALSE;
      }
    }
    $d = $this->data();
    $form['buttons'] = [
      '#type' => 'details',
      '#title' => $this->t('Buttons (optional)'),
      '#open' => $d['button1_text'] !== '' || $d['button2_text'] !== '',
      '#weight' => 1,
      '#description' => $this->t('Up to two buttons under the intro. The first is solid orange, the second white. Leave both empty for no buttons.'),
      '#attributes' => ['class' => ['mhs-builder__section']],
    ];
    foreach ([1, 2] as $i) {
      $form['buttons']["button{$i}_text"] = [
        '#type' => 'textfield',
        '#title' => $this->t('Button @n text', ['@n' => $i]),
        '#default_value' => $d["button{$i}_text"],
        '#maxlength' => 80,
      ];
      $form['buttons']["button{$i}_link"] = LinkField::element([
        '#title' => $this->t('Button @n link', ['@n' => $i]),
      ], $d["button{$i}_link"]);
    }
    if (isset($form['text']['heading_level'])) {
      $form['text']['heading_level']['#description'] = $this->t('H1 when this hero is the top of the department home page.');
    }
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state) {
    parent::blockValidate($form, $form_state);
    foreach ([1, 2] as $i) {
      $text = trim((string) $form_state->getValue(['buttons', "button{$i}_text"]));
      $link = trim((string) $form_state->getValue(['buttons', "button{$i}_link"]));
      if (($text === '') !== ($link === '')) {
        $form_state->setError($form['buttons'][$text === '' ? "button{$i}_text" : "button{$i}_link"], $this->t('Button @n: @m', ['@n' => $i, '@m' => LinkField::PAIR_ERROR]));
      }
      elseif ($link !== '' && LinkField::safe($link) === NULL) {
        $form_state->setError($form['buttons']["button{$i}_link"], $this->t('Button @n link: pick a page or paste a full web address starting with https://.', ['@n' => $i]));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    parent::blockSubmit($form, $form_state);
    $data = (array) $this->configuration['data'];
    foreach ([1, 2] as $i) {
      $data["button{$i}_text"] = trim((string) $form_state->getValue(['buttons', "button{$i}_text"]));
      $data["button{$i}_link"] = trim((string) $form_state->getValue(['buttons', "button{$i}_link"]));
    }
    $this->configuration['data'] = static::deptData(HeroSearchData::normalize($data));
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $data = static::deptData($this->data());
    $data['design'] = 'photo';
    $seed = 'dept:' . ($this->configuration['label'] ?? '') . ':' . hash('sha256', serialize($data));
    $build = HeroSearchRenderer::build($data, $seed);
    // 1.12.0 (Mike, Dec. 7, 2026): a breadcrumb above the heading, as on the
    // inner pages: the County site (Meck Regions' parent, the seal's link),
    // then this department. Only on department sites.
    // 1.14.0: the crumb follows the home page's Breadcrumb title (its Edit
    // form), so its cache depends on that page.
    $crumb_cache = new \Drupal\Core\Cache\CacheableMetadata();
    $build['#props']['breadcrumb'] = static::breadcrumb((string) ($build['#props']['heading'] ?? ''), $crumb_cache);
    $build['#cache']['tags'][] = 'config:meck_regions.settings';
    $crumb_cache->merge(\Drupal\Core\Cache\CacheableMetadata::createFromRenderArray($build))->applyTo($build);
    return $build;
  }

  /**
   * This department's home crumb, or NULL off department sites.
   */
  public static function breadcrumb(string $current, ?\Drupal\Core\Cache\CacheableMetadata $cache = NULL): ?array {
    if ($current === '' || !\Drupal::hasService('meck_regions.county_source')) {
      return NULL;
    }
    try {
      $source = \Drupal::service('meck_regions.county_source');
      if ($source->role() !== 'department') {
        return NULL;
      }
      $base = rtrim((string) $source->baseUrl(), '/');
    }
    catch (\Throwable) {
      return NULL;
    }
    if (!preg_match('#^https?://#', $base)) {
      return NULL;
    }
    // 1.14.0 (Mike, Dec. 12, 2026): the crumb is the home page's Breadcrumb
    // title (its Edit form), as on every other page; empty, the home page's
    // title. Meck Regions' Department abbreviation no longer names it (1.12.1
    // did). Screen readers hear the full title.
    $short = '';
    try {
      if (\Drupal::hasService('meck_regions.site_department')) {
        $departments = \Drupal::service('meck_regions.site_department');
        if (method_exists($departments, 'homeCrumb')) {
          $own = trim((string) $departments->homeBreadcrumbTitle($cache));
          $title = $own === '' ? trim((string) $departments->homeCrumb($cache)) : '';
          if ($own !== '') {
            $short = $own;
          }
          elseif ($title !== '') {
            $current = $title;
          }
        }
      }
    }
    catch (\Throwable) {
      $short = '';
    }
    // 1.12.3: the trail starts at this site (Mike: never the County site),
    // so the one crumb links to this site's home page.
    return ['home_url' => \Drupal\Core\Url::fromRoute('<front>')->toString(), 'home_text' => '', 'current' => $current, 'current_short' => $short !== $current ? $short : ''];
  }

}
